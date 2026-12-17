<?php
/**
 * AlphaStarEcom VIP Portal – configuration
 * Upload folder "vipp" into public_html/public/  →  https://khbiz.org/vipp/login
 */
defined('VIPP') || exit;

return [
    // URL path the portal lives under (no trailing slash)
    'base_path'        => '/vipp',

    // Laravel .env of khbiz.org – DB credentials are read from here (nothing is duplicated)
    // public_html/public/vipp/app/config.php  ->  public_html/.env
    'env_path'         => dirname(__DIR__, 3) . '/.env',

    // Optional DB overrides (leave null to use .env values)
    'db_host'          => null,
    'db_port'          => null,
    'db_name'          => null,
    'db_user'          => null,
    'db_pass'          => null,

    // Who may log in:
    //  'vip'  = customers flagged as VIP (ec_customers.vendor_secret_key is set by the pay link) + allowed_emails
    //  'all'  = any active AlphaStarEcom customer
    //  'list' = only the emails in allowed_emails
    'access_mode'      => 'vip',
    'allowed_emails'   => [
        // 'partner@example.com',
    ],
    'blocked_emails'   => [],

    // Timezones
    'display_timezone' => 'Asia/Phnom_Penh',
    'db_timezone'      => null,          // null = auto (Botble setting "time_zone" → APP_TIMEZONE → UTC)

    'default_currency' => 'USD',
    'live_interval'    => 5,             // seconds between real-time refreshes
    'session_idle_min' => 60,            // auto-logout after inactivity
    'max_login_tries'  => 5,             // per email+IP, then locked for lockout_min
    'lockout_min'      => 15,

    // Branding
    'brand_name'       => 'AlphaStarEcom',
    'portal_title'     => 'AlphaStarEcom Portal',
    'logo_url'         => '/storage/whatsapp-image-2026-05-14-at-101240-am-removebg-preview.png', // AlphaStarEcom logo (empty = text logo)
    'login_badges'     => ['VISA', 'MASTERCARD', 'KHQR'],
    'site_url'         => 'https://khbiz.org',
    'forgot_url'       => 'https://khbiz.org/customer/password/request',
    'support_email'    => '',
];