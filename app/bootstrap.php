<?php
define('BASE_PATH', dirname(__DIR__));

require __DIR__ . '/env.php';
loadEnv(BASE_PATH . '/.env');

date_default_timezone_set(env('APP_TIMEZONE', 'Asia/Jakarta'));

require __DIR__ . '/helpers.php';
require __DIR__ . '/db.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/rental.php';
require __DIR__ . '/layout.php';
require __DIR__ . '/order_view.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name('sibolangtim_sess');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https(),
    ]);
    session_start();
}

set_exception_handler(function (Throwable $e) {
    error_log((string) $e);
    if (!headers_sent()) {
        http_response_code(500);
    }
    $debug = config('app')['debug'];
    $isDb = $e instanceof PDOException;
    echo '<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>Terjadi gangguan</title><link rel="stylesheet" href="' . e(url('assets/css/app.css')) . '">'
        . '<body><main class="wrap" style="padding:4rem 0"><h1>Halaman belum bisa dibuka</h1>'
        . '<p class="lead">' . ($isDb
            ? 'Aplikasi tidak bisa terhubung ke MySQL. Pastikan MySQL di XAMPP sudah menyala (hijau), lalu muat ulang halaman. Jika memakai kata sandi MySQL, isi DB_USER dan DB_PASS di file .env.'
            : 'Terjadi kesalahan di server. Coba muat ulang beberapa saat lagi.') . '</p>';
    if ($debug) {
        echo '<pre class="debug">' . e((string) $e) . '</pre>';
    }
    echo '</main></body></html>';
});
