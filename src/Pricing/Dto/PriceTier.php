<?php

declare(strict_types=1);

namespace Marktic\BillingPlans\Pricing\Dto;

use Marktic\BillingPlans\Pricing\Decimal;
use Marktic\BillingPlans\Pricing\Exceptions\PricingException;

/**
 * One entry of PlanFeaturePrice::$tiers:
 * ['up_to' => 500, 'unit_amount' => 0, 'flat_amount' => 3000]
 *
 * up_to is inclusive; null, allowed only on the last tier, means no limit.
 */
final class PriceTier
{
    private function __construct(
        /** Scaled, see Decimal. */
        public readonly ?int $upTo,
        public readonly int $unitAmount,
        public readonly int $flatAmount
    ) {
    }

    /**
     * @return self[]
     */
    public static function listFrom(iterable $rows): array
    {
        $tiers = [];
        $previous = 0;
        foreach ($rows as $row) {
            if ($previous === null) {
                throw new PricingException('Only the last tier can have no limit.');
            }
            $upTo = isset($row['up_to']) ? Decimal::toScaled($row['up_to']) : null;
            if ($upTo !== null && $upTo <= $previous) {
                throw new PricingException('Tiers must be ordered by up_to, starting above 0.');
            }
            $tiers[] = new self($upTo, (int) ($row['unit_amount'] ?? 0), (int) ($row['flat_amount'] ?? 0));
            $previous = $upTo;
        }
        if ($tiers === []) {
            throw new PricingException('A tiered price needs at least one tier.');
        }

        return $tiers;
    }
}
