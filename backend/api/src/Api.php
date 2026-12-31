<?php
declare(strict_types=1);

namespace DK;

use PDO;
use Throwable;

final class Api
{
    private static ?PDO $pdo = null;
    public static array $config = [];

    public static function db(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $db = self::$config['db'] ?? [];
        foreach (['host', 'name', 'user', 'pass'] as $key) {
            if (!array_key_exists($key, $db) || $db[$key] === '') {
                throw new \RuntimeException('Database configuration is incomplete.');
            }
        }

        $charset = $db['charset'] ?? 'utf8mb4';
        $port = (int)($db['port'] ?? 3306);
        $dsn = 'mysql:host=' . $db['host'] . ';port=' . $port .
            ';dbname=' . $db['name'] . ';charset=' . $charset;

        self::$pdo = new PDO($dsn, (string)$db['user'], (string)$db['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+00:00'",
        ]);
        return self::$pdo;
    }

    public static function respond(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function fail(string $message, int $status = 400): never
    {
        self::respond(['error' => $message], $status);
    }

    public static function body(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            self::fail('Request body must be a JSON object.', 400);
        }
        return $decoded;
    }

    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public static function requestPath(): string
    {
        $path = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
        $path = preg_replace('#^/api(?:/|$)#', '', $path) ?? '';
        return trim($path, '/');
    }

    public static function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string)$_SESSION['csrf_token'];
    }

    public static function requireCsrf(): void
    {
        self::requireSameOrigin();
        $provided = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $expected = (string)($_SESSION['csrf_token'] ?? '');
        if ($provided === '' || $expected === '' || !hash_equals($expected, $provided)) {
            self::fail('Your session token has expired. Refresh the page and try again.', 419);
        }
    }

    public static function requireSameOrigin(): void
    {
        $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
        $origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
        if ($origin !== '') {
            $originHost = strtolower((string)(parse_url($origin, PHP_URL_HOST) ?? ''));
            if ($originHost === '' || $host === '' || $originHost !== preg_replace('/:\d+$/', '', $host)) {
                self::fail('Cross-origin request rejected.', 403);
            }
            return;
        }

        $fetchSite = strtolower((string)($_SERVER['HTTP_SEC_FETCH_SITE'] ?? ''));
        if ($fetchSite === 'same-origin' || $fetchSite === 'same-site') {
            return;
        }

        $referer = (string)($_SERVER['HTTP_REFERER'] ?? '');
        $refererHost = strtolower((string)(parse_url($referer, PHP_URL_HOST) ?? ''));
        if ($refererHost === '' || $refererHost !== preg_replace('/:\d+$/', '', $host)) {
            self::fail('Request origin could not be verified.', 403);
        }
    }

    public static function requireAdmin(): array
    {
        $id = (int)($_SESSION['admin_id'] ?? 0);
        $version = (int)($_SESSION['session_version'] ?? 0);
        $now = time();
        $authenticatedAt = (int)($_SESSION['authenticated_at'] ?? 0);
        $lastActivity = (int)($_SESSION['last_activity'] ?? 0);

        // Eight-hour absolute lifetime and one-hour idle timeout.
        if ($id < 1 || $version < 1 || $authenticatedAt < 1 ||
            ($now - $authenticatedAt) > 28800 ||
            ($lastActivity < 1 || ($now - $lastActivity) > 3600)) {
            self::clearSession();
            self::fail('Your session has expired. Please sign in again.', 401);
        }

        $stmt = self::db()->prepare(
            'SELECT id,email,display_name,role,session_version,is_active
             FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch();

        if (!$user || (int)$user['is_active'] !== 1 ||
            (int)$user['session_version'] !== $version ||
            $user['role'] !== 'admin') {
            self::clearSession();
            self::fail('Your session is no longer valid. Please sign in again.', 401);
        }

        $_SESSION['last_activity'] = $now;
        if (($now - (int)($_SESSION['last_regenerated'] ?? 0)) > 900) {
            session_regenerate_id(true);
            $_SESSION['last_regenerated'] = $now;
        }
        return $user;
    }

    public static function clearSession(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'] ?: '/',
                'domain' => $params['domain'] ?? '',
                'secure' => (bool)$params['secure'],
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public static function appSecret(): string
    {
        $key = (string)(self::$config['app']['hmac_key'] ?? '');
        if (strlen($key) < 32 || str_contains($key, 'GENERATE_')) {
            throw new \RuntimeException('Application HMAC secret is not configured.');
        }
        return $key;
    }

    public static function ipHash(): string
    {
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        return hash_hmac('sha256', $ip, self::appSecret());
    }

    public static function validSlug(string $value): bool
    {
        return (bool)preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $value) && strlen($value) <= 180;
    }

    public static function slugify(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
        return trim(substr($value, 0, 180), '-');
    }

    public static function optionalUrl(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_string($value) || strlen($value) > 2048 ||
            !filter_var($value, FILTER_VALIDATE_URL) ||
            !in_array(strtolower((string)parse_url($value, PHP_URL_SCHEME)), ['http', 'https'], true)) {
            self::fail('A supplied URL is invalid.', 422);
        }
        return $value;
    }

    public static function uploadPath(mixed $value, string $field): ?string
    {
        $path = self::text($value, $field, 512);
        if ($path === null) return null;

        $uploadedFile = preg_match(
            '#^/uploads/(projects|posts)/[0-9]{4}/[0-9]{2}/[a-f0-9]{32}\.(jpg|jpeg|png|webp|avif|gif|mp4|m4v|webm|pdf|doc|docx|ppt|pptx|xls|xlsx|txt|md|zip)$#i',
            $path
        );
        $bundledAsset = preg_match(
            '#^/(waam|amr|chess)/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp|avif|gif|mp4|m4v|webm)$#i',
            $path
        );
        if (!$uploadedFile && !$bundledAsset) {
            self::fail($field . ' must reference an existing project asset or an admin upload.', 422);
        }
        return $path;
    }

    public static function text(mixed $value, string $field, int $max, bool $required = false): ?string
    {
        if (!is_string($value)) {
            if ($required) {
                self::fail($field . ' is required.', 422);
            }
            return null;
        }
        $value = trim($value);
        if (($required && $value === '') || mb_strlen($value) > $max) {
            self::fail($field . ' is missing or exceeds its allowed length.', 422);
        }
        return $value === '' ? null : $value;
    }

    public static function error(Throwable $error): never
    {
        error_log('[portfolio-api] ' . $error->getMessage());
        if ($error instanceof \PDOException && (string)$error->getCode() === '23000') {
            self::fail('That slug or record already exists.', 409);
        }
        self::fail('The server could not complete this request.', 500);
    }
}
