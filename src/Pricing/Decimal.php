<?php

declare(strict_types=1);

namespace Marktic\BillingPlans\Pricing;

use Marktic\BillingPlans\Pricing\Exceptions\PricingException;

/**
 * Quantities and rates have at most 4 decimals in the database. They are handled
 * as integers scaled by 10 000, so that no money is computed with floats.
 */
final class Decimal
{
    public const SCALE = 10000;

    public static function toScaled(int|float|string $value): int
    {
        $value = is_float($value) ? number_format($value, 4, '.', '') : trim((string) $value);
        if (!preg_match('/^(-?)(\d+)(?:\.(\d{1,4})0*)?$/', $value, $parts)) {
            throw new PricingException(sprintf('"%s" is not a number with at most 4 decimals.', $value));
        }
        $scaled = (int) $parts[2] * self::SCALE + (int) str_pad($parts[3] ?? '', 4, '0');

        return $parts[1] === '-' ? -$scaled : $scaled;
    }

    public static function toString(int $scaled): string
    {
        return sprintf(
            '%s%d.%04d',
            $scaled < 0 ? '-' : '',
            intdiv(abs($scaled), self::SCALE),
            abs($scaled) % self::SCALE
        );
    }

    /**
     * Divides rounding half away from zero.
     */
    public static function divide(int $value, int $divisor): int
    {
        $half = intdiv($divisor, 2);

        return intdiv($value < 0 ? $value - $half : $value + $half, $divisor);
    }
}
