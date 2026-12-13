<?php
require __DIR__ . '/../app/bootstrap.php';
expire_unpaid_orders();

$id = (int) ($_GET['id'] ?? 0);
$alat = q('SELECT p.*, k.nama_kategori, ' . SQL_FOTO_UTAMA . '
           FROM peralatan p JOIN kategori k ON k.id_kategori = p.id_kategori
           WHERE p.id_alat = ?', [$id])->fetch();
if (!$alat) {
    http_response_code(404);
    page_header('Alat tidak ditemukan — Sibolangtim', 'katalog');
    echo '<section class="wrap empty"><h1>Alat tidak ditemukan</h1><p>Alat ini mungkin sudah tidak disewakan.</p><a class="btn btn-primary" href="' . e(url('katalog.php')) . '">Kembali ke katalog</a></section>';
    page_footer();
    exit;
}

$start = (string) ($_GET['start'] ?? '');
$end = (string) ($_GET['end'] ?? '');
$datesOk = validate_rental_dates($start, $end) === null;
$available = $datesOk ? available_qty($alat, $start, $end) : null;
$fotos = [];
foreach (q('SELECT nama_file FROM foto_peralatan WHERE id_alat = ? ORDER BY is_utama DESC, id_foto', [$alat['id_alat']])->fetchAll() as $f) {
    $real = foto_file('peralatan', $f['nama_file']);
    if ($real) {
        $fotos[] = $real;
    }
}
$mainImage = equipment_image($alat);
$others = q('SELECT p.id_alat, p.nama_alat, p.harga_per_hari FROM peralatan p
             WHERE p.id_kategori = ? AND p.id_alat <> ? ORDER BY p.harga_per_hari LIMIT 4', [$alat['id_kategori'], $alat['id_alat']])->fetchAll();
$backQuery = $datesOk ? '&start=' . urlencode($start) . '&end=' . urlencode($end) : '';

page_header($alat['nama_alat'] . ' — Sibolangtim', 'katalog', 'page-detail');
?>
<div class="wrap crumbs detail-crumbs">
    <a class="detail-back" href="<?= e(url('katalog.php')) ?>">← Kembali ke Katalog</a>
    <span aria-hidden="true">/</span>
    <a class="detail-category" href="<?= e(url('katalog.php?kategori=' . (int) $alat['id_kategori'] . $backQuery)) ?>"><?= e($alat['nama_kategori']) ?></a>
</div>

<div class="wrap detail">
    <article class="detail-main">
        <div class="detail-gallery">
            <div class="detail-photo">
                <img id="foto-utama" src="<?= e($mainImage) ?>" alt="Foto <?= e($alat['nama_alat']) ?>" width="720" height="540">
            </div>
            <?php if (count($fotos) > 1): ?>
                <ul class="thumbs" aria-label="Foto lainnya">
                    <?php foreach ($fotos as $f): ?>
                        <li><button type="button" data-foto="<?= e(upload_url('peralatan', $f)) ?>"><img src="<?= e(upload_url('peralatan', $f)) ?>" alt="" width="72" height="54" loading="lazy"></button></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <section class="detail-info">
            <p class="detail-info-label">Tentang perlengkapan</p>
            <p class="lead"><?= e($alat['deskripsi']) ?></p>

            <h2 class="h3">Spesifikasi</h2>
            <dl class="spec">
                <div><dt>Kapasitas</dt><dd><?= e($alat['kapasitas'] ?: '-') ?></dd></div>
                <div><dt>Ukuran</dt><dd><?= e($alat['ukuran'] ?: '-') ?></dd></div>
                <div><dt>Bentuk</dt><dd><?= e($alat['bentuk'] ?: '-') ?></dd></div>
                <div><dt>Status ketersediaan</dt><dd>
                    <?php if ($datesOk): ?>
                        <?php if ($available > 0): ?><span class="tag tag-ok">Tersedia <?= (int) $available ?> unit</span> <span class="muted"><?= e(tgl($start)) ?> sampai <?= e(tgl($end)) ?></span>
                        <?php else: ?><span class="tag tag-bad">Habis di tanggal ini</span> <span class="muted">Coba geser tanggal.</span><?php endif; ?>
                    <?php else: ?>
                        <?php if ((int) $alat['stok'] < 1): ?><span class="tag tag-bad">Stok habis</span><?php else: ?><span class="tag tag-done">Stok <?= (int) $alat['stok'] ?> unit</span> <span class="muted">Isi tanggal untuk cek sisa unit.</span><?php endif; ?>
                    <?php endif; ?>
                </dd></div>
                <div><dt>Jaminan</dt><dd><?= e($alat['jaminan'] ?: '-') ?> <span class="muted">diserahkan saat pengambilan dan dikembalikan setelah alat kembali.</span></dd></div>
                <div><dt>Denda keterlambatan</dt><dd><?= e(rupiah($alat['denda_per_hari'])) ?> <span class="muted">per unit per hari, dibayar saat pengembalian.</span></dd></div>
            </dl>

            <?php if ($others): ?>
                <h2 class="h3">Alat lain di <?= e($alat['nama_kategori']) ?></h2>
                <ul class="mini-list">
                    <?php foreach ($others as $o): ?>
                        <li><a href="<?= e(url('alat.php?id=' . (int) $o['id_alat'] . $backQuery)) ?>"><?= e($o['nama_alat']) ?></a><span class="price-sm"><?= e(rupiah($o['harga_per_hari'])) ?> per hari</span></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </article>

    <aside class="calc-wrap" aria-label="Kalkulator sewa">
        <form id="calc" class="calc form" method="post" action="<?= e(url('cart_add.php')) ?>" novalidate
              data-id="<?= (int) $alat['id_alat'] ?>" data-price="<?= (int) $alat['harga_per_hari'] ?>" data-stock="<?= (int) $alat['stok'] ?>"
              data-api="<?= e(url('api/availability.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id_alat" value="<?= (int) $alat['id_alat'] ?>">
            <input type="hidden" name="return" value="<?= e('alat.php?id=' . (int) $alat['id_alat']) ?>">
            <p class="detail-product-category"><?= e($alat['nama_kategori']) ?></p>
            <h1 class="detail-product-title"><?= e($alat['nama_alat']) ?></h1>
            <p class="detail-stock">
                <?php if ($datesOk): ?>
                    <?php if ($available > 0): ?><span class="tag tag-ok">Sisa <?= (int) $available ?> unit</span>
                    <?php else: ?><span class="tag tag-bad">Habis di tanggal ini</span><?php endif; ?>
                <?php else: ?>
                    <?php if ((int) $alat['stok'] < 1): ?><span class="tag tag-bad">Stok habis</span><?php else: ?><span class="tag tag-done">Stok <?= (int) $alat['stok'] ?> unit</span><?php endif; ?>
                <?php endif; ?>
            </p>
            <p class="calc-price"><span class="price-xl"><?= e(rupiah($alat['harga_per_hari'])) ?></span> <span class="per">per hari</span></p>

            <div class="field-row">
                <div class="field">
                    <label for="k-start">Tanggal sewa</label>
                    <input id="k-start" type="date" name="tgl_sewa" value="<?= e($datesOk ? $start : '') ?>" min="<?= e(date('Y-m-d')) ?>" required>
                </div>
                <div class="field">
                    <label for="k-end">Tanggal kembali</label>
                    <input id="k-end" type="date" name="tgl_kembali" value="<?= e($datesOk ? $end : '') ?>" min="<?= e(date('Y-m-d')) ?>" required>
                </div>
            </div>
            <div class="field">
                <label for="k-qty">Jumlah unit</label>
                <input id="k-qty" type="number" name="jumlah" value="1" min="1" max="<?= (int) $alat['stok'] ?>" inputmode="numeric">
            </div>

            <div class="calc-status is-idle" data-status role="status" aria-live="polite">Pilih tanggal sewa dan tanggal kembali.</div>

            <dl class="calc-sum">
                <div><dt>Lama sewa</dt><dd data-out="days">-</dd></div>
                <div><dt>Harga per hari</dt><dd data-out="price"><?= e(rupiah($alat['harga_per_hari'])) ?></dd></div>
                <div class="calc-total"><dt>Total biaya sewa</dt><dd data-out="total">-</dd></div>
            </dl>

            <div class="calc-actions">
                <button class="btn btn-line" type="submit" name="mode" value="cart" data-submit>Tambah Keranjang</button>
                <button class="btn btn-accent" type="submit" name="mode" value="now" data-submit>Sewa Sekarang</button>
            </div>
            <?php if (!current_user()): ?><p class="hint">Anda akan diminta masuk dulu sebelum menyimpan ke keranjang.</p><?php endif; ?>
        </form>
    </aside>
</div>
<?php page_footer();
