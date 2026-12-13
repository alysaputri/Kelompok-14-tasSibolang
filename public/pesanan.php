<?php
require __DIR__ . '/../app/bootstrap.php';
$user = require_login();
expire_unpaid_orders();

// Kelompok tab -> status di database
$tabs = [
    ''           => ['Semua', null],
    'bayar'      => ['Menunggu Pembayaran', ['Menunggu pembayaran']],
    'konfirmasi' => ['Menunggu Konfirmasi', ['Menunggu konfirmasi']],
    'dipinjam'   => ['Dipinjam', ['Dikonfirmasi', 'Dipinjam', 'Dikembalikan']],
    'selesai'    => ['Selesai', ['Selesai']],
    'batal'      => ['Dibatalkan', ['Dibatalkan']],
];
$filter = (string) ($_GET['status'] ?? '');
if (!isset($tabs[$filter])) {
    $filter = '';
}

$counts = [];
foreach (q('SELECT status_pesanan, COUNT(*) AS n FROM pesanan WHERE id_user = ? GROUP BY status_pesanan', [$user['id_user']])->fetchAll() as $r) {
    $counts[$r['status_pesanan']] = (int) $r['n'];
}
$total = array_sum($counts);

$sql = 'SELECT * FROM pesanan WHERE id_user = ?';
$params = [$user['id_user']];
if ($tabs[$filter][1] !== null) {
    $statuses = $tabs[$filter][1];
    $sql .= ' AND status_pesanan IN (' . implode(',', array_fill(0, count($statuses), '?')) . ')';
    $params = array_merge($params, $statuses);
}
$orders = q($sql . ' ORDER BY id_pesanan DESC', $params)->fetchAll();

$itemNames = [];
if ($orders) {
    $ids = array_column($orders, 'id_pesanan');
    $in = implode(',', array_fill(0, count($ids), '?'));
    foreach (q("SELECT d.id_pesanan, p.nama_alat, d.jumlah FROM detail_pesanan d JOIN peralatan p ON p.id_alat = d.id_alat WHERE d.id_pesanan IN ($in) ORDER BY d.id_detail", $ids)->fetchAll() as $r) {
        $itemNames[$r['id_pesanan']][] = $r['nama_alat'] . ($r['jumlah'] > 1 ? ' x' . $r['jumlah'] : '');
    }
}

page_header('Pesanan saya — Sibolangtim', 'pesanan', 'page-orders');
?>
<div class="orders-page">
    <section class="wrap page-head">
        <h1>Pesanan saya</h1>
    </section>

    <div class="wrap">
        <div class="orders-panel">
            <nav class="tabs orders-tabs" aria-label="Saring status pesanan">
                <?php foreach ($tabs as $key => [$label, $statuses]):
                    $n = $statuses === null ? $total : array_sum(array_map(fn($s) => $counts[$s] ?? 0, $statuses)); ?>
                    <a href="<?= e(url('pesanan.php' . ($key !== '' ? '?status=' . $key : ''))) ?>"<?= $filter === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?> <span class="count"><?= $n ?></span></a>
                <?php endforeach; ?>
            </nav>

            <?php if (!$orders): ?>
                <div class="empty">
                    <h2><?= $total === 0 ? 'Belum ada pesanan' : 'Tidak ada pesanan di status ini' ?></h2>
                    <p><?= $total === 0 ? 'Pesanan yang Anda buat akan muncul di sini beserta statusnya.' : 'Coba lihat tab lain.' ?></p>
                    <a class="btn btn-primary" href="<?= e(url('katalog.php')) ?>">Cari alat untuk disewa</a>
                </div>
            <?php else: ?>
                <ul class="order-list">
                    <?php foreach ($orders as $o): ?>
                        <li class="order-row">
                            <div class="order-id">
                                <a class="order-code" href="<?= e(url('pesanan_detail.php?code=' . urlencode($o['kode_pesanan']))) ?>"><?= e($o['kode_pesanan']) ?></a>
                                <p class="muted">Sewa <?= e(tgl($o['tgl_sewa'])) ?> sampai <?= e(tgl($o['tgl_kembali'])) ?></p>
                            </div>
                            <div class="order-items"><?= e(implode(', ', $itemNames[$o['id_pesanan']] ?? [])) ?></div>
                            <div class="order-total"><span class="price"><?= e(rupiah($o['total_pembayaran'])) ?></span></div>
                            <div class="order-state">
                                <?= status_tag($o['status_pesanan']) ?>
                                <?php if ($o['status_pesanan'] === 'Menunggu pembayaran'): ?>
                                    <a class="btn btn-accent btn-sm" href="<?= e(url('pembayaran.php?code=' . urlencode($o['kode_pesanan']))) ?>">Bayar sekarang</a>
                                <?php else: ?>
                                    <a class="link-btn" href="<?= e(url('pesanan_detail.php?code=' . urlencode($o['kode_pesanan']))) ?>">Lihat rincian</a>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php page_footer();
