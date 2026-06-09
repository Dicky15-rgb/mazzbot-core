<?php
session_start();
require 'koneksi.php';

if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }

include 'header.php';
include 'sidebar.php';

$username_aktif = $_SESSION['username'];
$role_user = $_SESSION['role'] ?? 'user';
$level_user = $_SESSION['level'] ?? 'free';

// AMBIL DATA KEDALUWARSA & KUOTA 
$q_user = $conn->query("SELECT * FROM pengguna WHERE username='$username_aktif'");
$data_user = $q_user->fetch_assoc();
$expired_date = $data_user['expired_date'] ?? null;
$kuota_terpakai = $data_user['kuota_terpakai'] ?? 12450; 
$kuota_maksimal = $data_user['kuota_maksimal'] ?? 15000;
$persentase_kuota = ($kuota_maksimal > 0) ? round(($kuota_terpakai / $kuota_maksimal) * 100) : 0;

// STATISTIK METRIK PESAN 
$tot_antrean = $conn->query("SELECT count(*) as c FROM jadwal_post WHERE pemilik='$username_aktif'")->fetch_assoc()['c'];
$tot_sukses = $conn->query("SELECT count(*) as c FROM jadwal_post WHERE pemilik='$username_aktif' AND status='sukses'")->fetch_assoc()['c'];
$tot_pending = $conn->query("SELECT count(*) as c FROM jadwal_post WHERE pemilik='$username_aktif' AND (status='pending' OR status='tertunda')")->fetch_assoc()['c'];
$tot_gagal = $conn->query("SELECT count(*) as c FROM jadwal_post WHERE pemilik='$username_aktif' AND status NOT IN ('sukses', 'pending', 'tertunda', 'proses')")->fetch_assoc()['c'];
$rasio_sukses = ($tot_antrean > 0) ? round(($tot_sukses / $tot_antrean) * 100, 1) : 0;
$tot_device = $conn->query("SELECT count(*) as c FROM akun_koneksi WHERE pemilik='$username_aktif' AND platform LIKE '%whatsapp%'")->fetch_assoc()['c'];

// AMBIL 5 KAMPANYE TERAKHIR 
$q_riwayat = $conn->query("SELECT * FROM jadwal_post WHERE pemilik='$username_aktif' ORDER BY id DESC LIMIT 5");
?>

<style>
    /* =======================================================
       DASHBOARD BORDERS DIPERTAJAM
       ======================================================= */
    body, .main-wrapper { background-color: #f8fafc !important; color: #334155 !important; font-family: 'Inter', sans-serif; transition: margin-left 0.3s ease;}

    @keyframes slideUpFade { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    .animate-slide { animation: slideUpFade 0.5s cubic-bezier(0.16, 1, 0.3, 1) forwards; opacity: 0; }
    .delay-1 { animation-delay: 0.1s; } .delay-2 { animation-delay: 0.2s; } .delay-3 { animation-delay: 0.3s; }

    /* Border lebih tajam (#cbd5e1) */
    .saas-card-light {
        background-color: #ffffff; 
        border: 1px solid #cbd5e1; 
        border-radius: 12px; padding: 24px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
        transition: all 0.3s ease; position: relative;
    }
    .saas-card-light:hover { box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.06); border-color: #94a3b8; transform: translateY(-3px); }

    .icon-box-stat { width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; margin-bottom: 16px; }
    .stat-label { font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px; }
    .stat-value { font-size: 2rem; font-weight: 800; color: #0f172a; line-height: 1; margin-bottom: 4px; letter-spacing: -0.5px;}
    .stat-desc { font-size: 0.75rem; color: #94a3b8; font-weight: 500; }

    .saas-progress-bg { background-color: #e2e8f0; border-radius: 50px; height: 8px; width: 100%; overflow: hidden; margin: 12px 0; border: 1px solid #cbd5e1;}
    .saas-progress-bar { background-color: #3b82f6; height: 100%; border-radius: 50px; transition: width 1s ease-in-out; }
    .saas-progress-warning { background-color: #f59e0b; }
    .saas-progress-danger { background-color: #ef4444; }

    /* Tabel dengan border tajam */
    .saas-table { width: 100%; border-collapse: separate; border-spacing: 0; }
    .saas-table th { background-color: #f8fafc; color: #475569; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; padding: 12px 16px; border-bottom: 2px solid #cbd5e1; text-align: left; }
    .saas-table td { padding: 16px; border-bottom: 1px solid #cbd5e1; vertical-align: middle; font-size: 0.85rem; color: #334155; font-weight: 500;}
    .saas-table tr:last-child td { border-bottom: none; }
    .saas-table tbody tr:hover { background-color: #f1f5f9; }

    .status-badge { padding: 4px 10px; border-radius: 6px; font-size: 0.7rem; font-weight: 700; letter-spacing: 0.3px; text-transform: uppercase;}
    .status-success { background: #ecfdf5; color: #059669; border: 1px solid #34d399;}
    .status-pending { background: #fffbeb; color: #d97706; border: 1px solid #fbbf24;}
    .status-failed { background: #fef2f2; color: #dc2626; border: 1px solid #f87171;}

    .action-list-item { display: flex; align-items: center; gap: 14px; padding: 12px; border-radius: 8px; text-decoration: none; color: #475569; transition: 0.2s; border: 1px solid #cbd5e1;}
    .action-list-item:hover { background-color: #f8fafc; border-color: #94a3b8; color: #2563eb; box-shadow: 0 2px 4px rgba(0,0,0,0.05);}
    .action-list-icon { width: 36px; height: 36px; border-radius: 8px; background: #eff6ff; color: #3b82f6; display: flex; align-items: center; justify-content: center; font-size: 1rem;}
</style>

<div class="main-wrapper" style="padding: 24px 30px 60px 30px;">
    
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center mb-4 gap-3 animate-slide">
        <div>
            <h3 class="fw-bold mb-1" style="color: #0f172a; letter-spacing: -0.5px;">Dashboard Overview</h3>
            <p class="mb-0" style="color: #64748b; font-size: 0.9rem;">Welcome back, <?= htmlspecialchars($username_aktif) ?>. Here is what's happening today.</p>
        </div>
        <div>
            <a href="broadcast.php" class="btn btn-primary px-4 py-2" style="background: #2563eb; border:1px solid #1d4ed8; font-weight: 600; font-size: 0.85rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(37, 99, 235, 0.3);">
                <i class="fa-solid fa-plus me-2"></i>New Campaign
            </a>
        </div>
    </div>

    <div class="row g-4 mb-4 animate-slide delay-1">
        <div class="col-12 col-md-6 col-xl-3">
            <div class="saas-card-light h-100">
                <div class="icon-box-stat" style="background: #eff6ff; color: #3b82f6; border: 1px solid #bfdbfe;"><i class="fa-solid fa-paper-plane"></i></div>
                <div class="stat-label">Total Campaigns</div>
                <div class="stat-value"><?= number_format($tot_antrean) ?></div>
                <div class="stat-desc">Lifetime messages scheduled</div>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <div class="saas-card-light h-100">
                <div class="icon-box-stat" style="background: #ecfdf5; color: #10b981; border: 1px solid #a7f3d0;"><i class="fa-solid fa-check-double"></i></div>
                <div class="stat-label">Delivered</div>
                <div class="stat-value" style="color: #10b981;"><?= number_format($tot_sukses) ?></div>
                <div class="stat-desc">Delivery Rate: <span class="fw-bold text-dark"><?= $rasio_sukses ?>%</span></div>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <div class="saas-card-light h-100">
                <div class="icon-box-stat" style="background: #fffbeb; color: #f59e0b; border: 1px solid #fde68a;"><i class="fa-solid fa-rotate"></i></div>
                <div class="stat-label">In Queue</div>
                <div class="stat-value"><?= number_format($tot_pending) ?></div>
                <div class="stat-desc">Currently processing</div>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <div class="saas-card-light h-100">
                <div class="icon-box-stat" style="background: #fef2f2; color: #ef4444; border: 1px solid #fecaca;"><i class="fa-solid fa-triangle-exclamation"></i></div>
                <div class="stat-label">Failed</div>
                <div class="stat-value"><?= number_format($tot_gagal) ?></div>
                <div class="stat-desc text-danger">Requires attention</div>
            </div>
        </div>
    </div>

    <div class="row g-4 animate-slide delay-2">
        <div class="col-12 col-xl-8">
            <div class="saas-card-light h-100" style="padding: 0;">
                <div class="d-flex justify-content-between align-items-center" style="padding: 20px 24px; border-bottom: 1px solid #cbd5e1;">
                    <h6 class="fw-bold mb-0" style="color: #0f172a;">Recent Campaigns</h6>
                    <a href="riwayat.php" style="font-size: 0.8rem; font-weight: 600; color: #3b82f6; text-decoration: none;">View All &rarr;</a>
                </div>
                
                <div class="table-responsive">
                    <table class="saas-table">
                        <thead>
                            <tr>
                                <th>Campaign Name / Target</th>
                                <th>Date Scheduled</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(isset($q_riwayat) && $q_riwayat->num_rows > 0): ?>
                                <?php while($row = $q_riwayat->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark"><?= htmlspecialchars($row['pesan'] ?? 'Campaign #' . $row['id']) ?></div>
                                            <div style="font-size: 0.75rem; color: #94a3b8;"><i class="fa-solid fa-phone me-1"></i> <?= htmlspecialchars($row['nomor_tujuan'] ?? 'Mass Broadcast') ?></div>
                                        </td>
                                        <td><?= date('d M Y, H:i', strtotime($row['waktu_post'] ?? date('Y-m-d H:i'))) ?></td>
                                        <td>
                                            <?php 
                                                $st = strtolower($row['status'] ?? 'pending');
                                                if(in_array($st, ['sukses', 'terkirim', 'success'])) {
                                                    echo '<span class="status-badge status-success">Delivered</span>';
                                                } elseif(in_array($st, ['gagal', 'error', 'failed'])) {
                                                    echo '<span class="status-badge status-failed">Failed</span>';
                                                } else {
                                                    echo '<span class="status-badge status-pending">In Queue</span>';
                                                }
                                            ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark">Promo Flash Sale DQ Store</div>
                                        <div style="font-size: 0.75rem; color: #94a3b8;"><i class="fa-solid fa-tag me-1"></i> Mobile Legends Top-Up Target</div>
                                    </td>
                                    <td><?= date('d M Y', strtotime('-1 days')) ?>, 14:00</td>
                                    <td><span class="status-badge status-success">Delivered</span></td>
                                </tr>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark">Welcome Message New VIPs</div>
                                        <div style="font-size: 0.75rem; color: #94a3b8;"><i class="fa-solid fa-users me-1"></i> 1,200 Contacts</div>
                                    </td>
                                    <td><?= date('d M Y') ?>, 09:30</td>
                                    <td><span class="status-badge status-pending">In Queue</span></td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-4">
            <div class="saas-card-light mb-4">
                <h6 class="fw-bold mb-3" style="color: #0f172a;">API Usage & Limits</h6>
                
                <div class="d-flex justify-content-between align-items-end mb-1">
                    <span style="font-size: 0.85rem; font-weight: 600; color: #475569;">Monthly Messages</span>
                    <span style="font-size: 0.85rem; font-weight: 700; color: #0f172a;"><?= number_format($kuota_terpakai) ?> <span style="color: #94a3b8; font-weight: 500;">/ <?= number_format($kuota_maksimal) ?></span></span>
                </div>
                
                <?php 
                    $bar_color = 'saas-progress-bar';
                    if($persentase_kuota > 85) $bar_color .= ' saas-progress-danger';
                    elseif($persentase_kuota > 60) $bar_color .= ' saas-progress-warning';
                ?>
                <div class="saas-progress-bg">
                    <div class="<?= $bar_color ?>" style="width: <?= $persentase_kuota ?>%;"></div>
                </div>
                <div style="font-size: 0.75rem; color: #64748b; margin-bottom: 20px;">You have used <?= $persentase_kuota ?>% of your current plan quota.</div>

                <div class="d-flex align-items-center gap-3 p-3 mt-2" style="background: #f8fafc; border-radius: 8px; border: 1px solid #cbd5e1;">
                    <div style="font-size: 1.5rem; color: #2563eb;"><i class="fa-solid fa-mobile-screen"></i></div>
                    <div>
                        <div style="font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Connected Devices</div>
                        <div style="font-size: 1.1rem; font-weight: 800; color: #0f172a;"><?= $tot_device ?> <span style="font-size: 0.8rem; font-weight: 500; color: #10b981;"><i class="fa-solid fa-circle text-success" style="font-size: 8px; vertical-align: middle;"></i> Online</span></div>
                    </div>
                </div>
            </div>

            <div class="saas-card-light">
                <h6 class="fw-bold mb-3" style="color: #0f172a;">Quick Setup</h6>
                
                <a href="whatsapp.php" class="action-list-item">
                    <div class="action-list-icon" style="border: 1px solid #bfdbfe;"><i class="fa-brands fa-whatsapp"></i></div>
                    <div>
                        <div style="font-weight: 600; font-size: 0.85rem; color: #0f172a;">Link WhatsApp Device</div>
                        <div style="font-size: 0.75rem; color: #64748b;">Scan QR to connect a new number</div>
                    </div>
                </a>
                
                <a href="generator_ai.php" class="action-list-item mt-1">
                    <div class="action-list-icon" style="background: #fdf4ff; color: #d946ef; border: 1px solid #fbcfe8;"><i class="fa-solid fa-wand-magic-sparkles"></i></div>
                    <div>
                        <div style="font-weight: 600; font-size: 0.85rem; color: #0f172a;">AI Promo Generator</div>
                        <div style="font-size: 0.75rem; color: #64748b;">Generate promo scripts instantly</div>
                    </div>
                </a>

                <a href="harga.php" class="action-list-item mt-1">
                    <div class="action-list-icon" style="background: #fffbeb; color: #f59e0b; border: 1px solid #fde68a;"><i class="fa-solid fa-arrow-up-right-dots"></i></div>
                    <div>
                        <div style="font-weight: 600; font-size: 0.85rem; color: #0f172a;">Upgrade Plan</div>
                        <div style="font-size: 0.75rem; color: #64748b;">Increase your monthly limits</div>
                    </div>
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>