<?php

// ACLEDA XPAY (E-Commerce KHQR + Card Scheme, Secure Web Redirect).
// Credentials come from .env only. UAT host: epaymentuat.acledabank.com.kh
return [
    'enabled' => env('ACLEDA_ENABLED', false),
    'base_url' => env('ACLEDA_BASE_URL', 'https://epaymentuat.acledabank.com.kh'),
    'merchant_path' => env('ACLEDA_MERCHANT_PATH', 'EPENH'),
    'merchant_name' => env('ACLEDA_MERCHANT_NAME', 'EPENH'),
    'merchant_id' => env('ACLEDA_MERCHANT_ID', ''),
    'login_id' => env('ACLEDA_LOGIN_ID', ''),
    'password' => env('ACLEDA_PASSWORD', ''),
    'secret' => env('ACLEDA_SECRET', ''),
    'api_path' => 'XPAYConnectorServiceInterfaceImplV2/XPAYConnectorServiceInterfaceImplV2RS',
    'payment_page' => 'paymentPage.jsp',
    'expiry_minutes' => (int) env('ACLEDA_EXPIRY_MINUTES', 10),
    // purchaseDesc: max 16 characters, English only.
    'description' => env('ACLEDA_DESCRIPTION', 'AlphaStarEcom Order'),
    // Third-party pay links use this explicit environment without customer login.
    'paylink_profile' => env('ACLEDA_PAYLINK_PROFILE', 'sandbox'),
    // Other existing ACLEDA flows retain the sandbox email list (comma separated).
    'sandbox_emails' => env('ACLEDA_SANDBOX_EMAILS', ''),
    'sandbox' => [
        'base_url' => env('ACLEDA_SANDBOX_BASE_URL', 'https://epaymentuat.acledabank.com.kh'),
        'merchant_path' => env('ACLEDA_SANDBOX_MERCHANT_PATH', env('ACLEDA_MERCHANT_PATH', 'EPENH')),
        'merchant_name' => env('ACLEDA_SANDBOX_MERCHANT_NAME', env('ACLEDA_MERCHANT_NAME', 'EPENH')),
        'merchant_id' => env('ACLEDA_SANDBOX_MERCHANT_ID', ''),
        'login_id' => env('ACLEDA_SANDBOX_LOGIN_ID', env('ACLEDA_LOGIN_ID', '')),
        'password' => env('ACLEDA_SANDBOX_PASSWORD', env('ACLEDA_PASSWORD', '')),
        'secret' => env('ACLEDA_SANDBOX_SECRET', ''),
    ],
    'connect_timeout' => 5,
    'request_timeout' => 20,
];
