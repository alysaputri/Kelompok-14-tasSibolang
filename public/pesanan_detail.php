<?php
require __DIR__ . '/../app/bootstrap.php';
$user = require_login();
expire_unpaid_orders();

$code = (string) ($_GET['code'] ?? '');
$order = q('SELECT * FROM pesanan WHERE kode_pesanan = ? AND id_user = ?', [$code, $user['id_user']])->fetch();
if (!$order) {
    http_response_code(404);
    page_header('Pesanan tidak ditemukan — Sibolangtim', 'pesanan');
    echo '<section class="wrap empty"><h1>Pesanan tidak ditemukan</h1><a class="btn btn-primary" href="' . e(url('pesanan.php')) . '">Ke pesanan saya</a></section>';
    page_footer();
    exit;
}

if (is_post()) {
    verify_csrf();
    if (post_str('action') === 'cancel' && $order['status_pesanan'] === 'Menunggu pembayaran') {
        q("UPDATE pesanan SET status_pesanan = 'Dibatalkan' WHERE id_pesanan = ? AND status_pesanan = 'Menunggu pembayaran'", [$order['id_pesanan']]);
        flash('info', 'Pesanan dibatalkan. Stok sudah dilepas.');
    }
    redirect('pesanan_detail.php?code=' . urlencode($code));
}

$items = order_items((int) $order['id_pesanan']);
$payments = order_payments((int) $order['id_pesanan']);
$status = $order['status_pesanan'];
$messages = [
    'Menunggu pembayaran' => 'Selesaikan pembayaran sebelum ' . tgl_waktu($order['batas_waktu_bayar']) . '.',
    'Menunggu konfirmasi' => 'Bukti pembayaran sudah kami terima. Admin sedang memeriksanya.',
    'Dikonfirmasi'        => 'Pembayaran dikonfirmasi. Ambil alat pada ' . tgl($order['tgl_sewa']) . ' dan bawa ' . $order['jaminan_diserahkan'] . '.',
    'Dipinjam'            => 'Alat sedang Anda pinjam. Kembalikan paling lambat ' . tgl($order['tgl_kembali']) . '.',
    'Dikembalikan'        => 'Alat sudah dikembalikan dan sedang diperiksa admin.',
    'Selesai'             => 'Pesanan selesai. Terima kasih sudah menyewa di Sibolangtim.',
    'Dibatalkan'          => 'Pesanan ini dibatalkan. Jika karena belum dibayar, stok sudah dilepas.',
];

page_header('Pesanan ' . $order['kode_pesanan'] . ' — Sibolangtim', 'pesanan', 'page-order');
?>
<section class="wrap order-heading">
    <div class="order-heading-top">
        <a class="order-back" href="<?= e(url('pesanan.php')) ?>">← Kembali ke Pesanan Saya</a>
        <div class="order-heading-status"><?= status_tag($status) ?></div>
    </div>
    <h1>Rincian Pesanan <span>#<?= e($order['kode_pesanan']) ?></span></h1>
    <p class="lead"><?= e($messages[$status] ?? '') ?></p>
    <?php render_stepper($status); ?>
    <?php if ($status === 'Menunggu pembayaran'): ?>
        <p class="order-pay-action"><a class="btn btn-accent" href="<?= e(url('pembayaran.php?code=' . urlencode($order['kode_pesanan']))) ?>">Bayar sekarang →</a></p>
    <?php endif; ?>
</section>

<div class="wrap order-detail">
    <?php render_order_body($order, $items, $payments); ?>
</div>
<?php page_footer();
