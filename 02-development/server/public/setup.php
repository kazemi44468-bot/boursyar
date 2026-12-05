<?php
declare(strict_types=1);

$docRoot = rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? dirname(__DIR__, 2)), '/\\\\');
$privateDir = dirname($docRoot) . DIRECTORY_SEPARATOR . 'boursyar-private';
$configFile = $privateDir . DIRECTORY_SEPARATOR . 'config.php';
$lockFile = $privateDir . DIRECTORY_SEPARATOR . 'install.lock';
$done = is_file($configFile);
if (session_status() !== PHP_SESSION_ACTIVE) { session_name('boursyar_setup'); session_start(); }
if (empty($_SESSION['setup_csrf'])) $_SESSION['setup_csrf'] = bin2hex(random_bytes(32));
$error = '';
$success = false;
$adminPassword = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$done) {
    $sentToken = (string)($_POST['csrf'] ?? '');
    if (!$sentToken || !hash_equals((string)$_SESSION['setup_csrf'], $sentToken)) { http_response_code(419); exit('درخواست نصب معتبر نیست؛ صفحه را تازه‌سازی کنید.'); }
    $dbHost = trim((string)($_POST['db_host'] ?? 'localhost'));
    $dbName = trim((string)($_POST['db_name'] ?? 'boursyar_local'));
    $dbUser = trim((string)($_POST['db_user'] ?? 'boursyar_local'));
    $dbPass = (string)($_POST['db_pass'] ?? '');

    if (!preg_match('/^[a-zA-Z0-9_]+$/', $dbName) || !preg_match('/^[a-zA-Z0-9_]+$/', $dbUser)) {
        $error = 'نام دیتابیس و کاربر فقط می‌تواند شامل حروف انگلیسی، عدد و زیرخط باشد.';
    } elseif (!preg_match('/^[a-zA-Z0-9.-]+$/', $dbHost)) {
        $error = 'نشانی میزبان دیتابیس معتبر نیست.';
    } elseif ($dbPass === '') {
        $error = 'رمز کاربر دیتابیس را وارد کنید.';
    } elseif (!extension_loaded('pdo_mysql')) {
        $error = 'افزونه pdo_mysql روی هاست فعال نیست.';
    } elseif (!in_array(preg_replace('/:\\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')), ['localhost','127.0.0.1','[::1]'], true) && (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === 'off')) {
        $error = 'برای نصب روی میزبان غیرمحلی، HTTPS باید فعال باشد.';
    } else {
        $lock = null;
        try {
            if (!is_dir($privateDir) && !mkdir($privateDir, 0700, true) && !is_dir($privateDir)) {
                throw new RuntimeException('ساخت پوشه خصوصی خارج از public_html ممکن نشد؛ دسترسی نوشتن پوشه والد را بررسی کنید.');
            }
            @chmod($privateDir, 0700);
            if (is_file($configFile)) throw new RuntimeException('سامانه قبلاً راه‌اندازی شده است.');
            $lock = @fopen($lockFile, 'x');
            if (!$lock) throw new RuntimeException('فرایند راه‌اندازی دیگری فعال است یا قفل نصب وجود دارد. چند لحظه بعد دوباره تلاش کنید.');

            $pdo = new PDO(
                "mysql:host={$dbHost};port=3306;dbname={$dbName};charset=utf8mb4",
                $dbUser,
                $dbPass,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
            );

            $schemaFile = __DIR__ . '/_inc/schema.sql';
            if (!is_file($schemaFile)) throw new RuntimeException('فایل ساختار پایگاه داده در بسته نصب موجود نیست.');
            $schema = file_get_contents($schemaFile);
            if ($schema === false) throw new RuntimeException('خواندن ساختار پایگاه داده ناموفق بود.');
            $schema = preg_replace('/^\s*--.*$/m', '', $schema);
            $statements = array_filter(array_map('trim', explode(';', (string)$schema)));
            foreach ($statements as $statement) $pdo->exec($statement);

            $adminPassword = bin2hex(random_bytes(12));
            $stmt = $pdo->prepare("INSERT INTO users(username,password_hash,role,is_active,must_change_password) VALUES(?,?,'admin',1,1) ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash),role='admin',is_active=1,must_change_password=1");
            $stmt->execute(['admingomnam', password_hash($adminPassword, PASSWORD_DEFAULT)]);

            $config = [
                'app_env' => 'local',
                'timezone' => 'Asia/Tehran',
                'session_name' => 'boursyar_session',
                'db' => ['host' => $dbHost, 'port' => 3306, 'database' => $dbName, 'username' => $dbUser, 'password' => $dbPass, 'charset' => 'utf8mb4'],
                'market' => ['provider' => 'tsetmc_public_api', 'base_url' => 'https://cdn.tsetmc.com/api', 'timeout' => 12],
            ];
            $payload = "<?php\n// Private production configuration. Keep this file outside public_html.\nreturn " . var_export($config, true) . ";\n";
            $tmp = $configFile . '.tmp';
            if (file_put_contents($tmp, $payload, LOCK_EX) === false) throw new RuntimeException('ذخیره تنظیمات خصوصی ناموفق بود.');
            @chmod($tmp, 0600);
            if (!rename($tmp, $configFile)) throw new RuntimeException('انتقال تنظیمات به مسیر امن ناموفق بود.');

            @unlink($lockFile);
            $success = true;
        } catch (Throwable $e) {
            if ($lock) { fclose($lock); $lock = null; }
            @unlink($lockFile);
            error_log('Boursyar installer: ' . $e->getMessage());
            $error = 'راه‌اندازی کامل نشد. اطلاعات اتصال و دسترسی نوشتن هاست را بررسی کنید. جزئیات فنی در گزارش خطای هاست ثبت شد.';
            $adminPassword = '';
        } finally {
            if (is_resource($lock)) fclose($lock);
        }
    }
}
?><!doctype html>
<html lang="fa" dir="rtl">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>راه‌اندازی بورس‌یار</title>
<style>
@font-face{font-family:V;src:url('assets/fonts/Vazirmatn-Regular.woff2')}*{box-sizing:border-box}body{margin:0;background:#f3f7f4;color:#34443f;font-family:V,Tahoma,sans-serif;line-height:1.9}.wrap{max-width:720px;margin:5vh auto;padding:18px}.panel{background:#fff;border:1px solid #dfe9e3;border-radius:16px;padding:26px;box-shadow:0 12px 35px #284d3d0c}h1{font-size:23px;color:#36766a;margin:0 0 6px}p,.hint{font-size:12px;color:#687b73}.grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}label{display:block;font-size:12px;margin:10px 0 5px}input{width:100%;padding:11px;border:1px solid #d6e2db;border-radius:8px;font:inherit;font-size:13px;background:#fcfdfc}button{margin-top:19px;border:0;border-radius:8px;background:#397b6e;color:white;padding:12px 24px;font:inherit;cursor:pointer}.msg{padding:12px;border-radius:8px;background:#fff2ed;color:#9a4935;font-size:12px}.ok{background:#edf7f0;color:#347153}.hint{background:#f5f8f6;padding:12px;border-radius:8px;margin-top:14px}.credential{direction:ltr;text-align:left;background:#f4f8f5;border:1px dashed #b9d1c2;border-radius:8px;padding:12px;font-family:monospace;font-size:15px;word-break:break-all}@media(max-width:560px){.grid{grid-template-columns:1fr}.panel{padding:18px}}
</style></head>
<body><main class="wrap"><section class="panel"><h1>راه‌اندازی بورس‌یار</h1>
<p>فقط مشخصات پایگاه داده هاست را وارد کنید. سامانه اتصال را بررسی می‌کند، ساختار کامل جداول را می‌سازد و تنظیمات محرمانه را خارج از مسیر عمومی سایت ذخیره می‌کند.</p>
<?php if($done): ?><div class="msg ok">سامانه قبلاً راه‌اندازی شده است. <a href="login.php">ورود به بورس‌یار</a></div>
<?php elseif($success): ?><div class="msg ok">اتصال پایگاه داده برقرار شد و ساختار جداول با موفقیت ایجاد شد. حساب مدیر نیز ساخته شد. این رمز فقط همین یک‌بار نمایش داده می‌شود؛ آن را نگهداری کنید و پس از ورود تغییر دهید.</div><p>نام کاربری مدیر: <b>admingomnam</b></p><div class="credential"><?=htmlspecialchars($adminPassword, ENT_QUOTES, 'UTF-8')?></div><p><a href="login.php">ورود به سامانه</a></p>
<?php else: ?><?php if($error): ?><div class="msg"><?=htmlspecialchars($error, ENT_QUOTES, 'UTF-8')?></div><?php endif; ?>
<form method="post" autocomplete="off"><input type="hidden" name="csrf" value="<?=htmlspecialchars((string)$_SESSION['setup_csrf'], ENT_QUOTES, 'UTF-8')?>">
<div class="grid"><div><label>میزبان دیتابیس</label><input name="db_host" value="localhost" required></div><div><label>نام دیتابیس</label><input name="db_name" value="boursyar_local" required></div><div><label>نام کاربر دیتابیس</label><input name="db_user" value="boursyaranweb_boursyar" required></div><div><label>رمز دیتابیس</label><input type="password" name="db_pass" required autocomplete="new-password"></div></div>
<button type="submit">بررسی اتصال و نصب خودکار</button></form>
<div class="hint">نیازی به ساخت فایل تنظیمات، ایجاد کلید نصب یا اجرای دستی SQL نیست. نصب‌گر پوشه خصوصی را خودش ایجاد می‌کند. در صورت منع دسترسی نوشتن از سوی هاست، فقط همان مجوز میزبانی باید اصلاح شود.</div>
<?php endif; ?></section></main></body></html>