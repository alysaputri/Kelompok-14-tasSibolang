<?php
const STATUS_TAHAN_SQL = "('Menunggu pembayaran','Menunggu konfirmasi','Dikonfirmasi','Dipinjam')";

function expire_unpaid_orders(): void
{
    q("UPDATE pesanan SET status_pesanan = 'Dibatalkan'
       WHERE status_pesanan = 'Menunggu pembayaran' AND batas_waktu_bayar < ?", [date('Y-m-d H:i:s')]);
}

function rental_days(string $start, string $end): int
{
    return (int) (new DateTime($start))->diff(new DateTime($end))->days;
}

function validate_rental_dates(?string $start, ?string $end): ?string
{
    if (!$start || !$end) {
        return 'Pilih tanggal sewa dan tanggal kembali.';
    }
    if (!valid_date($start) || !valid_date($end)) {
        return 'Format tanggal tidak valid.';
    }
    if ($start < date('Y-m-d')) {
        return 'Tanggal sewa tidak boleh sebelum hari ini.';
    }
    if ($end <= $start) {
        return 'Tanggal kembali harus setelah tanggal sewa.';
    }
    $max = config('app')['max_rental_days'];
    if (rental_days($start, $end) > $max) {
        return 'Lama sewa maksimal ' . $max . ' hari.';
    }
    return null;
}

function reserved_peak(array $alatIds, string $start, string $end): array
{
    $alatIds = array_values(array_unique(array_map('intval', $alatIds)));
    if (!$alatIds) {
        return [];
    }
    $peak = array_fill_keys($alatIds, 0);
    $in = implode(',', array_fill(0, count($alatIds), '?'));
    $rows = q("SELECT d.id_alat, d.jumlah, p.tgl_sewa, p.tgl_kembali
               FROM detail_pesanan d JOIN pesanan p ON p.id_pesanan = d.id_pesanan
               WHERE p.status_pesanan IN " . STATUS_TAHAN_SQL . "
                 AND d.id_alat IN ($in) AND p.tgl_sewa <= ? AND p.tgl_kembali >= ?",
        array_merge($alatIds, [$end, $start]))->fetchAll();

    $byAlat = [];
    foreach ($rows as $r) {
        $byAlat[(int) $r['id_alat']][] = $r;
    }
    $days = [];
    $d = new DateTimeImmutable($start);
    $last = new DateTimeImmutable($end);
    while ($d <= $last) {
        $days[] = $d->format('Y-m-d');
        $d = $d->modify('+1 day');
    }
    foreach ($byAlat as $id => $list) {
        foreach ($days as $day) {
            $sum = 0;
            foreach ($list as $r) {
                if ($r['tgl_sewa'] <= $day && $r['tgl_kembali'] >= $day) {
                    $sum += (int) $r['jumlah'];
                }
            }
            if ($sum > $peak[$id]) {
                $peak[$id] = $sum;
            }
        }
    }
    return $peak;
}

function available_qty(array $alat, string $start, string $end): int
{
    $id = (int) $alat['id_alat'];
    $peak = reserved_peak([$id], $start, $end);
    return max(0, (int) $alat['stok'] - ($peak[$id] ?? 0));
}

function new_order_code(): string
{
    return 'SBT-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 5));
}

function new_payment_deadline(): string
{
    return date('Y-m-d H:i:s', time() + config('app')['payment_window_hours'] * 3600);
}

const SQL_FOTO_UTAMA = "(SELECT f.nama_file FROM foto_peralatan f WHERE f.id_alat = p.id_alat ORDER BY f.is_utama DESC, f.id_foto LIMIT 1) AS foto";
