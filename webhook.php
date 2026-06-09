<?php
// =========================================================================
// WEBHOOK TOKOPAY - OTOMATISASI MAZZBOT
// =========================================================================
require 'koneksi.php';

// Tangkap laporan dari Tokopay
$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (!$data) {
    die(json_encode(['status' => false, 'message' => 'No Data Received']));
}

$merchantId = "M241001DPOGO368";
$secretKey  = "7f57eae473d93ebfc961650cd813c224019f8f629a6d3ff146e9611abe0d6530";

$ref_id     = $data['ref_id'] ?? '';
$status     = $data['status'] ?? '';
$signature_tokopay = $data['signature'] ?? '';

// Verifikasi Keamanan (Anti Fake Webhook)
$valid_signature = md5($merchantId . $secretKey . $ref_id);

if ($signature_tokopay !== $valid_signature) {
    die(json_encode(['status' => false, 'message' => 'Invalid Signature!']));
}

// Proses Transaksi
if ($status == 'Success' || $status == 'Paid') {
    
    // Cek apakah invoice ini ada dan belum dibayar
    $q_cek = $conn->query("SELECT * FROM riwayat_deposit WHERE merchant_ref = '$ref_id' AND status = 'UNPAID'");
    
    if ($q_cek->num_rows > 0) {
        $inv = $q_cek->fetch_assoc();
        $username = $inv['username'];
        $nominal  = $inv['jumlah'];

        // 1. Ubah status invoice jadi PAID
        $conn->query("UPDATE riwayat_deposit SET status = 'PAID' WHERE merchant_ref = '$ref_id'");

        // 2. Cek apakah ini Top Up Saldo atau Upgrade Paket
        if (strpos($ref_id, 'DEP-') === 0) {
            // EKSEKUSI: Tambah Saldo Member
            $conn->query("UPDATE pengguna SET saldo = saldo + $nominal WHERE username = '$username'");
            
        } elseif (strpos($ref_id, 'UPG-') === 0) {
            // EKSEKUSI: Upgrade Level Member
            // Asumsi: Harga 300.000 = VIP, sisanya = PRO
            $level_baru = ($nominal >= 300000) ? 'vip' : 'pro';
            
            // Set masa aktif 30 Hari
            $tgl_sekarang = date('Y-m-d H:i:s');
            $expired_baru = date('Y-m-d H:i:s', strtotime('+30 days', strtotime($tgl_sekarang)));
            
            $conn->query("UPDATE pengguna SET level = '$level_baru', expired_date = '$expired_baru' WHERE username = '$username'");
        }

        echo json_encode(['status' => true, 'message' => 'Sukses Diproses']);
    } else {
        echo json_encode(['status' => false, 'message' => 'Invoice tidak ditemukan atau sudah diproses']);
    }
} else if ($status == 'Expired' || $status == 'Failed' || $status == 'Canceled') {
    // Batalkan invoice jika expired
    $conn->query("UPDATE riwayat_deposit SET status = 'CANCELED' WHERE merchant_ref = '$ref_id' AND status = 'UNPAID'");
    echo json_encode(['status' => true, 'message' => 'Invoice Dibatalkan']);
} else {
    echo json_encode(['status' => true, 'message' => 'Status Pending Diabaikan']);
}
?>