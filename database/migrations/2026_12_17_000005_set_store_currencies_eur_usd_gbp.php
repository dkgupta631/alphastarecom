<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The store offers three currencies: EUR, USD and GBP (VND and NGN are removed).
 *
 * Product prices stay stored in USD (the default currency); Botble converts every price,
 * the cart, shipping, taxes and the checkout total with the exchange rates below.
 * Rates: European Central Bank reference rates of 17 Dec 2026 (1 USD = 0.9336 EUR = 0.7828 GBP).
 * Update them in Admin -> Ecommerce -> Settings -> Currencies.
 */
return new class extends Migration
{
    private const CURRENCIES = [
        // title => [symbol, order, exchange rate against USD]
        'EUR' => ['€', 0, 0.9336],
        'USD' => ['$', 1, 1],
        'GBP' => ['£', 2, 0.7828],
    ];

    public function up(): void
    {
        foreach (self::CURRENCIES as $title => [$symbol, $order, $rate]) {
            $values = [
                'symbol' => $symbol,
                'is_prefix_symbol' => 1,
                'decimals' => 2,
                'number_format_style' => 'western',
                'space_between_price_and_currency' => 0,
                'order' => $order,
                'is_default' => $title === 'USD' ? 1 : 0,
                'exchange_rate' => $rate,
                'updated_at' => now(),
            ];

            if (DB::table('ec_currencies')->where('title', $title)->exists()) {
                DB::table('ec_currencies')->where('title', $title)->update($values);
            } else {
                DB::table('ec_currencies')->insert(['title' => $title, 'created_at' => now()] + $values);
            }
        }

        DB::table('ec_currencies')->whereNotIn('title', array_keys(self::CURRENCIES))->delete();

        Cache::flush();
    }

    public function down(): void
    {
        // Data update only; the previous currencies are in the database backup.
    }
};
