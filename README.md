# billing-plans
Add plan and feature with usage tracking for your SAAS application

## Pricing a feature

`mkt_billing_plan_prices` holds the subscription fee of a plan. What a customer pays for using a
feature is set in `mkt_billing_plan_feature_prices`, with one of these pricing models:

| `pricing_model` | Example | Columns |
|---|---|---|
| `percentage` | 3% of every payment, but no less than 1 EUR | `rate`, `fixed_amount`, `min_amount`, `max_amount` |
| `per_unit` | 45 EUR per seat, at least 3 seats | `unit_amount`, `min_quantity` |
| `volume` | up to 500 records 30 EUR, up to 1000 records 40 EUR | `tiers` |
| `graduated` | first 100 at 1 EUR each, the next ones at 0.80 EUR | `tiers` |

Amounts are integers in the smallest currency unit. `rate` is a percentage: `3` means 3%.

### Commission on payments

```php
$price->fill([
    'plan_feature_id' => $planFeature->id,
    'currency' => 'EUR',
    'pricing_model' => 'percentage',
    'rate' => 3,
    'min_amount' => 100,
]);

$usage = FeatureUsage::ofPayments([1000, 10000], 'EUR');
$charge = $planFeature->calculateCharge($usage, $planPrice);

$charge->amount;            // 400: 1 EUR for the first payment, 3 EUR for the second
$charge->toQuoteLineData(); // quantity, unit_price, subtotal and meta of a quote line
```

To build the usage from the database, record each payment as a `consume` usage event with its value
in `amount` and `currency`, then call `FeatureUsage::paymentsFromEvents($events, 'EUR')`.

- The minimum, the maximum and rounding apply to each payment, not to the total.
- A payment of 0 is not charged.
- Refund events do not give the commission back.
- `included_amount` on the plan feature is the number of payments free of commission.

### Tiers

`tiers` is a list ordered by `up_to`, which is inclusive. Leave `up_to` out of the last tier for no
limit; otherwise a larger quantity throws a `PricingException`.

```php
'tiers' => [
    ['up_to' => 500, 'flat_amount' => 3000],
    ['up_to' => 1000, 'flat_amount' => 4000],
    ['unit_amount' => 4],
]
```

### Which price applies

Set `plan_price_id` when the price depends on the billing interval, such as 45 EUR per seat monthly
and 35 EUR per seat when billed yearly (stored as 42000, the amount for the whole interval). A price without
`plan_price_id` applies to every interval in its currency. With neither, `price_per_unit` of the plan
feature is used.
