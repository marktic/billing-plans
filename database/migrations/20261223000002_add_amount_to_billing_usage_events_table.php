<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddAmountToBillingUsageEventsTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('mkt_billing_usage_events')
            ->addColumn('amount', 'biginteger', ['signed' => true, 'null' => true, 'after' => 'quantity'])
            ->addColumn('currency', 'char', ['limit' => 3, 'null' => true, 'after' => 'amount'])
            ->update();
    }
}
