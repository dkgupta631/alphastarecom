<?php

/*
|--------------------------------------------------------------------------
| AlphaStarEcom Payment API (ACLEDA Pay) — platform clients
|--------------------------------------------------------------------------
| Only platform codes listed here can call /api/acleda/v1/checkout.
|
| secret          If set, every request must carry "signature" =
|                 hex HMAC-SHA256(secret, "platform_code|reference|amount|callback_url")
|                 and every callback we send is signed the same way (X-KHBiz-Signature).
| callback_hosts  If not empty, callback_url host must be one of these (or a sub-domain).
|                 An empty list allows any public HTTPS host.
|
| To add a platform, copy the KHBIZTEST block with a new code, name, secret env key and hosts.
*/

return [
    'enabled' => env('ACLEDA_API_ENABLED', true),

    // ACLEDA channel used for API payments: 'card' = ACLEDA Pay (cards / account / mobile), 'khqr' = KHQR
    'channel' => env('ACLEDA_API_CHANNEL', 'card'),

    'min_amount' => 0.01,
    'max_amount' => 10000,

    // Highest quantity allowed on one order line when matching the amount
    'max_line_quantity' => 999,

    // How many earlier API product combinations to avoid repeating
    'recent_combinations' => 300,

    // Allow http:// callback URLs (keep false in production)
    'allow_http_callback' => false,

    'platforms' => [
        'KHBIZTEST' => [
            'name' => 'AlphaStarEcom test platform',
            'active' => true,
            'secret' => env('ACLEDA_API_KHBIZTEST_SECRET', ''),
            'callback_hosts' => [],
        ],
    ],
];
