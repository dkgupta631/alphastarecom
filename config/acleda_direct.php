<?php

return [
    // Dedicated file cache: technical state must never fall back to the database.
    'store' => 'acleda_direct',
    'retention_hours' => 24,
    'currency' => env('ACLEDA_DIRECT_CURRENCY', 'USD'),
];
