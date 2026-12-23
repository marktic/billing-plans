<?php

declare(strict_types=1);

namespace Marktic\BillingPlans\PlanFeaturePrices\Models;

use Marktic\BillingPlans\AbstractBase\Models\BillingPlanRecord;
use Marktic\BillingPlans\PlanFeaturePrices\Enums\PricingModel;
use Marktic\BillingPlans\Pricing\Dto\PriceTier;
use Marktic\BillingPlans\Pricing\Exceptions\PricingException;

/**
 * Class PlanFeaturePrice
 * @package Marktic\BillingPlans\PlanFeaturePrices\Models
 *
 * All amounts are integers in the smallest currency unit.
 *
 * @property int $id
 * @property int $plan_feature_id
 * @property int|null $plan_price_id null applies to every interval of the plan
 * @property string $currency
 * @property string $pricing_model one of PricingModel
 * @property int|null $unit_amount per_unit: price of one unit
 * @property string|null $rate percentage: 3 means 3%
 * @property int|null $fixed_amount percentage: added to every payment
 * @property int|null $min_amount percentage: lowest commission for one payment
 * @property int|null $max_amount percentage: highest commission for one payment
 * @property string|null $min_quantity lowest quantity billed
 * @property string|null $tiers volume and graduated: JSON list, can be set as an array, see PriceTier
 * @property string $created_at
 * @property string $updated_at
 */
class PlanFeaturePrice extends BillingPlanRecord
{
    public function transformInboundValue($key, $value)
    {
        if ($key === 'tiers' && is_array($value)) {
            return json_encode($value, JSON_THROW_ON_ERROR);
        }

        return parent::transformInboundValue($key, $value);
    }

    public function getPricingModel(): PricingModel
    {
        return PricingModel::tryFrom((string) $this->pricing_model)
            ?? throw new PricingException(sprintf('Unknown pricing model "%s".', $this->pricing_model));
    }

    /**
     * @return PriceTier[]
     */
    public function getPriceTiers(): array
    {
        return PriceTier::listFrom(json_decode($this->tiers ?? '[]', true, 512, JSON_THROW_ON_ERROR));
    }

    public function getName(): string
    {
        $model = $this->getPricingModel();
        if ($model === PricingModel::PerUnit) {
            return $this->formatAmount($this->unit_amount) . ' / unit';
        }
        if ($model !== PricingModel::Percentage) {
            return $this->currency . ' ' . $model->value;
        }

        $name = (float) $this->rate . '%';
        if ($this->fixed_amount) {
            $name .= ' + ' . $this->formatAmount($this->fixed_amount);
        }
        if ($this->min_amount !== null) {
            $name .= ', min ' . $this->formatAmount($this->min_amount);
        }
        if ($this->max_amount !== null) {
            $name .= ', max ' . $this->formatAmount($this->max_amount);
        }

        return $name;
    }

    private function formatAmount($amount): string
    {
        return $this->currency . ' ' . number_format((int) $amount / 100, 2);
    }
}
