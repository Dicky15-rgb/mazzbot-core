<?php
// File ini bertugas sebagai jembatan antara tampilan UI dan mesin Node.js
header('Content-Type: text/plain');

$platform = isset($_POST['platform']) ? $_POST['platform'] : '';
$target   = isset($_POST['target']) ? trim($_POST['target']) : '';

// ==========================================================
// PENGATURAN NOMOR TUMBAL PUSAT (ADMIN)
// ==========================================================
$nomor_tumbal_wa = '6289674073931'; // Nomor WA tumbal MazzBot
$nomor_tumbal_tg = '85511707844';   // Nomor TG tumbal MazzBot
// ==========================================================

$sender = ($platform === 'wa') ? $nomor_tumbal_wa : $nomor_tumbal_tg;

if(empty($platform) || empty($target)) {
    die('INVALID');
}

// Tentukan ke mana permintaan harus dikirim
if ($platform === 'wa') {
    $port = 3000;
    $session_id = 'sesi_' . $sender; 
    $endpoint = '/check-number';
} else {
    $port = 3001;
    $nomor_bersih = str_replace(['+', ' '], '', $sender); 
    if (substr($nomor_bersih, 0, 1) == '0') { $nomor_bersih = '62' . substr($nomor_bersih, 1); }
    $session_id = 'sesi_' . $nomor_bersih; 
    $endpoint = '/check';
}

$url = "http://127.0.0.1:{$port}{$endpoint}";

$data = [
    'session_id' => $session_id,
    'number'     => $target
];

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curl_error = curl_error($ch);
curl_close($ch);

// Catat semua aktivitas ke log
$log_msg = "[" . date('Y-m-d H:i:s') . "] Target: $target | HTTP: $http_code | Response: " . ($response ?: $curl_error) . "\n";
file_put_contents('log_filter_error.txt', $log_msg, FILE_APPEND);

$res = json_decode($response, true);

// ==========================================================
// EVALUASI LOGIKA API (SANGAT KETAT)
// ==========================================================
$is_valid = false;

if ($res) {
    // Ambil data jika dibungkus dalam array 'data' (cth: {"status":"success", "data": {"exists": true}})
    $data_node = isset($res['data']) ? $res['data'] : $res;

    // 1. Cek parameter standar boolean dari API WhatsApp
    if (isset($data_node['registered']) && $data_node['registered'] == true) {
        $is_valid = true;
    } elseif (isset($data_node['exists']) && $data_node['exists'] == true) {
        $is_valid = true;
    } elseif (isset($data_node['isRegistered']) && $data_node['isRegistered'] == true) {
        $is_valid = true;
    } 
    // 2. Cek dari pesan teks jika API tidak membalas pakai boolean, melainkan string
    elseif (isset($res['message'])) {
        $msg = strtolower($res['message']);
        
        // Blokir otomatis jika ada kata penolakan (seperti offline, tidak, not)
        if (strpos($msg, 'tidak') === false && strpos($msg, 'not') === false && strpos($msg, 'offline') === false) {
            
            // Loloskan HANYA jika ada kata konfirmasi yang jelas
            if (strpos($msg, 'terdaftar') !== false || strpos($msg, 'registered') !== false || strpos($msg, 'valid') !== false) {
                $is_valid = true;
            }
        }
    }
}

// Output final
if ($is_valid) {
    echo "VALID";
} else {
    echo "INVALID";
}
?>