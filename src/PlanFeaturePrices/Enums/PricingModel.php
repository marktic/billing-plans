<?php

declare(strict_types=1);

namespace Marktic\BillingPlans\PlanFeaturePrices\Enums;

/**
 * How the usage of a feature is turned into money.
 */
enum PricingModel: string
{
    /** Every billable unit costs unit_amount: "35 EUR per seat". */
    case PerUnit = 'per_unit';

    /** The tier reached by the whole quantity prices all of it: "up to 500 records: 30 EUR". */
    case Volume = 'volume';

    /** Each tier prices only the units that fall inside it. */
    case Graduated = 'graduated';

    /** A commission on every payment: "3%, but no less than 1 EUR". */
    case Percentage = 'percentage';
}
