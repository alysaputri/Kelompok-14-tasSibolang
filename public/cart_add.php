<?php
require __DIR__ . '/../app/bootstrap.php';

if (!is_post()) {
    redirect('katalog.php');
}
verify_csrf();

$returnTo = post_str('return') ?: 'katalog.php';
if (!preg_match('#^[a-z_]+\.php(\?[A-Za-z0-9_=&%.\-]*)?$#', $returnTo)) {
    $returnTo = 'katalog.php';
}
$user = current_user();
if (!$user) {
    flash('info', 'Masuk dulu supaya alat bisa disimpan ke keranjang.');
    redirect('login.php?next=' . urlencode(url($returnTo)));
}

expire_unpaid_orders();
$idAlat = (int) ($_POST['id_alat'] ?? 0);
$start = post_str('tgl_sewa');
$end = post_str('tgl_kembali');
$qty = (int) ($_POST['jumlah'] ?? 1);
$mode = post_str('mode');

$sep = strpos($returnTo, '?') === false ? '?' : '&';
$withDates = $returnTo . $sep . 'start=' . urlencode($start) . '&end=' . urlencode($end);

$alat = q('SELECT * FROM peralatan WHERE id_alat = ?', [$idAlat])->fetch();
if (!$alat) {
    flash('bad', 'Alat tidak ditemukan.');
    redirect('katalog.php');
}
$error = validate_rental_dates($start, $end);
if ($error) {
    flash('bad', $error);
    redirect($returnTo);
}
if ($qty < 1 || $qty > (int) $alat['stok']) {
    flash('bad', 'Jumlah unit harus antara 1 dan ' . (int) $alat['stok'] . '.');
    redirect($withDates);
}

// Satu pesanan hanya untuk satu periode sewa (tgl_sewa dan tgl_kembali ada di tabel pesanan).
$other = q('SELECT tgl_sewa, tgl_kembali FROM keranjang WHERE id_user = ? AND (tgl_sewa <> ? OR tgl_kembali <> ?) LIMIT 1',
    [$user['id_user'], $start, $end])->fetch();
if ($other) {
    flash('bad', 'Keranjang Anda berisi alat untuk ' . tgl($other['tgl_sewa']) . ' sampai ' . tgl($other['tgl_kembali'])
        . '. Satu pesanan hanya untuk satu periode sewa. Selesaikan checkout atau kosongkan keranjang dulu.');
    redirect('keranjang.php');
}

$existing = q('SELECT id_keranjang, jumlah FROM keranjang WHERE id_user = ? AND id_alat = ?', [$user['id_user'], $alat['id_alat']])->fetch();
$totalQty = $qty + ($existing ? (int) $existing['jumlah'] : 0);
$available = available_qty($alat, $start, $end);
if ($available < $totalQty) {
    flash('bad', $available === 0
        ? 'Maaf, ' . $alat['nama_alat'] . ' sudah habis di tanggal itu.'
        : 'Sisa ' . $alat['nama_alat'] . ' di tanggal itu hanya ' . $available . ' unit.');
    redirect($withDates);
}

if ($existing) {
    q('UPDATE keranjang SET jumlah = ? WHERE id_keranjang = ?', [$totalQty, $existing['id_keranjang']]);
} else {
    q('INSERT INTO keranjang (id_user, id_alat, jumlah, tgl_sewa, tgl_kembali) VALUES (?, ?, ?, ?, ?)',
        [$user['id_user'], $alat['id_alat'], $qty, $start, $end]);
}

if ($mode === 'now') {
    redirect('checkout.php');
}
flash('ok', $alat['nama_alat'] . ' masuk keranjang.');
redirect('keranjang.php');
