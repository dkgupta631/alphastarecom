<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rebrand stored display text from "KHBiz" to "AlphaStarEcom".
 *
 * Changes only what visitors and admins see (site title, SEO text, store name, page content,
 * the demo vendor's name and store link, the hidden support-charge product's SKU).
 * Not touched: the licence domain, the ACLEDA merchant code, customer emails and
 * order / payment history.
 */
return new class extends Migration
{
    private const BRAND = 'AlphaStarEcom';

    /** Settings whose value must stay exactly as issued by a third party. */
    private const KEEP_SETTINGS = ['license_domain', 'payment_acleda_gateway_merchant_code'];

    private const OLD_SKU = 'KHBIZ-TECH-SUPPORT';

    private const NEW_SKU = 'ALPHASTARECOM-TECH-SUPPORT';

    private const OLD_STORE_SLUG = 'khbiz-pg-demo-vendor';

    private const NEW_STORE_SLUG = 'alphastarecom-pg-demo-vendor';

    public function up(): void
    {
        DB::table('settings')
            ->whereNotIn('key', self::KEEP_SETTINGS)
            ->where('value', 'like', '%khbiz%')
            ->update(['value' => $this->replaced('value'), 'updated_at' => now()]);

        if (Schema::hasTable('pages')) {
            DB::table('pages')->where('content', 'like', '%khbiz%')
                ->update(['content' => $this->replaced('content')]);
        }

        if (Schema::hasTable('mp_stores')) {
            DB::table('mp_stores')->where('name', 'like', '%khbiz%')
                ->update(['name' => $this->replaced('name')]);
        }

        // Display name only: the account's email address is its login and stays as it is.
        DB::table('ec_customers')->where('name', 'like', '%khbiz%')
            ->update(['name' => $this->replaced('name')]);

        DB::table('ec_products')->where('sku', self::OLD_SKU)->update(['sku' => self::NEW_SKU]);

        $this->renameSlug(self::OLD_STORE_SLUG, self::NEW_STORE_SLUG);

        Cache::flush();
    }

    public function down(): void
    {
        // Text replacements cannot be undone exactly; restore those from a database backup.
        DB::table('ec_products')->where('sku', self::NEW_SKU)->update(['sku' => self::OLD_SKU]);
        $this->renameSlug(self::NEW_STORE_SLUG, self::OLD_STORE_SLUG);
        Cache::flush();
    }

    /** REPLACE() is case-sensitive, so each spelling in use is replaced in turn. */
    private function replaced(string $column)
    {
        $sql = "`{$column}`";
        foreach (['KHBiz', 'KHBIZ', 'Khbiz', 'KhBiz', 'khbiz'] as $old) {
            $sql = "REPLACE({$sql}, '{$old}', '".self::BRAND."')";
        }

        return DB::raw($sql);
    }

    private function renameSlug(string $from, string $to): void
    {
        if (DB::table('slugs')->where('key', $to)->exists()) {
            return;
        }

        DB::table('slugs')->where('key', $from)->update(['key' => $to, 'updated_at' => now()]);
    }
};
