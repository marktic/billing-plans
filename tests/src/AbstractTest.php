<?php

declare(strict_types=1);

namespace Marktic\BillingPlans\Tests;

use Marktic\BillingPlans\PlanFeaturePrices\Models\PlanFeaturePrice;
use PHPUnit\Framework\TestCase;

abstract class AbstractTest extends TestCase
{
    protected static function price(array $data): PlanFeaturePrice
    {
        $price = new PlanFeaturePrice();
        $price->fill($data + ['currency' => 'EUR']);

        return $price;
    }
}
