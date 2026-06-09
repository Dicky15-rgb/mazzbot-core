<?php
error_reporting(0);
require 'koneksi.php';

$json = file_get_contents('php://input');
$data = json_decode($json, true);

// 📡 PASANG CCTV: Catat semua yang datang dari Tokopay
file_put_contents('log_cctv_mazzbot.txt', "[" . date('Y-m-d H:i:s') . "] TOKOPAY MASUK: " . $json . "\n", FILE_APPEND);

$ref_id = $data['reff_id'] ?? $data['ref_id'] ?? ''; 
$merchant_ref = $data['merchant_ref'] ?? ''; 
$status = strtoupper($data['status'] ?? ''); 
$signature = $data['signature'] ?? '';

if (empty($ref_id)) die("No Data");

$q_api = $conn->query("SELECT merchant_id, secret_key FROM pengaturan_tokopay LIMIT 1");
$api_data = $q_api->fetch_assoc();
$merchantId = trim($api_data['merchant_id']);
$secretKey  = trim($api_data['secret_key']);

if ($signature !== md5($merchantId . ':' . $secretKey . ':' . $ref_id)) {
    file_put_contents('log_cctv_mazzbot.txt', "❌ ERROR: Signature Tokopay Tidak Valid!\n", FILE_APPEND);
    die("Invalid Signature");
}

if ($status === 'SUCCESS' || $status === 'PAID') {
    
    // Cari orderan VIP berdasarkan ref_id Tokopay ATAU merchant_ref (DQS...)
    $q_vip_order = $conn->query("SELECT * FROM vip_orders WHERE (ref_id = '$ref_id' OR ref_id = '$merchant_ref') AND status = 'Pending'");
    
    if ($q_vip_order->num_rows > 0) {
        $vip_order = $q_vip_order->fetch_assoc();
        $target_webhook = $vip_order['webhook_url'];
        $pemilik_order = $vip_order['username'] ?? $vip_order['pemilik'] ?? '';
        
        file_put_contents('log_cctv_mazzbot.txt', "✅ ORDER VIP DITEMUKAN! Milik: $pemilik_order. Target Webhook: $target_webhook\n", FILE_APPEND);
        
        if (!empty($target_webhook)) {
            $q_key = $conn->query("SELECT api_key FROM pengguna WHERE username = '$pemilik_order'");
            $shared_key = ($q_key && $q_key->num_rows > 0) ? $q_key->fetch_assoc()['api_key'] : "KUNCI_RAHASIA_MAZZDQ_BOT";

            $data_kirim = [
                'ref_id'    => $ref_id, 
                'status'    => 'Success', 
                'signature' => md5($ref_id . $shared_key)
            ];
            
            $ch = curl_init($target_webhook);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data_kirim));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
            curl_setopt($ch, CURLOPT_TIMEOUT, 15);
            $respon_web = curl_exec($ch);
            curl_close($ch);
            
            file_put_contents('log_cctv_mazzbot.txt', "🚀 MENERUSKAN KE MAZZDQ STORE... Respon web: " . strip_tags($respon_web) . "\n", FILE_APPEND);
        } else {
            file_put_contents('log_cctv_mazzbot.txt', "❌ ERROR: Webhook URL member kosong di database!\n", FILE_APPEND);
        }
        
        $conn->query("UPDATE vip_orders SET status = 'Success' WHERE id = '".$vip_order['id']."'");
        echo "OK_VIP"; exit;
    } else {
        file_put_contents('log_cctv_mazzbot.txt', "⚠️ BUKAN ORDER VIP / ORDER TIDAK DITEMUKAN. Melanjutkan ke Internal Deposit...\n", FILE_APPEND);
    }

    // Jalur Internal MazzBot
    $q_dep = $conn->query("SELECT * FROM riwayat_deposit WHERE merchant_ref = '$ref_id' AND status = 'UNPAID'");
    if ($q_dep && $q_dep->num_rows > 0) {
        $row = $q_dep->fetch_assoc();
        $username = $row['username'];
        $nominal = (int)$row['jumlah'];
        $conn->begin_transaction();
        
        if (strpos($ref_id, 'UPG-') === 0) {
            // LOGIKA BARU: Cek nominal untuk menentukan level akun secara akurat
            if ($nominal == 300000) {
                $conn->query("UPDATE pengguna SET level = 'vip' WHERE username = '$username'");
                file_put_contents('log_cctv_mazzbot.txt', "✅ SUKSES: $username UPGRADE KE VIP (300k)\n", FILE_APPEND);
            } elseif ($nominal == 50000) {
                $conn->query("UPDATE pengguna SET level = 'ads' WHERE username = '$username'");
                file_put_contents('log_cctv_mazzbot.txt', "✅ SUKSES: $username UPGRADE KE ADS (50k)\n", FILE_APPEND);
            } else {
                file_put_contents('log_cctv_mazzbot.txt', "⚠️ WARNING: Nominal $nominal tidak dikenali untuk Upgrade!\n", FILE_APPEND);
            }
        } else {
            $conn->query("UPDATE pengguna SET saldo = saldo + $nominal WHERE username = '$username'");
            file_put_contents('log_cctv_mazzbot.txt', "✅ SUKSES: $username DEPOSIT SALDO ($nominal)\n", FILE_APPEND);
        }
        
        $conn->query("UPDATE riwayat_deposit SET status = 'PAID' WHERE merchant_ref = '$ref_id'");
        $conn->commit();
        echo "OK_INTERNAL"; exit;
    }
}
?>