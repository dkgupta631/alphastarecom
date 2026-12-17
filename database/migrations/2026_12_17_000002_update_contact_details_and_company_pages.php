<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * New company contact details (footer + Contact page) and the redesigned About / Contact pages.
 *
 * - Theme Options (every language): phone, email and address, including the contact info boxes.
 * - Contact page  -> [alphastar-contact] (details cards, message form, office map).
 * - About us page -> [alphastar-about]   (who we are, services, how it works).
 * Pages are found by their URL slug, so ids may differ between servers.
 */
return new class extends Migration
{
    private const REPLACE = [
        '+60 163 126 375' => '+(971) 55 541 7598',
        'info@wz-biz.com' => 'nitin@alphastarsolutions.com',
        'Block C2-1-2, Megan Avenue 1, No: 189, Jalan Tun Razak , KLCC, 50400, Kuala Lumpur, Malaysia.' => 'Compass Building, Al Shohada Road, AL Hamra Industrial Zone-FZ, Ras Al Khaimah, United Arab Emirates.',
    ];

    private const PAGES = [
        'contact' => '[alphastar-contact][/alphastar-contact]',
        'about-us' => '[alphastar-about][/alphastar-about]',
    ];

    public function up(): void
    {
        foreach (self::REPLACE as $old => $new) {
            DB::table('settings')
                ->where('key', 'like', 'theme-%')
                ->where('value', 'like', '%'.$old.'%')
                ->update(['value' => DB::raw('REPLACE(`value`, '.DB::getPdo()->quote($old).', '.DB::getPdo()->quote($new).')'), 'updated_at' => now()]);
        }

        foreach (self::PAGES as $slug => $content) {
            $id = $this->pageId($slug);
            if (! $id) {
                continue;
            }

            DB::table('pages')->where('id', $id)->update(['content' => $content, 'template' => 'full-width', 'updated_at' => now()]);

            if (Schema::hasTable('pages_translations')) {
                DB::table('pages_translations')->where('pages_id', $id)->update(['content' => $content]);
            }
        }

        Cache::flush();
    }

    public function down(): void
    {
        // Previous page content and contact details: restore from a database backup.
    }

    private function pageId(string $slug): ?int
    {
        $id = DB::table('slugs')
            ->where('key', $slug)
            ->where('reference_type', 'like', '%Page%')
            ->value('reference_id');

        return $id ? (int) $id : null;
    }
};
