<?php
declare(strict_types=1); require __DIR__.'/../_inc/bootstrap.php'; by_require_admin();
global $config;
$privateDir=dirname(rtrim((string)$_SERVER['DOCUMENT_ROOT'],'/\\')).DIRECTORY_SEPARATOR.'boursyar-private';
$configFile=$privateDir.DIRECTORY_SEPARATOR.'config.php';
$message=''; $error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    by_require_csrf();
    $host=trim((string)($_POST['db_host']??'')); $name=trim((string)($_POST['db_name']??'')); $user=trim((string)($_POST['db_user']??'')); $pass=(string)($_POST['db_pass']??'');
    if (!preg_match('/^[a-zA-Z0-9_]+$/',$name)||!preg_match('/^[a-zA-Z0-9_]+$/',$user)||!preg_match('/^[a-zA-Z0-9.-]+$/',$host)) $error='مشخصات اتصال معتبر نیست.';
    else {
        try {
            $candidate=new PDO("mysql:host={$host};port=3306;dbname={$name};charset=utf8mb4",$user,$pass!==''?$pass:(string)$config['db']['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
            $tables=$candidate->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
            $new=$config; $new['db']['host']=$host; $new['db']['database']=$name; $new['db']['username']=$user; if($pass!=='')$new['db']['password']=$pass;
            $payload="<?php\n// Private production configuration. Keep outside public_html.\nreturn ".var_export($new,true).";\n";
            $tmp=$configFile.'.tmp'; if(file_put_contents($tmp,$payload,LOCK_EX)===false)throw new RuntimeException('ذخیره فایل تنظیمات ناموفق بود.');
            chmod($tmp,0600); if(!rename($tmp,$configFile))throw new RuntimeException('جایگزینی تنظیمات ناموفق بود.');
            by_audit('database_config_updated',['host'=>$host,'database'=>$name,'username'=>$user,'table_count'=>count($tables)]);
            $message='اتصال جدید با موفقیت آزموده و تنظیمات امن ذخیره شد. رمز جدید در خروجی نمایش داده نمی‌شود.';
            $config=$new;
        } catch(Throwable $e){$error='اتصال یا ذخیره تنظیمات ناموفق بود: '.$e->getMessage();}
    }
}
$tables=[]; $connected=false; try{$tables=by_db()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);$connected=true;}catch(Throwable $e){$error=$error?:'اتصال فعلی برقرار نیست.';}
?><!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>مدیریت پایگاه داده</title><style>@font-face{font-family:V;src:url('../assets/fonts/Vazirmatn-Regular.woff2')}*{box-sizing:border-box}body{margin:0;background:#f3f7f4;color:#34443f;font-family:V,Tahoma,sans-serif}.wrap{max-width:800px;margin:30px auto;padding:15px}.panel{background:white;border:1px solid #dfe9e3;border-radius:14px;padding:22px}h1{font-size:21px;color:#36766a;margin:0 0 12px}.status,.msg{padding:10px;border-radius:8px;background:#edf7f0;color:#347153;font-size:12px;margin:10px 0}.err{background:#fff1ed;color:#984b39}.grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}label{display:block;font-size:12px;margin:10px 0 5px}input{width:100%;padding:10px;border:1px solid #d6e2db;border-radius:8px;font:inherit}button{margin-top:16px;padding:10px 20px;background:#397b6e;color:white;border:0;border-radius:8px;font:inherit}small,p{font-size:12px;color:#718079}.tables{display:flex;flex-wrap:wrap;gap:6px}.tables span{font-size:11px;padding:5px 9px;background:#f3f7f4;border-radius:6px}@media(max-width:560px){.grid{grid-template-columns:1fr}}</style></head><body><main class="wrap"><section class="panel"><h1>مدیریت پایگاه داده</h1><div class="status"><?= $connected?'اتصال برقرار است':'اتصال برقرار نیست' ?> · <?=count($tables)?> جدول شناسایی شد</div><?php if($message):?><div class="msg"><?=$message?></div><?php endif;?><?php if($error):?><div class="msg err"><?=htmlspecialchars($error,ENT_QUOTES,'UTF-8')?></div><?php endif;?><p>رمز فعلی نمایش داده نمی‌شود. برای تغییر رمز، رمز جدید را وارد کنید؛ در صورت خالی‌گذاشتن، رمز فعلی حفظ می‌شود. تنظیمات فقط خارج از public_html ذخیره می‌شود.</p><form method="post"><input type="hidden" name="csrf" value="<?=htmlspecialchars(by_csrf_token(),ENT_QUOTES,'UTF-8')?>"><div class="grid"><div><label>میزبان دیتابیس</label><input name="db_host" value="<?=htmlspecialchars($config['db']['host'],ENT_QUOTES,'UTF-8')?>" required></div><div><label>نام دیتابیس</label><input name="db_name" value="<?=htmlspecialchars($config['db']['database'],ENT_QUOTES,'UTF-8')?>" required></div><div><label>کاربر دیتابیس</label><input name="db_user" value="<?=htmlspecialchars($config['db']['username'],ENT_QUOTES,'UTF-8')?>" required></div><div><label>رمز جدید دیتابیس (اختیاری)</label><input type="password" name="db_pass" autocomplete="new-password"></div></div><button type="submit">آزمون اتصال و ذخیره</button></form><h3>جداول موجود</h3><div class="tables"><?php foreach($tables as $t):?><span><?=htmlspecialchars((string)$t,ENT_QUOTES,'UTF-8')?></span><?php endforeach;?></div><p><a href="index.php">بازگشت به مدیریت</a></p></section></main></body></html>