<?php

use Botble\Media\Facades\RvMedia;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * New AlphaStarEcom logo everywhere: website header/footer (every language), checkout,
 * vendor dashboard, invoices, emails (they follow the theme logo), admin panel and favicons.
 *
 * The artwork ships with the theme (platform/themes/martfury/public/images/brand) and is
 * added to the media library under "general", so it also shows up in Admin -> Media.
 * PWA icons and favicon.ico are plain files in public/ and are deployed with the code.
 */
return new class extends Migration
{
    private const ADMIN_LOGO_CSS_MARKER = '/* alphastarecom-logo */';

    private const ADMIN_LOGO_CSS = self::ADMIN_LOGO_CSS_MARKER.'
img.navbar-brand-image { background: #fff; border-radius: 8px; padding: 4px 10px; box-sizing: content-box; }
.container-tight img.navbar-brand-image { max-height: 64px !important; padding: 8px 14px; }';

    public function up(): void
    {
        $logo = $this->mediaUrl('alphastarecom-logo.png', 'AlphaStarEcom logo');
        $icon = $this->mediaUrl('alphastarecom-icon.png', 'AlphaStarEcom icon');

        if (! $logo || ! $icon) {
            return;
        }

        $this->set('^theme-martfury-([A-Za-z_]+-)?logo$', $logo);
        $this->set('^theme-martfury-logo_(in_invoices|in_the_checkout_page|vendor_dashboard)$', $logo);
        $this->set('^theme-martfury-([A-Za-z_]+-)?favicon$', $icon);
        $this->set('^theme-martfury-([A-Za-z_]+-)?favicon_type$', 'image/png');

        foreach (['admin_logo' => $logo, 'admin_favicon' => $icon, 'admin_favicon_type' => 'image/png', 'admin_logo_max_height' => '36'] as $key => $value) {
            DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $value, 'updated_at' => now()]);
        }

        // The logo's navy lettering disappears on the dark admin bars and login panel: give it a white tile.
        $css = (string) DB::table('settings')->where('key', 'admin_appearance_custom_css')->value('value');
        if (! str_contains($css, self::ADMIN_LOGO_CSS_MARKER)) {
            DB::table('settings')->updateOrInsert(
                ['key' => 'admin_appearance_custom_css'],
                ['value' => trim($css."\n\n".self::ADMIN_LOGO_CSS), 'updated_at' => now()]
            );
        }

        // Invoices, checkout and vendor dashboard may not have their own row yet.
        foreach (['logo_in_invoices', 'logo_in_the_checkout_page', 'logo_vendor_dashboard'] as $key) {
            DB::table('settings')->updateOrInsert(['key' => 'theme-martfury-'.$key], ['value' => $logo, 'updated_at' => now()]);
        }

        Cache::flush();
    }

    public function down(): void
    {
        // Data update only; the previous values are in the database backup.
    }

    private function set(string $keyPattern, string $value): void
    {
        DB::table('settings')
            ->whereRaw('`key` REGEXP ?', [$keyPattern])
            ->update(['value' => $value, 'updated_at' => now()]);
    }

    /** Media-library path of a brand file, uploading it once. */
    private function mediaUrl(string $file, string $alt): ?string
    {
        $source = base_path('platform/themes/martfury/public/images/brand/'.$file);

        if (! File::exists($source)) {
            return null;
        }

        $name = pathinfo($file, PATHINFO_FILENAME);
        $existing = DB::table('media_files')->whereNull('deleted_at')->where('name', $name)->value('url');

        if ($existing) {
            return $existing;
        }

        // Upload a temporary copy so the theme's original file is never moved.
        $temp = storage_path('app/'.$file);
        File::copy($source, $temp);

        $folderId = (int) DB::table('media_folders')->where('slug', 'general')->whereNull('deleted_at')->value('id');
        $result = RvMedia::uploadFromPath($temp, $folderId, 'general');

        File::delete($temp);

        if (! empty($result['error'])) {
            throw new RuntimeException('Logo upload failed: '.($result['message'] ?? $file));
        }

        DB::table('media_files')->where('id', $result['data']->id)->update(['alt' => $alt]);

        return $result['data']->url;
    }
};
