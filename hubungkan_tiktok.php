<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require 'koneksi.php';

// ====================================================================
// 🛠️ AUTO-PATCH DATABASE (Otomatis cek & buat kolom yang dibutuhkan)
// ====================================================================
$cek_kolom_nama = $conn->query("SHOW COLUMNS FROM pengguna LIKE 'tiktok_name'");
if ($cek_kolom_nama && $cek_kolom_nama->num_rows == 0) {
    $conn->query("ALTER TABLE pengguna ADD tiktok_name VARCHAR(100) NULL");
}
$cek_kolom_adv = $conn->query("SHOW COLUMNS FROM pengguna LIKE 'tiktok_adv_id'");
if ($cek_kolom_adv && $cek_kolom_adv->num_rows == 0) {
    $conn->query("ALTER TABLE pengguna ADD tiktok_adv_id TEXT NULL"); 
}
// ====================================================================

if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }

$user_aktif = $_SESSION['username'];
$notif = '';

// ====================================================================
// KREDENSIAL API TIKTOK (Dari akun Developer Bang Dicky)
// ====================================================================
$client_key = '7638542458615234561'; // Ini bertindak sebagai App ID
$client_secret = 'bb553c68cfd0cec59f1fd7e992e8bc0820c0438d';
$redirect_uri = 'https://mazzbot.xyz/hubungkan_tiktok.php';

// --------------------------------------------------------------------
// 1. TANGKAP KODE DARI TIKTOK & TUKARKAN JADI TOKEN (MARKETING API)
// --------------------------------------------------------------------
// TikTok Business API biasanya mengirimkan 'auth_code' alih-alih 'code'
$auth_code_callback = $_GET['auth_code'] ?? $_GET['code'] ?? null;

if ($auth_code_callback) {
    // CURL ke TikTok Business API untuk Access Token
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "https://business-api.tiktok.com/open_api/v1.3/oauth2/access_token/");
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'app_id' => $client_key, 
        'secret' => $client_secret,
        'auth_code' => $auth_code_callback,
        'grant_type' => 'auth_code'
    ]));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    $hasil = json_decode($response, true);
    
    // Jika TikTok membalas dengan memberikan Token (Code 0 artinya sukses)
    if (isset($hasil['code']) && $hasil['code'] === 0 && isset($hasil['data']['access_token'])) {
        $access_token = $hasil['data']['access_token'];
        $tiktok_name = 'TikTok Advertiser'; 
        
        $daftar_adv_id = [];
        
        // ==========================================================
        // TARIK DAFTAR ADVERTISER ID DARI TIKTOK ADS
        // ==========================================================
        $ch_ads = curl_init();
        curl_setopt($ch_ads, CURLOPT_URL, "https://business-api.tiktok.com/open_api/v1.3/oauth2/advertiser/get/?app_id={$client_key}&secret={$client_secret}");
        curl_setopt($ch_ads, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch_ads, CURLOPT_HTTPHEADER, ["Access-Token: " . $access_token]);
        $response_ads = curl_exec($ch_ads);
        curl_close($ch_ads);
        
        $data_ads_tt = json_decode($response_ads, true);
        
        if (isset($data_ads_tt['data']['list']) && count($data_ads_tt['data']['list']) > 0) {
            foreach($data_ads_tt['data']['list'] as $adv) {
                $daftar_adv_id[] = [
                    'id' => $adv['advertiser_id'],
                    'name' => $adv['advertiser_name'],
                    'status' => $adv['status'] ?? 'Active'
                ];
            }
            // Ambil nama dari advertiser pertama sebagai representasi nama profil
            $tiktok_name = $daftar_adv_id[0]['name']; 
        }
        
        // Simpan data array ke DB sebagai JSON
        $json_adv_id = !empty($daftar_adv_id) ? json_encode($daftar_adv_id) : NULL;
        
        $stmt = $conn->prepare("UPDATE pengguna SET tiktok_access_token = ?, tiktok_adv_id = ?, tiktok_name = ? WHERE username = ?");
        $stmt->bind_param("ssss", $access_token, $json_adv_id, $tiktok_name, $user_aktif);
        $stmt->execute();
        
        $_SESSION['notif_pesan'] = "<div class='alert fw-bold d-flex align-items-center animate-slide-up' style='border-radius: 16px; padding: 15px 20px; border: 1px solid rgba(16, 185, 129, 0.4); background: rgba(16, 185, 129, 0.15); color: #34d399; backdrop-filter: blur(10px); box-shadow: 0 10px 20px rgba(16, 185, 129, 0.1);'><i class='fa-brands fa-tiktok fs-4 me-3 text-success'></i> <div>Otorisasi Berhasil! Profil <b>{$tiktok_name}</b> beserta Akun Iklan telah terhubung ke MazzBot.</div></div>";
        
        // MODIFIKASI: Tutup popup dan refresh halaman induk
        echo "<script>window.opener.location.href='hubungkan_tiktok.php'; window.close();</script>";
        exit;
    } else {
        $pesan_error = $hasil['message'] ?? 'Gagal mengambil token. Pastikan kredensial benar dan status App Live.';
        
        // MODIFIKASI: Masukkan notif error ke session agar terbaca setelah popup ditutup
        $_SESSION['notif_pesan'] = "<div class='alert alert-danger fw-bold d-flex align-items-center animate-slide-up' style='border-radius: 16px; padding: 15px 20px; border: 1px solid rgba(239, 68, 68, 0.4); background: rgba(239, 68, 68, 0.15); color: #fca5a5; backdrop-filter: blur(10px); box-shadow: 0 10px 20px rgba(239, 68, 68, 0.1);'><i class='fa-solid fa-triangle-exclamation fs-4 me-3 text-danger'></i> <div>Error dari TikTok API: $pesan_error</div></div>";
        
        // MODIFIKASI: Tutup popup dan refresh halaman induk
        echo "<script>window.opener.location.href='hubungkan_tiktok.php'; window.close();</script>";
        exit;
    }
}

// --------------------------------------------------------------------
// 2. LOGIKA UNTUK MEMUTUSKAN KONEKSI (HAPUS TOKEN)
// --------------------------------------------------------------------
if (isset($_POST['putus_tiktok'])) {
    $conn->query("UPDATE pengguna SET tiktok_access_token = NULL, tiktok_adv_id = NULL, tiktok_name = NULL WHERE username = '$user_aktif'");
    $_SESSION['notif_pesan'] = "<div class='alert alert-warning fw-bold d-flex align-items-center animate-slide-up' style='border-radius: 16px; padding: 15px 20px; border: 1px solid rgba(245, 158, 11, 0.4); background: rgba(245, 158, 11, 0.15); color: #fcd34d; backdrop-filter: blur(10px); box-shadow: 0 10px 20px rgba(245, 158, 11, 0.1);'><i class='fa-solid fa-plug-circle-xmark fs-4 me-3 text-warning'></i> <div>Koneksi akun TikTok dan Ads Manager berhasil diputus permanen.</div></div>";
    header("Location: hubungkan_tiktok.php");
    exit;
}

if (isset($_SESSION['notif_pesan'])) {
    $notif = $_SESSION['notif_pesan'];
    unset($_SESSION['notif_pesan']);
}

// --------------------------------------------------------------------
// 3. CEK STATUS KONEKSI SAAT INI
// --------------------------------------------------------------------
$q_cek = $conn->query("SELECT tiktok_access_token, tiktok_name, tiktok_adv_id FROM pengguna WHERE username = '$user_aktif'");
$data_user = $q_cek->fetch_assoc();
$is_connected = !empty($data_user['tiktok_access_token']);
$nama_tiktok = $data_user['tiktok_name'] ?? 'Akun TikTok';

// Ambil array daftar akun iklan jika ada
$daftar_ads_account = [];
if (!empty($data_user['tiktok_adv_id'])) {
    $decoded = json_decode($data_user['tiktok_adv_id'], true);
    if(is_array($decoded)) { $daftar_ads_account = $decoded; }
}

// --------------------------------------------------------------------
// 4. URL OAUTH TIKTOK BUSINESS API
// --------------------------------------------------------------------
$csrf_state = bin2hex(random_bytes(16));
$_SESSION['tiktok_oauth_state'] = $csrf_state;

// Menggunakan Endpoint Business API Portal Auth
$url_login_tiktok = "https://business-api.tiktok.com/portal/auth?" . http_build_query([
    'app_id'       => $client_key,
    'state'        => $csrf_state,
    'redirect_uri' => $redirect_uri
]);

include 'header.php';
include 'sidebar.php';
?>

<style>
    /* ========================================================
       CSS ULTRA GLASSMORPHISM & ANIMATION (TIKTOK THEME)
       ======================================================== */
    .bg-glow-container {
        position: absolute; width: 100%; height: 100%; top: 0; left: 0; z-index: 0; overflow: hidden; pointer-events: none;
    }
    .bg-glow-1 { position: absolute; width: 450px; height: 450px; background: rgba(0, 242, 254, 0.12); filter: blur(90px); border-radius: 50%; top: 5%; left: 15%; }
    .bg-glow-2 { position: absolute; width: 450px; height: 450px; background: rgba(255, 0, 80, 0.1); filter: blur(90px); border-radius: 50%; bottom: 10%; right: 10%; }

    .glass-card {
        background: rgba(15, 23, 42, 0.6);
        backdrop-filter: blur(25px) saturate(180%);
        -webkit-backdrop-filter: blur(25px) saturate(180%);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 24px;
        box-shadow: 0 30px 60px rgba(0, 0, 0, 0.4), inset 0 1px 0 rgba(255, 255, 255, 0.1);
        padding: 35px;
        position: relative;
        z-index: 1;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .glass-card-hover:hover {
        transform: translateY(-5px);
        box-shadow: 0 40px 80px rgba(0, 0, 0, 0.5), inset 0 1px 0 rgba(255, 255, 255, 0.15);
    }

    .animate-slide-up { animation: slideUpFade 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards; opacity: 0; transform: translateY(30px); }
    .delay-1 { animation-delay: 0.1s; }
    .delay-2 { animation-delay: 0.2s; }
    @keyframes slideUpFade { to { opacity: 1; transform: translateY(0); } }

    .btn-tiktok {
        background: linear-gradient(135deg, #00f2fe 0%, #ff0050 100%);
        color: white; border: none; border-radius: 14px;
        box-shadow: 0 10px 20px rgba(255, 0, 80, 0.3);
        transition: all 0.3s ease; letter-spacing: 0.5px;
    }
    .btn-tiktok:hover { transform: translateY(-3px); box-shadow: 0 15px 30px rgba(255, 0, 80, 0.5); color: white; }

    /* Kartu Ad Account TikTok */
    .tt-ad-card {
        background: rgba(255, 255, 255, 0.02);
        border: 1px solid rgba(255, 255, 255, 0.05);
        border-radius: 16px;
        padding: 20px;
        transition: all 0.3s ease;
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    .tt-ad-card:hover {
        background: rgba(255, 255, 255, 0.05);
        border-color: rgba(255, 255, 255, 0.1);
        transform: scale(1.02);
    }

    .badge-glass {
        background: rgba(255,255,255,0.05);
        backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.1);
        padding: 8px 16px; font-weight: 700; border-radius: 20px;
    }
    
    .icon-glass-circle {
        width: 75px; height: 75px;
        background: linear-gradient(135deg, rgba(255, 0, 80, 0.15), rgba(0, 242, 254, 0.1));
        border: 1px solid rgba(255, 0, 80, 0.3);
        border-radius: 50%; display: flex; align-items: center; justify-content: center;
        box-shadow: 0 0 25px rgba(255, 0, 80, 0.2);
    }
</style>

<div class="main-wrapper position-relative">
    <div class="bg-glow-container">
        <div class="bg-glow-1"></div>
        <div class="bg-glow-2"></div>
    </div>

    <div class="mb-5 position-relative z-1 animate-slide-up">
        <h2 class="fw-bolder text-white mb-2" style="letter-spacing: -0.5px;">
            <div class="d-inline-flex align-items-center justify-content-center" style="width: 50px; height: 50px; border-radius: 14px; background: linear-gradient(135deg, rgba(255, 0, 80, 0.15), rgba(0, 242, 254, 0.1)); border: 1px solid rgba(255, 0, 80, 0.2); margin-right: 12px; box-shadow: 0 10px 20px rgba(255, 0, 80, 0.1);">
                <i class="fa-brands fa-tiktok" style="color: #ff0050;"></i>
            </div>
            TikTok Business & Ads API
        </h2>
        <p class="text-dim fs-6 ms-1" style="max-width: 650px;">Otorisasikan akun TikTok Anda untuk mengelola Kampanye Iklan (Ads Manager) dan fitur Auto Post FYP langsung dari satu pintu.</p>
    </div>

    <div class="row g-4 position-relative z-1">
        <div class="col-lg-8">
            
            <?= $notif ?>

            <div class="glass-card mb-4 animate-slide-up delay-1">
                <div class="d-flex align-items-center flex-wrap gap-3">
                    <div class="icon-glass-circle flex-shrink-0" style="background: <?= $is_connected ? 'linear-gradient(135deg, rgba(16, 185, 129, 0.2), rgba(16, 185, 129, 0.05)); border-color: rgba(16, 185, 129, 0.4);' : '' ?>">
                        <i class="fa-brands fa-tiktok fs-2 <?= $is_connected ? 'text-success' : 'text-white' ?>" style="filter: drop-shadow(0 0 10px <?= $is_connected ? 'rgba(16,185,129,0.5)' : 'rgba(255, 0, 80, 0.5)' ?>);"></i>
                    </div>
                    <div class="flex-grow-1">
                        <h5 class="fw-bold text-white mb-2">Status Koneksi Profil TikTok</h5>
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <?php if($is_connected): ?>
                                <span class="badge-glass text-info border-info" style="background: rgba(6, 182, 212, 0.1);"><i class="fa-solid fa-user-check me-1"></i> Terhubung: <?= htmlspecialchars($nama_tiktok) ?></span>
                                <span class="badge-glass text-success border-success" style="background: rgba(16, 185, 129, 0.1);"><i class="fa-solid fa-shield-check me-1"></i> API Aktif</span>
                                <form action="" method="POST" class="ms-auto" onsubmit="return confirm('Yakin ingin memutus akses TikTok Ads Anda? Data kampanye mungkin terhenti pemantauannya.');">
                                    <button type="submit" name="putus_tiktok" class="btn btn-sm btn-outline-danger rounded-pill px-4 fw-bold">
                                        <i class="fa-solid fa-plug-circle-xmark me-1"></i> Putuskan
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="badge-glass text-danger border-danger" style="background: rgba(239, 68, 68, 0.1);"><i class="fa-solid fa-link-slash me-1"></i> Belum Terhubung</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <?php if(!$is_connected): ?>
                    <div class="mt-4 pt-4 border-top" style="border-color: rgba(255,255,255,0.05) !important;">
                        <a href="#" onclick="window.open('<?= $url_login_tiktok ?>', 'TikTokLogin', 'width=600,height=700,top=100,left=100,scrollbars=yes'); return false;" class="btn btn-tiktok w-100 fw-bold py-3 fs-6 text-decoration-none text-center">
                            <i class="fa-solid fa-lock-open me-2"></i> OTORISASI AKUN TIKTOK ADS
                        </a>
                        <p class="text-center text-dim small mt-3 mb-0"><i class="fa-solid fa-shield-halved text-success me-1"></i> Menggunakan protokol keamanan OAuth 2.0 resmi dari TikTok For Business.</p>
                    </div>
                <?php endif; ?>
            </div>

            <?php if($is_connected): ?>
                <div class="animate-slide-up delay-2">
                    <h5 class="fw-bold text-white mb-3 d-flex align-items-center">
                        <i class="fa-solid fa-bullhorn text-info me-2" style="color: #00f2fe !important;"></i> Daftar Akun Iklan (Advertiser Accounts)
                    </h5>
                    
                    <?php if(empty($daftar_ads_account)): ?>
                        <div class="alert" style="background: rgba(245, 158, 11, 0.1); border: 1px dashed rgba(245, 158, 11, 0.3); color: #fcd34d; border-radius: 16px;">
                            <i class="fa-solid fa-triangle-exclamation me-2 fs-5 align-middle"></i> 
                            Anda belum memiliki <b>TikTok Ad Account</b>. Pastikan profil Anda sudah ditingkatkan ke TikTok for Business dan memiliki setidaknya satu akun iklan yang terdaftar di Business Center.
                        </div>
                    <?php else: ?>
                        <div class="row g-3">
                            <?php foreach($daftar_ads_account as $adv): 
                                $status_aktif = strtolower($adv['status']) == 'active';
                            ?>
                            <div class="col-md-6">
                                <div class="tt-ad-card position-relative overflow-hidden">
                                    <div style="position: absolute; top: 0; left: 0; width: 100%; height: 4px; background: <?= $status_aktif ? '#10b981' : '#ef4444' ?>;"></div>
                                    
                                    <div class="d-flex justify-content-between align-items-start mb-3 mt-1">
                                        <div>
                                            <h6 class="text-white fw-bold mb-1 text-truncate" style="max-width: 170px;" title="<?= htmlspecialchars($adv['name']) ?>"><?= htmlspecialchars($adv['name']) ?></h6>
                                            <code class="text-dim" style="background: rgba(0,0,0,0.3); padding: 2px 6px; border-radius: 4px; font-size: 0.7rem;">ID: <?= $adv['id'] ?></code>
                                        </div>
                                        <?php if($status_aktif): ?>
                                            <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-25 rounded-pill px-2 py-1" style="font-size: 0.65rem;">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger bg-opacity-25 text-danger border border-danger border-opacity-25 rounded-pill px-2 py-1" style="font-size: 0.65rem;">Tertunda</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="mb-4 flex-grow-1 p-3 rounded-3" style="background: rgba(0,0,0,0.2);">
                                        <p class="text-dim mb-1 text-uppercase fw-bold" style="font-size: 0.65rem; letter-spacing: 1px;">Status Keuangan</p>
                                        <div class="text-white fw-bold fs-6 mb-1 d-flex align-items-center"><i class="fa-solid fa-wallet text-success me-2"></i> Siap Digunakan</div>
                                        <small class="text-secondary" style="font-size: 0.7rem;">Akun ini akan muncul sebagai opsi pendanaan saat membuat kampanye iklan baru.</small>
                                    </div>
                                    
                                    <!-- MODIFIKASI: Tombol Buka TikTok Ads Manager diubah menjadi popup -->
                                    <a href="#" onclick="window.open('https://ads.tiktok.com/i18n/dashboard', 'TikTokAdsManager', 'width=1000,height=700,top=100,left=100,scrollbars=yes,resizable=yes'); return false;" class="btn w-100 fw-bold rounded-3" style="background: rgba(0, 242, 254, 0.1); color: #00f2fe; border: 1px solid rgba(0, 242, 254, 0.3); transition: 0.3s; text-decoration: none;" onmouseover="this.style.background='rgba(0, 242, 254, 0.2)'" onmouseout="this.style.background='rgba(0, 242, 254, 0.1)'">
                                        <i class="fa-solid fa-chart-line me-2"></i> Buka TikTok Ads Manager
                                    </a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-4 animate-slide-up delay-3">
            <div class="glass-card glass-card-hover h-100">
                <h6 class="fw-bold text-white mb-4 d-flex align-items-center"><i class="fa-solid fa-circle-info text-info fs-4 me-2"></i> Fitur Business API</h6>
                <ul class="list-unstyled text-dim small" style="line-height: 1.8;">
                    <li class="mb-3 d-flex align-items-start">
                        <i class="fa-solid fa-bullseye text-success mt-1 me-3 fs-6"></i> 
                        <span><strong>Kendali Penuh:</strong> Otorisasi ini mengizinkan MazzBot membaca laporan biaya (Spend), CTR, dan CPA dari iklan TikTok Anda secara *real-time*.</span>
                    </li>
                    <li class="mb-3 d-flex align-items-start">
                        <i class="fa-solid fa-video text-danger mt-1 me-3 fs-6"></i> 
                        <span><strong>Auto Post FYP:</strong> Selain iklan, token ini juga berfungsi untuk mengunggah konten video organik (*Creator*) langsung dari panel.</span>
                    </li>
                    <li class="d-flex align-items-start">
                        <i class="fa-solid fa-users text-primary mt-1 me-3 fs-6"></i> 
                        <span><strong>Manajemen Multi-Akun:</strong> Jika Anda adalah Agensi, semua *Ad Account* di bawah Business Center Anda akan otomatis ditarik.</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>