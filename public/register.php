<?php
require __DIR__ . '/../app/bootstrap.php';

if (current_user()) {
    redirect('');
}

$next = (string) ($_GET['next'] ?? $_POST['next'] ?? '');
$errors = [];

if (is_post()) {
    verify_csrf();
    $name = post_str('name');
    $email = strtolower(post_str('email'));
    $phone = preg_replace('/[\s\-().]/', '', post_str('phone'));
    $idNumber = preg_replace('/\s/', '', post_str('id_number'));
    $address = post_str('address');
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');

    if (mb_strlen($name) < 3) {
        $errors['name'] = 'Isi nama lengkap sesuai KTP (minimal 3 huruf).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Masukkan alamat email yang valid.';
    } elseif (q('SELECT 1 FROM users WHERE email = ?', [$email])->fetch()) {
        $errors['email'] = 'Email ini sudah terdaftar. Silakan masuk.';
    }
    if (!preg_match('/^(\+62|62|0)8[0-9]{8,12}$/', $phone)) {
        $errors['phone'] = 'Nomor HP/WA tidak valid. Contoh: 081234567890.';
    }
    if (!preg_match('/^\d{16}$/', $idNumber)) {
        $errors['id_number'] = 'Nomor KTP (NIK) harus 16 digit angka.';
    }
    if (mb_strlen($address) < 10) {
        $errors['address'] = 'Alamat terlalu singkat. Tulis jalan, kelurahan, dan kota.';
    }
    if (strlen($password) < 8) {
        $errors['password'] = 'Kata sandi minimal 8 karakter.';
    }
    if ($confirm !== $password) {
        $errors['password_confirm'] = 'Konfirmasi kata sandi belum sama.';
    }

    $avatarPath = null;
    if (!$errors) {
        [$avatarPath, $uploadError] = save_upload($_FILES['avatar'] ?? [], 'profil', 2097152);
        if ($uploadError) {
            $errors['avatar'] = $uploadError;
        }
    }

    if (!$errors) {
        q('INSERT INTO users (nama_lengkap, email, password, no_hp, no_ktp, alamat, foto_profil) VALUES (?, ?, ?, ?, ?, ?, ?)', [
            $name, $email, password_hash($password, PASSWORD_DEFAULT), $phone, $idNumber, $address, $avatarPath,
        ]);
        $userId = (int) db()->lastInsertId();
        login_user($userId, false);
        flash('ok', 'Akun dibuat. Selamat datang di Sibolangtim, ' . strtok($name, ' ') . '.');
        redirect_next($next, 'katalog.php');
    }
}

page_header('Daftar — Sibolangtim', 'register', 'page-auth page-register');
?>
<section class="wrap auth auth-screen auth-register">
    <div class="auth-card">
        <div class="auth-side">
            <h1>Daftar sebagai penyewa</h1>
            <p class="lead">Data identitas dipakai admin untuk mencocokkan KTP asli saat Anda mengambil alat.</p>
            <p class="muted">Sudah punya akun? <a href="<?= e(url('login.php' . ($next !== '' ? '?next=' . urlencode($next) : ''))) ?>">Masuk</a></p>
        </div>
        <form class="auth-form form" method="post" enctype="multipart/form-data" novalidate data-busy="Membuat akun">
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">
            <?php input_field('name', 'Nama lengkap', ['errors' => $errors, 'attrs' => 'autocomplete="name" required']); ?>
            <div class="field-row">
                <?php input_field('email', 'Email', ['type' => 'email', 'errors' => $errors, 'attrs' => 'autocomplete="email" required']); ?>
                <?php input_field('phone', 'No. HP / WhatsApp', ['type' => 'tel', 'errors' => $errors, 'attrs' => 'autocomplete="tel" inputmode="tel" placeholder="081234567890" required']); ?>
            </div>
            <?php input_field('id_number', 'Nomor KTP (NIK)', ['errors' => $errors, 'hint' => '16 digit. Tidak ditampilkan ke penyewa lain.', 'attrs' => 'inputmode="numeric" maxlength="16" autocomplete="off" required']); ?>
            <?php input_field('address', 'Alamat', ['tag' => 'textarea', 'errors' => $errors, 'attrs' => 'rows="3" autocomplete="street-address" required']); ?>
            <div class="field<?= isset($errors['avatar']) ? ' has-error' : '' ?>">
                <label for="f-avatar">Foto profil <span class="muted">(opsional)</span></label>
                <input type="file" id="f-avatar" name="avatar" accept="image/jpeg,image/png,image/webp" data-preview="#avatar-preview">
                <img id="avatar-preview" class="preview preview-round" alt="" hidden>
                <p class="hint">JPG, PNG, atau WebP, maksimal 2 MB.</p>
                <?= field_error($errors, 'avatar') ?>
            </div>
            <div class="field-row">
                <?php input_field('password', 'Kata sandi', ['type' => 'password', 'errors' => $errors, 'hint' => 'Minimal 8 karakter.', 'attrs' => 'autocomplete="new-password" required']); ?>
                <?php input_field('password_confirm', 'Ulangi kata sandi', ['type' => 'password', 'errors' => $errors, 'attrs' => 'autocomplete="new-password" required']); ?>
            </div>
            <button class="btn btn-primary btn-block" type="submit">Buat akun</button>
        </form>
    </div>
</section>
<?php page_footer();
