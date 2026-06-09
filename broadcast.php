<?php 
// WAJIB: Agar PHP tidak memutus koneksi
set_time_limit(0); 
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require 'koneksi.php';
date_default_timezone_set('Asia/Jakarta');

if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }

$user = $_SESSION['username'];
$query_akses = $conn->query("SELECT role, level FROM pengguna WHERE username = '$user'"); 
if ($query_akses && $query_akses->num_rows > 0) {
    $data_user = $query_akses->fetch_assoc();
    $role_akun = strtolower($data_user['role']);   
    $level_akun = strtolower($data_user['level']); 
} else {
    $role_akun = 'member';
    $level_akun = 'free';
}

include 'header.php'; include 'sidebar.php';
$notif = '';

$cek_userbot = $conn->query("SELECT nomor_hp FROM userbot_sessions WHERE pemilik = '$user' AND status_login = 'aktif'");
$userbot_aktif = ($cek_userbot && $cek_userbot->num_rows > 0) ? true : false;
$list_userbot = [];
if($userbot_aktif) {
    while($row = $cek_userbot->fetch_assoc()) {
        $list_userbot[] = $row['nomor_hp'];
    }
}

// SUDAH DIUBAH KE DOMAIN BARU MAZZBOT.XYZ
$lokasi_sesi_wa = '/www/wwwroot/mazzbot.xyz/wa-api/sessions/'; 

if (isset($_POST['kirim_broadcast'])) {
    try {
        $pesan = isset($_POST['pesan']) ? $conn->real_escape_string($_POST['pesan']) : '';
        $jalur = isset($_POST['jalur_kirim']) ? $conn->real_escape_string($_POST['jalur_kirim']) : 'telegram'; 
        $durasi_hari = isset($_POST['durasi_hari']) ? (int)$_POST['durasi_hari'] : 1;
        $target_mentah = isset($_POST['target_manual']) ? $_POST['target_manual'] : '';
        $akun_pengirim = isset($_POST['akun_pengirim']) ? $conn->real_escape_string($_POST['akun_pengirim']) : '';
        
        $limit_kirim = isset($_POST['limit_kirim']) ? (int)$_POST['limit_kirim'] : 1;
        $campaign_id = 'TG_' . uniqid();
        
        if ($durasi_hari < 1) { $durasi_hari = 1; }

        // LOGIKA UPLOAD MEDIA
        $url_media = '';
        if (isset($_FILES['file_media']) && $_FILES['file_media']['error'] == 0) {
            $target_dir = "uploads/campaigns/";
            if (!is_dir($target_dir)) { mkdir($target_dir, 0775, true); }
            $ext = strtolower(pathinfo($_FILES['file_media']['name'], PATHINFO_EXTENSION));
            $nama_baru = "TG_" . strtoupper($user) . "_" . time() . "_" . rand(100,999) . "." . $ext;
            
            if (move_uploaded_file($_FILES['file_media']['tmp_name'], $target_dir . $nama_baru)) {
                $protokol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
                $url_media = $protokol . $_SERVER['HTTP_HOST'] . "/" . $target_dir . $nama_baru;
            }
        } else {
            $url_media = isset($_POST['url_gambar']) ? $conn->real_escape_string(trim($_POST['url_gambar'])) : '';
        }

        if ($jalur == 'userbot' && $level_akun == 'free' && $role_akun != 'admin') {
            $notif = "<div class='alert alert-danger fw-bold' style='background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 12px;'><i class='fa-solid fa-lock me-2'></i> GAGAL: Fitur Nomor Pribadi (Userbot) khusus untuk member PRO / VIP!</div>";
        } elseif ($jalur == 'userbot' && empty($akun_pengirim)) {
            $notif = "<div class='alert alert-danger fw-bold' style='background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 12px;'><i class='fa-solid fa-triangle-exclamation me-2'></i> GAGAL: Anda harus memilih Akun Telegram Pengirim!</div>";
        } elseif ($jalur == 'userbot' && !$userbot_aktif) {
            $notif = "<div class='alert alert-danger fw-bold' style='background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 12px;'><i class='fa-solid fa-triangle-exclamation me-2'></i> GAGAL: Akun Userbot Anda belum aktif!</div>";
        } else {
            $list_target = explode("\n", str_replace("\r", "", $target_mentah));
            $list_target = array_unique(array_filter(array_map('trim', $list_target))); 

            if (count($list_target) > 0) {
                $jumlah_antrean = 0;
                $waktu_sekarang = time() + 10; 
                
                // =========================================================================
                // FITUR SULTAN: PENENTUAN KECEPATAN (MODE FAST & SAFE)
                // =========================================================================
                $kecepatan_kirim = isset($_POST['kecepatan_kirim']) ? $_POST['kecepatan_kirim'] : 'safe';
                if ($kecepatan_kirim == 'fast') {
                    $jeda_antar_target = 20; // 20 Detik (Mode Premium)
                } else {
                    $jeda_antar_target = 300; // 5 Menit (Mode Siluman)
                }
                // =========================================================================

                // =========================================================================
                // PERBAIKAN: SISTEM BULK INSERT AGAR SIMPAN SECEPAT KILAT & ANTI TIMEOUT
                // =========================================================================
                $query_values = []; // Array untuk menampung data sementara

                for ($hari = 0; $hari < $durasi_hari; $hari++) {
                    $tambahan_waktu_hari = $hari * 86400; 
                    $urutan_target = 0; 

                    foreach ($list_target as $target) {
                        $target_clean = $conn->real_escape_string($target);
                        $jeda_target_ini = $urutan_target * $jeda_antar_target;
                        
                        for ($k = 0; $k < $limit_kirim; $k++) {
                            $jeda_dalam_sehari = $k * 14400; 
                            $waktu_kirim = date('Y-m-d H:i:s', $waktu_sekarang + $tambahan_waktu_hari + $jeda_target_ini + $jeda_dalam_sehari);
                            
                            // 1. Tampung values ke dalam array, JANGAN langsung di-query ke database
                            $query_values[] = "('$pesan', '$url_media', '$waktu_kirim', '$jalur', '$target_clean', 'pending', '$user', '$akun_pengirim', '$campaign_id', '$limit_kirim')";
                            $jumlah_antrean++;

                            // 2. Eksekusi borongan tiap 500 baris agar tidak Overload
                            if (count($query_values) >= 500) {
                                $sql_insert = "INSERT INTO jadwal_post (pesan, url_gambar, jadwal, platform, target_url, status, pemilik, akun_pengirim, campaign_id, limit_kirim) VALUES " . implode(", ", $query_values);
                                $conn->query($sql_insert);
                                $query_values = []; // Kosongkan array setelah berhasil di-insert
                            }
                        }
                        $urutan_target++;
                    }
                }
                
                // 3. Insert sisa antrean yang jumlahnya kurang dari 500 (sisa pembagian)
                if (count($query_values) > 0) {
                    $sql_insert = "INSERT INTO jadwal_post (pesan, url_gambar, jadwal, platform, target_url, status, pemilik, akun_pengirim, campaign_id, limit_kirim) VALUES " . implode(", ", $query_values);
                    $conn->query($sql_insert);
                }
                // =========================================================================
                
                $nama_jalur = ($jalur == 'userbot') ? 'Userbot' : 'Bot Resmi';
                
                $ip_user = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
                $total_target = count($list_target);
                $conn->query("INSERT INTO log_aktivitas (username, aksi, detail, ip_address) VALUES ('$user', 'Broadcast Telegram', 'Menjadwalkan $jumlah_antrean pesan via $nama_jalur ke $total_target target selama $durasi_hari hari', '$ip_user')");

                // =========================================================================
                // TRIGGER CRON INSTAN (TRUE ASYNC FIRE & FORGET)
                // =========================================================================
                $host_sekarang = $_SERVER['HTTP_HOST'];
                $fp = @fsockopen('127.0.0.1', 80, $errno, $errstr, 1);
                if ($fp) {
                    $out = "GET /cronbot.php HTTP/1.1\r\n";
                    $out .= "Host: $host_sekarang\r\n";
                    $out .= "Connection: Close\r\n\r\n";
                    fwrite($fp, $out);
                    fclose($fp);
                }
                // =========================================================================

                echo "<script>
                    alert('🚀 KAMPANYE AKTIF! $jumlah_antrean pesan masuk antrean. Sistem Telegram mengeksekusi seketika!');
                    window.location.href='riwayat.php';
                </script>";
                exit;
            } else {
                $notif = "<div class='alert alert-danger fw-bold' style='background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 12px;'><i class='fa-solid fa-triangle-exclamation me-2'></i> Daftar target tidak boleh kosong!</div>";
            }
        }
    } catch (Throwable $e) {
        $notif = "<div class='alert alert-danger fw-bold' style='background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 12px;'><i class='fa-solid fa-triangle-exclamation me-2'></i> SISTEM MENCEGAH ERROR: " . $e->getMessage() . "</div>";
    }
}

$is_free = ($level_akun == 'free' && $role_akun != 'admin');
$disable_userbot = ($is_free || !$userbot_aktif);
?>

<style>
    /* =======================================================
       ANIMASI SULTAN & UI GLASSMORPHISM
       ======================================================= */
    @keyframes slideUpFade { 
        from { opacity: 0; transform: translateY(40px) scale(0.98); } 
        to { opacity: 1; transform: translateY(0) scale(1); } 
    }
    @keyframes floatElement { 
        0% { transform: translateY(0px); } 
        50% { transform: translateY(-8px); } 
        100% { transform: translateY(0px); } 
    }
    @keyframes pulseGlow {
        0% { box-shadow: 0 0 15px rgba(0, 242, 254, 0.4); }
        50% { box-shadow: 0 0 30px rgba(0, 242, 254, 0.8); }
        100% { box-shadow: 0 0 15px rgba(0, 242, 254, 0.4); }
    }
    
    .animate-slide-up { animation: slideUpFade 0.7s cubic-bezier(0.16, 1, 0.3, 1) forwards; opacity: 0; }
    .delay-1 { animation-delay: 0.1s; }
    .delay-2 { animation-delay: 0.2s; }
    
    .floating-icon { animation: floatElement 4s ease-in-out infinite; }
    
    .glass-card-premium { background: rgba(10, 15, 25, 0.5); backdrop-filter: blur(25px); border: 1px solid rgba(255, 255, 255, 0.05); border-radius: 28px; padding: 35px; box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5), inset 0 1px 0 rgba(255,255,255,0.02); transition: 0.4s;}
    
    .input-sultan { background: rgba(0, 0, 0, 0.4) !important; border: 1px solid rgba(255, 255, 255, 0.06) !important; color: #fff !important; border-radius: 16px; padding: 16px 20px; transition: 0.3s; font-family: 'Inter', sans-serif;}
    .input-sultan:focus { border-color: #00f2fe !important; box-shadow: inset 0 0 10px rgba(0,0,0,0.6), 0 0 20px rgba(0, 242, 254, 0.2) !important; background: rgba(0, 0, 0, 0.6) !important; outline: none; }
    
    .section-title { font-size: 0.95rem; letter-spacing: 1.5px; color: #cbd5e1; text-transform: uppercase; margin-bottom: 20px; font-weight: 800; display: flex; align-items: center; gap: 10px;}
    
    .btn-sultan { background: linear-gradient(135deg, #00f2fe 0%, #4facfe 100%); color: #fff; font-weight: 800; border: none; border-radius: 18px; padding: 20px; transition: all 0.3s ease; letter-spacing: 1px; font-size: 1.1rem; box-shadow: 0 10px 30px rgba(0,242,254,0.3); position: relative; overflow: hidden; animation: pulseGlow 3s infinite;}
    .btn-sultan:hover { transform: translateY(-5px); box-shadow: 0 15px 40px rgba(0, 242, 254, 0.6); color: #fff; }
    
    /* Tombol Pilihan Radio Telegram */
    .radio-card { background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.05); border-radius: 14px; padding: 15px; cursor: pointer; transition: 0.3s; display: flex; align-items: center; }
    .radio-card:hover { background: rgba(0,242,254,0.05); border-color: rgba(0,242,254,0.3); }
    input[type="radio"]:checked + .radio-card { background: rgba(0,242,254,0.1); border-color: #00f2fe; box-shadow: 0 0 15px rgba(0,242,254,0.2); }

    .btn-import { background: rgba(13, 202, 240, 0.1); color: #0dcaf0; border: 1px solid rgba(13, 202, 240, 0.3); transition: 0.3s; padding: 6px 18px; border-radius: 20px; font-size: 0.8rem; font-weight: 800; cursor: pointer; display: flex; align-items: center; gap: 6px;}
    .btn-import:hover { background: #0dcaf0; color: #000; box-shadow: 0 0 20px rgba(13, 202, 240, 0.5); transform: translateY(-2px); }
    
    /* Tombol Baru untuk Tarik Grup */
    .btn-tarik-grup { background: rgba(16, 185, 129, 0.1); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.3); transition: 0.3s; padding: 6px 18px; border-radius: 20px; font-size: 0.8rem; font-weight: 800; cursor: pointer; display: flex; align-items: center; gap: 6px;}
    .btn-tarik-grup:hover { background: #10b981; color: #000; box-shadow: 0 0 20px rgba(16, 185, 129, 0.5); transform: translateY(-2px); }
</style>

<div class="main-wrapper" style="padding-bottom: 50px;">
    
    <div class="mb-5 animate-slide-up d-flex align-items-center gap-3">
        <div class="floating-icon" style="width: 60px; height: 60px; border-radius: 16px; background: linear-gradient(135deg, rgba(0,242,254,0.2), rgba(0,242,254,0.05)); border: 1px solid rgba(0,242,254,0.4); display: flex; align-items: center; justify-content: center; box-shadow: 0 0 20px rgba(0,242,254,0.2);">
            <i class="fa-brands fa-telegram fa-2x" style="color: #00f2fe;"></i>
        </div>
        <div>
            <h2 class="fw-bold text-white mb-1" style="letter-spacing: -1px;">Telegram <span style="color: #00f2fe;">Campaign</span></h2>
            <p class="text-dim mb-0" style="font-size: 1.05rem;">Kirim promosi otomatis massal berhari-hari via Bot Resmi atau Userbot.</p>
        </div>
    </div>

    <div class="glass-card-premium animate-slide-up delay-1 mb-4" style="padding: 25px; border-left: 4px solid #f59e0b;">
        <div class="d-flex align-items-start">
            <div style="width: 45px; height: 45px; border-radius: 12px; background: rgba(245, 158, 11, 0.15); display: flex; align-items: center; justify-content: center; margin-right: 15px; flex-shrink: 0; border: 1px solid rgba(245, 158, 11, 0.3);">
                <i class="fa-solid fa-shield-halved text-warning fs-5"></i>
            </div>
            <div>
                <h6 class="mb-1 fw-bold text-warning" style="letter-spacing: 0.5px;">Panduan Keamanan Anti-Banned</h6>
                <p class="text-dim small mb-0" style="line-height: 1.6;">
                    Gunakan <b>Mode Fast</b> hanya jika akun Anda sudah berlangganan Premium. Untuk nomor biasa, sangat disarankan menggunakan <b>Mode Safe</b> (Jeda 5 menit) untuk menghindari limit PEER_FLOOD dari Telegram.
                </p>
            </div>
        </div>
    </div>

    <div class="animate-slide-up delay-1">
        <?= $notif ?>
    </div>

    <form action="" method="POST" enctype="multipart/form-data">
        <div class="row g-4">
            
            <div class="col-lg-5">
                <div class="glass-card-premium animate-slide-up delay-1 h-100">
                    <h6 class="section-title"><i class="fa-solid fa-route text-info"></i> Jalur Pengiriman</h6>
                    
                    <div class="mb-5">
                        <label style="cursor: pointer; display: block; margin-bottom: 10px;">
                            <input type="radio" name="jalur_kirim" id="jalurBot" value="telegram" <?= $disable_userbot ? 'checked' : '' ?> style="display: none;">
                            <div class="radio-card">
                                <i class="fa-solid fa-robot text-info fs-4 me-3"></i>
                                <div>
                                    <h6 class="text-white fw-bold mb-1">Bot Telegram Resmi</h6>
                                    <div class="text-dim small">Gunakan Token API resmi dari BotFather.</div>
                                </div>
                            </div>
                        </label>

                        <label style="cursor: pointer; display: block;">
                            <input type="radio" name="jalur_kirim" id="jalurUserbot" value="userbot" <?= !$disable_userbot ? 'checked' : '' ?> <?= $disable_userbot ? 'disabled' : '' ?> style="display: none;">
                            <div class="radio-card">
                                <i class="fa-solid fa-user-ninja text-warning fs-4 me-3"></i>
                                <div class="w-100">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <h6 class="text-white fw-bold mb-0">Nomor Pribadi (Userbot)</h6>
                                        <?php if($is_free): ?>
                                            <span class="badge bg-danger small"><i class="fa-solid fa-lock"></i> PRO/VIP</span>
                                        <?php elseif($userbot_aktif): ?>
                                            <span class="badge bg-success small"><i class="fa-solid fa-link"></i> Aktif</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark small">Belum Terhubung</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-dim small">Kirim promosi menggunakan nomor Telegram pribadi.</div>
                                </div>
                            </div>
                        </label>
                        
                        <div id="dropdownUserbotContainer" class="mt-3" style="display: <?= !$disable_userbot ? 'block' : 'none' ?>;">
                            <select name="akun_pengirim" class="form-select input-sultan" style="border-color: rgba(0, 242, 254, 0.3) !important;">
                                <option value="" style="background: #0f172a; color: #fff;">-- Pilih Akun Userbot Pengirim --</option>
                                <?php foreach($list_userbot as $no_wa): ?>
                                    <option value="<?= $no_wa ?>" style="background: #0f172a; color: #fff;">+<?= $no_wa ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <h6 class="section-title mt-5"><i class="fa-solid fa-users-viewfinder text-info"></i> Data Target</h6>
                    <div>
                        <div class="d-flex justify-content-between align-items-end mb-3 flex-wrap gap-2">
                            <label class="text-white fw-bold small mb-0 w-100 mb-1">Nomor / Username Penerima</label>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn-import" onclick="document.getElementById('file_import').click();">
                                    <i class="fa-solid fa-file-import"></i> Import TXT
                                </button>
                                <button type="button" class="btn-tarik-grup" onclick="prosesTarikGrupSaya(this)">
                                    <i class="fa-solid fa-layer-group"></i> Tarik Grup Saya
                                </button>
                            </div>
                            <input type="file" id="file_import" accept=".txt, .csv" style="display: none;" onchange="prosesImportFile(this)">
                        </div>

                        <textarea name="target_manual" id="target_wa" class="form-control input-sultan" rows="6" placeholder="Masukkan target (1 baris = 1 target)...&#10;Contoh:&#10;@username_target&#10;-10023456789 (ID Grup)&#10;https://t.me/c/1234/567" required></textarea>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-7">
                <div class="glass-card-premium animate-slide-up delay-2 h-100 d-flex flex-column">
                    <h6 class="section-title"><i class="fa-solid fa-pen-nib text-warning"></i> Desain Pesan & Media</h6>
                    
                    <div class="row mb-4">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label class="form-label text-white small fw-bold">Upload Media Baru <span class="text-dim fw-normal">(Opsional)</span></label>
                            <input type="file" name="file_media" class="form-control input-sultan" accept="image/*,video/mp4,video/webm">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-white small fw-bold">Atau Gunakan URL Media</label>
                            <input type="url" name="url_gambar" class="form-control input-sultan" placeholder="https://domain.com/gambar.jpg">
                        </div>
                    </div>

                    <div class="mb-4 flex-grow-1 d-flex flex-column">
                        <label class="form-label text-white small fw-bold">Isi Pesan Promosi</label>
                        <textarea name="pesan" class="form-control input-sultan flex-grow-1" style="min-height: 200px; resize: none;" placeholder="Ketik kalimat promosi Anda di sini..." required></textarea>
                    </div>
                    
                    <h6 class="section-title mt-2"><i class="fa-solid fa-gauge-high text-danger"></i> Kecepatan Pengiriman</h6>
                    <div class="row mb-4">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label style="cursor: pointer; display: block;">
                                <input type="radio" name="kecepatan_kirim" value="safe" checked style="display: none;">
                                <div class="radio-card">
                                    <i class="fa-solid fa-shield-cat text-success fs-4 me-3"></i>
                                    <div>
                                        <h6 class="text-white fw-bold mb-1">Mode Safe (Aman)</h6>
                                        <div class="text-dim small">Jeda 5 Menit / Pesan</div>
                                    </div>
                                </div>
                            </label>
                        </div>
                        <div class="col-md-6">
                            <label style="cursor: pointer; display: block;">
                                <input type="radio" name="kecepatan_kirim" value="fast" style="display: none;">
                                <div class="radio-card">
                                    <i class="fa-solid fa-bolt text-warning fs-4 me-3"></i>
                                    <div>
                                        <h6 class="text-white fw-bold mb-1">Mode Fast (Premium)</h6>
                                        <div class="text-dim small">Jeda 20 Detik / Pesan</div>
                                    </div>
                                </div>
                            </label>
                        </div>
                    </div>
                    <h6 class="section-title mt-2"><i class="fa-solid fa-calendar-days text-success"></i> Automasi Pengulangan</h6>
                    <div class="row mb-4">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label class="form-label text-success small fw-bold">Durasi Kampanye</label>
                            <div class="input-group">
                                <input type="number" name="durasi_hari" class="form-control input-sultan text-center text-success fs-5 fw-bold" min="1" max="30" value="1" required style="border-radius: 16px 0 0 16px !important;">
                                <span class="input-group-text bg-dark text-dim border-0" style="border-radius: 0 16px 16px 0; border: 1px solid rgba(255,255,255,0.06) !important; border-left: none !important;">Hari</span>
                            </div>
                            <div class="form-text text-dim mt-2" style="font-size: 0.75rem;">Sistem otomatis mengulang setiap hari.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-warning small fw-bold">Max Kirim per Target</label>
                            <div class="input-group">
                                <input type="number" name="limit_kirim" class="form-control input-sultan text-center text-warning fs-5 fw-bold" min="1" value="1" required style="border-radius: 16px 0 0 16px !important;">
                                <span class="input-group-text bg-dark text-dim border-0" style="border-radius: 0 16px 16px 0; border: 1px solid rgba(255,255,255,0.06) !important; border-left: none !important;">Kali</span>
                            </div>
                            <div class="form-text text-dim mt-2" style="font-size: 0.75rem;">Frekuensi kirim pesan ke 1 target dalam sehari.</div>
                        </div>
                    </div>

                    <button type="submit" name="kirim_broadcast" class="btn btn-sultan w-100 mt-auto text-white" onclick="this.innerHTML='<i class=\'fa-solid fa-circle-notch fa-spin me-2\'></i> MENYIMPAN ANTREAN...'; this.style.animation='none';">
                        <i class="fa-solid fa-rocket me-2"></i> LUNCURKAN KAMPANYE TELEGRAM
                    </button>
                </div>
            </div>

        </div>
    </form>
</div>

<script>
    const API_URL = "/botapi/api"; // Pastikan path ini sama dengan yang di menu Userbot

    document.querySelectorAll('input[name="jalur_kirim"]').forEach(function(radio) {
        radio.addEventListener('change', function() {
            if (this.value === 'userbot') {
                $('#dropdownUserbotContainer').slideDown(300);
            } else {
                $('#dropdownUserbotContainer').slideUp(300);
            }
        });
    });

    function prosesImportFile(input) {
        if (input.files && input.files[0]) {
            let file = input.files[0];
            let reader = new FileReader();
            
            reader.onload = function(e) {
                let isiFile = e.target.result;
                let targetArea = document.getElementById('target_wa');
                
                if (targetArea.value.trim() !== '') {
                    targetArea.value += '\n' + isiFile;
                } else {
                    targetArea.value = isiFile;
                }
                
                // Hapus baris kosong
                targetArea.value = targetArea.value.replace(/^\s*[\r\n]/gm, '');
                
                alert('🚀 MANTAP! File ' + file.name + ' berhasil ditarik ke dalam kotak target!');
                input.value = ''; 
            };
            
            reader.onerror = function() {
                alert('Gagal membaca file! Coba file lain.');
            };
            
            reader.readAsText(file);
        }
    }

    // --- SCRIPT BARU UNTUK MENARIK DATA DARI NODE.JS ---
    async function prosesTarikGrupSaya(btn) {
        // Ambil session dari LocalStorage yang di-generate di halaman userbot.php
        const tgSession = localStorage.getItem("mazzbot_tg_session");
        
        if (!tgSession) {
            alert("⚠️ Sesi Telegram belum ditemukan!\n\nSilakan pergi ke menu 'Telegram Automation Hub' (Userbot) terlebih dahulu untuk Generate/Login Sesi nomor Anda.");
            return;
        }

        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menarik...';
        btn.disabled = true;

        try {
            const res = await fetch(`${API_URL}/getgroups`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ session: tgSession })
            });
            
            const data = await res.json();
            
            if (data.success) {
                if (data.total === 0) {
                    alert("Akun Telegram ini belum bergabung ke grup mana pun.");
                } else {
                    // Kita gunakan target_kirim (otomatis @username untuk grup publik, dan ID untuk grup privat)
                    let listGrupId = data.groups.map(g => g.target_kirim).join('\n');
                    
                    let targetArea = document.getElementById('target_wa');
                    if (targetArea.value.trim() !== '') {
                        targetArea.value += '\n' + listGrupId;
                    } else {
                        targetArea.value = listGrupId;
                    }

                    // Membersihkan duplikat otomatis dan baris kosong
                    let uniqueTargets = [...new Set(targetArea.value.split('\n').map(t => t.trim()).filter(t => t))].join('\n');
                    targetArea.value = uniqueTargets;

                    alert(`✅ SUKSES! Sebanyak ${data.total} Grup berhasil dimasukkan ke dalam daftar target.`);
                }
            } else {
                alert("❌ Gagal menarik grup: " + (data.error || "Terjadi kesalahan server Node.js"));
            }
        } catch (err) {
            alert("❌ Gagal menghubungi server Node.js. Pastikan script server.js (Telegram Bot API) sedang berjalan di server Anda.");
        } finally {
            btn.innerHTML = originalText;
            btn.disabled = false;
        }
    }
</script>

<?php include 'footer.php'; ?>