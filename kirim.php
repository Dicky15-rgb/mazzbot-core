<?php
// Matikan error reporting agar peringatan PHP tidak merusak respon AJAX
error_reporting(0);
session_start();

require __DIR__ . '/vendor/autoload.php';
require 'koneksi.php'; 

if (!isset($_SESSION['log_masuk']) || empty($_SESSION['username'])) { 
    die("Gagal: Akses Ditolak"); 
}

$username_aktif = $_SESSION['username'];

$id_user = 1; 
$cek_user = $conn->query("SELECT id FROM pengguna WHERE username = '$username_aktif' LIMIT 1");
if ($cek_user && $cek_user->num_rows > 0) {
    $row_user = $cek_user->fetch_assoc();
    $id_user = $row_user['id'];
}

$nomor_tujuan = isset($_POST['tujuan']) ? trim(strip_tags($_POST['tujuan'])) : '';
$pesan        = isset($_POST['pesan']) ? trim(strip_tags($_POST['pesan'])) : '';

$path_db_gambar = '';
$path_absolute_nodejs = ''; 

if(isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0){
    $dir = __DIR__ . '/uploads/chat/';
    if (!file_exists($dir)) { @mkdir($dir, 0777, true); } 
    $ext = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
    $filename = 'out_' . time() . '_' . rand(100,999) . '.' . $ext;
    $filepath = $dir . $filename; 
    if(move_uploaded_file($_FILES['gambar']['tmp_name'], $filepath)){
        $path_absolute_nodejs = $filepath; 
        $path_db_gambar = 'uploads/chat/' . $filename; 
    }
}

if(($pesan !== '' || $path_db_gambar !== '') && $nomor_tujuan !== '') {
    $pesan_aman = $conn->real_escape_string($pesan);
    $tujuan_aman = $conn->real_escape_string($nomor_tujuan);

    $platform_target = 'wa'; 
    $bot_pengirim = ''; 
    
    // 1. CARI BOT PENGIRIM DARI HISTORI YANG BENAR
    $cek_chat = $conn->query("SELECT platform, nomor_penerima, nomor_pengirim FROM live_chat WHERE (nomor_pengirim = '$tujuan_aman' OR nomor_penerima = '$tujuan_aman') AND id_user = '$id_user' ORDER BY id DESC LIMIT 1");
    
    if ($cek_chat && $cek_chat->num_rows > 0) {
        $res_p = $cek_chat->fetch_assoc();
        $platform_target = strtolower($res_p['platform']);
        
        if ($res_p['nomor_pengirim'] == $tujuan_aman) {
            $bot_pengirim = $res_p['nomor_penerima'];
        } else {
            $bot_pengirim = $res_p['nomor_pengirim'];
        }
    }

    // 2. BACKUP: JIKA NAMA BOT 'Anda' ATAU KOSONG, TARIK OTOMATIS DARI DB AKUN
    if(empty($bot_pengirim) || $bot_pengirim == 'Anda' || $bot_pengirim == 'MazzBot' || $bot_pengirim == 'Bot') {
        $q_fallback = $conn->query("SELECT nomor_akun FROM akun_koneksi WHERE pemilik = '$username_aktif' LIMIT 1");
        if ($q_fallback && $q_fallback->num_rows > 0) {
            $bot_pengirim = $q_fallback->fetch_assoc()['nomor_akun'];
        } else {
            $bot_pengirim = '628000000000'; // Default gagal
        }
    }

    if ($platform_target == 'tg') { $platform_target = 'telegram'; }
    $port_api = ($platform_target == 'telegram') ? 3001 : 3000;

    $pesan_db = $pesan_aman;
    if ($path_db_gambar !== '') {
        $pesan_db = "[IMG]" . $path_db_gambar . "[/IMG]<br>" . $pesan_aman;
    }
    
    // 3. SIMPAN KE DATABASE
    $waktu_sekarang = date('Y-m-d H:i:s');
    $sql = "INSERT INTO live_chat (id_user, nomor_penerima, nomor_pengirim, pesan, platform, waktu) 
            VALUES ('$id_user', '$tujuan_aman', '$bot_pengirim', '$pesan_db', '$platform_target', '$waktu_sekarang')";
    $conn->query($sql);

    // 4. MENCEGAH PUSHER GAGAL
    try {
        $options = array('cluster' => 'ap1', 'useTLS' => true);
        $pusher = new Pusher\Pusher('3cf39538c2613318284b', '5aa689fc893b88a9b919', '2146655', $options);
        
        $pesan_pusher = htmlspecialchars($pesan);
        if ($path_db_gambar !== '') {
            $img_tag = "<img src=\"$path_db_gambar\" class=\"img-clean\" style=\"max-width:220px; border-radius:12px; display:block; margin-bottom:8px;\">";
            $pesan_pusher = $img_tag . $pesan_pusher;
        }
        $push_data = ['tipe' => 'keluar', 'tujuan' => $tujuan_aman, 'pesan' => $pesan_pusher, 'waktu' => date('H:i')];
        $pusher->trigger('live-chat-user-' . $id_user, 'pesan-baru', $push_data);
    } catch(Exception $e) {}

    // 5. EKSEKUSI PENGIRIMAN KE NODE.JS (DENGAN TANGKAPAN ERROR)
    if(!empty($bot_pengirim) && $bot_pengirim != '628000000000') {
        $nomor_sesi = $bot_pengirim;
        if (substr($nomor_sesi, 0, 1) == '0') { $nomor_sesi = '62' . substr($nomor_sesi, 1); }
        $nomor_sesi = str_replace('+', '', $nomor_sesi);

        $url = "http://127.0.0.1:" . $port_api . "/send";
        
        $data_kirim = [
            'session_id' => 'sesi_' . $nomor_sesi,
            'number'     => $nomor_tujuan,
            'message'    => $pesan,
            'image_path' => $path_absolute_nodejs,
            'mode'       => 'fast'
        ];
        
        $payload_json = json_encode($data_kirim);
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload_json);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15); 
        
        // Eksekusi CURL
        $response = curl_exec($ch);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        // Cek Respon Asli dari Node.js (PM2 api-mazzbot-baru)
        if ($httpcode == 200) {
            echo "Sukses";
        } else {
            $res_json = json_decode($response, true);
            $msg_err = isset($res_json['message']) ? $res_json['message'] : 'Gagal menembus Node.js';
            echo "Gagal: " . $msg_err . " (Dari Sesi Bot: " . $nomor_sesi . ")";
        }
    } else {
        echo "Gagal: Sesi Bot pengirim tidak ditemukan di database."; 
    }
}
$conn->close();
?>