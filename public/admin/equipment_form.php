<?php
require __DIR__ . '/../../app/bootstrap.php';
require_admin();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$alat = $id ? q('SELECT * FROM peralatan WHERE id_alat = ?', [$id])->fetch() : null;
if ($id && !$alat) {
    http_response_code(404);
    exit('Alat tidak ditemukan.');
}
$cats = q('SELECT id_kategori, nama_kategori FROM kategori ORDER BY id_kategori')->fetchAll();
$errors = [];
$form = $alat ?: ['nama_alat' => '', 'id_kategori' => $cats[0]['id_kategori'] ?? 0, 'harga_per_hari' => '', 'denda_per_hari' => '', 'stok' => 1,
    'kapasitas' => '', 'ukuran' => '', 'bentuk' => '', 'deskripsi' => '', 'jaminan' => 'KTP asli'];

if (is_post()) {
    verify_csrf();
    $form = [
        'nama_alat'      => post_str('nama_alat'),
        'id_kategori'    => (int) ($_POST['id_kategori'] ?? 0),
        'harga_per_hari' => (int) preg_replace('/\D/', '', post_str('harga_per_hari')),
        'denda_per_hari' => (int) preg_replace('/\D/', '', post_str('denda_per_hari')),
        'stok'           => (int) ($_POST['stok'] ?? 0),
        'kapasitas'      => post_str('kapasitas'),
        'ukuran'         => post_str('ukuran'),
        'bentuk'         => post_str('bentuk'),
        'deskripsi'      => post_str('deskripsi'),
        'jaminan'        => post_str('jaminan'),
    ];
    if (mb_strlen($form['nama_alat']) < 3 || mb_strlen($form['nama_alat']) > 100) {
        $errors['nama_alat'] = 'Nama alat 3 sampai 100 huruf.';
    }
    if (!in_array($form['id_kategori'], array_map('intval', array_column($cats, 'id_kategori')), true)) {
        $errors['id_kategori'] = 'Pilih kategori.';
    }
    if ($form['harga_per_hari'] < 1000) {
        $errors['harga_per_hari'] = 'Harga per hari minimal Rp 1.000.';
    }
    if ($form['stok'] < 0 || $form['stok'] > 999) {
        $errors['stok'] = 'Stok antara 0 dan 999.';
    }
    foreach (['kapasitas' => 50, 'ukuran' => 50, 'bentuk' => 50, 'jaminan' => 100] as $f => $max) {
        if (mb_strlen($form[$f]) > $max) {
            $errors[$f] = 'Maksimal ' . $max . ' karakter.';
        }
    }
    if (mb_strlen($form['deskripsi']) < 10) {
        $errors['deskripsi'] = 'Deskripsi terlalu singkat.';
    }

    $newFiles = [];
    if (!$errors && !empty($_FILES['foto']['name'][0])) {
        $count = count($_FILES['foto']['name']);
        for ($i = 0; $i < $count; $i++) {
            $single = [
                'name' => $_FILES['foto']['name'][$i], 'type' => $_FILES['foto']['type'][$i], 'tmp_name' => $_FILES['foto']['tmp_name'][$i],
                'error' => $_FILES['foto']['error'][$i], 'size' => $_FILES['foto']['size'][$i],
            ];
            [$saved, $uploadError] = save_upload($single, 'peralatan', 3145728);
            if ($uploadError) {
                $errors['foto'] = $uploadError;
                break;
            }
            if ($saved) {
                $newFiles[] = $saved;
            }
        }
        if ($errors) {
            foreach ($newFiles as $f) {
                delete_upload('peralatan', $f);
            }
            $newFiles = [];
        }
    }

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        if ($alat) {
            q('UPDATE peralatan SET id_kategori = ?, nama_alat = ?, deskripsi = ?, kapasitas = ?, ukuran = ?, bentuk = ?,
                      jaminan = ?, denda_per_hari = ?, harga_per_hari = ?, stok = ? WHERE id_alat = ?', [
                $form['id_kategori'], $form['nama_alat'], $form['deskripsi'], $form['kapasitas'], $form['ukuran'], $form['bentuk'],
                $form['jaminan'], $form['denda_per_hari'], $form['harga_per_hari'], $form['stok'], $alat['id_alat'],
            ]);
            $alatId = (int) $alat['id_alat'];
        
            $toDelete = array_map('intval', (array) ($_POST['hapus'] ?? []));
            foreach ($toDelete as $fid) {
                $file = q('SELECT nama_file FROM foto_peralatan WHERE id_foto = ? AND id_alat = ?', [$fid, $alatId])->fetchColumn();
                if ($file) {
                    q('DELETE FROM foto_peralatan WHERE id_foto = ?', [$fid]);
                    delete_upload('peralatan', $file);
                }
            }
        } else {
            q('INSERT INTO peralatan (id_kategori, nama_alat, deskripsi, kapasitas, ukuran, bentuk, jaminan, denda_per_hari, harga_per_hari, stok)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $form['id_kategori'], $form['nama_alat'], $form['deskripsi'], $form['kapasitas'], $form['ukuran'], $form['bentuk'],
                $form['jaminan'], $form['denda_per_hari'], $form['harga_per_hari'], $form['stok'],
            ]);
            $alatId = (int) $pdo->lastInsertId();
        }
        foreach ($newFiles as $f) {
            q('INSERT INTO foto_peralatan (id_alat, nama_file, is_utama) VALUES (?, ?, 0)', [$alatId, $f]);
        }
    
        $utama = (int) ($_POST['utama'] ?? 0);
        if ($utama > 0 && q('SELECT 1 FROM foto_peralatan WHERE id_foto = ? AND id_alat = ?', [$utama, $alatId])->fetch()) {
            q('UPDATE foto_peralatan SET is_utama = (id_foto = ?) WHERE id_alat = ?', [$utama, $alatId]);
        } elseif (!q('SELECT 1 FROM foto_peralatan WHERE id_alat = ? AND is_utama = 1', [$alatId])->fetch()) {
            $first = q('SELECT id_foto FROM foto_peralatan WHERE id_alat = ? ORDER BY id_foto LIMIT 1', [$alatId])->fetchColumn();
            if ($first) {
                q('UPDATE foto_peralatan SET is_utama = 1 WHERE id_foto = ?', [$first]);
            }
        }
        $pdo->commit();
        flash('ok', $alat ? 'Perubahan ' . $form['nama_alat'] . ' disimpan.' : $form['nama_alat'] . ' ditambahkan ke katalog.');
        redirect('admin/equipment.php');
    }
}

$fotos = $alat ? q('SELECT * FROM foto_peralatan WHERE id_alat = ? ORDER BY is_utama DESC, id_foto', [$alat['id_alat']])->fetchAll() : [];

page_header(($alat ? 'Ubah alat' : 'Tambah alat') . ' — Sibolangtim', 'admin', 'page-admin page-equipment-form');
admin_nav('alat');
?>
<section class="wrap page-head equipment-form-header">
    <p class="crumbs-inline"><a href="<?= e(url('admin/equipment.php')) ?>">Peralatan</a></p>
    <h1><?= $alat ? 'Ubah alat' : 'Tambah alat' ?></h1>
    <p class="muted">Lengkapi detail perlengkapan agar informasi di katalog selalu akurat.</p>
</section>

<form class="wrap form admin-form equipment-form" method="post" enctype="multipart/form-data" novalidate data-busy="Menyimpan">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <?php input_field('nama_alat', 'Nama alat', ['errors' => $errors, 'value' => $form['nama_alat'], 'attrs' => 'required maxlength="100"']); ?>
    <div class="field-row">
        <div class="field<?= isset($errors['id_kategori']) ? ' has-error' : '' ?>">
            <label for="f-id_kategori">Kategori</label>
            <select id="f-id_kategori" name="id_kategori">
                <?php foreach ($cats as $c): ?><option value="<?= (int) $c['id_kategori'] ?>"<?= (int) $form['id_kategori'] === (int) $c['id_kategori'] ? ' selected' : '' ?>><?= e($c['nama_kategori']) ?></option><?php endforeach; ?>
            </select>
            <?= field_error($errors, 'id_kategori') ?>
        </div>
        <?php input_field('stok', 'Stok (unit)', ['type' => 'number', 'errors' => $errors, 'value' => $form['stok'], 'attrs' => 'min="0" max="999"']); ?>
    </div>
    <div class="field-row">
        <?php input_field('harga_per_hari', 'Harga per hari (Rp)', ['errors' => $errors, 'value' => $form['harga_per_hari'], 'attrs' => 'inputmode="numeric" required']); ?>
        <?php input_field('denda_per_hari', 'Denda per hari (Rp)', ['errors' => $errors, 'value' => $form['denda_per_hari'], 'attrs' => 'inputmode="numeric"']); ?>
    </div>
    <div class="field-row three">
        <?php input_field('kapasitas', 'Kapasitas', ['errors' => $errors, 'value' => $form['kapasitas'], 'attrs' => 'maxlength="50" placeholder="mis. 2 orang"']); ?>
        <?php input_field('ukuran', 'Ukuran', ['errors' => $errors, 'value' => $form['ukuran'], 'attrs' => 'maxlength="50" placeholder="mis. 210 x 130 cm"']); ?>
        <?php input_field('bentuk', 'Bentuk', ['errors' => $errors, 'value' => $form['bentuk'], 'attrs' => 'maxlength="50" placeholder="mis. Dome double layer"']); ?>
    </div>
    <?php input_field('jaminan', 'Jaminan yang diminta', ['errors' => $errors, 'value' => $form['jaminan'], 'attrs' => 'maxlength="100" placeholder="mis. KTP asli. Tulis \'KTP asli dan SIM asli\' jika SIM wajib"']); ?>
    <?php input_field('deskripsi', 'Deskripsi', ['tag' => 'textarea', 'errors' => $errors, 'value' => $form['deskripsi'], 'hint' => 'Tulis juga bobot dan spesifikasi singkat.', 'attrs' => 'rows="4" required']); ?>

    <div class="field<?= isset($errors['foto']) ? ' has-error' : '' ?>">
        <label for="f-foto">Foto alat</label>
        <?php if ($fotos): ?>
            <ul class="photo-admin">
                <?php foreach ($fotos as $f): ?>
                    <li>
                        <?php $real = foto_file('peralatan', $f['nama_file']); if ($real): ?>
                            <img src="<?= e(upload_url('peralatan', $real)) ?>" alt="" width="96" height="72">
                        <?php else: ?>
                            <span class="thumbs-empty">Berkas belum ada:<br><?= e($f['nama_file']) ?></span>
                        <?php endif; ?>
                        <label class="radio"><input type="radio" name="utama" value="<?= (int) $f['id_foto'] ?>"<?= $f['is_utama'] ? ' checked' : '' ?>> Foto utama</label>
                        <label class="check"><input type="checkbox" name="hapus[]" value="<?= (int) $f['id_foto'] ?>"> Hapus</label>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <input type="file" id="f-foto" name="foto[]" accept="image/jpeg,image/png,image/webp" multiple>
        <p class="hint">Boleh pilih beberapa foto. JPG, PNG, atau WebP, maksimal 3 MB per foto. Foto pertama otomatis jadi foto utama. Foto yang berkasnya belum ada diganti ilustrasi kategori.</p>
        <?= field_error($errors, 'foto') ?>
    </div>
    <div class="form-actions equipment-form-actions">
        <button class="btn btn-primary" type="submit">Simpan</button>
        <a class="btn btn-line" href="<?= e(url('admin/equipment.php')) ?>">Batal</a>
    </div>
</form>
<?php page_footer();
