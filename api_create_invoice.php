<?php
// MATIKAN ERROR HTML AGAR OUTPUT MURNI JSON
error_reporting(0);
header('Content-Type: application/json; charset=utf-8');

// Hubungkan ke database Mazzbot
require 'koneksi.php';

// 1. TANGKAP API KEY DARI HEADER REQUEST
$headers = apache_request_headers();
$api_key_masuk = $headers['X-API-KEY'] ?? $headers['X-Api-Key'] ?? $_SERVER['HTTP_X_API_KEY'] ?? '';

if (empty($api_key_masuk)) {
    http_response_code(401);
    echo json_encode(['status' => false, 'pesan' => 'Akses Ditolak: API Key kosong.']);
    exit;
}

// 2. VALIDASI API KEY VIP & AMBIL DATA WEBHOOK (PERBAIKAN SULTAN)
$api_key_aman = $conn->real_escape_string($api_key_masuk);
$cek_user = $conn->query("SELECT username, webhook_url FROM pengguna WHERE api_key = '$api_key_aman' AND level = 'VIP' LIMIT 1");

if ($cek_user->num_rows === 0) {
    http_response_code(401);
    echo json_encode(['status' => false, 'pesan' => 'Akses Ditolak: API Key tidak valid atau bukan VIP.']);
    exit;
}

$data_user = $cek_user->fetch_assoc();
$pemilik_api = $data_user['username'];
$url_webhook_member = $data_user['webhook_url'] ?? '';

// 3. TANGKAP DATA PESANAN DARI MAZZDQ STORE
$ref_id  = $_POST['ref_id'] ?? 'TRX-'.time();
$nominal = (int)($_POST['nominal'] ?? 0);
$metode  = strtoupper($_POST['metode'] ?? 'QRIS');

// =========================================================================
// KONFIGURASI API TOKOPAY (AMBIL DARI DATABASE MAZZBOT)
// =========================================================================
$q_api = $conn->query("SELECT merchant_id, secret_key FROM pengaturan_tokopay LIMIT 1");
if ($q_api && $q_api->num_rows > 0) {
    $api_data = $q_api->fetch_assoc();
    $merchantId = $api_data['merchant_id'];
    $secretKey  = $api_data['secret_key'];
} else {
    // Fallback Manual Jika Database Kosong
    $merchantId = 'M241001DPOGO368';
    $secretKey  = '4ede2069a97d677a02b9828a6d4765084633ac393522d63fa5b314940'; 
}

// =========================================================================
// HUBUNGKAN KE TOKOPAY (MAZZBOT JADI JEMBATAN)
// =========================================================================
$url_tokopay = "https://api.tokopay.id/v1/order?merchant=$merchantId&secret=$secretKey&ref_id=$ref_id&nominal=$nominal&metode=$metode";

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => $url_tokopay,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYHOST => 0,
    CURLOPT_SSL_VERIFYPEER => 0,
    CURLOPT_TIMEOUT => 20
]);

$response_tokopay = curl_exec($ch);
curl_close($ch);

$hasil = json_decode($response_tokopay, true);

// 4. KIRIM BALIK HASIL DARI TOKOPAY KE MAZZDQ STORE
if (isset($hasil['status']) && $hasil['status'] == 'Success') {
    
    // =========================================================================
    // 🔥 PERBAIKAN FATAL: CATAT KE DATABASE VIP_ORDERS SEBAGAI PENDING 🔥
    // =========================================================================
    $ref_aman = $conn->real_escape_string($ref_id);
    $web_aman = $conn->real_escape_string($url_webhook_member);
    date_default_timezone_set('Asia/Jakarta');
    $waktu_sekarang = date('Y-m-d H:i:s');
    
    $simpan_db = $conn->query("INSERT INTO vip_orders (username, ref_id, webhook_url, status, created_at) VALUES ('$pemilik_api', '$ref_aman', '$web_aman', 'Pending', '$waktu_sekarang')");
    // =========================================================================

    http_response_code(200);
    echo json_encode([
        'status' => true,
        'pesan'  => 'Invoice Tokopay Berhasil Dibuat via Mazzbot',
        'data'   => [
            'trx_id'       => $hasil['data']['trx_id'] ?? $ref_id,
            'pay_code'     => $hasil['data']['pay_code'] ?? $hasil['data']['nomor_va'] ?? '',
            'qr_link'      => $hasil['data']['qr_link'] ?? '',
            'checkout_url' => $hasil['data']['pay_url'] ?? ''
        ]
    ]);
} else {
    $error_msg = $hasil['error_msg'] ?? 'Gagal membuat invoice di Tokopay via Mazzbot.';
    http_response_code(400);
    echo json_encode([
        'status' => false,
        'pesan'  => $error_msg,
        'raw'    => $response_tokopay // Untuk debugging jika ada error
    ]);
}
exit;
?>