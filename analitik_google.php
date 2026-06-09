<?php
session_start();
// WAJIB AKTIF BIAR NYAMBUNG KE DATABASE
require 'koneksi.php'; 

if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }

$user_aktif = $_SESSION['username'];

// ==========================================
// CEK STATUS KONEKSI GOOGLE ADS
// ==========================================
$is_connected = false;
$ads_id = "";
$q_cek = $conn->query("SELECT google_access_token, google_ads_id FROM pengguna WHERE username = '$user_aktif'");
if ($q_cek && $q_cek->num_rows > 0) {
    $data_user = $q_cek->fetch_assoc();
    if (!empty($data_user['google_access_token']) && !empty($data_user['google_ads_id'])) {
        $is_connected = true; 
        $ads_id = $data_user['google_ads_id'];
    }
}

// Data Dummy untuk UI (Nanti diganti dengan respon asli API Google Ads)
$total_tayangan = "0";
$total_klik = "0";
$ctr = "0.00%";
$cpc = "Rp 0";
$total_biaya = "Rp 0";

include 'header.php'; 
include 'sidebar.php'; 
?>

<style>
    .card-glass {
        background: rgba(30, 41, 59, 0.6);
        backdrop-filter: blur(10px);
        border-radius: 16px;
        border: 1px solid rgba(255,255,255,0.05);
        box-shadow: 0 10px 30px rgba(0,0,0,0.15);
    }
    .stat-box {
        background: rgba(15, 23, 42, 0.6);
        border: 1px solid rgba(255,255,255,0.03);
        border-radius: 12px;
        padding: 20px;
        transition: transform 0.3s ease;
    }
    .stat-box:hover {
        transform: translateY(-5px);
        border-color: rgba(219, 68, 55, 0.3);
    }
    .icon-circle {
        width: 45px;
        height: 45px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
    }
</style>

<div class="main-wrapper">
    <div class="mb-4 d-flex justify-content-between align-items-end">
        <div>
            <h3 class="fw-bold text-white mb-1">
                <span class="d-inline-flex align-items-center justify-content-center bg-danger bg-gradient rounded-circle me-2 shadow-sm" style="width: 35px; height: 35px;">
                    <i class="fa-brands fa-google text-white fs-6"></i>
                </span>
                Analitik Google Ads
            </h3>
            <p class="text-dim small mt-2">Pantau performa kampanye pencarian dan video Anda secara real-time.</p>
        </div>
        <?php if($is_connected): ?>
            <div>
                <span class="badge bg-dark border border-secondary text-secondary px-3 py-2 rounded-pill">
                    <i class="fa-solid fa-hashtag text-danger me-1"></i> ID Pelanggan: <?= htmlspecialchars($ads_id) ?>
                </span>
            </div>
        <?php endif; ?>
    </div>

    <?php if(!$is_connected): ?>
        <div class="card-glass p-5 text-center mt-4">
            <div class="bg-dark rounded-circle mx-auto d-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px; border: 2px dashed rgba(219, 68, 55, 0.5);">
                <i class="fa-brands fa-google text-danger fs-1"></i>
            </div>
            <h4 class="text-white fw-bold mb-2">Akun Google Ads Belum Terhubung</h4>
            <p class="text-secondary mb-4">Anda harus menghubungkan akun Google dan menyimpan ID Pelanggan terlebih dahulu untuk melihat data analitik.</p>
            <a href="hubungkan_google.php" class="btn fw-bold px-4 py-2 text-white rounded-pill" style="background: linear-gradient(135deg, #DB4437 0%, #C53929 100%);">
                <i class="fa-solid fa-plug me-2"></i> Hubungkan Sekarang
            </a>
        </div>
    <?php else: ?>
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="stat-box h-100">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <p class="text-secondary small fw-bold mb-1 text-uppercase">Tayangan (Impression)</p>
                            <h3 class="text-white fw-bold mb-0"><?= $total_tayangan ?></h3>
                        </div>
                        <div class="icon-circle" style="background: rgba(59, 130, 246, 0.1); color: #3b82f6;">
                            <i class="fa-solid fa-eye"></i>
                        </div>
                    </div>
                    <small class="text-success fw-bold"><i class="fa-solid fa-arrow-trend-up me-1"></i> 0% <span class="text-secondary fw-normal">vs bulan lalu</span></small>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="stat-box h-100">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <p class="text-secondary small fw-bold mb-1 text-uppercase">Total Klik</p>
                            <h3 class="text-white fw-bold mb-0"><?= $total_klik ?></h3>
                        </div>
                        <div class="icon-circle" style="background: rgba(16, 185, 129, 0.1); color: #10b981;">
                            <i class="fa-solid fa-hand-pointer"></i>
                        </div>
                    </div>
                    <small class="text-success fw-bold"><i class="fa-solid fa-arrow-trend-up me-1"></i> 0% <span class="text-secondary fw-normal">vs bulan lalu</span></small>
                </div>
            </div>

            <div class="col-md-3">
                <div class="stat-box h-100">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <p class="text-secondary small fw-bold mb-1 text-uppercase">CPC Rata-rata</p>
                            <h3 class="text-white fw-bold mb-0"><?= $cpc ?></h3>
                        </div>
                        <div class="icon-circle" style="background: rgba(245, 158, 11, 0.1); color: #f59e0b;">
                            <i class="fa-solid fa-money-bill-trend-up"></i>
                        </div>
                    </div>
                    <small class="text-secondary"><i class="fa-solid fa-minus me-1"></i> 0% <span class="text-secondary fw-normal">vs bulan lalu</span></small>
                </div>
            </div>

            <div class="col-md-3">
                <div class="stat-box h-100">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <p class="text-secondary small fw-bold mb-1 text-uppercase">Total Biaya (Spend)</p>
                            <h3 class="text-white fw-bold mb-0"><?= $total_biaya ?></h3>
                        </div>
                        <div class="icon-circle" style="background: rgba(239, 68, 68, 0.1); color: #ef4444;">
                            <i class="fa-solid fa-wallet"></i>
                        </div>
                    </div>
                    <small class="text-danger fw-bold"><i class="fa-solid fa-arrow-trend-down me-1"></i> 0% <span class="text-secondary fw-normal">vs bulan lalu</span></small>
                </div>
            </div>
        </div>

        <div class="card-glass p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h6 class="fw-bold text-white mb-0"><i class="fa-solid fa-list-check text-danger me-2"></i> Performa Kampanye Aktif</h6>
                <button class="btn btn-sm btn-dark border border-secondary text-white rounded-pill px-3">
                    <i class="fa-solid fa-rotate-right me-1"></i> Sinkronisasi Ulang
                </button>
            </div>
            
            <div class="table-responsive">
                <table class="table table-dark table-hover mb-0" style="background: transparent;">
                    <thead style="border-bottom: 2px solid rgba(255,255,255,0.1);">
                        <tr>
                            <th class="text-secondary small text-uppercase">Nama Kampanye</th>
                            <th class="text-secondary small text-uppercase">Status</th>
                            <th class="text-secondary small text-uppercase text-end">Tayangan</th>
                            <th class="text-secondary small text-uppercase text-end">Klik</th>
                            <th class="text-secondary small text-uppercase text-end">Biaya</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="5" class="text-center py-5 text-secondary">
                                <i class="fa-solid fa-inbox fs-3 mb-2 d-block opacity-50"></i>
                                Belum ada data kampanye yang ditarik dari Google Ads.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>