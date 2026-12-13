<?php
require __DIR__ . '/../app/bootstrap.php';
expire_unpaid_orders();

$search = trim((string) ($_GET['q'] ?? ''));
$kat = (int) ($_GET['kategori'] ?? 0);
$start = (string) ($_GET['start'] ?? '');
$end = (string) ($_GET['end'] ?? '');
$sort = (string) ($_GET['urut'] ?? 'termurah');
$onlyAvailable = !empty($_GET['tersedia']);

$cats = q('SELECT id_kategori, nama_kategori FROM kategori ORDER BY id_kategori')->fetchAll();

$where = ['1 = 1'];
$params = [];
if ($search !== '') {
    $like = '%' . addcslashes($search, '%_\\') . '%';
    $where[] = '(p.nama_alat LIKE ? OR p.deskripsi LIKE ? OR p.bentuk LIKE ?)';
    array_push($params, $like, $like, $like);
}
if ($kat > 0) {
    $where[] = 'p.id_kategori = ?';
    $params[] = $kat;
}
$orders = [
    'termurah'  => 'p.harga_per_hari ASC, p.nama_alat ASC',
    'tertinggi' => 'p.harga_per_hari DESC, p.nama_alat ASC',
    'nama'      => 'p.nama_alat ASC',
    'terbaru'   => 'p.id_alat DESC',
];
$orderSql = $orders[$sort] ?? $orders['termurah'];

$items = q('SELECT p.*, k.nama_kategori, ' . SQL_FOTO_UTAMA . '
            FROM peralatan p JOIN kategori k ON k.id_kategori = p.id_kategori
            WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $orderSql, $params)->fetchAll();

$dateError = null;
$datesOk = false;
if ($start !== '' || $end !== '') {
    $dateError = validate_rental_dates($start, $end);
    $datesOk = $dateError === null;
}
$days = 0;
if ($datesOk) {
    $days = rental_days($start, $end);
    $peak = reserved_peak(array_column($items, 'id_alat'), $start, $end);
    foreach ($items as &$it) {
        $it['available'] = max(0, (int) $it['stok'] - ($peak[(int) $it['id_alat']] ?? 0));
    }
    unset($it);
    if ($onlyAvailable) {
        $items = array_values(array_filter($items, fn($i) => $i['available'] > 0));
    }
}

$detailQuery = $datesOk ? '&start=' . urlencode($start) . '&end=' . urlencode($end) : '';
$filtersActive = $search !== '' || $kat > 0 || $datesOk;

page_header('Katalog alat — Sibolangtim', 'katalog', 'page-catalog');
?>
<section class="catalog-hero">
    <div class="wrap catalog-hero-inner">
        <p class="catalog-hero-badge">KOLEKSI PERLENGKAPAN OUTDOOR</p>
        <h1>Katalog alat</h1>
        <p class="catalog-hero-sub">Pilih perlengkapan mendaki &amp; camping terbaik yang siap menemani perjalananmu.</p>
        <p class="catalog-count"><?= count($items) ?> alat ditemukan<?= $datesOk ? ' untuk ' . e(tgl($start)) . ' sampai ' . e(tgl($end)) . ' (' . $days . ' hari)' : '' ?>.</p>
    </div>
</section>

<div class="wrap catalog">
    <aside class="filters">
        <details class="filter-box" open id="filter-box">
            <summary>Saring dan urutkan</summary>
            <form method="get" class="form" data-busy="Menyaring">
                <div class="field">
                    <label for="c-q">Cari nama alat</label>
                    <input id="c-q" type="search" name="q" value="<?= e($search) ?>" placeholder="mis. carrier 60">
                </div>
                <fieldset class="field">
                    <legend>Kategori</legend>
                    <label class="radio"><input type="radio" name="kategori" value="0"<?= $kat === 0 ? ' checked' : '' ?>> Semua kategori</label>
                    <?php foreach ($cats as $c): ?>
                        <label class="radio"><input type="radio" name="kategori" value="<?= (int) $c['id_kategori'] ?>"<?= $kat === (int) $c['id_kategori'] ? ' checked' : '' ?>> <?= e($c['nama_kategori']) ?></label>
                    <?php endforeach; ?>
                </fieldset>
                <div class="field<?= $dateError ? ' has-error' : '' ?>">
                    <label for="c-start">Tanggal sewa</label>
                    <input id="c-start" type="date" name="start" value="<?= e($start) ?>" min="<?= e(date('Y-m-d')) ?>">
                </div>
                <div class="field<?= $dateError ? ' has-error' : '' ?>">
                    <label for="c-end">Tanggal kembali</label>
                    <input id="c-end" type="date" name="end" value="<?= e($end) ?>" min="<?= e(date('Y-m-d')) ?>">
                    <?php if ($dateError): ?><p class="field-error" role="alert"><?= e($dateError) ?></p><?php endif; ?>
                </div>
                <label class="check"><input type="checkbox" name="tersedia" value="1"<?= $onlyAvailable ? ' checked' : '' ?>> Hanya yang tersedia di tanggal itu</label>
                <div class="field">
                    <label for="c-sort">Urutkan</label>
                    <select id="c-sort" name="urut">
                        <option value="termurah"<?= $sort === 'termurah' ? ' selected' : '' ?>>Harga termurah</option>
                        <option value="tertinggi"<?= $sort === 'tertinggi' ? ' selected' : '' ?>>Harga tertinggi</option>
                        <option value="nama"<?= $sort === 'nama' ? ' selected' : '' ?>>Nama A sampai Z</option>
                        <option value="terbaru"<?= $sort === 'terbaru' ? ' selected' : '' ?>>Terbaru</option>
                    </select>
                </div>
                <div class="filter-actions">
                    <button class="btn btn-primary" type="submit">Terapkan</button>
                    <?php if ($filtersActive || $sort !== 'termurah'): ?><a class="btn btn-line" href="<?= e(url('katalog.php')) ?>">Atur ulang</a><?php endif; ?>
                </div>
            </form>
        </details>
    </aside>

    <section class="results" aria-live="polite">
        <?php if (!$items): ?>
            <div class="empty">
                <h2>Tidak ada alat yang cocok</h2>
                <p>Coba kata kunci yang lebih pendek, pilih kategori lain, atau geser tanggal sewa.</p>
                <a class="btn btn-primary" href="<?= e(url('katalog.php')) ?>">Tampilkan semua alat</a>
            </div>
        <?php else: ?>
            <ul class="rows">
                <?php foreach ($items as $it):
                    $unavailable = $datesOk && $it['available'] < 1; ?>
                    <li>
                        <a class="row-item<?= $unavailable ? ' is-out' : '' ?>" href="<?= e(url('alat.php?id=' . (int) $it['id_alat'] . $detailQuery)) ?>">
                            <img class="row-img" src="<?= e(equipment_image($it)) ?>" alt="" width="120" height="90" loading="lazy">
                            <span class="row-main">
                                <span class="row-cat"><?= e($it['nama_kategori']) ?></span>
                                <span class="row-name"><?= e($it['nama_alat']) ?></span>
                                <span class="row-spec"><?= e($it['kapasitas']) ?><?= $it['ukuran'] ? ', ' . e($it['ukuran']) : '' ?></span>
                                <span class="row-state">
                                    <?php if ($datesOk): ?>
                                        <?php if ($unavailable): ?><span class="tag tag-bad">Habis di tanggal ini</span>
                                        <?php else: ?><span class="tag tag-ok">Tersedia <?= (int) $it['available'] ?> unit</span><?php endif; ?>
                                    <?php elseif ((int) $it['stok'] < 1): ?>
                                        <span class="tag tag-bad">Stok habis</span>
                                    <?php else: ?>
                                        <span class="tag tag-done">Stok <?= (int) $it['stok'] ?> unit</span>
                                    <?php endif; ?>
                                </span>
                            </span>
                            <span class="row-price">
                                <span class="price"><?= e(rupiah($it['harga_per_hari'])) ?></span>
                                <span class="per">per hari</span>
                                <?php if ($datesOk): ?><span class="est"><?= $days ?> hari: <?= e(rupiah($it['harga_per_hari'] * $days)) ?></span><?php endif; ?>
                            </span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
<?php page_footer();
