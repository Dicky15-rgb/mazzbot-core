<?php
session_start();
// WAJIB AKTIF BIAR NYAMBUNG KE DATABASE
require 'koneksi.php'; 

if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }

$user_aktif = $_SESSION['username'];

// ==========================================
// ⚙️ KONFIGURASI APLIKASI META MAZZBOT
// ==========================================
$app_id = '1270929838009006'; 
$app_secret = '950e6a64ea7188531b277b2489301236'; 
// PERUBAHAN DOMAIN: Menggunakan domain mazzbot.xyz yang baru
$redirect_uri = 'https://mazzbot.xyz/hubungkan_ads.php'; 
// PERUBAHAN: Menambahkan izin untuk membaca daftar Halaman/Fanspage
$permissions = ['ads_management', 'ads_read', 'business_management', 'public_profile', 'pages_show_list', 'pages_read_engagement'];

$pesan_sukses = "";
$is_connected = false;
$nama_fb_terhubung = "";
$fb_access_token = "";

// Tangkap notifikasi sukses/gagal dari proses Popup
if (isset($_GET['status_login'])) {
    if ($_GET['status_login'] == 'sukses') {
        $pesan_sukses = "Akun Facebook berhasil terhubung permanen ke MazzBot! 🔥";
    } else {
        $pesan_error_api = "Gagal menyimpan token Meta ke database!";
    }
}

// ==========================================
// FITUR PUTUSKAN KONEKSI
// ==========================================
if (isset($_GET['putuskan'])) {
    $conn->query("UPDATE pengguna SET fb_access_token = NULL, fb_ad_account_id = NULL, fb_name = NULL WHERE username = '$user_aktif'");
    header("Location: hubungkan_ads.php");
    exit;
}

// ==========================================
// LOGIKA PENANGKAP TOKEN (BERJALAN DI DALAM POPUP)
// ==========================================
if (isset($_GET['code'])) {
    $code = $_GET['code'];
    
    $token_url = "https://graph.facebook.com/v19.0/oauth/access_token?client_id={$app_id}&redirect_uri={$redirect_uri}&client_secret={$app_secret}&code={$code}";
    $response = @file_get_contents($token_url);
    $params = json_decode($response, true);
    
    if (isset($params['access_token'])) {
        $access_token = $params['access_token'];
        
        $graph_url = "https://graph.facebook.com/v19.0/me?fields=id,name&access_token={$access_token}";
        $user_data_json = @file_get_contents($graph_url);
        $user_data = json_decode($user_data_json, true);
        
        $fb_name = $user_data['name'] ?? 'User FB';
        
        $stmt = $conn->prepare("UPDATE pengguna SET fb_access_token = ?, fb_name = ? WHERE username = ?");
        $stmt->bind_param("sss", $access_token, $fb_name, $user_aktif);
        
        $status = $stmt->execute() ? 'sukses' : 'gagal';

        // SCRIPT AJAIB: Menutup Popup & Me-refresh Halaman Utama
        echo "<script>
                if (window.opener !== null && !window.opener.closed) {
                    window.opener.location.href = 'hubungkan_ads.php?status_login=" . $status . "';
                    window.close(); // Tutup popup ini
                } else {
                    window.location.href = 'hubungkan_ads.php?status_login=" . $status . "';
                }
              </script>";
        exit; // Hentikan PHP di sini agar tidak memuat tampilan dashboard di dalam popup kecil
    }
}

// ==========================================
// 1. CEK STATUS SAAT HALAMAN DIBUKA
// ==========================================
$q_cek = $conn->query("SELECT fb_access_token, fb_name FROM pengguna WHERE username = '$user_aktif'");
if ($q_cek && $q_cek->num_rows > 0) {
    $data_user = $q_cek->fetch_assoc();
    if (!empty($data_user['fb_access_token'])) {
        $is_connected = true; 
        $nama_fb_terhubung = $data_user['fb_name'];
        $fb_access_token = $data_user['fb_access_token'];
    }
}

// ==========================================
// 2. TARIK DAFTAR MULTI-AKUN DARI META API
// ==========================================
$daftar_akun_iklan = [];
$pesan_error_api = $pesan_error_api ?? "";

if ($is_connected && !empty($fb_access_token)) {
    $api_url = "https://graph.facebook.com/v19.0/me/adaccounts?fields=account_id,name,balance,currency,account_status&access_token=" . $fb_access_token;
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $api_response = curl_exec($ch);
    curl_close($ch);
    
    $data_fb = json_decode($api_response, true);
    
    if (isset($data_fb['data'])) {
        $daftar_akun_iklan = $data_fb['data'];
    } elseif (isset($data_fb['error'])) {
        $pesan_error_api = "Gagal memuat data Meta: " . htmlspecialchars($data_fb['error']['message'] ?? 'Token Expired');
    }
}

$login_url = "https://www.facebook.com/v19.0/dialog/oauth?client_id={$app_id}&redirect_uri={$redirect_uri}&scope=" . implode(',', $permissions);

include 'header.php'; 
include 'sidebar.php'; 
?>

<style>
    /* ========================================================
       CSS ULTRA GLASSMORPHISM & ANIMATION (META THEME)
       ======================================================== */
    .bg-glow-container {
        position: absolute; width: 100%; height: 100%; top: 0; left: 0; z-index: 0; overflow: hidden; pointer-events: none;
    }
    .bg-glow-1 { position: absolute; width: 450px; height: 450px; background: rgba(24, 119, 242, 0.15); filter: blur(100px); border-radius: 50%; top: -5%; left: 10%; animation: floatGlow 10s infinite alternate ease-in-out; }
    .bg-glow-2 { position: absolute; width: 400px; height: 400px; background: rgba(168, 85, 247, 0.1); filter: blur(90px); border-radius: 50%; bottom: -5%; right: 10%; animation: floatGlow 8s infinite alternate-reverse ease-in-out; }

    @keyframes floatGlow {
        0% { transform: translate(0, 0); }
        100% { transform: translate(30px, 30px); }
    }

    .glass-card {
        background: rgba(15, 23, 42, 0.65);
        backdrop-filter: blur(30px) saturate(180%);
        -webkit-backdrop-filter: blur(30px) saturate(180%);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 24px;
        box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4), inset 0 1px 0 rgba(255, 255, 255, 0.1);
        padding: 35px;
        position: relative;
        z-index: 1;
        transition: transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275), box-shadow 0.4s ease;
    }
    .glass-card-hover:hover {
        transform: translateY(-8px);
        box-shadow: 0 35px 70px rgba(0, 0, 0, 0.6), 0 0 30px rgba(24, 119, 242, 0.15);
        border-color: rgba(24, 119, 242, 0.3);
    }

    /* Animasi Masuk berurutan */
    .animate-slide-up {
        animation: slideUpFade 0.7s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        opacity: 0; transform: translateY(40px);
    }
    .delay-1 { animation-delay: 0.15s; }
    .delay-2 { animation-delay: 0.3s; }
    .delay-3 { animation-delay: 0.45s; }
    @keyframes slideUpFade { to { opacity: 1; transform: translateY(0); } }

    @keyframes floatBadge {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-5px); }
    }
    .floating-badge { animation: floatBadge 3s ease-in-out infinite; }

    /* Tombol Meta Khusus SULTAN */
    .btn-meta {
        background: linear-gradient(135deg, #1877F2 0%, #0d6efd 100%);
        color: white; border: none; border-radius: 16px;
        box-shadow: 0 12px 25px rgba(24, 119, 242, 0.35);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); letter-spacing: 0.5px;
    }
    .btn-meta:hover { transform: translateY(-4px) scale(1.02); box-shadow: 0 20px 40px rgba(24, 119, 242, 0.5); color: white; border: 1px solid rgba(255,255,255,0.2); }

    /* Kartu Ad Account SULTAN */
    .ad-account-card {
        background: linear-gradient(145deg, rgba(255, 255, 255, 0.03), rgba(0,0,0,0.2));
        border: 1px solid rgba(255, 255, 255, 0.05);
        border-radius: 20px;
        padding: 25px;
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        height: 100%;
        display: flex;
        flex-direction: column;
        position: relative;
        overflow: hidden;
    }
    .ad-account-card::before {
        content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 100%;
        background: linear-gradient(135deg, rgba(24,119,242,0.1), transparent); opacity: 0; transition: 0.4s;
    }
    .ad-account-card:hover {
        background: rgba(255, 255, 255, 0.05);
        border-color: rgba(24, 119, 242, 0.3);
        transform: translateY(-5px);
        box-shadow: 0 15px 35px rgba(0,0,0,0.5);
    }
    .ad-account-card:hover::before { opacity: 1; }

    .badge-glass {
        background: rgba(255,255,255,0.1);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255,255,255,0.2);
        padding: 8px 16px; font-weight: 800; border-radius: 20px; font-size: 0.85rem; letter-spacing: 0.5px;
    }
    
    /* Ikon Lingkaran Kaca */
    .icon-glass-circle {
        width: 75px; height: 75px;
        background: linear-gradient(135deg, rgba(24, 119, 242, 0.2), rgba(24, 119, 242, 0.05));
        border: 1px solid rgba(24, 119, 242, 0.3);
        border-radius: 50%; display: flex; align-items: center; justify-content: center;
        box-shadow: 0 0 25px rgba(24, 119, 242, 0.2);
    }
</style>

<div class="main-wrapper position-relative">
    <div class="bg-glow-container">
        <div class="bg-glow-1"></div>
        <div class="bg-glow-2"></div>
    </div>

    <div class="mb-5 position-relative z-1 animate-slide-up">
        <h2 class="fw-bolder text-white mb-2 d-flex align-items-center" style="letter-spacing: -0.5px;">
            <div class="d-inline-flex align-items-center justify-content-center floating-badge" style="width: 55px; height: 55px; border-radius: 16px; background: linear-gradient(135deg, rgba(24, 119, 242, 0.15), rgba(24, 119, 242, 0.02)); border: 1px solid rgba(24, 119, 242, 0.3); margin-right: 15px; box-shadow: 0 10px 25px rgba(24, 119, 242, 0.2);">
                <i class="fa-brands fa-meta fs-3" style="color: #1877F2;"></i>
            </div>
            Integrasi Meta Ads
        </h2>
        <p class="text-dim fs-6 ms-1" style="max-width: 650px; line-height: 1.6;">Pusat kendali aman untuk mengelola koneksi akun Facebook dan multi-saldo iklan (Business Manager) Anda secara terpusat.</p>
    </div>

    <div class="row g-4 position-relative z-1">
        <div class="col-lg-8">
            
            <?php if($pesan_sukses != ""): ?>
                <div class="animate-slide-up">
                    <div class="alert text-white border-0 shadow-sm mb-4 d-flex align-items-center" role="alert" style="background: rgba(16, 185, 129, 0.2); backdrop-filter: blur(15px); border: 1px solid rgba(16, 185, 129, 0.4) !important; border-radius: 20px; padding: 18px 25px; box-shadow: 0 10px 30px rgba(16, 185, 129, 0.2);">
                        <i class="fa-solid fa-circle-check fs-3 me-3 text-success"></i>
                        <div class="fw-bolder text-success fs-6"><?= $pesan_sukses ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="glass-card mb-4 animate-slide-up delay-1">
                <div class="d-flex align-items-center flex-wrap gap-4">
                    <div class="icon-glass-circle flex-shrink-0">
                        <i class="fa-brands fa-facebook-f text-primary fs-1"></i>
                    </div>
                    <div class="flex-grow-1">
                        <h5 class="fw-bolder text-white mb-2" style="letter-spacing: 0.5px;">Status Koneksi Profil FB</h5>
                        <div class="d-flex align-items-center flex-wrap gap-2 mt-2">
                            <?php if($is_connected): ?>
                                <span class="badge-glass text-success border-success" style="background: rgba(16, 185, 129, 0.1);"><i class="fa-solid fa-link me-1"></i> Terhubung: <?= htmlspecialchars($nama_fb_terhubung) ?></span>
                                <a href="?putuskan=true" class="btn btn-sm btn-outline-danger rounded-pill px-4 py-2 fw-bold ms-auto" style="border-width: 2px;" onclick="return confirm('Apakah Anda yakin ingin memutus koneksi akun Facebook ini dari MazzBot?')">
                                    <i class="fa-solid fa-plug-circle-xmark me-1"></i> Putuskan Akses
                                </a>
                            <?php else: ?>
                                <span class="badge-glass text-danger border-danger" style="background: rgba(239, 68, 68, 0.1);"><i class="fa-solid fa-link-slash me-1"></i> Belum Terhubung</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <?php if(!$is_connected): ?>
                    <div class="mt-4 pt-4 border-top" style="border-color: rgba(255,255,255,0.05) !important;">
                        <button onclick="bukaLoginMeta('<?= $login_url ?>')" class="btn btn-meta w-100 fw-bolder py-3 fs-6">
                            <i class="fa-brands fa-facebook me-2"></i> OTORISASI AKUN FACEBOOK
                        </button>
                        <p class="text-center text-dim small mt-3 mb-0" style="font-size: 0.85rem;"><i class="fa-solid fa-shield-halved text-success me-1"></i> MazzBot menggunakan API resmi OAuth Meta. Kami tidak akan pernah menyimpan password Anda.</p>
                    </div>
                <?php endif; ?>
            </div>

            <?php if($is_connected): ?>
                <div class="animate-slide-up delay-2">
                    <h5 class="fw-bolder text-white mb-4 d-flex align-items-center pt-3" style="letter-spacing: 0.5px;">
                        <div class="icon-glass-circle me-3" style="width: 40px; height: 40px; border-radius: 12px; background: rgba(0, 242, 254, 0.1); border-color: rgba(0, 242, 254, 0.3);">
                            <i class="fa-solid fa-layer-group text-info fs-6"></i>
                        </div>
                        Daftar Akun Iklan (Ad Accounts)
                    </h5>
                    
                    <?php if($pesan_error_api != ""): ?>
                        <div class="alert shadow-sm" style="background: rgba(239, 68, 68, 0.1); border: 1px dashed rgba(239, 68, 68, 0.3); color: #fca5a5; border-radius: 16px; padding: 20px;"><i class="fa-solid fa-triangle-exclamation me-2 fs-5"></i> <?= $pesan_error_api ?></div>
                    <?php elseif(empty($daftar_akun_iklan)): ?>
                        <div class="alert shadow-sm" style="background: rgba(245, 158, 11, 0.1); border: 1px dashed rgba(245, 158, 11, 0.3); color: #fcd34d; border-radius: 16px; padding: 20px;"><i class="fa-solid fa-triangle-exclamation me-2 fs-5"></i> Tidak ada akun iklan yang terdeteksi di profil FB ini. Pastikan Anda memiliki Business Manager (BM).</div>
                    <?php else: ?>
                        <div class="row g-4">
                            <?php foreach($daftar_akun_iklan as $index => $akun): 
                                $act_id = str_replace('act_', '', $akun['account_id']);
                                $nama_akun = $akun['name'] ?? 'Akun Tanpa Nama';
                                $status_aktif = (isset($akun['account_status']) && $akun['account_status'] == 1);
                                $billing_link = "https://adsmanager.facebook.com/ads/manager/billing?act=" . $act_id;
                                $anim_delay = 0.2 + ($index * 0.1); // Staggered delay untuk grid
                            ?>
                            <div class="col-md-6 animate-slide-up" style="animation-delay: <?= $anim_delay ?>s;">
                                <div class="ad-account-card">
                                    <div style="position: absolute; top: 0; left: 0; width: 100%; height: 5px; background: <?= $status_aktif ? 'linear-gradient(90deg, #10b981, #34d399)' : 'linear-gradient(90deg, #ef4444, #f87171)' ?>; box-shadow: 0 0 10px <?= $status_aktif ? 'rgba(16,185,129,0.5)' : 'rgba(239,68,68,0.5)' ?>;"></div>
                                    
                                    <div class="d-flex justify-content-between align-items-start mb-3 mt-1 position-relative z-1">
                                        <div>
                                            <h6 class="text-white fw-bolder mb-2 text-truncate" style="max-width: 180px; letter-spacing: 0.5px;" title="<?= htmlspecialchars($nama_akun) ?>"><?= htmlspecialchars($nama_akun) ?></h6>
                                            <code class="text-dim" style="background: rgba(0,0,0,0.5); padding: 4px 8px; border-radius: 6px; font-size: 0.75rem; border: 1px solid rgba(255,255,255,0.05);"><i class="fa-solid fa-hashtag me-1 opacity-50"></i><?= $act_id ?></code>
                                        </div>
                                        <?php if($status_aktif): ?>
                                            <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-25 rounded-pill px-3 py-1 fw-bold" style="font-size: 0.7rem; letter-spacing: 0.5px;">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger bg-opacity-25 text-danger border border-danger border-opacity-25 rounded-pill px-3 py-1 fw-bold" style="font-size: 0.7rem; letter-spacing: 0.5px;">Nonaktif</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="mb-4 flex-grow-1 p-3 rounded-4 position-relative z-1" style="background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.02);">
                                        <p class="text-dim mb-2 text-uppercase fw-bold" style="font-size: 0.7rem; letter-spacing: 1.5px;">Informasi Saldo Iklan</p>
                                        <div class="text-warning fw-bolder fs-6 mb-1 d-flex align-items-center"><i class="fa-solid fa-eye-slash me-2"></i> Disembunyikan Meta</div>
                                        <small class="text-secondary" style="font-size: 0.75rem; line-height: 1.5;">Kebijakan privasi Meta membatasi intip saldo API. Cek via tombol di bawah.</small>
                                    </div>
                                    
                                    <button onclick="bukaBillingMeta('<?= $billing_link ?>')" class="btn w-100 fw-bold rounded-4 py-2 position-relative z-1" style="background: rgba(16, 185, 129, 0.1); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3); transition: 0.3s; letter-spacing: 0.5px;" onmouseover="this.style.background='rgba(16, 185, 129, 0.2)'; this.style.transform='translateY(-2px)';" onmouseout="this.style.background='rgba(16, 185, 129, 0.1)'; this.style.transform='translateY(0)';">
                                        <i class="fa-solid fa-money-bill-transfer me-2"></i> Cek & Isi Saldo
                                    </button>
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
                <h5 class="fw-bolder text-white mb-4 d-flex align-items-center" style="letter-spacing: 0.5px;"><i class="fa-solid fa-circle-info text-info fs-3 me-3"></i> Panduan Sistem</h5>
                <ul class="list-unstyled text-dim small" style="line-height: 1.8;">
                    <li class="mb-4 d-flex align-items-start">
                        <div class="icon-glass-circle mt-1 me-3 flex-shrink-0" style="width: 35px; height: 35px; border-radius: 10px; background: rgba(16,185,129,0.1); border-color: rgba(16,185,129,0.3);">
                            <i class="fa-solid fa-layer-group text-success fs-6"></i> 
                        </div>
                        <span><strong class="text-white d-block mb-1" style="font-size: 0.9rem;">Deteksi Otomatis</strong> Semua akun iklan (Business Manager/Personal) yang terhubung dengan Profil FB Anda akan otomatis muncul secara cerdas di layar ini.</span>
                    </li>
                    <li class="mb-4 d-flex align-items-start">
                        <div class="icon-glass-circle mt-1 me-3 flex-shrink-0" style="width: 35px; height: 35px; border-radius: 10px; background: rgba(245,158,11,0.1); border-color: rgba(245,158,11,0.3);">
                            <i class="fa-solid fa-eye-slash text-warning fs-6"></i> 
                        </div>
                        <span><strong class="text-white d-block mb-1" style="font-size: 0.9rem;">Saldo Prabayar</strong> Meta merahasiakan nominal saldo Prabayar (Doku/Transfer Bank) via API. Silakan cek atau isi saldo langsung melalui tombol hijau.</span>
                    </li>
                    <li class="d-flex align-items-start">
                        <div class="icon-glass-circle mt-1 me-3 flex-shrink-0" style="width: 35px; height: 35px; border-radius: 10px; background: rgba(59,130,246,0.1); border-color: rgba(59,130,246,0.3);">
                            <i class="fa-solid fa-bullseye text-primary fs-6"></i> 
                        </div>
                        <span><strong class="text-white d-block mb-1" style="font-size: 0.9rem;">Pilih Saat Posting</strong> Di menu pembuatan iklan nanti, Anda dapat leluasa memilih akun iklan mana yang akan digunakan untuk mendanai kampanye target Anda.</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
// Fungsi untuk memunculkan Popup Login FB (Tidak diubah)
function bukaLoginMeta(url) {
    var width = 600;
    var height = 700;
    var left = (window.innerWidth - width) / 2;
    var top = (window.innerHeight - height) / 2;
    
    // Buka jendela popup di tengah layar
    window.open(url, 'LoginMeta', 'width=' + width + ',height=' + height + ',top=' + top + ',left=' + left + ',toolbar=no,menubar=no,scrollbars=yes,resizable=yes');
}

// Fungsi untuk memunculkan Popup Billing FB (Tidak diubah)
function bukaBillingMeta(url) {
    var width = 900;
    var height = 700;
    var left = (window.innerWidth - width) / 2;
    var top = (window.innerHeight - height) / 2;
    
    window.open(url, 'PembayaranMeta', 'width=' + width + ',height=' + height + ',top=' + top + ',left=' + left + ',toolbar=no,menubar=no,scrollbars=yes,resizable=yes');
    
    setTimeout(function() {
        alert("Jendela resmi Meta Billing telah dibuka.\n\nJika ini adalah Akun Prabayar, saldo riil Anda hanya bisa dilihat di dalam jendela popup tersebut.");
    }, 1500);
}
</script>

<?php include 'footer.php'; ?>