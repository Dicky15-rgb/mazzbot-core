<?php
session_start();
require 'koneksi.php';

// =========================================================================
// [FITUR BARU SULTAN] AJAX RADAR CEK STATUS OTOMATIS (AUTO-REFRESH)
// =========================================================================
if (isset($_POST['action']) && $_POST['action'] === 'cek_status_otomatis') {
    header('Content-Type: application/json');
    $ref = $conn->real_escape_string($_POST['ref']);
    
    $q_cek = $conn->query("SELECT status FROM riwayat_deposit WHERE merchant_ref = '$ref'");
    if ($q_cek && $q_cek->num_rows > 0) {
        $data = $q_cek->fetch_assoc();
        echo json_encode(['status' => strtoupper($data['status'])]);
    } else {
        echo json_encode(['status' => 'UNKNOWN']);
    }
    exit; 
}
// =========================================================================

// =========================================================================
// KONFIGURASI API TOKOPAY (DINAMIS DARI DATABASE)
// =========================================================================
$merchantId = '';
$secretKey  = '';

$q_api = $conn->query("SELECT merchant_id, secret_key FROM pengaturan_tokopay LIMIT 1");

if ($q_api && $q_api->num_rows > 0) {
    $api_data = $q_api->fetch_assoc();
    $merchantId = $api_data['merchant_id'];
    $secretKey  = $api_data['secret_key'];
} else {
    $merchantId = 'M241001DPOGO368';
    $secretKey  = '4ede2069a97d677a02b9828a6d4765084633ac393522d63fa5b314940'; 
}

$show_modal_upg = false;
$modal_upg_data = [];

// =========================================================================
// PROSES UPGRADE (PAYMENT GATEWAY TOKOPAY)
// =========================================================================
if (isset($_POST['beli_paket_qris'])) {
    $user_aktif = $_SESSION['username'] ?? 'Tamu';
    if ($user_aktif == 'Tamu') {
        echo "<script>alert('Silakan login terlebih dahulu!'); window.location.href='login.php';</script>";
        exit;
    }

    $paket = strtolower($_POST['paket']);
    $nominal = (int)$_POST['nominal_tagihan'];
    $metode = 'QRIS'; 

    $merchantRef = 'UPG-' . time() . '-' . rand(100, 999);

    $api_url = "https://api.tokopay.id/v1/order?merchant=" . $merchantId . "&secret=" . $secretKey . "&ref_id=" . $merchantRef . "&nominal=" . $nominal . "&metode=" . $metode;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
    
    $response = curl_exec($ch);
    $curl_error = curl_error($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false) {
        echo "<script>alert('🚨 CCTV ERROR JARINGAN:\\nHTTP: $http_code\\nCURL Error: $curl_error');</script>";
    } else {
        $hasil = json_decode($response, true);

        if (isset($hasil['status']) && $hasil['status'] == 'Success') {
            
            $qr_url = $hasil['data']['qr_link'] ?? '';
            $pay_url = $hasil['data']['pay_url'] ?? '';
            $reference = $hasil['data']['trx_id'] ?? $merchantRef;
            
            $conn->query("INSERT INTO riwayat_deposit (username, merchant_ref, reference, metode, jumlah, pay_code, qr_url, checkout_url, status) 
                          VALUES ('$user_aktif', '$merchantRef', '$reference', '$metode', '$nominal', '', '$qr_url', '$pay_url', 'UNPAID')");
            
            $show_modal_upg = true;
            $modal_upg_data = [
                'ref' => $merchantRef,
                'jumlah' => $nominal,
                'qr' => $qr_url
            ];
            
        } else {
            $error_msg = $hasil['error_msg'] ?? 'Koneksi ke Tokopay gagal.';
            $raw_response = addslashes(strip_tags($response)); 
            
            echo "<script>alert('🚨 CCTV MAZZBOT MELAPORKAN:\\n\\nHTTP Code: $http_code\\nPesan: $error_msg\\n\\nBalasan Mentah Server (RAW):\\n$raw_response');</script>";
        }
    }
}

// =========================================================================
// LOGIKA KLAIM KODE PROMO (FREE TRIAL 3 HARI)
// =========================================================================
$pesan_promo = '';
if (isset($_POST['btn_klaim_promo'])) {
    $user_aktif = $_SESSION['username'] ?? 'Tamu';
    if ($user_aktif == 'Tamu') {
        echo "<script>alert('Silakan login terlebih dahulu!'); window.location.href='login.php';</script>";
        exit;
    }

    $kode_input = strtoupper(trim($conn->real_escape_string($_POST['kode_promo'])));
    
    if ($kode_input === 'MAZZBOTFREE') {
        $q_cek = $conn->query("SELECT sudah_klaim_promo FROM pengguna WHERE username = '$user_aktif'");
        if ($q_cek && $q_cek->num_rows > 0) {
            $dt_cek = $q_cek->fetch_assoc();
            
            if ($dt_cek['sudah_klaim_promo'] == 1) {
                $pesan_promo = '<div class="alert alert-warning py-2 mb-3 border-warning text-warning" style="background: rgba(245, 158, 11, 0.1);"><i class="fa-solid fa-triangle-exclamation me-2"></i>Anda sudah pernah mengklaim promo ini. Berlaku 1x per akun.</div>';
            } else {
                $conn->query("UPDATE pengguna SET level='vip', expired_date=DATE_ADD(NOW(), INTERVAL 3 DAY), sudah_klaim_promo=1 WHERE username='$user_aktif'");
                $pesan_promo = '<div class="alert alert-success py-2 mb-3 border-success text-success" style="background: rgba(16, 185, 129, 0.1);"><i class="fa-solid fa-check-circle me-2"></i>SELAMAT! Free Trial VIP 3 Hari berhasil diaktifkan. Memuat ulang...</div>';
                
                echo "<script>setTimeout(function(){ window.location.href='harga.php'; }, 2500);</script>";
            }
        }
    } else {
        $pesan_promo = '<div class="alert alert-danger py-2 mb-3 border-danger text-danger" style="background: rgba(239, 68, 68, 0.1);"><i class="fa-solid fa-circle-xmark me-2"></i>Kode promo tidak valid atau sudah kedaluwarsa.</div>';
    }
}

include 'header.php'; 
include 'sidebar.php'; 

$username_login = $_SESSION['username'] ?? 'Tamu';

// =========================================================================
// AMBIL DATA LEVEL PENGGUNA
// =========================================================================
$user_level = 'free';
if ($username_login !== 'Tamu') {
    $q_user = $conn->query("SELECT level, role FROM pengguna WHERE username = '$username_login'");
    if ($q_user && $q_user->num_rows > 0) {
        $data_user = $q_user->fetch_assoc();
        $user_level = strtolower($data_user['level'] ?? 'free');
    }
}

$harga_pro_real = 50000;
$format_harga_pro = "Rp " . number_format($harga_pro_real, 0, ',', '.');
?>

<style>
    /* CSS PRICING CARDS */
    .pricing-card {
        border-radius: 28px;
        padding: 45px 35px;
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        position: relative;
        z-index: 1;
        background: rgba(15, 23, 42, 0.6);
        backdrop-filter: blur(25px) saturate(200%);
        -webkit-backdrop-filter: blur(25px) saturate(200%);
        border: 1px solid rgba(255, 255, 255, 0.08);
        box-shadow: 0 30px 60px rgba(0, 0, 0, 0.4);
    }
    .pricing-card:hover { transform: translateY(-12px); }
    
    .card-vip { border: 1px solid rgba(255, 215, 0, 0.3); }
    .card-vip:hover { box-shadow: 0 25px 50px rgba(255, 215, 0, 0.2); }
    
    .card-pro { border: 1px solid rgba(168, 85, 247, 0.3); }
    .card-pro:hover { box-shadow: 0 25px 50px rgba(168, 85, 247, 0.2); }

    .feat-list { list-style: none; padding: 0; margin-bottom: 30px; }
    .feat-item { display: flex; align-items: center; margin-bottom: 16px; font-size: 0.9rem; color: #cbd5e1; }
    .feat-icon { 
        width: 26px; height: 26px; border-radius: 50%; display: flex; align-items: center; justify-content: center; 
        margin-right: 14px; font-size: 0.7rem; flex-shrink: 0;
    }
    .icon-check { background: rgba(16, 185, 129, 0.15); color: #10b981; }
    .icon-lock { background: rgba(239, 68, 68, 0.15); color: #ef4444; }
    .icon-cross { background: rgba(148, 163, 184, 0.15); color: #94a3b8; }
    .icon-vip { background: rgba(255, 215, 0, 0.2); color: #FFD700; }
    .icon-pro { background: rgba(168, 85, 247, 0.2); color: #a855f7; }

    .ribbon-badge {
        position: absolute; top: -16px; left: 50%; transform: translateX(-50%);
        padding: 6px 20px; border-radius: 30px; font-size: 0.75rem; font-weight: 800; letter-spacing: 1.5px;
        box-shadow: 0 8px 15px rgba(0,0,0,0.3);
    }
    .ribbon-vip { background: linear-gradient(135deg, #FFD700, #F59E0B); color: #000; border: 1px solid #ffe55c; }
    .ribbon-pro { background: linear-gradient(135deg, #a855f7, #6366f1); color: #fff; border: 1px solid #c084fc; }
    
    .bg-glow-container { position: absolute; width: 100%; height: 100%; top: 0; left: 0; z-index: 0; overflow: hidden; pointer-events: none; }
    .bg-glow-1 { position: absolute; width: 400px; height: 400px; background: rgba(0, 242, 254, 0.12); filter: blur(80px); border-radius: 50%; top: 10%; left: 30%; }
    .bg-glow-2 { position: absolute; width: 400px; height: 400px; background: rgba(255, 215, 0, 0.1); filter: blur(80px); border-radius: 50%; bottom: 10%; right: 20%; }

    /* MODAL SULTAN */
    @keyframes modalPopUp {
        0% { transform: scale(0.9); opacity: 0; }
        100% { transform: scale(1); opacity: 1; }
    }
    .sultan-modal { 
        background: #0b1120 !important;
        border: 1px solid rgba(255, 255, 255, 0.05) !important; 
        border-radius: 20px !important; 
        box-shadow: 0 25px 80px rgba(0, 0, 0, 0.8), 0 0 0 1px rgba(0, 242, 254, 0.1) inset;
        padding: 40px 30px !important;
    }
    .modal.show .sultan-modal { animation: modalPopUp 0.4s cubic-bezier(0.2, 0.9, 0.3, 1.1) forwards; }
    
    .modal-logo-wrapper { display: flex; align-items: center; justify-content: center; gap: 12px; margin-bottom: 35px; }
    .modal-logo { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid #00f2fe; box-shadow: 0 0 15px rgba(0,242,254,0.3); }
    .modal-brand { color: #fff; font-size: 1.5rem; font-weight: 700; letter-spacing: -0.5px; margin: 0; }
    
    .qr-wrapper-sultan {
        background: #ffffff; padding: 12px; border-radius: 16px; margin: 20px auto 25px auto; width: fit-content;
        border: 2px solid rgba(0, 242, 254, 0.5); box-shadow: 0 10px 30px rgba(0, 242, 254, 0.15);
    }
    .qr-wrapper-sultan img { width: 100%; max-width: 220px; height: auto; border-radius: 8px; display: block; }
    
    .alert-sultan {
        background: rgba(15, 23, 42, 0.8); border: 1px solid rgba(0, 242, 254, 0.3);
        color: #e2e8f0; border-radius: 12px; padding: 15px; font-size: 0.85rem; text-align: left;
        display: flex; gap: 12px; align-items: flex-start; line-height: 1.5; margin-bottom: 25px;
    }
    .alert-sultan i { color: #f59e0b; font-size: 1.1rem; margin-top: 2px; }

    .btn-sultan-action {
        background: linear-gradient(90deg, #00f2fe 0%, #4facfe 100%);
        color: #000; border-radius: 12px; border: none; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 800;
        box-shadow: 0 8px 20px rgba(0, 242, 254, 0.25); transition: all 0.3s; padding: 16px; width: 100%; font-size: 0.9rem;
    }
    .btn-sultan-action:hover { transform: translateY(-2px); box-shadow: 0 12px 25px rgba(0, 242, 254, 0.4); color: #fff; }
    
    .btn-nanti { color: #64748b; font-weight: 600; font-size: 0.9rem; text-decoration: none; display: inline-block; margin-top: 15px; transition: 0.3s; }
    .btn-nanti:hover { color: #fff; }
</style>

<div class="main-wrapper position-relative">
    <div class="bg-glow-container">
        <div class="bg-glow-1"></div>
        <div class="bg-glow-2"></div>
    </div>

    <div class="text-center mb-5 pb-3 position-relative z-1">
        <h6 class="fw-bold text-uppercase mb-2" style="color: #4facfe; letter-spacing: 2px;">Harga & Investasi</h6>
        <h1 class="fw-bolder text-white mb-3" style="font-size: 2.8rem;">Pilih Paket <span class="text-danger">MazzBot</span></h1>
        <p class="text-dim mx-auto" style="max-width: 600px; font-size: 1.05rem;">Tingkatkan otomatisasi media sosial Anda tanpa batas. Masa aktif berlangganan adalah 1 Bulan (30 Hari).</p>
    </div>

    <div class="row justify-content-center mb-5 position-relative z-1">
        <div class="col-lg-6 col-md-8">
            <div class="p-4" style="background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(20px); border: 1px dashed rgba(0, 242, 254, 0.4); border-radius: 20px; box-shadow: 0 10px 30px rgba(0, 242, 254, 0.05);">
                <div class="d-flex align-items-center mb-3">
                    <div class="me-3 d-flex align-items-center justify-content-center" style="width:45px; height:45px; background: rgba(0, 242, 254, 0.1); border-radius: 12px; color: #00f2fe; font-size: 1.2rem;">
                        <i class="fa-solid fa-ticket"></i>
                    </div>
                    <div>
                        <h5 class="text-white fw-bold m-0">Punya Kode Promo?</h5>
                        <span class="text-dim" style="font-size: 0.85rem;">Masukkan kode untuk klaim Free Trial VIP 3 Hari</span>
                    </div>
                </div>
                
                <?= $pesan_promo ?>
                
                <form action="" method="POST" class="d-flex gap-2">
                    <input type="text" name="kode_promo" class="form-control text-uppercase fw-bold" placeholder="Masukkan Kode Promo" required style="background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; border-radius: 10px; text-align: center; letter-spacing: 1px;">
                    <button type="submit" name="btn_klaim_promo" class="btn fw-bold px-4 shadow-sm" style="background: linear-gradient(135deg, #00f2fe 0%, #4facfe 100%); color: #000; border-radius: 10px; flex-shrink: 0;">
                        KLAIM
                    </button>
                </form>
            </div>
        </div>
    </div>
    <div class="row g-4 justify-content-center position-relative z-1">
        
        <div class="col-lg-4 col-md-6">
            <div class="pricing-card card-free h-100 d-flex flex-column">
                <h4 class="text-white fw-bold mb-1">Paket Pemula</h4>
                <p class="text-dim small mb-4">Cocok untuk mencoba sistem</p>
                
                <div class="mb-4 pb-3 border-bottom" style="border-color: rgba(255,255,255,0.05) !important;">
                    <h1 class="text-white fw-bolder mb-0" style="font-size: 3rem;">Rp 0</h1>
                    <span class="text-dim fw-medium">/ selamanya</span>
                </div>

                <ul class="feat-list flex-grow-1">
                    <li class="feat-item"><div class="feat-icon icon-check"><i class="fa-solid fa-check"></i></div> <span><b>1 Akses</b> Bot Telegram Resmi</span></li>
                    <li class="feat-item"><div class="feat-icon icon-lock"><i class="fa-solid fa-lock"></i></div> <span class="text-dim">Akses WhatsApp <span class="badge bg-danger ms-1" style="font-size: 0.6rem;">Locked</span></span></li>
                    <li class="feat-item"><div class="feat-icon icon-lock"><i class="fa-solid fa-lock"></i></div> <span class="text-dim">Telegram Userbot <span class="badge bg-danger ms-1" style="font-size: 0.6rem;">Locked</span></span></li>
                    <li class="feat-item"><div class="feat-icon icon-check"><i class="fa-solid fa-check"></i></div> <span>Maksimal 2 Antrean Aktif</span></li>
                    <li class="feat-item"><div class="feat-icon icon-cross"><i class="fa-solid fa-xmark"></i></div> <span class="text-dim text-decoration-line-through">Unggah Massal (CSV)</span></li>
                    <li class="feat-item"><div class="feat-icon icon-lock"><i class="fa-solid fa-lock"></i></div> <span class="text-dim">Fitur Ads & Analitik <span class="badge bg-warning text-dark ms-1" style="font-size: 0.6rem;">VIP</span></span></li>
                </ul>

                <div class="mt-auto pt-3">
                    <?php if ($user_level == 'free'): ?>
                        <button class="btn w-100 fw-bold border" style="background: rgba(255,255,255,0.05); color: #94a3b8; border-color: rgba(255,255,255,0.1) !important; border-radius: 14px; padding: 15px;" disabled><i class="fa-solid fa-circle-check me-2"></i> Paket Saat Ini</button>
                    <?php else: ?>
                        <button class="btn w-100 fw-bold border" style="background: transparent; color: #64748b; border-color: rgba(255,255,255,0.1) !important; border-radius: 14px; padding: 15px;" disabled>Termasuk di Paket Anda</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6">
            <div class="pricing-card card-pro h-100 d-flex flex-column">
                <div class="ribbon-badge ribbon-pro"><i class="fa-solid fa-rectangle-ad me-1"></i> KHUSUS ADS</div>

                <h4 class="fw-bold mb-1" style="color: #a855f7;">Paket Khusus Ads</h4>
                <p class="text-dim small mb-4">Akses Fitur Periklanan Digital</p>
                
                <div class="mb-4 pb-3 border-bottom" style="border-color: rgba(168, 85, 247, 0.2) !important;">
                    <div class="d-flex align-items-baseline">
                        <span class="text-white fw-bold me-1" style="font-size: 1.5rem;">Rp</span>
                        <h1 class="text-white fw-bolder mb-0" style="font-size: 3.5rem; letter-spacing: -1px;">50<span style="font-size: 1.5rem; color: rgba(255,255,255,0.7);">.000</span></h1>
                    </div>
                    <span class="fw-bold small" style="color: #a855f7;">/ bulan</span>
                </div>

                <ul class="feat-list flex-grow-1 text-white">
                    <li class="feat-item"><div class="feat-icon icon-pro"><i class="fa-solid fa-square-poll-vertical"></i></div> <span><b>Akses Penuh Fitur Ads</b> <span class="text-dim" style="font-size:0.75rem;">(FB, IG, TikTok, Google, Shopee)</span></span></li>
                    <li class="feat-item"><div class="feat-icon icon-pro"><i class="fa-solid fa-chart-pie"></i></div> <span><b>Dashboard Analitik Ads</b> Lengkap</span></li>
                    <li class="feat-item"><div class="feat-icon icon-check"><i class="fa-solid fa-check"></i></div> <span><b>1 Akses</b> Bot Telegram Resmi</span></li>
                    <li class="feat-item"><div class="feat-icon icon-check"><i class="fa-solid fa-check"></i></div> <span>Maksimal 5 Antrean Aktif</span></li>
                    <li class="feat-item"><div class="feat-icon icon-lock"><i class="fa-solid fa-lock"></i></div> <span class="text-dim">Akses Multi-Sender WA <span class="badge bg-warning text-dark ms-1" style="font-size: 0.6rem;">VIP</span></span></li>
                </ul>

                <div class="mt-auto pt-3">
                    <?php if ($user_level == 'ads'): ?>
                        <button class="btn w-100 fw-bold shadow" style="background: rgba(168, 85, 247, 0.15); color: #c084fc; border: 1px solid rgba(168, 85, 247, 0.5); border-radius: 14px; padding: 15px; letter-spacing: 1px;" disabled>
                            <i class="fa-solid fa-circle-check me-2"></i> PAKET SAAT INI
                        </button>
                    <?php elseif ($user_level == 'vip'): ?>
                        <button class="btn w-100 fw-bold shadow" style="background: transparent; color: #64748b; border: 1px dashed rgba(168, 85, 247, 0.3); border-radius: 14px; padding: 15px; letter-spacing: 1px;" disabled>
                            <i class="fa-solid fa-check-double me-2"></i> INCLUDE DI VIP
                        </button>
                    <?php else: ?>
                        <form action="" method="POST">
                            <input type="hidden" name="paket" value="ads">
                            <input type="hidden" name="nominal_tagihan" value="<?= $harga_pro_real ?>">
                            <button type="submit" name="beli_paket_qris" class="btn w-100 fw-bold shadow-lg" style="background: linear-gradient(135deg, #a855f7 0%, #6366f1 100%); color: #fff; border-radius: 14px; padding: 15px; letter-spacing: 1px; transition: 0.3s;" onmouseover="this.style.transform='scale(1.02)'" onmouseout="this.style.transform='scale(1)'">
                                <i class="fa-solid fa-cart-shopping me-2"></i> BELI PAKET ADS
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6">
            <div class="pricing-card card-vip h-100 d-flex flex-column">
                <div class="ribbon-badge ribbon-vip"><i class="fa-solid fa-crown me-1"></i> SUPER SULTAN</div>

                <h4 class="fw-bold mb-1" style="color: #FFD700;">VIP Akses</h4>
                <p class="text-dim small mb-4">Akses Agensi & Multi-Platform</p>
                
                <div class="mb-4 pb-3 border-bottom" style="border-color: rgba(255, 215, 0, 0.2) !important;">
                    <div class="d-flex align-items-baseline">
                        <span class="text-white fw-bold me-1" style="font-size: 1.5rem;">Rp</span>
                        <h1 class="text-white fw-bolder mb-0" style="font-size: 3.5rem; letter-spacing: -1px;">300<span style="font-size: 1.5rem; color: rgba(255,255,255,0.7);">.000</span></h1>
                    </div>
                    <span class="fw-bold small" style="color: #FFD700;">/ bulan</span>
                </div>

                <ul class="feat-list flex-grow-1 text-white">
                    <li class="feat-item"><div class="feat-icon icon-vip"><i class="fa-solid fa-check-double"></i></div> <span><b>Hingga 7 Nomor</b> WA & Userbot</span></li>
                    <li class="feat-item"><div class="feat-icon icon-vip"><i class="fa-solid fa-comments"></i></div> <span><b>Akses Penuh Live Chat VIP</b></span></li>
                    <li class="feat-item"><div class="feat-icon icon-vip"><i class="fa-solid fa-bullhorn"></i></div> <span><b>Akses Penuh Fitur Ads</b> <span class="text-dim" style="font-size:0.75rem;">(FB, IG, TikTok, Google, Shopee)</span></span></li>
                    <li class="feat-item"><div class="feat-icon icon-vip"><i class="fa-solid fa-chart-line"></i></div> <span><b>Dashboard Analitik Ads</b> Lengkap</span></li>
                    <li class="feat-item"><div class="feat-icon icon-check"><i class="fa-solid fa-check"></i></div> <span>Multi-Sender Broadcast Acak</span></li>
                    <li class="feat-item"><div class="feat-icon icon-check"><i class="fa-solid fa-check"></i></div> <span>Dukungan Prioritas 24/7</span></li>
                </ul>

                <div class="mt-auto pt-3">
                    <?php if ($user_level == 'vip'): ?>
                        <button class="btn w-100 fw-bold shadow" style="background: rgba(255, 215, 0, 0.15); color: #FFD700; border: 1px solid rgba(255, 215, 0, 0.5); border-radius: 14px; padding: 15px; letter-spacing: 1px;" disabled>
                            <i class="fa-solid fa-circle-check me-2"></i> PAKET SAAT INI
                        </button>
                    <?php else: ?>
                        <form action="" method="POST">
                            <input type="hidden" name="paket" value="vip">
                            <input type="hidden" name="nominal_tagihan" value="300000">
                            <button type="submit" name="beli_paket_qris" class="btn w-100 fw-bold shadow-lg" style="background: linear-gradient(135deg, #FFD700 0%, #FFA500 100%); color: #000; border-radius: 14px; padding: 15px; letter-spacing: 1px; transition: 0.3s;" onmouseover="this.style.transform='scale(1.02)'" onmouseout="this.style.transform='scale(1)'">
                                <i class="fa-solid fa-gem me-2"></i> UPGRADE KE VIP VIA QRIS
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>
</div>

<div class="modal fade" id="modalUpgrade" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content sultan-modal text-center">
        
        <div class="modal-logo-wrapper">
            <img src="https://dqstore20.wordpress.com/wp-content/uploads/2026/04/f6b00655-f303-44b4-b562-589679295851.jpg" class="modal-logo" alt="Logo">
            <h3 class="modal-brand">MazzBot</h3>
        </div>

        <div class="text-secondary fw-bold mb-1" style="font-size: 0.7rem; letter-spacing: 2px;">TOTAL PEMBAYARAN</div>
        <h1 class="fw-bolder mb-2" style="color: #00f2fe; font-size: 3rem; letter-spacing: -1px;" id="mUpgTotal">Rp 0</h1>
        
        <p class="text-secondary" style="font-size: 0.85rem;" id="modalInstruksi">Scan QRIS di bawah untuk aktivasi otomatis:</p>
        
        <div class="qr-wrapper-sultan" id="modalBoxQR">
            <img id="mUpgImg" src="" alt="QRIS">
        </div>
        
        <div class="alert-sultan" id="modalAlert">
            <i class="fa-solid fa-bolt"></i> 
            <div>Akun Anda akan otomatis aktif dalam 1-3 menit setelah pembayaran berhasil.</div>
        </div>

        <div id="radarLoading" class="mt-3 mb-3">
            <span class="spinner-grow spinner-grow-sm text-info me-2" role="status" aria-hidden="true"></span>
            <span class="text-info small fw-bold">Menunggu pembayaran otomatis...</span>
        </div>
        
        <button onclick="window.location.href='harga.php';" class="btn-sultan-action" id="btnCekStatus">
            <i class="fa-solid fa-rotate me-2"></i> CEK STATUS PEMBAYARAN
        </button>
        
        <a href="#" class="btn-nanti" data-bs-dismiss="modal">Nanti Saja</a>
    </div>
  </div>
</div>

<script>
    let intervalRadar;

    <?php if($show_modal_upg): ?>
        document.addEventListener("DOMContentLoaded", function() {
            let ref = '<?= $modal_upg_data['ref'] ?>';
            
            document.getElementById('mUpgTotal').innerText = 'Rp ' + '<?= number_format($modal_upg_data['jumlah'], 0, ',', '.') ?>';
            document.getElementById('mUpgImg').src = '<?= $modal_upg_data['qr'] ?>';
            
            var upgradeModal = new bootstrap.Modal(document.getElementById('modalUpgrade'));
            upgradeModal.show();

            if (intervalRadar) clearInterval(intervalRadar);
            
            intervalRadar = setInterval(() => {
                let formData = new FormData();
                formData.append('action', 'cek_status_otomatis');
                formData.append('ref', ref);

                fetch('', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'PAID' || data.status === 'SUCCESS') {
                        clearInterval(intervalRadar);
                        
                        document.getElementById('modalBoxQR').style.display = 'none';
                        document.getElementById('modalInstruksi').style.display = 'none';
                        document.getElementById('modalAlert').style.display = 'none';
                        
                        document.getElementById('radarLoading').innerHTML = '<i class="fa-solid fa-crown text-warning fa-3x mb-3" style="animation: floatElement 3s infinite;"></i><br><h3 class="text-white fw-bold mb-1">SELAMAT!</h3><span class="text-success fw-bold">AKUN ANDA TELAH BERHASIL DI-UPGRADE</span>';
                        
                        let btn = document.getElementById('btnCekStatus');
                        btn.style.background = 'linear-gradient(135deg, #10b981 0%, #059669 100%)';
                        btn.style.color = '#fff';
                        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> Memuat ulang sistem...';
                        
                        setTimeout(() => { window.location.href = 'harga.php'; }, 3000);
                    }
                })
                .catch(err => console.log('Radar Error:', err));
            }, 3000);
        });

        document.getElementById('modalUpgrade').addEventListener('hidden.bs.modal', function () {
            if (intervalRadar) clearInterval(intervalRadar);
        });
    <?php endif; ?>
</script>

<?php include 'footer.php'; ?>