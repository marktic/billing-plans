<?php

declare(strict_types=1);

namespace Marktic\BillingPlans\Tests\Pricing;

use Marktic\BillingPlans\Pricing\Actions\CalculateFeatureCharge;
use Marktic\BillingPlans\Pricing\Dto\FeatureCharge;
use Marktic\BillingPlans\Pricing\Dto\FeatureUsage;
use Marktic\BillingPlans\Pricing\Exceptions\PricingException;
use Marktic\BillingPlans\Tests\AbstractTest;

class CommissionTest extends AbstractTest
{
    /**
     * @dataProvider paymentsProvider
     */
    public function testThreePercentButNoLessThanOneEuro(array $payments, int $expected): void
    {
        $charge = $this->charge(['rate' => '3.0000', 'min_amount' => 100], $payments);

        self::assertSame($expected, $charge->amount);
    }

    public function paymentsProvider(): array
    {
        return [
            'below the minimum' => [[1000], 100],
            'just below the threshold' => [[3333], 100],
            'at the threshold' => [[3334], 100],
            'above the minimum' => [[10000], 300],
            'minimum applies to each payment, not to the total' => [[1000, 1000, 10000], 500],
            'payment smaller than the minimum' => [[50], 100],
            'free registration' => [[0], 0],
            'no payments' => [[], 0],
        ];
    }

    public function testFixedFeeAndMaximum(): void
    {
        $price = ['rate' => '2.9', 'fixed_amount' => 30, 'max_amount' => 500];

        self::assertSame(320, $this->charge($price, [10000])->amount);
        self::assertSame(500, $this->charge($price, [100000])->amount);
    }

    public function testEachPaymentIsRoundedHalfUp(): void
    {
        // 2.5% of 1.00 is 2.5 cents
        self::assertSame(9, $this->charge(['rate' => '2.5'], [100, 100, 100])->amount);
    }

    public function testFirstPaymentsCanBeFree(): void
    {
        $charge = $this->charge(['rate' => '3'], [0, 10000, 20000, 30000], '2');

        self::assertSame(900, $charge->amount);
        self::assertSame('1.0000', $charge->quantity);
    }

    public function testQuoteLineData(): void
    {
        $data = $this->charge(['rate' => '3', 'min_amount' => 100], [1000, 10000])->toQuoteLineData();

        self::assertSame('2.0000', $data['quantity']);
        self::assertNull($data['unit_price']);
        self::assertSame(400, $data['subtotal']);
        self::assertSame([
            'pricing_model' => 'percentage',
            'payments_total' => 11000,
            'rate' => '3.0000',
            'fixed_amount' => 0,
            'min_amount' => 100,
            'max_amount' => null,
        ], json_decode($data['meta'], true));
    }

    public function testRejectsPaymentsInAnotherCurrency(): void
    {
        $this->expectException(PricingException::class);
        $this->charge(['rate' => '3', 'currency' => 'RON'], [1000]);
    }

    public function testRejectsAPlainQuantity(): void
    {
        $this->expectException(PricingException::class);
        (new CalculateFeatureCharge())->handle(
            self::price(['pricing_model' => 'percentage', 'rate' => '3']),
            FeatureUsage::ofQuantity(5)
        );
    }

    public function testRejectsAMissingRate(): void
    {
        $this->expectException(PricingException::class);
        $this->charge(['min_amount' => 100], [1000]);
    }

    public function testRejectsAMinimumAboveTheMaximum(): void
    {
        $this->expectException(PricingException::class);
        $this->charge(['rate' => '3', 'min_amount' => 200, 'max_amount' => 100], [1000]);
    }

    private function charge(array $price, array $payments, string $included = '0'): FeatureCharge
    {
        return (new CalculateFeatureCharge())->handle(
            self::price($price + ['pricing_model' => 'percentage']),
            FeatureUsage::ofPayments($payments, 'EUR'),
            $included
        );
    }
}
