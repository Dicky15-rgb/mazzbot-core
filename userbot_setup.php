<?php 
session_start();
require 'koneksi.php';
if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }

$user_aktif = $_SESSION['username'];

// ==============================================================
// PERBAIKAN: JURUS HARD DELETE (Sesuai Node.js GramJS)
// ==============================================================
if (isset($_GET['hapus_paksa'])) {
    $phone_raw = str_replace(' ', '+', $_GET['hapus_paksa']);
    $phone_hapus = $conn->real_escape_string($phone_raw);
    
    $conn->query("DELETE FROM userbot_sessions WHERE nomor_hp = '$phone_hapus' AND pemilik = '$user_aktif'");
    
    $nomor_bersih = str_replace('+', '', $phone_hapus);
    if (substr($nomor_bersih, 0, 1) == '0') { $nomor_bersih = '62' . substr($nomor_bersih, 1); }
    
    $file_session = __DIR__ . '/tg-api/sessions/sesi_' . $nomor_bersih . '.txt';
    if (file_exists($file_session)) {
        @unlink($file_session); 
    }
    
    $_SESSION['error_userbot'] = "Akun Telegram Node.js berhasil dihapus paksa!";
    header("Location: userbot_setup.php");
    exit;
}
// ==============================================================

include 'header.php'; 
include 'sidebar.php'; 

$level_member = strtolower($_SESSION['level'] ?? 'free');
$role_member = strtolower($_SESSION['role'] ?? 'member');

$limit_akun = 1; 
if ($level_member === 'vip' || $role_member === 'admin') {
    $limit_akun = 7; 
}

$notif = '';
if (isset($_SESSION['error_userbot'])) {
    if (strpos($_SESSION['error_userbot'], 'berhasil') !== false) {
        $notif = "<div class='alert alert-success fw-bold shadow-lg animasi-slide-down' style='background: rgba(16, 185, 129, 0.1); color: #34d399; border: 1px solid rgba(52, 211, 153, 0.4); border-radius: 16px; backdrop-filter: blur(10px);'><i class='fa-solid fa-circle-check me-2 fa-lg'></i> " . $_SESSION['error_userbot'] . "</div>";
    } else {
        $notif = "<div class='alert alert-danger fw-bold shadow-lg animasi-slide-down' style='background: rgba(239, 68, 68, 0.1); color: #f87171; border: 1px solid rgba(248, 113, 113, 0.4); border-radius: 16px; backdrop-filter: blur(10px);'><i class='fa-solid fa-triangle-exclamation me-2 fa-lg'></i> " . $_SESSION['error_userbot'] . "</div>";
    }
    unset($_SESSION['error_userbot']);
}

$q_pending = $conn->query("SELECT * FROM userbot_sessions WHERE pemilik = '$user_aktif' AND status_login = 'pending_otp' LIMIT 1");
$data_pending = ($q_pending && $q_pending->num_rows > 0) ? $q_pending->fetch_assoc() : null;

$q_daftar_tele = $conn->query("SELECT * FROM userbot_sessions WHERE pemilik = '$user_aktif' ORDER BY id DESC");
$total_akun_tersimpan = $q_daftar_tele->num_rows;
?>

<style>
    @keyframes fadeUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes slideDown { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes pulseGlow { 0% { box-shadow: 0 0 15px rgba(0,229,255,0.2); } 50% { box-shadow: 0 0 35px rgba(0,229,255,0.6); } 100% { box-shadow: 0 0 15px rgba(0,229,255,0.2); } }
    @keyframes float { 0% { transform: translateY(0px); } 50% { transform: translateY(-8px); } 100% { transform: translateY(0px); } }

    .animasi-muncul { animation: fadeUp 0.7s cubic-bezier(0.16, 1, 0.3, 1) forwards; opacity: 0; }
    .animasi-slide-down { animation: slideDown 0.5s ease-out forwards; }
    .stagger-1 { animation-delay: 0.1s; }
    .stagger-2 { animation-delay: 0.2s; }
    .stagger-3 { animation-delay: 0.3s; }

    /* PREMIUM GLASSMORPHISM SULTAN V3 */
    .glass-card-tg { 
        background: linear-gradient(135deg, rgba(15, 23, 42, 0.85) 0%, rgba(15, 23, 42, 0.6) 100%); 
        backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px);
        border: 1px solid rgba(0, 229, 255, 0.15); 
        border-radius: 28px; padding: 30px; 
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5); 
        transition: all 0.4s ease;
        position: relative;
        overflow: hidden;
    }
    .glass-card-tg::before {
        content: ''; position: absolute; top: 0; left: -100%; width: 50%; height: 100%;
        background: linear-gradient(to right, transparent, rgba(255,255,255,0.05), transparent);
        transform: skewX(-20deg); transition: 0.5s;
    }
    .glass-card-tg:hover::before { left: 150%; }
    .glass-card-tg:hover { border-color: rgba(0, 229, 255, 0.4); box-shadow: 0 30px 60px rgba(0, 229, 255, 0.15); transform: translateY(-5px); }

    /* MODERN INPUT TERMINAL STYLE */
    .input-tg { 
        background: rgba(0, 0, 0, 0.6) !important; 
        border: 1px solid rgba(0, 229, 255, 0.2) !important; 
        color: #00E5FF !important; border-radius: 16px; padding: 16px 20px; transition: 0.3s;
        font-family: 'Courier New', Courier, monospace; letter-spacing: 1px;
    }
    .input-tg::placeholder { color: rgba(255,255,255,0.3); font-family: 'Plus Jakarta Sans', sans-serif; letter-spacing: 0px;}
    .input-tg:focus { border-color: #00E5FF !important; background: rgba(0,0,0,0.8) !important; box-shadow: 0 0 0 4px rgba(0, 229, 255, 0.15), inset 0 0 15px rgba(0,229,255,0.1) !important; outline: none;}

    /* GLOWING BUTTONS */
    .btn-tg { 
        background: linear-gradient(135deg, #00c6ff 0%, #0072ff 100%); color: #fff; font-weight: 800; 
        border: none; border-radius: 16px; padding: 16px; transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); 
        letter-spacing: 1px; text-transform: uppercase; font-size: 0.9rem;
        box-shadow: 0 10px 20px rgba(0, 114, 255, 0.3);
    }
    .btn-tg:hover { transform: translateY(-4px) scale(1.02); box-shadow: 0 15px 30px rgba(0, 198, 255, 0.5); color: #fff; }
    
    .status-badge { padding: 8px 20px; border-radius: 30px; font-size: 0.75rem; font-weight: 800; letter-spacing: 1px; text-transform: uppercase; display: inline-flex; align-items: center; gap: 6px;}
    .badge-on { background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(52, 211, 153, 0.4); box-shadow: 0 0 15px rgba(52, 211, 153, 0.2); }
    .badge-wait { background: rgba(245, 158, 11, 0.15); color: #fbbf24; border: 1px solid rgba(251, 191, 36, 0.4); animation: pulseGlow 2s infinite;}

    /* ENHANCED SULTAN TABLE */
    .table-container { background: rgba(0,0,0,0.2); border-radius: 20px; border: 1px solid rgba(255,255,255,0.05); padding: 5px;}
    .table-dark { --bs-table-bg: transparent; margin-bottom: 0;}
    .table-dark th { color: #64748b; font-size: 0.75rem; letter-spacing: 1.5px; border-bottom: 2px solid rgba(255,255,255,0.05); text-transform: uppercase; padding: 15px 20px; font-weight: 800;}
    .table-dark td { border-bottom: 1px solid rgba(255,255,255,0.03); vertical-align: middle; padding: 20px; transition: all 0.3s ease;}
    .table-dark tr { transition: all 0.3s ease; }
    .table-dark tr:hover td { background: rgba(0, 229, 255, 0.03); transform: scale(1.01); border-radius: 12px;}
    
    .icon-pulse { animation: float 3s ease-in-out infinite; }
</style>

<div class="main-wrapper">
    <div class="mb-5 d-flex align-items-center animasi-muncul stagger-1">
        <div class="icon-pulse" style="width: 70px; height: 70px; border-radius: 20px; background: linear-gradient(135deg, rgba(0,229,255,0.15), rgba(0,114,255,0.05)); border: 1px solid rgba(0,229,255,0.5); display: flex; align-items: center; justify-content: center; box-shadow: 0 0 30px rgba(0,229,255,0.2); margin-right: 20px;">
            <i class="fa-solid fa-robot fa-2x text-cyan" style="filter: drop-shadow(0 0 8px rgba(0,229,255,0.6));"></i>
        </div>
        <div>
            <h2 class="fw-bold text-white mb-1" style="letter-spacing: -0.5px;">Telegram <span class="text-cyan">Userbot</span></h2>
            <p class="text-secondary mb-0 fs-6">Pusat kontrol transmisi pesan massal via jaringan Telegram.</p>
        </div>
    </div>

    <div class="animasi-slide-down">
        <?= $notif ?>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="glass-card-tg animasi-muncul stagger-2" style="border-top: 5px solid #00E5FF;">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h6 class="text-white fw-bold mb-0"><i class="fa-solid fa-microchip text-cyan me-2"></i> Status Slot</h6>
                    <span class="badge status-badge badge-on"><?= $total_akun_tersimpan ?> / <?= $limit_akun ?> AKUN</span>
                </div>
                
                <?php if($data_pending): ?>
                    <div class="text-center mb-3 mt-4 p-4 rounded-4" style="background: rgba(245, 158, 11, 0.05); border: 1px dashed rgba(245, 158, 11, 0.4);">
                        <div class="mb-3 position-relative d-inline-block">
                            <i class="fa-solid fa-shield-halved fa-3x text-warning" style="filter: drop-shadow(0 0 10px rgba(245,158,11,0.5));"></i>
                            <span class="position-absolute top-0 start-100 translate-middle p-2 bg-danger border border-light rounded-circle animation-blink"></span>
                        </div>
                        <h5 class="text-warning fw-bold letter-spacing-1">Verifikasi OTP</h5>
                        <p class="text-secondary mb-4" style="font-size: 0.85rem;">Sistem menunggu kode masuk dari Telegram untuk nomor:<br><b class="text-white fs-5 mt-2 d-block border-bottom border-secondary pb-2 border-opacity-25"><?= htmlspecialchars($data_pending['nomor_hp']) ?></b></p>
                        
                        <form action="userbot_engine.php?action=verify" method="POST">
                            <input type="hidden" name="phone" value="<?= htmlspecialchars($data_pending['nomor_hp']) ?>">
                            <input type="text" name="otp" class="form-control input-tg text-center fw-bold fs-3 mb-4" style="letter-spacing: 12px; height: 65px;" placeholder="-----" required autocomplete="off">
                            <button type="submit" class="btn btn-warning w-100 fw-bold shadow-lg text-dark mb-3 py-3 rounded-4" style="font-size: 1rem;"><i class="fa-solid fa-satellite-dish me-2"></i> SINKRONISASI</button>
                            <a href="userbot_setup.php?hapus_paksa=<?= urlencode($data_pending['nomor_hp']) ?>" class="btn btn-outline-danger w-100 fw-bold py-2 rounded-pill"><i class="fa-solid fa-xmark me-2"></i> Batalkan</a>
                        </form>
                    </div>

                <?php elseif ($total_akun_tersimpan < $limit_akun): ?>
                    <form action="userbot_engine.php?action=login" method="POST" class="mt-3">
                        <label class="form-label text-cyan small fw-bold mb-3" style="letter-spacing: 1px;">TAUTKAN PERANGKAT BARU</label>
                        <div class="input-group mb-3 shadow-sm rounded-4">
                            <span class="input-group-text bg-dark border-0 text-cyan px-3" style="border-radius: 16px 0 0 16px;"><i class="fa-solid fa-phone"></i></span>
                            <input type="text" name="phone" class="form-control input-tg border-start-0" style="border-radius: 0 16px 16px 0; background: rgba(0,0,0,0.4) !important;" placeholder="628123456789" required>
                        </div>
                        <div class="d-flex align-items-center text-secondary mb-4" style="font-size: 0.8rem;">
                            <i class="fa-solid fa-circle-info text-cyan me-2"></i> Pastikan awalan menggunakan kode negara (62).
                        </div>
                        <button type="submit" class="btn btn-tg w-100" onclick="this.innerHTML='<i class=\'fa-solid fa-circle-notch fa-spin me-2\'></i> MENGHUBUNGKAN...';">
                            <i class="fa-solid fa-satellite-dish me-2"></i> MINTA KODE OTP
                        </button>
                    </form>
                <?php else: ?>
                    <div class="alert text-center mb-0 p-5 position-relative overflow-hidden" style="background: rgba(245, 158, 11, 0.05); border: 1px solid rgba(245, 158, 11, 0.2); border-radius: 24px;">
                        <i class="fa-solid fa-crown text-warning fa-4x mb-4" style="filter: drop-shadow(0 0 15px rgba(245,158,11,0.6));"></i><br>
                        <h4 class="fw-bold text-white mb-2">Batas Slot Tercapai</h4>
                        <p class="text-secondary small mt-2 mb-4 lh-lg">Mesin Anda telah mencapai kapasitas maksimum. Upgrade ke <b>Tier Sultan</b> untuk mengaktifkan hingga 7 node pemancar sekaligus.</p>
                        <a href="paket_harga.php" class="btn btn-warning w-100 fw-bold rounded-pill shadow-lg py-3 text-dark">Eksplorasi Upgrade <i class="fa-solid fa-arrow-right ms-2"></i></a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="glass-card-tg h-100 animasi-muncul stagger-3">
                <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom border-secondary border-opacity-25">
                    <h5 class="text-white fw-bold mb-0"><i class="fa-solid fa-network-wired text-cyan me-2"></i> Radar Koneksi Aktif</h5>
                    <div class="spinner-grow spinner-grow-sm text-cyan" role="status"><span class="visually-hidden">Loading...</span></div>
                </div>
                
                <div class="table-container">
                    <div class="table-responsive">
                        <table class="table table-dark align-middle">
                            <thead>
                                <tr>
                                    <th width="40%">NODE IDENTITAS</th>
                                    <th width="40%">STATUS TRANSMISI</th>
                                    <th width="20%" class="text-end">TINDAKAN</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($total_akun_tersimpan > 0): ?>
                                    <?php while($row = $q_daftar_tele->fetch_assoc()): ?>
                                    <tr>
                                        <td class="fw-bold text-white fs-6">
                                            <div class="d-flex align-items-center">
                                                <div class="rounded-circle p-2 me-3 d-flex justify-content-center align-items-center" style="width: 45px; height: 45px; background: rgba(0,229,255,0.1); border: 1px solid rgba(0,229,255,0.3); box-shadow: inset 0 0 10px rgba(0,229,255,0.2);">
                                                    <i class="fa-brands fa-telegram text-cyan fs-4"></i>
                                                </div>
                                                <span style="letter-spacing: 1px; font-family: 'Courier New', Courier, monospace;"><?= htmlspecialchars($row['nomor_hp']) ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($row['status_login'] == 'aktif'): ?>
                                                <span class="status-badge badge-on"><i class="fa-solid fa-signal me-2"></i> ONLINE</span>
                                            <?php else: ?>
                                                <span class="status-badge badge-wait"><i class="fa-solid fa-spinner fa-spin me-2"></i> PENDING OTP</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <a href="userbot_setup.php?hapus_paksa=<?= urlencode($row['nomor_hp']) ?>" class="btn btn-outline-danger fw-bold rounded-pill px-4 py-2 shadow-sm" onclick="return confirm('Peringatan: Tindakan ini akan memutus paksa sesi dari server utama. Lanjutkan?');">
                                                <i class="fa-solid fa-power-off me-2"></i> Putus
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="3" class="text-center py-5">
                                        <div class="py-4">
                                            <i class="fa-solid fa-satellite fa-4x mb-4" style="color: rgba(255,255,255,0.05);"></i>
                                            <h5 class="text-secondary fw-bold">Radar Kosong</h5>
                                            <p class="text-secondary opacity-50 small mb-0">Silakan tautkan nomor Telegram Anda di panel kiri untuk memulai transmisi.</p>
                                        </div>
                                    </td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>