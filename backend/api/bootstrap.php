<?php
declare(strict_types=1);
use DK\Api;
require_once __DIR__ . '/src/Api.php';

// Deployed path: /home/CPANEL_USER/public_html/api.
// Private config stays at /home/CPANEL_USER/config.php.
$configPath = getenv('DK_CONFIG_PATH') ?: dirname(__DIR__, 2) . '/config.php';
if (!is_file($configPath)) {
    http_response_code(503);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Server configuration has not been installed.']);
    exit;
}
$config = require $configPath;
if (!is_array($config)) {
    http_response_code(503);
    exit('Invalid server configuration.');
}
Api::$config = $config;
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
    (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_name((string)($config['app']['session_name'] ?? 'dk_portfolio_session'));
session_set_cookie_params([
    'lifetime' => 0, 'path' => '/', 'secure' => $https,
    'httponly' => true, 'samesite' => 'Lax',
]);
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_httponly', '1');
session_start();
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
$autoload = (string)($config['app']['vendor_autoload'] ??
    (dirname(__DIR__, 2) . '/private/vendor/autoload.php'));
if (is_file($autoload)) require_once $autoload;
