<?php

use App\Services\Acleda\DirectPaymentRelay;
use App\Services\Acleda\PartnerPaymentCallback;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Artisan::command('acleda:retry-partner-callbacks', function (PartnerPaymentCallback $delivery) {
    $delivery->retryDue();
})->purpose('Deliver pending ACLEDA partner payment callbacks')->everyMinute()->withoutOverlapping(5);

Artisan::command('acleda:retry-direct-payments', function (DirectPaymentRelay $relay) {
    $relay->retryDue();
})->purpose('Verify direct gateway sessions, retry vendor notifications and expire technical state')->everyMinute()->withoutOverlapping(5);
