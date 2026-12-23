<?php

declare(strict_types=1);

namespace Marktic\BillingPlans\PlanFeaturePrices\Models;

use Marktic\BillingPlans\AbstractBase\Models\BillingPlanRecordManager;
use Marktic\BillingPlans\Utility\BillingPlansModels;
use Marktic\BillingPlans\Utility\PackageConfig;

/**
 * Class PlanFeaturePrices
 * @package Marktic\BillingPlans\PlanFeaturePrices\Models
 *
 * @method PlanFeaturePrice getNew($data = [])
 * @method PlanFeaturePrice findOne($id)
 * @method PlanFeaturePrice[] findAll()
 */
class PlanFeaturePrices extends BillingPlanRecordManager
{
    public const TABLE = 'mkt_billing_plan_feature_prices';
    public const CONTROLLER = 'mkt_billing_plans-plan_feature_prices';

    protected function generateTable(): string
    {
        return PackageConfig::tableName(BillingPlansModels::PLAN_FEATURE_PRICES, self::TABLE);
    }

    protected function generateController(): string
    {
        return self::CONTROLLER;
    }
}
