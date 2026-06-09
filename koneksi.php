<?php
$host = "localhost";
$user = "sql_botautoposting_my_id";
$pass = "917959c44275a8";
$db   = "sql_botautoposting_my_id";

// Membuat koneksi
$conn = new mysqli($host, $user, $pass, $db);

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi Database Gagal: " . $conn->connect_error);
}

// SET CHARSET KE UTF8MB4 AGAR EMOJI TERBACA SEMPURNA
$conn->set_charset("utf8mb4");

// Set zona waktu ke Waktu Indonesia Barat (WIB) / GMT+7
date_default_timezone_set('Asia/Jakarta');
?>