<?php
require __DIR__ . '/../../app/bootstrap.php';
require_admin();

if (is_post()) {
    verify_csrf();
    $action = post_str('action');
    $id = (int) ($_POST['id'] ?? 0);
    $row = q('SELECT id_alat, nama_alat FROM peralatan WHERE id_alat = ?', [$id])->fetch();
    if ($row && $action === 'delete') {
        $files = q('SELECT nama_file FROM foto_peralatan WHERE id_alat = ?', [$id])->fetchAll(PDO::FETCH_COLUMN);
        try {
            q('DELETE FROM peralatan WHERE id_alat = ?', [$id]);
            foreach ($files as $f) {
                delete_upload('peralatan', $f);
            }
            flash('ok', $row['nama_alat'] . ' dihapus.');
        } catch (PDOException $e) {
            // Alat sudah pernah dipesan: riwayatnya harus tetap ada.
            flash('bad', $row['nama_alat'] . ' sudah punya riwayat pesanan sehingga tidak bisa dihapus. Ubah stoknya menjadi 0 bila tidak disewakan lagi.');
        }
    }
    redirect('admin/equipment.php');
}

$list = q('SELECT p.*, k.nama_kategori FROM peralatan p JOIN kategori k ON k.id_kategori = p.id_kategori ORDER BY k.id_kategori, p.nama_alat')->fetchAll();

page_header('Kelola peralatan — Sibolangtim', 'admin', 'page-admin page-equipment');
admin_nav('alat');
?>
<section class="wrap page-head equipment-page-head">
    <div>
        <h1>Peralatan</h1>
        <p class="muted"><?= count($list) ?> alat terdaftar.</p>
    </div>
</section>

<div class="wrap equipment-panel">
    <div class="equipment-panel-head">
        <div>
            <p class="equipment-overline">KOLEKSI PERLENGKAPAN</p>
            <h2 class="h3">Daftar alat</h2>
        </div>
        <a class="btn btn-primary equipment-add" href="<?= e(url('admin/equipment_form.php')) ?>">+ Tambah Alat</a>
    </div>
    <?php if (!$list): ?>
        <div class="empty"><h2>Belum ada alat</h2><p>Tambahkan alat pertama agar muncul di katalog.</p><a class="btn btn-primary" href="<?= e(url('admin/equipment_form.php')) ?>">Tambah alat</a></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Alat</th><th>Kategori</th><th class="num">Harga/hari</th><th class="num">Stok</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($list as $a): ?>
                    <tr>
                        <td data-label="Alat">
                            <div class="equipment-name">
                                <img class="equipment-thumb" src="<?= e(equipment_image($a)) ?>" alt="" width="64" height="64" loading="lazy">
                                <strong><?= e($a['nama_alat']) ?></strong>
                            </div>
                        </td>
                        <td data-label="Kategori"><span class="equipment-category"><?= e($a['nama_kategori']) ?></span></td>
                        <td data-label="Harga/hari" class="num"><?= e(rupiah($a['harga_per_hari'])) ?></td>
                        <td data-label="Stok" class="num"><span class="tag <?= (int) $a['stok'] > 0 ? 'tag-ok' : 'tag-bad' ?>"><?= (int) $a['stok'] ?> unit</span></td>
                        <td class="row-actions">
                            <div class="equipment-actions">
                                <a class="btn btn-line btn-sm" href="<?= e(url('admin/equipment_form.php?id=' . (int) $a['id_alat'])) ?>">Ubah</a>
                                <form method="post" data-confirm="Hapus <?= e($a['nama_alat']) ?>?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $a['id_alat'] ?>"><input type="hidden" name="action" value="delete"><button class="link-btn danger" type="submit">Hapus</button></form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php page_footer();
