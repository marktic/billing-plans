<?php

declare(strict_types=1);

namespace Marktic\BillingPlans\Pricing\Dto;

use Marktic\BillingPlans\Pricing\Decimal;
use Marktic\BillingPlans\Pricing\Exceptions\PricingException;
use Marktic\BillingPlans\UsageEvents\Models\UsageEvent;

/**
 * What a customer used of one feature in one period: a quantity, or a list of payments.
 */
final class FeatureUsage
{
    /**
     * @param int[]|null $payments
     */
    private function __construct(
        /** Scaled, see Decimal. */
        public readonly int $quantity,
        public readonly ?array $payments = null,
        public readonly ?string $currency = null
    ) {
    }

    public static function ofQuantity(int|float|string $quantity): self
    {
        return new self(Decimal::toScaled($quantity));
    }

    /**
     * @param iterable<int> $amounts value of each payment, in the smallest currency unit
     */
    public static function ofPayments(iterable $amounts, string $currency): self
    {
        $payments = [];
        foreach ($amounts as $amount) {
            if ($amount < 0) {
                throw new PricingException('The value of a payment cannot be negative.');
            }
            $payments[] = (int) $amount;
        }

        return new self(count($payments) * Decimal::SCALE, $payments, $currency);
    }

    /**
     * Quantity left after consume, refund and set events, given in chronological order.
     *
     * @param iterable<UsageEvent> $events
     */
    public static function quantityFromEvents(iterable $events): self
    {
        $total = 0;
        foreach ($events as $event) {
            $quantity = Decimal::toScaled($event->quantity);
            $total = match ($event->event_type) {
                UsageEvent::TYPE_CONSUME => $total + $quantity,
                UsageEvent::TYPE_REFUND => $total - $quantity,
                UsageEvent::TYPE_SET => $quantity,
                default => throw new PricingException(sprintf('Unknown event type "%s".', $event->event_type)),
            };
        }

        return new self($total);
    }

    /**
     * Payments recorded as consume events. Refund events are left out: the commission of a
     * refunded payment is kept.
     *
     * @param iterable<UsageEvent> $events
     */
    public static function paymentsFromEvents(iterable $events, string $currency): self
    {
        $amounts = [];
        foreach ($events as $event) {
            if ($event->event_type === UsageEvent::TYPE_REFUND) {
                continue;
            }
            if ($event->event_type !== UsageEvent::TYPE_CONSUME || $event->amount === null) {
                throw new PricingException('A payment must be a consume event with an amount.');
            }
            if ($event->currency !== $currency) {
                throw new PricingException(
                    sprintf('Expected payments in %s, got one in "%s".', $currency, $event->currency)
                );
            }
            $amounts[] = (int) $event->amount;
        }

        return self::ofPayments($amounts, $currency);
    }
}
