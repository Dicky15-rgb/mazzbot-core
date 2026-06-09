<?php
session_start();
require 'koneksi.php';

if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }
$user_aktif = $_SESSION['username'];

// =========================================================================
// KONFIGURASI API SMM MEDANPEDIA (DINAMIS & AMAN)
// =========================================================================
$api_url_order = 'https://api.medanpedia.co.id/order'; 
$api_url_status = 'https://api.medanpedia.co.id/status'; 

// Nilai Default (Akan dipakai kalau tabel DB belum ada)
$api_id  = '40330'; 
$api_key = 'ijmpdt-hflwmd-hypzu3-ap6yfq-i1eskd';

// Gunakan try-catch agar halaman tidak blank putih jika tabel belum dibuat
try {
    $q_api = $conn->query("SELECT api_id, api_key FROM pengaturan_smm LIMIT 1");
    if ($q_api && $q_api->num_rows > 0) {
        $api_data = $q_api->fetch_assoc();
        $api_id = $api_data['api_id'];
        $api_key = $api_data['api_key'];
    }
} catch (Exception $e) {
    // Abaikan error, tetap gunakan $api_id dan $api_key default di atas
}

// =========================================================================
// 1. LOGIKA PEMROSESAN ORDER KE SERVER PUSAT
// =========================================================================
if (isset($_POST['action']) && $_POST['action'] == 'buat_pesanan') {
    header('Content-Type: application/json');
    
    $service_id = $conn->real_escape_string($_POST['layanan']);
    $target     = trim($_POST['target']);
    $jumlah     = (int)$_POST['jumlah'];
    
    // CEK VALIDITAS LAYANAN (Harga Jual di DB sudah termasuk markup dari Admin)
    $cek_layanan = $conn->query("SELECT * FROM smm_services WHERE service_id = '$service_id'");
    if($cek_layanan->num_rows == 0) {
        echo json_encode(['status' => 'error', 'pesan' => 'Layanan tidak ditemukan!']); exit;
    }
    
    $l = $cek_layanan->fetch_assoc();
    
    if($jumlah < $l['min_order'] || $jumlah > $l['max_order']) {
        echo json_encode(['status' => 'error', 'pesan' => "Jumlah harus antara {$l['min_order']} - {$l['max_order']}!"]); exit;
    }

    $total_modal = ($l['harga_modal'] / 1000) * $jumlah;
    $total_jual  = ($l['harga_jual'] / 1000) * $jumlah;

    // CEK SALDO LOKAL
    $q_sal = $conn->query("SELECT saldo FROM pengguna WHERE username = '$user_aktif'");
    $saldo_lokal = $q_sal->fetch_assoc()['saldo'] ?? 0;

    if ($saldo_lokal < $total_jual) {
        echo json_encode(['status' => 'error', 'pesan' => "Saldo Dompet Anda tidak cukup! Butuh Rp " . number_format(ceil($total_jual),0,',','.')]);
        exit;
    }

    // EKSEKUSI KE SERVER PUSAT
    $data_post = [
        'api_id'   => $api_id,
        'api_key'  => $api_key,
        'service'  => $service_id,
        'target'   => $target,
        'quantity' => $jumlah
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $api_url_order);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data_post));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4); // FIX IPV6 REJECT
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0); 
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0); 
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    $response = curl_exec($ch); 
    curl_close($ch);

    $hasil_api = json_decode($response, true);
    
    if (isset($hasil_api['status']) && $hasil_api['status'] == true) {
        $provider_order_id = $hasil_api['data']['id']; 
        $nama_layanan = $conn->real_escape_string($l['name']);
        $target_bersih = $conn->real_escape_string($target);
        
        // POTONG SALDO MEMBER SECARA OTOMATIS
        $conn->query("UPDATE pengguna SET saldo = saldo - $total_jual WHERE username = '$user_aktif'");
        $simpan = $conn->query("INSERT INTO smm_orders (username, layanan, target, jumlah, harga_modal, harga_jual, status, provider_order_id, tanggal) 
                                VALUES ('$user_aktif', '$nama_layanan', '$target_bersih', '$jumlah', '$total_modal', '$total_jual', 'Pending', '$provider_order_id', NOW())");

        if($simpan) {
            echo json_encode(['status' => 'success', 'pesan' => "BOOM! Pesanan berhasil dikirim. ID Pusat: " . $provider_order_id]);
        } else {
            echo json_encode(['status' => 'error', 'pesan' => "Pesanan sukses di pusat, tapi gagal catat di database lokal."]);
        }
    } else {
        $alasan = "Koneksi ke server pusat terputus.";
        if (isset($hasil_api['data'])) { $alasan = is_string($hasil_api['data']) ? $hasil_api['data'] : json_encode($hasil_api['data']); } 
        else if (isset($hasil_api['message'])) { $alasan = $hasil_api['message']; } 
        else if ($response) { $alasan = strip_tags($response); }
        
        echo json_encode(['status' => 'error', 'pesan' => "DITOLAK PUSAT: " . $alasan]); 
    }
    exit;
}

// =========================================================================
// 2. LOGIKA CEK STATUS PESANAN (REAL-TIME AJAX)
// =========================================================================
if (isset($_POST['action']) && $_POST['action'] == 'cek_status_pesanan') {
    header('Content-Type: application/json');
    $order_id_lokal = (int)$_POST['id_lokal'];

    $q_order = $conn->query("SELECT provider_order_id, status FROM smm_orders WHERE id = '$order_id_lokal' AND username = '$user_aktif'");
    if ($q_order->num_rows > 0) {
        $row_order = $q_order->fetch_assoc();
        $trx_id = $row_order['provider_order_id'];
        
        if (in_array(strtolower($row_order['status']), ['success', 'error', 'canceled'])) {
            echo json_encode(['status' => 'info', 'pesan' => 'Status sudah final: ' . $row_order['status']]); exit;
        }

        $ch_stat = curl_init();
        curl_setopt($ch_stat, CURLOPT_URL, $api_url_status);
        curl_setopt($ch_stat, CURLOPT_POST, 1);
        curl_setopt($ch_stat, CURLOPT_POSTFIELDS, http_build_query(['api_id' => $api_id, 'api_key' => $api_key, 'id' => $trx_id]));
        curl_setopt($ch_stat, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch_stat, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4); // FIX IPV6 REJECT
        curl_setopt($ch_stat, CURLOPT_SSL_VERIFYHOST, 0); 
        curl_setopt($ch_stat, CURLOPT_SSL_VERIFYPEER, 0); 
        curl_setopt($ch_stat, CURLOPT_CONNECTTIMEOUT, 5);
        $res_stat = curl_exec($ch_stat); 
        curl_close($ch_stat);

        $hasil_stat = json_decode($res_stat, true);
        if (isset($hasil_stat['status']) && $hasil_stat['status'] == true) {
            $status_baru = $hasil_stat['data']['status']; // Pending, Processing, Success, Error, Partial
            
            // Update Database Lokal
            $conn->query("UPDATE smm_orders SET status = '$status_baru' WHERE id = '$order_id_lokal'");
            echo json_encode(['status' => 'success', 'status_pusat' => $status_baru]);
        } else {
            echo json_encode(['status' => 'error', 'pesan' => 'Gagal menarik data dari pusat']);
        }
    } else {
        echo json_encode(['status' => 'error', 'pesan' => 'Pesanan tidak ditemukan']);
    }
    exit;
}

// =========================================================================
// AMBIL DATA LAYANAN & RIWAYAT DARI DATABASE LOKAL
// =========================================================================
$query_layanan = $conn->query("SELECT * FROM smm_services ORDER BY category ASC, harga_jual ASC");
$grouped_services = [];
$total_data_lokal = $query_layanan ? $query_layanan->num_rows : 0;
if($query_layanan){
    while($row = $query_layanan->fetch_assoc()) { $grouped_services[$row['category']][] = $row; }
}

$query_riwayat = $conn->query("SELECT * FROM smm_orders WHERE username = '$user_aktif' ORDER BY id DESC LIMIT 50");

include 'header.php';
include 'sidebar.php';
?>

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<style>
    /* UTILITIES & ANIMATIONS */
    @keyframes fadeSlideUp { 0% { opacity: 0; transform: translateY(40px); } 100% { opacity: 1; transform: translateY(0); } }
    .anim-sl-up { animation: fadeSlideUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards; opacity: 0; }
    .delay-1 { animation-delay: 0.1s; } .delay-2 { animation-delay: 0.2s; }
    
    /* GLASSMORPHISM CARDS */
    .glass-panel { 
        background: rgba(15, 23, 42, 0.75); backdrop-filter: blur(24px); -webkit-backdrop-filter: blur(24px);
        border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 24px; 
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4); overflow: hidden; position: relative;
    }

    /* CUSTOM NAV TABS SULTAN */
    .nav-sultan { border-bottom: none; display: flex; gap: 15px; margin-bottom: 25px; justify-content: center; }
    .nav-sultan .nav-link { 
        background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.05); color: #94a3b8; 
        border-radius: 14px; padding: 12px 25px; font-weight: 700; transition: all 0.3s;
    }
    .nav-sultan .nav-link.active {
        background: linear-gradient(135deg, #00f2fe 0%, #4facfe 100%); color: #020617; 
        box-shadow: 0 10px 20px rgba(0, 242, 254, 0.3); border-color: transparent;
    }
    
    /* FILTER & INPUTS */
    .filter-btn-group { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 25px; }
    .filter-sosmed {
        background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #94a3b8;
        border-radius: 50px; padding: 10px 20px; font-size: 0.85rem; font-weight: bold;
        transition: all 0.3s ease; cursor: pointer; display: flex; align-items: center; gap: 8px;
    }
    .filter-sosmed:hover { background: rgba(0, 242, 254, 0.1); color: #00f2fe; border-color: #00f2fe; }
    .filter-sosmed.active { background: linear-gradient(135deg, #00f2fe 0%, #4facfe 100%); color: #020617; border-color: transparent; }
    
    .input-sultan { 
        background: rgba(0,0,0,0.4) !important; border: 1px solid rgba(255,255,255,0.1) !important; 
        color: #fff !important; border-radius: 14px; padding: 14px 18px; font-size: 0.95rem; transition: 0.3s;
    }
    .input-sultan:focus { border-color: #00f2fe !important; box-shadow: 0 0 0 4px rgba(0, 242, 254, 0.15) !important; outline: none; }

    /* SELECT2 SULTAN MODE */
    .select2-container--default .select2-selection--single { background-color: rgba(0,0,0,0.4) !important; border: 1px solid rgba(255,255,255,0.1) !important; border-radius: 14px; height: 52px; display: flex; align-items: center; }
    .select2-container--default .select2-selection--single .select2-selection__rendered { color: #fff !important; padding-left: 18px; font-size: 0.95rem; }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height: 50px; right: 15px; }
    .select2-dropdown { background-color: #1e293b !important; border: 1px solid #00f2fe !important; border-radius: 14px !important; box-shadow: 0 15px 30px rgba(0,0,0,0.5); overflow: hidden; }
    .select2-search--dropdown { padding: 15px; background: #0f172a; }
    .select2-search__field { background-color: rgba(0,0,0,0.5) !important; color: #fff !important; border: 1px solid rgba(255,255,255,0.2) !important; border-radius: 8px !important; padding: 10px !important; }
    .select2-results__option { padding: 12px 18px; font-size: 0.9rem; color: #cbd5e1; border-bottom: 1px solid rgba(255,255,255,0.05); }
    .select2-results__option--highlighted[aria-selected] { background: linear-gradient(135deg, #00f2fe 0%, #4facfe 100%) !important; color: #020617 !important; font-weight: bold; }
    .select2-results__group { background-color: #020617; color: #00f2fe; font-weight: 800; padding: 12px 18px; text-transform: uppercase; letter-spacing: 1px; }

    /* RIWAYAT TABLE & BADGES */
    .table-dark { --bs-table-bg: transparent; margin-bottom: 0;}
    .table-dark th { color: #94a3b8; font-size: 0.8rem; letter-spacing: 1px; border-bottom: 2px solid rgba(255,255,255,0.05); text-transform: uppercase; padding-bottom: 15px;}
    .table-dark td { border-bottom: 1px solid rgba(255,255,255,0.02); vertical-align: middle; padding: 15px 10px; font-size: 0.9rem; transition: 0.3s;}
    .table-dark tr:hover td { background: rgba(255,255,255,0.02); }

    .status-badge { padding: 6px 12px; border-radius: 8px; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; }
    .bg-pending { background: rgba(245, 158, 11, 0.15); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.4); }
    .bg-processing { background: rgba(59, 130, 246, 0.15); color: #3b82f6; border: 1px solid rgba(59, 130, 246, 0.4); }
    .bg-success-stat { background: rgba(16, 185, 129, 0.15); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.4); }
    .bg-error { background: rgba(239, 68, 68, 0.15); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.4); }

    .btn-sultan { background: linear-gradient(135deg, #00f2fe 0%, #4facfe 100%); color: #020617; font-weight: 800; border-radius: 16px; border: none; padding: 16px; letter-spacing: 1px; transition: 0.4s; text-transform: uppercase; box-shadow: 0 10px 25px rgba(0, 242, 254, 0.4); }
</style>

<div class="main-wrapper">
    <div class="mb-5 text-center anim-sl-up">
        <span class="badge mb-3 px-3 py-2" style="background: rgba(168, 85, 247, 0.15); color: #c084fc; border: 1px solid rgba(168, 85, 247, 0.3); border-radius: 30px; letter-spacing: 1.5px;">
            <i class="fa-solid fa-rocket me-1"></i> SMM PANEL VIP
        </span>
        <h2 class="fw-bolder text-white mb-2" style="letter-spacing: -1px;"><i class="fa-solid fa-users-rays me-2" style="color: #00f2fe;"></i> SMM <span style="color: #00f2fe;">Booster</span></h2>
        <p class="text-secondary small">Suntik traffic, followers, dan member grup dengan kualitas server terbaik.</p>
    </div>

    <?php if($total_data_lokal == 0): ?>
        <div class="alert alert-warning text-center anim-sl-up p-4" style="border-radius: 20px;">
            <i class="fa-solid fa-triangle-exclamation fs-1 mb-3"></i>
            <h5 class="fw-bold">Data Layanan Kosong!</h5>
            <p class="mb-0">Admin belum melakukan sinkronisasi database layanan dari server pusat. Harap jalankan file <code>admin_sirkon.php</code>.</p>
        </div>
    <?php else: ?>
    
    <!-- NAV TABS -->
    <ul class="nav nav-sultan anim-sl-up" id="smmTab" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="pesan-tab" data-bs-toggle="tab" data-bs-target="#pesan" type="button" role="tab" aria-selected="true">
                <i class="fa-solid fa-cart-plus me-2"></i> Buat Pesanan Baru
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="riwayat-tab" data-bs-toggle="tab" data-bs-target="#riwayat" type="button" role="tab" aria-selected="false">
                <i class="fa-solid fa-clock-rotate-left me-2"></i> Riwayat & Status
            </button>
        </li>
    </ul>

    <!-- TAB CONTENTS -->
    <div class="tab-content" id="smmTabContent">
        
        <!-- TAB 1: FORM PEMESANAN -->
        <div class="tab-pane fade show active" id="pesan" role="tabpanel">
            <div class="row g-4 justify-content-center">
                <div class="col-lg-7 anim-sl-up delay-1">
                    <div class="glass-panel p-4 p-md-5" style="border-top: 4px solid #00f2fe;">
                        <h5 class="text-white fw-bold mb-4"><i class="fa-solid fa-cart-shopping text-info me-2"></i> Form Pemesanan</h5>
                        <div id="alertNotif"></div>
                        <form id="formSMM" onsubmit="submitSMM(event)">
                            
                            <div class="mb-4">
                                <label class="form-label text-secondary small fw-bold mb-2">1. PILIH PLATFORM (FILTER)</label>
                                <div class="filter-btn-group">
                                    <button type="button" class="filter-sosmed active" data-filter="all"><i class="fa-solid fa-border-all"></i> Semua</button>
                                    <button type="button" class="filter-sosmed" data-filter="instagram"><i class="fa-brands fa-instagram text-danger"></i> IG</button>
                                    <button type="button" class="filter-sosmed" data-filter="telegram"><i class="fa-brands fa-telegram text-info"></i> Tele</button>
                                    <button type="button" class="filter-sosmed" data-filter="tiktok"><i class="fa-brands fa-tiktok text-white"></i> TikTok</button>
                                    <button type="button" class="filter-sosmed" data-filter="youtube"><i class="fa-brands fa-youtube text-danger"></i> YouTube</button>
                                    <button type="button" class="filter-sosmed" data-filter="facebook"><i class="fa-brands fa-facebook text-primary"></i> FB</button>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label text-secondary small fw-bold mb-2">2. CARI & PILIH LAYANAN</label>
                                <select id="layananSMM" class="form-control" style="width: 100%;" required>
                                    <option value="">-- Pilih Layanan --</option>
                                </select>
                            </div>

                            <div class="mb-4">
                                <label class="form-label text-secondary small fw-bold mb-2">3. TARGET (LINK/USERNAME)</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-transparent border-end-0 text-secondary" style="border-color: rgba(255,255,255,0.1); border-radius: 14px 0 0 14px;"><i class="fa-solid fa-link"></i></span>
                                    <input type="text" id="targetSMM" class="form-control input-sultan border-start-0" style="border-radius: 0 14px 14px 0;" placeholder="Contoh: https://t.me/grup_anda" onkeyup="updateReceipt()" required>
                                </div>
                            </div>

                            <div class="mb-5">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <label class="form-label text-secondary small fw-bold mb-0">4. JUMLAH PESANAN</label>
                                    <span id="badgeLimit" class="badge bg-secondary rounded-pill" style="font-size: 0.7rem;">Min: 0 | Max: 0</span>
                                </div>
                                <input type="number" id="jumlahSMM" class="form-control input-sultan fs-5 fw-bold text-center text-info" placeholder="Ketik Angka" onkeyup="updateReceipt()" onchange="updateReceipt()" required>
                            </div>

                            <button type="submit" id="btnSubmitSMM" class="btn w-100 btn-sultan">
                                <i class="fa-solid fa-bolt text-warning me-2"></i> Proses Pesanan Sekarang
                            </button>
                        </form>
                    </div>
                </div>

                <div class="col-lg-5 anim-sl-up delay-2">
                    <div class="glass-panel p-4 p-md-5 mb-4" style="border-top: 4px solid #a855f7;">
                        <h5 class="text-white fw-bold mb-4"><i class="fa-solid fa-receipt text-purple me-2" style="color: #a855f7;"></i> Ringkasan Pesanan</h5>
                        <div class="receipt-box mb-4" style="background: linear-gradient(145deg, rgba(30, 41, 59, 0.8), rgba(15, 23, 42, 0.9)); border: 1px solid rgba(168, 85, 247, 0.3); border-radius: 20px; padding: 25px;">
                            <div class="d-flex justify-content-between py-2 border-bottom border-secondary border-opacity-25">
                                <span class="text-secondary small">Kategori</span>
                                <span class="text-white fw-bold small text-end" id="recKat">-</span>
                            </div>
                            <div class="d-flex justify-content-between py-2 border-bottom border-secondary border-opacity-25">
                                <span class="text-secondary small">Layanan</span>
                                <span class="text-info fw-bold small text-end" id="recLay">-</span>
                            </div>
                            <div class="d-flex justify-content-between py-2 border-bottom border-secondary border-opacity-25">
                                <span class="text-secondary small">Target</span>
                                <span class="text-white fw-bold small text-end" id="recTar" style="word-break: break-all; max-width: 60%;">-</span>
                            </div>
                            <div class="d-flex justify-content-between py-2 border-bottom border-secondary border-opacity-25">
                                <span class="text-secondary small">Jumlah</span>
                                <span class="text-white fw-bold small text-end" id="recJum">0</span>
                            </div>
                            <div class="d-flex justify-content-between pt-4 pb-0 border-0">
                                <span class="text-secondary fw-bold">TOTAL HARGA</span>
                                <h3 class="text-success fw-bolder mb-0" id="recTotal">Rp 0</h3>
                            </div>
                        </div>

                        <div class="alert mb-0" style="background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.3); border-radius: 16px;">
                            <p class="text-warning small mb-0 fw-bold"><i class="fa-solid fa-triangle-exclamation me-2"></i> Perhatian:</p>
                            <ul class="text-secondary small mb-0 mt-2" style="padding-left: 15px; line-height: 1.6;">
                                <li>Akun target <b>TIDAK BOLEH DI-PRIVATE</b>.</li>
                                <li>Pastikan jumlah sesuai batas Min/Max.</li>
                                <li>Pesanan yang diproses tidak dapat dibatalkan.</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- TAB 2: RIWAYAT PESANAN -->
        <div class="tab-pane fade" id="riwayat" role="tabpanel">
            <div class="glass-panel p-4" style="border-top: 4px solid #10b981;">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="text-white fw-bold mb-0"><i class="fa-solid fa-clock-rotate-left text-success me-2"></i> Riwayat & Status Terkini</h5>
                    <button class="btn btn-sm btn-outline-info rounded-pill px-3" onclick="location.reload();"><i class="fa-solid fa-rotate me-1"></i> Refresh Data</button>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-dark align-middle">
                        <thead>
                            <tr>
                                <th>TRX ID</th>
                                <th>TANGGAL</th>
                                <th width="25%">LAYANAN</th>
                                <th width="20%">TARGET</th>
                                <th>HARGA</th>
                                <th class="text-center">STATUS</th>
                                <th class="text-center">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($query_riwayat && $query_riwayat->num_rows > 0): ?>
                                <?php while($r = $query_riwayat->fetch_assoc()): 
                                    $st = strtolower($r['status']);
                                    $badge_class = 'bg-pending';
                                    if ($st == 'processing') $badge_class = 'bg-processing';
                                    else if ($st == 'success') $badge_class = 'bg-success-stat';
                                    else if ($st == 'error' || $st == 'canceled') $badge_class = 'bg-error';
                                ?>
                                <tr>
                                    <td class="text-info fw-bold">#<?= $r['provider_order_id'] ?></td>
                                    <td class="text-dim" style="font-size: 0.8rem;"><?= date('d M Y H:i', strtotime($r['tanggal'])) ?></td>
                                    <td class="text-white"><?= substr($r['layanan'], 0, 40) ?>...</td>
                                    <td class="text-dim" style="word-break: break-all;"><?= $r['target'] ?></td>
                                    <td class="text-success fw-bold">Rp <?= number_format($r['harga_jual'],0,',','.') ?></td>
                                    <td class="text-center">
                                        <span id="badge-status-<?= $r['id'] ?>" class="status-badge <?= $badge_class ?>"><?= $r['status'] ?></span>
                                    </td>
                                    <td class="text-center">
                                        <?php if(in_array($st, ['pending', 'processing'])): ?>
                                            <button id="btn-cek-<?= $r['id'] ?>" class="btn btn-sm btn-outline-info rounded-pill" style="font-size: 0.75rem;" onclick="cekStatusAPI(<?= $r['id'] ?>)">
                                                <i class="fa-solid fa-rotate"></i> Cek
                                            </button>
                                        <?php else: ?>
                                            <span class="text-success small"><i class="fa-solid fa-check"></i> Final</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="7" class="text-center text-dim py-5"><i class="fa-solid fa-folder-open fa-3x mb-3 opacity-25"></i><br>Belum ada riwayat pesanan.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
    <?php endif; ?>
</div>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
// =============== LOGIKA FORM (SAMA SEPERTI SEBELUMNYA) ===============
const allServices = <?= json_encode($grouped_services) ?>;

$(document).ready(function() {
    $('#layananSMM').select2({ placeholder: "-- Ketik untuk mencari layanan... --", allowClear: true, width: '100%' });
    renderDropdown('all');
    $('#layananSMM').on('select2:select', function (e) { updateReceipt(); });
    $('#layananSMM').on('select2:clear', function (e) { updateReceipt(); });

    $('.filter-sosmed').click(function() {
        $('.filter-sosmed').removeClass('active');
        $(this).addClass('active');
        renderDropdown($(this).attr('data-filter'));
        updateReceipt(); 
    });
});

function renderDropdown(filterWord) {
    let select = $('#layananSMM');
    select.empty(); select.append('<option value="">-- Ketik untuk mencari layanan... --</option>');

    for (const [kategori, layanans] of Object.entries(allServices)) {
        let isMatch = (filterWord === 'all' || kategori.toLowerCase().includes(filterWord.toLowerCase()));
        if (isMatch) {
            let optgroup = $('<optgroup>').attr('label', '🔥 ' + kategori.toUpperCase());
            layanans.forEach(l => {
                let hargaFormatted = parseInt(l.harga_jual).toLocaleString('id-ID');
                let option = $('<option>').val(l.service_id).attr('data-nama', l.name).attr('data-kategori', kategori).attr('data-harga', l.harga_jual).attr('data-min', l.min_order).attr('data-max', l.max_order).text(`ID:${l.service_id} | ${l.name} (Rp ${hargaFormatted})`);
                optgroup.append(option);
            });
            select.append(optgroup);
        }
    }
    select.trigger('change');
}

function updateReceipt() {
    let select = document.getElementById('layananSMM');
    let target = document.getElementById('targetSMM').value;
    let jumlah = document.getElementById('jumlahSMM').value;
    
    document.getElementById('recTar').innerText = target ? target : '-';
    document.getElementById('recJum').innerText = jumlah ? parseInt(jumlah).toLocaleString('id-ID') : '0';

    if(select.value === "") {
        document.getElementById('recKat').innerText = '-'; document.getElementById('recLay').innerText = '-'; document.getElementById('recTotal').innerText = 'Rp 0';
        document.getElementById('badgeLimit').innerText = 'Min: 0 | Max: 0'; document.getElementById('badgeLimit').className = 'badge bg-secondary rounded-pill';
        return;
    }

    let option = select.options[select.selectedIndex];
    let min = parseInt(option.getAttribute('data-min'));
    let max = parseInt(option.getAttribute('data-max'));
    
    document.getElementById('recKat').innerText = option.getAttribute('data-kategori');
    document.getElementById('recLay').innerText = option.getAttribute('data-nama');
    document.getElementById('badgeLimit').innerHTML = `<i class="fa-solid fa-check me-1"></i> Min: ${min.toLocaleString('id-ID')} | Max: ${max.toLocaleString('id-ID')}`;
    document.getElementById('badgeLimit').className = 'badge bg-info text-dark rounded-pill fw-bold';

    if(jumlah > 0) {
        let total = (parseFloat(option.getAttribute('data-harga')) / 1000) * jumlah;
        document.getElementById('recTotal').innerText = "Rp " + Math.ceil(total).toLocaleString('id-ID');
        document.getElementById('jumlahSMM').style.borderColor = (jumlah < min || jumlah > max) ? '#ef4444' : 'rgba(255,255,255,0.1)';
    } else { document.getElementById('recTotal').innerText = "Rp 0"; }
}

function submitSMM(e) {
    e.preventDefault();
    let btn = document.getElementById('btnSubmitSMM');
    btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> MENGIRIM KE PUSAT...';

    let formData = new FormData();
    formData.append('action', 'buat_pesanan');
    formData.append('layanan', document.getElementById('layananSMM').value);
    formData.append('target', document.getElementById('targetSMM').value);
    formData.append('jumlah', document.getElementById('jumlahSMM').value);

    fetch('<?= basename($_SERVER['PHP_SELF']) ?>', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false; btn.innerHTML = '<i class="fa-solid fa-bolt text-warning me-2"></i> Proses Pesanan Sekarang';
        if(data.status === 'success') {
            document.getElementById('alertNotif').innerHTML = `<div class="alert alert-success fw-bold p-3 anim-sl-up" style="background: rgba(16, 185, 129, 0.15); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.4); border-radius: 16px;"><i class="fa-solid fa-circle-check fs-5 mb-2 d-block"></i> ${data.pesan}</div>`;
            document.getElementById('formSMM').reset(); $('#layananSMM').val(null).trigger('change'); updateReceipt();
            setTimeout(() => { location.reload(); }, 2000); 
        } else {
            document.getElementById('alertNotif').innerHTML = `<div class="alert alert-danger fw-bold p-3 anim-sl-up" style="background: rgba(239, 68, 68, 0.15); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.4); border-radius: 16px;"><i class="fa-solid fa-triangle-exclamation fs-5 mb-2 d-block"></i> ${data.pesan}</div>`;
        }
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
}

// =============== LOGIKA CEK STATUS RIWAYAT (AJAX) ===============
function cekStatusAPI(idLokal) {
    let btn = document.getElementById('btn-cek-' + idLokal);
    let badge = document.getElementById('badge-status-' + idLokal);
    
    let teksAsli = btn.innerHTML;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
    btn.disabled = true;

    let formData = new FormData();
    formData.append('action', 'cek_status_pesanan');
    formData.append('id_lokal', idLokal);

    fetch('<?= basename($_SERVER['PHP_SELF']) ?>', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
        if(data.status === 'success') {
            let st = data.status_pusat.toLowerCase();
            badge.innerText = data.status_pusat;
            
            // Ubah warna badge sesuai status baru
            badge.className = 'status-badge'; 
            if(st === 'processing') badge.classList.add('bg-processing');
            else if(st === 'success') badge.classList.add('bg-success-stat');
            else if(st === 'error' || st === 'canceled') badge.classList.add('bg-error');
            else badge.classList.add('bg-pending');

            // Jika status final, hilangkan tombol cek
            if(['success', 'error', 'canceled'].includes(st)) {
                btn.parentElement.innerHTML = '<span class="text-success small"><i class="fa-solid fa-check"></i> Final</span>';
            } else {
                btn.innerHTML = teksAsli; btn.disabled = false;
            }
        } else if (data.status === 'info') {
            alert(data.pesan);
            btn.parentElement.innerHTML = '<span class="text-success small"><i class="fa-solid fa-check"></i> Final</span>';
        } else {
            alert("Gagal: " + data.pesan);
            btn.innerHTML = teksAsli; btn.disabled = false;
        }
    })
    .catch(e => {
        alert("Terjadi kesalahan jaringan.");
        btn.innerHTML = teksAsli; btn.disabled = false;
    });
}
</script>

<?php include 'footer.php'; ?>