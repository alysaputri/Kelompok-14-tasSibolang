<?php
require __DIR__ . '/../app/bootstrap.php';

if (current_user()) {
    redirect('');
}

$next = (string) ($_GET['next'] ?? $_POST['next'] ?? '');
$errors = [];

if (is_post()) {
    verify_csrf();
    $email = strtolower(post_str('email'));
    $password = (string) ($_POST['password'] ?? '');
    $remember = !empty($_POST['remember']);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Masukkan alamat email yang valid.';
    }
    if ($password === '') {
        $errors['password'] = 'Kata sandi wajib diisi.';
    }
    if (!$errors) {
        $user = q('SELECT id_user, nama_lengkap, role, password FROM users WHERE email = ?', [$email])->fetch();
        if (!$user || !password_verify($password, $user['password'])) {
            $errors['form'] = 'Email atau kata sandi tidak cocok. Periksa lagi atau daftar akun baru.';
        } else {
            login_user((int) $user['id_user'], $remember);
            flash('ok', 'Selamat datang kembali, ' . strtok($user['nama_lengkap'], ' ') . '.');
            if ($next === '' && $user['role'] === 'admin') {
                redirect('admin/dashboard.php');
            }
            redirect_next($next, '');
        }
    }
}

page_header('Masuk — Sibolangtim', 'login', 'page-auth page-login');
?>
<section class="wrap auth auth-screen auth-login">
    <div class="auth-card">
        <div class="auth-side">
            <h1>Masuk untuk menyewa</h1>
            <p class="lead">Akun dipakai untuk menyimpan keranjang, memantau status pesanan, dan mengunggah bukti pembayaran.</p>
            <p class="muted">Belum punya akun? <a href="<?= e(url('register.php' . ($next !== '' ? '?next=' . urlencode($next) : ''))) ?>">Daftar sebagai penyewa</a></p>
        </div>
        <form class="auth-form form" method="post" novalidate data-busy="Memeriksa akun">
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">
            <?php if (!empty($errors['form'])): ?>
                <div class="alert alert-bad" role="alert"><?= e($errors['form']) ?></div>
            <?php endif; ?>
            <?php input_field('email', 'Email', ['type' => 'email', 'errors' => $errors, 'attrs' => 'autocomplete="email" required autofocus']); ?>
            <?php input_field('password', 'Kata sandi', ['type' => 'password', 'errors' => $errors, 'attrs' => 'autocomplete="current-password" required']); ?>
            <label class="check"><input type="checkbox" name="remember" value="1"<?= !empty($_POST['remember']) ? ' checked' : '' ?>> Ingat saya selama 30 hari</label>
            <button class="btn btn-primary btn-block" type="submit">Masuk</button>
        </form>
    </div>
</section>
<?php page_footer();
