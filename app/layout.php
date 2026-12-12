<?php
function page_header(string $title, string $active = '', string $bodyClass = ''): void
{
    $app = config('app');
    $user = current_user();
    $cartCount = $user ? cart_count((int) $user['id_user']) : 0;
    $cssVersion = @filemtime(BASE_PATH . '/public/assets/css/app.css') ?: 1;
    $links = [
        'home'    => ['Beranda', url('')],
        'katalog' => ['Katalog', url('katalog.php')],
        'cara'    => ['Cara sewa', url('#cara-sewa')],
    ];
    ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <meta name="description" content="Sibolangtim menyewakan tenda, carrier, sleeping bag, kompor, dan perlengkapan gunung lain dengan tarif harian.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>?v=<?= (int) $cssVersion ?>">
    <link rel="icon" href="<?= e(url('assets/img/favicon.svg')) ?>" type="image/svg+xml">
</head>
<body class="<?= e($bodyClass) ?>" data-base="<?= e($app['base']) ?>">
<a class="skip" href="#isi">Langsung ke isi halaman</a>
<header class="site-header">
    <div class="wrap bar">
        <a class="wordmark" href="<?= e(url('')) ?>" aria-label="Sibolangtim, ke beranda">
            <svg viewBox="0 0 32 24" width="30" height="22" aria-hidden="true"><path d="M1 22 L11 6 L16 14 L21 4 L31 22 Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M8 22 L11 17 L14 22" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>
            <span>Sibolangtim</span>
        </a>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="menu">Menu</button>
        <nav id="menu" class="main-nav" aria-label="Navigasi utama">
            <ul class="nav-links">
                <?php foreach ($links as $key => [$label, $href]): ?>
                    <li><a href="<?= e($href) ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
                <?php endforeach; ?>
                <?php if ($user): ?>
                    <li><a href="<?= e(url('pesanan.php')) ?>"<?= $active === 'pesanan' ? ' aria-current="page"' : '' ?>>Pesanan saya</a></li>
                    <?php if ($user['role'] === 'admin'): ?>
                        <li><a href="<?= e(url('admin/dashboard.php')) ?>"<?= $active === 'admin' ? ' aria-current="page"' : '' ?>>Kelola</a></li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>
            <div class="nav-actions">
                <?php if ($user): ?>
                    <a class="cart-link<?= $active === 'keranjang' ? ' is-current' : '' ?>" href="<?= e(url('keranjang.php')) ?>">
                        Keranjang<?php if ($cartCount > 0): ?> <span class="count"><?= $cartCount ?></span><?php endif; ?>
                    </a>
                    <span class="who"><?= avatar_html($user) ?><span class="who-name"><?= e(strtok($user['nama_lengkap'], ' ')) ?></span></span>
                    <form method="post" action="<?= e(url('logout.php')) ?>" class="inline-form">
                        <?= csrf_field() ?>
                        <button class="link-btn" type="submit">Keluar</button>
                    </form>
                <?php else: ?>
                    <a class="link-btn" href="<?= e(url('login.php')) ?>">Masuk</a>
                    <a class="btn btn-primary btn-sm" href="<?= e(url('register.php')) ?>">Daftar</a>
                <?php endif; ?>
            </div>
        </nav>
    </div>
</header>
<?php $flashes = pull_flash(); if ($flashes): ?>
<div class="wrap flashes" role="status" aria-live="polite">
    <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<main id="isi">
<?php
}

function page_footer(): void
{
    $c = config('app')['contact'];
    ?>
</main>
<footer class="site-footer">
    <div class="wrap foot-grid">
        <div class="foot-brand">
            <p class="foot-name">Sibolangtim</p>
            <p>Penyewaan perlengkapan outdoor harian. Alat dicek dan dibersihkan sebelum diserahkan.</p>
        </div>
        <div>
            <p class="foot-h">Layanan pengambilan</p>
            <p><?= e($c['hours']) ?></p>
            <p><?= e($c['address']) ?></p>
        </div>
        <div>
            <p class="foot-h">Tanya admin</p>
            <p>WhatsApp <?= e($c['whatsapp']) ?></p>
            <p><a href="<?= e(url('katalog.php')) ?>">Lihat katalog</a></p>
        </div>
    </div>
</footer>
<script src="<?= e(url('assets/js/app.js')) ?>?v=<?= (int) (@filemtime(BASE_PATH . '/public/assets/js/app.js') ?: 1) ?>" defer></script>
</body>
</html>
<?php
}
