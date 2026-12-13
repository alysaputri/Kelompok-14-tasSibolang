<?php
require __DIR__ . '/../app/bootstrap.php';
$user = require_login();
expire_unpaid_orders();

if (is_post()) {
    verify_csrf();
    $action = post_str('action');
    if ($action === 'remove') {
        q('DELETE FROM keranjang WHERE id_keranjang = ? AND id_user = ?', [(int) ($_POST['item_id'] ?? 0), $user['id_user']]);
        flash('info', 'Alat dihapus dari keranjang.');
    } elseif ($action === 'clear') {
        q('DELETE FROM keranjang WHERE id_user = ?', [$user['id_user']]);
        flash('info', 'Keranjang dikosongkan.');
    }
    redirect('keranjang.php');
}

$items = q('SELECT c.id_keranjang, c.id_alat, c.jumlah, c.tgl_sewa, c.tgl_kembali,
                   p.nama_alat, p.harga_per_hari, p.stok, k.nama_kategori, ' . SQL_FOTO_UTAMA . '
            FROM keranjang c
            JOIN peralatan p ON p.id_alat = c.id_alat
            JOIN kategori k ON k.id_kategori = p.id_kategori
            WHERE c.id_user = ? ORDER BY c.id_keranjang', [$user['id_user']])->fetchAll();

$total = 0;
$hasProblem = false;
foreach ($items as &$it) {
    $it['days'] = $it['tgl_sewa'] && $it['tgl_kembali'] ? max(0, rental_days($it['tgl_sewa'], $it['tgl_kembali'])) : 0;
    $it['subtotal'] = $it['harga_per_hari'] * $it['days'] * $it['jumlah'];
    $it['problem'] = null;
    if (!$it['tgl_sewa'] || $it['tgl_sewa'] < date('Y-m-d')) {
        $it['problem'] = 'Tanggal sewa sudah lewat. Hapus lalu pilih tanggal baru.';
    } else {
        $left = available_qty($it, $it['tgl_sewa'], $it['tgl_kembali']);
        if ($left < $it['jumlah']) {
            $it['problem'] = $left === 0 ? 'Stok habis di tanggal ini.' : 'Sisa hanya ' . $left . ' unit di tanggal ini.';
        }
    }
    $hasProblem = $hasProblem || $it['problem'] !== null;
    $total += $it['subtotal'];
}
unset($it);

page_header('Keranjang — Sibolangtim', 'keranjang', 'page-cart');
?>
<section class="wrap cart-page-head">
    <div class="cart-title-card">
        <h1>Keranjang &amp; Konfirmasi Sewa</h1>
        <ol class="rent-steps" aria-label="Alur sewa">
            <li class="is-current" aria-current="step"><span class="rent-step-number">1.</span> Cek Alat di Keranjang</li>
            <li><span class="rent-step-number">2.</span> Isi Data Penyewa &amp; Checkout</li>
            <li><span class="rent-step-number">3.</span> Selesai</li>
        </ol>
    </div>
</section>

<?php if (!$items): ?>
    <section class="wrap cart-empty-layout">
        <div class="empty cart-empty-card">
            <h2>Keranjang masih kosong</h2>
            <p>Pilih alat dan tanggal sewa di katalog, lalu tambahkan ke sini.</p>
            <a class="btn btn-primary" href="<?= e(url('katalog.php')) ?>">Jelajahi Katalog Alat</a>
        </div>
        <nav class="cart-shortcuts" aria-label="Kategori populer">
            <a class="cart-shortcut" href="<?= e(url('katalog.php?kategori=1')) ?>">
                <span class="cart-shortcut-number">01</span>
                <span class="cart-shortcut-name">Tenda</span>
                <span class="cart-shortcut-arrow" aria-hidden="true">↗</span>
            </a>
            <a class="cart-shortcut" href="<?= e(url('katalog.php?kategori=2')) ?>">
                <span class="cart-shortcut-number">02</span>
                <span class="cart-shortcut-name">Tas &amp; Carrier</span>
                <span class="cart-shortcut-arrow" aria-hidden="true">↗</span>
            </a>
            <a class="cart-shortcut" href="<?= e(url('katalog.php?kategori=4')) ?>">
                <span class="cart-shortcut-number">03</span>
                <span class="cart-shortcut-name">Alat Masak</span>
                <span class="cart-shortcut-arrow" aria-hidden="true">↗</span>
            </a>
        </nav>
    </section>
<?php else: ?>
    <div class="wrap cart">
        <ul class="cart-list">
            <?php foreach ($items as $it): ?>
                <li class="cart-row<?= $it['problem'] ? ' has-problem' : '' ?>">
                    <img class="cart-img" src="<?= e(equipment_image($it)) ?>" alt="" width="96" height="72">
                    <div class="cart-main">
                        <a class="cart-name" href="<?= e(url('alat.php?id=' . (int) $it['id_alat'])) ?>"><?= e($it['nama_alat']) ?></a>
                        <p class="cart-dates"><?= e(tgl($it['tgl_sewa'])) ?> sampai <?= e(tgl($it['tgl_kembali'])) ?>, <?= (int) $it['days'] ?> hari</p>
                        <p class="muted"><?= (int) $it['jumlah'] ?> unit x <?= e(rupiah($it['harga_per_hari'])) ?> x <?= (int) $it['days'] ?> hari</p>
                        <?php if ($it['problem']): ?><p class="field-error" role="alert"><?= e($it['problem']) ?></p><?php endif; ?>
                    </div>
                    <div class="cart-sub">
                        <span class="price"><?= e(rupiah($it['subtotal'])) ?></span>
                        <form method="post" data-confirm="Hapus alat ini dari keranjang?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="item_id" value="<?= (int) $it['id_keranjang'] ?>">
                            <button class="link-btn danger" type="submit">Hapus</button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>

        <aside class="cart-summary">
            <h2 class="h3">Ringkasan biaya</h2>
            <dl class="calc-sum">
                <div class="calc-total"><dt>Total biaya sewa</dt><dd><?= e(rupiah($total)) ?></dd></div>
            </dl>
            <p class="hint">Jaminan berupa identitas asli yang diserahkan saat pengambilan, bukan uang.</p>
            <?php if ($hasProblem): ?>
                <p class="field-error">Ada alat yang tidak bisa disewa. Perbaiki dulu sebelum checkout.</p>
                <span class="btn btn-primary btn-block cart-checkout-cta is-disabled" aria-disabled="true">Konfirmasi &amp; Buat Pesanan →</span>
            <?php else: ?>
                <a class="btn btn-primary btn-block cart-checkout-cta" href="<?= e(url('checkout.php')) ?>">Konfirmasi &amp; Buat Pesanan →</a>
            <?php endif; ?>
            <a class="btn btn-line btn-block" href="<?= e(url('katalog.php')) ?>">Tambah alat lain</a>
            <form method="post" data-confirm="Kosongkan seluruh keranjang?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="clear">
                <button class="link-btn danger" type="submit">Kosongkan keranjang</button>
            </form>
        </aside>
    </div>
<?php endif; ?>
<?php page_footer();
