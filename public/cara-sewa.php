<?php
require __DIR__ . '/../app/bootstrap.php';

$window = (int) config('app')['payment_window_hours'];
$maxRentalDays = (int) config('app')['max_rental_days'];

page_header('Cara Menyewa & Ketentuan — Sibolangtim', 'cara', 'page-guide');
?>
<section class="wrap guide-hero">
    <p class="guide-badge">Panduan penyewa</p>
    <h1>Cara Menyewa &amp; Ketentuan</h1>
    <p class="lead">Ikuti alur sederhana dari memilih perlengkapan hingga pengambilan, lalu pahami ketentuan sewa sebelum berangkat.</p>
</section>

<section class="wrap guide-steps" aria-labelledby="guide-steps-title">
    <div class="guide-section-heading">
        <p class="guide-eyebrow">Alur penyewaan</p>
        <h2 id="guide-steps-title">Empat langkah menuju perjalananmu</h2>
    </div>
    <ol class="guide-step-grid">
        <li class="guide-step-card">
            <span class="guide-step-number">01</span>
            <h3>Pilih Alat &amp; Cek Tanggal</h3>
            <p>Buka katalog, isi tanggal sewa dan tanggal kembali. Kalkulator di halaman alat langsung menghitung lama sewa dan total biaya.</p>
        </li>
        <li class="guide-step-card">
            <span class="guide-step-number">02</span>
            <h3>Isi Data &amp; Checkout</h3>
            <p>Masukkan ke keranjang, cek data diri, lalu setujui syarat sewa.</p>
        </li>
        <li class="guide-step-card">
            <span class="guide-step-number">03</span>
            <h3>Konfirmasi &amp; Pembayaran</h3>
            <p>Transfer bank atau QRIS dalam <?= $window ?> jam, lalu unggah foto bukti. Admin mengonfirmasi pembayaran Anda.</p>
        </li>
        <li class="guide-step-card">
            <span class="guide-step-number">04</span>
            <h3>Ambil Alat dengan KTP Asli</h3>
            <p>Serahkan KTP asli sebagai jaminan saat mengambil alat. Kembalikan tepat waktu agar tidak kena denda.</p>
        </li>
    </ol>
</section>

<section class="wrap guide-rules" aria-labelledby="guide-rules-title">
    <div class="guide-section-heading">
        <p class="guide-eyebrow">Sebelum berangkat</p>
        <h2 id="guide-rules-title">Aturan yang perlu diketahui sebelum menyewa</h2>
    </div>
    <div class="guide-rule-grid">
        <article class="guide-rule-card">
            <h3>Syarat Jaminan &amp; Pengambilan</h3>
            <dl class="guide-rule-list">
                <div>
                    <dt>Jaminan</dt>
                    <dd>Jaminan berupa identitas asli (KTP, atau KTP dan SIM untuk alat tertentu) yang diserahkan saat pengambilan dan dikembalikan setelah alat kembali lengkap. Tidak ada deposit uang.</dd>
                </div>
                <div>
                    <dt>Pencocokan identitas</dt>
                    <dd>Data identitas harus sama dengan akun Anda dan dicocokkan saat pengambilan.</dd>
                </div>
                <div>
                    <dt>Pengembalian jaminan</dt>
                    <dd>Jaminan ditahan selama sewa dan dikembalikan setelah alat kembali lengkap. Tidak ada deposit uang.</dd>
                </div>
                <div>
                    <dt>Lama sewa</dt>
                    <dd>Dihitung dari selisih tanggal kembali dan tanggal sewa. Sewa 5 sampai 7 Januari berarti 2 hari. Maksimal <?= $maxRentalDays ?> hari, dan satu pesanan berlaku untuk satu periode sewa.</dd>
                </div>
            </dl>
        </article>
        <article class="guide-rule-card">
            <h3>Aturan Keterlambatan &amp; Kerusakan</h3>
            <dl class="guide-rule-list">
                <div>
                    <dt>Denda keterlambatan</dt>
                    <dd>Tiap hari terlambat dikenakan denda sebesar tarif denda per alat, dibayar saat pengembalian. Besarnya tertulis di halaman detail alat.</dd>
                </div>
                <div>
                    <dt>Keterlambatan</dt>
                    <dd>Keterlambatan dikenai denda per unit per hari sesuai tarif tiap alat, dibayar saat pengembalian.</dd>
                </div>
                <div>
                    <dt>Kerusakan atau kehilangan</dt>
                    <dd>Alat rusak atau hilang diganti sesuai nilai perbaikan atau harga alat.</dd>
                </div>
                <div>
                    <dt>Batas waktu bayar</dt>
                    <dd>Pesanan yang belum dibayar dalam <?= $window ?> jam dibatalkan otomatis dan stok kembali tersedia.</dd>
                </div>
                <div>
                    <dt>Pembatalan otomatis</dt>
                    <dd>Pesanan dibatalkan otomatis jika belum dibayar dalam <?= $window ?> jam.</dd>
                </div>
            </dl>
        </article>
    </div>
</section>

<section class="wrap guide-cta">
    <p>Perlengkapan yang tepat membuat perjalanan lebih tenang.</p>
    <a class="btn btn-primary" href="<?= e(url('katalog.php')) ?>">Mulai Jelajahi Katalog Alat <span aria-hidden="true">→</span></a>
</section>
<?php page_footer();