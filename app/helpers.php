<?php
function config(string $name): array
{
    static $cache = [];
    if (!isset($cache[$name])) {
        $cache[$name] = require BASE_PATH . '/config/' . $name . '.php';
    }
    return $cache[$name];
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return config('app')['base'] . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    $target = preg_match('#^https?://#', $path) ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

function redirect_next(?string $next, string $fallback = ''): void
{
    if ($next && $next[0] === '/' && strncmp($next, '//', 2) !== 0 && strpos($next, '\\') === false) {
        header('Location: ' . $next);
        exit;
    }
    redirect($fallback);
}

function is_https(): bool
{
    return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $message];
}

function pull_flash(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['_csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('Sesi formulir sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function post_str(string $key): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

function rupiah(mixed $n): string
{
    return 'Rp ' . number_format((int) $n, 0, ',', '.');
}

function tgl(?string $date): string
{
    if (!$date) {
        return '-';
    }
    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($date);
    return date('j', $t) . ' ' . $months[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
}

function tgl_waktu(?string $dt): string
{
    return $dt ? tgl($dt) . ', ' . date('H:i', strtotime($dt)) . ' WIB' : '-';
}

function valid_date(string $s): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $s);
    return $d && $d->format('Y-m-d') === $s;
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim((string) $text, '-') ?: 'alat';
}

function status_meta(string $status): array
{
    $map = [
        'Menunggu pembayaran' => ['Menunggu Pembayaran', 'warn'],
        'Menunggu konfirmasi' => ['Menunggu Konfirmasi', 'info'],
        'Dikonfirmasi'        => ['Dikonfirmasi', 'info'],
        'Dipinjam'            => ['Dipinjam', 'ok'],
        'Dikembalikan'        => ['Dikembalikan', 'ok'],
        'Selesai'             => ['Selesai', 'done'],
        'Dibatalkan'          => ['Dibatalkan', 'bad'],
    ];
    return $map[$status] ?? [$status, 'done'];
}

function status_tag(string $status): string
{
    [$label, $class] = status_meta($status);
    return '<span class="tag tag-' . $class . '">' . e($label) . '</span>';
}

function upload_url(string $subdir, ?string $file): string
{
    return url('uploads/' . $subdir . '/' . rawurlencode((string) $file));
}

function foto_file(string $subdir, ?string $file): ?string
{
    if (!$file || basename($file) !== $file) {
        return null;
    }
    $dir = BASE_PATH . '/public/uploads/' . $subdir . '/';
    if (is_file($dir . $file)) {
        return $file;
    }
    $base = pathinfo($file, PATHINFO_FILENAME);
    foreach (['jpg', 'jpeg', 'png', 'webp', 'JPG', 'JPEG', 'PNG'] as $ext) {
        if (is_file($dir . $base . '.' . $ext)) {
            return $base . '.' . $ext;
        }
    }
    return null;
}

function equipment_image(array $row): string
{
    $file = foto_file('peralatan', $row['foto'] ?? null);
    if ($file) {
        return upload_url('peralatan', $file);
    }
    return category_image($row['nama_kategori'] ?? '');
}

function category_image(string $namaKategori): string
{
    $slug = slugify($namaKategori);
    $photos = [
        'tenda' => 'tenda-dome-2-orang.jpg',
        'tas-carrier' => 'carrier-60-liter.jpg',
        'sleeping-bag' => 'sleeping-bag-polar.jpg',
        'alat-masak' => 'nesting-aluminium.jpg',
        'matras' => 'matras-gulung.jpg',
        'kompor' => 'kompor-spiritus.jpg',
        'sepatu-jaket' => 'sepatu-gunung.jpg',
    ];
    $photo = $photos[$slug] ?? null;
    if ($photo && is_file(BASE_PATH . '/public/uploads/peralatan/' . $photo)) {
        return upload_url('peralatan', $photo);
    }

    $illustration = file_exists(BASE_PATH . '/public/assets/img/cat-' . $slug . '.svg') ? $slug : 'umum';
    return url('assets/img/cat-' . $illustration . '.svg');
}

function avatar_html(?array $user, string $class = 'avatar'): string
{
    if (!$user) {
        return '';
    }
    if (!empty($user['foto_profil'])) {
        return '<img class="' . $class . '" src="' . e(upload_url('profil', $user['foto_profil'])) . '" alt="">';
    }
    $initial = mb_strtoupper(mb_substr($user['nama_lengkap'], 0, 1));
    return '<span class="' . $class . ' avatar-initial" aria-hidden="true">' . e($initial) . '</span>';
}

function save_upload(array $file, string $subdir, int $maxBytes = 3145728): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return [null, 'Ukuran berkas terlalu besar. Maksimal ' . round($maxBytes / 1048576) . ' MB.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [null, 'Unggahan gagal. Coba pilih berkas lagi.'];
    }
    if ($file['size'] > $maxBytes) {
        return [null, 'Ukuran berkas terlalu besar. Maksimal ' . round($maxBytes / 1048576) . ' MB.'];
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
        return [null, 'Format berkas harus gambar JPG, PNG, atau WebP.'];
    }
    $dir = BASE_PATH . '/public/uploads/' . $subdir;
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        return [null, 'Folder unggahan tidak bisa dibuat. Periksa izin folder public/uploads.'];
    }
    $name = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return [null, 'Berkas tidak bisa disimpan. Periksa izin folder public/uploads.'];
    }
    return [$name, null];
}

function delete_upload(string $subdir, ?string $file): void
{
    if ($file && basename($file) === $file) {
        $full = BASE_PATH . '/public/uploads/' . $subdir . '/' . $file;
        if (is_file($full)) {
            @unlink($full);
        }
    }
}

function field_error(array $errors, string $name): string
{
    return isset($errors[$name])
        ? '<p class="field-error" id="err-' . e($name) . '" role="alert">' . e($errors[$name]) . '</p>'
        : '';
}

function input_field(string $name, string $label, array $o = []): void
{
    $errors = $o['errors'] ?? [];
    $type = $o['type'] ?? 'text';
    $tag = $o['tag'] ?? 'input';
    $value = array_key_exists('value', $o) ? $o['value'] : ($type === 'password' ? '' : ($_POST[$name] ?? ''));
    $attrs = $o['attrs'] ?? '';
    $id = 'f-' . $name;
    $invalid = isset($errors[$name]);
    $describedBy = ($invalid ? 'err-' . $name . ' ' : '') . (!empty($o['hint']) ? 'hint-' . $name : '');
    $common = ' id="' . $id . '" name="' . e($name) . '"' . ($invalid ? ' aria-invalid="true"' : '')
        . ($describedBy !== '' ? ' aria-describedby="' . trim($describedBy) . '"' : '') . ' ' . $attrs;

    echo '<div class="field' . ($invalid ? ' has-error' : '') . ' ' . e($o['class'] ?? '') . '">';
    echo '<label for="' . $id . '">' . e($label) . '</label>';
    if ($tag === 'textarea') {
        echo '<textarea' . $common . '>' . e($value) . '</textarea>';
    } else {
        echo '<input type="' . e($type) . '" value="' . e($value) . '"' . $common . '>';
    }
    if (!empty($o['hint'])) {
        echo '<p class="hint" id="hint-' . e($name) . '">' . e($o['hint']) . '</p>';
    }
    echo field_error($errors, $name);
    echo '</div>';
}

function qris_svg(string $seed, int $n = 29): string
{
    $stream = '';
    $i = 0;
    while (strlen($stream) < $n * $n) {
        $stream .= hash('sha256', $seed . $i++, true);
    }
    $finders = [[0, 0], [$n - 7, 0], [0, $n - 7]];
    $inFinder = function (int $x, int $y) use ($finders): bool {
        foreach ($finders as [$fx, $fy]) {
            if ($x >= $fx - 1 && $x <= $fx + 7 && $y >= $fy - 1 && $y <= $fy + 7) {
                return true;
            }
        }
        return false;
    };
    $path = '';
    for ($y = 0; $y < $n; $y++) {
        for ($x = 0; $x < $n; $x++) {
            if (!$inFinder($x, $y) && (ord($stream[$y * $n + $x]) & 1)) {
                $path .= "M$x $y" . 'h1v1h-1z';
            }
        }
    }
    foreach ($finders as [$fx, $fy]) {
        $path .= "M$fx $fy" . 'h7v7h-7z';
        $path .= 'M' . ($fx + 1) . ' ' . ($fy + 1) . 'h5v5h-5z';
        $path .= 'M' . ($fx + 2) . ' ' . ($fy + 2) . 'h3v3h-3z';
    }
    return '<svg class="qris-svg" viewBox="-2 -2 ' . ($n + 4) . ' ' . ($n + 4) . '" role="img" aria-label="Contoh kode QRIS" xmlns="http://www.w3.org/2000/svg">'
        . '<rect x="-2" y="-2" width="' . ($n + 4) . '" height="' . ($n + 4) . '" fill="#fff"/>'
        . '<path fill="#171A17" fill-rule="evenodd" d="' . $path . '"/></svg>';
}

function rupiah_pendek(mixed$n): string
{
    $n = (int) $n;
    if ($n >= 1000000) {
        $v = $n / 1000000;
        $s = number_format($v, $v < 10 ? 1 : 0, ',', '.');
        if (strpos($s, ',') !== false) {
            $s = rtrim(rtrim($s, '0'), ',');
        }
        return $s . ' jt';
    }
    if ($n >= 1000) {
        return number_format((int) round($n / 1000), 0, ',', '.') . ' rb';
    }
    return (string) $n;
}

function tgl_panjang(?string $date = null): string
{
    $t = $date ? strtotime($date) : time();
    $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return $hari[(int) date('w', $t)] . ', ' . date('j', $t) . ' ' . $bulan[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
}

function order_fine(array $order, array $items): array
{
    if (!in_array($order['status_pesanan'], ['Dipinjam', 'Dikembalikan', 'Selesai'], true)) {
        return [0, 0];
    }
    $until = $order['tgl_dikembalikan'] ?: date('Y-m-d');
    if ($until <= $order['tgl_kembali']) {
        return [0, 0];
    }
    $days = rental_days($order['tgl_kembali'], $until);
    $perDay = 0;
    foreach ($items as $it) {
        $perDay += (int) $it['denda_per_hari'] * (int) $it['jumlah'];
    }
    return [$days, $perDay * $days];
}
