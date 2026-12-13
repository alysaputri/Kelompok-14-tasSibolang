<?php
require __DIR__ . '/../app/bootstrap.php';
$user = require_login();
expire_unpaid_orders();

$code = (string) ($_GET['code'] ?? $_POST['code'] ?? '');
$order = q('SELECT * FROM pesanan WHERE kode_pesanan = ? AND id_user = ?', [$code, $user['id_user']])->fetch();
if (!$order) {
    http_response_code(404);
    page_header('Pesanan tidak ditemukan — Sibolangtim', 'pesanan');
    echo '<section class="wrap empty"><h1>Pesanan tidak ditemukan</h1><a class="btn btn-primary" href="' . e(url('pesanan.php')) . '">Ke pesanan saya</a></section>';
    page_footer();
    exit;
}
if ($order['status_pesanan'] !== 'Menunggu pembayaran') {
    flash($order['status_pesanan'] === 'Dibatalkan' ? 'bad' : 'info', $order['status_pesanan'] === 'Dibatalkan'
        ? 'Pesanan ini dibatalkan.'
        : 'Pesanan ini tidak menunggu pembayaran lagi.');
    redirect('pesanan_detail.php?code=' . urlencode($code));
}

$app = config('app');
$errors = [];
$orderDay = date('Y-m-d', strtotime('-30 day'));

if (is_post()) {
    verify_csrf();
    $methodMap = ['transfer' => 'Bank', 'qris' => 'QRIS'];
    $method = post_str('method');
    $paidAt = post_str('paid_at');
    $amount = (int) preg_replace('/\D/', '', post_str('amount'));

    if (!isset($methodMap[$method])) {
        $errors['method'] = 'Pilih metode pembayaran yang Anda gunakan.';
    }
    if (!valid_date($paidAt) || $paidAt > date('Y-m-d') || $paidAt < $orderDay) {
        $errors['paid_at'] = 'Tanggal bayar tidak boleh di masa depan atau lebih dari 30 hari lalu.';
    }
    if ($amount < (int) $order['total_pembayaran']) {
        $errors['amount'] = 'Jumlah bayar kurang dari total ' . rupiah($order['total_pembayaran']) . '.';
    }
    $proofFile = null;
    if (!$errors) {
        [$proofFile, $uploadError] = save_upload($_FILES['proof'] ?? [], 'bukti', 3145728);
        if ($uploadError) {
            $errors['proof'] = $uploadError;
        } elseif ($proofFile === null) {
            $errors['proof'] = 'Unggah foto bukti pembayaran.';
        }
    }
    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        $moved = q("UPDATE pesanan SET status_pesanan = 'Menunggu konfirmasi' WHERE id_pesanan = ? AND status_pesanan = 'Menunggu pembayaran'", [$order['id_pesanan']])->rowCount();
        if ($moved === 1) {
            q('INSERT INTO pembayaran (id_pesanan, metode_bayar, tgl_bayar, jumlah_bayar, foto_bukti) VALUES (?, ?, ?, ?, ?)',
                [$order['id_pesanan'], $methodMap[$method], $paidAt, $amount, $proofFile]);
            $pdo->commit();
            flash('ok', 'Bukti pembayaran terkirim. Admin akan mengecek dan mengonfirmasi pesanan Anda.');
        } else {
            $pdo->rollBack();
            delete_upload('bukti', $proofFile);
            flash('info', 'Status pesanan sudah berubah.');
        }
        redirect('pesanan_detail.php?code=' . urlencode($code));
    }
}

$items = order_items((int) $order['id_pesanan']);
$lastRejected = q('SELECT catatan_admin FROM pembayaran WHERE id_pesanan = ? AND catatan_admin IS NOT NULL ORDER BY id_pembayaran DESC LIMIT 1', [$order['id_pesanan']])->fetch();
$selMethod = $_POST['method'] ?? 'transfer';

page_header('Pembayaran ' . $order['kode_pesanan'] . ' — Sibolangtim', 'pesanan', 'page-pay');
?>
<section class="wrap order-heading payment-heading">
    <div class="order-heading-top">
        <a class="order-back" href="<?= e(url('pesanan.php')) ?>">← Kembali ke Pesanan Saya</a>
        <div class="order-heading-status"><?= status_tag($order['status_pesanan']) ?></div>
    </div>
    <h1>Pembayaran</h1>
    <p class="lead">Pesanan <strong>#<?= e($order['kode_pesanan']) ?></strong></p>
</section>

<div class="wrap pay">
    <div class="pay-main">
        <?php if ($lastRejected): ?>
            <div class="alert alert-bad" role="alert">Bukti sebelumnya ditolak<?= $lastRejected['catatan_admin'] ? ': ' . e($lastRejected['catatan_admin']) : '' ?>. Unggah bukti yang baru.</div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="form order-payment-form" novalidate data-busy="Mengunggah bukti">
            <?= csrf_field() ?>
            <input type="hidden" name="code" value="<?= e($order['kode_pesanan']) ?>">

            <section class="block">
                <h2 class="h3">1. Pilih metode pembayaran</h2>
                <div class="seg<?= isset($errors['method']) ? ' has-error' : '' ?>" role="radiogroup" aria-label="Metode pembayaran">
                    <label class="seg-opt"><input type="radio" name="method" value="transfer"<?= $selMethod === 'transfer' ? ' checked' : '' ?>> <span>Transfer bank</span></label>
                    <label class="seg-opt"><input type="radio" name="method" value="qris"<?= $selMethod === 'qris' ? ' checked' : '' ?>> <span>QRIS</span></label>
                </div>
                <?= field_error($errors, 'method') ?>

                <div class="method-panel" data-panel="transfer">
                    <p>Transfer tepat <strong><?= e(rupiah($order['total_pembayaran'])) ?></strong> ke salah satu rekening berikut.</p>
                    <ul class="bank-list">
                        <?php foreach ($app['banks'] as $b): ?>
                            <li>
                                <span class="bank-name"><?= e($b['bank']) ?></span>
                                <span class="bank-num"><?= e($b['number']) ?></span>
                                <span class="muted">a.n. <?= e($b['holder']) ?></span>
                                <button type="button" class="link-btn" data-copy="<?= e(preg_replace('/\D/', '', $b['number'])) ?>">Salin nomor</button>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="hint">Rekening di atas adalah contoh. Pemilik usaha mengganti di config/app.php.</p>
                </div>

                <div class="method-panel" data-panel="qris">
                    <div class="qris-box">
                        <?php if (!empty($app['qris_image'])): ?>
                            <img class="qris-svg" src="<?= e(url($app['qris_image'])) ?>" alt="Kode QRIS <?= e($app['qris_merchant']) ?>">
                        <?php else: ?>
                            <?= qris_svg($order['kode_pesanan']) ?>
                        <?php endif; ?>
                        <div>
                            <p><strong><?= e($app['qris_merchant']) ?></strong></p>
                            <p>Pindai dengan aplikasi bank atau dompet digital, lalu bayar <strong><?= e(rupiah($order['total_pembayaran'])) ?></strong>.</p>
                            <?php if (empty($app['qris_image'])): ?><p class="hint">Gambar ini hanya contoh dan tidak bisa dipindai. Pasang QRIS asli di config/app.php (qris_image).</p><?php endif; ?>
                        </div>
                    </div>
                </div>
            </section>

            <section class="block">
                <h2 class="h3">2. Unggah bukti pembayaran</h2>
                <div class="field-row">
                    <?php input_field('paid_at', 'Tanggal bayar', ['type' => 'date', 'errors' => $errors, 'value' => $_POST['paid_at'] ?? date('Y-m-d'), 'attrs' => 'min="' . e($orderDay) . '" max="' . e(date('Y-m-d')) . '" required']); ?>
                    <?php input_field('amount', 'Jumlah dibayar (Rp)', ['type' => 'text', 'errors' => $errors, 'value' => $_POST['amount'] ?? (string) $order['total_pembayaran'], 'attrs' => 'inputmode="numeric" required']); ?>
                </div>
                <div class="field<?= isset($errors['proof']) ? ' has-error' : '' ?>">
                    <label for="f-proof">Foto bukti transfer</label>
                    <input type="file" id="f-proof" name="proof" accept="image/jpeg,image/png,image/webp" data-preview="#proof-preview" required>
                    <img id="proof-preview" class="preview" alt="Pratinjau bukti pembayaran" hidden>
                    <p class="hint">Tangkapan layar atau foto struk. JPG, PNG, atau WebP, maksimal 3 MB.</p>
                    <?= field_error($errors, 'proof') ?>
                </div>
                <button class="btn btn-primary" type="submit">Kirim bukti pembayaran</button>
            </section>
        </form>
    </div>

    <aside class="cart-summary">
        <div class="deadline" data-deadline="<?= e(date('c', strtotime($order['batas_waktu_bayar']))) ?>">
            <p class="muted">Bayar sebelum</p>
            <p class="deadline-date"><?= e(tgl_waktu($order['batas_waktu_bayar'])) ?></p>
            <p class="deadline-left" data-left aria-live="off">Menghitung sisa waktu</p>
        </div>
        <h2 class="h3">Rincian pesanan</h2>
        <p class="muted">Sewa <?= e(tgl($order['tgl_sewa'])) ?> sampai <?= e(tgl($order['tgl_kembali'])) ?>, <?= (int) $order['lama_sewa'] ?> hari</p>
        <ul class="sum-list">
            <?php foreach ($items as $it): ?>
                <li><div><strong><?= e($it['nama_alat']) ?></strong><p class="muted"><?= (int) $it['jumlah'] ?> unit</p></div><span class="price-sm"><?= e(rupiah($it['subtotal'])) ?></span></li>
            <?php endforeach; ?>
        </ul>
        <dl class="calc-sum">
            <div class="calc-total"><dt>Total bayar</dt><dd><?= e(rupiah($order['total_pembayaran'])) ?></dd></div>
        </dl>
        <p class="muted">Ambil <?= e(tgl($order['tgl_sewa'])) ?>, bawa <?= e($order['jaminan_diserahkan']) ?></p>
        <p class="pickup-note">Pengambilan di gudang Sibolangtim. Bawa jaminan asli sesuai yang tertera pada pesanan.</p>
        <form method="post" action="<?= e(url('pesanan_detail.php?code=' . urlencode($order['kode_pesanan']))) ?>" data-confirm="Batalkan pesanan ini? Stok akan dilepas.">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="cancel">
            <button class="link-btn danger" type="submit">Batalkan pesanan</button>
        </form>
    </aside>
</div>
<?php page_footer();
