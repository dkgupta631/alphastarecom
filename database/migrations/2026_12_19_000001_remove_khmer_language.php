<?php

use Botble\Language\Models\Language;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Remove the Khmer language (/kh): the language itself, its menus, widgets, theme options and
 * content translations. English stays the default language.
 *
 * Not touched: customer, order, address and payment records.
 */
return new class extends Migration
{
    private const KHMER = 'kh';

    private const THEME = 'martfury';

    public function up(): void
    {
        if (! Schema::hasTable('languages')) {
            return;
        }

        // A default language must remain: never delete Khmer while it is the only/default one.
        if (DB::table('languages')->where('lang_code', self::KHMER)->where('lang_is_default', 1)->exists()) {
            $english = DB::table('languages')->where('lang_code', 'en_US')->value('lang_id');
            if (! $english) {
                return;
            }
            DB::table('languages')->update(['lang_is_default' => 0]);
            DB::table('languages')->where('lang_id', $english)->update(['lang_is_default' => 1]);
        }

        // The model's delete also removes its language meta (and so the Khmer menus and their
        // items), its theme options and its widgets.
        Language::query()->where('lang_code', self::KHMER)->get()->each->delete();

        // Anything left if the model events did not run.
        DB::table('language_meta')->where('lang_meta_code', self::KHMER)->delete();
        DB::table('settings')->where('key', 'like', 'theme-'.self::THEME.'-'.self::KHMER.'-%')->delete();
        DB::table('widgets')->where('theme', self::THEME.'-'.self::KHMER)->delete();

        foreach ($this->translationTables() as $table) {
            DB::table($table)->where('lang_code', self::KHMER)->delete();
        }

        Cache::flush();
    }

    public function down(): void
    {
        // Deleted rows cannot be rebuilt here; restore them from a database backup.
    }

    /** @return string[] */
    private function translationTables(): array
    {
        return collect(DB::select(
            "SELECT TABLE_NAME AS t FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = 'lang_code' AND TABLE_NAME LIKE '%\\_translations'"
        ))->pluck('t')->all();
    }
};
