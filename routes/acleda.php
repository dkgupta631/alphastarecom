<?php

use App\Http\Controllers\AcledaPaymentController;
use App\Http\Controllers\DirectPaymentController;
use Illuminate\Support\Facades\Route;

// Customer browser: signed hand-off to ACLEDA, and signed result page (normal web/session stack).
Route::middleware(['web', 'throttle:60,1'])->prefix('payment/acleda')->name('acleda.')->group(function (): void {
    Route::get('redirect/{reference}', [AcledaPaymentController::class, 'redirect'])->middleware('signed')->name('redirect');
    Route::get('result/{reference}', [AcledaPaymentController::class, 'result'])->middleware('signed')->name('result');
});

// Bank-originated requests: no session / CSRF stack. Results are always verified with getTxnStatus.
Route::middleware(['throttle:120,1'])->prefix('payment/acleda')->name('acleda.')->group(function (): void {
    Route::match(['get', 'post'], 'direct/return/{reference}', [DirectPaymentController::class, 'returned'])
        ->whereUuid('reference')->name('direct.return');
    // successUrlToReturn + errorUrl (bank appends _paymentresult, _resultCode, … as query string)
    Route::match(['get', 'post'], 'return/{reference}', [AcledaPaymentController::class, 'returned'])
        ->whereUuid('reference')->name('return');
    // Merchant Callback URL to register with ACLEDA: https://khbiz.org/payment/acleda/callback
    Route::match(['get', 'post'], 'callback', [AcledaPaymentController::class, 'callback'])->name('callback');
});
