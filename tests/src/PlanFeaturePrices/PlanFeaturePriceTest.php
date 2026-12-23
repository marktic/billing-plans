<?php

declare(strict_types=1);

namespace Marktic\BillingPlans\Tests\PlanFeaturePrices;

use Marktic\BillingPlans\Tests\AbstractTest;

class PlanFeaturePriceTest extends AbstractTest
{
    /**
     * @dataProvider namesProvider
     */
    public function testGetName(array $data, string $expected): void
    {
        self::assertSame($expected, self::price($data)->getName());
    }

    public function namesProvider(): array
    {
        return [
            [['pricing_model' => 'percentage', 'rate' => '3.0000', 'min_amount' => 100], '3%, min EUR 1.00'],
            [
                ['pricing_model' => 'percentage', 'rate' => '2.9000', 'fixed_amount' => 30, 'max_amount' => 500],
                '2.9% + EUR 0.30, max EUR 5.00',
            ],
            [['pricing_model' => 'per_unit', 'unit_amount' => 3500], 'EUR 35.00 / unit'],
            [['pricing_model' => 'volume'], 'EUR volume'],
        ];
    }

    public function testTiersAreStoredAsJson(): void
    {
        $price = self::price(['tiers' => [['up_to' => 50, 'flat_amount' => 900]]]);

        self::assertSame('[{"up_to":50,"flat_amount":900}]', $price->tiers);
        self::assertSame(900, $price->getPriceTiers()[0]->flatAmount);
    }
}
