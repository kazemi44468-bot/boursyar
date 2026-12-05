<?php
declare(strict_types=1);
require __DIR__.'/_inc/bootstrap.php';
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    by_require_csrf();
    $username=trim((string)($_POST['username']??'')); $password=(string)($_POST['password']??'');
    $stmt=by_db()->prepare('SELECT id,username,password_hash,role,is_active,must_change_password FROM users WHERE username=? LIMIT 1');
    $stmt->execute([$username]); $u=$stmt->fetch();
    if ($u && (int)$u['is_active']===1 && password_verify($password,$u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']=(int)$u['id']; $_SESSION['username']=$u['username']; $_SESSION['role']=$u['role']; $_SESSION['must_change_password']=(int)$u['must_change_password']===1;
        by_db()->prepare('UPDATE users SET last_login_at=UTC_TIMESTAMP() WHERE id=?')->execute([$u['id']]);
        by_audit('login');
        header('Location: '.(!empty($_SESSION['must_change_password'])?'change-password.php':($u['role']==='admin'?'admin/index.php':'index.php'))); exit;
    }
    $error='نام کاربری یا رمز عبور صحیح نیست.';
}
?><!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ورود | بورس‌یار</title><style>@font-face{font-family:V;src:url('../../assets/fonts/Vazirmatn-Regular.woff2')}*{box-sizing:border-box}body{margin:0;background:#f3f7f4;color:#34443f;font-family:V,Tahoma,sans-serif}.box{max-width:390px;margin:12vh auto;background:white;border:1px solid #dfe9e3;border-radius:15px;padding:25px}h1{font-size:21px;color:#36766a}label{display:block;font-size:12px;margin:12px 0 5px}input{width:100%;padding:11px;border:1px solid #d6e2db;border-radius:8px;font:inherit}button{margin-top:16px;width:100%;padding:11px;background:#397b6e;color:white;border:0;border-radius:8px;font:inherit}.err{font-size:12px;color:#a34835}</style></head><body><form class="box" method="post"><h1>ورود به بورس‌یار</h1><?php if($error):?><p class="err"><?=htmlspecialchars($error,ENT_QUOTES,'UTF-8')?></p><?php endif;?><input type="hidden" name="csrf" value="<?=htmlspecialchars(by_csrf_token(),ENT_QUOTES,'UTF-8')?>"><label>نام کاربری</label><input name="username" required autocomplete="username"><label>رمز عبور</label><input type="password" name="password" required autocomplete="current-password"><button>ورود</button></form></body></html>