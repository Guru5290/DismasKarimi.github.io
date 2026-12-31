<?php
declare(strict_types=1);

namespace DK;

final class AuthController
{
    public static function csrf(): never
    {
        Api::respond(['csrf_token' => Api::csrfToken()]);
    }

    public static function me(): never
    {
        $user = Api::requireAdmin();
        Api::respond(['authenticated' => true, 'user' => [
            'id' => (int)$user['id'],
            'email' => $user['email'],
            'display_name' => $user['display_name'],
        ]]);
    }

    public static function login(array $data): never
    {
        Api::requireCsrf();

        $email = strtolower(trim((string)($data['email'] ?? '')));
        $password = (string)($data['password'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 1 || strlen($password) > 1024) {
            Api::fail('Email or password is incorrect.', 401);
        }

        $stmt = Api::db()->prepare(
            'SELECT id,email,display_name,password_hash,session_version,is_active,
                    failed_login_attempts,locked_until
             FROM users WHERE email=:email LIMIT 1'
        );
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        $dummyHash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        if (!$user) {
            password_verify($password, $dummyHash);
            Api::fail('Email or password is incorrect.', 401);
        }

        if (!empty($user['locked_until']) && strtotime($user['locked_until'] . ' UTC') > time()) {
            Api::fail('Login is temporarily unavailable. Try again later.', 429);
        }

        $valid = (int)$user['is_active'] === 1 &&
            password_verify($password, (string)$user['password_hash']);

        if (!$valid) {
            $attempts = (int)$user['failed_login_attempts'] + 1;
            $lock = $attempts >= 5 ? gmdate('Y-m-d H:i:s', time() + 900) : null;
            $update = Api::db()->prepare(
                'UPDATE users SET failed_login_attempts=:attempts,locked_until=:locked WHERE id=:id'
            );
            $update->execute(['attempts' => min($attempts, 65535),'locked' => $lock,'id' => $user['id']]);
            Api::fail('Email or password is incorrect.', 401);
        }

        session_regenerate_id(true);
        $now = time();
        $_SESSION = [
            'admin_id' => (int)$user['id'],
            'session_version' => (int)$user['session_version'],
            'csrf_token' => bin2hex(random_bytes(32)),
            'authenticated_at' => $now,
            'last_activity' => $now,
            'last_regenerated' => $now,
        ];

        $update = Api::db()->prepare(
            'UPDATE users SET failed_login_attempts=0,locked_until=NULL,last_login_at=UTC_TIMESTAMP() WHERE id=:id'
        );
        $update->execute(['id' => $user['id']]);

        Api::respond(['authenticated' => true, 'csrf_token' => $_SESSION['csrf_token'], 'user' => [
            'id' => (int)$user['id'],
            'email' => $user['email'],
            'display_name' => $user['display_name'],
        ]]);
    }

    public static function logout(): never
    {
        Api::requireAdmin();
        Api::requireCsrf();
        Api::clearSession();
        Api::respond(['logged_out' => true]);
    }
}
