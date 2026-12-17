<?php
/**
 * Keluar Akun (Logout) dengan menghancurkan session secara aman.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/functions.php';

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        (bool)$params['secure'],
        (bool)$params['httponly']
    );
}

session_destroy();

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'use_strict_mode' => true,
]);
set_flash('success', 'Anda telah keluar dari akun Si-Tani.');
redirect('index.php');
