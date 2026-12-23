<?php

declare(strict_types=1);

namespace Marktic\BillingPlans\Tests\Pricing;

use Marktic\BillingPlans\Pricing\Decimal;
use Marktic\BillingPlans\Pricing\Dto\FeatureUsage;
use Marktic\BillingPlans\Pricing\Exceptions\PricingException;
use Marktic\BillingPlans\Tests\AbstractTest;
use Marktic\BillingPlans\UsageEvents\Models\UsageEvent;

class FeatureUsageTest extends AbstractTest
{
    public function testQuantityFromEvents(): void
    {
        $usage = FeatureUsage::quantityFromEvents([
            $this->event('consume', '10.0000'),
            $this->event('set', '4.0000'),
            $this->event('consume', '2.5000'),
            $this->event('refund', '1.0000'),
        ]);

        self::assertSame('5.5000', Decimal::toString($usage->quantity));
    }

    public function testRefundsKeepTheCommission(): void
    {
        $usage = FeatureUsage::paymentsFromEvents([
            $this->event('consume', '1', '5000', 'EUR'),
            $this->event('refund', '1', '5000', 'EUR'),
        ], 'EUR');

        self::assertSame([5000], $usage->payments);
    }

    /**
     * @dataProvider invalidPaymentsProvider
     */
    public function testRejectsInvalidPayments(string $type, ?string $amount, ?string $currency): void
    {
        $this->expectException(PricingException::class);
        FeatureUsage::paymentsFromEvents([$this->event($type, '1', $amount, $currency)], 'EUR');
    }

    public function invalidPaymentsProvider(): array
    {
        return [
            'no amount' => ['consume', null, 'EUR'],
            'other currency' => ['consume', '100', 'RON'],
            'set event' => ['set', '100', 'EUR'],
            'negative' => ['consume', '-100', 'EUR'],
        ];
    }

    private function event(string $type, string $quantity, ?string $amount = null, ?string $currency = null): UsageEvent
    {
        $event = new UsageEvent();
        $event->fill([
            'event_type' => $type,
            'quantity' => $quantity,
            'amount' => $amount,
            'currency' => $currency,
        ]);

        return $event;
    }
}
