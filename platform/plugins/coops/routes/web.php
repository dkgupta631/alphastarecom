<?php

use Botble\Base\Facades\AdminHelper;
use Illuminate\Support\Facades\Route;

Route::group(['namespace' => 'Botble\Coops\Http\Controllers'], function (): void {
    AdminHelper::registerRoutes(function (): void {
        Route::group(['prefix' => 'coops', 'as' => 'coops.'], function (): void {
            Route::get('', 'CoopController@index')->name('index')->permission('coops.index');
            Route::post('table', 'CoopController@index')->name('table')->permission('coops.index');
            Route::get('create', 'CoopController@create')->name('create')->permission('coops.create');
            Route::post('', 'CoopController@store')->name('store')->permission('coops.create');
            Route::get('{coop}/edit', 'CoopController@edit')->name('edit')->permission('coops.edit');
            Route::put('{coop}', 'CoopController@update')->name('update')->permission('coops.edit');
            Route::delete('{coop}', 'CoopController@destroy')->name('destroy')->permission('coops.destroy');
            Route::get('{coop}/review', 'CoopController@review')->name('review')->permission('coops.review');
            Route::put('{coop}/approve', 'CoopController@approve')->name('approve')->permission('coops.review');
            Route::put('{coop}/reject', 'CoopController@reject')->name('reject')->permission('coops.review');
            Route::get('{coop}/stores', 'CoopController@viewStores')->name('stores')->permission('coops.index');
            Route::get('{coop}/members', 'CoopController@viewMembers')->name('members')->permission('coops.index');
            Route::delete('{coop}/members/{member}', 'CoopController@deleteMember')->name('members.delete')->permission('coops.index');
            Route::post('send-test-mail', 'CoopController@sendTestMail')->name('send-test-mail')->permission('coops.index');
        });
    });
});

Route::middleware('web')->group(function (): void {
    Route::group(['namespace' => 'Botble\Coops\Http\Controllers\Fronts'], function (): void {
        Route::get('coops', 'PublicCoopController@index')->name('coops.public.index');
        Route::get('coops/register', 'PublicCoopController@create')->name('coops.register');
        Route::post('coops/register', 'PublicCoopController@store')->name('coops.register.store');
    });
});
