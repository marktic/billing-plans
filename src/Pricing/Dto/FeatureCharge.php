<?php

declare(strict_types=1);

namespace Marktic\BillingPlans\Pricing\Dto;

/**
 * The cost of a feature for one period.
 */
final class FeatureCharge
{
    public function __construct(
        /** In the smallest currency unit. */
        public readonly int $amount,
        public readonly string $currency,
        /** Billed quantity, or number of billed payments, as a decimal string. */
        public readonly string $quantity,
        /** Null when there is no single price per unit. */
        public readonly ?int $unitAmount = null,
        /** How the amount was obtained. */
        public readonly array $meta = []
    ) {
    }

    /**
     * Attributes for a QuoteLine, with meta encoded for its JSON column.
     */
    public function toQuoteLineData(): array
    {
        return [
            'quantity' => $this->quantity,
            'unit_price' => $this->unitAmount,
            'subtotal' => $this->amount,
            'meta' => json_encode($this->meta, JSON_THROW_ON_ERROR),
        ];
    }
}
