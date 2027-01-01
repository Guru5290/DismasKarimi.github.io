<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$configPath = getenv('DK_CONFIG_PATH') ?: dirname(__DIR__, 2) . '/config.php';
if (!is_file($configPath)) {
    fwrite(STDERR, "Missing private config.php." . PHP_EOL);
    exit(1);
}
$config = require $configPath;
$db = $config['db'] ?? [];
$dsn = 'mysql:host=' . $db['host'] . ';port=' . (int)($db['port'] ?? 3306) .
    ';dbname=' . $db['name'] . ';charset=' . ($db['charset'] ?? 'utf8mb4');
try {
    $pdo = new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (Throwable $error) {
    fwrite(STDERR, "Database connection failed. Check private config.php." . PHP_EOL);
    exit(1);
}
function ask(string $prompt): string {
    fwrite(STDOUT, $prompt);
    return trim((string)fgets(STDIN));
}
$email = strtolower(ask('Administrator email: '));
$name = ask('Display name: ');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '' || mb_strlen($name) > 120) {
    fwrite(STDERR, "A valid email and display name are required." . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, 'Administrator password (minimum 14 characters): ');
$hidden = false;
if (function_exists('exec') && DIRECTORY_SEPARATOR === '/') {
    $unused = [];
    $exitCode = 1;
    exec('stty -echo 2>/dev/null', $unused, $exitCode);
    $hidden = ($exitCode === 0);
}
try {
    $password = trim((string)fgets(STDIN));
} finally {
    if ($hidden) {
        $unused = [];
        exec('stty echo 2>/dev/null', $unused);
    }
}
fwrite(STDOUT, PHP_EOL);
if (strlen($password) < 14 || strlen($password) > 1024) {
    fwrite(STDERR, "Password must contain between 14 and 1024 characters." . PHP_EOL);
    exit(1);
}

$stmt = $pdo->prepare('SELECT id FROM users WHERE email=:email LIMIT 1');
$stmt->execute(['email' => $email]);
if ($stmt->fetch()) {
    fwrite(STDERR, "An account with that email already exists." . PHP_EOL);
    exit(1);
}
$count = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
if ($count > 0) {
    fwrite(STDERR, "An administrator already exists. No second account was created." . PHP_EOL);
    exit(1);
}
$insert = $pdo->prepare(
    "INSERT INTO users (email,display_name,password_hash,role,is_active)
     VALUES (:email,:name,:hash,'admin',1)"
);
$insert->execute([
    'email' => $email,
    'name' => $name,
    'hash' => password_hash($password, PASSWORD_DEFAULT),
]);
fwrite(STDOUT, "Administrator created successfully. Remove this setup script after use." . PHP_EOL);
