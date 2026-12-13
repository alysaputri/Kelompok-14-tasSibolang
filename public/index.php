<?php
require __DIR__ . '/../app/bootstrap.php';

$cats = q("SELECT k.id_kategori, k.nama_kategori, COUNT(p.id_alat) AS item_count, MIN(p.harga_per_hari) AS min_price
           FROM kategori k
           LEFT JOIN peralatan p ON p.id_kategori = k.id_kategori
           GROUP BY k.id_kategori, k.nama_kategori
           ORDER BY k.id_kategori")->fetchAll();
$totalUnits = (int) q('SELECT COALESCE(SUM(stok), 0) FROM peralatan')->fetchColumn();
$totalItems = (int) q('SELECT COUNT(*) FROM peralatan')->fetchColumn();
$window = config('app')['payment_window_hours'];
$today = date('Y-m-d');

$heroPhoto = null;
foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
    if (is_file(BASE_PATH . '/public/assets/photos/hero.' . $ext)) {
        $heroPhoto = url('assets/photos/hero.' . $ext);
        break;
    }
}

page_header('Sibolangtim — Sewa perlengkapan naik gunung', 'home', 'page-home');
?>
<section class="hero"<?= $heroPhoto ? ' style="background-image: linear-gradient(180deg, rgba(12,18,15,.58) 0%, rgba(12,18,15,.34) 45%, rgba(12,18,15,.72) 100%), url(\'' . e($heroPhoto) . '\')"' : '' ?>>
    <div class="wrap hero-center">
        <p class="hero-badge">Rental perlengkapan outdoor</p>
        <h1 class="hero-title">Berangkat ke puncak dengan <span>alat yang siap pakai</span></h1>
        <p class="hero-sub">Tenda, carrier, kompor, dan peralatan mendaki lainnya. Pilih tanggal, bayar, lalu ambil. Stok selalu diperbarui.</p>
        <div class="hero-cta">
            <a class="btn btn-accent" href="<?= e(url('katalog.php')) ?>">Lihat katalog</a>
            <a class="btn btn-ghost" href="#cara-sewa">Cara menyewa</a>
        </div>
    </div>
</section>

<div class="wrap rail-wrap">
    <form class="search-rail" action="<?= e(url('katalog.php')) ?>" method="get" data-busy="Mencari">
        <div class="rail-cell rail-grow">
            <label for="s-q">Cari alat</label>
            <input id="s-q" name="q" type="search" placeholder="tenda, carrier, kompor" autocomplete="off">
        </div>
        <div class="rail-cell">
            <label for="s-start">Tanggal sewa</label>
            <input id="s-start" name="start" type="date" min="<?= e($today) ?>">
        </div>
        <div class="rail-cell">
            <label for="s-end">Tanggal kembali</label>
            <input id="s-end" name="end" type="date" min="<?= e($today) ?>">
        </div>
        <button class="btn btn-accent rail-btn" type="submit">Cek alat tersedia</button>
    </form>
    <p class="hero-meta"><?= $totalItems ?> jenis alat, <?= $totalUnits ?> unit siap sewa. Stok dihitung per tanggal, jadi yang Anda lihat sudah memperhitungkan penyewa lain.</p>
</div>

<section class="wrap section" id="kategori">
    <div class="section-head">
        <h2>Pilih dari kategori</h2>
        <p class="muted">Harga di bawah adalah tarif per hari untuk alat termurah di tiap kategori.</p>
    </div>
    <ul class="ledger">
        <?php foreach ($cats as $c): ?>
            <li>
                <a class="ledger-row" href="<?= e(url('katalog.php?kategori=' . (int) $c['id_kategori'])) ?>">
                    <img class="ledger-icon" src="<?= e(category_image($c['nama_kategori'])) ?>" alt="" width="64" height="48" loading="lazy">
                    <span class="ledger-main">
                        <span class="ledger-name"><?= e($c['nama_kategori']) ?></span>
                    </span>
                    <span class="ledger-meta">
                        <span class="ledger-count"><?= (int) $c['item_count'] ?> jenis</span>
                        <?php if ($c['min_price'] !== null): ?>
                            <span class="price-sm">mulai <?= e(rupiah($c['min_price'])) ?></span>
                        <?php endif; ?>
                    </span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</section>

<div class="home-guide-backdrop">
<section class="section band" id="cara-sewa">
    <div class="wrap">
        <div class="section-head">
            <h2>Cara menyewa</h2>
            <p class="muted">Empat langkah dari memilih alat sampai mengembalikannya.</p>
        </div>
        <ol class="steps guide-step-grid">
            <li class="step step-a guide-step-card">
                <span class="step-n guide-step-number">01</span>
                <h3>Pilih alat dan tanggal</h3>
                <p>Buka katalog, isi tanggal sewa dan tanggal kembali. Kalkulator di halaman alat langsung menghitung lama sewa dan total biaya.</p>
            </li>
            <li class="step step-b guide-step-card">
                <span class="step-n guide-step-number">02</span>
                <h3>Checkout</h3>
                <p>Masukkan ke keranjang, cek data diri, lalu setujui syarat sewa.</p>
            </li>
            <li class="step step-c guide-step-card">
                <span class="step-n guide-step-number">03</span>
                <h3>Bayar dan unggah bukti</h3>
                <p>Transfer bank atau QRIS dalam <?= (int) $window ?> jam, lalu unggah foto bukti. Admin mengonfirmasi pembayaran Anda.</p>
            </li>
            <li class="step step-d guide-step-card">
                <span class="step-n guide-step-number">04</span>
                <h3>Ambil dan kembalikan</h3>
                <p>Serahkan KTP asli sebagai jaminan saat mengambil alat. Kembalikan tepat waktu agar tidak kena denda.</p>
            </li>
        </ol>
    </div>
</section>

<section class="wrap section rules">
    <h2>Aturan yang perlu diketahui sebelum menyewa</h2>
    <dl class="rule-list guide-rule-grid">
        <div class="guide-rule-card"><dt><span class="rule-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3 19 6v5c0 4.8-3 8-7 10-4-2-7-5.2-7-10V6l7-3Z"/><path d="m9 12 2 2 4-4"/></svg></span>Jaminan</dt><dd>Jaminan berupa identitas asli (KTP, atau KTP dan SIM untuk alat tertentu) yang diserahkan saat pengambilan dan dikembalikan setelah alat kembali lengkap. Tidak ada deposit uang.</dd></div>
        <div class="guide-rule-card"><dt><span class="rule-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>Denda keterlambatan</dt><dd>Tiap hari terlambat dikenakan denda sebesar tarif denda per alat, dibayar saat pengembalian. Besarnya tertulis di halaman detail alat.</dd></div>
        <div class="guide-rule-card"><dt><span class="rule-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 6v6l4 2"/><path d="M8 2 6 4m10-2 2 2"/></svg></span>Batas waktu bayar</dt><dd>Pesanan yang belum dibayar dalam <?= (int) $window ?> jam dibatalkan otomatis dan stok kembali tersedia.</dd></div>
        <div class="guide-rule-card"><dt><span class="rule-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18M8 14h2m4 0h2m-8 3h2"/></svg></span>Lama sewa</dt><dd>Dihitung dari selisih tanggal kembali dan tanggal sewa. Sewa 5 sampai 7 Januari berarti 2 hari. Maksimal <?= (int) config('app')['max_rental_days'] ?> hari, dan satu pesanan berlaku untuk satu periode sewa.</dd></div>
    </dl>
</section>
</div>
<?php page_footer();
