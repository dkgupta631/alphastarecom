<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Arabic (UAE flag, right-to-left) in the language switcher, at /ar/... URLs.
 *
 * Translations: lang/ar.json, lang/_content.ar.json, lang/ar/*.php, Botble's bundled Arabic
 * and platform/plugins/coops/resources/lang/ar. Theme options fall back to the default language.
 *
 * Like every other language, Arabic gets its own copy of the default language's menus
 * (main menu + footer link columns), the main-menu location and the theme widgets.
 * Menu labels are translated on the fly from lang/_content.ar.json.
 */
return new class extends Migration
{
    private const CODE = 'ar';

    private const MENU = 'Botble\\Menu\\Models\\Menu';

    private const LOCATION = 'Botble\\Menu\\Models\\MenuLocation';

    public function up(): void
    {
        $values = [
            'lang_name' => 'العربية',
            'lang_locale' => 'ar',
            'lang_flag' => 'ae',
            'lang_is_default' => 0,
            'lang_is_rtl' => 1,
        ];

        if (DB::table('languages')->where('lang_code', self::CODE)->exists()) {
            DB::table('languages')->where('lang_code', self::CODE)->update($values);
        } else {
            DB::table('languages')->insert($values + [
                'lang_code' => self::CODE,
                'lang_order' => (int) DB::table('languages')->max('lang_order') + 1,
            ]);
        }

        $source = (string) DB::table('languages')->where('lang_is_default', 1)->value('lang_code');
        if ($source && $source !== self::CODE) {
            $menuIds = $this->copyMenus($source);
            $this->copyMenuLocations($source, $menuIds);
            $this->copyWidgets($source);
        }

        Cache::flush();
    }

    public function down(): void
    {
        $menuIds = DB::table('language_meta')->where('lang_meta_code', self::CODE)->where('reference_type', self::MENU)->pluck('reference_id');
        $locationIds = DB::table('language_meta')->where('lang_meta_code', self::CODE)->where('reference_type', self::LOCATION)->pluck('reference_id');

        DB::table('menu_nodes')->whereIn('menu_id', $menuIds)->delete();
        DB::table('menu_locations')->whereIn('id', $locationIds)->delete();
        DB::table('menus')->whereIn('id', $menuIds)->delete();
        DB::table('language_meta')->where('lang_meta_code', self::CODE)->delete();
        DB::table('widgets')->where('theme', $this->widgetTheme(self::CODE))->delete();
        DB::table('languages')->where('lang_code', self::CODE)->delete();

        Cache::flush();
    }

    /** @return array<int, int> source menu id => Arabic menu id */
    private function copyMenus(string $source): array
    {
        $map = [];

        foreach (DB::table('language_meta')->where('lang_meta_code', $source)->where('reference_type', self::MENU)->get() as $meta) {
            $existing = DB::table('language_meta')->where('lang_meta_code', self::CODE)
                ->where('reference_type', self::MENU)->where('lang_meta_origin', $meta->lang_meta_origin)->value('reference_id');
            if ($existing) {
                $map[$meta->reference_id] = (int) $existing;

                continue;
            }

            $menu = DB::table('menus')->find($meta->reference_id);
            if (! $menu) {
                continue;
            }

            $newId = DB::table('menus')->insertGetId([
                'name' => $menu->name,
                'slug' => $menu->slug.'-'.self::CODE,
                'status' => $menu->status,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $map[$menu->id] = $newId;

            $this->copyNodes($menu->id, $newId);

            DB::table('language_meta')->insert([
                'lang_meta_code' => self::CODE,
                'lang_meta_origin' => $meta->lang_meta_origin,
                'reference_id' => $newId,
                'reference_type' => self::MENU,
            ]);
        }

        return $map;
    }

    private function copyNodes(int $fromMenu, int $toMenu, int $fromParent = 0, int $toParent = 0): void
    {
        $nodes = DB::table('menu_nodes')->where('menu_id', $fromMenu)->where('parent_id', $fromParent)->orderBy('position')->get();

        foreach ($nodes as $node) {
            $row = (array) $node;
            unset($row['id']);
            $row['menu_id'] = $toMenu;
            $row['parent_id'] = $toParent;
            $row['created_at'] = $row['updated_at'] = now();

            $this->copyNodes($fromMenu, $toMenu, $node->id, DB::table('menu_nodes')->insertGetId($row));
        }
    }

    private function copyMenuLocations(string $source, array $menuIds): void
    {
        foreach (DB::table('language_meta')->where('lang_meta_code', $source)->where('reference_type', self::LOCATION)->get() as $meta) {
            $exists = DB::table('language_meta')->where('lang_meta_code', self::CODE)
                ->where('reference_type', self::LOCATION)->where('lang_meta_origin', $meta->lang_meta_origin)->exists();
            $location = DB::table('menu_locations')->find($meta->reference_id);

            if ($exists || ! $location || ! isset($menuIds[$location->menu_id])) {
                continue;
            }

            $newId = DB::table('menu_locations')->insertGetId([
                'menu_id' => $menuIds[$location->menu_id],
                'location' => $location->location,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('language_meta')->insert([
                'lang_meta_code' => self::CODE,
                'lang_meta_origin' => $meta->lang_meta_origin,
                'reference_id' => $newId,
                'reference_type' => self::LOCATION,
            ]);
        }
    }

    private function copyWidgets(string $source): void
    {
        $target = $this->widgetTheme(self::CODE);
        if (DB::table('widgets')->where('theme', $target)->exists()) {
            return;
        }

        $theme = (string) (DB::table('settings')->where('key', 'theme')->value('value') ?: 'martfury');
        foreach (DB::table('widgets')->where('theme', $theme)->get() as $widget) {
            $row = (array) $widget;
            unset($row['id']);
            $row['theme'] = $target;
            $row['created_at'] = $row['updated_at'] = now();
            DB::table('widgets')->insert($row);
        }
    }

    private function widgetTheme(string $code): string
    {
        return (DB::table('settings')->where('key', 'theme')->value('value') ?: 'martfury').'-'.$code;
    }
};
