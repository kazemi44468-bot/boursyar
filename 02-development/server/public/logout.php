<?php
declare(strict_types=1); require __DIR__.'/_inc/bootstrap.php';
if (!empty($_SESSION['user_id'])) by_audit('logout');
$_SESSION=[]; if(ini_get('session.use_cookies')){$p=session_get_cookie_params();setcookie(session_name(),'',time()-42000,$p['path'],$p['domain']??'',true,true);}
session_destroy(); header('Location: login.php'); exit;