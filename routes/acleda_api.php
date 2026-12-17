<?php

use App\Http\Controllers\AcledaApiController;
use Illuminate\Support\Facades\Route;

// AlphaStarEcom Payment API (ACLEDA Pay). Stateless: no session / CSRF stack.
Route::prefix('api/acleda/v1')->name('acleda.api.')->group(function (): void {
    Route::match(['get', 'post'], 'checkout', [AcledaApiController::class, 'checkout'])
        ->middleware('throttle:30,1')->name('checkout');

    Route::match(['get', 'post'], 'status', [AcledaApiController::class, 'status'])
        ->middleware('throttle:60,1')->name('status');

    // Test receiver on our own platform, used by the demo link
    Route::match(['get', 'post'], 'callback-test', [AcledaApiController::class, 'callbackTest'])
        ->middleware('throttle:60,1')->name('callback-test');
});
