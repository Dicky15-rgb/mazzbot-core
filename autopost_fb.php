<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require 'koneksi.php';
// NANTI KITA BUAT FILE INI SETELAH SEMUA SIAP
// require 'meta_pusher.php';

if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }

$user_aktif = $_SESSION['username'];
$notif = '';

if (isset($_SESSION['notif_pesan'])) {
    $notif = $_SESSION['notif_pesan'];
    unset($_SESSION['notif_pesan']); 
}

$fb_access_token = "";
$daftar_akun_iklan = [];
$daftar_halaman = [];
$page_name_default = "Halaman FB Anda";

// 🚀 TARIK KREDENSIAL & DATA REAL DARI API META 🚀
$q_meta = $conn->query("SELECT fb_access_token FROM pengguna WHERE username = '$user_aktif'");
if ($q_meta && $q_meta->num_rows > 0) {
    $data_meta = $q_meta->fetch_assoc();
    if (!empty($data_meta['fb_access_token'])) {
        $fb_access_token = $data_meta['fb_access_token'];
        
        // 1. Tarik Data Akun Iklan (Ad Accounts)
        $api_url = "https://graph.facebook.com/v19.0/me/adaccounts?fields=account_id,name,account_status&access_token=" . $fb_access_token;
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $api_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $data_fb = json_decode(curl_exec($ch), true);
        curl_close($ch);
        if (isset($data_fb['data'])) { $daftar_akun_iklan = $data_fb['data']; }

        // 2. Tarik Data Halaman (Fanspage)
        $api_pages_url = "https://graph.facebook.com/v19.0/me/accounts?fields=id,name&access_token=" . $fb_access_token;
        $ch2 = curl_init();
        curl_setopt($ch2, CURLOPT_URL, $api_pages_url);
        curl_setopt($ch2, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch2, CURLOPT_SSL_VERIFYPEER, false);
        $data_pages = json_decode(curl_exec($ch2), true);
        curl_close($ch2);
        if (isset($data_pages['data'])) { $daftar_halaman = $data_pages['data']; }
    }
}

if (isset($_POST['hapus_riwayat'])) {
    $id_hapus = (int)$_POST['id_hapus'];
    $conn->query("DELETE FROM riwayat_ads WHERE id = $id_hapus AND username = '$user_aktif'");
    $_SESSION['notif_pesan'] = "<div class='alert alert-success fw-bold d-flex align-items-center' style='border-radius: 16px; padding: 15px 20px; border: 1px solid rgba(16, 185, 129, 0.3); background: rgba(16, 185, 129, 0.1); color: #10b981;'><i class='fa-solid fa-trash-can fs-4 me-3'></i> <div>Riwayat iklan Facebook berhasil dihapus.</div></div>";
    header("Location: autopost_fb.php");
    exit;
}

if (isset($_POST['kirim_ads'])) {
    $nama_kampanye = trim($_POST['nama_kampanye']);
    $akun_pembayar = trim($_POST['akun_pembayar']); 
    $page_id = trim($_POST['page_id']); 
    $target_lokasi = trim($_POST['target_lokasi']);
    $daily_budget = preg_replace('/[^0-9]/', '', $_POST['daily_budget']); 
    $umur_min = trim($_POST['umur_min']);
    $umur_max = trim($_POST['umur_max']);
    $target_interest = trim($_POST['target_interest'] ?? '');
    $pixel_id = trim($_POST['pixel_id'] ?? '');
    $placement = trim($_POST['placement']);
    $ad_link = trim($_POST['ad_link']);
    $cta_button = trim($_POST['cta_button']);
    $pesan = trim($_POST['pesan']); 
    
    // TANGKAP DATA TANGGAL
    $tgl_mulai = trim($_POST['tgl_mulai']);
    $tgl_selesai = trim($_POST['tgl_selesai']);
    
    $url_media = '';
    if (isset($_FILES['file_media']) && $_FILES['file_media']['error'] == 0) {
        $target_dir = "uploads/campaigns/";
        if (!is_dir($target_dir)) { mkdir($target_dir, 0775, true); }
        $ext = strtolower(pathinfo($_FILES['file_media']['name'], PATHINFO_EXTENSION));
        $nama_baru = "FB_ADS_" . strtoupper($user_aktif) . "_" . time() . "_" . rand(100,999) . "." . $ext;
        
        if (move_uploaded_file($_FILES['file_media']['tmp_name'], $target_dir . $nama_baru)) {
            $protokol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
            $url_media = $protokol . $_SERVER['HTTP_HOST'] . "/" . $target_dir . $nama_baru;
        }
    } else {
        $url_media = trim($_POST['url_gambar']);
    }

    if (empty($fb_access_token) || empty($akun_pembayar) || empty($page_id)) {
        $notif = "<div class='alert alert-danger fw-bold text-center' style='border-radius: 16px; padding: 20px;'>Data tidak lengkap atau Meta belum terhubung!</div>";
    } elseif (!empty($url_media) && !empty($ad_link) && !empty($daily_budget)) {
        
        // SIMULASI SUKSES (KARENA meta_pusher.php BELUM AKTIF)
        $ad_id = rand(100000, 999999);
        $stmt = $conn->prepare("INSERT INTO riwayat_ads (username, act_id, ad_id, nama_kampanye, placement, budget, target_interest, pixel_id, media_url, link_tujuan, caption_iklan, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Menunggu API')");
        $stmt->bind_param("sssssisssss", $user_aktif, $akun_pembayar, $ad_id, $nama_kampanye, $placement, $daily_budget, $target_interest, $pixel_id, $url_media, $ad_link, $pesan);
        $stmt->execute();
        
        $_SESSION['notif_pesan'] = "<div class='alert alert-primary fw-bold d-flex align-items-center' style='border-radius: 16px; padding: 15px 20px; border: 1px solid rgba(13, 110, 253, 0.3); background: rgba(13, 110, 253, 0.1); color: #0d6efd;'>
                    <i class='fa-brands fa-facebook fs-3 me-3'></i> 
                    <div>[MODE SIMULASI] Data Iklan Meta (FB) berhasil disimpan! Menunggu Engine API aktif.</div>
                  </div>";
        header("Location: autopost_fb.php");
        exit; 
    } else {
        $notif = "<div class='alert alert-warning fw-bold' style='border-radius: 16px; border: 1px solid rgba(245, 158, 11, 0.3); background: rgba(245, 158, 11, 0.1); color: #f59e0b;'>Lengkapi semua kolom bertanda bintang (*)!</div>";
    }
}

$data_riwayat = [];
$q_riwayat = @$conn->query("SELECT * FROM riwayat_ads WHERE username = '$user_aktif' AND placement = 'facebook' ORDER BY id DESC LIMIT 15");
if($q_riwayat && $q_riwayat->num_rows > 0) {
    while($row = $q_riwayat->fetch_assoc()) { $data_riwayat[] = $row; }
}

include 'header.php';
include 'sidebar.php';
?>

<style>
    .nav-pills-custom { background: rgba(15, 23, 42, 0.4); padding: 8px; border-radius: 16px; display: inline-flex; border: 1px solid rgba(255, 255, 255, 0.05); }
    .nav-pills-custom .nav-link { color: #94a3b8; border-radius: 10px; margin-right: 5px; padding: 10px 25px; transition: all 0.3s ease; }
    .nav-pills-custom .nav-link.active { background: linear-gradient(135deg, #0d6efd 0%, #0dcaf0 100%); color: #fff; box-shadow: 0 4px 15px rgba(13, 110, 253, 0.3); }
    .card-ads { background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 20px; padding: 30px; margin-bottom: 25px; box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2); }
    .input-ads { background: rgba(0, 0, 0, 0.3) !important; border: 1px solid rgba(255, 255, 255, 0.1) !important; color: #f8fafc !important; border-radius: 12px; transition: all 0.3s ease; }
    .input-ads:focus { border-color: #0d6efd !important; box-shadow: 0 0 0 4px rgba(13, 110, 253, 0.15) !important; background: rgba(0, 0, 0, 0.5) !important; }
    
    /* CSS AJAIB UNTUK MEMUNCULKAN IKON KALENDER DI DARK MODE */
    input[type="date"]::-webkit-calendar-picker-indicator {
        filter: invert(1);
        cursor: pointer;
        opacity: 0.8;
    }
    input[type="date"]::-webkit-calendar-picker-indicator:hover {
        opacity: 1;
    }

    .input-ads::file-selector-button { background: rgba(255, 255, 255, 0.1); border: none; color: #fff; padding: 8px 16px; border-radius: 8px; margin-right: 15px; transition: 0.3s; cursor: pointer; }
    .input-ads::file-selector-button:hover { background: rgba(13, 110, 253, 0.2); color: #0d6efd; }
    .label-premium { color: #cbd5e1; font-weight: 700; font-size: 0.75rem; letter-spacing: 0.8px; margin-bottom: 8px; display: block; }
    .btn-publish { background: linear-gradient(135deg, #0d6efd 0%, #0dcaf0 100%); color: #fff; border: none; border-radius: 16px; transition: all 0.3s ease; }
    .btn-publish:hover { transform: translateY(-3px); box-shadow: 0 15px 30px rgba(13, 110, 253, 0.4); color: #fff; }
    
    /* CSS FACEBOOK LIVE PREVIEW NATIVE */
    .fb-preview-wrapper { width: 100%; display: flex; justify-content: center; }
    .fb-preview-card { width: 100%; max-width: 380px; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15); font-family: Segoe UI, Helvetica, Arial, sans-serif; color: #050505; transition: all 0.3s ease; border: 1px solid #ced0d4;}
    .fb-header { padding: 12px 16px 0px 16px; display: flex; align-items: center; margin-bottom: 12px;}
    .fb-avatar { width: 40px; height: 40px; border-radius: 50%; background: #e4e6eb; margin-right: 10px; flex-shrink: 0; display:flex; justify-content:center; align-items:center; overflow: hidden;}
    .fb-page-name { font-weight: 600; font-size: 14px; color: #050505; line-height: 1.2; }
    .fb-sponsored { font-size: 12px; color: #65676b; display: flex; align-items: center; margin-top: 2px;}
    .fb-caption { padding: 0 16px 12px 16px; font-size: 14px; white-space: pre-wrap; line-height: 1.4; color: #050505; }
    
    .fb-media { width: 100%; height: 300px; background: #f0f2f5; display: flex; align-items: center; justify-content: center; overflow: hidden; position: relative; border-top: 1px solid #ced0d4; border-bottom: 1px solid #ced0d4;}
    .fb-media img, .fb-media video { width: 100%; height: 100%; object-fit: cover; }
    
    .fb-link-bar { background: #f0f2f5; padding: 10px 16px; display: flex; justify-content: space-between; align-items: center; }
    .fb-link-domain { font-size: 11px; color: #65676b; text-transform: uppercase; margin-bottom: 2px; display: block; }
    .fb-link-title { font-weight: 600; font-size: 15px; color: #050505; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 180px; }
    .fb-cta-btn { background: #e4e6eb; border: none; border-radius: 6px; padding: 6px 12px; font-weight: 600; font-size: 13px; color: #050505; }
    .fb-stats { padding: 8px 16px; font-size: 13px; color: #65676b; display: flex; justify-content: space-between; align-items: center;}
    .fb-actions { display: flex; padding: 4px 16px; border-top: 1px solid #ced0d4; margin: 0 16px; color: #65676b; font-weight: 600; font-size: 14px; justify-content: space-between; }
    .fb-action-item { flex: 1; display: flex; align-items: center; justify-content: center; gap: 8px; cursor: pointer; padding: 6px 0; border-radius: 4px;}
    .fb-action-item:hover { background: #f2f2f2; }
</style>

<div class="main-wrapper">
    <div class="mb-5 d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3">
        <div>
            <h3 class="fw-bold text-white mb-2"><i class="fa-brands fa-facebook me-2" style="color: #0d6efd;"></i> Facebook Ads Studio</h3>
            <p class="text-dim small mb-0">Atur targeting cerdas & pantau preview Iklan Facebook Feed secara Live.</p>
        </div>
        <a href="hubungkan_ads.php" class="btn btn-outline-primary rounded-pill fw-bold px-4 py-2" style="border-width: 2px;">
            <i class="fa-solid fa-layer-group me-2"></i> Kelola Akun Iklan
        </a>
    </div>

    <?= $notif ?>

    <div class="text-center text-md-start">
        <ul class="nav nav-pills nav-pills-custom mb-5" id="adsTab" role="tablist">
            <li class="nav-item"><button class="nav-link active fw-bold" data-bs-toggle="pill" data-bs-target="#buat" type="button" role="tab"><i class="fa-solid fa-pen-to-square me-2"></i> Buat Iklan FB Baru</button></li>
            <li class="nav-item"><button class="nav-link fw-bold" data-bs-toggle="pill" data-bs-target="#riwayat" type="button" role="tab"><i class="fa-solid fa-clock-rotate-left me-2"></i> Riwayat Iklan FB</button></li>
        </ul>
    </div>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="buat" role="tabpanel">
            <div class="row g-4">
                <div class="col-lg-7">
                    <form action="" method="POST" enctype="multipart/form-data">
                        
                        <div class="card-ads border-top border-primary border-3">
                            <h6 class="text-white fw-bold mb-4"><i class="fa-solid fa-bullhorn text-primary me-2"></i> 1. Pengaturan Kampanye & Pembayaran FB</h6>
                            
                            <div class="mb-4">
                                <label class="label-premium">PILIH AKUN IKLAN PEMBAYAR *</label>
                                <select name="akun_pembayar" class="form-select input-ads py-2 fw-bold text-primary" required>
                                    <option value="">-- Pilih Akun Meta Ads --</option>
                                    <?php 
                                    if(!empty($daftar_akun_iklan)) {
                                        foreach($daftar_akun_iklan as $akun) {
                                            $act_id = $akun['account_id'];
                                            $nama_akun = $akun['name'] ?? 'Akun Tanpa Nama';
                                            $status = (isset($akun['account_status']) && $akun['account_status'] == 1) ? '' : ' (Nonaktif)';
                                            echo "<option value='{$act_id}'>{$nama_akun} - ID: {$act_id}{$status}</option>";
                                        }
                                    } else {
                                        echo "<option value='' disabled>Tidak ada akun terdeteksi. Hubungkan FB dulu.</option>";
                                    }
                                    ?>
                                </select>
                            </div>

                            <div class="row g-4">
                                <div class="col-md-6">
                                    <label class="label-premium">NAMA KAMPANYE *</label>
                                    <input type="text" name="nama_kampanye" id="liveCampaignName" class="form-control input-ads py-2" placeholder="Cth: Promo TopUp Spesial" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="label-premium">PILIH FANSPAGE (FB) *</label>
                                    <select name="page_id" id="livePageSelect" class="form-select input-ads py-2 fw-bold text-white" required>
                                        <option value="">-- Pilih Halaman FB --</option>
                                        <?php 
                                        if(!empty($daftar_halaman)) {
                                            foreach($daftar_halaman as $page) {
                                                echo "<option value='{$page['id']}' data-name='" . htmlspecialchars($page['name']) . "'>" . htmlspecialchars($page['name']) . "</option>";
                                            }
                                        } else {
                                            echo "<option value='' disabled>Tidak ada Halaman ditemukan.</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="card-ads border-top border-success border-3">
                            <h6 class="text-white fw-bold mb-4"><i class="fa-solid fa-crosshairs text-success me-2"></i> 2. Target FB & Anggaran</h6>
                            
                            <div class="row g-4 mb-4">
                                <div class="col-md-6">
                                    <label class="label-premium">PENEMPATAN IKLAN *</label>
                                    <select name="placement" class="form-select input-ads py-2 text-white bg-dark">
                                        <option value="facebook">Utamakan Facebook Feed & Beranda</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="label-premium">TARGET WILAYAH NEGARA *</label>
                                    <select name="target_lokasi" class="form-select input-ads py-2 text-warning fw-bold" required>
                                        <option value="ID">Indonesia (Seluruh)</option>
                                        <option value="KH">Kamboja (Cambodia)</option>
                                        <option value="MY">Malaysia</option>
                                        <option value="SG">Singapura</option>
                                        <option value="TH">Thailand</option>
                                    </select>
                                </div>
                            </div>

                            <div class="row g-4 mb-4">
                                <div class="col-md-6">
                                    <label class="label-premium">BUDGET HARIAN (RP) *</label>
                                    <input type="number" name="daily_budget" class="form-control input-ads py-2 fw-bold text-success" placeholder="Min: 20000" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="label-premium">MIN UMUR</label>
                                    <select name="umur_min" class="form-select input-ads py-2"><option value="18">18</option><option value="21">21</option><option value="25">25</option></select>
                                </div>
                                <div class="col-md-3">
                                    <label class="label-premium">MAX UMUR</label>
                                    <select name="umur_max" class="form-select input-ads py-2"><option value="65">65+</option><option value="50">50</option><option value="40">40</option></select>
                                </div>
                            </div>

                            <hr class="border-secondary opacity-25 my-4">
                            <div class="row g-4 mb-4">
                                <div class="col-md-7">
                                    <label class="label-premium">DETAIL TARGETING (MINAT/INTEREST)</label>
                                    <input type="text" name="target_interest" class="form-control input-ads py-2" placeholder="Cth: Esports, Mobile Legends" list="interestList">
                                    <datalist id="interestList">
                                        <option value="Mobile Legends: Bang Bang">
                                        <option value="Esports">
                                        <option value="Online games">
                                        <option value="Video game console">
                                    </datalist>
                                    <div class="small text-dim mt-1"><i class="fa-solid fa-circle-info"></i> Kosongkan jika ingin target luas (Broad).</div>
                                </div>
                                <div class="col-md-5">
                                    <label class="label-premium text-warning"><i class="fa-solid fa-code me-1"></i> FACEBOOK PIXEL ID</label>
                                    <input type="text" name="pixel_id" class="form-control input-ads py-2 text-warning fw-bold" placeholder="Masukkan ID Pixel">
                                </div>
                            </div>

                            <hr class="border-secondary opacity-25 my-4">
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <label class="label-premium text-info"><i class="fa-regular fa-calendar-check me-1"></i> TANGGAL MULAI *</label>
                                    <input type="date" name="tgl_mulai" class="form-control input-ads py-2 fw-bold" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="label-premium text-info"><i class="fa-regular fa-calendar-xmark me-1"></i> TANGGAL SELESAI</label>
                                    <input type="date" name="tgl_selesai" class="form-control input-ads py-2 fw-bold" placeholder="Bisa Dikosongkan">
                                    <div class="small text-dim mt-1">Kosongkan jika iklan berjalan tanpa batas.</div>
                                </div>
                            </div>

                        </div>

                        <div class="card-ads border-top border-warning border-3 mb-4">
                            <h6 class="text-white fw-bold mb-4"><i class="fa-solid fa-image text-warning me-2"></i> 3. Materi Iklan FB</h6>
                            
                            <div class="mb-4">
                                <label class="label-premium">TEKS IKLAN / CAPTION *</label>
                                <textarea name="pesan" id="liveCaption" class="form-control input-ads py-2" rows="4" placeholder="Tulis penawaran menarik di sini..." required></textarea>
                            </div>

                            <div class="row g-4 mb-4">
                                <div class="col-md-7">
                                    <label class="label-premium">LINK TUJUAN (WEBSITE) *</label>
                                    <input type="url" name="ad_link" id="liveLink" class="form-control input-ads py-2" placeholder="https://dqstore.xyz/..." required>
                                </div>
                                <div class="col-md-5">
                                    <label class="label-premium">TOMBOL (CTA) *</label>
                                    <select name="cta_button" id="liveCta" class="form-select input-ads py-2">
                                        <option value="LEARN_MORE">Selengkapnya</option>
                                        <option value="SHOP_NOW">Beli Sekarang</option>
                                        <option value="CONTACT_US">Hubungi Kami</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label class="label-premium">UPLOAD MATERI (GAMBAR/VIDEO) *</label>
                                <input type="file" name="file_media" id="liveMedia" class="form-control input-ads py-2" accept="image/*,video/mp4">
                            </div>
                            
                            <div class="position-relative mb-4 text-center">
                                <hr class="border-secondary opacity-25">
                                <span class="position-absolute top-50 start-50 translate-middle px-3 text-dim small fw-bold" style="background-color: #121b2d;">ATAU PASTE URL EKSTERNAL</span>
                            </div>

                            <div class="mb-2">
                                <input type="url" name="url_gambar" id="liveMediaUrl" class="form-control input-ads py-2" placeholder="https://domain.com/gambar.jpg">
                            </div>
                        </div>

                        <button type="submit" name="kirim_ads" class="btn btn-publish w-100 fw-bold py-3 fs-5 mb-5 mb-lg-0">
                            <i class="fa-brands fa-facebook me-2"></i> PUBLIKASIKAN IKLAN FB SEKARANG
                        </button>
                    </form>
                </div>

                <div class="col-lg-5">
                    <div class="sticky-top" style="top: 100px; z-index: 5;">
                        <h6 class="fw-bold mb-3 text-uppercase text-center" style="color: #94a3b8; letter-spacing: 1px;"><i class="fa-regular fa-eye me-2 text-info"></i> Live Ad Preview</h6>
                        
                        <div class="fb-preview-wrapper">
                            <div class="fb-preview-card mb-3">
                                <div class="fb-header">
                                    <div class="fb-avatar" id="previewAvatar">
                                        <img src="https://ui-avatars.com/api/?name=MB&background=1877F2&color=fff" style="width:100%; border-radius:50%;">
                                    </div>
                                    <div style="flex: 1;">
                                        <div class="fb-page-name" id="previewPageName">Halaman FB Anda</div>
                                        <div class="fb-sponsored">Bersponsor &middot; <i class="fa-solid fa-earth-americas ms-1" style="font-size: 11px; margin-top:1px;"></i></div>
                                    </div>
                                    <div style="color: #65676b; cursor: pointer; padding: 5px;"><i class="fa-solid fa-ellipsis"></i></div>
                                </div>

                                <div class="fb-caption" id="previewCaption">Tulis penawaran menarik di sini...</div>

                                <div class="fb-media" id="previewMediaContainer">
                                    <i class="fa-regular fa-image text-secondary" style="font-size: 3rem;" id="defaultMediaIcon"></i>
                                    <img id="previewImage" src="" style="display:none;">
                                    <video id="previewVideo" style="display:none;" controls autoplay muted loop></video>
                                </div>

                                <div class="fb-link-bar">
                                    <div style="flex: 1; overflow: hidden; padding-right: 10px;">
                                        <span class="fb-link-domain" id="previewDomain">WEBSITE.COM</span>
                                        <div class="fb-link-title" id="previewTitle">Promo TopUp Spesial</div>
                                    </div>
                                    <button class="fb-cta-btn" id="previewCtaBtn">Selengkapnya</button>
                                </div>
                                
                                <div class="fb-stats">
                                    <div><i class="fa-solid fa-thumbs-up" style="color:#1877F2; background: #fff; border-radius: 50%; padding:2px; font-size:12px;"></i> <i class="fa-solid fa-heart" style="color:#f93; background: #fff; border-radius: 50%; padding:2px; font-size:12px; margin-left:-6px;"></i> 1,2 rb</div>
                                    <div>120 Komentar &middot; 45 Kali dibagikan</div>
                                </div>

                                <div class="fb-actions pb-2">
                                    <div class="fb-action-item"><i class="fa-regular fa-thumbs-up fs-6"></i> Suka</div>
                                    <div class="fb-action-item"><i class="fa-regular fa-message fs-6"></i> Komentar</div>
                                    <div class="fb-action-item"><i class="fa-solid fa-share fs-6"></i> Bagikan</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="text-dim small text-center px-4">
                            <i class="fa-solid fa-circle-check text-success me-1"></i> Preview ini dirancang menyerupai antarmuka Facebook Mobile dengan rasio dinamis.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="riwayat" role="tabpanel">
            <div class="card-ads">
                <h5 class="text-white fw-bold mb-4">Riwayat Kampanye Facebook Ads</h5>
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle border-secondary" style="--bs-table-bg: transparent;">
                        <thead>
                            <tr class="text-secondary small" style="border-bottom: 2px solid rgba(255,255,255,0.1);">
                                <th class="py-3">TANGGAL</th>
                                <th class="py-3">NAMA KAMPANYE</th>
                                <th class="py-3">BUDGET (RP)</th>
                                <th class="py-3">STATUS</th>
                                <th class="py-3 text-end">AKSI</th>
                            </tr>
                        </thead>
                        <tbody style="border-top: none;">
                            <?php foreach($data_riwayat as $row): ?>
                            <tr style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                                <td class="small py-3 text-dim"><?= date('d/m/y H:i', strtotime($row['dibuat_pada'] ?? 'now')) ?></td>
                                <td class="fw-bold text-white py-3"><?= htmlspecialchars($row['nama_kampanye'] ?? '') ?></td>
                                <td class="text-success fw-bold py-3"><?= number_format($row['budget'] ?? 0,0,',','.') ?></td>
                                <td class="py-3">
                                    <?php if($row['status'] == 'Live Review' || $row['status'] == 'Menunggu API'): ?>
                                        <span class="badge px-3 py-2 rounded-pill fw-bold" style="background: rgba(245, 158, 11, 0.2); color: #fbd38d; border: 1px solid rgba(245, 158, 11, 0.4);"><i class="fa-solid fa-satellite-dish me-1"></i> Ditinjau Meta</span>
                                    <?php elseif($row['status'] == 'ACTIVE'): ?>
                                        <span class="badge px-3 py-2 rounded-pill fw-bold" style="background: rgba(16, 185, 129, 0.2); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.4);"><i class="fa-solid fa-circle-check me-1"></i> Tayang (Aktif)</span>
                                    <?php elseif($row['status'] == 'DITOLAK'): ?>
                                        <span class="badge px-3 py-2 rounded-pill fw-bold" style="background: rgba(239, 68, 68, 0.2); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.4);"><i class="fa-solid fa-triangle-exclamation me-1"></i> Ditolak</span>
                                    <?php elseif($row['status'] == 'PAUSED'): ?>
                                        <span class="badge px-3 py-2 rounded-pill fw-bold" style="background: rgba(100, 116, 139, 0.2); color: #cbd5e1; border: 1px solid rgba(100, 116, 139, 0.4);"><i class="fa-solid fa-pause me-1"></i> Dihentikan</span>
                                    <?php else: ?>
                                        <span class="badge px-3 py-2 rounded-pill fw-bold" style="background: rgba(100, 116, 139, 0.2); color: #cbd5e1; border: 1px solid rgba(100, 116, 139, 0.4);"><?= htmlspecialchars($row['status']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-nowrap py-3 text-end">
                                    <form action="" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus riwayat kampanye ini?');">
                                        <input type="hidden" name="id_hapus" value="<?= $row['id'] ?>">
                                        <button type="submit" name="hapus_riwayat" class="btn btn-sm btn-outline-danger rounded-pill px-3" title="Hapus">
                                            <i class="fa-solid fa-trash-can"></i> Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(empty($data_riwayat)): ?>
                                <tr><td colspan="5" class="text-center text-dim py-5"><i class="fa-solid fa-folder-open fs-1 mb-3 d-block opacity-50"></i> Belum ada riwayat iklan Facebook.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const inputCaption = document.getElementById('liveCaption');
    const inputLink = document.getElementById('liveLink');
    const inputMedia = document.getElementById('liveMedia');
    const inputMediaUrl = document.getElementById('liveMediaUrl');
    const inputCampaign = document.getElementById('liveCampaignName');
    const selectPage = document.getElementById('livePageSelect');
    const selectCta = document.getElementById('liveCta');

    const previewCaption = document.getElementById('previewCaption');
    const previewDomain = document.getElementById('previewDomain');
    const previewImage = document.getElementById('previewImage');
    const previewVideo = document.getElementById('previewVideo');
    const previewTitle = document.getElementById('previewTitle');
    const previewPageName = document.getElementById('previewPageName');
    const previewAvatar = document.getElementById('previewAvatar');
    const previewCtaBtn = document.getElementById('previewCtaBtn');
    const defaultMediaIcon = document.getElementById('defaultMediaIcon');

    inputCaption.addEventListener('input', function() {
        previewCaption.textContent = this.value || 'Tulis penawaran menarik di sini...';
    });

    inputLink.addEventListener('input', function() {
        try {
            if (this.value) {
                let url = new URL(this.value);
                previewDomain.textContent = url.hostname.replace('www.', '').toUpperCase();
            } else {
                previewDomain.textContent = 'WEBSITE.COM';
            }
        } catch (e) {
            previewDomain.textContent = 'WEBSITE.COM';
        }
    });

    inputCampaign.addEventListener('input', function() {
        previewTitle.textContent = this.value || 'Promo TopUp Spesial';
    });

    selectPage.addEventListener('change', function() {
        let selectedOption = this.options[this.selectedIndex];
        let pageName = selectedOption.getAttribute('data-name');
        if(pageName) {
            previewPageName.textContent = pageName;
            previewAvatar.innerHTML = `<img src="https://ui-avatars.com/api/?name=${encodeURIComponent(pageName)}&background=1877F2&color=fff&font-size=0.4" style="width:100%; border-radius:50%;">`;
        }
    });

    selectCta.addEventListener('change', function() {
        let ctaText = "Selengkapnya";
        if (this.value === "SHOP_NOW") ctaText = "Beli Sekarang";
        if (this.value === "CONTACT_US") ctaText = "Hubungi Kami";
        previewCtaBtn.textContent = ctaText;
    });

    function renderMedia(url, isVideo) {
        defaultMediaIcon.style.display = 'none';
        if (isVideo) {
            previewImage.style.display = 'none';
            previewVideo.style.display = 'block';
            previewVideo.src = url;
        } else {
            previewVideo.style.display = 'none';
            previewVideo.pause();
            previewImage.style.display = 'block';
            previewImage.src = url;
        }
    }

    inputMedia.addEventListener('change', function(event) {
        const file = event.target.files[0];
        if (file) {
            inputMediaUrl.value = ""; 
            const objectUrl = URL.createObjectURL(file);
            renderMedia(objectUrl, file.type.startsWith('video/'));
        }
    });

    inputMediaUrl.addEventListener('input', function() {
        if(this.value) {
            inputMedia.value = ""; 
            renderMedia(this.value, this.value.match(/\.(mp4|webm|ogg)$/i));
        }
    });
});
</script>

<?php include 'footer.php'; ?>