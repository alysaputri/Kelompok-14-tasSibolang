<?php
require __DIR__ . '/../../app/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$id = (int) ($_GET['id'] ?? 0);
$start = (string) ($_GET['start'] ?? '');
$end = (string) ($_GET['end'] ?? '');
$qty = max(1, (int) ($_GET['qty'] ?? 1));

$alat = q('SELECT id_alat, harga_per_hari, stok FROM peralatan WHERE id_alat = ?', [$id])->fetch();
if (!$alat) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'message' => 'Alat tidak ditemukan.']);
    exit;
}

$error = validate_rental_dates($start, $end);
if ($error) {
    echo json_encode(['ok' => false, 'message' => $error]);
    exit;
}

expire_unpaid_orders();
$available = available_qty($alat, $start, $end);
$days = rental_days($start, $end);
$canRent = $available >= $qty;

echo json_encode([
    'ok'           => true,
    'available'    => $available,
    'can_rent'     => $canRent,
    'days'         => $days,
    'rental_total' => $alat['harga_per_hari'] * $days * $qty,
    'message'      => $available === 0
        ? 'Alat habis di tanggal ini. Coba geser tanggal.'
        : ($canRent ? 'Tersedia ' . $available . ' unit di tanggal ini.' : 'Hanya tersisa ' . $available . ' unit di tanggal ini.'),
]);
