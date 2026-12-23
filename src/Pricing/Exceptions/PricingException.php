<?php

declare(strict_types=1);

namespace Marktic\BillingPlans\Pricing\Exceptions;

/**
 * The price is misconfigured, or it does not cover the usage it was given.
 */
class PricingException extends \DomainException
{
}
