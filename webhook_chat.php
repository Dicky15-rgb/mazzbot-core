<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/koneksi.php'; 

$log_file = __DIR__ . '/webhook_debug.txt';

try {
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);

    if ($data) {
        $nomor_bot    = isset($data['nomor_bot']) ? $conn->real_escape_string($data['nomor_bot']) : '';
        $nomor_target = isset($data['nomor_target']) ? $conn->real_escape_string($data['nomor_target']) : '';
        $nama_target  = isset($data['nama_target']) ? $conn->real_escape_string($data['nama_target']) : $nomor_target;
        $pesan        = isset($data['pesan']) ? $conn->real_escape_string($data['pesan']) : '';
        $media        = isset($data['media']) ? $data['media'] : '';
        $platform     = isset($data['platform']) ? strtolower($conn->real_escape_string($data['platform'])) : 'wa';
        
        if ($platform === 'tg') $platform = 'telegram';

        if ($nomor_bot !== '' && $nomor_target !== '') {
            $media_url = str_replace('../', '', $media);
            $pesan_db = ($media_url !== '') ? "[IMG]" . $media_url . "[/IMG]" . $pesan : $pesan;

            $nomor_bot_0 = '0' . substr($nomor_bot, 2); 
            $nomor_bot_plus = '+' . $nomor_bot; 
            
            $nama_pemilik = '';
            
            // 1. Cek kepemilikan di tabel WA
            $q_wa = $conn->query("SELECT pemilik FROM akun_koneksi WHERE nomor_akun = '$nomor_bot' OR nomor_akun = '$nomor_bot_0' LIMIT 1");
            if ($q_wa && $q_wa->num_rows > 0) {
                $nama_pemilik = $q_wa->fetch_assoc()['pemilik'];
            }
            
            // 2. Cek kepemilikan di tabel Telegram jika WA kosong
            if ($nama_pemilik === '') {
                $q_tg = $conn->query("SELECT pemilik FROM userbot_sessions WHERE nomor_hp = '$nomor_bot' OR nomor_hp = '$nomor_bot_plus' OR nomor_hp = '$nomor_bot_0' LIMIT 1");
                if ($q_tg && $q_tg->num_rows > 0) {
                    $nama_pemilik = $q_tg->fetch_assoc()['pemilik'];
                }
            }

            // 3. Fallback Admin
            if ($nama_pemilik === '') {
                $nama_pemilik = 'MazzDQ';
            }

            if ($nama_pemilik !== '') {
                $id_user = 1; 
                $role_pemilik = 'user'; // Default Role
                
                // PERBAIKAN: Tarik role (pangkat) dari database!
                $cek_id = $conn->query("SELECT id, role FROM pengguna WHERE username = '$nama_pemilik' LIMIT 1");
                if ($cek_id && $cek_id->num_rows > 0) {
                    $dt_user = $cek_id->fetch_assoc();
                    $id_user = $dt_user['id'];
                    $role_pemilik = strtolower($dt_user['role']);
                }

                $sql = "INSERT INTO live_chat (id_user, nomor_penerima, nomor_pengirim, pesan, platform, waktu) 
                        VALUES ('$id_user', '$nomor_bot', '$nomor_target', '$pesan_db', '$platform', NOW())";
                $conn->query($sql);

                // Eksekusi Pusher ke Live Chat UI
                $options = array('cluster' => 'ap1', 'useTLS' => true);
                $pusher = new Pusher\Pusher('3cf39538c2613318284b', '5aa689fc893b88a9b919', '2146655', $options);
                $push_data = [
                    'tipe' => 'masuk', 'pengirim' => $nomor_target, 'nama' => htmlspecialchars($nama_target), 
                    'tujuan' => $nomor_bot, 'pesan' => $pesan_db, 'platform' => strtoupper($platform), 'waktu' => date('H:i')
                ];
                $pusher->trigger('live-chat-user-' . $id_user, 'pesan-baru', $push_data);

                // =========================================================================
                // PERBAIKAN FATAL: BOT AI MAKE.COM HANYA BERJALAN JIKA ROLE = ADMIN
                // =========================================================================
                if ($role_pemilik === 'admin') {
                    $q_status = $conn->query("SELECT nilai FROM pengaturan_global WHERE kunci = 'status_admin' LIMIT 1");
                    
                    if ($q_status && $q_status->num_rows > 0) {
                        $status_saat_ini = strtolower(trim($q_status->fetch_assoc()['nilai']));
                        
                        // Jika saklar dalam posisi BOT MODE (offline)
                        if ($status_saat_ini == 'offline') {
                            
                            $make_webhook_url = "https://hook.us2.make.com/8ji8o0tkvrj8jvy6d17jdujsavkt2rwn"; 

                            $data_make = [
                                "pesan_pelanggan" => $pesan,
                                "nomor_target" => $nomor_target,
                                "platform" => $platform
                            ];
                            
                            $ch_make = curl_init($make_webhook_url);
                            curl_setopt($ch_make, CURLOPT_RETURNTRANSFER, true);
                            curl_setopt($ch_make, CURLOPT_POST, true);
                            curl_setopt($ch_make, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                            curl_setopt($ch_make, CURLOPT_POSTFIELDS, json_encode($data_make));
                            curl_setopt($ch_make, CURLOPT_TIMEOUT, 20); 
                            curl_setopt($ch_make, CURLOPT_SSL_VERIFYPEER, false);
                            
                            $response_make = curl_exec($ch_make);
                            curl_close($ch_make);
                            
                            $pesan_balasan = "";

                            if ($response_make) {
                                $hasil_make = json_decode($response_make, true);
                                if (isset($hasil_make['reply'])) {
                                    $pesan_balasan = "🤖 " . trim($hasil_make['reply']);
                                } else {
                                    $pesan_balasan = "🤖 " . trim(strip_tags($response_make));
                                }
                            }
                            
                            if (!empty($pesan_balasan) && $pesan_balasan !== '🤖 Accepted') {
                                $pesan_db_sync = $conn->real_escape_string($pesan_balasan);
                                
                                if ($platform == 'whatsapp' || $platform == 'wa') {
                                    $wa_payload = ['session_id' => 'sesi_' . $nomor_bot, 'number' => $nomor_target, 'message' => $pesan_balasan, 'mode' => 'fast'];
                                    $ch = curl_init('http://127.0.0.1:3000/send');
                                    curl_setopt($ch, CURLOPT_POST, 1);
                                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($wa_payload));
                                    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                                    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
                                    curl_exec($ch); curl_close($ch);

                                    $conn->query("INSERT INTO live_chat (id_user, nomor_penerima, nomor_pengirim, pesan, platform, waktu) VALUES ('$id_user', '$nomor_target', '$nomor_bot', '$pesan_db_sync', '$platform', NOW())");
                                    
                                } else if ($platform == 'telegram' || $platform == 'tg') {
                                    $tg_payload = ['session_id' => 'sesi_' . str_replace('+', '', $nomor_bot), 'number' => $nomor_target, 'message' => $pesan_balasan];
                                    $ch = curl_init('http://127.0.0.1:3001/send');
                                    curl_setopt($ch, CURLOPT_POST, 1);
                                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($tg_payload));
                                    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                                    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
                                    curl_exec($ch); curl_close($ch);

                                    $conn->query("INSERT INTO live_chat (id_user, nomor_penerima, nomor_pengirim, pesan, platform, waktu) VALUES ('$id_user', '$nomor_target', '$nomor_bot', '$pesan_db_sync', '$platform', NOW())");
                                }
                            }
                        }
                    }
                }
                echo "Sukses";
            }
        }
    }
} catch (\Throwable $th) {
    file_put_contents($log_file, date('H:i:s') . " Error: " . $th->getMessage() . "\n", FILE_APPEND);
}
?>