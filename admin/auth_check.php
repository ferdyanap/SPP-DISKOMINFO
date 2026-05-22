<?php
/**
 * Guard: include file ini di baris pertama halaman admin yang terproteksi.
 */
require_once __DIR__ . '/../includes/session.php';
require_login();

// Batasi akses: Hanya admin yang boleh masuk ke area ini.
// User biasa diarahkan ke halaman buat laporan.
if (!is_admin()) {
    header('Location: ../public/index.php');
    exit;
}
