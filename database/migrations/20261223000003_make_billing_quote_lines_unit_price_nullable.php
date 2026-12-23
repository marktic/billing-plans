<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Commissions and tiers have no single price per unit.
 */
final class MakeBillingQuoteLinesUnitPriceNullable extends AbstractMigration
{
    public function up(): void
    {
        $this->table('mkt_billing_quote_lines')
            ->changeColumn('unit_price', 'integer', ['signed' => true, 'null' => true])
            ->update();
    }

    public function down(): void
    {
        $this->execute('UPDATE mkt_billing_quote_lines SET unit_price = 0 WHERE unit_price IS NULL');
        $this->table('mkt_billing_quote_lines')
            ->changeColumn('unit_price', 'integer', ['signed' => true, 'null' => false])
            ->update();
    }
}
