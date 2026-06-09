<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require 'koneksi.php';

if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }

$user_aktif = $_SESSION['username'];
$notif = '';

// ==========================================
// 1. AMBIL TOKEN META DARI DATABASE
// ==========================================
$q_meta = $conn->query("SELECT fb_access_token FROM pengguna WHERE username = '$user_aktif'");
$data_meta = $q_meta->fetch_assoc();

$is_connected = false;
$has_ad_account = false;
$grouped_insights = []; 
$total_spend = 0;
$total_impressions = 0;
$total_clicks = 0;
$error_api = "";

// Data khusus untuk Grafik Chart.js
$chart_labels = [];
$chart_impressions = [];
$chart_clicks = [];

// ==========================================
// 2. TARIK ID IKLAN & DATA DARI API META 
// ==========================================
if ($data_meta && !empty($data_meta['fb_access_token'])) {
    $is_connected = true; 
    $access_token = $data_meta['fb_access_token'];
    
    $ad_account_id = '';
    $ad_acc_json = @file_get_contents("https://graph.facebook.com/v19.0/me/adaccounts?fields=account_id&access_token={$access_token}");
    
    if ($ad_acc_json !== false) {
        $ad_acc_data = json_decode($ad_acc_json, true);
        if (!empty($ad_acc_data['data'][0]['account_id'])) {
            $ad_account_id = 'act_' . $ad_acc_data['data'][0]['account_id'];
        }
    }

    if (!empty($ad_account_id)) {
        $has_ad_account = true;
        
        // --- API CALL 1: DATA KAMPANYE & TOTAL (30 Hari) ---
        $api_url = "https://graph.facebook.com/v19.0/{$ad_account_id}/insights?fields=campaign_name,impressions,clicks,spend,cpc,ctr&level=campaign&breakdowns=publisher_platform&date_preset=last_30d&access_token={$access_token}";

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $api_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $response = curl_exec($ch);
        curl_close($ch);

        $result = json_decode($response, true);

        if (isset($result['data'])) {
            foreach ($result['data'] as $row) {
                $camp_name = $row['campaign_name'] ?? 'Tanpa Nama';
                $platform = $row['publisher_platform'] ?? 'unknown'; 

                if (!isset($grouped_insights[$camp_name])) {
                    $grouped_insights[$camp_name] = [
                        'campaign_name' => $camp_name,
                        'impressions' => 0,
                        'clicks' => 0,
                        'spend' => 0,
                        'cpc' => 0,
                        'ctr' => 0,
                        'platforms' => []
                    ];
                }

                $grouped_insights[$camp_name]['impressions'] += (int)($row['impressions'] ?? 0);
                $grouped_insights[$camp_name]['clicks'] += (int)($row['clicks'] ?? 0);
                $grouped_insights[$camp_name]['spend'] += (float)($row['spend'] ?? 0);

                if (!in_array($platform, $grouped_insights[$camp_name]['platforms']) && $platform !== 'unknown') {
                    $grouped_insights[$camp_name]['platforms'][] = $platform;
                }

                $total_spend += (isset($row['spend']) ? (float)$row['spend'] : 0);
                $total_impressions += (isset($row['impressions']) ? (int)$row['impressions'] : 0);
                $total_clicks += (isset($row['clicks']) ? (int)$row['clicks'] : 0);
            }

            foreach ($grouped_insights as $key => $data) {
                if ($data['clicks'] > 0) {
                    $grouped_insights[$key]['cpc'] = $data['spend'] / $data['clicks'];
                }
                if ($data['impressions'] > 0) {
                    $grouped_insights[$key]['ctr'] = ($data['clicks'] / $data['impressions']) * 100;
                }
            }
        } elseif (isset($result['error'])) {
            $error_api = $result['error']['message'];
            $notif = "<div class='alert alert-danger fw-bold shadow-sm' style='border-radius: 12px;'>
                        <i class='fa-solid fa-triangle-exclamation me-2'></i> API Meta Error: " . htmlspecialchars($error_api) . "
                      </div>";
        }

        // --- API CALL 2: DATA GRAFIK HARIAN (7 Hari Terakhir) ---
        $api_chart = "https://graph.facebook.com/v19.0/{$ad_account_id}/insights?fields=impressions,clicks&date_preset=last_7d&time_increment=1&access_token={$access_token}";
        $ch2 = curl_init();
        curl_setopt($ch2, CURLOPT_URL, $api_chart);
        curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch2, CURLOPT_SSL_VERIFYPEER, false);
        $res_chart = curl_exec($ch2);
        curl_close($ch2);
        
        $data_chart = json_decode($res_chart, true);
        if(isset($data_chart['data'])) {
            foreach($data_chart['data'] as $day) {
                // Format tanggal jadi "05 May" biar cantik di grafik
                $chart_labels[] = date('d M', strtotime($day['date_start']));
                $chart_impressions[] = (int)($day['impressions'] ?? 0);
                $chart_clicks[] = (int)($day['clicks'] ?? 0);
            }
        }
    }
}

include 'header.php';
include 'sidebar.php';
?>

<!-- Include Chart.js dari CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
    .card-ads { background: rgba(30, 41, 59, 0.5); border: 1px solid rgba(255, 255, 255, 0.05); border-radius: 16px; padding: 25px; }
    .stat-box { background: rgba(0,0,0,0.2); border: 1px solid rgba(255,255,255,0.05); border-radius: 12px; padding: 20px; transition: transform 0.3s; }
    .stat-box:hover { transform: translateY(-5px); border-color: rgba(6, 104, 225, 0.5); box-shadow: 0 10px 20px rgba(6,104,225,0.2); }
    
    .card-analitik { background: rgba(15, 23, 42, 0.7); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); border: 1px solid rgba(6, 104, 225, 0.15); border-radius: 24px; padding: 25px; box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3); }
    
    /* Glowing Dot untuk Status Online */
    .pulse-dot { height: 10px; width: 10px; background-color: #10b981; border-radius: 50%; display: inline-block; box-shadow: 0 0 10px #10b981; animation: pulse 2s infinite; margin-right: 8px; }
    @keyframes pulse { 0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); } 70% { transform: scale(1); box-shadow: 0 0 0 10px rgba(16, 185, 129, 0); } 100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); } }

    table.table-dark-custom, table.table-dark-custom tbody, table.table-dark-custom thead, table.table-dark-custom tr, table.table-dark-custom th, table.table-dark-custom td {
        background-color: transparent !important; border-color: rgba(255,255,255,0.05) !important; color: #f8f9fa !important;
    }
    table.table-dark-custom th { color: #8c98a4 !important; font-weight: 600; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 1px; border-bottom: 1px solid rgba(255,255,255,0.1) !important; padding-bottom: 15px; }
    table.table-dark-custom td { padding: 15px 10px; vertical-align: middle; }
    table.table-dark-custom tbody tr:hover td { background-color: rgba(255,255,255,0.02) !important; }
    
    .dropdown-container { position: relative; display: inline-block; z-index: 1050; }
    .dropdown-menu-dark-custom { display: none; position: absolute; right: 0; top: 100%; margin-top: 8px; min-width: 220px; background-color: #1e293b; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; padding: 8px 0; box-shadow: 0 10px 25px rgba(0,0,0,0.5); }
    .dropdown-menu-dark-custom.show { display: block; }
    .dropdown-menu-dark-custom .dropdown-item { display: block; color: #f8f9fa; font-weight: 600; font-size: 0.9rem; padding: 10px 20px; text-decoration: none; transition: 0.2s; }
    .dropdown-menu-dark-custom .dropdown-item:hover { background-color: rgba(255,255,255,0.05); color: #fff; }
</style>

<div class="main-wrapper">
    <div class="mb-4 d-flex justify-content-between align-items-end flex-wrap gap-3">
        <div>
            <div class="d-flex align-items-center mb-2">
                <span class="pulse-dot"></span>
                <span class="text-success fw-bold small text-uppercase" style="letter-spacing: 1px;">Live Sync Meta API</span>
            </div>
            <h3 class="fw-bold text-white mb-1"><i class="fa-solid fa-chart-line me-2" style="color: #0668E1; text-shadow: 0 0 15px rgba(6, 104, 225, 0.6);"></i> Analitik Meta Ads</h3>
            <p class="text-dim small mb-0">Pantau performa kampanye Iklan Instagram & Facebook secara *real-time*.</p>
        </div>
        
        <div class="dropdown-container" id="dropdownWrapper">
            <button class="btn btn-primary rounded-pill fw-bold px-4 shadow-sm" type="button" id="btnBuatIklan">
                <i class="fa-solid fa-plus me-2"></i> Buat Iklan Baru <i class="fa-solid fa-chevron-down ms-1" style="font-size: 0.8rem;"></i>
            </button>
            <ul class="dropdown-menu-dark-custom" id="menuBuatIklan">
                <li><a class="dropdown-item" href="autopost_fb.php"><i class="fa-brands fa-facebook text-primary me-2" style="font-size: 1.1rem; width: 20px;"></i> Iklan Facebook (FB)</a></li>
                <li><hr style="border-color: rgba(255,255,255,0.05); margin: 4px 0;"></li>
                <li><a class="dropdown-item" href="autopost_ig.php"><i class="fa-brands fa-instagram text-danger me-2" style="font-size: 1.1rem; width: 20px;"></i> Iklan Instagram (IG)</a></li>
            </ul>
        </div>
    </div>

    <?= $notif ?>

    <?php if(!$is_connected): ?>
        <div class="card-ads text-center py-5 shadow-sm">
            <i class="fa-solid fa-link-slash text-secondary mb-3" style="font-size: 50px;"></i>
            <h4 class="text-white fw-bold">Akun Meta Belum Terhubung</h4>
            <p class="text-dim mb-4">Anda harus menghubungkan akun Facebook Anda terlebih dahulu untuk melihat analitik iklan.</p>
            <a href="hubungkan_ads.php" class="btn btn-primary fw-bold px-4 rounded-pill"><i class="fa-brands fa-facebook me-2"></i> Hubungkan Sekarang</a>
        </div>
    <?php elseif(!$has_ad_account): ?>
        <div class="card-ads text-center py-5 shadow-sm">
            <i class="fa-solid fa-id-card-clip text-warning mb-3" style="font-size: 50px;"></i>
            <h4 class="text-white fw-bold">ID Akun Iklan Belum Terdeteksi</h4>
            <p class="text-dim mb-4" style="max-width: 600px; margin: 0 auto;">Kami tidak mendeteksi adanya ID Akun Iklan yang melekat pada profil FB ini.</p>
            <a href="analitik_ads.php" class="btn btn-warning text-dark fw-bold px-4 rounded-pill mt-3"><i class="fa-solid fa-arrows-rotate me-2"></i> Refresh Halaman</a>
        </div>
    <?php else: ?>

        <!-- KOTAK STATISTIK -->
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="stat-box shadow-sm position-relative overflow-hidden">
                    <div class="position-absolute top-0 end-0 p-3 opacity-25"><i class="fa-solid fa-eye fa-3x text-info"></i></div>
                    <p class="text-info small fw-bold mb-1">TOTAL IMPRESI (TAYANGAN)</p>
                    <h2 class="text-white fw-bold mb-0"><?= number_format($total_impressions, 0, ',', '.') ?> <span class="fs-6 text-dim fw-normal">Kali</span></h2>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-box shadow-sm position-relative overflow-hidden">
                    <div class="position-absolute top-0 end-0 p-3 opacity-25"><i class="fa-solid fa-hand-pointer fa-3x text-warning"></i></div>
                    <p class="text-warning small fw-bold mb-1">TOTAL KLIK TAUTAN</p>
                    <h2 class="text-white fw-bold mb-0"><?= number_format($total_clicks, 0, ',', '.') ?> <span class="fs-6 text-dim fw-normal">Klik</span></h2>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-box shadow-sm position-relative overflow-hidden">
                    <div class="position-absolute top-0 end-0 p-3 opacity-25"><i class="fa-solid fa-money-bill-trend-up fa-3x text-success"></i></div>
                    <p class="text-success small fw-bold mb-1">TOTAL BIAYA IKLAN (SPEND)</p>
                    <h2 class="text-white fw-bold mb-0">Rp <?= number_format($total_spend, 0, ',', '.') ?></h2>
                </div>
            </div>
        </div>

        <!-- GRAFIK CHART.JS (LIVE API) -->
        <div class="row g-4 mb-4">
            <div class="col-12">
                <div class="card-analitik" style="padding: 30px;">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="text-white fw-bold mb-0">Tren Interaksi Iklan (7 Hari Terakhir)</h5>
                        <div class="text-dim small"><i class="fa-brands fa-meta text-primary"></i> Live Data from Graph API</div>
                    </div>
                    <div style="height: 350px; width: 100%;">
                        <?php if(empty($chart_labels)): ?>
                            <div class="h-100 d-flex align-items-center justify-content-center text-dim">
                                <i class="fa-solid fa-chart-line fa-2x me-3 opacity-50"></i> Belum ada data iklan dalam 7 hari terakhir.
                            </div>
                        <?php else: ?>
                            <canvas id="metaChart"></canvas>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- TABEL RINCIAN KAMPANYE -->
        <div class="card-ads shadow-sm">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <h6 class="text-white fw-bold mb-0"><i class="fa-solid fa-list-check text-primary me-2"></i> Rincian Kampanye (30 Hari Terakhir)</h6>
            </div>

            <div class="table-responsive">
                <table class="table table-dark-custom align-middle mb-0">
                    <thead>
                        <tr>
                            <th>NAMA KAMPANYE</th>
                            <th class="text-center">IMPRESI</th>
                            <th class="text-center">KLIK (LINK)</th>
                            <th class="text-center">CTR (%)</th>
                            <th class="text-center">CPC (BIAYA)</th>
                            <th class="text-end">TOTAL DANA (SPEND)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($grouped_insights)): ?>
                            <tr>
                                <td colspan="6" class="text-center text-dim py-5">
                                    <i class="fa-solid fa-folder-open fa-2x mb-3 d-block opacity-50"></i>
                                    Belum ada data kampanye aktif dalam 30 Hari Terakhir.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach($grouped_insights as $row): 
                                $impresi = isset($row['impressions']) ? $row['impressions'] : 0;
                                $klik = isset($row['clicks']) ? $row['clicks'] : 0;
                                $spend = isset($row['spend']) ? $row['spend'] : 0;
                                $cpc = isset($row['cpc']) ? $row['cpc'] : 0;
                                $ctr = isset($row['ctr']) ? $row['ctr'] : 0;
                                
                                $badges = '';
                                foreach ($row['platforms'] as $plt) {
                                    if ($plt == 'facebook') { $badges .= '<span class="badge bg-primary me-1" title="Facebook"><i class="fa-brands fa-facebook"></i></span>'; } 
                                    elseif ($plt == 'instagram') { $badges .= '<span class="badge" style="background: linear-gradient(45deg, #f09433 0%, #e6683c 25%, #dc2743 50%, #cc2366 75%, #bc1888 100%); margin-right:4px;" title="Instagram"><i class="fa-brands fa-instagram"></i></span>'; } 
                                    elseif ($plt == 'audience_network') { $badges .= '<span class="badge bg-secondary me-1" title="Audience Network"><i class="fa-solid fa-network-wired"></i></span>'; } 
                                    elseif ($plt == 'messenger') { $badges .= '<span class="badge bg-info me-1" title="Messenger"><i class="fa-brands fa-facebook-messenger"></i></span>'; }
                                }
                            ?>
                            <tr>
                                <td class="fw-bold text-white">
                                    <div class="d-flex align-items-center">
                                        <div class="me-2"><?= $badges ?></div>
                                        <div><?= htmlspecialchars($row['campaign_name']) ?></div>
                                    </div>
                                </td>
                                <td class="text-center fw-bold"><?= number_format($impresi, 0, ',', '.') ?></td>
                                <td class="text-center fw-bold text-warning"><?= number_format($klik, 0, ',', '.') ?></td>
                                <td class="text-center"><span class="badge bg-info bg-opacity-25 text-info rounded-pill px-2"><?= number_format($ctr, 2, ',', '.') ?>%</span></td>
                                <td class="text-center text-dim">Rp <?= number_format($cpc, 0, ',', '.') ?></td>
                                <td class="text-end text-success fw-bold">Rp <?= number_format($spend, 0, ',', '.') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php endif; ?>
</div>

<script>
    // JS Untuk Dropdown Buat Iklan
    document.addEventListener("DOMContentLoaded", function() {
        const btnDropdown = document.getElementById("btnBuatIklan");
        const menuDropdown = document.getElementById("menuBuatIklan");
        const wrapper = document.getElementById("dropdownWrapper");

        if (btnDropdown && menuDropdown) {
            btnDropdown.addEventListener("click", function(e) {
                e.stopPropagation(); menuDropdown.classList.toggle("show");
            });
            document.addEventListener("click", function(event) {
                if (!wrapper.contains(event.target) && menuDropdown.classList.contains("show")) {
                    menuDropdown.classList.remove("show");
                }
            });
        }
    });

    // JS Untuk Render Grafik Chart.js
    <?php if(!empty($chart_labels)): ?>
    document.addEventListener("DOMContentLoaded", function() {
        const ctx = document.getElementById('metaChart').getContext('2d');
        
        let gradientBlue = ctx.createLinearGradient(0, 0, 0, 400);
        gradientBlue.addColorStop(0, 'rgba(6, 104, 225, 0.5)');
        gradientBlue.addColorStop(1, 'rgba(6, 104, 225, 0.0)');

        let gradientPink = ctx.createLinearGradient(0, 0, 0, 400);
        gradientPink.addColorStop(0, 'rgba(236, 72, 153, 0.5)');
        gradientPink.addColorStop(1, 'rgba(236, 72, 153, 0.0)');

        // Tarik data dari PHP ke JavaScript
        const labels = <?= json_encode($chart_labels) ?>;
        const impressionsData = <?= json_encode($chart_impressions) ?>;
        const clicksData = <?= json_encode($chart_clicks) ?>;

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Impresi (Tayangan)',
                        data: impressionsData,
                        borderColor: '#0668E1',
                        backgroundColor: gradientBlue,
                        borderWidth: 3,
                        pointBackgroundColor: '#fff',
                        pointBorderColor: '#0668E1',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        fill: true,
                        tension: 0.4
                    },
                    {
                        label: 'Link Clicks',
                        data: clicksData,
                        borderColor: '#ec4899',
                        backgroundColor: gradientPink,
                        borderWidth: 3,
                        pointBackgroundColor: '#fff',
                        pointBorderColor: '#ec4899',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        fill: true,
                        tension: 0.4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'top', labels: { color: '#94a3b8', font: { family: 'Inter', size: 12, weight: 'bold' }, usePointStyle: true, boxWidth: 8 } },
                    tooltip: { backgroundColor: 'rgba(15, 23, 42, 0.9)', titleColor: '#fff', bodyColor: '#cbd5e1', borderColor: 'rgba(255,255,255,0.1)', borderWidth: 1, padding: 12, displayColors: true }
                },
                scales: {
                    y: { beginAtZero: true, grid: { color: 'rgba(255, 255, 255, 0.05)', drawBorder: false }, ticks: { color: '#64748b', font: { family: 'Inter', size: 11 } } },
                    x: { grid: { display: false, drawBorder: false }, ticks: { color: '#64748b', font: { family: 'Inter', size: 11, weight: '500' } } }
                }
            }
        });
    });
    <?php endif; ?>
</script>

<?php include 'footer.php'; ?>