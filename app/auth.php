<?php
function current_user(): ?array
{
    static $resolved = false;
    static $user = null;
    if ($resolved) {
        return $user;
    }
    $resolved = true;
    if (!empty($_SESSION['uid'])) {
        $row = q('SELECT * FROM users WHERE id_user = ?', [$_SESSION['uid']])->fetch();
        if ($row) {
            return $user = $row;
        }
        unset($_SESSION['uid']);
    }
    if (!empty($_COOKIE['sibolangtim_remember']) && is_string($_COOKIE['sibolangtim_remember'])) {
        $user = login_from_cookie($_COOKIE['sibolangtim_remember']);
    }
    return $user;
}

function login_from_cookie(string $cookie): ?array
{
    $parts = explode(':', $cookie, 2);
    if (count($parts) !== 2) {
        return null;
    }
    [$selector, $validator] = $parts;
    $row = q('SELECT * FROM token_ingat WHERE selector = ? AND kedaluwarsa > ?', [$selector, date('Y-m-d H:i:s')])->fetch();
    if (!$row || !hash_equals($row['validator_hash'], hash('sha256', $validator))) {
        clear_remember_cookie();
        return null;
    }
    $user = q('SELECT * FROM users WHERE id_user = ?', [$row['id_user']])->fetch();
    if (!$user) {
        return null;
    }
    session_regenerate_id(true);
    $_SESSION['uid'] = (int) $user['id_user'];
    return $user;
}

function login_user(int $userId, bool $remember): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = $userId;
    if ($remember) {
        $selector = bin2hex(random_bytes(9));
        $validator = bin2hex(random_bytes(32));
        $expires = time() + 60 * 60 * 24 * 30;
        q('INSERT INTO token_ingat (id_user, selector, validator_hash, kedaluwarsa) VALUES (?, ?, ?, ?)', [
            $userId, $selector, hash('sha256', $validator), date('Y-m-d H:i:s', $expires),
        ]);
        setcookie('sibolangtim_remember', $selector . ':' . $validator, [
            'expires' => $expires, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https(),
        ]);
    }
}

function clear_remember_cookie(): void
{
    setcookie('sibolangtim_remember', '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
}

function logout_user(): void
{
    if (!empty($_COOKIE['sibolangtim_remember']) && is_string($_COOKIE['sibolangtim_remember'])) {
        $selector = explode(':', $_COOKIE['sibolangtim_remember'], 2)[0];
        q('DELETE FROM token_ingat WHERE selector = ?', [$selector]);
    }
    clear_remember_cookie();
    $_SESSION = [];
    session_destroy();
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('info', 'Masuk dulu untuk melanjutkan.');
        redirect('login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '/'));
    }
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        exit('Halaman ini khusus admin.');
    }
    return $user;
}

function cart_count(int $userId): int
{
    return (int) q('SELECT COUNT(*) FROM keranjang WHERE id_user = ?', [$userId])->fetchColumn();
}
