<?php
require __DIR__ . '/../../app/bootstrap.php';
$admin = require_admin();
expire_unpaid_orders();

$today = date('Y-m-d');
$monthStart = date('Y-m-01');
$prevMonthStart = date('Y-m-01', strtotime('first day of last month'));

/* ---------- Pendapatan: pesanan dengan pembayaran yang sudah diterima ---------- */
$payRows = q("SELECT p.id_pesanan, p.total_pembayaran AS total, MIN(b.tgl_bayar) AS tgl
              FROM pesanan p JOIN pembayaran b ON b.id_pesanan = p.id_pesanan AND b.catatan_admin IS NULL
              WHERE p.status_pesanan IN ('Dikonfirmasi', 'Dipinjam', 'Dikembalikan', 'Selesai')
              GROUP BY p.id_pesanan, p.total_pembayaran
              HAVING MIN(b.tgl_bayar) >= ?", [$prevMonthStart])->fetchAll();
$byDay = [];
$revThis = 0;
$revPrev = 0;
foreach ($payRows as $r) {
    $byDay[$r['tgl']] = ($byDay[$r['tgl']] ?? 0) + (int) $r['total'];
    if ($r['tgl'] >= $monthStart) {
        $revThis += (int) $r['total'];
    } else {
        $revPrev += (int) $r['total'];
    }
}
$days = [];
for ($i = 13; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i day"));
    $days[] = ['date' => $d, 'value' => $byDay[$d] ?? 0];
}
$sum14 = array_sum(array_column($days, 'value'));
if ($revPrev > 0) {
    $pct = (int) round(($revThis - $revPrev) / $revPrev * 100);
    $deltaText = ($pct >= 0 ? 'Naik ' : 'Turun ') . abs($pct) . '% dari bulan lalu (' . rupiah($revPrev) . ')';
} elseif ($revThis > 0) {
    $deltaText = 'Bulan lalu belum ada pembayaran masuk.';
} else {
    $deltaText = 'Belum ada pembayaran masuk bulan ini.';
}
$ordersThisMonth = (int) q("SELECT COUNT(*) FROM pesanan WHERE tgl_sewa >= ? AND status_pesanan <> 'Dibatalkan'", [$monthStart])->fetchColumn();
$renters = (int) q("SELECT COUNT(*) FROM users WHERE role = 'penyewa'")->fetchColumn();

/* ---------- Status pesanan ---------- */
$statusOrder = ['Menunggu pembayaran', 'Menunggu konfirmasi', 'Dikonfirmasi', 'Dipinjam', 'Dikembalikan', 'Selesai', 'Dibatalkan'];
$statusColor = [
    'Menunggu pembayaran' => '#E2B4A2', 'Menunggu konfirmasi' => '#B84A27', 'Dikonfirmasi' => '#A9BBA9', 'Dipinjam' => '#5E8670',
    'Dikembalikan' => '#3A6B55', 'Selesai' => '#1F4E3D', 'Dibatalkan' => '#CFC8B6',
];
$counts = array_fill_keys($statusOrder, 0);
foreach (q('SELECT status_pesanan, COUNT(*) AS n FROM pesanan GROUP BY status_pesanan')->fetchAll() as $r) {
    $counts[$r['status_pesanan']] = (int) $r['n'];
}
$totalOrders = array_sum($counts);

/* ---------- Stok hari ini ---------- */
$alatRows = q('SELECT p.id_alat, p.stok, k.id_kategori, k.nama_kategori, k.id_kategori AS urutan
               FROM peralatan p JOIN kategori k ON k.id_kategori = p.id_kategori')->fetchAll();
$peak = reserved_peak(array_column($alatRows, 'id_alat'), $today, $today);
$cat = [];
$unitsTotal = 0;
$unitsUsed = 0;
foreach ($alatRows as $a) {
    $used = min((int) $a['stok'], $peak[(int) $a['id_alat']] ?? 0);
    $k = $a['id_kategori'];
    $cat[$k] = $cat[$k] ?? ['nama' => $a['nama_kategori'], 'urutan' => $a['urutan'], 'total' => 0, 'used' => 0];
    $cat[$k]['total'] += (int) $a['stok'];
    $cat[$k]['used'] += $used;
    $unitsTotal += (int) $a['stok'];
    $unitsUsed += $used;
}
uasort($cat, fn($x, $y) => $x['urutan'] <=> $y['urutan']);
$unitsFree = $unitsTotal - $unitsUsed;

/* ---------- Alat terlaris ---------- */
$top = q("SELECT p.nama_alat, SUM(d.jumlah) AS unit, COUNT(DISTINCT d.id_pesanan) AS kali
          FROM detail_pesanan d
          JOIN peralatan p ON p.id_alat = d.id_alat
          JOIN pesanan o ON o.id_pesanan = d.id_pesanan
          WHERE o.status_pesanan <> 'Dibatalkan'
          GROUP BY p.id_alat, p.nama_alat ORDER BY unit DESC, p.nama_alat LIMIT 5")->fetchAll();
$topMax = $top ? max(1, (int) $top[0]['unit']) : 1;

/* ---------- Perlu tindakan ---------- */
$todoRows = q("SELECT kode_pesanan, nama_penyewa, tgl_sewa, tgl_kembali, status_pesanan, total_pembayaran
               FROM pesanan
               WHERE status_pesanan = 'Menunggu konfirmasi'
                  OR (status_pesanan = 'Dikonfirmasi' AND tgl_sewa <= ?)
                  OR (status_pesanan = 'Dipinjam' AND tgl_kembali <= ?)
               ORDER BY tgl_kembali LIMIT 40", [$today, $today])->fetchAll();
$todo = [];
$lateCount = 0;
foreach ($todoRows as $r) {
    if ($r['status_pesanan'] === 'Dipinjam') {
        $late = rental_days($r['tgl_kembali'], $today);
        if ($r['tgl_kembali'] < $today) {
            $lateCount++;
            $todo[] = ['w' => 0, 'tag' => 'bad', 'label' => 'Terlambat', 'text' => 'Terlambat ' . $late . ' hari, seharusnya kembali ' . tgl($r['tgl_kembali']), 'r' => $r];
        } else {
            $todo[] = ['w' => 3, 'tag' => 'warn', 'label' => 'Kembali hari ini', 'text' => 'Jatuh tempo pengembalian hari ini', 'r' => $r];
        }
    } elseif ($r['status_pesanan'] === 'Menunggu konfirmasi') {
        $todo[] = ['w' => 1, 'tag' => 'info', 'label' => 'Cek bukti bayar', 'text' => 'Bukti pembayaran ' . rupiah($r['total_pembayaran']) . ' menunggu dicek', 'r' => $r];
    } else {
        $isToday = $r['tgl_sewa'] === $today;
        $todo[] = ['w' => $isToday ? 2 : 1, 'tag' => $isToday ? 'ok' : 'bad', 'label' => $isToday ? 'Ambil hari ini' : 'Belum diambil',
            'text' => $isToday ? 'Dijadwalkan diambil hari ini' : 'Sewa mulai ' . tgl($r['tgl_sewa']) . ', belum diambil', 'r' => $r];
    }
}
usort($todo, fn($a, $b) => $a['w'] <=> $b['w']);
$todoShown = array_slice($todo, 0, 8);

/* ---------- Sapaan ---------- */
$h = (int) date('G');
$sapa = $h < 11 ? 'Selamat pagi' : ($h < 15 ? 'Selamat siang' : ($h < 18 ? 'Selamat sore' : 'Selamat malam'));
$pending = $counts['Menunggu konfirmasi'];
$onLoan = $counts['Dipinjam'];
$lead = tgl_panjang() . '. ';
$lead .= $pending > 0 ? $pending . ' pesanan menunggu konfirmasi pembayaran' : 'Tidak ada pembayaran yang menunggu dicek';
$lead .= ', ' . $onLoan . ' pesanan sedang dipinjam.';

/* ---------- Grafik batang ---------- */
$W = 640; $H = 236; $padL = 46; $padR = 8; $padT = 16; $padB = 30;
$plotW = $W - $padL - $padR;
$plotH = $H - $padT - $padB;
$maxVal = max(array_column($days, 'value'));
if ($maxVal <= 0) {
    $niceMax = 100000;
} else {
    $mag = 10 ** floor(log10($maxVal));
    $niceMax = (int) (ceil($maxVal / $mag) * $mag);
}
$slot = $plotW / count($days);
$barW = $slot * 0.62;

page_header('Ringkasan — Sibolangtim', 'admin', 'page-dash');
admin_nav('ringkasan');
?>
<section class="dash-mast">
    <div class="wrap dash-mast-inner">
        <div class="dash-mast-copy">
            <p class="dash-greeting"><?= e($sapa) ?>, <?= e(strtok($admin['nama_lengkap'], ' ')) ?>.</p>
            <h1>Dashboard Pengelola Sibolangtim</h1>
            <p class="lead"><?= e($lead) ?></p>
            <span class="dash-system-status"><span aria-hidden="true"></span>Sistem aktif</span>
        </div>
        <nav class="dash-quick-links" aria-label="Pintasan admin">
            <a href="<?= e(url('admin/equipment.php')) ?>">Kelola Alat</a>
            <a href="<?= e(url('admin/index.php')) ?>">Kelola Pesanan</a>
            <a href="<?= e(url('admin/equipment_form.php')) ?>">Tambah Alat Baru</a>
        </nav>
    </div>
</section>

<div class="wrap dash">
    <section class="dash-hero">
        <div class="dash-money">
            <svg class="dash-money-lines" viewBox="0 0 400 300" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
                <g fill="none" stroke="#fff" stroke-width="1" opacity=".13">
                    <path d="M-10 250 C60 220 120 270 200 240 S340 200 420 230"/><path d="M-10 222 C60 192 120 242 200 212 S340 172 420 202"/>
                    <path d="M-10 194 C60 164 120 214 200 184 S340 144 420 174"/><path d="M-10 166 C60 136 120 186 200 156 S340 116 420 146"/>
                    <path d="M60 130 C120 100 180 140 240 118 S330 96 400 120"/>
                </g>
            </svg>
            <p class="dash-money-label">Pendapatan bulan ini</p>
            <p class="dash-figure"><?= e(rupiah($revThis)) ?></p>
            <p class="dash-delta"><?= e($deltaText) ?></p>
            <dl class="dash-mini">
                <div><dt>Pesanan sewa bulan ini</dt><dd><?= $ordersThisMonth ?></dd></div>
                <div><dt>Penyewa terdaftar</dt><dd><?= $renters ?></dd></div>
            </dl>
        </div>

        <figure class="dash-chart">
            <figcaption>
                <span class="dash-cap-title">Pendapatan 14 hari terakhir</span>
                <span class="muted">Total <?= e(rupiah($sum14)) ?></span>
            </figcaption>
            <svg viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-label="Grafik batang pendapatan 14 hari terakhir, total <?= e(rupiah($sum14)) ?>">
                <?php foreach ([0, .5, 1] as $g):
                    $gy = $padT + $plotH - $plotH * $g; ?>
                    <line x1="<?= $padL ?>" x2="<?= $W - $padR ?>" y1="<?= round($gy, 1) ?>" y2="<?= round($gy, 1) ?>" stroke="<?= $g == 0 ? '#171A17' : '#D8D2C4' ?>" stroke-width="1"<?= $g == 0 ? '' : ' stroke-dasharray="3 4"' ?>/>
                    <text x="<?= $padL - 8 ?>" y="<?= round($gy + 4, 1) ?>" text-anchor="end"><?= e($g == 0 ? '0' : rupiah_pendek($niceMax * $g)) ?></text>
                <?php endforeach; ?>
                <?php foreach ($days as $i => $d):
                    $bh = $niceMax > 0 ? $plotH * $d['value'] / $niceMax : 0;
                    $bx = $padL + $i * $slot + ($slot - $barW) / 2;
                    $by = $padT + $plotH - $bh;
                    $isToday = $d['date'] === $today; ?>
                    <?php if ($d['value'] > 0): ?>
                        <rect x="<?= round($bx, 1) ?>" y="<?= round($by, 1) ?>" width="<?= round($barW, 1) ?>" height="<?= round(max($bh, 2), 1) ?>" rx="1.5" fill="<?= $isToday ? '#B84A27' : '#1F4E3D' ?>"><title><?= e(tgl($d['date']) . ': ' . rupiah($d['value'])) ?></title></rect>
                    <?php else: ?>
                        <rect x="<?= round($bx, 1) ?>" y="<?= $padT + $plotH - 2 ?>" width="<?= round($barW, 1) ?>" height="2" fill="#CFC8B6"><title><?= e(tgl($d['date']) . ': belum ada pembayaran') ?></title></rect>
                    <?php endif; ?>
                    <text x="<?= round($bx + $barW / 2, 1) ?>" y="<?= $H - 10 ?>" text-anchor="middle"<?= $isToday ? ' class="is-today"' : '' ?>><?= (int) date('j', strtotime($d['date'])) ?></text>
                <?php endforeach; ?>
            </svg>
            <table class="sr-only">
                <caption>Pendapatan per hari, 14 hari terakhir</caption>
                <thead><tr><th>Tanggal</th><th>Pendapatan</th></tr></thead>
                <tbody><?php foreach ($days as $d): ?><tr><td><?= e(tgl($d['date'])) ?></td><td><?= e(rupiah($d['value'])) ?></td></tr><?php endforeach; ?></tbody>
            </table>
            <p class="hint">Batang terakota adalah hari ini. Pendapatan dihitung dari pembayaran yang sudah Anda konfirmasi.</p>
        </figure>
    </section>

    <section class="dash-kpis" aria-label="Ringkasan statistik">
        <article class="dash-kpi">
            <p class="dash-kpi-label">Total alat</p>
            <p class="dash-kpi-value"><?= count($alatRows) ?></p>
            <p class="dash-kpi-note">Jenis perlengkapan terdaftar</p>
        </article>
        <article class="dash-kpi is-terra">
            <p class="dash-kpi-label">Pesanan perlu konfirmasi</p>
            <p class="dash-kpi-value"><?= $pending ?></p>
            <p class="dash-kpi-note">Bukti pembayaran menunggu dicek</p>
        </article>
        <article class="dash-kpi">
            <p class="dash-kpi-label">Sedang dipinjam</p>
            <p class="dash-kpi-value"><?= $onLoan ?></p>
            <p class="dash-kpi-note">Pesanan aktif hari ini</p>
        </article>
        <article class="dash-kpi is-terra">
            <p class="dash-kpi-label">Total pendapatan</p>
            <p class="dash-kpi-value dash-kpi-revenue"><?= e(rupiah($revThis)) ?></p>
            <p class="dash-kpi-note">Pendapatan bulan ini</p>
        </article>
    </section>

    <div class="dash-cols">
        <section class="dash-todo">
            <h2 class="h3">Perlu tindakan</h2>
            <?php if (!$todoShown): ?>
                <div class="dash-calm">
                    <p><strong>Semua aman.</strong> Tidak ada bukti bayar yang menunggu, pengambilan yang tertunda, atau alat yang terlambat.</p>
                </div>
            <?php else: ?>
                <ul class="todo-list">
                    <?php foreach ($todoShown as $t): $r = $t['r']; ?>
                        <li>
                            <span class="tag tag-<?= e($t['tag']) ?>"><?= e($t['label']) ?></span>
                            <div class="todo-main">
                                <a href="<?= e(url('admin/order.php?code=' . urlencode($r['kode_pesanan']))) ?>"><?= e($r['nama_penyewa']) ?></a>
                                <p class="muted"><?= e($r['kode_pesanan']) ?>. <?= e($t['text']) ?></p>
                            </div>
                            <a class="btn btn-line btn-sm" href="<?= e(url('admin/order.php?code=' . urlencode($r['kode_pesanan']))) ?>">Buka</a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php if (count($todo) > count($todoShown)): ?><p class="muted">Dan <?= count($todo) - count($todoShown) ?> lainnya. <a href="<?= e(url('admin/index.php')) ?>">Lihat semua pesanan</a>.</p><?php endif; ?>
            <?php endif; ?>
        </section>

        <aside class="dash-figs" aria-label="Operasional hari ini">
            <h2 class="h3">Operasional hari ini</h2>
            <dl>
                <div class="<?= $lateCount > 0 ? 'is-alert' : '' ?>"><dt>Terlambat dikembalikan</dt><dd><?= $lateCount ?></dd></div>
                <div><dt>Unit tersedia</dt><dd><?= $unitsFree ?><span class="of"> dari <?= $unitsTotal ?></span></dd></div>
            </dl>
            <div class="dash-actions">
                <a class="btn btn-primary btn-sm" href="<?= e(url('admin/equipment_form.php')) ?>">Tambah alat</a>
                <a class="btn btn-line btn-sm" href="<?= e(url('admin/index.php')) ?>">Semua pesanan</a>
            </div>
        </aside>
    </div>

    <section class="dash-status">
        <h2 class="h3">Posisi semua pesanan</h2>
        <?php if ($totalOrders === 0): ?>
            <p class="muted">Belum ada pesanan. Bar ini terisi setelah penyewa pertama membuat pesanan.</p>
        <?php else: ?>
            <div class="stack" role="img" aria-label="Sebaran status pesanan: <?= e(implode(', ', array_map(fn($s) => $s . ' ' . $counts[$s], array_filter($statusOrder, fn($s) => $counts[$s] > 0)))) ?>">
                <?php foreach ($statusOrder as $s): if ($counts[$s] > 0): ?>
                    <span style="flex: <?= $counts[$s] ?>; background: <?= e($statusColor[$s]) ?>" title="<?= e($s . ': ' . $counts[$s]) ?>"></span>
                <?php endif; endforeach; ?>
            </div>
            <ul class="legend">
                <?php foreach ($statusOrder as $s): ?>
                    <li><i style="background: <?= e($statusColor[$s]) ?>"></i><?= e($s) ?> <strong><?= $counts[$s] ?></strong></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <div class="dash-cols even">
        <section>
            <h2 class="h3">Alat paling sering disewa</h2>
            <?php if (!$top): ?>
                <p class="muted">Belum ada data sewa.</p>
            <?php else: ?>
                <ol class="meter-list">
                    <?php foreach ($top as $t): ?>
                        <li>
                            <div class="meter-head"><span><?= e($t['nama_alat']) ?></span><span class="muted"><?= (int) $t['unit'] ?> unit, <?= (int) $t['kali'] ?> pesanan</span></div>
                            <div class="meter"><span style="width: <?= round($t['unit'] / $topMax * 100) ?>%"></span></div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>
        <section>
            <h2 class="h3">Stok terpakai hari ini</h2>
            <?php if (!$cat): ?>
                <p class="muted">Belum ada alat aktif.</p>
            <?php else: ?>
                <ul class="meter-list">
                    <?php foreach ($cat as $c):
                        $pctUsed = $c['total'] > 0 ? round($c['used'] / $c['total'] * 100) : 0; ?>
                        <li>
                            <div class="meter-head"><span><?= e($c['nama']) ?></span><span class="muted"><?= $c['used'] ?> dari <?= $c['total'] ?> unit keluar</span></div>
                            <div class="meter meter-terra"><span style="width: <?= $pctUsed ?>%"></span></div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>
</div>
<?php page_footer();
