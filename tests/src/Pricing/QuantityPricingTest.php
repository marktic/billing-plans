<?php

declare(strict_types=1);

namespace Marktic\BillingPlans\Tests\Pricing;

use Marktic\BillingPlans\Pricing\Actions\CalculateFeatureCharge;
use Marktic\BillingPlans\Pricing\Dto\FeatureUsage;
use Marktic\BillingPlans\Pricing\Exceptions\PricingException;
use Marktic\BillingPlans\Tests\AbstractTest;

class QuantityPricingTest extends AbstractTest
{
    /**
     * vomevolunteer.com: a price per seat, with a minimum number of seats on the larger plans.
     *
     * @dataProvider seatsProvider
     */
    public function testSeats(array $price, int $seats, int $expected): void
    {
        self::assertSame($expected, $this->amount($price + ['pricing_model' => 'per_unit'], $seats));
    }

    public function seatsProvider(): array
    {
        return [
            'Pro, monthly' => [['unit_amount' => 4500], 2, 9000],
            'Pro, 35 a month billed yearly' => [['unit_amount' => 42000], 2, 84000],
            'Enterprise, below the minimum of 3' => [['unit_amount' => 66000, 'min_quantity' => '3.0000'], 1, 198000],
            'Enterprise, above the minimum' => [['unit_amount' => 66000, 'min_quantity' => '3.0000'], 4, 264000],
        ];
    }

    /**
     * volgistics.com: the size of the account decides the price of the records and of the add-ons.
     */
    public function testAccountSizeWithAddOns(): void
    {
        $volunteers = $this->brackets([50 => 900, 100 => 1800, 200 => 2400, 500 => 3000, 1000 => 4000]);
        $archive = $this->brackets([50 => 0, 100 => 100, 200 => 500, 500 => 800, 1000 => 1000]);
        $portal = $this->brackets([50 => 300, 100 => 600, 200 => 800, 500 => 1000, 1000 => 1300]);
        $documents = $this->brackets([50 => 200, 100 => 300, 200 => 400, 500 => 500, 1000 => 700]);
        $operators = ['pricing_model' => 'per_unit', 'unit_amount' => 1000];

        $total = $this->amount($volunteers, 800)
            + $this->amount($archive, 1000)
            + $this->amount($operators, 5, 2)
            + 2 * $this->amount($portal, 800)
            + $this->amount($documents, 800);

        self::assertSame(11300, $total);
        self::assertSame(3000, $this->amount($volunteers, 500));
        self::assertSame(4000, $this->amount($volunteers, 501));
        self::assertSame(0, $this->amount($operators, 1, 2));
        self::assertSame(0, $this->amount($volunteers, 0));
    }

    public function testVolumeRejectsAQuantityBeyondTheLastTier(): void
    {
        $this->expectException(PricingException::class);
        $this->amount($this->brackets([50 => 900]), 51);
    }

    public function testGraduated(): void
    {
        $price = ['pricing_model' => 'graduated', 'tiers' => [
            ['up_to' => 10, 'unit_amount' => 100],
            ['up_to' => 20, 'unit_amount' => 80, 'flat_amount' => 50],
            ['up_to' => null, 'unit_amount' => 50],
        ]];

        self::assertSame(0, $this->amount($price, 0));
        self::assertSame(1000, $this->amount($price, 10));
        self::assertSame(1000 + 50 + 80, $this->amount($price, 11));
        self::assertSame(1000 + 50 + 800 + 250, $this->amount($price, 25));
    }

    public function testGraduatedRejectsAQuantityBeyondTheLastTier(): void
    {
        $this->expectException(PricingException::class);
        $this->amount(['pricing_model' => 'graduated', 'tiers' => [['up_to' => 10, 'unit_amount' => 1]]], 11);
    }

    public function testFractionalQuantity(): void
    {
        self::assertSame(38, $this->amount(['pricing_model' => 'per_unit', 'unit_amount' => 15], '2.5'));
    }

    /**
     * @dataProvider invalidTiersProvider
     */
    public function testRejectsInvalidTiers(array $tiers): void
    {
        $this->expectException(PricingException::class);
        $this->amount(['pricing_model' => 'volume', 'tiers' => $tiers], 1);
    }

    public function invalidTiersProvider(): array
    {
        return [
            'none' => [[]],
            'not ordered' => [[['up_to' => 10], ['up_to' => 5]]],
            'no limit before the last' => [[['up_to' => null], ['up_to' => 5]]],
        ];
    }

    public function testRejectsAnUnknownModel(): void
    {
        $this->expectException(PricingException::class);
        $this->amount(['pricing_model' => 'magic'], 1);
    }

    private function brackets(array $flatAmounts): array
    {
        $tiers = [];
        foreach ($flatAmounts as $upTo => $flatAmount) {
            $tiers[] = ['up_to' => $upTo, 'flat_amount' => $flatAmount];
        }

        return ['pricing_model' => 'volume', 'tiers' => $tiers];
    }

    private function amount(array $price, int|string $quantity, int $included = 0): int
    {
        return (new CalculateFeatureCharge())
            ->handle(self::price($price), FeatureUsage::ofQuantity($quantity), $included)
            ->amount;
    }
}
