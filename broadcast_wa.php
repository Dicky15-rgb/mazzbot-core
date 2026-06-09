<?php 
set_time_limit(0); 
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require 'koneksi.php';

// API LOKAL SEDOT KONTAK
if (isset($_GET['fetch_contacts']) && isset($_GET['sender'])) {
    header('Content-Type: application/json');
    $sender = preg_replace('/[^0-9]/', '', $_GET['sender']);
    $ch = curl_init('http://127.0.0.1:3000/get-contacts');
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['sender' => $sender]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    $res = curl_exec($ch);
    curl_close($ch);
    echo $res ? $res : json_encode(['status' => 'error', 'message' => 'Node.js offline / kontak belum tersinkronisasi.']);
    exit;
}

if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }
$user_aktif = $_SESSION['username'];
$notif = '';
$lokasi_sesi_wa = '/www/wwwroot/mazzbot.xyz/wa-api/sessions/'; 
$nomor_terhubung = []; 
$q_cek_nomor = $conn->query("SELECT nomor_akun FROM akun_koneksi WHERE pemilik = '$user_aktif' AND platform = 'whatsapp'");

if ($q_cek_nomor && $q_cek_nomor->num_rows > 0) {
    while ($row = $q_cek_nomor->fetch_assoc()) {
        $nomor_cek = $row['nomor_akun'];
        if (is_dir($lokasi_sesi_wa . 'auth_info_' . $nomor_cek)) { 
            $nomor_terhubung[] = $nomor_cek; 
        }
    }
}
$status_koneksi = (count($nomor_terhubung) > 0);
$total_sender_aktif = count($nomor_terhubung); 

// LOGIKA KIRIM & ROTATOR
if (isset($_POST['jadwalkan_wa'])) {
    try {
        $pesan = $_POST['pesan']; 
        $target_mentah = $_POST['target_wa'];
        $pengirim_utama = isset($_POST['pengirim_pilihan']) ? $_POST['pengirim_pilihan'] : '';
        $mode_kecepatan = isset($_POST['mode_kecepatan']) ? $_POST['mode_kecepatan'] : 'safe'; 
        
        $is_rotator = isset($_POST['mode_rotator']) ? true : false;
        $campaign_id = 'WA_' . strtoupper($mode_kecepatan) . '_' . uniqid();
        $url_media = isset($_POST['url_gambar']) ? $conn->real_escape_string(trim($_POST['url_gambar'])) : ''; 
        
        $list_target = explode("\n", str_replace("\r", "", $target_mentah));
        $list_target = array_unique(array_filter(array_map('trim', $list_target)));

        if (count($list_target) > 0 && $status_koneksi) {
            $waktu_realtime = date('Y-m-d H:i:s');
            $pesan_escape   = $conn->real_escape_string($pesan);
            $count_target = 0;

            foreach($list_target as $index => $target) {
                $target_escape = $conn->real_escape_string($target);
                if ($is_rotator && $total_sender_aktif > 1) {
                    $akun_pengirim = $nomor_terhubung[$index % $total_sender_aktif];
                } else {
                    $akun_pengirim = !empty($pengirim_utama) ? $pengirim_utama : $nomor_terhubung[0];
                }

                $sql = "INSERT INTO jadwal_post (pemilik, akun_pengirim, pesan, url_gambar, jadwal, platform, target_url, status, campaign_id, limit_kirim) 
                        VALUES ('$user_aktif', '$akun_pengirim', '$pesan_escape', '$url_media', '$waktu_realtime', 'whatsapp', '$target_escape', 'pending', '$campaign_id', '1')";
                $conn->query($sql);
                $count_target++;
            }
            
            $ip_user = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
            $catatan_aksi = $is_rotator ? "Kirim Blast WA ($mode_kecepatan) - MULTI ROTATOR" : "Kirim Blast WA ($mode_kecepatan)";
            $conn->query("INSERT INTO log_aktivitas (username, aksi, detail, ip_address) VALUES ('$user_aktif', '$catatan_aksi', 'Menambahkan $count_target target ke antrean', '$ip_user')");

            $host_sekarang = $_SERVER['HTTP_HOST'];
            $ch = curl_init('http://127.0.0.1/cronbot.php');
            curl_setopt($ch, CURLOPT_HTTPHEADER, ["Host: $host_sekarang"]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_NOSIGNAL, 1);
            curl_setopt($ch, CURLOPT_TIMEOUT_MS, 400); 
            curl_exec($ch);
            curl_close($ch);

            echo "<script>alert('🚀 KAMPANYE AKTIF! $count_target pesan masuk antrean.'); window.location.href='riwayat.php';</script>";
            exit;
        } else {
            $notif = "<div class='alert alert-danger fw-bold' style='background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 12px;'><i class='fa-solid fa-triangle-exclamation me-2'></i> Daftar nomor target kosong.</div>";
        }
    } catch (\Throwable $th) {
        $notif = "<div class='alert alert-danger fw-bold' style='background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 12px;'><i class='fa-solid fa-triangle-exclamation me-2'></i> ERROR: " . $th->getMessage() . "</div>";
    }
}

include 'header.php'; 
include 'sidebar.php'; 
?>

<style>
    @keyframes slideUpFade { from { opacity: 0; transform: translateY(40px) scale(0.98); } to { opacity: 1; transform: translateY(0) scale(1); } }
    @keyframes floatElement { 0% { transform: translateY(0px); } 50% { transform: translateY(-8px); } 100% { transform: translateY(0px); } }
    @keyframes pulseGlow { 0% { box-shadow: 0 0 15px rgba(16, 185, 129, 0.4); } 50% { box-shadow: 0 0 30px rgba(16, 185, 129, 0.8); } 100% { box-shadow: 0 0 15px rgba(16, 185, 129, 0.4); } }
    
    .animate-slide-up { animation: slideUpFade 0.7s cubic-bezier(0.16, 1, 0.3, 1) forwards; opacity: 0; }
    .delay-1 { animation-delay: 0.1s; } .delay-2 { animation-delay: 0.2s; } .delay-3 { animation-delay: 0.3s; }
    .floating-icon { animation: floatElement 4s ease-in-out infinite; }
    
    .glass-card-premium { background: rgba(10, 15, 25, 0.5); backdrop-filter: blur(25px); -webkit-backdrop-filter: blur(25px); border: 1px solid rgba(255, 255, 255, 0.35); border-radius: 28px; padding: 35px; box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5), inset 0 1px 0 rgba(255,255,255,0.05); transition: 0.4s; }
    .glass-card-premium:hover { border-color: rgba(16, 185, 129, 0.5); box-shadow: 0 25px 60px rgba(0,0,0,0.6), 0 0 30px rgba(16, 185, 129, 0.15); }
    
    .input-sultan { background: rgba(0, 0, 0, 0.5) !important; border: 1px solid rgba(255, 255, 255, 0.4) !important; color: #fff !important; border-radius: 16px; padding: 16px 20px; transition: 0.3s; font-family: 'Inter', sans-serif; }
    .input-sultan:focus { border-color: #10b981 !important; box-shadow: inset 0 0 10px rgba(0,0,0,0.6), 0 0 20px rgba(16, 185, 129, 0.3) !important; background: rgba(0, 0, 0, 0.7) !important; outline: none; }
    .input-sultan::placeholder { color: #8A9BB2; }
    
    .section-title { font-size: 0.95rem; letter-spacing: 1.5px; color: #cbd5e1; text-transform: uppercase; margin-bottom: 20px; font-weight: 800; display: flex; align-items: center; gap: 10px;}
    
    .btn-sultan { background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: #fff; font-weight: 800; border: none; border-radius: 18px; padding: 20px; transition: all 0.3s ease; letter-spacing: 1.5px; font-size: 1.1rem; box-shadow: 0 10px 30px rgba(16,185,129,0.3); position: relative; overflow: hidden; animation: pulseGlow 3s infinite;}
    .btn-sultan:hover { transform: translateY(-5px); box-shadow: 0 15px 40px rgba(16, 185, 129, 0.6); color: #fff; }
    
    .mode-box { border: 1px solid rgba(255, 255, 255, 0.35); border-radius: 16px; padding: 18px; transition: 0.3s; background: rgba(0,0,0,0.4); }
    .mode-box.safe { border-left: 6px solid #10b981; } .mode-box.fast { border-left: 6px solid #f59e0b; }
    
    .btn-import { background: rgba(13, 202, 240, 0.1); color: #0dcaf0; border: 1px solid rgba(13, 202, 240, 0.4); transition: 0.3s; padding: 8px 18px; border-radius: 20px; font-size: 0.8rem; font-weight: 800; cursor: pointer; display: flex; align-items: center; gap: 6px;}
    .btn-import:hover { background: #0dcaf0; color: #000; box-shadow: 0 0 20px rgba(13, 202, 240, 0.5); transform: translateY(-2px); }

    .btn-cek-nomor { background: rgba(245, 158, 11, 0.1); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.4); transition: 0.3s; padding: 8px 18px; border-radius: 20px; font-size: 0.8rem; font-weight: 800; cursor: pointer; display: flex; align-items: center; gap: 6px; position: relative; overflow: hidden;}
    .btn-cek-nomor:hover:not(:disabled) { background: #f59e0b; color: #000; box-shadow: 0 0 20px rgba(245, 158, 11, 0.5); transform: translateY(-2px); }
    .btn-cek-nomor:disabled { cursor: not-allowed; opacity: 0.8; }
    .filter-progress-bar { position: absolute; bottom: 0; left: 0; height: 3px; background: #fcd34d; width: 0%; transition: width 0.3s ease; }

    .btn-panduan-sultan { background: rgba(59, 130, 246, 0.1); color: #60a5fa; border: 1px solid rgba(59, 130, 246, 0.4); padding: 10px 22px; border-radius: 50px; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; transition: all 0.3s ease; box-shadow: 0 0 15px rgba(59, 130, 246, 0.1); font-size: 0.9rem; letter-spacing: 0.5px; }
    .btn-panduan-sultan:hover { background: #3b82f6; color: #fff; box-shadow: 0 0 25px rgba(59, 130, 246, 0.5); transform: translateY(-3px); border-color: #3b82f6; }

    textarea::-webkit-scrollbar { width: 6px; } textarea::-webkit-scrollbar-track { background: transparent; } textarea::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.3); border-radius: 10px; } textarea::-webkit-scrollbar-thumb:hover { background: #10b981; }

    .sultan-checkbox { width: 22px; height: 22px; border-radius: 6px; border: 2px solid rgba(16, 185, 129, 0.5); background-color: rgba(0,0,0,0.3); cursor: pointer; }
    .sultan-checkbox:checked { background-color: #10b981; border-color: #10b981; box-shadow: 0 0 10px rgba(16,185,129,0.4); }

    /* SWITCH ROTATOR CSS */
    .switch-rotator { position: relative; display: inline-block; width: 56px; height: 30px; }
    .switch-rotator input { opacity: 0; width: 0; height: 0; }
    .slider-rotator { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: rgba(255,255,255,0.1); transition: .4s; border-radius: 34px; border: 1px solid rgba(255,255,255,0.2); }
    .slider-rotator:before { position: absolute; content: ""; height: 22px; width: 22px; left: 3px; bottom: 3px; background-color: #cbd5e1; transition: .4s; border-radius: 50%; }
    input:checked + .slider-rotator { background-color: #10b981; border-color: #10b981; box-shadow: 0 0 15px rgba(16,185,129,0.4); }
    input:checked + .slider-rotator:before { transform: translateX(26px); background-color: white; }

    /* TAG BUTTON CSS (SULTAN DESIGN) */
    .btn-spintax { background: rgba(16,185,129,0.1); color: #10b981; border: 1px solid rgba(16,185,129,0.4); padding: 6px 12px; border-radius: 8px; font-size: 0.8rem; cursor: pointer; transition: 0.2s; display: inline-flex; align-items: center; font-weight: bold; }
    .btn-spintax:hover { background: #10b981; color: #fff; box-shadow: 0 0 15px rgba(16,185,129,0.5); transform: translateY(-2px); }
    
    .btn-tag-nama { background: rgba(245,158,11,0.1); color: #f59e0b; border: 1px solid rgba(245,158,11,0.4); }
    .btn-tag-nama:hover { background: #f59e0b; color: #000; box-shadow: 0 0 15px rgba(245,158,11,0.5); }

    .toast-container-custom { position: fixed; top: 20px; right: 20px; z-index: 9999; display: flex; flex-direction: column; gap: 10px; }
    .toast-sultan { min-width: 300px; background: rgba(15, 23, 42, 0.95); backdrop-filter: blur(10px); border-left: 5px solid #10b981; border-radius: 12px; padding: 16px 20px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5); color: #fff; display: flex; align-items: center; gap: 15px; transform: translateX(120%); transition: transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); opacity: 0; }
    .toast-sultan.show { transform: translateX(0); opacity: 1; }
    .toast-sultan.warning { border-left-color: #f59e0b; } .toast-sultan.error { border-left-color: #ef4444; }
    .toast-icon { font-size: 1.5rem; } .toast-sultan.success .toast-icon { color: #10b981; } .toast-sultan.warning .toast-icon { color: #f59e0b; } .toast-sultan.error .toast-icon { color: #ef4444; }
    .toast-content { flex-grow: 1; } .toast-title { font-weight: 800; font-size: 0.95rem; margin-bottom: 3px; display: block; } .toast-message { font-size: 0.85rem; color: #cbd5e1; margin: 0; line-height: 1.4; }
</style>

<div class="main-wrapper" style="padding-bottom: 50px;">
    <div class="toast-container-custom" id="toastContainer"></div>

    <div class="mb-5 animate-slide-up d-flex align-items-center justify-content-between flex-wrap gap-4">
        <div class="d-flex align-items-center gap-3">
            <div class="floating-icon" style="width: 60px; height: 60px; border-radius: 16px; background: linear-gradient(135deg, rgba(16,185,129,0.2), rgba(16,185,129,0.05)); border: 1px solid rgba(16,185,129,0.5); display: flex; align-items: center; justify-content: center; box-shadow: 0 0 20px rgba(16,185,129,0.2);">
                <i class="fa-solid fa-rocket fa-2x" style="color: #10b981;"></i>
            </div>
            <div>
                <h2 class="fw-bold text-white mb-1" style="letter-spacing: -1px;">Campaign <span style="color: #10b981;">Builder</span></h2>
                <p class="text-dim mb-0" style="font-size: 1.05rem;">Setup kampanye pengiriman massal berbasis teks dan gambar untuk performa server tertinggi.</p>
            </div>
        </div>
        <div>
            <a href="https://mazzbot.xyz/bantuan/wa-broadcast.php" target="_blank" class="btn-panduan-sultan">
                <i class="fa-solid fa-circle-play fa-lg me-2"></i> Lihat Panduan
            </a>
        </div>
    </div>

    <div class="animate-slide-up delay-1"><?= $notif ?></div>

    <form action="" method="POST" id="formBlast">
        <div class="row g-4">
            
            <div class="col-lg-5">
                <div class="glass-card-premium animate-slide-up delay-2 h-100">
                    <h6 class="section-title"><i class="fa-solid fa-gear text-success"></i> Pengaturan Mesin</h6>
                    
                    <?php if($status_koneksi): ?>
                    
                    <?php if($total_sender_aktif > 1): ?>
                    <div class="mb-4 p-3" style="background: rgba(16,185,129,0.05); border: 1px solid rgba(16,185,129,0.2); border-radius: 16px;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-white fw-bold mb-1"><i class="fa-solid fa-rotate text-success me-2"></i>Smart Multi-Rotator</h6>
                                <p class="text-dim small mb-0">Bagi rata tugas kirim ke <?= $total_sender_aktif ?> nomor WA</p>
                            </div>
                            <label class="switch-rotator">
                                <input type="checkbox" name="mode_rotator" id="toggleRotator" onchange="cekRotator()">
                                <span class="slider-rotator"></span>
                            </label>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="mb-4" id="boxSingleSender">
                        <label class="text-white fw-bold small mb-2">Akun Sender / Pengirim</label>
                        <select name="pengirim_pilihan" id="pengirim_pilihan" class="form-select input-sultan" style="cursor: pointer;">
                            <?php foreach($nomor_terhubung as $num): ?>
                                <option value="<?= $num ?>" style="background: #0f172a; color: #fff;">+<?= $num ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>

                    <div class="mb-5">
                        <label class="text-white fw-bold small mb-2">Kecepatan Pengiriman</label>
                        <select name="mode_kecepatan" class="form-select input-sultan mb-3" required id="modeSelect" onchange="updateModeDesc()" style="cursor: pointer;">
                            <option value="safe" style="background: #0f172a; color: #fff;">🛡️ Mode Safe (Aman & Natural)</option>
                            <option value="fast" style="background: #0f172a; color: #fff;">⚡ Mode Fast (Top Speed)</option>
                        </select>
                        <div id="descSafe" class="mode-box safe">
                            <strong class="text-success small d-block mb-1" style="font-size: 0.9rem;">Human-Like Delay Aktif</strong>
                            <span class="text-dim" style="font-size:0.85rem; line-height: 1.6;">Memberikan jeda acak 5 - 8 detik antar pesan. Sangat aman dan direkomendasikan untuk nomor WhatsApp standar.</span>
                        </div>
                        <div id="descFast" class="mode-box fast" style="display:none;">
                            <strong class="text-warning small d-block mb-1" style="font-size: 0.9rem;">Top Speed Tanpa Jeda</strong>
                            <span class="text-dim" style="font-size:0.85rem; line-height: 1.6;">Menembak cepat tanpa rem. Wajib gunakan nomor Burner/Official API untuk menghindari Banned.</span>
                        </div>
                    </div>

                    <h6 class="section-title mt-5"><i class="fa-solid fa-users-viewfinder text-info"></i> Data Target</h6>
                    <div>
                        <div class="d-flex justify-content-between align-items-end mb-3 flex-wrap gap-2">
                            <label class="text-white fw-bold small mb-0">Nomor Penerima</label>
                            
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn-import text-success" onclick="bukaModalKontak()" style="border-color: rgba(16, 185, 129, 0.4); background: rgba(16, 185, 129, 0.1);">
                                    <i class="fa-solid fa-address-book"></i> Load Contacts
                                </button>
                                
                                <button type="button" class="btn-import" onclick="document.getElementById('file_import').click();">
                                    <i class="fa-solid fa-file-import"></i> Import TXT/CSV
                                </button>
                                
                                <button type="button" class="btn-cek-nomor" onclick="prosesCekNomor(this)">
                                    <span id="filterBtnText"><i class="fa-solid fa-filter"></i> Filter Nomor</span>
                                    <div class="filter-progress-bar" id="filterProgress"></div>
                                </button>
                            </div>
                            <input type="file" id="file_import" accept=".txt, .csv" style="display: none;" onchange="prosesImportFile(this)">
                        </div>

                        <textarea name="target_wa" id="target_wa" class="form-control input-sultan" rows="10" placeholder="Paste nomor di sini...&#10;&#10;Contoh:&#10;6281234567890&#10;6289876543210&#10;&#10;(1 Baris = 1 Nomor)" required></textarea>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-7">
                <div class="glass-card-premium animate-slide-up delay-3 h-100 d-flex flex-column">
                    <h6 class="section-title"><i class="fa-solid fa-pen-nib text-warning"></i> Editor Pesan & Media</h6>
                    <div class="mb-4 flex-grow-1 d-flex flex-column">
                        
                        <div class="mb-4">
                            <label class="form-label text-white small fw-bold"><i class="fa-solid fa-link text-info me-2"></i>URL Media / Gambar <span class="text-dim fw-normal">(Opsional)</span></label>
                            <input type="url" name="url_gambar" class="form-control input-sultan" placeholder="Paste link dari menu Media Hosting di sini...">
                        </div>
                        
                        <div class="alert alert-dark border-0 p-3 mb-3 d-flex gap-3 align-items-start" style="background: rgba(16, 185, 129, 0.1) !important; border: 1px solid rgba(16, 185, 129, 0.3) !important; border-radius: 16px;">
                            <div style="background: rgba(16, 185, 129, 0.2); width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <i class="fa-solid fa-wand-magic-sparkles text-success"></i>
                            </div>
                            <div>
                                <strong class="text-white small d-block mb-1">Teks Ajaib (Anti-Banned)</strong>
                                <span class="text-dim" style="font-size: 0.85rem; line-height: 1.5;">Klik tombol di bawah untuk menyisipkan variabel. Mesin kami akan otomatis merubah <b>{sapaan}</b> menjadi sapaan acak (Halo/Hai), dan <b>{nama}</b> menjadi Nama asli target Anda sesuai buku alamat WhatsApp!</span>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-end mb-2 mt-2 flex-wrap gap-2">
                            <label class="form-label text-white small fw-bold mb-0"><i class="fa-solid fa-comment-dots text-info me-2"></i>Isi Pesan Promosi</label>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn-spintax" onclick="insertSpintax('{sapaan} ')">
                                    <i class="fa-solid fa-hand-wave me-1"></i> {sapaan}
                                </button>
                                <button type="button" class="btn-spintax btn-tag-nama" onclick="insertSpintax('{nama}')">
                                    <i class="fa-solid fa-user me-1"></i> {nama}
                                </button>
                                <button type="button" class="btn-spintax" onclick="insertSpintax('{panggilan} ')">
                                    {panggilan}
                                </button>
                                <button type="button" class="btn-spintax" onclick="insertSpintax('\n\n{penutup}')">
                                    {penutup}
                                </button>
                            </div>
                        </div>

                        <textarea name="pesan" id="pesan_wa" class="form-control input-sultan flex-grow-1" style="min-height: 250px; resize: none; font-size: 1.05rem; line-height: 1.6;" placeholder="Contoh:&#10;{sapaan} {nama}, ada promo spesial nih untuk {panggilan} hari ini!&#10;&#10;{penutup}" required></textarea>
                    </div>

                    <?php if($status_koneksi): ?>
                        <button type="submit" name="jadwalkan_wa" id="btn-submit" class="btn btn-sultan w-100 mt-auto" onclick="this.innerHTML='<i class=\'fa-solid fa-circle-notch fa-spin me-2\'></i> MENGEKSEKUSI KAMPANYE...'; this.style.animation='none';">
                            <i class="fa-solid fa-paper-plane me-2"></i> LUNCURKAN KAMPANYE SULTAN
                        </button>
                    <?php else: ?>
                        <div class="alert text-center border-0 mt-auto" style="background: rgba(239, 68, 68, 0.05); border: 1px dashed rgba(239,68,68,0.5); border-radius: 20px; padding: 35px;">
                            <div class="floating-icon mb-3" style="width: 70px; height: 70px; background: rgba(239,68,68,0.1); border-radius: 50%; display: inline-flex; align-items: center; justify-content: center;">
                                <i class="fa-solid fa-link-slash text-danger fa-2x"></i>
                            </div>
                            <h5 class="text-white fw-bold mb-2">Sender Belum Siap</h5>
                            <p class="text-dim small mb-4">Tautkan minimal 1 perangkat WhatsApp di menu Koneksi untuk mulai menembak.</p>
                            <a href="whatsapp.php" class="btn btn-outline-danger rounded-pill fw-bold px-4 py-2" style="border-width: 2px;">Tautkan Perangkat Sekarang</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </form>
</div>

<div class="modal fade" id="modalKontak" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="background: rgba(15, 23, 42, 0.95); backdrop-filter: blur(20px); border: 1px solid rgba(16, 185, 129, 0.3); border-radius: 24px; box-shadow: 0 25px 50px rgba(0,0,0,0.5);">
            <div class="modal-header border-0 pb-0 pt-4 px-4">
                <h5 class="modal-title text-white fw-bold" style="letter-spacing: -0.5px;">
                    <div style="display:inline-flex; align-items:center; justify-content:center; width:40px; height:40px; background:rgba(16,185,129,0.1); border-radius:12px; margin-right:12px;">
                        <i class="fa-solid fa-address-book text-success"></i>
                    </div> 
                    Address Book
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close" style="opacity: 0.5;"></button>
            </div>
            
            <div class="modal-body p-0 mt-3">
                <div class="px-4 pb-3 border-bottom" style="border-color: rgba(255,255,255,0.05) !important;">
                    <div class="input-group">
                        <span class="input-group-text border-0" style="background: rgba(0,0,0,0.4); border-radius: 14px 0 0 14px;"><i class="fa-solid fa-magnifying-glass text-dim"></i></span>
                        <input type="text" id="searchKontak" class="form-control input-sultan" placeholder="Search contact name or number..." onkeyup="cariKontak()" style="border-radius: 0 14px 14px 0; border-left: none !important; padding-left: 0;">
                    </div>
                </div>
                
                <div id="loadingKontak" class="text-center p-5 d-none">
                    <div class="spinner-border text-success mb-3" style="width: 3rem; height: 3rem;" role="status"></div>
                    <p class="text-dim small fw-bold">Synchronizing Contacts from WhatsApp...</p>
                </div>
                
                <div id="listKontak" class="px-3 py-2" style="max-height: 350px; overflow-y: auto;"></div>
            </div>
            
            <div class="modal-footer border-0 d-flex justify-content-between px-4 py-3" style="background: rgba(0,0,0,0.2); border-radius: 0 0 24px 24px;">
                <div class="form-check m-0 d-flex align-items-center gap-2">
                    <input class="form-check-input sultan-checkbox m-0" type="checkbox" id="checkAllKontak" onchange="toggleAllKontak(this)">
                    <label class="form-check-label text-white small fw-bold" for="checkAllKontak" style="cursor: pointer; margin-top: 2px;">Select All</label>
                </div>
                <button type="button" class="btn btn-sultan px-4 py-2 m-0" style="border-radius: 14px; font-size: 0.9rem; padding: 10px 20px !important;" onclick="masukkanKontakTerpilih()">
                    <i class="fa-solid fa-check-double me-2"></i> Insert Selected <span id="countSelected" class="badge bg-white text-dark ms-1 rounded-pill">0</span>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    function showToast(title, message, type = 'success') {
        const container = document.getElementById('toastContainer');
        const toast = document.createElement('div');
        toast.className = `toast-sultan ${type}`;
        let iconClass = type === 'warning' ? 'fa-triangle-exclamation' : (type === 'error' ? 'fa-circle-xmark' : 'fa-circle-check');
        toast.innerHTML = `<i class="fa-solid ${iconClass} toast-icon"></i><div class="toast-content"><span class="toast-title">${title}</span><p class="toast-message">${message}</p></div>`;
        container.appendChild(toast);
        setTimeout(() => toast.classList.add('show'), 100);
        setTimeout(() => { toast.classList.remove('show'); setTimeout(() => toast.remove(), 400); }, 4500);
    }

    function updateModeDesc() {
        var mode = document.getElementById('modeSelect').value;
        var boxSafe = document.getElementById('descSafe');
        var boxFast = document.getElementById('descFast');
        if(mode === 'fast') { boxSafe.style.display = 'none'; boxFast.style.display = 'block'; boxFast.style.animation = 'slideUpFade 0.3s ease forwards'; } 
        else { boxFast.style.display = 'none'; boxSafe.style.display = 'block'; boxSafe.style.animation = 'slideUpFade 0.3s ease forwards'; }
    }

    function cekRotator() {
        const isRotator = document.getElementById('toggleRotator').checked;
        const boxSender = document.getElementById('boxSingleSender');
        if(isRotator) {
            boxSender.style.display = 'none';
            showToast('Rotator Aktif', 'Tugas kirim akan dibagi rata ke semua nomor WA Anda.', 'success');
        } else {
            boxSender.style.display = 'block';
            boxSender.style.animation = 'slideUpFade 0.3s ease forwards';
        }
    }

    // LOGIKA SULAP TEKS KE KOTAK PESAN
    function insertSpintax(text) {
        const textarea = document.getElementById('pesan_wa');
        const startPos = textarea.selectionStart;
        const endPos = textarea.selectionEnd;
        
        textarea.value = textarea.value.substring(0, startPos) + text + textarea.value.substring(endPos, textarea.value.length);
        
        textarea.focus();
        textarea.selectionStart = startPos + text.length;
        textarea.selectionEnd = startPos + text.length;
        
        showToast('Variabel Ditambahkan', `Tag <b>${text}</b> berhasil disisipkan. Lanjut ketik pesan Anda!`, 'success');
    }

    // LOGIKA MODAL LOAD CONTACTS
    let modalInstance = null;
    function bukaModalKontak() {
        const selectPengirim = document.getElementById('pengirim_pilihan');
        const isRotator = document.getElementById('toggleRotator') ? document.getElementById('toggleRotator').checked : false;
        
        let sender = "";
        if(isRotator) {
            sender = selectPengirim.options[0].value;
        } else {
            if(!selectPengirim || !selectPengirim.value) { showToast('Warning', 'Pilih nomor pengirim dulu!', 'warning'); return; }
            sender = selectPengirim.value;
        }
        
        const modalElement = document.getElementById('modalKontak');
        if(!modalInstance) modalInstance = new bootstrap.Modal(modalElement);
        modalInstance.show();

        document.getElementById('listKontak').innerHTML = '';
        document.getElementById('loadingKontak').classList.remove('d-none');
        document.getElementById('checkAllKontak').checked = false;
        document.getElementById('searchKontak').value = '';
        updateCount();

        fetch(`?fetch_contacts=1&sender=${sender}`)
            .then(res => res.json())
            .then(res => {
                document.getElementById('loadingKontak').classList.add('d-none');
                if(res.status === 'success') { renderKontak(res.data); } 
                else { document.getElementById('listKontak').innerHTML = `<div class="p-4 text-center text-danger">${res.message}</div>`; }
            })
            .catch(err => {
                document.getElementById('loadingKontak').classList.add('d-none');
                document.getElementById('listKontak').innerHTML = `<div class="p-4 text-center text-danger">Gagal terhubung.</div>`;
            });
    }

    function renderKontak(data) {
        const listContainer = document.getElementById('listKontak');
        if(!data || data.length === 0) { listContainer.innerHTML = `<div class="p-4 text-center text-dim small">Daftar kontak masih kosong.</div>`; return; }
        let html = '';
        data.forEach((k, idx) => {
            html += `<div class="d-flex align-items-center p-3 mb-2 contact-item" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.05); border-radius: 16px; transition: 0.2s;">
                <input class="form-check-input sultan-checkbox ms-1 me-3 chk-kontak" type="checkbox" value="${k.number}" id="chk_${idx}" onchange="updateCount()">
                <label class="d-flex flex-column w-100 m-0" for="chk_${idx}" style="cursor: pointer;">
                    <span class="text-white fw-bold contact-name" style="font-size: 0.95rem;">${k.name}</span>
                    <span class="text-dim contact-number" style="font-size: 0.8rem;"><i class="fa-brands fa-whatsapp text-success me-1"></i>+${k.number}</span>
                </label></div>`;
        });
        listContainer.innerHTML = html;
    }

    function cariKontak() {
        const txt = document.getElementById('searchKontak').value.toLowerCase();
        const items = document.querySelectorAll('.contact-item');
        items.forEach(item => {
            const name = item.querySelector('.contact-name').innerText.toLowerCase();
            const num = item.querySelector('.contact-number').innerText.toLowerCase();
            if(name.includes(txt) || num.includes(txt)) { item.style.setProperty('display', 'flex', 'important'); } 
            else { item.style.setProperty('display', 'none', 'important'); }
        });
    }

    function toggleAllKontak(el) {
        const chks = document.querySelectorAll('.chk-kontak');
        chks.forEach(c => { if(c.closest('.contact-item').style.display !== 'none') { c.checked = el.checked; } });
        updateCount();
    }

    function updateCount() {
        const count = document.querySelectorAll('.chk-kontak:checked').length;
        document.getElementById('countSelected').innerText = count;
    }

    function masukkanKontakTerpilih() {
        const chks = document.querySelectorAll('.chk-kontak:checked');
        if(chks.length === 0) return;
        let selectedNumbers = []; chks.forEach(c => selectedNumbers.push(c.value));
        let targetArea = document.getElementById('target_wa');
        let currentVal = targetArea.value.trim();
        if (currentVal !== '') { targetArea.value = currentVal + '\n' + selectedNumbers.join('\n'); } 
        else { targetArea.value = selectedNumbers.join('\n'); }
        showToast('Kontak Berhasil Ditarik!', `<b>${chks.length} nomor</b> masuk antrean.`, 'success');
        modalInstance.hide();
    }

    // LOGIKA IMPORT & FILTER
    function prosesImportFile(input) {
        if (input.files && input.files[0]) {
            let file = input.files[0]; let reader = new FileReader();
            reader.onload = function(e) {
                let isiFile = e.target.result; let targetArea = document.getElementById('target_wa');
                if (targetArea.value.trim() !== '') { targetArea.value += '\n' + isiFile; } else { targetArea.value = isiFile; }
                showToast('Import Berhasil!', `File ${file.name} ditarik.`, 'success'); input.value = '';
            };
            reader.readAsText(file);
        }
    }

    async function prosesCekNomor(btn) {
        let targetArea = document.getElementById('target_wa');
        let lines = targetArea.value.split('\n').map(t => t.trim()).filter(t => t);
        if (lines.length === 0) { showToast('Kotak Kosong', 'Tidak ada nomor yang difilter.', 'warning'); return; }

        const btnTextSpan = document.getElementById('filterBtnText');
        const progressBar = document.getElementById('filterProgress');
        const originalText = btnTextSpan.innerHTML;
        
        btnTextSpan.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyortir...';
        btn.disabled = true; progressBar.style.width = '0%';

        let validNumbers = []; let invalidCount = 0; const totalLines = lines.length;

        for (let i = 0; i < totalLines; i++) {
            let target = lines[i]; let formData = new FormData();
            formData.append('platform', 'wa'); formData.append('target', target);
            try {
                let response = await fetch('proses_filter.php', { method: 'POST', body: formData });
                let text = await response.text();
                if (text.trim() === 'VALID') { validNumbers.push(target); } else { invalidCount++; }
            } catch (e) { validNumbers.push(target); }
            progressBar.style.width = `${((i + 1) / totalLines) * 100}%`;
        }

        targetArea.value = validNumbers.join('\n');
        setTimeout(() => { btnTextSpan.innerHTML = originalText; btn.disabled = false; progressBar.style.width = '0%'; }, 500);
        if (invalidCount > 0) { showToast('Filter Selesai', `Membuang <b>${invalidCount}</b> nomor tidak aktif.`, 'success'); } 
        else { showToast('Filter Selesai', `Luar biasa! Semua <b>${validNumbers.length}</b> target valid.`, 'success'); }
    }
</script>

<?php include 'footer.php'; ?>
