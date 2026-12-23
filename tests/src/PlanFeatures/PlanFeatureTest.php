<?php

declare(strict_types=1);

namespace Marktic\BillingPlans\Tests\PlanFeatures;

use Marktic\BillingPlans\PlanFeatures\Models\PlanFeature;
use Marktic\BillingPlans\PlanPrices\Models\PlanPrice;
use Marktic\BillingPlans\Pricing\Dto\FeatureUsage;
use Marktic\BillingPlans\Pricing\Exceptions\PricingException;
use Marktic\BillingPlans\Tests\AbstractTest;

class PlanFeatureTest extends AbstractTest
{
    public function testMostSpecificPriceWins(): void
    {
        $feature = $this->feature(['price_per_unit' => 1], [
            self::price(['pricing_model' => 'per_unit', 'unit_amount' => 9900, 'currency' => 'USD']),
            self::price(['pricing_model' => 'per_unit', 'unit_amount' => 4500]),
            self::price(['pricing_model' => 'per_unit', 'unit_amount' => 42000, 'plan_price_id' => '7']),
        ]);

        self::assertSame(42000, $this->amount($feature, 7, 'EUR'));
        self::assertSame(4500, $this->amount($feature, 8, 'EUR'));
        self::assertSame(1, $this->amount($feature, 8, 'RON'));
    }

    public function testFallsBackToPricePerUnitAboveIncludedAmount(): void
    {
        $feature = $this->feature(['price_per_unit' => '250', 'included_amount' => '2.0000']);

        self::assertSame(750, $this->amount($feature, 1, 'EUR', 5));
    }

    public function testFailsWithoutAPrice(): void
    {
        $this->expectException(PricingException::class);
        $this->amount($this->feature([]), 1, 'EUR');
    }

    private function amount(PlanFeature $feature, int $planPriceId, string $currency, int $quantity = 1): int
    {
        $planPrice = new PlanPrice();
        $planPrice->fill(['id' => $planPriceId, 'currency' => $currency]);

        return $feature->calculateCharge(FeatureUsage::ofQuantity($quantity), $planPrice)->amount;
    }

    private function feature(array $data, array $prices = []): PlanFeature
    {
        $feature = new class () extends PlanFeature {
            public array $testPrices = [];

            public function getPlanFeaturePrices(): array
            {
                return $this->testPrices;
            }
        };
        $feature->fill($data);
        $feature->testPrices = $prices;

        return $feature;
    }
}
