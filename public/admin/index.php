<?php
require __DIR__ . '/../../app/bootstrap.php';
require_admin();
expire_unpaid_orders();

$statuses = ['Menunggu konfirmasi', 'Menunggu pembayaran', 'Dikonfirmasi', 'Dipinjam', 'Dikembalikan', 'Selesai', 'Dibatalkan'];
$slugToStatus = [];
foreach ($statuses as $s) {
    $slugToStatus[slugify($s)] = $s;
}
$filterSlug = (string) ($_GET['status'] ?? '');
$filter = $slugToStatus[$filterSlug] ?? '';
$search = trim((string) ($_GET['q'] ?? ''));

$counts = [];
foreach (q('SELECT status_pesanan, COUNT(*) AS n FROM pesanan GROUP BY status_pesanan')->fetchAll() as $r) {
    $counts[$r['status_pesanan']] = (int) $r['n'];
}

$where = ['1 = 1'];
$params = [];
if ($filter !== '') {
    $where[] = 'status_pesanan = ?';
    $params[] = $filter;
}
if ($search !== '') {
    $like = '%' . addcslashes($search, '%_\\') . '%';
    $where[] = '(kode_pesanan LIKE ? OR nama_penyewa LIKE ? OR no_hp_penyewa LIKE ?)';
    array_push($params, $like, $like, $like);
}
$orders = q("SELECT * FROM pesanan WHERE " . implode(' AND ', $where) . " ORDER BY (status_pesanan = 'Menunggu konfirmasi') DESC, id_pesanan DESC LIMIT 200", $params)->fetchAll();

page_header('Kelola pesanan — Sibolangtim', 'admin', 'page-admin page-admin-orders');
admin_nav('pesanan');
?>
<section class="wrap page-head">
    <h1>Kelola pesanan</h1>
    <p class="muted"><?= (int) ($counts['Menunggu konfirmasi'] ?? 0) ?> pesanan menunggu konfirmasi pembayaran.</p>
</section>

<div class="wrap admin-orders-panel">
    <nav class="tabs" aria-label="Saring status">
        <a href="<?= e(url('admin/index.php')) ?>"<?= $filter === '' ? ' aria-current="page"' : '' ?>>Semua <span class="count"><?= array_sum($counts) ?></span></a>
        <?php foreach ($statuses as $s): ?>
            <a href="<?= e(url('admin/index.php?status=' . slugify($s))) ?>"<?= $filter === $s ? ' aria-current="page"' : '' ?>><?= e($s) ?> <span class="count"><?= $counts[$s] ?? 0 ?></span></a>
        <?php endforeach; ?>
    </nav>

    <form class="inline-search" method="get">
        <?php if ($filterSlug !== '' && $filter !== ''): ?><input type="hidden" name="status" value="<?= e($filterSlug) ?>"><?php endif; ?>
        <label class="sr-only" for="a-q">Cari kode, nama, atau nomor HP</label>
        <input id="a-q" type="search" name="q" value="<?= e($search) ?>" placeholder="Cari kode, nama, atau nomor HP">
        <button class="btn btn-line" type="submit">Cari</button>
    </form>

    <?php if (!$orders): ?>
        <div class="empty"><h2>Tidak ada pesanan</h2><p>Belum ada pesanan yang cocok dengan saringan ini.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Kode</th><th>Penyewa</th><th>Periode sewa</th><th class="num">Total</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td data-label="Kode"><a href="<?= e(url('admin/order.php?code=' . urlencode($o['kode_pesanan']))) ?>"><?= e($o['kode_pesanan']) ?></a><br><span class="muted"><?= (int) $o['lama_sewa'] ?> hari</span></td>
                        <td data-label="Penyewa"><?= e($o['nama_penyewa']) ?><br><span class="muted"><?= e($o['no_hp_penyewa']) ?></span></td>
                        <td data-label="Periode sewa"><?= e(tgl($o['tgl_sewa'])) ?> sampai <?= e(tgl($o['tgl_kembali'])) ?></td>
                        <td data-label="Total" class="num"><?= e(rupiah($o['total_pembayaran'])) ?></td>
                        <td data-label="Status"><?= status_tag($o['status_pesanan']) ?></td>
                        <td><a class="btn btn-line btn-sm" href="<?= e(url('admin/order.php?code=' . urlencode($o['kode_pesanan']))) ?>">Buka</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php page_footer();
