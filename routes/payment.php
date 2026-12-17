<?php

use App\Http\Controllers\PaymentController;
use App\Http\Controllers\VipPaymentController;
use App\Http\Middleware\VipCheckoutAutoSubmit;
use Botble\Theme\Facades\Theme;
use Illuminate\Support\Facades\Route;

/*
 * VIP payment form + pay link (restored 2026-11-21 from the 2026-11-18 snapshot):
 * auto-login by email, picks products for the amount, opens /checkoutt/{token},
 * saves base64_encode(callbackurl) to ec_customers.vendor_secret_key,
 * thank-you / failure page then redirect to the callback URL after 20 s (ResultForward).
 * Signed partner / charity links from the 2026-11-18 release still go to PaymentController.
 */
Route::middleware('web')->prefix('payment')->name('payment.page.')->group(function (): void {
    Route::get('page', [VipPaymentController::class, 'page'])->name('form');
    Route::post('page', [VipPaymentController::class, 'submit'])->middleware('throttle:20,1')->name('submit');
    Route::get('go', [VipPaymentController::class, 'go'])->middleware('throttle:20,1')->name('go');

    Route::get('partner', [PaymentController::class, 'partner'])
        ->middleware('throttle:20,1')->name('partner');

    // Keep accepting previously issued charity links while they expire.
    if (strlen(config('charity_paylink.secret', '')) >= 32) {
        Route::get('charity', [PaymentController::class, 'charity'])
            ->middleware('throttle:20,1')->name('charity');
    }
});

// VIP checkout page: same design as /checkout/{token}, URL /checkoutt/{token} (locale prefix e.g. /th/ works too)
Theme::registerRoutes(function (): void {
    Route::get('checkoutt/{token}', [VipPaymentController::class, 'vipCheckout'])
        ->middleware(VipCheckoutAutoSubmit::class)
        ->name('public.checkoutt.information');
});
