<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Career page -> [alphastar-career] (why join, benefits, teams, hiring process), replacing the
 * placeholder text. The page is found by its URL slug, so ids may differ between servers.
 */
return new class extends Migration
{
    private const CONTENT = '[alphastar-career][/alphastar-career]';

    public function up(): void
    {
        $id = DB::table('slugs')->where('key', 'career')->where('reference_type', 'like', '%Page%')->value('reference_id');

        if (! $id) {
            return;
        }

        DB::table('pages')->where('id', $id)->update(['content' => self::CONTENT, 'template' => 'full-width', 'updated_at' => now()]);

        if (Schema::hasTable('pages_translations')) {
            DB::table('pages_translations')->where('pages_id', $id)->update(['content' => self::CONTENT]);
        }

        Cache::flush();
    }

    public function down(): void
    {
        // The previous placeholder text: restore from a database backup.
    }
};
