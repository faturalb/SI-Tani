<?php
/**
 * Templat konfigurasi database lokal/hosting (JANGAN komit database.local.php ke Git).
 * Salin berkas ini menjadi `config/database.local.php` lalu sesuaikan nilainya.
 */

declare(strict_types=1);

define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'nama_database_hosting');
define('DB_USER', 'user_database_hosting');
define('DB_PASS', 'password_database_hosting');
define('APP_ENV', 'production');
