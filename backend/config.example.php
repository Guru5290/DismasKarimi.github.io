<?php
/**
 * Copy to /home/CPANEL_USER/config.php.
 * Never commit the live file or put it inside public_html.
 */
return [
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'CPANEL_USER_portfolio',
        'user' => 'CPANEL_USER_dbuser',
        'pass' => 'REPLACE_OUTSIDE_GIT',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'base_url' => 'https://dismaskarimi.com',
        'public_email' => 'info@dismaskarimi.com',
        'hmac_key' => 'GENERATE_A_LONG_RANDOM_SECRET_OUTSIDE_GIT',
        'session_name' => 'dk_portfolio_session',
        'calcom_url' => 'https://cal.com/REPLACE-WITH-YOUR-HANDLE/consultation',
        'vendor_autoload' => __DIR__ . '/private/vendor/autoload.php',
    ],
    'uploads' => ['max_bytes' => 26214400],
];
