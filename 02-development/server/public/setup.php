<?php
declare(strict_types=1);
$docRoot = rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? dirname(__DIR__, 2)), '/\\');
$privateDir = dirname($docRoot) . DIRECTORY_SEPARATOR . 'boursyar-private';
$flagFile = $privateDir . DIRECTORY_SEPARATOR . 'INSTALL_ENABLED';
$configFile = $privateDir . DIRECTORY_SEPARATOR . 'config.php';
$done = is_file($configFile);
$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$done) {
    $token = trim((string)($_POST['install_token'] ?? ''));
    $expected = is_file($flagFile) ? trim((string)file_get_contents($flagFile)) : '';
    $dbHost = trim((string)($_POST['db_host'] ?? 'localhost'));
    $dbName = trim((string)($_POST['db_name'] ?? 'boursyaranweb_boursyar'));
    $dbUser = trim((string)($_POST['db_user'] ?? 'boursyaranweb_boursyar'));
    $dbPass = (string)($_POST['db_pass'] ?? '');
    $adminUser = trim((string)($_POST['admin_user'] ?? 'admingomnam'));
    $adminPass = (string)($_POST['admin_pass'] ?? '');
    $adminPass2 = (string)($_POST['admin_pass2'] ?? '');
    if (!$expected || !$token || !hash_equals($expected, $token)) $error = 'کلید نصب معتبر نیست. فایل INSTALL_ENABLED را خارج از public_html ایجاد و مقدار آن را وارد کنید.';
    elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $dbName) || !preg_match('/^[a-zA-Z0-9_]+$/', $dbUser)) $error = 'نام دیتابیس و کاربر فقط می‌تواند شامل حروف انگلیسی، عدد و زیرخط باشد.';
    elseif (!filter_var($dbHost, FILTER_VALIDATE_IP) && !preg_match('/^[a-zA-Z0-9.-]+$/', $dbHost)) $error = 'نشانی میزبان دیتابیس معتبر نیست.';
    elseif ($adminUser === '' || strlen($adminPass) < 12 || $adminPass !== $adminPass2) $error = 'نام مدیر الزامی است؛ رمز باید حداقل ۱۲ نویسه داشته باشد و دو بار یکسان وارد شود.';
    elseif ($dbPass === '') $error = 'رمز کاربر دیتابیس را وارد کنید.';
    else {
        try {
            if (!is_dir($privateDir) && !mkdir($privateDir, 0700, true)) throw new RuntimeException('ساخت پوشه خصوصی ممکن نشد.');
            $pdo = new PDO("mysql:host={$dbHost};port=3306;dbname={$dbName};charset=utf8mb4", $dbUser, $dbPass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES=>false]);
            $pdo->exec("CREATE TABLE IF NOT EXISTS users (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,username VARCHAR(80) NOT NULL,password_hash VARCHAR(255) NOT NULL,role ENUM('admin','user') NOT NULL DEFAULT 'user',is_active TINYINT(1) NOT NULL DEFAULT 1,must_change_password TINYINT(1) NOT NULL DEFAULT 1,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,last_login_at DATETIME NULL,PRIMARY KEY(id),UNIQUE KEY uq_users_username(username)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $pdo->exec("CREATE TABLE IF NOT EXISTS user_sessions_audit (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,user_id BIGINT UNSIGNED NULL,event_type VARCHAR(40) NOT NULL,ip_hash CHAR(64) NULL,user_agent VARCHAR(255) NULL,details_json JSON NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(id),KEY ix_audit_user_time(user_id,created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $pdo->exec("CREATE TABLE IF NOT EXISTS app_settings (setting_key VARCHAR(100) NOT NULL,setting_value_json JSON NOT NULL,updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,PRIMARY KEY(setting_key)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $pdo->exec("CREATE TABLE IF NOT EXISTS market_observations (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,source_name VARCHAR(80) NOT NULL,source_instrument_code VARCHAR(32) NOT NULL,symbol VARCHAR(40) NULL,last_price DECIMAL(24,6) NULL,closing_price DECIMAL(24,6) NULL,previous_close DECIMAL(24,6) NULL,trade_volume DECIMAL(28,4) NULL,trade_value DECIMAL(28,2) NULL,trade_count BIGINT UNSIGNED NULL,source_date VARCHAR(16) NULL,source_time VARCHAR(16) NULL,received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,quality_code VARCHAR(40) NOT NULL DEFAULT 'unverified',raw_payload JSON NOT NULL,PRIMARY KEY(id),KEY ix_market_obs_code_time(source_instrument_code,received_at),KEY ix_market_obs_symbol_time(symbol,received_at),KEY ix_market_obs_received(received_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $pdo->exec("CREATE TABLE IF NOT EXISTS market_collection_runs (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,source_name VARCHAR(80) NOT NULL,action_code VARCHAR(40) NOT NULL,status ENUM('success','partial','failed') NOT NULL,records_received INT UNSIGNED NOT NULL DEFAULT 0,error_message VARCHAR(500) NULL,started_at DATETIME NOT NULL,finished_at DATETIME NULL,PRIMARY KEY(id),KEY ix_market_runs_source_time(source_name,started_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $check = $pdo->prepare('SELECT id FROM users WHERE username=? LIMIT 1'); $check->execute([$adminUser]);
            if ($check->fetch()) throw new RuntimeException('این نام کاربری از قبل وجود دارد؛ نصب را با نام مدیر دیگری انجام دهید.');
            $stmt = $pdo->prepare("INSERT INTO users(username,password_hash,role,is_active,must_change_password) VALUES(?,?,'admin',1,1)");
            $stmt->execute([$adminUser, password_hash($adminPass, PASSWORD_DEFAULT)]);
            $config = [
                'app_env'=>'production','app_url'=>'https://boursyaran.ir','timezone'=>'Asia/Tehran',
                'session_name'=>'boursyar_session',
                'db'=>['host'=>$dbHost,'port'=>3306,'database'=>$dbName,'username'=>$dbUser,'password'=>$dbPass,'charset'=>'utf8mb4'],
                'market'=>['provider'=>'tsetmc_public_api','base_url'=>'https://cdn.tsetmc.com/api','timeout'=>12],
            ];
            $payload = "<?php\n// Private production configuration. Keep this file outside public_html.\nreturn ".var_export($config,true).";\n";
            $tmp = $configFile.'.tmp';
            if (file_put_contents($tmp,$payload,LOCK_EX)===false) throw new RuntimeException('ذخیره تنظیمات خصوصی ناموفق بود.');
            chmod($tmp,0600);
            if (!rename($tmp,$configFile)) throw new RuntimeException('انتقال فایل تنظیمات به مسیر امن ناموفق بود.');
            @unlink($flagFile);
            $success = true;
        } catch (Throwable $e) { $error = 'راه‌اندازی انجام نشد: '.$e->getMessage(); }
    }
}
?><!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>راه‌اندازی امن بورس‌یار</title><style>
@font-face{font-family:V;src:url('../assets/fonts/Vazirmatn-Regular.woff2')}*{box-sizing:border-box}body{margin:0;background:#f3f7f4;color:#34443f;font-family:V,Tahoma,sans-serif;line-height:1.9}.wrap{max-width:680px;margin:5vh auto;padding:18px}.panel{background:#fff;border:1px solid #dfe9e3;border-radius:16px;padding:24px;box-shadow:0 12px 35px #284d3d0c}h1{font-size:22px;color:#36766a;margin:0 0 6px}p,.hint{font-size:12px;color:#687b73}.grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}label{display:block;font-size:12px;margin:10px 0 5px}input{width:100%;padding:11px;border:1px solid #d6e2db;border-radius:8px;font:inherit;font-size:13px;background:#fcfdfc}button{margin-top:17px;border:0;border-radius:8px;background:#397b6e;color:white;padding:11px 22px;font:inherit;cursor:pointer}.msg{padding:10px;border-radius:8px;background:#fff2ed;color:#9a4935;font-size:12px}.ok{background:#edf7f0;color:#347153}.hint{background:#f5f8f6;padding:10px;border-radius:8px;margin-top:12px}@media(max-width:560px){.grid{grid-template-columns:1fr}.panel{padding:17px}}
</style></head><body><main class="wrap"><section class="panel"><h1>راه‌اندازی امن بورس‌یار</h1><p>اتصال MySQL و ساخت حساب مدیر سامانه. رمزها فقط در این فرم HTTPS دریافت و در مسیر خصوصی هاست ذخیره می‌شوند.</p>
<?php if($done): ?><div class="msg ok">سامانه قبلاً راه‌اندازی شده است. برای ورود به <a href="login.php">صفحه ورود</a> بروید.</div>
<?php elseif($success): ?><div class="msg ok">اتصال پایگاه داده برقرار شد، حساب مدیر ساخته شد و تنظیمات خارج از public_html ذخیره شد. فایل کلید نصب نیز حذف شد. اکنون وارد سامانه شوید و رمز مدیر را تغییر دهید.</div><p><a href="login.php">ورود به بورس‌یار</a></p>
<?php else: ?><?php if($error): ?><div class="msg"><?=htmlspecialchars($error,ENT_QUOTES,'UTF-8')?></div><?php endif; ?>
<form method="post" autocomplete="off"><label>کلید یک‌بارمصرف نصب</label><input name="install_token" required>
<div class="grid"><div><label>میزبان دیتابیس</label><input name="db_host" value="localhost" required></div><div><label>نام دیتابیس</label><input name="db_name" value="boursyaranweb_boursyar" required></div><div><label>کاربر دیتابیس</label><input name="db_user" value="boursyaranweb_boursyar" required></div><div><label>رمز دیتابیس</label><input type="password" name="db_pass" required autocomplete="new-password"></div></div>
<hr style="border:0;border-top:1px solid #e6ece8;margin:18px 0"><div class="grid"><div><label>نام کاربری مدیر</label><input name="admin_user" value="admingomnam" required></div><div><label>رمز مدیر (حداقل ۱۲ نویسه)</label><input type="password" name="admin_pass" required autocomplete="new-password"></div></div><label>تکرار رمز مدیر</label><input type="password" name="admin_pass2" required autocomplete="new-password"><button type="submit">بررسی اتصال و راه‌اندازی</button></form>
<div class="hint">پیش از بازکردن این صفحه، در File Manager هاست پوشه <b>boursyar-private</b> را خارج از public_html بسازید و فایل <b>INSTALL_ENABLED</b> در آن قرار دهید. داخل فایل یک کلید تصادفی طولانی بنویسید. همان کلید را در فرم وارد کنید. پس از نصب، این فایل خودکار حذف می‌شود. میزبان MySQL در cPanel معمولاً localhost است؛ IP هاست وب لزوماً میزبان دیتابیس نیست.</div>
<?php endif; ?></section></main></body></html>