<?php
define('ROOT', dirname(__DIR__));

require ROOT . '/config/config.php';
require ROOT . '/config/koneksi.php';
require ROOT . '/utils/helpers.php';
require ROOT . '/utils/upload.php';
require ROOT . '/models/User.php';
require ROOT . '/models/Work.php';
require ROOT . '/models/Theme.php';
require ROOT . '/models/Comment.php';
require ROOT . '/models/Reaction.php';
require ROOT . '/middleware/optionalAuth.php';
require ROOT . '/middleware/auth.php';

$isDev = config('APP_ENV', 'production') === 'development';
ini_set('display_errors', $isDev ? '1' : '0');
error_reporting(E_ALL);

set_exception_handler(function (Throwable $e) use ($isDev) {
    error_log((string) $e);
    http_response_code(500);
    echo $isDev
        ? '<pre>' . htmlspecialchars((string) $e) . '</pre>'
        : '<h1>Terjadi kesalahan</h1><p>Silakan coba lagi nanti.</p>';
});

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => is_https(),
]);
session_start();
date_default_timezone_set('Asia/Jakarta');

optional_auth(); // cek user login + ban di setiap request
