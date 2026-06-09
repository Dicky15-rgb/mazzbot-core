<?php
session_start();
// WAJIB AKTIF BIAR NYAMBUNG KE DATABASE
require 'koneksi.php'; 

if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }

$user_aktif = $_SESSION['username'];

// ==========================================
// ⚙️ KONFIGURASI API GOOGLE ADS MAZZBOT
// ==========================================
$google_client_id = '333044342520-8rmgu7hao6fl75c3a9v815ng9ip8bma9.apps.googleusercontent.com'; 
$google_client_secret = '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'; 
$google_developer_token = 'dSQi4VhJneJRWATWsOU-ww'; // Token Developer Google Ads
$redirect_uri = 'https://botautoposting.my.id/hubungkan_google.php'; 

$pesan_sukses = "";
$pesan_error = "";
$is_connected = false;
$ads_id_tampil = "";
$access_token_aktif = "";

// ==========================================
// FITUR PUTUSKAN KONEKSI
// ==========================================
if (isset($_GET['putuskan'])) {
    $conn->query("UPDATE pengguna SET google_access_token = NULL, google_refresh_token = NULL, google_ads_id = NULL WHERE username = '$user_aktif'");
    header("Location: hubungkan_google.php");
    exit;
}

// ==========================================
// LOGIKA POP-UP PENANGKAP TOKEN OAUTH 2.0 
// DAN PENARIK DATA REAL CUSTOMER ID
// ==========================================
if (isset($_GET['code'])) {
    $code = $_GET['code'];
    
    $token_url = 'https://oauth2.googleapis.com/token';
    $post_data = [
        'code' => $code,
        'client_id' => $google_client_id,
        'client_secret' => $google_client_secret,
        'redirect_uri' => $redirect_uri,
        'grant_type' => 'authorization_code'
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $token_url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    curl_close($ch);
    
    $token_data = json_decode($response, true);
    
    if (isset($token_data['access_token'])) {
        $access_token = $token_data['access_token'];
        $refresh_token = $token_data['refresh_token'] ?? ''; 
        
        // 🚀 MANTAP: AUTO-FETCH REAL GOOGLE ADS ID (Customer ID)
        $real_ads_id = "";
        $ch_ads = curl_init('https://googleads.googleapis.com/v16/customers:listAccessibleCustomers');
        curl_setopt($ch_ads, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch_ads, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch_ads, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer {$access_token}",
            "developer-token: {$google_developer_token}"
        ]);
        $res_ads = curl_exec($ch_ads);
        $data_ads = json_decode($res_ads, true);
        
        if(isset($data_ads['resourceNames'][0])) {
            // Bersihkan format "customers/1234567890" jadi "1234567890"
            $real_ads_id = str_replace('customers/', '', $data_ads['resourceNames'][0]);
            // Format pake strip biar cakep: 123-456-7890
            if(strlen($real_ads_id) == 10) {
                $real_ads_id = substr($real_ads_id, 0, 3) . '-' . substr($real_ads_id, 3, 3) . '-' . substr($real_ads_id, 6);
            }
        }
        
        // SIMPAN TOKEN & REAL ID KE DATABASE
        if (!empty($refresh_token)) {
            $stmt = $conn->prepare("UPDATE pengguna SET google_access_token = ?, google_refresh_token = ?, google_ads_id = ? WHERE username = ?");
            $stmt->bind_param("ssss", $access_token, $refresh_token, $real_ads_id, $user_aktif);
            $stmt->execute();
        } else {
            $stmt = $conn->prepare("UPDATE pengguna SET google_access_token = ?, google_ads_id = ? WHERE username = ?");
            $stmt->bind_param("sss", $access_token, $real_ads_id, $user_aktif);
            $stmt->execute();
        }
        
        // 🪄 MAGIC POP-UP: TUTUP JENDELA DAN REFRESH HALAMAN INDUK
        echo "<script>
                if (window.opener && !window.opener.closed) {
                    window.opener.location.href = 'hubungkan_google.php?sukses=1';
                    window.close();
                } else {
                    window.location.href = 'hubungkan_google.php?sukses=1';
                }
              </script>";
        exit;
    } else {
        $pesan_error = "Gagal memverifikasi token dari Google.";
    }
}

if (isset($_GET['sukses']) && $_GET['sukses'] == 1) {
    $pesan_sukses = "Akun Google berhasil terhubung! ID Pelanggan Anda ditarik secara otomatis.";
}

// ==========================================
// 1. CEK STATUS SAAT HALAMAN DIBUKA
// ==========================================
$q_cek = $conn->query("SELECT google_access_token, google_ads_id FROM pengguna WHERE username = '$user_aktif'");
if ($q_cek && $q_cek->num_rows > 0) {
    $data_user = $q_cek->fetch_assoc();
    if (!empty($data_user['google_access_token'])) {
        $is_connected = true; 
        $ads_id_tampil = $data_user['google_ads_id'];
        $access_token_aktif = $data_user['google_access_token'];
    }
}

// 🚀 MANTAP: PENARIK DATA NAMA AKUN ASLI DARI API GOOGLE
$nama_akun_real = "MazzBot Ads (Menunggu Data)";
$saldo_real = "Tersedia (Cek Dasbor)"; // API Saldo sangat rumit, kita fallback teks aman

if ($is_connected && !empty($ads_id_tampil) && !empty($access_token_aktif)) {
    $cid_bersih = str_replace('-', '', $ads_id_tampil);
    $query_api = "SELECT customer.descriptive_name FROM customer LIMIT 1";
    
    $ch_info = curl_init("https://googleads.googleapis.com/v16/customers/{$cid_bersih}/googleAds:search");
    curl_setopt($ch_info, CURLOPT_POST, true);
    curl_setopt($ch_info, CURLOPT_POSTFIELDS, json_encode(['query' => $query_api]));
    curl_setopt($ch_info, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch_info, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch_info, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer {$access_token_aktif}",
        "developer-token: {$google_developer_token}",
        "login-customer-id: {$cid_bersih}",
        "Content-Type: application/json"
    ]);
    $res_info = curl_exec($ch_info);
    $data_info = json_decode($res_info, true);
    
    if (isset($data_info['results'][0]['customer']['descriptiveName'])) {
        $nama_akun_real = $data_info['results'][0]['customer']['descriptiveName'];
    } else if (isset($data_info['error'])) {
        // Jika token developer belum di approve Google, tampilin ini
        $nama_akun_real = "Akun Iklan (Menunggu Approve API)";
    }
}

$scopes = urlencode("https://www.googleapis.com/auth/adwords https://www.googleapis.com/auth/userinfo.email");
$login_url = "https://accounts.google.com/o/oauth2/v2/auth?client_id={$google_client_id}&redirect_uri={$redirect_uri}&response_type=code&scope={$scopes}&access_type=offline&prompt=consent";

include 'header.php'; 
include 'sidebar.php'; 
?>

<div class="main-wrapper">
    <div class="mb-4 d-flex justify-content-between align-items-end">
        <div>
            <h3 class="fw-bold text-white mb-1">
                <span class="d-inline-flex align-items-center justify-content-center bg-danger bg-gradient rounded-circle me-2 shadow-sm" style="width: 35px; height: 35px;">
                    <i class="fa-brands fa-google text-white fs-6"></i>
                </span>
                Integrasi Google Ads
            </h3>
            <p class="text-dim small mt-2">Pusat kendali kampanye Google Search & YouTube Ads Anda.</p>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <?php if($pesan_sukses != ""): ?>
                <div class="alert text-white border-0 shadow-sm mb-4 d-flex align-items-center" role="alert" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); border-radius: 14px; padding: 16px 22px;">
                    <i class="fa-solid fa-circle-check fs-3 me-3 opacity-75"></i>
                    <div class="fw-medium"><?= $pesan_sukses ?></div>
                </div>
            <?php endif; ?>
            <?php if($pesan_error != ""): ?>
                <div class="alert text-white border-0 shadow-sm mb-4 d-flex align-items-center" role="alert" style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); border-radius: 14px; padding: 16px 22px;">
                    <i class="fa-solid fa-triangle-exclamation fs-3 me-3 opacity-75"></i>
                    <div class="fw-medium"><?= $pesan_error ?></div>
                </div>
            <?php endif; ?>

            <div class="p-4 mb-4" style="background: rgba(30, 41, 59, 0.6); backdrop-filter: blur(10px); border-radius: 20px; border: 1px solid rgba(255,255,255,0.08); box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle d-flex align-items-center justify-content-center me-4" style="width: 70px; height: 70px; background: rgba(255, 255, 255, 0.03); border: 2px solid rgba(219, 68, 55, 0.3); box-shadow: 0 0 20px rgba(219, 68, 55, 0.15);">
                        <img src="https://upload.wikimedia.org/wikipedia/commons/c/c1/Google_%22G%22_logo.svg" alt="Google" style="width: 30px;">
                    </div>
                    <div class="flex-grow-1 d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="fw-bold text-white mb-2" style="letter-spacing: 0.5px;">Status Koneksi Akun</h5>
                            <?php if($is_connected): ?>
                                <span class="badge px-3 py-2 rounded-pill" style="background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3);">
                                    <i class="fa-solid fa-link me-1"></i> Sistem Terhubung
                                </span>
                            <?php else: ?>
                                <span class="badge px-3 py-2 rounded-pill" style="background: rgba(239, 68, 68, 0.15); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3);">
                                    <i class="fa-solid fa-link-slash me-1"></i> Belum Terhubung
                                </span>
                            <?php endif; ?>
                        </div>
                        <?php if($is_connected): ?>
                            <a href="?putuskan=true" class="btn btn-sm rounded-pill px-4 py-2 fw-bold" style="background: rgba(239, 68, 68, 0.1); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.2); transition: all 0.3s;" onclick="return confirm('Yakin ingin memutus akses Google Ads?')">
                                <i class="fa-solid fa-power-off me-1"></i> Putuskan
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if(!$is_connected): ?>
                    <div class="mt-4 pt-4 border-top" style="border-color: rgba(255,255,255,0.05) !important;">
                        <a href="#" onclick="bukaPopupLogin('<?= $login_url ?>'); return false;" class="btn w-100 fw-bold py-3 text-white rounded-pill d-flex align-items-center justify-content-center" style="background: linear-gradient(135deg, #DB4437 0%, #C53929 100%); border: none; box-shadow: 0 6px 20px rgba(219, 68, 55, 0.25); transition: transform 0.2s;">
                            <i class="fa-brands fa-google fs-5 me-2"></i> Hubungkan dengan Google
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <?php if($is_connected): ?>
                <div class="card-ads border-top border-3 mt-4" style="border-color: #34A853 !important; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(16px); border-radius: 20px; padding: 25px; border-left: 1px solid rgba(255,255,255,0.05); border-right: 1px solid rgba(255,255,255,0.05); border-bottom: 1px solid rgba(255,255,255,0.05);">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h6 class="text-white fw-bold mb-0"><i class="fa-solid fa-address-card me-2" style="color:#34A853;"></i> Detail Akun Google Ads</h6>
                        <span class="badge rounded-pill bg-success text-white px-3 py-1" style="background: rgba(52, 168, 83, 0.2) !important; border: 1px solid #34A853;"><i class="fa-solid fa-circle-check me-1"></i> Sinkronisasi Aktif</span>
                    </div>
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="p-3 rounded" style="background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.05);">
                                <span class="d-block text-dim small mb-1" style="color: #94a3b8; font-size: 0.75rem; letter-spacing: 1px;">NAMA AKUN IKLAN</span>
                                <span class="text-white fw-bold fs-5"><i class="fa-solid fa-briefcase me-2 text-primary"></i> <?= htmlspecialchars($nama_akun_real) ?></span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 rounded" style="background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.05);">
                                <span class="d-block text-dim small mb-1" style="color: #94a3b8; font-size: 0.75rem; letter-spacing: 1px;">CUSTOMER ID (CID)</span>
                                <span class="text-white fw-bold fs-5"><i class="fa-solid fa-hashtag me-2 text-warning"></i> <?= htmlspecialchars($ads_id_tampil ?: 'Gagal Ditarik') ?></span>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="p-3 rounded d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3" style="background: rgba(52, 168, 83, 0.05); border: 1px solid rgba(52, 168, 83, 0.2);">
                                <div>
                                    <span class="d-block text-dim small mb-1" style="color: #94a3b8; font-size: 0.75rem; letter-spacing: 1px;">STATUS KEUANGAN IKLAN</span>
                                    <span class="text-success fw-bold fs-4"><i class="fa-solid fa-wallet me-2"></i> <?= htmlspecialchars($saldo_real) ?></span>
                                </div>
                                <div class="d-flex gap-2 mt-3 mt-md-0">
                                    <a href="#" onclick="bukaPopupBilling('https://ads.google.com/aw/billing/summary'); return false;" class="btn btn-sm rounded-pill px-3 py-2 fw-bold" style="background: rgba(251, 188, 5, 0.15); color: #fbbc05; border: 1px solid rgba(251, 188, 5, 0.3); transition: all 0.3s;">
                                        <i class="fa-solid fa-coins me-1"></i> Isi Saldo Resmi
                                    </a>
                                    <a href="autopost_google.php" class="btn btn-sm btn-outline-light rounded-pill px-3 py-2 fw-bold">
                                        <i class="fa-solid fa-pen-to-square me-1"></i> Buat Iklan
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-4">
            <div class="p-4 h-100" style="background: rgba(30, 41, 59, 0.4); border-radius: 20px; border: 1px solid rgba(255,255,255,0.05);">
                <div class="d-flex align-items-center mb-4">
                    <div class="bg-primary bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                        <i class="fa-solid fa-circle-info text-primary fs-5"></i>
                    </div>
                    <h6 class="fw-bold text-white mb-0">Pusat Informasi</h6>
                </div>
                
                <div class="d-flex align-items-start mb-4">
                    <div class="mt-1 me-3">
                        <i class="fa-solid fa-shield-check text-success fs-5"></i>
                    </div>
                    <div>
                        <h6 class="text-white fw-semibold mb-1" style="font-size: 0.9rem;">Keamanan Terjamin</h6>
                        <p class="text-secondary small mb-0" style="line-height: 1.6;">Proses login menggunakan OAuth 2.0 resmi dari Google. MazzBot tidak menyimpan kata sandi Anda.</p>
                    </div>
                </div>

                <div class="d-flex align-items-start mb-4">
                    <div class="mt-1 me-3">
                        <i class="fa-solid fa-bolt text-warning fs-5"></i>
                    </div>
                    <div>
                        <h6 class="text-white fw-semibold mb-1" style="font-size: 0.9rem;">Otomatisasi Penuh</h6>
                        <p class="text-secondary small mb-0" style="line-height: 1.6;">Sistem MazzBot akan otomatis mendeteksi Customer ID dan Nama Akun secara real-time setelah login.</p>
                    </div>
                </div>

                <div class="d-flex align-items-start">
                    <div class="mt-1 me-3">
                        <i class="fa-brands fa-youtube text-danger fs-5"></i>
                    </div>
                    <div>
                        <h6 class="text-white fw-semibold mb-1" style="font-size: 0.9rem;">Jaringan Ekstensif</h6>
                        <p class="text-secondary small mb-0" style="line-height: 1.6;">Akses langsung untuk meluncurkan kampanye ke Google Search Engine dan YouTube Video Ads.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Popup untuk Login (Ukuran Kecil)
function bukaPopupLogin(url) {
    let width = 500;
    let height = 650;
    let left = (window.screen.width / 2) - (width / 2);
    let top = (window.screen.height / 2) - (height / 2);
    
    window.open(url, 'GoogleOAuthLogin', 'toolbar=no, location=no, directories=no, status=no, menubar=no, scrollbars=no, resizable=no, copyhistory=no, width='+width+', height='+height+', top='+top+', left='+left);
}

// Popup untuk Halaman Saldo Google (Ukuran Lebih Lebar)
function bukaPopupBilling(url) {
    let width = 1000;
    let height = 700;
    let left = (window.screen.width / 2) - (width / 2);
    let top = (window.screen.height / 2) - (height / 2);
    
    window.open(url, 'GoogleBillingPage', 'toolbar=no, location=no, directories=no, status=no, menubar=no, scrollbars=yes, resizable=yes, copyhistory=no, width='+width+', height='+height+', top='+top+', left='+left);
}
</script>

<?php include 'footer.php'; ?>