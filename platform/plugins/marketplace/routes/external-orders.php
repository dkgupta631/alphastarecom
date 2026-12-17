<?php

use Botble\Base\Facades\AdminHelper;
use Botble\Marketplace\Http\Controllers\API\ExternalOrderController as ApiController;
use Botble\Marketplace\Http\Controllers\ExternalOrderDashboardController as DashboardController;
use Botble\Marketplace\Http\Middleware\AuthenticateVendorApiKey;
use Botble\Marketplace\Http\Middleware\LocaleMiddleware;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/marketplace/external-orders')->middleware(['api', 'throttle:vendor-external-orders', AuthenticateVendorApiKey::class])->group(function (): void {
    Route::post('', [ApiController::class, 'store']);
    Route::post('pay-links', [\App\Services\Acleda\PartnerPayLink::class, 'issue']);
    Route::get('{reference}', [ApiController::class, 'show']);
    Route::get('{reference}/payment-status', [ApiController::class, 'paymentStatus']);
});

Route::middleware(['web', 'signed', 'throttle:30,1'])->prefix('external-orders/payment')->name('marketplace.external-payment.')->group(function (): void {
    // Retain old signed URLs while they expire; external links now use guest checkout.
    Route::get('{reference}/customer', [\Botble\Marketplace\Http\Controllers\ExternalOrderPaymentController::class, 'customer'])->name('customer');
    Route::post('{reference}/customer/start', [\Botble\Marketplace\Http\Controllers\ExternalOrderPaymentController::class, 'start'])->name('customer-start');
    Route::get('{reference}', [\Botble\Marketplace\Http\Controllers\ExternalOrderPaymentController::class, 'show'])->name('show');
    Route::post('{reference}/start', [\Botble\Marketplace\Http\Controllers\ExternalOrderPaymentController::class, 'start'])->name('start');
    Route::get('{reference}/status', [\Botble\Marketplace\Http\Controllers\ExternalOrderPaymentController::class, 'status'])->name('status');
    Route::post('{reference}/refresh', [\Botble\Marketplace\Http\Controllers\ExternalOrderPaymentController::class, 'refresh'])->name('refresh');
    Route::get('{reference}/return', [\Botble\Marketplace\Http\Controllers\ExternalOrderPaymentController::class, 'returned'])->name('return');
});

$dashboardRoutes = function (): void {
    Route::get('', [DashboardController::class, 'index'])->name('index');
    Route::get('keys', [DashboardController::class, 'keys'])->name('keys');
    Route::post('keys', [DashboardController::class, 'issueKey'])->middleware('throttle:10,1')->name('keys.issue');
    Route::post('keys/{id}/revoke', [DashboardController::class, 'revokeKey'])->name('keys.revoke');
    Route::get('{reference}', [DashboardController::class, 'show'])->name('show');
    Route::post('{reference}/pay', [DashboardController::class, 'pay'])->middleware('throttle:10,1')->name('pay');
};

Route::group(['prefix' => config('plugins.marketplace.general.vendor_panel_dir', 'vendor') . '/external-orders',
    'as' => 'marketplace.vendor.external-orders.', 'middleware' => ['web', 'core', 'vendor', LocaleMiddleware::class]], $dashboardRoutes);

AdminHelper::registerRoutes(function () use ($dashboardRoutes): void {
    Route::group(['permission' => 'customers.edit'], function (): void {
        Route::post('marketplaces/vendors/{id}/website', [\Botble\Marketplace\Http\Controllers\VendorController::class, 'updateWebsite'])
            ->name('marketplace.vendors.website')->middleware('throttle:10,1');
    });
    Route::group(['prefix' => 'marketplace/external-orders', 'as' => 'marketplace.external-orders.',
        'permission' => 'marketplace.external-orders.manage'], $dashboardRoutes);
});
