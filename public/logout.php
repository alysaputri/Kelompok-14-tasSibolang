<?php
require __DIR__ . '/../app/bootstrap.php';

if (is_post()) {
    verify_csrf();
    logout_user();
    session_start();
    session_regenerate_id(true);
    flash('info', 'Anda sudah keluar.');
}
redirect('');
