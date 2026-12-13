<?php
require __DIR__ . '/../../app/bootstrap.php';
require_admin();
expire_unpaid_orders();

$code = (string) ($_GET['code'] ?? $_POST['code'] ?? '');
$order = q('SELECT o.*, u.email AS user_email, u.no_ktp AS user_ktp
            FROM pesanan o JOIN users u ON u.id_user = o.id_user WHERE o.kode_pesanan = ?', [$code])->fetch();
if (!$order) {
    http_response_code(404);
    page_header('Pesanan tidak ditemukan — Sibolangtim', 'admin');
    echo '<section class="wrap empty"><h1>Pesanan tidak ditemukan</h1><a class="btn btn-primary" href="' . e(url('admin/index.php')) . '">Kembali</a></section>';
    page_footer();
    exit;
}

if (is_post()) {
    verify_csrf();
    $action = post_str('action');
    $pdo = db();
    $oid = (int) $order['id_pesanan'];
    $status = $order['status_pesanan'];

    if ($action === 'konfirmasi' && $status === 'Menunggu konfirmasi') {
        q("UPDATE pesanan SET status_pesanan = 'Dikonfirmasi' WHERE id_pesanan = ? AND status_pesanan = 'Menunggu konfirmasi'", [$oid]);
        flash('ok', 'Pembayaran dikonfirmasi. Penyewa bisa mengambil alat pada tanggal sewa.');
    } elseif ($action === 'tolak' && $status === 'Menunggu konfirmasi') {
        $note = post_str('note');
        if (mb_strlen($note) < 3) {
            flash('bad', 'Tulis alasan penolakan agar penyewa tahu apa yang harus diperbaiki.');
        } else {
            $pdo->beginTransaction();
            q('UPDATE pembayaran SET catatan_admin = ? WHERE id_pesanan = ? AND catatan_admin IS NULL', [mb_substr($note, 0, 190), $oid]);
            q("UPDATE pesanan SET status_pesanan = 'Menunggu pembayaran', batas_waktu_bayar = ? WHERE id_pesanan = ? AND status_pesanan = 'Menunggu konfirmasi'", [new_payment_deadline(), $oid]);
            $pdo->commit();
            flash('info', 'Bukti ditolak. Penyewa diminta mengunggah ulang dan batas bayar diperpanjang.');
        }
    } elseif ($action === 'serahkan' && $status === 'Dikonfirmasi') {
        q("UPDATE pesanan SET status_pesanan = 'Dipinjam' WHERE id_pesanan = ? AND status_pesanan = 'Dikonfirmasi'", [$oid]);
        flash('ok', 'Alat diserahkan. Status pesanan: Dipinjam.');
    } elseif ($action === 'kembali' && $status === 'Dipinjam') {
        $returned = post_str('tgl_dikembalikan');
        if (!valid_date($returned) || $returned > date('Y-m-d') || $returned < $order['tgl_sewa']) {
            flash('bad', 'Tanggal pengembalian harus antara tanggal sewa dan hari ini.');
        } else {
            q("UPDATE pesanan SET status_pesanan = 'Dikembalikan', tgl_dikembalikan = ? WHERE id_pesanan = ? AND status_pesanan = 'Dipinjam'", [$returned, $oid]);
            flash('ok', 'Pengembalian dicatat. Periksa kondisi alat, lalu tandai selesai.');
        }
    } elseif ($action === 'selesai' && $status === 'Dikembalikan') {
        q("UPDATE pesanan SET status_pesanan = 'Selesai' WHERE id_pesanan = ? AND status_pesanan = 'Dikembalikan'", [$oid]);
        flash('ok', 'Pesanan selesai. Kembalikan jaminan (' . $order['jaminan_diserahkan'] . ') ke penyewa.');
    } elseif ($action === 'batal' && in_array($status, ['Menunggu pembayaran', 'Menunggu konfirmasi', 'Dikonfirmasi'], true)) {
        q("UPDATE pesanan SET status_pesanan = 'Dibatalkan' WHERE id_pesanan = ?", [$oid]);
        flash('info', 'Pesanan dibatalkan dan stok dilepas.');
    } else {
        flash('bad', 'Aksi tidak bisa dilakukan pada status pesanan saat ini.');
    }
    redirect('admin/order.php?code=' . urlencode($code));
}

$items = order_items((int) $order['id_pesanan']);
$payments = order_payments((int) $order['id_pesanan']);
$status = $order['status_pesanan'];
[$lateDays, $fine] = order_fine($order, $items);
$hidden = csrf_field() . '<input type="hidden" name="code" value="' . e($code) . '">';

page_header('Admin ' . $order['kode_pesanan'] . ' — Sibolangtim', 'admin', 'page-admin');
admin_nav('pesanan');
?>
<section class="wrap page-head">
    <p class="crumbs-inline"><a href="<?= e(url('admin/index.php')) ?>">Semua pesanan</a></p>
    <h1><?= e($order['kode_pesanan']) ?> <?= status_tag($status) ?></h1>
    <p class="muted">Email <?= e($order['user_email']) ?>, KTP <?= e($order['user_ktp']) ?>. Cocokkan dengan identitas asli saat pengambilan.</p>
    <?php render_stepper($status); ?>
</section>

<div class="wrap order-detail">
    <?php if ($status === 'Menunggu konfirmasi'): ?>
        <section class="block action-block">
            <h2 class="h3">Periksa bukti pembayaran</h2>
            <p>Total yang harus diterima: <strong><?= e(rupiah($order['total_pembayaran'])) ?></strong>. Cocokkan dengan mutasi rekening atau QRIS.</p>
            <div class="action-row">
                <form method="post" data-busy="Menyimpan"><?= $hidden ?><input type="hidden" name="action" value="konfirmasi">
                    <button class="btn btn-primary" type="submit">Konfirmasi pembayaran</button></form>
                <form method="post" class="form inline-reject" data-busy="Menyimpan"><?= $hidden ?><input type="hidden" name="action" value="tolak">
                    <label class="sr-only" for="note">Alasan penolakan</label>
                    <input id="note" name="note" placeholder="Alasan, mis. nominal kurang atau foto buram" required>
                    <button class="btn btn-line" type="submit">Tolak bukti</button></form>
            </div>
        </section>
    <?php elseif ($status === 'Dikonfirmasi'): ?>
        <section class="block action-block">
            <h2 class="h3">Serahkan alat</h2>
            <p>Penyewa mengambil <?= e(tgl($order['tgl_sewa'])) ?>. Tahan jaminan: <strong><?= e($order['jaminan_diserahkan']) ?></strong>, dan cocokkan dengan data akun.</p>
            <form method="post" data-busy="Menyimpan"><?= $hidden ?><input type="hidden" name="action" value="serahkan">
                <button class="btn btn-primary" type="submit">Alat sudah diserahkan</button></form>
        </section>
    <?php elseif ($status === 'Dipinjam'): ?>
        <section class="block action-block">
            <h2 class="h3">Terima pengembalian</h2>
            <p>Seharusnya kembali <?= e(tgl($order['tgl_kembali'])) ?>.<?= $lateDays > 0 ? ' Sudah terlambat ' . (int) $lateDays . ' hari, denda berjalan ' . e(rupiah($fine)) . '.' : '' ?> Denda dihitung otomatis dari tanggal pengembalian.</p>
            <form method="post" class="form action-row" data-busy="Menyimpan"><?= $hidden ?><input type="hidden" name="action" value="kembali">
                <div class="field"><label for="tgl_dikembalikan">Tanggal dikembalikan</label><input id="tgl_dikembalikan" type="date" name="tgl_dikembalikan" value="<?= e(date('Y-m-d')) ?>" min="<?= e($order['tgl_sewa']) ?>" max="<?= e(date('Y-m-d')) ?>"></div>
                <button class="btn btn-primary" type="submit">Catat pengembalian</button></form>
        </section>
    <?php elseif ($status === 'Dikembalikan'): ?>
        <section class="block action-block">
            <h2 class="h3">Selesaikan pesanan</h2>
            <p>Periksa kelengkapan dan kebersihan alat<?= $fine > 0 ? ', tagih denda ' . e(rupiah($fine)) : '' ?>, lalu kembalikan jaminan penyewa.</p>
            <form method="post" data-busy="Menyimpan"><?= $hidden ?><input type="hidden" name="action" value="selesai">
                <button class="btn btn-primary" type="submit">Tandai selesai</button></form>
        </section>
    <?php endif; ?>

    <?php render_order_body($order, $items, $payments); ?>

    <?php if (in_array($status, ['Menunggu pembayaran', 'Menunggu konfirmasi', 'Dikonfirmasi'], true)): ?>
        <form method="post" class="form action-row" data-confirm="Batalkan pesanan ini?"><?= $hidden ?><input type="hidden" name="action" value="batal">
            <button class="btn btn-line danger-btn" type="submit">Batalkan pesanan</button></form>
    <?php endif; ?>
</div>
<?php page_footer();
