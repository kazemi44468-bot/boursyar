<?php
/** نمونه تنظیمات محلی؛ فایل واقعی هرگز نباید در Git یا مسیر عمومی قرار گیرد. */
return [
 'app_env' => 'local',
 'timezone' => 'Asia/Tehran',
 'session_name' => 'boursyar_session',
 'db' => [
  'host' => '127.0.0.1',
  'port' => 3306,
  'database' => 'boursyar_local',
  'username' => 'boursyar_local',
  'password' => 'SET_LOCALLY_ONLY',
  'charset' => 'utf8mb4',
 ],
 'backup_dir' => '../boursyar-private/backups',
];
