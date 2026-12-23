<?php

declare(strict_types=1);

namespace Marktic\BillingPlans\Pricing\Actions;

use Marktic\BillingPlans\PlanFeaturePrices\Enums\PricingModel;
use Marktic\BillingPlans\PlanFeaturePrices\Models\PlanFeaturePrice;
use Marktic\BillingPlans\Pricing\Decimal;
use Marktic\BillingPlans\Pricing\Dto\FeatureCharge;
use Marktic\BillingPlans\Pricing\Dto\FeatureUsage;
use Marktic\BillingPlans\Pricing\Dto\PriceTier;
use Marktic\BillingPlans\Pricing\Exceptions\PricingException;

/**
 * Computes what a customer owes for the usage of a feature.
 */
class CalculateFeatureCharge
{
    /**
     * @param int|float|string $included units, or payments, that are free in every period
     */
    public function handle(
        PlanFeaturePrice $price,
        FeatureUsage $usage,
        int|float|string $included = 0
    ): FeatureCharge {
        $included = Decimal::toScaled($included);
        $model = $price->getPricingModel();
        if ($model === PricingModel::Percentage) {
            return $this->percentage($price, $usage, $included);
        }

        $quantity = max($usage->quantity, Decimal::toScaled($price->min_quantity ?? 0));
        $quantity = max(0, $quantity - $included);

        return match ($model) {
            PricingModel::PerUnit => $this->perUnit($price, $quantity),
            PricingModel::Volume => $this->volume($price, $quantity),
            PricingModel::Graduated => $this->graduated($price, $quantity),
        };
    }

    private function perUnit(PlanFeaturePrice $price, int $quantity): FeatureCharge
    {
        if ($price->unit_amount === null) {
            throw new PricingException('A per_unit price needs a unit_amount.');
        }
        $unitAmount = (int) $price->unit_amount;

        return $this->charge($price, $this->unitsCost($quantity, $unitAmount), $quantity, $unitAmount);
    }

    private function volume(PlanFeaturePrice $price, int $quantity): FeatureCharge
    {
        $tiers = $price->getPriceTiers();
        if ($quantity === 0) {
            return $this->charge($price, 0, 0);
        }
        foreach ($tiers as $tier) {
            if ($tier->upTo === null || $quantity <= $tier->upTo) {
                return $this->charge($price, $this->tierCost($tier, $quantity), $quantity);
            }
        }

        throw $this->beyondLastTier($quantity);
    }

    private function graduated(PlanFeaturePrice $price, int $quantity): FeatureCharge
    {
        $amount = 0;
        $start = 0;
        foreach ($price->getPriceTiers() as $tier) {
            if ($quantity <= $start) {
                return $this->charge($price, $amount, $quantity);
            }
            $end = $tier->upTo === null ? $quantity : min($quantity, $tier->upTo);
            $amount += $this->tierCost($tier, $end - $start);
            $start = $end;
        }
        if ($quantity > $start) {
            throw $this->beyondLastTier($quantity);
        }

        return $this->charge($price, $amount, $quantity);
    }

    private function percentage(PlanFeaturePrice $price, FeatureUsage $usage, int $included): FeatureCharge
    {
        if ($usage->payments === null) {
            throw new PricingException('A percentage price needs the value of each payment.');
        }
        if ($usage->currency !== $price->currency) {
            throw new PricingException(
                sprintf('Cannot apply a price in %s to payments in %s.', $price->currency, $usage->currency)
            );
        }
        if ($price->rate === null) {
            throw new PricingException('A percentage price needs a rate.');
        }
        $rate = Decimal::toScaled($price->rate);
        $fixed = (int) $price->fixed_amount;
        $min = $price->min_amount === null ? null : (int) $price->min_amount;
        $max = $price->max_amount === null ? null : (int) $price->max_amount;
        if ($min !== null && $max !== null && $min > $max) {
            throw new PricingException('min_amount cannot be greater than max_amount.');
        }

        // A payment of 0 moves no money, so it does not owe the minimum and does not use up a free one.
        $payments = array_values(array_filter($usage->payments));
        $payments = array_slice($payments, intdiv($included, Decimal::SCALE));

        $amount = 0;
        foreach ($payments as $payment) {
            // Rounded per payment, so that the total matches what each payment shows.
            $commission = Decimal::divide($payment * $rate, 100 * Decimal::SCALE) + $fixed;
            $commission = max($commission, $min ?? $commission);
            $amount += min($commission, $max ?? $commission);
        }

        return $this->charge($price, $amount, count($payments) * Decimal::SCALE, null, [
            'payments_total' => array_sum($payments),
            'rate' => Decimal::toString($rate),
            'fixed_amount' => $fixed,
            'min_amount' => $min,
            'max_amount' => $max,
        ]);
    }

    private function tierCost(PriceTier $tier, int $quantity): int
    {
        return $tier->flatAmount + $this->unitsCost($quantity, $tier->unitAmount);
    }

    private function unitsCost(int $quantity, int $unitAmount): int
    {
        return Decimal::divide($quantity * $unitAmount, Decimal::SCALE);
    }

    private function charge(
        PlanFeaturePrice $price,
        int $amount,
        int $quantity,
        ?int $unitAmount = null,
        array $meta = []
    ): FeatureCharge {
        return new FeatureCharge(
            $amount,
            $price->currency,
            Decimal::toString($quantity),
            $unitAmount,
            ['pricing_model' => $price->getPricingModel()->value] + $meta
        );
    }

    private function beyondLastTier(int $quantity): PricingException
    {
        return new PricingException(
            sprintf('No tier covers a quantity of %s.', Decimal::toString($quantity))
        );
    }
}
