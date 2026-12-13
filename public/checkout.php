<?php
require __DIR__ . '/../app/bootstrap.php';
$user = require_login();
expire_unpaid_orders();

$cart = q('SELECT c.id_keranjang, c.id_alat, c.jumlah, c.tgl_sewa, c.tgl_kembali,
                  p.nama_alat, p.harga_per_hari, p.stok, p.jaminan
           FROM keranjang c
           JOIN peralatan p ON p.id_alat = c.id_alat
           WHERE c.id_user = ? ORDER BY c.id_keranjang', [$user['id_user']])->fetchAll();

if (!$cart) {
    flash('info', 'Keranjang masih kosong.');
    redirect('keranjang.php');
}

$start = $cart[0]['tgl_sewa'];
$end = $cart[0]['tgl_kembali'];
$periodError = validate_rental_dates($start, $end);
foreach ($cart as $row) {
    if ($row['tgl_sewa'] !== $start || $row['tgl_kembali'] !== $end) {
        $periodError = 'Alat di keranjang punya tanggal sewa berbeda. Satu pesanan hanya untuk satu periode.';
    }
}
if ($periodError) {
    flash('bad', $periodError);
    redirect('keranjang.php');
}

$days = rental_days($start, $end);
$total = 0;
$needsSim = false;
$jaminanList = [];
foreach ($cart as &$row) {
    $row['subtotal'] = $row['harga_per_hari'] * $days * $row['jumlah'];
    $total += $row['subtotal'];
    $jaminanList[$row['jaminan']] = true;
    if (stripos((string) $row['jaminan'], 'SIM') !== false) {
        $needsSim = true;
    }
}
unset($row);
$jaminanOptions = config('app')['jaminan_pilihan'];
$errors = [];

if (is_post()) {
    verify_csrf();
    $name = post_str('nama_penyewa');
    $phone = preg_replace('/[\s\-().]/', '', post_str('no_hp_penyewa'));
    $address = post_str('alamat_penyewa');
    $jaminan = post_str('jaminan_diserahkan');
    $notes = post_str('catatan');
    $agree = !empty($_POST['agree']);

    if (mb_strlen($name) < 3) {
        $errors['nama_penyewa'] = 'Isi nama lengkap penyewa.';
    }
    if (!preg_match('/^(\+62|62|0)8[0-9]{8,12}$/', $phone)) {
        $errors['no_hp_penyewa'] = 'Nomor HP/WA tidak valid. Contoh: 081234567890.';
    }
    if (mb_strlen($address) < 10) {
        $errors['alamat_penyewa'] = 'Alamat terlalu singkat.';
    }
    if (!in_array($jaminan, $jaminanOptions, true)) {
        $errors['jaminan_diserahkan'] = 'Pilih jaminan yang akan diserahkan.';
    } elseif ($needsSim && stripos($jaminan, 'SIM') === false) {
        $errors['jaminan_diserahkan'] = 'Ada alat yang mensyaratkan KTP dan SIM asli. Pilih "KTP dan SIM asli".';
    }
    if (mb_strlen($notes) > 500) {
        $errors['catatan'] = 'Catatan maksimal 500 karakter.';
    }
    if (!$agree) {
        $errors['agree'] = 'Centang persetujuan syarat dan ketentuan untuk melanjutkan.';
    }

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            // Kunci baris alat agar dua checkout bersamaan tidak melebihi stok.
            $ids = array_values(array_unique(array_map(fn($r) => (int) $r['id_alat'], $cart)));
            sort($ids);
            $in = implode(',', array_fill(0, count($ids), '?'));
            q("SELECT id_alat FROM peralatan WHERE id_alat IN ($in) FOR UPDATE", $ids)->fetchAll();

            $code = new_order_code();
            q('INSERT INTO pesanan (kode_pesanan, id_user, nama_penyewa, no_hp_penyewa, alamat_penyewa, tgl_sewa, tgl_kembali, lama_sewa,
                                    jaminan_diserahkan, catatan, total_pembayaran, batas_waktu_bayar, status_pesanan)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $code, $user['id_user'], $name, $phone, $address, $start, $end, $days,
                $jaminan, $notes !== '' ? $notes : null, $total, new_payment_deadline(), 'Menunggu pembayaran',
            ]);
            $orderId = (int) $pdo->lastInsertId();

            foreach ($cart as $row) {
                $left = available_qty($row, $start, $end);
                if ($left < $row['jumlah']) {
                    throw new RuntimeException($row['nama_alat'] . ' tidak cukup stok di tanggal yang dipilih (sisa ' . $left . ' unit).');
                }
                q('INSERT INTO detail_pesanan (id_pesanan, id_alat, jumlah, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)',
                    [$orderId, $row['id_alat'], $row['jumlah'], $row['harga_per_hari'], $row['subtotal']]);
            }
            q('DELETE FROM keranjang WHERE id_user = ?', [$user['id_user']]);
            $pdo->commit();
            flash('ok', 'Pesanan dibuat. Selesaikan pembayaran sebelum batas waktu.');
            redirect('pembayaran.php?code=' . urlencode($code));
        } catch (RuntimeException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            flash('bad', $ex->getMessage());
            redirect('keranjang.php');
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }
}

$prefill = fn(string $key, string $fallback) => is_post() ? ($_POST[$key] ?? '') : $fallback;

page_header('Checkout — Sibolangtim', 'keranjang', 'page-checkout');
?>
<section class="wrap page-head">
    <h1>Checkout</h1>
    <p class="muted">Periksa ringkasan, lengkapi data penyewa, lalu lanjut ke pembayaran.</p>
</section>

<form class="wrap checkout form" method="post" novalidate data-busy="Membuat pesanan">
    <?= csrf_field() ?>
    <div class="checkout-main">
        <section class="block">
            <h2 class="h3">Ringkasan pesanan</h2>
            <p class="muted">Sewa <strong><?= e(tgl($start)) ?></strong> sampai <strong><?= e(tgl($end)) ?></strong>, <?= $days ?> hari.</p>
            <ul class="sum-list">
                <?php foreach ($cart as $row): ?>
                    <li>
                        <div>
                            <strong><?= e($row['nama_alat']) ?></strong>
                            <p class="muted"><?= (int) $row['jumlah'] ?> unit x <?= e(rupiah($row['harga_per_hari'])) ?> x <?= $days ?> hari</p>
                        </div>
                        <span class="price-sm"><?= e(rupiah($row['subtotal'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p><a href="<?= e(url('keranjang.php')) ?>">Ubah isi keranjang</a></p>
        </section>

        <section class="block">
            <h2 class="h3">Data penyewa</h2>
            <?php input_field('nama_penyewa', 'Nama lengkap', ['errors' => $errors, 'value' => $prefill('nama_penyewa', $user['nama_lengkap']), 'attrs' => 'required']); ?>
            <?php input_field('no_hp_penyewa', 'No. HP / WhatsApp', ['type' => 'tel', 'errors' => $errors, 'value' => $prefill('no_hp_penyewa', $user['no_hp']), 'attrs' => 'inputmode="tel" required']); ?>
            <?php input_field('alamat_penyewa', 'Alamat', ['tag' => 'textarea', 'errors' => $errors, 'value' => $prefill('alamat_penyewa', $user['alamat']), 'attrs' => 'rows="3" required']); ?>
        </section>

        <section class="block">
            <h2 class="h3">Jadwal pengambilan</h2>
            <p class="muted">Alat diambil pada hari mulai sewa, <strong><?= e(tgl($start)) ?></strong>, dan dikembalikan paling lambat <strong><?= e(tgl($end)) ?></strong>. Jam layanan: <?= e(config('app')['contact']['hours']) ?>.</p>
            <?php input_field('catatan', 'Catatan untuk admin (opsional)', ['tag' => 'textarea', 'errors' => $errors, 'attrs' => 'rows="2" maxlength="500" placeholder="mis. ukuran sepatu 42, atau minta tenda yang paling baru"']); ?>
        </section>

        <section class="block">
            <h2 class="h3">Jaminan dan syarat sewa</h2>
            <p>Jaminan yang diminta: <strong><?= e(implode('; ', array_keys($jaminanList))) ?></strong>.</p>
            <div class="field<?= isset($errors['jaminan_diserahkan']) ? ' has-error' : '' ?>">
                <label for="f-jaminan">Jaminan yang akan Anda serahkan saat pengambilan</label>
                <select id="f-jaminan" name="jaminan_diserahkan">
                    <?php $selJ = $prefill('jaminan_diserahkan', $needsSim ? 'KTP dan SIM asli' : 'KTP asli'); foreach ($jaminanOptions as $opt): ?>
                        <option value="<?= e($opt) ?>"<?= $selJ === $opt ? ' selected' : '' ?>><?= e($opt) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'jaminan_diserahkan') ?>
            </div>
            <ul class="plain-list">
                <li>Jaminan ditahan selama sewa dan dikembalikan setelah alat kembali lengkap. Tidak ada deposit uang.</li>
                <li>Data identitas harus sama dengan akun Anda dan dicocokkan saat pengambilan.</li>
                <li>Keterlambatan dikenai denda per unit per hari sesuai tarif tiap alat, dibayar saat pengembalian.</li>
                <li>Alat rusak atau hilang diganti sesuai nilai perbaikan atau harga alat.</li>
                <li>Pesanan dibatalkan otomatis jika belum dibayar dalam <?= (int) config('app')['payment_window_hours'] ?> jam.</li>
            </ul>
            <div class="field<?= isset($errors['agree']) ? ' has-error' : '' ?>">
                <label class="check"><input type="checkbox" name="agree" value="1"<?= !empty($_POST['agree']) ? ' checked' : '' ?>> Saya sudah membaca dan menyetujui syarat dan ketentuan sewa Sibolangtim.</label>
                <?= field_error($errors, 'agree') ?>
            </div>
        </section>
    </div>

    <aside class="cart-summary">
        <h2 class="h3">Total pembayaran</h2>
        <dl class="calc-sum">
            <div><dt>Lama sewa</dt><dd><?= $days ?> hari</dd></div>
            <div class="calc-total"><dt>Total dibayar</dt><dd><?= e(rupiah($total)) ?></dd></div>
        </dl>
        <button class="btn btn-primary btn-block" type="submit">Buat pesanan dan bayar</button>
        <p class="hint">Pembayaran dilakukan di langkah berikutnya.</p>
    </aside>
</form>
<?php page_footer();
