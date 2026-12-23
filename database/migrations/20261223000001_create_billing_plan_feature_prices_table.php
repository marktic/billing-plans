<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateBillingPlanFeaturePricesTable extends AbstractMigration
{
    public function up(): void
    {
        $table_name = 'mkt_billing_plan_feature_prices';
        if ($this->hasTable($table_name)) {
            return;
        }

        $this->table($table_name, ['id' => false, 'primary_key' => 'id'])
            ->addColumn('id', 'biginteger', ['identity' => true, 'signed' => false])
            ->addColumn('plan_feature_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('plan_price_id', 'biginteger', ['signed' => false, 'null' => true])
            ->addColumn('currency', 'char', ['limit' => 3, 'null' => false])
            ->addColumn('pricing_model', 'string', ['limit' => 20, 'default' => 'per_unit', 'null' => false])
            ->addColumn('unit_amount', 'integer', ['signed' => true, 'null' => true])
            ->addColumn('rate', 'decimal', ['precision' => 7, 'scale' => 4, 'null' => true])
            ->addColumn('fixed_amount', 'integer', ['signed' => true, 'null' => true])
            ->addColumn('min_amount', 'integer', ['signed' => true, 'null' => true])
            ->addColumn('max_amount', 'integer', ['signed' => true, 'null' => true])
            ->addColumn('min_quantity', 'decimal', ['precision' => 12, 'scale' => 4, 'null' => true])
            ->addColumn('tiers', 'json', ['null' => true])
            ->addTimestamps()
            ->addIndex(['plan_price_id'])
            ->addIndex(['plan_feature_id', 'plan_price_id', 'currency'], [
                'unique' => true,
                'name' => 'mkt_billing_plan_feature_prices_feature_price_currency_unique',
            ])
            ->addForeignKey('plan_feature_id', 'mkt_billing_plan_features', 'id', [
                'delete' => 'CASCADE',
                'update' => 'NO_ACTION',
            ])
            ->addForeignKey('plan_price_id', 'mkt_billing_plan_prices', 'id', [
                'delete' => 'CASCADE',
                'update' => 'NO_ACTION',
            ])
            ->create();
    }

    // Not change(): the hasTable() guard would also skip the drop on rollback.
    public function down(): void
    {
        $this->table('mkt_billing_plan_feature_prices')->drop()->save();
    }
}
