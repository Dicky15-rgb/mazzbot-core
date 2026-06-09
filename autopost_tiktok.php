<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require 'koneksi.php';

if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }

$user_aktif = $_SESSION['username'];
$notif = '';

// --- ANTI DOUBLE POST ---
if (isset($_SESSION['notif_pesan'])) {
    $notif = $_SESSION['notif_pesan'];
    unset($_SESSION['notif_pesan']); 
}

// ==============================================================================
// AUTO-PATCH DATABASE: Otomatis tambah kolom jika belum ada
// ==============================================================================
try {
    // Tambah kolom adv_id
    $cek_adv = $conn->query("SHOW COLUMNS FROM riwayat_ads LIKE 'adv_id'");
    if ($cek_adv && $cek_adv->num_rows == 0) {
        $conn->query("ALTER TABLE riwayat_ads ADD adv_id VARCHAR(100) NULL AFTER username");
    }
    // Tambah kolom pixel_id
    $cek_pixel = $conn->query("SHOW COLUMNS FROM riwayat_ads LIKE 'pixel_id'");
    if ($cek_pixel && $cek_pixel->num_rows == 0) {
        $conn->query("ALTER TABLE riwayat_ads ADD pixel_id VARCHAR(100) NULL");
    }
    // Tambah kolom target audiens
    $cek_lokasi = $conn->query("SHOW COLUMNS FROM riwayat_ads LIKE 'lokasi'");
    if ($cek_lokasi && $cek_lokasi->num_rows == 0) {
        $conn->query("ALTER TABLE riwayat_ads ADD lokasi VARCHAR(50) NULL DEFAULT 'ID'");
        $conn->query("ALTER TABLE riwayat_ads ADD gender VARCHAR(50) NULL DEFAULT 'GENDER_UNLIMITED'");
        $conn->query("ALTER TABLE riwayat_ads ADD umur VARCHAR(50) NULL DEFAULT 'AGE_UNLIMITED'");
    }
} catch (Exception $e) {
    // Abaikan jika sudah ada
}

// ==============================================================================
// PERBAIKAN SUPER AMAN: AMBIL DATA ADVERTISER DARI TABEL PENGGUNA
// ==============================================================================
$data_adv = [];
$q_adv = $conn->query("SELECT tiktok_adv_id, tiktok_name FROM pengguna WHERE username = '$user_aktif'");

if($q_adv && $q_adv->num_rows > 0) {
    $user_data = $q_adv->fetch_assoc();
    $raw_json = $user_data['tiktok_adv_id'];
    
    if (!empty($raw_json)) {
        // Bersihkan JSON dari karakter escape (\) jika server otomatis menambahkannya
        $clean_json = stripslashes($raw_json); 
        $decoded_adv = json_decode($clean_json, true);
        
        // Jika masih gagal, coba decode data mentahnya
        if ($decoded_adv === null) {
            $decoded_adv = json_decode($raw_json, true);
        }
        
        if (is_array($decoded_adv)) {
            foreach ($decoded_adv as $adv) {
                // Masukkan ke array agar terbaca oleh dropdown HTML
                $data_adv[] = [
                    'adv_id' => $adv['id'] ?? '',
                    'adv_name' => $adv['name'] ?? $user_data['tiktok_name']
                ];
            }
        }
    }
}

// LOGIKA HAPUS RIWAYAT
if (isset($_POST['hapus_riwayat'])) {
    $id_hapus = (int)$_POST['id_hapus'];
    $conn->query("DELETE FROM riwayat_ads WHERE id = $id_hapus AND username = '$user_aktif'");
    $_SESSION['notif_pesan'] = "<div class='alert alert-success fw-bold d-flex align-items-center' style='border-radius: 12px; border: 1px solid rgba(16, 185, 129, 0.3); background: rgba(16, 185, 129, 0.1); color: #10b981;'><i class='fa-solid fa-check-circle fs-4 me-3'></i> <div>Riwayat iklan berhasil dihapus.</div></div>";
    header("Location: autopost_tiktok.php");
    exit;
}

// LOGIKA EKSEKUSI API REAL
if (isset($_POST['kirim_ads_tiktok'])) {
    // 1. Level Kampanye
    $nama_kampanye = trim($_POST['nama_kampanye']);
    $adv_id = trim($_POST['adv_id']);
    $objective = trim($_POST['objective']);
    $budget = preg_replace('/[^0-9]/', '', $_POST['daily_budget']); 
    
    // 2. Level Ad Group (Target Audiens)
    $lokasi = trim($_POST['lokasi']);
    $gender = trim($_POST['gender']);
    $umur = trim($_POST['umur']);
    $pixel_id = trim($_POST['pixel_id']); 
    
    // 3. Level Iklan (Kreatif)
    $ad_link = trim($_POST['ad_link']);
    $pesan = trim($_POST['pesan']); 
    
    if(empty($adv_id)) {
        $_SESSION['notif_pesan'] = "<div class='alert alert-danger fw-bold rounded-4'>Gagal! Anda belum menghubungkan Akun TikTok Advertiser.</div>";
        header("Location: autopost_tiktok.php"); exit;
    }

    $url_media = '';
    // Proses Upload Video Lokal
    if (isset($_FILES['file_media']) && $_FILES['file_media']['error'] == 0) {
        $target_dir = "uploads/campaigns/";
        if (!is_dir($target_dir)) { mkdir($target_dir, 0775, true); }
        $ext = strtolower(pathinfo($_FILES['file_media']['name'], PATHINFO_EXTENSION));
        $nama_baru = "TIKTOK_" . strtoupper($user_aktif) . "_" . time() . "_" . rand(100,999) . "." . $ext;
        $lokasi_file = $target_dir . $nama_baru;
        
        if (move_uploaded_file($_FILES['file_media']['tmp_name'], $lokasi_file)) {
            $protokol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
            $url_media = $protokol . $_SERVER['HTTP_HOST'] . "/" . $lokasi_file;
        }
    }

    if (!empty($url_media)) {
        // SIMPAN KE DATABASE TIKTOK ADS
        $query_insert = "INSERT INTO riwayat_ads (username, adv_id, nama_kampanye, placement, budget, media_url, link_tujuan, caption_iklan, pixel_id, lokasi, gender, umur, status) VALUES (?, ?, ?, 'tiktok', ?, ?, ?, ?, ?, ?, ?, ?, 'Diproses API')";
        $stmt = $conn->prepare($query_insert);
        
        // JIKA ADA ERROR PREPARE STATEMENT, TAMPILKAN
        if (!$stmt) {
            die("<div class='alert alert-danger m-5'><b>Error Database:</b> " . $conn->error . "</div>");
        }

        // PERBAIKAN BIND PARAM: 11 Variabel = sssisssssss
        $stmt->bind_param("sssisssssss", $user_aktif, $adv_id, $nama_kampanye, $budget, $url_media, $ad_link, $pesan, $pixel_id, $lokasi, $gender, $umur);
        $stmt->execute();

        $_SESSION['notif_pesan'] = "<div class='alert alert-success fw-bold d-flex align-items-center shadow-lg' style='border-radius: 16px; padding: 20px; border: 1px solid rgba(16, 185, 129, 0.4); background: rgba(16, 185, 129, 0.15); color: #10b981;'>
                    <i class='fa-solid fa-cloud-arrow-up fs-1 me-3'></i> 
                    <div>
                        <h6 class='fw-bold mb-1'>Kampanye Berhasil Dikirim!</h6>
                        <small class='text-light opacity-75'>Sistem sedang memproses video dan instruksi targeting audiens ke server TikTok Ads.</small>
                    </div>
                  </div>";
        header("Location: autopost_tiktok.php");
        exit; 
    }
}

// Menampilkan riwayat
$data_riwayat = [];
$q_riwayat = @$conn->query("SELECT * FROM riwayat_ads WHERE username = '$user_aktif' AND placement = 'tiktok' ORDER BY id DESC LIMIT 20");
if($q_riwayat && $q_riwayat->num_rows > 0) {
    while($row = $q_riwayat->fetch_assoc()) { $data_riwayat[] = $row; }
}

include 'header.php';
include 'sidebar.php';
?>

<style>
    .nav-pills-custom { background: rgba(15, 23, 42, 0.4); padding: 8px; border-radius: 16px; display: inline-flex; border: 1px solid rgba(255, 255, 255, 0.05); }
    .nav-pills-custom .nav-link { color: #94a3b8; border-radius: 10px; margin-right: 5px; padding: 10px 25px; transition: all 0.3s ease; }
    .nav-pills-custom .nav-link.active { background: linear-gradient(135deg, #00f2fe 0%, #ff0050 100%); color: #fff; box-shadow: 0 4px 15px rgba(255, 0, 80, 0.3); }
    
    .card-tiktok { background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 20px; padding: 30px; margin-bottom: 25px; box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2); }
    
    .input-tiktok { background: rgba(0, 0, 0, 0.4) !important; border: 1px solid rgba(255, 255, 255, 0.1) !important; color: #f8fafc !important; border-radius: 12px; transition: all 0.3s ease; font-size: 0.9rem; }
    .input-tiktok:focus { border-color: #ff0050 !important; box-shadow: 0 0 0 4px rgba(255, 0, 80, 0.15) !important; background: rgba(0, 0, 0, 0.6) !important; }
    .input-tiktok::file-selector-button { background: rgba(255, 255, 255, 0.1); border: none; color: #fff; padding: 8px 16px; border-radius: 8px; margin-right: 15px; transition: 0.3s; cursor: pointer; font-weight: bold; }
    .input-tiktok::file-selector-button:hover { background: rgba(0, 242, 254, 0.2); color: #00f2fe; }
    
    .label-premium { color: #cbd5e1; font-weight: 700; font-size: 0.75rem; letter-spacing: 0.8px; margin-bottom: 8px; display: block; text-transform: uppercase; }
    
    .btn-tiktok { background: linear-gradient(135deg, #00f2fe 0%, #ff0050 100%); color: #fff; border: none; border-radius: 16px; transition: all 0.3s ease; }
    .btn-tiktok:hover { transform: translateY(-3px); box-shadow: 0 15px 30px rgba(255, 0, 80, 0.4); color: #fff; }

    /* PANDUAN ACCORDION CSS */
    .guide-box { background: rgba(30, 41, 59, 0.5); border-left: 4px solid #00f2fe; border-radius: 12px; padding: 20px; margin-bottom: 30px; }
    .step-number { width: 28px; height: 28px; background: #00f2fe; color: #000; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-weight: bold; font-size: 0.85rem; margin-right: 10px; }

    /* CSS LIVE PREVIEW */
    .live-preview-title { font-size: 0.85rem; font-weight: 800; color: #a0aec0; text-align: left; letter-spacing: 1px; margin-bottom: 20px; text-transform: uppercase; }
    .tiktok-preview-card { background: #000; border-radius: 16px; overflow: hidden; width: 100%; max-width: 280px; height: 500px; margin: 0 auto; box-shadow: 0 10px 30px rgba(0,0,0,0.5); position: relative; border: 4px solid #2d323b; }
    .tt-video-area { width: 100%; height: 100%; background: linear-gradient(180deg, #1a1a24 0%, #0d0d12 100%); position: relative; display: flex; align-items: center; justify-content: center; overflow: hidden; }
    .tt-overlay-top { position: absolute; top: 15px; left: 15px; right: 15px; display: flex; justify-content: space-between; z-index: 10; }
    .tt-sponsored { background: rgba(0,0,0,0.5); padding: 4px 8px; border-radius: 4px; font-size: 0.65rem; color: #fff; font-weight: bold; }
    .tt-side-icons { position: absolute; right: 10px; bottom: 80px; display: flex; flex-direction: column; align-items: center; gap: 15px; z-index: 10; }
    .tt-icon-circle { width: 40px; height: 40px; border-radius: 50%; background: rgba(255,255,255,0.2); backdrop-filter: blur(5px); display: flex; align-items: center; justify-content: center; color: #fff; font-size: 1.1rem; }
    .tt-icon-profile { width: 44px; height: 44px; border-radius: 50%; border: 2px solid #fff; background: #333; margin-bottom: 5px; position: relative; overflow: hidden; }
    .tt-icon-profile::after { content: '+'; position: absolute; bottom: -5px; left: 50%; transform: translateX(-50%); width: 18px; height: 18px; background: #ff0050; border-radius: 50%; font-size: 0.8rem; font-weight: bold; display: flex; align-items: center; justify-content: center; color: #fff; border: 2px solid #000; }
    .tt-bottom-info { position: absolute; bottom: 50px; left: 15px; right: 60px; z-index: 10; color: #fff; text-shadow: 0 1px 3px rgba(0,0,0,0.8); }
    .tt-username { font-weight: bold; font-size: 0.9rem; margin-bottom: 4px; }
    .tt-caption { font-size: 0.8rem; line-height: 1.3; margin-bottom: 8px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .tt-music { font-size: 0.75rem; display: flex; align-items: center; gap: 5px; }
    .tt-cta-bar { position: absolute; bottom: 0; left: 0; right: 0; background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(10px); padding: 12px 15px; border-top: 1px solid rgba(255,255,255,0.1); display: flex; justify-content: space-between; align-items: center; z-index: 10; cursor: pointer; }
    .tt-cta-text { color: #fff; font-weight: bold; font-size: 0.85rem; }
    .tt-cta-btn { background: #ff0050; color: #fff; padding: 6px 16px; border-radius: 4px; font-weight: bold; font-size: 0.8rem; text-transform: uppercase;}
</style>

<div class="main-wrapper">
    <div class="mb-5 d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3">
        <div>
            <h3 class="fw-bold text-white mb-2"><i class="fa-brands fa-tiktok me-2" style="color: #ff0050; text-shadow: 2px 2px 0px #00f2fe;"></i> TikTok Ads Manager</h3>
            <p class="text-dim small mb-0">Sistem terintegrasi API Official untuk mendominasi FYP TikTok & Shopee.</p>
        </div>
        <a href="hubungkan_tiktok.php" class="btn rounded-pill fw-bold px-4 py-2" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.2); color: #fff; transition: 0.3s;">
            <i class="fa-solid fa-link me-2 text-info"></i> Kelola Koneksi API
        </a>
    </div>

    <?= $notif ?>

    <div class="guide-box">
        <h6 class="text-white fw-bold mb-3"><i class="fa-solid fa-bullseye text-info me-2"></i> Panduan Targeting Audiens Iklan</h6>
        <div class="row g-3 text-secondary small">
            <div class="col-md-6">
                <div class="mb-2"><span class="step-number">1</span> <b>Level Kampanye:</b> Tentukan nama iklan dan anggaran harian Anda (Min. Rp200.000).</div>
                <div class="mb-2"><span class="step-number">2</span> <b>Level Ad Group (Target):</b> Pilih negara, rentang usia, dan gender agar iklan tepat sasaran.</div>
            </div>
            <div class="col-md-6">
                <div class="mb-2"><span class="step-number">3</span> Pastikan menempelkan <b>TikTok Pixel ID</b> agar TikTok bisa mempelajari pembeli di Shopee/Web Anda.</div>
                <div><span class="step-number">4</span> <b>Level Iklan:</b> Upload video 9:16 Anda, tuliskan hashtag, dan masukkan Link Shopee. Klik Publikasikan!</div>
            </div>
        </div>
    </div>

    <div class="text-center text-md-start">
        <ul class="nav nav-pills nav-pills-custom mb-4" id="adsTab" role="tablist">
            <li class="nav-item"><button class="nav-link active fw-bold" data-bs-toggle="pill" data-bs-target="#buat" type="button" role="tab"><i class="fa-solid fa-video me-2"></i> Buat Iklan FYP Baru</button></li>
            <li class="nav-item"><button class="nav-link fw-bold" data-bs-toggle="pill" data-bs-target="#riwayat" type="button" role="tab"><i class="fa-solid fa-clock-rotate-left me-2"></i> Riwayat Kampanye</button></li>
        </ul>
    </div>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="buat" role="tabpanel">
            <div class="row g-4">
                <div class="col-lg-7">
                    <form action="" method="POST" enctype="multipart/form-data">
                        
                        <div class="card-tiktok border-top border-3" style="border-color: #00f2fe !important;">
                            <h6 class="text-white fw-bold mb-4"><i class="fa-solid fa-sliders me-2" style="color: #00f2fe;"></i> 1. Pengaturan Dasar Kampanye</h6>
                            
                            <div class="row g-4 mb-4">
                                <div class="col-md-6">
                                    <label class="label-premium">NAMA KAMPANYE *</label>
                                    <input type="text" name="nama_kampanye" class="form-control input-tiktok py-2" placeholder="Contoh: Promo Baju Lebaran Shopee" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="label-premium text-success">AKUN TIKTOK ADVERTISER *</label>
                                    <select name="adv_id" class="form-select input-tiktok py-2 text-white" required>
                                        <option value="">-- Pilih Akun Terhubung --</option>
                                        <?php if(!empty($data_adv)): ?>
                                            <?php foreach($data_adv as $adv): ?>
                                                <option value="<?= $adv['adv_id'] ?>"><?= htmlspecialchars($adv['adv_name'] ?? 'Akun TikTok') ?> (<?= $adv['adv_id'] ?>)</option>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <option value="" disabled>Belum ada akun terhubung! Silakan kelola koneksi API.</option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="row g-4 mb-2">
                                <div class="col-md-6">
                                    <label class="label-premium">TUJUAN IKLAN (OBJECTIVE) *</label>
                                    <select name="objective" class="form-select input-tiktok py-2 text-white" required>
                                        <option value="TRAFFIC">Kunjungan Toko / Traffic</option>
                                        <option value="CONVERSIONS">Penjualan Shopee / Conversions</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="label-premium">BUDGET HARIAN (RP) *</label>
                                    <input type="number" name="daily_budget" class="form-control input-tiktok py-2 fw-bold text-success" placeholder="Minimal Rp 200.000" min="200000" required>
                                </div>
                            </div>
                        </div>

                        <div class="card-tiktok border-top border-3" style="border-color: #a855f7 !important;">
                            <h6 class="text-white fw-bold mb-4"><i class="fa-solid fa-users-viewfinder me-2" style="color: #a855f7;"></i> 2. Target Audiens (Ad Group)</h6>
                            
                            <div class="row g-4 mb-4">
                                <div class="col-md-4">
                                    <label class="label-premium">LOKASI (NEGARA) *</label>
                                    <select name="lokasi" class="form-select input-tiktok py-2 text-white" required>
    <option value="ID">Indonesia</option>
    <option value="MY">Malaysia</option>
    <option value="SG">Singapura</option>
    <option value="KH">Kamboja</option>
</select>
                                </div>
                                <div class="col-md-4">
                                    <label class="label-premium">GENDER *</label>
                                    <select name="gender" class="form-select input-tiktok py-2 text-white" required>
                                        <option value="GENDER_UNLIMITED">Semua Gender</option>
                                        <option value="GENDER_MALE">Pria Saja</option>
                                        <option value="GENDER_FEMALE">Wanita Saja</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="label-premium">RENTANG USIA *</label>
                                    <select name="umur" class="form-select input-tiktok py-2 text-white" required>
                                        <option value="AGE_UNLIMITED">Semua Usia</option>
                                        <option value="AGE_13_17">13 - 17 Tahun</option>
                                        <option value="AGE_18_24">18 - 24 Tahun</option>
                                        <option value="AGE_25_34">25 - 34 Tahun</option>
                                        <option value="AGE_35_44">35 - 44 Tahun</option>
                                        <option value="AGE_45_54">45 - 54 Tahun</option>
                                        <option value="AGE_55_MAX">55+ Tahun</option>
                                    </select>
                                </div>
                            </div>

                            <div class="row g-4">
                                <div class="col-12">
                                    <label class="label-premium text-info">TIKTOK PIXEL ID (UNTUK TRACKING KONVERSI)</label>
                                    <div class="input-group">
                                        <span class="input-group-text border-0" style="background: rgba(0, 242, 254, 0.1); color: #00f2fe;"><i class="fa-solid fa-code"></i></span>
                                        <input type="text" name="pixel_id" class="form-control input-tiktok py-2" placeholder="Contoh: CD1234567890ABCDEFGH (Opsional)">
                                    </div>
                                    <small class="text-dim mt-2 d-block">Lacak kunjungan dan konversi. Anda bisa memasukkan Pixel ID yang sudah dibuat di TikTok Ads Manager.</small>
                                </div>
                            </div>
                        </div>

                        <div class="card-tiktok border-top border-warning border-3 mb-4">
                            <h6 class="text-white fw-bold mb-4"><i class="fa-solid fa-mobile-screen text-warning me-2"></i> 3. Materi Kreatif & Tautan Web/Shopee</h6>
                            
                            <div class="mb-4">
                                <label class="label-premium">NAMA TAMPILAN IKLAN (DISPLAY NAME) *</label>
                                <input type="text" id="inputBrand" name="display_name" class="form-control input-tiktok py-2" placeholder="Cth: MazzBot Official" required>
                            </div>

                            <div class="mb-4">
                                <label class="label-premium">UPLOAD VIDEO IKLAN (9:16) *</label>
                                <input type="file" name="file_media" id="uploadMedia" class="form-control input-tiktok py-2" accept="video/mp4,video/webm" required>
                                <small class="text-warning mt-1 d-block" style="font-size: 0.75rem;"><i class="fa-solid fa-triangle-exclamation"></i> Video yang diunggah akan langsung diproses oleh server TikTok.</small>
                            </div>

                            <div class="mb-4">
                                <label class="label-premium">CAPTION IKLAN (TERMASUK HASHTAG) *</label>
                                <textarea name="pesan" id="inputCaption" class="form-control input-tiktok py-2" rows="3" placeholder="Promo terbatas! Langsung klik keranjang kuning atau link di bawah. #promoshopee #diskon" required></textarea>
                            </div>
                            
                            <div class="row g-4 mb-4">
                                <div class="col-md-6">
                                    <label class="label-premium">TOMBOL (CALL-TO-ACTION) *</label>
                                    <select id="inputCta" name="cta_type" class="form-select input-tiktok py-2 text-white" required>
                                        <option value="Shop Now">Shop Now (Belanja Sekarang)</option>
                                        <option value="Learn More">Learn More (Selengkapnya)</option>
                                        <option value="Order Now">Order Now (Pesan Sekarang)</option>
                                        <option value="Download">Download (Unduh App)</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="label-premium" style="color: #ff6600;"><i class="fa-solid fa-link"></i> LINK TOKO / PRODUK TUJUAN *</label>
                                    <input type="url" name="ad_link" class="form-control input-tiktok py-2" placeholder="https://shopee.co.id/... atau mazzbot.xyz" style="border-color: rgba(255, 102, 0, 0.3) !important;" required>
                                </div>
                            </div>
                        </div>

                        <button type="submit" name="kirim_ads_tiktok" class="btn btn-tiktok w-100 fw-bold py-3 fs-5 mt-3 mb-5 shadow-lg">
                            <i class="fa-solid fa-satellite-dish me-2"></i> PUBLIKASIKAN IKLAN KE TIKTOK
                        </button>
                    </form>
                </div>

                <div class="col-lg-5">
                    <div class="sticky-top" style="top: 100px; z-index: 5;">
                        <div class="live-preview-title"><i class="fa-solid fa-mobile-screen me-2" style="color: #00f2fe;"></i> TIKTOK DYNAMIC PREVIEW</div>
                        
                        <div class="tiktok-preview-card mb-4">
                            <div class="tt-video-area" id="previewMediaArea">
                                <i class="fa-solid fa-play fs-1 text-secondary opacity-50"></i>
                            </div>
                            
                            <div class="tt-overlay-top">
                                <div class="tt-sponsored">Sponsored</div>
                            </div>
                            
                            <div class="tt-side-icons">
                                <div class="tt-icon-profile">
                                    <img src="https://ui-avatars.com/api/?name=MB&background=00f2fe&color=fff" style="width:100%;">
                                </div>
                                <div class="tt-icon-circle"><i class="fa-solid fa-heart"></i></div>
                                <div class="tt-icon-circle"><i class="fa-solid fa-comment-dots"></i></div>
                                <div class="tt-icon-circle"><i class="fa-solid fa-share"></i></div>
                            </div>
                            
                            <div class="tt-bottom-info">
                                <div class="tt-username" id="prevBrand">@mazzbot_ads</div>
                                <div class="tt-caption" id="prevCaption">Promo terbatas! Langsung klik keranjang kuning atau link di bawah. #promoshopee</div>
                                <div class="tt-music"><i class="fa-solid fa-music"></i> Promoted Music - Original Sound</div>
                            </div>
                            
                            <div class="tt-cta-bar">
                                <div class="tt-cta-text">Sponsored link</div>
                                <div class="tt-cta-btn" id="prevCta">Shop Now</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="riwayat" role="tabpanel">
            <div class="card-tiktok">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="text-white fw-bold mb-0">Riwayat Kampanye Iklan</h5>
                    <button class="btn btn-sm btn-outline-info rounded-pill px-3" onclick="location.reload();"><i class="fa-solid fa-arrows-rotate"></i> Refresh Status</button>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle border-secondary" style="--bs-table-bg: transparent;">
                        <thead>
                            <tr class="text-secondary small" style="border-bottom: 2px solid rgba(255,255,255,0.1);">
                                <th class="py-3">WAKTU DIBUAT</th>
                                <th class="py-3">INFO KAMPANYE & TARGET</th>
                                <th class="py-3">BUDGET / HARI</th>
                                <th class="py-3">STATUS API</th>
                                <th class="py-3 text-end">AKSI</th>
                            </tr>
                        </thead>
                        <tbody style="border-top: none;">
                            <?php foreach($data_riwayat as $row): ?>
                            <tr style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                                <td class="small py-3 text-dim"><?= date('d M Y, H:i', strtotime($row['dibuat_pada'] ?? 'now')) ?></td>
                                <td class="py-3">
                                    <div class="fw-bold text-white mb-1"><?= htmlspecialchars($row['nama_kampanye'] ?? '') ?></div>
                                    <div class="mb-1">
                                        <span class="badge bg-dark border border-secondary text-dim px-2" title="Advertiser ID"><i class="fa-solid fa-fingerprint"></i> <?= htmlspecialchars($row['adv_id'] ?? 'N/A') ?></span>
                                    </div>
                                    <div>
                                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2" style="font-size: 0.65rem;"><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($row['lokasi'] ?? 'ID') ?></span>
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2" style="font-size: 0.65rem;"><i class="fa-solid fa-venus-mars"></i> <?= str_replace('GENDER_', '', htmlspecialchars($row['gender'] ?? 'ALL')) ?></span>
                                    </div>
                                </td>
                                <td class="text-success fw-bold py-3">Rp <?= number_format($row['budget'] ?? 0,0,',','.') ?></td>
                                <td class="py-3">
                                    <?php if($row['status'] == 'Diproses API'): ?>
                                        <span class="badge px-3 py-2 rounded-pill fw-bold" style="background: rgba(168, 85, 247, 0.15); color: #c084fc; border: 1px solid rgba(168, 85, 247, 0.3);"><i class="fa-solid fa-arrows-rotate fa-spin me-1"></i> Diproses API</span>
                                    <?php elseif($row['status'] == 'Aktif' || $row['status'] == 'Tayang'): ?>
                                        <span class="badge px-3 py-2 rounded-pill fw-bold" style="background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3);"><i class="fa-solid fa-check-circle me-1"></i> Iklan Tayang</span>
                                    <?php elseif(strpos(strtolower($row['status']), 'error') !== false || strpos(strtolower($row['status']), 'gagal') !== false): ?>
                                        <span class="badge px-3 py-2 rounded-pill fw-bold" style="background: rgba(239, 68, 68, 0.15); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3); cursor: pointer;" onclick="tampilkanError('<?= htmlspecialchars(addslashes($row['status'])) ?>')" title="Klik untuk lihat detail error"><i class="fa-solid fa-triangle-exclamation me-1"></i> Gagal <i class="fa-solid fa-circle-info ms-1"></i></span>
                                    <?php else: ?>
                                        <span class="badge px-3 py-2 rounded-pill fw-bold bg-dark border text-light"><?= htmlspecialchars($row['status']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-nowrap py-3 text-end">
                                    <a href="<?= htmlspecialchars($row['link_tujuan'] ?? '#') ?>" target="_blank" class="btn btn-sm btn-outline-warning rounded-pill px-3 me-2" title="Cek Link Tujuan">
                                        <i class="fa-solid fa-link"></i>
                                    </a>
                                    
                                    <form action="" method="POST" class="d-inline" onsubmit="return confirm('Hapus riwayat ini dari database? (Catatan: Ini tidak menghentikan iklan yang sudah tayang di TikTok)');">
                                        <input type="hidden" name="id_hapus" value="<?= $row['id'] ?>">
                                        <button type="submit" name="hapus_riwayat" class="btn btn-sm btn-outline-danger rounded-pill px-3" title="Hapus Log">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(empty($data_riwayat)): ?>
                                <tr><td colspan="5" class="text-center text-dim py-5"><i class="fa-solid fa-folder-open fs-1 mb-3 d-block opacity-25"></i> Belum ada data kampanye.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalErrorTiktok" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="background: #1e293b; border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 16px; box-shadow: 0 10px 40px rgba(0,0,0,0.5);">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title text-danger fw-bold"><i class="fa-solid fa-triangle-exclamation me-2"></i> Detail Kegagalan API</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body text-light pt-3 pb-4">
        <div class="p-3 rounded-3" style="background: rgba(0,0,0,0.2); border: 1px solid rgba(255,255,255,0.05); font-family: monospace; font-size: 0.85rem; word-break: break-word;" id="teksDetailError">
            </div>
      </div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<script>
function tampilkanError(pesan) {
    document.getElementById('teksDetailError').innerText = pesan;
    if (typeof bootstrap !== 'undefined') {
        var modal = new bootstrap.Modal(document.getElementById('modalErrorTiktok'));
        modal.show();
    } else {
        alert("DETAIL ERROR:\n\n" + pesan);
    }
}

document.addEventListener("DOMContentLoaded", function() {
    const inputBrand = document.getElementById('inputBrand');
    const inputCaption = document.getElementById('inputCaption');
    const inputCta = document.getElementById('inputCta');
    const uploadMedia = document.getElementById('uploadMedia');
    
    const prevBrand = document.getElementById('prevBrand');
    const prevCaption = document.getElementById('prevCaption');
    const prevCta = document.getElementById('prevCta');
    const previewMediaArea = document.getElementById('previewMediaArea');

    if(inputBrand && prevBrand) {
        inputBrand.addEventListener('input', function() {
            let val = this.value.trim();
            if(val && !val.startsWith('@')) val = '@' + val.replace(/\s+/g, '_').toLowerCase();
            prevBrand.textContent = val || '@mazzbot_ads';
        });
    }

    if(inputCaption && prevCaption) {
        inputCaption.addEventListener('input', function() {
            prevCaption.textContent = this.value || 'Promo terbatas! Langsung klik keranjang kuning atau link di bawah. #promoshopee';
        });
    }

    if(inputCta && prevCta) {
        inputCta.addEventListener('change', function() {
            prevCta.textContent = this.value || 'Shop Now';
        });
    }

    if(uploadMedia && previewMediaArea) {
        uploadMedia.addEventListener('change', function(event) {
            const file = event.target.files[0];
            if (file) {
                const fileURL = URL.createObjectURL(file);
                if (file.type.startsWith('video/')) {
                    previewMediaArea.innerHTML = `<video src="${fileURL}" autoplay loop muted style="width: 100%; height: 100%; object-fit: cover;"></video>`;
                } else if (file.type.startsWith('image/')) {
                    previewMediaArea.innerHTML = `<img src="${fileURL}" style="width: 100%; height: 100%; object-fit: cover;">`;
                }
            } else {
                previewMediaArea.innerHTML = '<i class="fa-solid fa-play fs-1 text-secondary opacity-50"></i>';
            }
        });
    }
});
</script>

<?php include 'footer.php'; ?>