<?php
// =========================================================================
// KASIR OTOMATIS MAZZBOT X TRIPAY
// File ini dipanggil oleh server Tripay saat ada pembayaran sukses
// =========================================================================

require 'koneksi.php';

// Ambil data yang dikirim Tripay
$json = file_get_contents("php://input");
$callbackSignature = isset($_SERVER['HTTP_X_CALLBACK_SIGNATURE']) ? $_SERVER['HTTP_X_CALLBACK_SIGNATURE'] : '';

// -------------------------------------------------------------------
// KUNCI RAHASIA TRIPAY (NANTI KITA ISI SETELAH MERCHANT DI-APPROVE)
// -------------------------------------------------------------------
$privateKey = 'ISI_PRIVATE_KEY_TRIPAY_NANTI'; 

// Generate signature untuk validasi keamanan (Biar nggak bisa di-hack orang)
$signature = hash_hmac('sha256', $json, $privateKey);

if ($signature !== $callbackSignature) {
    exit(json_encode(['success' => false, 'message' => 'Invalid Signature']));
}

$data = json_decode($json);
$event = $_SERVER['HTTP_X_CALLBACK_EVENT'];

if ($event == 'payment_status') {
    if ($data->status == 'PAID') {
        
        $reference = $data->reference; // Nomor Referensi Transaksi
        $merchantRef = $data->merchant_ref; // Nomor Invoice Mazzbot
        
        // =================================================================
        // LOGIKA UPDATE DATABASE ABANG NANTI DITARUH DI SINI
        // Contoh: UPDATE pengguna SET level = 'pro' WHERE username = '...'
        // =================================================================
        
    }
}

// Beri respon sukses ke Tripay agar mereka berhenti mengirim notifikasi
echo json_encode(['success' => true]);
?>