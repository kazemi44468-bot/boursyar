<?php
declare(strict_types=1);

/**
 * بورس‌یار - هسته امن سرور
 * تنظیمات محرمانه خارج از DocumentRoot نگهداری می‌شود.
 */
$privateDir = dirname(rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? __DIR__), '/\\')) . DIRECTORY_SEPARATOR . 'boursyar-private';
$configFile = $privateDir . DIRECTORY_SEPARATOR . 'config.php';

if (!is_file($configFile)) {
    http_response_code(503);
    exit('سامانه هنوز راه‌اندازی نشده است.');
}
$config = require $configFile;
if (!is_array($config) || empty($config['db'])) {
    http_response_code(503);
    exit('تنظیمات سرور معتبر نیست.');
}

date_default_timezone_set($config['timezone'] ?? 'Asia/Tehran');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name($config['session_name'] ?? 'boursyar_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

function by_db(): PDO {
    static $pdo = null;
    global $config;
    if ($pdo instanceof PDO) return $pdo;
    $db = $config['db'];
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $db['host'], (int)($db['port'] ?? 3306), $db['database']);
    $pdo = new PDO($dsn, $db['username'], $db['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}
function by_csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function by_require_csrf(): void {
    $sent = (string)($_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!$sent || !hash_equals(by_csrf_token(), $sent)) {
        http_response_code(419); exit('درخواست نامعتبر است؛ صفحه را تازه‌سازی کنید.');
    }
}
function by_require_admin(): void {
    if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
        header('Location: ../login.php'); exit;
    }
    if (!empty($_SESSION['must_change_password'])) { header('Location: ../change-password.php'); exit; }
}
function by_audit(string $event, array $details = []): void {
    try {
        $stmt = by_db()->prepare('INSERT INTO user_sessions_audit (user_id,event_type,ip_hash,user_agent,details_json) VALUES (?,?,?,?,?)');
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        $stmt->execute([$_SESSION['user_id'] ?? null, $event, $ip ? hash('sha256', $ip) : null, substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''),0,255), json_encode($details, JSON_UNESCAPED_UNICODE)]);
    } catch (Throwable $e) { error_log('Boursyar audit error: '.$e->getMessage()); }
}
