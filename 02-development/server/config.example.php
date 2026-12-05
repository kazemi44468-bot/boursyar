<?php
/** نمونه تنظیمات؛ اطلاعات واقعی را هرگز در مخزن یا مسیر عمومی وب قرار ندهید. */
return [
 'app_env' => 'production',
 'app_url' => 'https://example.com',
 'timezone' => 'UTC',
 'session_name' => 'boursyar_session',
 'session_secure' => true,
 'db' => [
  'host' => 'localhost',
  'port' => 3306,
  'database' => 'CPANEL_DATABASE_NAME',
  'username' => 'CPANEL_DATABASE_USER',
  'password' => 'SET_OUTSIDE_GIT',
  'charset' => 'utf8mb4',
 ],
 'backup_dir' => '/home/CPANEL_USER/boursyar-private/backups',
];
