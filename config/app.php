<?php

$autoBase = (function (): string {
    $root = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    $public = realpath(BASE_PATH . '/public') ?: '';
    if ($root === '' || $public === '') {
        return '';
    }
    $root = rtrim(str_replace('\\', '/', $root), '/');
    $public = rtrim(str_replace('\\', '/', $public), '/');
    if (stripos($public, $root) === 0) {
        return substr($public, strlen($root));
    }
    return '';
})();

return [
    'name'                 => 'Sibolangtim',
    'base'                 => rtrim((string) (env('APP_BASE') ?? $autoBase), '/'),
    'debug'                => env('APP_DEBUG', 'false') === 'true',
    'payment_window_hours' => max(1, (int) env('PAYMENT_WINDOW_HOURS', '24')),
    'max_rental_days'      => 30,
    'jaminan_pilihan'      => ['KTP asli', 'SIM asli', 'KTP dan SIM asli'],
    'contact'              => [
        'whatsapp' => '0838-1846-4844',
        'hours'    => 'Setiap hari 08.00 sampai 17.00 WIB',
        'address'  => 'Gudang Sibolangtim, Air Tawar, Kec. Padang Utara, Kota Padang, Sumatera Barat 25111',
    ],
    'banks' => [
        ['bank' => 'BCA',     'number' => '1234567890',    'holder' => 'Sibolangtim Rental Outdoor'],
        ['bank' => 'BRI',     'number' => '0123-01-004567-50-1', 'holder' => 'Sibolangtim Rental Outdoor'],
        ['bank' => 'Mandiri', 'number' => '1100012345678', 'holder' => 'Sibolangtim Rental Outdoor'],
    ],
    'qris_merchant' => 'Sibolangtim Rental Outdoor',
    // Isi dengan path gambar QRIS asli (mis. 'assets/img/qris.png'). Kosong = tampilkan QR contoh.
    'qris_image'    => null,
];
