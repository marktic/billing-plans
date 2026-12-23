<?php

declare(strict_types=1);

namespace Marktic\BillingPlans\PlanFeatures\Models;

use Marktic\BillingPlans\AbstractBase\Models\BillingPlanRecord;
use Marktic\BillingPlans\PlanFeaturePrices\Enums\PricingModel;
use Marktic\BillingPlans\PlanFeaturePrices\Models\PlanFeaturePrice;
use Marktic\BillingPlans\PlanPrices\Models\PlanPrice;
use Marktic\BillingPlans\Pricing\Actions\CalculateFeatureCharge;
use Marktic\BillingPlans\Pricing\Dto\FeatureCharge;
use Marktic\BillingPlans\Pricing\Dto\FeatureUsage;
use Marktic\BillingPlans\Pricing\Exceptions\PricingException;

/**
 * Class PlanFeature
 * @package Marktic\BillingPlans\PlanFeatures\Models
 *
 * @property int $id
 * @property int $plan_id
 * @property int $feature_id
 * @property float|null $included_amount
 * @property int|null $price_per_unit
 * @property bool $postpaid
 * @property string|null $reset_period
 * @property int $reset_interval
 * @property int|null $max_overage
 * @property string $created_at
 * @property string $updated_at
 *
 * @method PlanFeaturePrice[] getPlanFeaturePrices()
 */
class PlanFeature extends BillingPlanRecord
{
    /**
     * What the customer owes for this feature when subscribed to $planPrice.
     */
    public function calculateCharge(FeatureUsage $usage, PlanPrice $planPrice): FeatureCharge
    {
        $price = $this->findPriceFor($planPrice);
        if ($price === null) {
            throw new PricingException(
                sprintf('Plan feature %s has no price in %s.', $this->id, $planPrice->currency)
            );
        }

        return (new CalculateFeatureCharge())->handle($price, $usage, $this->included_amount ?? 0);
    }

    /**
     * A price set for this exact plan price wins over one for the whole plan,
     * which wins over price_per_unit.
     */
    public function findPriceFor(PlanPrice $planPrice): ?PlanFeaturePrice
    {
        $general = null;
        foreach ($this->getPlanFeaturePrices() as $price) {
            if ($price->currency !== $planPrice->currency) {
                continue;
            }
            if ($price->plan_price_id === null) {
                $general ??= $price;
            } elseif ((int) $price->plan_price_id === (int) $planPrice->id) {
                return $price;
            }
        }
        if ($general !== null || $this->price_per_unit === null) {
            return $general;
        }

        $price = new PlanFeaturePrice();
        $price->fill([
            'currency' => $planPrice->currency,
            'pricing_model' => PricingModel::PerUnit->value,
            'unit_amount' => $this->price_per_unit,
        ]);

        return $price;
    }
}
