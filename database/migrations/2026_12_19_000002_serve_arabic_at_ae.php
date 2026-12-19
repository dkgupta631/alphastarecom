<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Serve Arabic (UAE flag) at /ae instead of /ar. Only the URL key changes: lang_code stays
 * "ar", so its translations, menus and widgets keep working
 * (see CheckoutLocaleServiceProvider::URL_LOCALE_ALIASES). English stays the default.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->setArabicUrlKey('ae');
    }

    public function down(): void
    {
        $this->setArabicUrlKey('ar');
    }

    private function setArabicUrlKey(string $key): void
    {
        if (! Schema::hasTable('languages')) {
            return;
        }

        DB::table('languages')->where('lang_code', 'ar')->update(['lang_locale' => $key]);

        Cache::flush();
    }
};
