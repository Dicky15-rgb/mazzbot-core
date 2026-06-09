<?php
set_time_limit(0);
error_reporting(0); // Dimatikan agar log server tidak penuh

require 'koneksi.php';
date_default_timezone_set('Asia/Jakarta');
$sekarang = date('Y-m-d H:i:s');

$log_file = __DIR__ . '/log_cronbot.txt';
$catatan = "\n[$sekarang] CRON JALAN (SUPER HYBRID)\n";

$lokasi_sesi_wa = '/www/wwwroot/mazzbot.xyz/wa-api/sessions/';

// 1. AUTO-HEAL PREMAN: Hajar semua pesan yang nyangkut di status proses
$conn->query("UPDATE jadwal_post SET status = 'pending' WHERE LOWER(status) = 'proses' AND jadwal < DATE_SUB('$sekarang', INTERVAL 15 MINUTE)");

// 2. QUERY SAPU JAGAT: 
$sql = "SELECT * FROM jadwal_post WHERE LOWER(status) IN ('pending', 'tertunda', 'pending ', 'tertunda ') AND jadwal <= DATE_ADD('$sekarang', INTERVAL 5 MINUTE) LIMIT 100";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    $catatan .= "-> Ditemukan " . $result->num_rows . " antrean pesan.\n";
    file_put_contents($log_file, $catatan, FILE_APPEND);

    while ($row = $result->fetch_assoc()) {
        $pemilik = $row['pemilik'];
        $id_post = $row['id'];
        $campaign_id = isset($row['campaign_id']) ? $row['campaign_id'] : '';
        
        $mode_kirim = (strpos($campaign_id, 'WA_FAST_') !== false || strpos($campaign_id, 'TG_FAST_') !== false) ? 'fast' : 'normal';

        // LANGSUNG KUNCI BARIS INI
        $conn->query("UPDATE jadwal_post SET status = 'proses' WHERE id = $id_post");

        $pesan      = $row['pesan'];
        $url_gambar = trim($row['url_gambar']);
        $platform   = strtolower($row['platform']);
        $target_url = trim($row['target_url']); 
        $akun_pengirim = isset($row['akun_pengirim']) ? trim($row['akun_pengirim']) : '';
        
        $berhasil = false;
        $log_api = "Gagal: Terjadi kesalahan sistem sebelum API dieksekusi."; 
        $file_temp = "";

        // PROSES DOWNLOAD GAMBAR
        if (!empty($url_gambar)) {
            $dir_temp = __DIR__ . '/uploads/';
            if (!is_dir($dir_temp)) { @mkdir($dir_temp, 0775, true); }
            $file_temp = $dir_temp . 'push_' . time() . '_' . rand(100,999) . '.jpg';
            
            $fp = @fopen($file_temp, 'w+');
            if ($fp) {
                $ch_img = curl_init($url_gambar);
                curl_setopt($ch_img, CURLOPT_FILE, $fp);
                curl_setopt($ch_img, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch_img, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch_img, CURLOPT_TIMEOUT, 15);
                curl_exec($ch_img);
                $http_code_img = curl_getinfo($ch_img, CURLINFO_HTTP_CODE);
                curl_close($ch_img);
                fclose($fp);
                
                if ($http_code_img != 200 || filesize($file_temp) < 500) {
                    @unlink($file_temp);
                    $file_temp = ""; 
                }
            }
        }

        // ==========================================
        // 1. EKSEKUSI TELEGRAM BOT RESMI (API TOKEN)
        // ==========================================
        if ($platform == 'telegram' && strpos($akun_pengirim, ':') !== false) {
            $bot_token = $akun_pengirim;
            $parsed_target = $target_url;
            $chat_id = ''; $thread_id = '';
            
            if (preg_match('/t\.me\/c\/([0-9]+)\/([0-9]+)/i', $parsed_target, $matches)) {
                $chat_id = '-100' . $matches[1]; $thread_id = $matches[2];
            } elseif (preg_match('/t\.me\/c\/([0-9]+)/i', $parsed_target, $matches)) {
                $chat_id = '-100' . $matches[1];
            } elseif (preg_match('/t\.me\/(?!joinchat|c\/)([a-zA-Z0-9_]+)\/([0-9]+)/i', $parsed_target, $matches)) {
                $chat_id = '@' . $matches[1]; $thread_id = $matches[2];
            } elseif (preg_match('/t\.me\/(?!joinchat|c\/)([a-zA-Z0-9_]+)/i', $parsed_target, $matches)) {
                $chat_id = '@' . $matches[1];
            } elseif (preg_match('/^(-100[0-9]+)_([0-9]+)$/', $parsed_target, $matches)) {
                $chat_id = $matches[1]; $thread_id = $matches[2];
            } else {
                $chat_id = (is_numeric($parsed_target) || preg_match('/^[-]/', $parsed_target)) ? $parsed_target : ((strpos($parsed_target, '@') === 0) ? $parsed_target : '@' . $parsed_target);
            }

            $post_fields = [];
            if (!empty($file_temp)) {
                $post_fields = ['chat_id' => $chat_id, 'photo' => new CURLFile($file_temp)];
                if (!empty($thread_id)) { $post_fields['message_thread_id'] = $thread_id; }
                
                if (mb_strlen($pesan) > 1000) {
                    $ch_photo = curl_init("https://api.telegram.org/bot{$bot_token}/sendPhoto");
                    curl_setopt($ch_photo, CURLOPT_POST, 1); curl_setopt($ch_photo, CURLOPT_POSTFIELDS, $post_fields);
                    curl_setopt($ch_photo, CURLOPT_RETURNTRANSFER, true); curl_setopt($ch_photo, CURLOPT_SSL_VERIFYPEER, false);
                    curl_exec($ch_photo); curl_close($ch_photo);

                    $api_url = "https://api.telegram.org/bot{$bot_token}/sendMessage";
                    $post_fields = ['chat_id' => $chat_id, 'text' => $pesan, 'parse_mode' => 'HTML'];
                    if (!empty($thread_id)) { $post_fields['message_thread_id'] = $thread_id; }
                } else {
                    $api_url = "https://api.telegram.org/bot{$bot_token}/sendPhoto";
                    $post_fields['caption'] = $pesan; $post_fields['parse_mode'] = 'HTML';
                }
            } else {
                $api_url = "https://api.telegram.org/bot{$bot_token}/sendMessage";
                $post_fields = ['chat_id' => $chat_id, 'text' => $pesan, 'parse_mode' => 'HTML'];
                if (!empty($thread_id)) { $post_fields['message_thread_id'] = $thread_id; }
            }

            $ch = curl_init($api_url);
            curl_setopt($ch, CURLOPT_POST, 1); 
            curl_setopt($ch, CURLOPT_POSTFIELDS, $post_fields);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); 
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            
            $response = curl_exec($ch); 
            $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE); 
            $curl_err = curl_error($ch);
            curl_close($ch);

            if ($response === false) {
                $log_api = "Gagal Telegram Bot: Koneksi cURL Timeout (" . $curl_err . ")";
            } else {
                $resp_data = json_decode($response, true);
                if ($httpcode == 200 && isset($resp_data['ok']) && $resp_data['ok'] === true) { 
                    $berhasil = true; $log_api = "Sukses Kirim Telegram Bot Resmi";
                } else {
                    $tg_error = isset($resp_data['description']) ? $resp_data['description'] : "HTTP " . $httpcode;
                    $log_api = "Gagal Telegram Bot: " . $tg_error;
                }
            }
        }

        // ==========================================
        // 2. EKSEKUSI TELEGRAM USERBOT (NODE.JS PORT 3001)
        // ==========================================
        else if ($platform == 'telegram' || $platform == 'userbot') {
            
            // KUNCI PERBAIKAN: Hapus semua simbol (termasuk '+') dari nomor sebelum dikirim ke Node.js
            $akun_userbot_bersih = preg_replace('/[^0-9]/', '', $akun_pengirim);
            
            $ch = curl_init('http://127.0.0.1:3001/send');
            
            $tg_payload = [
                'session_id' => 'sesi_' . $akun_userbot_bersih, 
                'number' => $target_url,
                'message' => $pesan
            ];
            
            if (!empty($file_temp) && file_exists($file_temp)) { 
                $tg_payload['image_path'] = realpath($file_temp); 
            }

            curl_setopt($ch, CURLOPT_POST, 1); 
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($tg_payload));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); 
            curl_setopt($ch, CURLOPT_TIMEOUT, 70); 
            
            $response = curl_exec($ch);
            $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curl_err = curl_error($ch);
            curl_close($ch);

            if ($response !== false) {
                $resp_data = json_decode($response, true);
                if ($httpcode == 200 && isset($resp_data['status']) && ($resp_data['status'] === 'success' || $resp_data['status'] === true)) { 
                    $berhasil = true; 
                    $log_api = "Sukses Kirim Telegram Userbot";
                } else {
                    $log_api = "Gagal TG Userbot: " . ($resp_data['error'] ?? $resp_data['message'] ?? "Sesi Offline/Ditendang");
                }
            } else {
                $log_api = "Gagal Sistem: Mesin Telegram Node.js Port 3001 Mati/Timeout (" . $curl_err . ")";
            }
        }

        // ==========================================
        // 3. EKSEKUSI WA CLOUD API (OFFICIAL META)
        // ==========================================
        else if ($platform == 'whatsapp_cloud') {
            $q_cloud = $conn->query("SELECT cloud_token, cloud_id FROM akun_koneksi WHERE nomor_akun = '$akun_pengirim' AND platform = 'whatsapp_cloud' LIMIT 1");
            
            if ($q_cloud && $q_cloud->num_rows > 0) {
                $d_cloud = $q_cloud->fetch_assoc();
                $token_cloud = $d_cloud['cloud_token'];
                $phone_id_cloud = $d_cloud['cloud_id'];
                $nomor_tujuan = preg_replace('/[^0-9]/', '', $target_url);
                
                $payload_cloud = [
                    "messaging_product" => "whatsapp",
                    "recipient_type" => "individual",
                    "to" => $nomor_tujuan,
                    "type" => "text",
                    "text" => ["preview_url" => false, "body" => $pesan]
                ];

                if (!empty($url_gambar)) {
                    $payload_cloud['type'] = 'image';
                    $payload_cloud['image'] = ['link' => $url_gambar, 'caption' => $pesan];
                    unset($payload_cloud['text']);
                }

                $ch = curl_init("https://graph.facebook.com/v18.0/$phone_id_cloud/messages");
                curl_setopt($ch, CURLOPT_POST, 1);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload_cloud));
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Authorization: Bearer ' . $token_cloud,
                    'Content-Type: application/json'
                ]);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 30);

                $response = curl_exec($ch); 
                $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE); 
                $curl_err = curl_error($ch);
                curl_close($ch);

                if ($response === false) {
                    $log_api = "Gagal WA Cloud: Masalah Koneksi cURL (" . $curl_err . ")";
                } else {
                    $resp_data = json_decode($response, true);
                    if ($httpcode == 200 && isset($resp_data['messages'])) {
                        $berhasil = true; $log_api = "Sukses WA Cloud (Official)";
                    } else {
                        $err_msg = $resp_data['error']['message'] ?? "Token/ID Kadaluarsa atau diblokir";
                        $log_api = "Gagal WA Cloud: " . $err_msg;
                    }
                }
            } else {
                $log_api = "Gagal WA Cloud: Akun atau Token API Tidak Ditemukan.";
            }
        }

        // ==========================================
        // 4. EKSEKUSI WHATSAPP NODE.JS (BAILEYS / PORT 3000)
        // ==========================================
        else if ($platform == 'whatsapp') {
            $nomor_tujuan = preg_replace('/[^0-9]/', '', $target_url); 
            $identifier_sesi = !empty($akun_pengirim) ? $akun_pengirim : $pemilik;
            $nama_folder_sesi = 'sesi_' . $identifier_sesi;
            
            $wa_payload = ['session_id' => $nama_folder_sesi, 'number' => $nomor_tujuan, 'message' => $pesan, 'mode' => $mode_kirim];
            if (!empty($url_gambar)) { $wa_payload['media'] = $url_gambar; }

            $ch = curl_init('http://127.0.0.1:3000/send');
            curl_setopt($ch, CURLOPT_POST, 1); 
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($wa_payload));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); 
            curl_setopt($ch, CURLOPT_TIMEOUT, 40); 
            
            $response = curl_exec($ch);
            $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curl_err = curl_error($ch);
            curl_close($ch);

            if ($response !== false) {
                $resp_data = json_decode($response, true);
                if ($httpcode == 200 && isset($resp_data['status']) && ($resp_data['status'] === 'success' || $resp_data['status'] === true)) { 
                    if(isset($resp_data['message']) && (strpos(strtolower($resp_data['message']), 'not connected') !== false || strpos(strtolower($resp_data['message']), 'timeout') !== false)) {
                        $log_api = "Gagal WA: Mesin Offline/Disconnect. Harap scan ulang QR.";
                    } else {
                        $berhasil = true; $log_api = "Sukses Kirim WA";
                    }
                } else {
                    $log_api = "Gagal WA: " . ($resp_data['error'] ?? $resp_data['message'] ?? "Sesi Offline/Timeout");
                }
            } else {
                $log_api = "Gagal Sistem: Mesin Node.js Port 3000 Mati/Timeout (" . $curl_err . ")";
            }
        }

        // ==========================================
        // SINKRONISASI DATABASE & SIMPAN LOG AKHIR
        // ==========================================
        if ($berhasil) {
            $id_target_sync = preg_replace('/[^0-9]/', '', $target_url);
            if(empty($id_target_sync)) { $id_target_sync = $target_url; }
            $nama_target_sync = $id_target_sync; 
            $akun_pengirim_sync = ($platform == 'telegram') ? 'Bot Resmi' : $akun_pengirim;

            $pesan_db_sync = $conn->real_escape_string($pesan);
            if (!empty($url_gambar)) { $pesan_db_sync = "📷 [Broadcast Gambar]\n" . $pesan_db_sync; }

            $sql_sync = "INSERT INTO pesan_chat (pemilik, platform, akun_pengirim, id_target, nama_target, pesan, tipe_pesan, status_baca, waktu) 
                         VALUES ('$pemilik', '$platform', '$akun_pengirim_sync', '$id_target_sync', '$nama_target_sync', '$pesan_db_sync', 'keluar', 'sudah', '$sekarang')";
            $conn->query($sql_sync);
        }

        if (!empty($file_temp) && file_exists($file_temp)) { @unlink($file_temp); }
        
        $status_akhir = $berhasil ? 'sukses' : 'gagal';
        
        $log_api_safe = $conn->real_escape_string($log_api);
        $conn->query("UPDATE jadwal_post SET status = '$status_akhir', log_eksekusi = '$log_api_safe' WHERE id = $id_post");

        $catatan_hasil = "[ID: $id_post] $platform -> Respons API: $log_api | Keputusan DB: $status_akhir\n";
        file_put_contents($log_file, $catatan_hasil, FILE_APPEND);

        // ========================================================
        // FITUR SULTAN: JEDA WAKTU AMAN (ANTI BANNED)
        // ========================================================
        if ($platform == 'whatsapp') {
            if ($mode_kirim === 'fast') { sleep(3); } else { sleep(5); }
        } elseif ($platform == 'telegram' || $platform == 'userbot') {
            sleep(1); 
        }
    }

    echo "Sistem Cron selesai memproses antrean secara berurutan.";
} else {
    echo "Tidak ada antrean saat ini.";
}
?>
