<?php
// MATIKAN ERROR HTML AGAR OUTPUT MURNI JSON
error_reporting(0);
header('Content-Type: application/json; charset=utf-8');

// Hubungkan ke database Mazzbot (Hanya untuk ngecek API Key User)
require 'koneksi.php';

// 1. TANGKAP API KEY DARI HEADER REQUEST
$headers = apache_request_headers();
$api_key_masuk = $headers['X-API-KEY'] ?? $headers['X-Api-Key'] ?? $_SERVER['HTTP_X_API_KEY'] ?? '';

// 2. VALIDASI API KEY KOSONG
if (empty($api_key_masuk)) {
    http_response_code(401);
    echo json_encode(['status' => false, 'pesan' => 'Akses Ditolak: API Key tidak ditemukan.']);
    exit;
}

// 3. CEK API KEY KE DATABASE PENGGUNA (Apakah valid dan miliknya VIP?)
$api_key_aman = $conn->real_escape_string($api_key_masuk);
$cek_user = $conn->query("SELECT username, level FROM pengguna WHERE api_key = '$api_key_aman' LIMIT 1");

if ($cek_user->num_rows === 0) {
    http_response_code(401);
    echo json_encode(['status' => false, 'pesan' => 'Akses Ditolak: API Key tidak valid atau tidak terdaftar.']);
    exit;
}

$data_user = $cek_user->fetch_assoc();
if (strtoupper($data_user['level']) !== 'VIP') {
    http_response_code(403);
    echo json_encode(['status' => false, 'pesan' => 'Akses Ditolak: Fitur API hanya untuk member VIP.']);
    exit;
}

// ==========================================================
// KARENA TIDAK ADA DI DATABASE, KITA BUAT DATA STATIS 
// (Menyesuaikan persis dengan list di deposit.php Mazzbot)
// ==========================================================
$data_pembayaran = [
    // --- E-WALLET & QRIS ---
    ['kode' => 'QRIS', 'nama' => 'QRIS Semua Pembayaran', 'kategori' => 'E-Wallet', 'fee' => 700],
    ['kode' => 'GOPAY', 'nama' => 'GoPay', 'kategori' => 'E-Wallet', 'fee' => 200],
    ['kode' => 'DANA', 'nama' => 'DANA', 'kategori' => 'E-Wallet', 'fee' => 150],
    ['kode' => 'OVOPUSH', 'nama' => 'OVO', 'kategori' => 'E-Wallet', 'fee' => 150],
    ['kode' => 'SHOPEEPAY', 'nama' => 'ShopeePay', 'kategori' => 'E-Wallet', 'fee' => 200],
    ['kode' => 'LINKAJA', 'nama' => 'LinkAja', 'kategori' => 'E-Wallet', 'fee' => 150],

    // --- VIRTUAL ACCOUNT ---
    ['kode' => 'BCAVA', 'nama' => 'BCA Virtual Account', 'kategori' => 'Virtual Account', 'fee' => 4000],
    ['kode' => 'BRIVA', 'nama' => 'BRI Virtual Account', 'kategori' => 'Virtual Account', 'fee' => 4000],
    ['kode' => 'BNIVA', 'nama' => 'BNI Virtual Account', 'kategori' => 'Virtual Account', 'fee' => 4000],
    ['kode' => 'MANDIRIVA', 'nama' => 'Mandiri Virtual Account', 'kategori' => 'Virtual Account', 'fee' => 4000],
    ['kode' => 'CIMBVA', 'nama' => 'CIMB Niaga VA', 'kategori' => 'Virtual Account', 'fee' => 4000],
    ['kode' => 'BSIVA', 'nama' => 'BSI Virtual Account', 'kategori' => 'Virtual Account', 'fee' => 4000],
    ['kode' => 'BNCVA', 'nama' => 'Bank Neo VA', 'kategori' => 'Virtual Account', 'fee' => 4000],
    ['kode' => 'PERMATAVA', 'nama' => 'Permata VA', 'kategori' => 'Virtual Account', 'fee' => 4000],

    // --- MINIMARKET ---
    ['kode' => 'ALFAMART', 'nama' => 'Alfamart', 'kategori' => 'Convenience Store', 'fee' => 2500],
    ['kode' => 'INDOMARET', 'nama' => 'Indomaret', 'kategori' => 'Convenience Store', 'fee' => 2500],

    // --- TRANSFER PULSA ---
    ['kode' => 'TELKOMSEL', 'nama' => 'Telkomsel', 'kategori' => 'Potong Pulsa', 'fee' => 0],
    ['kode' => 'XL', 'nama' => 'XL Axiata', 'kategori' => 'Potong Pulsa', 'fee' => 0],
    ['kode' => 'AXIS', 'nama' => 'AXIS', 'kategori' => 'Potong Pulsa', 'fee' => 0],
    ['kode' => 'TRI', 'nama' => 'Tri (3)', 'kategori' => 'Potong Pulsa', 'fee' => 0],
    ['kode' => 'SMARTFREN', 'nama' => 'Smartfren', 'kategori' => 'Potong Pulsa', 'fee' => 0]
];

// 4. KELUARKAN OUTPUT JSON KE MAZZDQ STORE
http_response_code(200);
echo json_encode([
    'status' => true,
    'pesan'  => 'Berhasil menarik daftar pembayaran.',
    'data'   => $data_pembayaran
]);
exit;
?>
