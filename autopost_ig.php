<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require 'koneksi.php';
require 'meta_pusher.php';

if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }

$user_aktif = $_SESSION['username'];
$notif = '';

if (isset($_SESSION['notif_pesan'])) {
    $notif = $_SESSION['notif_pesan'];
    unset($_SESSION['notif_pesan']); 
}

// =========================================================
// TARIK DATA TOKEN, AKUN IKLAN & DAFTAR FANSPAGE
// =========================================================
$fb_access_token = "";
$daftar_akun_iklan = [];
$daftar_halaman = [];
$ig_name_default = "Akun IG Anda";

// Variabel penangkap error dari Meta
$error_api_akun = "";
$error_api_page = "";

$q_meta = $conn->query("SELECT fb_access_token FROM pengguna WHERE username = '$user_aktif'");
if ($q_meta && $q_meta->num_rows > 0) {
    $data_meta = $q_meta->fetch_assoc();
    if (!empty($data_meta['fb_access_token'])) {
        $fb_access_token = $data_meta['fb_access_token'];
        
        // 1. Tarik Akun Iklan
        $api_url = "https://graph.facebook.com/v19.0/me/adaccounts?fields=account_id,name,account_status&access_token=" . $fb_access_token;
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $api_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $res_akun = curl_exec($ch);
        curl_close($ch);
        $data_fb = json_decode($res_akun, true);
        
        if (isset($data_fb['data'])) { 
            $daftar_akun_iklan = $data_fb['data']; 
        } elseif (isset($data_fb['error'])) {
            $error_api_akun = $data_fb['error']['message'];
        }

        // 2. Tarik Daftar Halaman
        $api_pages_url = "https://graph.facebook.com/v19.0/me/accounts?fields=id,name&access_token=" . $fb_access_token;
        $ch2 = curl_init();
        curl_setopt($ch2, CURLOPT_URL, $api_pages_url);
        curl_setopt($ch2, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch2, CURLOPT_SSL_VERIFYPEER, false);
        $res_pages = curl_exec($ch2);
        curl_close($ch2);
        $data_pages = json_decode($res_pages, true);
        
        if (isset($data_pages['data'])) { 
            $daftar_halaman = $data_pages['data']; 
        } elseif (isset($data_pages['error'])) {
            $error_api_page = $data_pages['error']['message'];
        }
    }
}

if (isset($_POST['hapus_riwayat'])) {
    $id_hapus = (int)$_POST['id_hapus'];
    $conn->query("DELETE FROM riwayat_ads WHERE id = $id_hapus AND username = '$user_aktif'");
    $_SESSION['notif_pesan'] = "<div class='alert alert-success fw-bold d-flex align-items-center' style='border-radius: 16px; padding: 15px 20px; border: 1px solid rgba(16, 185, 129, 0.3); background: rgba(16, 185, 129, 0.1); color: #10b981;'><i class='fa-solid fa-trash-can fs-4 me-3'></i> <div>Riwayat iklan Instagram berhasil dihapus.</div></div>";
    header("Location: autopost_ig.php");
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
    
    $url_media = '';
    if (isset($_FILES['file_media']) && $_FILES['file_media']['error'] == 0) {
        $target_dir = "uploads/campaigns/";
        if (!is_dir($target_dir)) { mkdir($target_dir, 0775, true); }
        $ext = strtolower(pathinfo($_FILES['file_media']['name'], PATHINFO_EXTENSION));
        $nama_baru = "IG_ADS_" . strtoupper($user_aktif) . "_" . time() . "_" . rand(100,999) . "." . $ext;
        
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
        
        $data_iklan = [
            'nama_kampanye' => 'IG - ' . $nama_kampanye, 
            'page_id' => $page_id,
            'budget' => (int)$daily_budget,
            'target_lokasi' => $target_lokasi,
            'umur_min' => (int)$umur_min,
            'umur_max' => (int)$umur_max,
            'target_interest' => $target_interest, 
            'pixel_id' => $pixel_id, 
            'placement' => $placement,
            'media_url' => $url_media,
            'link_tujuan' => $ad_link,
            'pesan' => $pesan,
            'cta_button' => $cta_button
        ];

        $push_to_meta = terbitkanIklanMeta($akun_pembayar, $fb_access_token, $data_iklan);

        if ($push_to_meta['status'] == 'sukses') {
            preg_match('/ID: (\d+)/', $push_to_meta['pesan'], $matches);
            $ad_id = $matches[1] ?? null;

            $stmt = $conn->prepare("INSERT INTO riwayat_ads (username, act_id, ad_id, nama_kampanye, placement, budget, target_interest, pixel_id, media_url, link_tujuan, caption_iklan, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Live Review')");
            $stmt->bind_param("sssssisssss", $user_aktif, $akun_pembayar, $ad_id, $data_iklan['nama_kampanye'], $placement, $daily_budget, $target_interest, $pixel_id, $url_media, $ad_link, $pesan);
            $stmt->execute();
            
            $_SESSION['notif_pesan'] = "<div class='alert alert-primary fw-bold d-flex align-items-center' style='border-radius: 16px; padding: 15px 20px; border: 1px solid rgba(225, 48, 108, 0.3); background: rgba(225, 48, 108, 0.1); color: #E1306C;'>
                        <i class='fa-brands fa-instagram fs-3 me-3'></i> 
                        <div>MANTAP! Iklan Instagram berhasil ditembak ke API Meta.</div>
                      </div>";
            header("Location: autopost_ig.php");
            exit; 
            
        } else {
            $notif = "<div class='alert alert-danger fw-bold' style='border-radius: 16px; border: 1px solid rgba(239, 68, 68, 0.3); background: rgba(239, 68, 68, 0.1); color: #ef4444;'>
                        <i class='fa-solid fa-triangle-exclamation me-2'></i> API Ditolak Meta: <br><small>" . $push_to_meta['pesan'] . "</small>
                      </div>";
        }
    } else {
        $notif = "<div class='alert alert-warning fw-bold' style='border-radius: 16px; border: 1px solid rgba(245, 158, 11, 0.3); background: rgba(245, 158, 11, 0.1); color: #f59e0b;'>Lengkapi semua kolom bertanda bintang (*)!</div>";
    }
}

if (!empty($fb_access_token)) {
    $q_sync = $conn->query("SELECT id, ad_id FROM riwayat_ads WHERE username = '$user_aktif' AND status = 'Live Review' AND ad_id IS NOT NULL");
    if ($q_sync && $q_sync->num_rows > 0) {
        while ($row_sync = $q_sync->fetch_assoc()) {
            $id_db = $row_sync['id'];
            $ad_id = $row_sync['ad_id'];
            
            $url_cek = "https://graph.facebook.com/v19.0/{$ad_id}?fields=effective_status&access_token={$fb_access_token}";
            $ch_cek = curl_init($url_cek);
            curl_setopt($ch_cek, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch_cek, CURLOPT_SSL_VERIFYPEER, false);
            $res_cek = json_decode(curl_exec($ch_cek), true);
            curl_close($ch_cek);
            
            if (isset($res_cek['effective_status'])) {
                $status_meta = $res_cek['effective_status'];
                if ($status_meta == 'ACTIVE') {
                    $conn->query("UPDATE riwayat_ads SET status = 'ACTIVE' WHERE id = $id_db");
                } elseif (in_array($status_meta, ['DISAPPROVED', 'REJECTED'])) {
                    $conn->query("UPDATE riwayat_ads SET status = 'DITOLAK' WHERE id = $id_db");
                } elseif (in_array($status_meta, ['PAUSED', 'CAMPAIGN_PAUSED', 'ADSET_PAUSED'])) {
                    $conn->query("UPDATE riwayat_ads SET status = 'PAUSED' WHERE id = $id_db");
                }
            }
        }
    }
}

$data_riwayat = [];
$q_riwayat = @$conn->query("SELECT * FROM riwayat_ads WHERE username = '$user_aktif' AND placement != 'facebook' ORDER BY id DESC LIMIT 15");
if($q_riwayat && $q_riwayat->num_rows > 0) {
    while($row = $q_riwayat->fetch_assoc()) { $data_riwayat[] = $row; }
}

include 'header.php';
include 'sidebar.php';
?>

<style>
    .nav-pills-custom { background: rgba(15, 23, 42, 0.4); padding: 8px; border-radius: 16px; display: inline-flex; border: 1px solid rgba(255, 255, 255, 0.05); }
    .nav-pills-custom .nav-link { color: #94a3b8; border-radius: 10px; margin-right: 5px; padding: 10px 25px; transition: all 0.3s ease; }
    .nav-pills-custom .nav-link.active { background: linear-gradient(45deg, #f09433 0%, #e6683c 25%, #dc2743 50%, #cc2366 75%, #bc1888 100%); color: #fff; box-shadow: 0 4px 15px rgba(225, 48, 108, 0.3); }
    .card-ads { background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 20px; padding: 30px; margin-bottom: 25px; box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2); }
    .input-ads { background: rgba(0, 0, 0, 0.3) !important; border: 1px solid rgba(255, 255, 255, 0.1) !important; color: #f8fafc !important; border-radius: 12px; transition: all 0.3s ease; }
    .input-ads:focus { border-color: #E1306C !important; box-shadow: 0 0 0 4px rgba(225, 48, 108, 0.15) !important; background: rgba(0, 0, 0, 0.5) !important; }
    .input-ads::file-selector-button { background: rgba(255, 255, 255, 0.1); border: none; color: #fff; padding: 8px 16px; border-radius: 8px; margin-right: 15px; transition: 0.3s; cursor: pointer; }
    .input-ads::file-selector-button:hover { background: rgba(225, 48, 108, 0.2); color: #E1306C; }
    .label-premium { color: #cbd5e1; font-weight: 700; font-size: 0.75rem; letter-spacing: 0.8px; margin-bottom: 8px; display: block; }
    .btn-publish { background: linear-gradient(45deg, #f09433 0%, #e6683c 25%, #dc2743 50%, #cc2366 75%, #bc1888 100%); color: #fff; border: none; border-radius: 16px; transition: all 0.3s ease; }
    .btn-publish:hover { transform: translateY(-3px); box-shadow: 0 15px 30px rgba(225, 48, 108, 0.4); color: #fff; }
    
    /* CSS INSTAGRAM 3-IN-1 MODE (FEED, STORY, REELS) */
    .ig-preview-wrapper { width: 100%; display: flex; justify-content: center; }
    .ig-preview-card { width: 100%; max-width: 340px; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.2); font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; color: #000; position: relative; border: 1px solid #e0e0e0; transition: all 0.3s ease; display: none; }
    .ig-preview-card.active-preview { display: block; }

    .ig-avatar { width: 32px; height: 32px; border-radius: 50%; background: #e4e6eb; flex-shrink: 0; padding: 2px; border: 2px solid #E1306C; display:flex; justify-content:center; align-items:center; overflow: hidden;}
    .ig-avatar img { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; }
    .ig-page-name { font-weight: 600; font-size: 13px; line-height: 1.2; text-shadow: none; color: #000; }
    .ig-sponsored { font-size: 11px; font-weight: 400; margin-top: 1px; color: #000;}

    /* --- FEED --- */
    #preview-feed .ig-header { padding: 10px 14px; display: flex; align-items: center; justify-content: space-between; }
    #preview-feed .ig-media-box { width: 100%; height: 340px; background: #fafafa; display: flex; align-items: center; justify-content: center; overflow: hidden; position: relative; }
    #preview-feed .ig-media-box img, #preview-feed .ig-media-box video { width: 100%; height: 100%; object-fit: cover; }
    #preview-feed .ig-cta-bar { background: #f2fbff; padding: 12px 14px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #efefef;}
    #preview-feed .ig-cta-text { color: #0095f6; font-weight: 600; font-size: 13px; }
    #preview-feed .ig-actions { padding: 10px 14px; display: flex; gap: 16px; align-items: center; }
    #preview-feed .ig-action-icon { font-size: 20px; color: #000; }
    #preview-feed .ig-likes { padding: 0 14px; font-weight: 600; font-size: 13px; margin-bottom: 6px; }
    #preview-feed .ig-caption-box { padding: 0 14px 14px 14px; font-size: 13px; line-height: 1.4; color: #000;}

    /* --- STORY --- */
    #preview-story { height: 600px; background: #111; color: #fff; }
    #preview-story .ig-page-name, #preview-story .ig-sponsored { color: #fff; text-shadow: 0 1px 3px rgba(0,0,0,0.8); }
    #preview-story .ig-media-box { position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 1; display: flex; align-items: center; justify-content: center;}
    #preview-story .ig-media-box img, #preview-story .ig-media-box video { width: 100%; height: 100%; object-fit: cover; }
    #preview-story .ig-overlay-top { position: absolute; top: 0; left: 0; width: 100%; padding: 12px 14px; z-index: 2; background: linear-gradient(to bottom, rgba(0,0,0,0.6), transparent); }
    #preview-story .ig-progress-bar { width: 100%; height: 2px; background: rgba(255,255,255,0.4); border-radius: 2px; margin-bottom: 12px; overflow: hidden; }
    #preview-story .ig-progress-fill { width: 30%; height: 100%; background: #fff; }
    #preview-story .ig-overlay-bottom { position: absolute; bottom: 0; left: 0; width: 100%; z-index: 2; background: linear-gradient(to top, rgba(0,0,0,0.8), transparent); display: flex; flex-direction: column; align-items: center; padding-bottom: 25px;}
    #preview-story .ig-story-cta { background: rgba(255,255,255,0.9); color: #000; font-weight: 600; padding: 10px 24px; border-radius: 24px; font-size: 13px; display: flex; align-items: center; gap: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.2); }

    /* --- REELS --- */
    #preview-reels { height: 600px; background: #111; color: #fff; }
    #preview-reels .ig-page-name, #preview-reels .ig-sponsored { color: #fff; text-shadow: 0 1px 3px rgba(0,0,0,0.8); }
    #preview-reels .ig-media-box { position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 1; display: flex; align-items: center; justify-content: center;}
    #preview-reels .ig-media-box img, #preview-reels .ig-media-box video { width: 100%; height: 100%; object-fit: cover; }
    #preview-reels .ig-overlay-right { position: absolute; bottom: 80px; right: 12px; z-index: 3; display: flex; flex-direction: column; gap: 20px; align-items: center; }
    #preview-reels .ig-action-vertical { display: flex; flex-direction: column; align-items: center; gap: 4px; font-size: 24px; }
    #preview-reels .ig-action-vertical span { font-size: 11px; font-weight: 600; text-shadow: 0 1px 3px rgba(0,0,0,0.8);}
    #preview-reels .ig-overlay-bottom { position: absolute; bottom: 0; left: 0; width: 100%; padding: 0 60px 20px 14px; z-index: 2; background: linear-gradient(to top, rgba(0,0,0,0.8) 0%, rgba(0,0,0,0.4) 50%, transparent 100%); }
    #preview-reels .ig-reels-caption { font-size: 13px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; margin: 10px 0; text-shadow: 0 1px 2px rgba(0,0,0,0.8);}
    #preview-reels .ig-reels-cta { width: 100%; background: rgba(255,255,255,0.2); backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.3); border-radius: 6px; padding: 8px; font-weight: 600; font-size: 12px; text-align: center; margin-top: 10px;}
</style>

<div class="main-wrapper">
    <div class="mb-5 d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3">
        <div>
            <h3 class="fw-bold text-white mb-2"><i class="fa-brands fa-instagram me-2" style="color: #E1306C;"></i> Instagram Ads Studio</h3>
            <p class="text-dim small mb-0">Atur penempatan & pantau preview Iklan (Feed, Story, Reels) secara Live.</p>
        </div>
        <a href="hubungkan_ads.php" class="btn btn-outline-primary rounded-pill fw-bold px-4 py-2" style="border-width: 2px; border-color:#E1306C; color:#E1306C;">
            <i class="fa-solid fa-layer-group me-2"></i> Kelola Akun Iklan
        </a>
    </div>

    <?= $notif ?>

    <div class="text-center text-md-start">
        <ul class="nav nav-pills nav-pills-custom mb-5" id="adsTab" role="tablist">
            <li class="nav-item"><button class="nav-link active fw-bold" data-bs-toggle="pill" data-bs-target="#buat" type="button" role="tab"><i class="fa-solid fa-pen-to-square me-2"></i> Buat Iklan IG Baru</button></li>
            <li class="nav-item"><button class="nav-link fw-bold" data-bs-toggle="pill" data-bs-target="#riwayat" type="button" role="tab"><i class="fa-solid fa-clock-rotate-left me-2"></i> Riwayat Iklan IG</button></li>
        </ul>
    </div>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="buat" role="tabpanel">
            <div class="row g-4">
                <!-- SISI KIRI: FORM IKLAN -->
                <div class="col-lg-7">
                    <form action="" method="POST" enctype="multipart/form-data">
                        
                        <div class="card-ads border-top border-3" style="border-color: #E1306C !important;">
                            <h6 class="text-white fw-bold mb-4"><i class="fa-solid fa-bullhorn me-2" style="color:#E1306C;"></i> 1. Pengaturan Kampanye & Akun</h6>
                            
                            <div class="mb-4">
                                <label class="label-premium">PILIH AKUN IKLAN PEMBAYAR *</label>
                                <select name="akun_pembayar" class="form-select input-ads py-2 fw-bold text-white" required>
                                    <option value="">-- Pilih Akun Meta Ads --</option>
                                    <?php 
                                    if(!empty($daftar_akun_iklan)) {
                                        foreach($daftar_akun_iklan as $akun) {
                                            $act_id = $akun['account_id'];
                                            $nama_akun = $akun['name'] ?? 'Akun Tanpa Nama';
                                            $status = (isset($akun['account_status']) && $akun['account_status'] == 1) ? '' : ' (Nonaktif)';
                                            echo "<option value='{$act_id}'>{$nama_akun} - ID: {$act_id}{$status}</option>";
                                        }
                                    } elseif (!empty($error_api_akun)) {
                                        echo "<option value='' disabled>Error Meta: {$error_api_akun}</option>";
                                    } else {
                                        echo "<option value='' disabled>Tidak ada akun terdeteksi. Hubungkan FB dulu.</option>";
                                    }
                                    ?>
                                </select>
                            </div>

                            <div class="row g-4">
                                <div class="col-md-6">
                                    <label class="label-premium">NAMA KAMPANYE *</label>
                                    <input type="text" name="nama_kampanye" id="liveCampaignName" class="form-control input-ads py-2" placeholder="Cth: IG Promo TopUp" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="label-premium">PILIH HALAMAN (Tersambung IG) *</label>
                                    <select name="page_id" id="livePageSelect" class="form-select input-ads py-2 fw-bold text-white" required>
                                        <option value="">-- Pilih Halaman --</option>
                                        <?php 
                                        if(!empty($daftar_halaman)) {
                                            foreach($daftar_halaman as $page) {
                                                echo "<option value='{$page['id']}' data-name='" . htmlspecialchars($page['name']) . "'>" . htmlspecialchars($page['name']) . "</option>";
                                            }
                                        } elseif (!empty($error_api_page)) {
                                            echo "<option value='' disabled>Error Meta: {$error_api_page}</option>";
                                        } else {
                                            echo "<option value='' disabled>Tidak ada Halaman ditemukan.</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="card-ads border-top border-success border-3">
                            <h6 class="text-white fw-bold mb-4"><i class="fa-solid fa-crosshairs text-success me-2"></i> 2. Target IG & Penempatan</h6>
                            
                            <div class="row g-4 mb-4">
                                <div class="col-md-6">
                                    <label class="label-premium text-info"><i class="fa-brands fa-instagram"></i> PENEMPATAN IKLAN IG *</label>
                                    <select name="placement" id="livePlacement" class="form-select input-ads py-2 text-info fw-bold bg-dark">
                                        <option value="instagram_feed">Instagram Feed (Beranda)</option>
                                        <option value="instagram_stories">Instagram Story</option>
                                        <option value="instagram_reels">Instagram Reels</option>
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
                            <div class="row g-4">
                                <div class="col-md-7">
                                    <label class="label-premium">DETAIL TARGETING (MINAT/INTEREST)</label>
                                    <input type="text" name="target_interest" class="form-control input-ads py-2" placeholder="Cth: Esports, Mobile Legends" list="interestList">
                                    <datalist id="interestList">
                                        <option value="Mobile Legends: Bang Bang">
                                        <option value="Esports">
                                        <option value="Online games">
                                        <option value="Video game console">
                                    </datalist>
                                    <div class="small text-dim mt-1"><i class="fa-solid fa-circle-info"></i> Kosongkan untuk jangkauan luas.</div>
                                </div>
                                <div class="col-md-5">
                                    <label class="label-premium text-warning"><i class="fa-solid fa-code me-1"></i> FACEBOOK PIXEL ID</label>
                                    <input type="text" name="pixel_id" class="form-control input-ads py-2 text-warning fw-bold" placeholder="Masukkan ID Pixel">
                                </div>
                            </div>
                        </div>

                        <div class="card-ads border-top border-warning border-3 mb-4">
                            <h6 class="text-white fw-bold mb-4"><i class="fa-solid fa-image text-warning me-2"></i> 3. Materi Iklan IG</h6>
                            
                            <div class="mb-4">
                                <label class="label-premium">TEKS IKLAN / CAPTION *</label>
                                <textarea name="pesan" id="liveCaption" class="form-control input-ads py-2" rows="4" placeholder="Caption seru untuk postingan IG..." required></textarea>
                            </div>

                            <div class="row g-4 mb-4">
                                <div class="col-md-7">
                                    <label class="label-premium">LINK TUJUAN (WEBSITE) *</label>
                                    <input type="url" name="ad_link" id="liveLink" class="form-control input-ads py-2" placeholder="https://dqstore.xyz/..." required>
                                </div>
                                <div class="col-md-5">
                                    <label class="label-premium">TOMBOL (CTA) *</label>
                                    <select name="cta_button" id="liveCta" class="form-select input-ads py-2">
                                        <option value="LEARN_MORE">Learn More</option>
                                        <option value="SHOP_NOW">Shop Now</option>
                                        <option value="CONTACT_US">Contact Us</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label class="label-premium">UPLOAD MATERI (GAMBAR/VIDEO) *</label>
                                <input type="file" name="file_media" id="liveMedia" class="form-control input-ads py-2" accept="image/*,video/mp4">
                                <div class="small text-dim mt-1"><i class="fa-solid fa-circle-info"></i> Feed (1:1/4:5). Story & Reels wajib (9:16).</div>
                            </div>
                            
                            <div class="position-relative mb-4 text-center">
                                <hr class="border-secondary opacity-25">
                                <span class="position-absolute top-50 start-50 translate-middle px-3 text-dim small fw-bold" style="background-color: #121b2d;">ATAU PASTE URL EKSTERNAL</span>
                            </div>

                            <div class="mb-2">
                                <input type="url" name="url_gambar" id="liveMediaUrl" class="form-control input-ads py-2" placeholder="https://domain.com/gambar.mp4">
                            </div>
                        </div>

                        <button type="submit" name="kirim_ads" class="btn btn-publish w-100 fw-bold py-3 fs-5 mb-5 mb-lg-0">
                            <i class="fa-brands fa-instagram me-2"></i> PUBLIKASIKAN IKLAN IG SEKARANG
                        </button>
                    </form>
                </div>

                <!-- SISI KANAN: LIVE UI PREVIEW -->
                <div class="col-lg-5">
                    <div class="sticky-top" style="top: 100px; z-index: 5;">
                        <h6 class="fw-bold mb-3 text-uppercase text-center" style="color: #94a3b8; letter-spacing: 1px;"><i class="fa-regular fa-eye me-2 text-info"></i> Live Dynamic Preview</h6>
                        
                        <div class="ig-preview-wrapper">
                            
                            <!-- 1. PREVIEW IG FEED -->
                            <div class="ig-preview-card active-preview" id="preview-feed">
                                <div class="ig-header">
                                    <div class="d-flex align-items-center">
                                        <div class="ig-avatar"><img src="https://ui-avatars.com/api/?name=<?= urlencode($ig_name_default) ?>&background=E1306C&color=fff&font-size=0.4" class="render-avatar"></div>
                                        <div>
                                            <div class="ig-page-name render-name"><?= htmlspecialchars($ig_name_default) ?></div>
                                            <div class="ig-sponsored">Sponsored</div>
                                        </div>
                                    </div>
                                    <i class="fa-solid fa-ellipsis"></i>
                                </div>
                                <div class="ig-media-box">
                                    <i class="fa-regular fa-image text-secondary fs-1 default-media-icon"></i>
                                    <img src="" class="render-img" style="display:none;">
                                    <video src="" class="render-vid" style="display:none;" controls autoplay muted loop></video>
                                </div>
                                <div class="ig-cta-bar">
                                    <div class="ig-cta-text render-cta">Learn More</div>
                                    <i class="fa-solid fa-chevron-right text-secondary" style="font-size:12px;"></i>
                                </div>
                                <div class="ig-actions">
                                    <i class="fa-regular fa-heart ig-action-icon"></i>
                                    <i class="fa-regular fa-comment ig-action-icon"></i>
                                    <i class="fa-regular fa-paper-plane ig-action-icon"></i>
                                    <i class="fa-regular fa-bookmark ig-action-icon" style="margin-left: auto;"></i>
                                </div>
                                <div class="ig-likes">1,245 likes</div>
                                <div class="ig-caption-box">
                                    <span class="font-weight-bold render-name fw-bold"><?= htmlspecialchars($ig_name_default) ?></span> 
                                    <span class="render-caption">Caption seru untuk postingan IG...</span>
                                </div>
                            </div>

                            <!-- 2. PREVIEW IG STORY -->
                            <div class="ig-preview-card" id="preview-story">
                                <div class="ig-media-box">
                                    <i class="fa-regular fa-image text-secondary fs-1 default-media-icon"></i>
                                    <img src="" class="render-img" style="display:none;">
                                    <video src="" class="render-vid" style="display:none;" autoplay muted loop></video>
                                </div>
                                <div class="ig-overlay-top">
                                    <div class="ig-progress-bar"><div class="ig-progress-fill"></div></div>
                                    <div class="d-flex align-items-center">
                                        <div class="ig-avatar border-white"><img src="https://ui-avatars.com/api/?name=<?= urlencode($ig_name_default) ?>&background=E1306C&color=fff&font-size=0.4" class="render-avatar"></div>
                                        <div>
                                            <div class="ig-page-name render-name text-white"><?= htmlspecialchars($ig_name_default) ?></div>
                                            <div class="ig-sponsored text-white opacity-75">Sponsored</div>
                                        </div>
                                        <i class="fa-solid fa-ellipsis ms-auto text-white"></i>
                                    </div>
                                </div>
                                <div class="ig-overlay-bottom">
                                    <div class="ig-story-cta"><span class="render-cta">Learn More</span> <i class="fa-solid fa-chevron-up ms-1"></i></div>
                                </div>
                            </div>

                            <!-- 3. PREVIEW IG REELS -->
                            <div class="ig-preview-card" id="preview-reels">
                                <div class="ig-media-box">
                                    <i class="fa-regular fa-image text-secondary fs-1 default-media-icon"></i>
                                    <img src="" class="render-img" style="display:none;">
                                    <video src="" class="render-vid" style="display:none;" autoplay muted loop></video>
                                </div>
                                <div class="ig-overlay-right">
                                    <div class="ig-action-vertical"><i class="fa-regular fa-heart"></i> <span>1.2K</span></div>
                                    <div class="ig-action-vertical"><i class="fa-regular fa-comment"></i> <span>120</span></div>
                                    <div class="ig-action-vertical"><i class="fa-regular fa-paper-plane"></i></div>
                                    <div class="ig-action-vertical"><i class="fa-solid fa-ellipsis-vertical mt-2"></i></div>
                                </div>
                                <div class="ig-overlay-bottom">
                                    <div class="d-flex align-items-center mb-1">
                                        <div class="ig-avatar border-white" style="width:28px;height:28px;"><img src="https://ui-avatars.com/api/?name=<?= urlencode($ig_name_default) ?>&background=E1306C&color=fff&font-size=0.4" class="render-avatar"></div>
                                        <div class="ms-2">
                                            <div class="ig-page-name render-name text-white" style="font-size:13px;"><?= htmlspecialchars($ig_name_default) ?></div>
                                            <div class="ig-sponsored text-white opacity-75" style="font-size:10px;">Sponsored</div>
                                        </div>
                                    </div>
                                    <div class="ig-reels-caption render-caption">Caption seru untuk postingan IG...</div>
                                    <div class="d-flex align-items-center small"><i class="fa-solid fa-music me-2"></i> <span>Original Audio - <span class="render-name"><?= htmlspecialchars($ig_name_default) ?></span></span></div>
                                    <div class="ig-reels-cta render-cta">Learn More</div>
                                </div>
                            </div>

                        </div>
                        
                        <div class="text-dim small text-center mt-3 px-4" id="preview-hint">
                            <i class="fa-solid fa-circle-check text-success me-1"></i> Preview aktif: <b class="text-info">Instagram Feed</b>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="riwayat" role="tabpanel">
            <div class="card-ads">
                <h5 class="text-white fw-bold mb-4">Riwayat Kampanye Instagram Ads</h5>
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
                                    <?php if($row['status'] == 'Live Review'): ?>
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
                                    <form action="" method="POST" class="d-inline" onsubmit="return confirm('Hapus riwayat IG Ads ini?');">
                                        <input type="hidden" name="id_hapus" value="<?= $row['id'] ?>">
                                        <button type="submit" name="hapus_riwayat" class="btn btn-sm btn-outline-danger rounded-pill px-3" title="Hapus"><i class="fa-solid fa-trash-can"></i> Hapus</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(empty($data_riwayat)): ?>
                                <tr><td colspan="5" class="text-center text-dim py-5"><i class="fa-solid fa-folder-open fs-1 mb-3 d-block opacity-50"></i> Belum ada riwayat iklan Instagram.</td></tr>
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
    const selectPlacement = document.getElementById('livePlacement');
    const inputCaption = document.getElementById('liveCaption');
    const selectPage = document.getElementById('livePageSelect');
    const selectCta = document.getElementById('liveCta');
    const inputMedia = document.getElementById('liveMedia');
    const inputMediaUrl = document.getElementById('liveMediaUrl');

    const cardFeed = document.getElementById('preview-feed');
    const cardStory = document.getElementById('preview-story');
    const cardReels = document.getElementById('preview-reels');
    const previewHint = document.getElementById('preview-hint');

    selectPlacement.addEventListener('change', function() {
        cardFeed.classList.remove('active-preview');
        cardStory.classList.remove('active-preview');
        cardReels.classList.remove('active-preview');
        
        let activeName = "Instagram Feed";
        if(this.value === 'instagram_feed') {
            cardFeed.classList.add('active-preview');
        } else if(this.value === 'instagram_stories') {
            cardStory.classList.add('active-preview');
            activeName = "Instagram Story (9:16)";
        } else if(this.value === 'instagram_reels') {
            cardReels.classList.add('active-preview');
            activeName = "Instagram Reels (9:16)";
        }
        previewHint.innerHTML = `<i class="fa-solid fa-circle-check text-success me-1"></i> Preview aktif: <b class="text-info">${activeName}</b>`;
    });

    function updateAllElements(className, value, isHTML = false) {
        document.querySelectorAll('.' + className).forEach(el => {
            if(isHTML) el.innerHTML = value;
            else el.textContent = value;
        });
    }

    inputCaption.addEventListener('input', function() {
        updateAllElements('render-caption', this.value || 'Caption seru untuk postingan IG...');
    });

    selectPage.addEventListener('change', function() {
        let selectedOption = this.options[this.selectedIndex];
        let pageName = selectedOption.getAttribute('data-name');
        if(pageName) {
            let igName = pageName.toLowerCase().replace(/ /g, '_');
            updateAllElements('render-name', igName);
            let avatarSrc = `https://ui-avatars.com/api/?name=${encodeURIComponent(pageName)}&background=E1306C&color=fff&font-size=0.4`;
            document.querySelectorAll('.render-avatar').forEach(img => { img.src = avatarSrc; });
        }
    });

    selectCta.addEventListener('change', function() {
        let ctaText = "Learn More";
        if (this.value === "SHOP_NOW") ctaText = "Shop Now";
        if (this.value === "CONTACT_US") ctaText = "Contact Us";
        updateAllElements('render-cta', ctaText);
    });

    function renderMedia(url, isVideo) {
        document.querySelectorAll('.default-media-icon').forEach(icon => icon.style.display = 'none');
        
        document.querySelectorAll('.render-img').forEach(img => {
            img.style.display = isVideo ? 'none' : 'block';
            if(!isVideo) img.src = url;
        });
        
        document.querySelectorAll('.render-vid').forEach(vid => {
            vid.style.display = isVideo ? 'block' : 'none';
            if(isVideo) vid.src = url;
            else vid.pause();
        });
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