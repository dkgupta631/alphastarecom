<?php

namespace Botble\Coops\Providers;

use Botble\Base\Facades\DashboardMenu;
use Botble\Base\Facades\EmailHandler;
use Botble\Base\Supports\DashboardMenuItem;
use Botble\Base\Supports\ServiceProvider;
use Botble\Base\Traits\LoadAndPublishDataTrait;

class CoopsServiceProvider extends ServiceProvider
{
    use LoadAndPublishDataTrait;

    public function boot(): void
    {
        if (! is_plugin_active('ecommerce')) {
            return;
        }

        if (! defined('COOPS_MODULE_SCREEN_NAME')) {
            define('COOPS_MODULE_SCREEN_NAME', 'coops');
        }

        $this
            ->setNamespace('plugins/coops')
            ->loadAndPublishConfigurations(['permissions', 'email'])
            ->loadMigrations()
            ->loadAndPublishTranslations()
            ->loadAndPublishViews()
            ->publishAssets()
            ->loadRoutes();

        DashboardMenu::default()->beforeRetrieving(function (): void {
            DashboardMenu::make()->registerItem(
                DashboardMenuItem::make()
                    ->id('cms-plugins-coops')
                    ->priority(1)
                    ->name('plugins/coops::coops.menu_name')
                    ->icon('ti ti-users-group')
                    ->route('coops.index')
                    ->permissions(['coops.index'])
            );
        });

        $this->app->booted(function (): void {
            EmailHandler::addTemplateSettings(COOPS_MODULE_SCREEN_NAME, config('plugins.coops.email', []));
        });
    }
}
