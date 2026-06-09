<?php
// FILE: userbot/simpan_tg.php
$json = file_get_contents('php://input');
$data = json_decode($json, true);

if ($data) {
    // 1. SIMPAN KE DATABASE PESAN_CHAT (Fitur asli TG Abang)
    $db = new \mysqli("localhost", "sql_botautoposting_my_id", "917959c44275a8", "sql_botautoposting_my_id");
    
    if (!$db->connect_error) {
        date_default_timezone_set('Asia/Jakarta');
        $db->set_charset("utf8mb4");

        $waktu = date('Y-m-d H:i:s');
        $pesan_db = $db->real_escape_string($data['pesan']);
        $nama_db = $db->real_escape_string($data['nama_target']);
        $id_target_db = $db->real_escape_string($data['nomor_target']);
        $akun_pengirim_db = $db->real_escape_string($data['nomor_bot']);
        $pemilik_db = $db->real_escape_string($data['pemilik']);

        $sql = "INSERT INTO pesan_chat (pemilik, platform, akun_pengirim, id_target, nama_target, pesan, tipe_pesan, status_baca, waktu)
                VALUES ('$pemilik_db', 'userbot', '$akun_pengirim_db', '$id_target_db', '$nama_db', '$pesan_db', 'masuk', 'belum', '$waktu')";
        
        if($db->query($sql)) {
            $db->query("UPDATE pesan_chat SET nama_target = '$nama_db' WHERE id_target = '$id_target_db' AND platform = 'userbot' AND pemilik = '$pemilik_db'");
        }
        $db->close(); 
    }

    // 2. TERUSKAN DATA KE WEBHOOK LIVE CHAT KITA
    $ch = curl_init('http://127.0.0.1/webhook_chat.php');
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
    curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Host: botautoposting.my.id']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5); 
    curl_exec($ch);
    curl_close($ch);
}
?>