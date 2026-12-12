<?php
function order_items(int $orderId): array
{
    return q('SELECT d.*, p.nama_alat, p.denda_per_hari, p.jaminan
             FROM detail_pesanan d JOIN peralatan p ON p.id_alat = d.id_alat
             WHERE d.id_pesanan = ? ORDER BY d.id_detail', [$orderId])->fetchAll();
}

function order_payments(int $orderId): array
{
    return q('SELECT * FROM pembayaran WHERE id_pesanan = ? ORDER BY id_pembayaran DESC', [$orderId])->fetchAll();
}

function render_stepper(string $status): void
{
    if ($status === 'Dibatalkan') {
        return;
    }
    $keys = ['Menunggu pembayaran', 'Menunggu konfirmasi', 'Dikonfirmasi', 'Dipinjam', 'Dikembalikan', 'Selesai'];
    $current = array_search($status, $keys, true);
    echo '<ol class="stepper" aria-label="Kemajuan pesanan">';
    foreach ($keys as $i => $key) {
        $class = $i < $current ? 'is-done' : ($i === $current ? 'is-current' : '');
        echo '<li class="' . $class . '"' . ($i === $current ? ' aria-current="step"' : '') . '><span class="dot"></span><span>' . e($key) . '</span></li>';
    }
    echo '</ol>';
}

function render_order_body(array $order, array $items, array $payments): void
{
    [$lateDays, $fine] = order_fine($order, $items);
    ?>
    <section class="block">
        <h2 class="h3">Alat yang disewa</h2>
        <p class="muted">Sewa <?= e(tgl($order['tgl_sewa'])) ?> sampai <?= e(tgl($order['tgl_kembali'])) ?>, <strong><?= (int) $order['lama_sewa'] ?> hari</strong>.</p>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Alat</th><th class="num">Jumlah</th><th class="num">Harga per hari</th><th class="num">Subtotal</th></tr></thead>
                <tbody>
                <?php foreach ($items as $it): ?>
                    <tr>
                        <td data-label="Alat"><?= e($it['nama_alat']) ?><br><span class="muted">Denda telat <?= e(rupiah($it['denda_per_hari'])) ?> per hari</span></td>
                        <td data-label="Jumlah" class="num"><?= (int) $it['jumlah'] ?></td>
                        <td data-label="Harga per hari" class="num"><?= e(rupiah($it['harga_satuan'])) ?></td>
                        <td data-label="Subtotal" class="num"><?= e(rupiah($it['subtotal'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <dl class="calc-sum total-box">
            <div class="calc-total"><dt>Total pembayaran</dt><dd><?= e(rupiah($order['total_pembayaran'])) ?></dd></div>
            <?php if ($lateDays > 0): ?>
                <div><dt>Terlambat <?= (int) $lateDays ?> hari<?= $order['status_pesanan'] === 'Dipinjam' ? ' (sampai hari ini)' : '' ?>, denda</dt><dd><?= e(rupiah($fine)) ?></dd></div>
            <?php endif; ?>
        </dl>
    </section>

    <div class="two-col">
        <section class="block">
            <h2 class="h3">Data penyewa</h2>
            <dl class="kv">
                <div><dt>Nama</dt><dd><?= e($order['nama_penyewa']) ?></dd></div>
                <div><dt>HP / WhatsApp</dt><dd><?= e($order['no_hp_penyewa']) ?></dd></div>
                <div><dt>Alamat</dt><dd><?= nl2br(e($order['alamat_penyewa'])) ?></dd></div>
            </dl>
        </section>
        <section class="block">
            <h2 class="h3">Pengambilan dan jaminan</h2>
            <dl class="kv">
                <div><dt>Ambil alat</dt><dd><?= e(tgl($order['tgl_sewa'])) ?></dd></div>
                <div><dt>Kembali paling lambat</dt><dd><?= e(tgl($order['tgl_kembali'])) ?></dd></div>
                <?php if ($order['tgl_dikembalikan']): ?><div><dt>Dikembalikan</dt><dd><?= e(tgl($order['tgl_dikembalikan'])) ?></dd></div><?php endif; ?>
                <div><dt>Jaminan diserahkan</dt><dd><?= e($order['jaminan_diserahkan']) ?></dd></div>
                <div><dt>Catatan</dt><dd><?= $order['catatan'] ? nl2br(e($order['catatan'])) : '<span class="muted">Tidak ada</span>' ?></dd></div>
            </dl>
        </section>
    </div>

    <section class="block">
        <h2 class="h3">Pembayaran</h2>
        <?php if (!$payments): ?>
            <p class="muted">Belum ada bukti pembayaran yang diunggah.</p>
        <?php else: ?>
            <ul class="pay-list">
                <?php foreach ($payments as $i => $p):
                    $file = foto_file('bukti', $p['foto_bukti']);
                    if ($p['catatan_admin']) {
                        [$tone, $label] = ['bad', 'Ditolak'];
                    } elseif ($order['status_pesanan'] === 'Dibatalkan') {
                        [$tone, $label] = ['done', 'Tidak diproses'];
                    } elseif ($order['status_pesanan'] === 'Menunggu konfirmasi' && $i === 0) {
                        [$tone, $label] = ['info', 'Menunggu dicek'];
                    } else {
                        [$tone, $label] = ['ok', 'Diterima'];
                    } ?>
                    <li>
                        <?php if ($file): ?>
                            <a class="pay-proof" href="<?= e(upload_url('bukti', $file)) ?>" target="_blank" rel="noopener">
                                <img src="<?= e(upload_url('bukti', $file)) ?>" alt="Bukti pembayaran <?= e(tgl($p['tgl_bayar'])) ?>" width="96" height="96" loading="lazy">
                            </a>
                        <?php else: ?>
                            <span class="pay-proof"><span class="muted">Berkas tidak ditemukan</span></span>
                        <?php endif; ?>
                        <div>
                            <p><strong><?= e(rupiah($p['jumlah_bayar'])) ?></strong> lewat <?= $p['metode_bayar'] === 'QRIS' ? 'QRIS' : 'transfer bank' ?></p>
                            <p class="muted">Dibayar <?= e(tgl($p['tgl_bayar'])) ?></p>
                            <p><span class="tag tag-<?= $tone ?>"><?= e($label) ?></span></p>
                            <?php if ($p['catatan_admin']): ?><p class="field-error">Catatan admin: <?= e($p['catatan_admin']) ?></p><?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
    <?php
}

function admin_nav(string $active): void
{
    $items = ['ringkasan' => ['Ringkasan', 'admin/dashboard.php'], 'pesanan' => ['Pesanan', 'admin/index.php'], 'alat' => ['Peralatan', 'admin/equipment.php']];
    echo '<nav class="subnav wrap" aria-label="Menu admin">';
    foreach ($items as $key => [$label, $href]) {
        echo '<a href="' . e(url($href)) . '"' . ($active === $key ? ' aria-current="page"' : '') . '>' . e($label) . '</a>';
    }
    echo '</nav>';
}
