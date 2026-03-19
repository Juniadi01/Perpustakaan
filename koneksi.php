<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'db_perpustakaan');
define('DENDA_PER_HARI', 1000); // Rp 1.000 / hari

$koneksi = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($koneksi->connect_error) {
    die("<div style='font-family:sans-serif;padding:30px;color:red;'>
        <b>Koneksi DB gagal:</b> " . $koneksi->connect_error . "
        <br><small>Pastikan XAMPP MySQL berjalan dan database sudah diimport.</small></div>");
}
$koneksi->set_charset('utf8mb4');
