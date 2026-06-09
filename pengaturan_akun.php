<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require 'koneksi.php';

if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }

$user_aktif = $_SESSION['username'];
$role_user = strtoupper($_SESSION['role'] ?? 'MEMBER');
$level_user = strtoupper($_SESSION['level'] ?? 'FREE');

// Tarik foto Google dari session login.php (Jika ada)
$avatar_url = $_SESSION['avatar'] ?? ''; 
$notif = '';

// =========================================================================
// [SISTEM AUTO-TUKANG KAYU] TAMBAH KOLOM API KEY & WEBHOOK UNTUK VIP
// =========================================================================
$cek_kolom_pg = $conn->query("SHOW COLUMNS FROM pengguna");
$kolom_pg = [];
while($row = $cek_kolom_pg->fetch_assoc()) { $kolom_pg[] = $row['Field']; }
if(!in_array('api_key', $kolom_pg)) { $conn->query("ALTER TABLE pengguna ADD api_key VARCHAR(100) DEFAULT ''"); }
if(!in_array('webhook_url', $kolom_pg)) { $conn->query("ALTER TABLE pengguna ADD webhook_url TEXT"); }

// =========================================================================
// PROSES PENGATURAN API KEY & WEBHOOK (KHUSUS VIP)
// =========================================================================
if (isset($_POST['generate_api']) && $level_user === 'VIP') {
    // Buat API Key baru yang panjang dan acak (MazzVIP_ + 32 Karakter Random)
    $new_key = 'MazzVIP_' . strtoupper(bin2hex(random_bytes(16)));
    if ($conn->query("UPDATE pengguna SET api_key = '$new_key' WHERE username = '$user_aktif'")) {
        $notif = "<div class='alert alert-success glass-alert fw-bold'><i class='fa-solid fa-key me-2'></i> Kunci API VIP berhasil di-generate ulang!</div>";
    }
}

if (isset($_POST['simpan_webhook']) && $level_user === 'VIP') {
    $new_webhook = $conn->real_escape_string(trim($_POST['webhook_url']));
    if ($conn->query("UPDATE pengguna SET webhook_url = '$new_webhook' WHERE username = '$user_aktif'")) {
        $notif = "<div class='alert alert-success glass-alert fw-bold'><i class='fa-solid fa-link me-2'></i> URL Callback / Webhook berhasil disimpan!</div>";
    }
}

// =========================================================================
// [SISTEM ASLI] AMBIL DATA AKURAT DARI DATABASE
// =========================================================================
$q_user = $conn->query("SELECT email, password, api_key, webhook_url FROM pengguna WHERE username = '$user_aktif'");
$user_data = $q_user->fetch_assoc();
$email_saat_ini = $user_data['email'] ?? '';
$db_password = $user_data['password'];
$api_key = $user_data['api_key'] ?? '';
$webhook_url = $user_data['webhook_url'] ?? '';

// Jika API Key VIP masih kosong, otomatiskan pembuatan pertama
if ($level_user === 'VIP' && empty($api_key)) {
    $api_key = 'MazzVIP_' . strtoupper(bin2hex(random_bytes(16)));
    $conn->query("UPDATE pengguna SET api_key = '$api_key' WHERE username = '$user_aktif'");
}

// =========================================================================
// [SISTEM ASLI] LOGIKA UPDATE EMAIL & PASSWORD
// =========================================================================
if (isset($_POST['simpan_akun'])) {
    $email_baru = $conn->real_escape_string(trim($_POST['email']));
    $pass_lama = $_POST['pass_lama'];
    $pass_baru = $_POST['pass_baru'];
    $pass_konfirm = $_POST['pass_konfirm'];

    $update_queries = [];
    $pesan_sukses = [];
    $pesan_error = [];

    // 1. Eksekusi Perubahan Email
    if (!empty($email_baru) && $email_baru !== $email_saat_ini) {
        $update_queries[] = "email = '$email_baru'";
        $pesan_sukses[] = "Email berhasil diperbarui.";
        $email_saat_ini = $email_baru; // Update tampilan
    }

    // 2. Eksekusi Perubahan Password
    if (!empty($pass_lama) || !empty($pass_baru) || !empty($pass_konfirm)) {
        if (empty($pass_lama)) {
            $pesan_error[] = "Masukkan password lama untuk mengonfirmasi perubahan.";
        } elseif (!password_verify($pass_lama, $db_password)) {
            $pesan_error[] = "Password lama yang Anda masukkan salah!";
        } elseif (empty($pass_baru) || empty($pass_konfirm)) {
            $pesan_error[] = "Password baru dan ulangi password harus diisi.";
        } elseif ($pass_baru !== $pass_konfirm) {
            $pesan_error[] = "Konfirmasi password baru tidak cocok.";
        } elseif (strlen($pass_baru) < 6) {
            $pesan_error[] = "Password baru minimal 6 karakter.";
        } else {
            $hash_baru = password_hash($pass_baru, PASSWORD_DEFAULT);
            $update_queries[] = "password = '$hash_baru'";
            $pesan_sukses[] = "Kata sandi berhasil diubah.";
            $db_password = $hash_baru; // Update memori lokal
        }
    }

    // 3. Simpan ke Database & Tampilkan Notifikasi
    if (empty($pesan_error) && count($update_queries) > 0) {
        $sql_update = "UPDATE pengguna SET " . implode(', ', $update_queries) . " WHERE username = '$user_aktif'";
        if ($conn->query($sql_update)) {
            $notif = "<div class='alert alert-success glass-alert fw-bold'><i class='fa-solid fa-check-circle me-2'></i> " . implode(" ", $pesan_sukses) . "</div>";
            
            // Catat ke log aktivitas
            $ip_user = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
            $conn->query("INSERT INTO log_aktivitas (username, aksi, detail, ip_address) VALUES ('$user_aktif', 'Update Profil', 'Member memperbarui data profil/password', '$ip_user')");
        } else {
            $notif = "<div class='alert alert-danger glass-alert fw-bold'><i class='fa-solid fa-triangle-exclamation me-2'></i> Gagal menyimpan ke database.</div>";
        }
    } elseif (!empty($pesan_error)) {
        $notif = "<div class='alert alert-danger glass-alert fw-bold'><i class='fa-solid fa-triangle-exclamation me-2'></i> " . implode("<br>", $pesan_error) . "</div>";
    } elseif (isset($_POST['simpan_akun']) && empty($update_queries)) {
        $notif = "<div class='alert alert-info glass-alert fw-bold'><i class='fa-solid fa-circle-info me-2'></i> Tidak ada perubahan data yang dilakukan.</div>";
    }
}

include 'header.php';
include 'sidebar.php';
?>

<style>
    /* ========================================================
       CSS ANIMASI & ULTRA GLASSMORPHISM
       ======================================================== */
    .bg-glow-container {
        position: absolute; width: 100%; height: 100%; top: 0; left: 0; z-index: 0; overflow: hidden; pointer-events: none;
    }
    .bg-glow-1 { position: absolute; width: 400px; height: 400px; background: rgba(220, 53, 69, 0.08); filter: blur(80px); border-radius: 50%; top: 0; left: 10%; }
    .bg-glow-2 { position: absolute; width: 400px; height: 400px; background: rgba(0, 242, 254, 0.08); filter: blur(80px); border-radius: 50%; bottom: 10%; right: 10%; }

    .glass-card {
        background: rgba(15, 23, 42, 0.6);
        backdrop-filter: blur(20px) saturate(180%);
        -webkit-backdrop-filter: blur(20px) saturate(180%);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 24px;
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3), inset 0 1px 0 rgba(255, 255, 255, 0.1);
        padding: 35px;
        position: relative;
        z-index: 1;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .glass-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 30px 60px rgba(0, 0, 0, 0.4), inset 0 1px 0 rgba(255, 255, 255, 0.15);
    }

    /* KARTU VIP KHUSUS */
    .glass-card-vip {
        background: linear-gradient(135deg, rgba(255, 215, 0, 0.08), rgba(15, 23, 42, 0.8));
        border: 1px solid rgba(255, 215, 0, 0.3);
        box-shadow: 0 10px 40px rgba(255, 215, 0, 0.1), inset 0 1px 0 rgba(255, 215, 0, 0.2);
    }
    .text-gold { color: #ffd700 !important; }
    .btn-outline-gold {
        border: 1px solid rgba(255, 215, 0, 0.5); color: #ffd700; background: rgba(255, 215, 0, 0.1); transition: all 0.3s;
    }
    .btn-outline-gold:hover {
        background: #ffd700; color: #000; box-shadow: 0 0 15px rgba(255, 215, 0, 0.4);
    }
    .btn-gold {
        background: linear-gradient(135deg, #ffd700, #d4af37); color: #000; font-weight: bold; border: none; padding: 12px 20px; border-radius: 12px; transition: all 0.3s;
    }
    .btn-gold:hover {
        box-shadow: 0 5px 15px rgba(255, 215, 0, 0.4); color: #000; transform: translateY(-2px);
    }

    .avatar-glow {
        width: 110px; height: 110px;
        border-radius: 50%;
        background: linear-gradient(135deg, #1e293b, #0f172a);
        display: flex; justify-content: center; align-items: center;
        margin: 0 auto 20px;
        border: 2px solid rgba(255, 255, 255, 0.1);
        box-shadow: 0 0 30px rgba(0, 242, 254, 0.2);
        position: relative;
        z-index: 2;
    }
    
    .avatar-image {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid transparent;
    }

    .avatar-glow::after {
        content: ''; position: absolute; top: -6px; left: -6px; right: -6px; bottom: -6px;
        border-radius: 50%; border: 2px dashed rgba(0, 242, 254, 0.4);
        animation: spin 10s linear infinite;
        z-index: -1;
    }
    @keyframes spin { 100% { transform: rotate(360deg); } }

    .form-control-glass {
        background: rgba(0, 0, 0, 0.3) !important;
        border: 1px solid rgba(255, 255, 255, 0.1) !important;
        color: #fff !important;
        border-radius: 12px;
        padding: 14px 18px;
        transition: all 0.3s ease;
    }
    .form-control-glass:focus {
        background: rgba(0, 0, 0, 0.5) !important;
        border-color: #00f2fe !important;
        box-shadow: 0 0 15px rgba(0, 242, 254, 0.2) !important;
    }
    .form-control-glass::placeholder { color: #64748b; }
    .form-control-glass[readonly] { background: rgba(0,0,0,0.15) !important; color: #94a3b8 !important; cursor: not-allowed; }

    .glass-alert {
        background: rgba(15, 23, 42, 0.8); backdrop-filter: blur(10px);
        border: 1px solid rgba(255,255,255,0.1); border-radius: 16px;
    }
    .glass-alert.alert-success { border-color: rgba(16, 185, 129, 0.4); color: #34d399; box-shadow: 0 10px 20px rgba(16, 185, 129, 0.1); }
    .glass-alert.alert-danger { border-color: rgba(239, 68, 68, 0.4); color: #fca5a5; box-shadow: 0 10px 20px rgba(239, 68, 68, 0.1); }
    .glass-alert.alert-info { border-color: rgba(14, 165, 233, 0.4); color: #7dd3fc; box-shadow: 0 10px 20px rgba(14, 165, 233, 0.1); }

    .btn-glow {
        background: linear-gradient(135deg, #e11d48, #be123c);
        color: white; border: none; border-radius: 14px; padding: 16px;
        font-weight: 800; letter-spacing: 1px; font-size: 1rem;
        transition: all 0.3s ease;
        box-shadow: 0 10px 20px rgba(225, 29, 72, 0.3);
    }
    .btn-glow:hover {
        transform: translateY(-3px);
        box-shadow: 0 15px 30px rgba(225, 29, 72, 0.5);
        color: white;
    }

    .pulse-dot {
        display: inline-block; width: 10px; height: 10px; background: #10b981;
        border-radius: 50%; box-shadow: 0 0 10px #10b981; margin-right: 8px;
        animation: pulse 1.5s infinite;
    }
    @keyframes pulse { 0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); } 70% { box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); } 100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); } }

    /* Animasi Masuk */
    .animate-slide-up {
        animation: slideUpFade 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        opacity: 0; transform: translateY(30px);
    }
    .delay-1 { animation-delay: 0.1s; }
    .delay-2 { animation-delay: 0.2s; }
    .delay-3 { animation-delay: 0.3s; }
    @keyframes slideUpFade { to { opacity: 1; transform: translateY(0); } }
</style>

<div class="main-wrapper position-relative">
    <div class="bg-glow-container">
        <div class="bg-glow-1"></div>
        <div class="bg-glow-2"></div>
    </div>

    <div class="mb-5 position-relative z-1 animate-slide-up">
        <h2 class="fw-bolder text-white mb-2" style="letter-spacing: -0.5px;"><i class="fa-solid fa-user-shield text-danger me-2"></i> Pengaturan Akun</h2>
        <p class="text-dim fs-6">Kelola informasi profil, email, dan perbarui kata sandi keamanan MazzBot Anda.</p>
    </div>

    <?php if($notif): ?>
        <div class="animate-slide-up position-relative z-1 mb-4"><?= $notif ?></div>
    <?php endif; ?>

    <div class="row g-4 position-relative z-1">
        <div class="col-lg-4 animate-slide-up delay-1">
            <div class="glass-card text-center position-relative overflow-hidden" style="padding: 40px 25px;">
                
                <div style="position: absolute; top: -50px; right: -50px; width: 180px; height: 180px; background: rgba(0, 242, 254, 0.15); filter: blur(50px); z-index: 0; pointer-events: none;"></div>
                <div style="position: absolute; bottom: -50px; left: -50px; width: 180px; height: 180px; background: rgba(220, 53, 69, 0.15); filter: blur(50px); z-index: 0; pointer-events: none;"></div>

                <div class="avatar-glow">
                    <?php if (!empty($avatar_url)): ?>
                        <img src="<?= htmlspecialchars($avatar_url) ?>" alt="Profil" class="avatar-image" onerror="this.style.display='none'; document.getElementById('fallback-avatar').style.display='block';">
                        <i class="fa-solid fa-user-astronaut text-white opacity-75" id="fallback-avatar" style="font-size: 3rem; display: none;"></i>
                    <?php else: ?>
                        <i class="fa-solid fa-user-astronaut text-white opacity-75" style="font-size: 3rem;"></i>
                    <?php endif; ?>
                </div>

                <h3 class="text-white fw-bolder mb-3 position-relative z-1" style="letter-spacing: 1px;"><?= htmlspecialchars($user_aktif) ?></h3>
                
                <div class="mb-4 d-flex justify-content-center gap-2 position-relative z-1">
                    <span class="badge" style="background: linear-gradient(135deg, #ef4444, #b91c1c); padding: 8px 16px; font-size: 0.75rem; letter-spacing: 1px;"><?= $role_user ?></span>
                    <span class="badge border border-warning text-warning" style="background: rgba(255, 215, 0, 0.1); padding: 8px 16px; font-size: 0.75rem; letter-spacing: 1px;"><i class="fa-solid fa-crown me-1"></i> LEVEL <?= $level_user ?></span>
                </div>
                
                <div class="text-start p-4 rounded-4 mt-4 position-relative z-1" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.05); box-shadow: inset 0 0 20px rgba(255,255,255,0.02);">
                    <div class="small text-dim mb-2 fw-semibold text-uppercase" style="letter-spacing: 1px;">Status Keanggotaan</div>
                    <div class="fw-bold text-white d-flex align-items-center fs-6">
                        <span class="pulse-dot"></span> Aktif & Terlindungi
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8 animate-slide-up delay-2">
            <div class="glass-card h-100">
                <div class="d-flex align-items-center mb-4 pb-3 border-bottom" style="border-color: rgba(255,255,255,0.08) !important;">
                    <div class="bg-warning bg-opacity-10 p-3 rounded-circle me-3 border border-warning border-opacity-25">
                        <i class="fa-solid fa-shield-halved text-warning fs-5"></i>
                    </div>
                    <div>
                        <h5 class="text-white fw-bold mb-0">Keamanan & Informasi Data</h5>
                        <div class="text-dim small">Pastikan email Anda aktif untuk keperluan pemulihan.</div>
                    </div>
                </div>
                
                <form action="" method="POST">
                    <div class="row mb-4 g-4">
                        <div class="col-md-6">
                            <label class="form-label text-dim small fw-bold text-uppercase" style="letter-spacing: 1px;">Username Login</label>
                            <input type="text" class="form-control form-control-glass" value="<?= htmlspecialchars($user_aktif) ?>" readonly>
                            <div class="form-text text-secondary mt-2" style="font-size: 0.75rem;"><i class="fa-solid fa-circle-info me-1"></i> ID Username bersifat permanen.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-dim small fw-bold text-uppercase" style="letter-spacing: 1px;">Alamat Email Valid</label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-secondary text-dim" style="border-radius: 12px 0 0 12px;"><i class="fa-solid fa-envelope"></i></span>
                                <input type="email" name="email" class="form-control form-control-glass border-start-0" style="border-radius: 0 12px 12px 0;" value="<?= htmlspecialchars($email_saat_ini) ?>" placeholder="Masukkan email aktif" required>
                            </div>
                        </div>
                    </div>

                    <div class="p-4 rounded-4 mb-4" style="background: rgba(255,255,255,0.02); border: 1px dashed rgba(255,255,255,0.1);">
                        <h6 class="text-white fw-bold mb-3"><i class="fa-solid fa-key text-danger me-2"></i> Perbarui Kata Sandi</h6>
                        <div class="mb-4">
                            <label class="form-label text-dim small">Password Saat Ini <span class="text-danger">*</span></label>
                            <input type="password" name="pass_lama" class="form-control form-control-glass" placeholder="Diperlukan untuk memvalidasi perubahan">
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label text-dim small">Password Baru</label>
                                <input type="password" name="pass_baru" class="form-control form-control-glass" placeholder="Minimal 6 karakter">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-dim small">Ulangi Password Baru</label>
                                <input type="password" name="pass_konfirm" class="form-control form-control-glass" placeholder="Ketik ulang password baru">
                            </div>
                        </div>
                        <div class="form-text mt-3 text-warning" style="font-size: 0.75rem;"><i class="fa-solid fa-triangle-exclamation me-1"></i> Biarkan kotak password kosong jika Anda hanya ingin mengubah Email.</div>
                    </div>

                    <button type="submit" name="simpan_akun" class="btn-glow w-100 mt-2">
                        SIMPAN PERUBAHAN PENGATURAN <i class="fa-solid fa-arrow-right ms-2"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <?php if ($level_user === 'VIP'): ?>
    <div class="row mt-4 position-relative z-1 animate-slide-up delay-3">
        <div class="col-12">
            <div class="glass-card glass-card-vip">
                <div class="d-flex align-items-center mb-4 pb-3 border-bottom" style="border-color: rgba(255,215,0,0.2) !important;">
                    <div class="bg-warning bg-opacity-25 p-3 rounded-circle me-3 border border-warning border-opacity-50">
                        <i class="fa-solid fa-code-merge text-gold fs-5"></i>
                    </div>
                    <div>
                        <h5 class="text-gold fw-bold mb-0">MazzBot VIP Integration Gateway</h5>
                        <div class="text-dim small text-white-50">Kredensial API & Webhook untuk menghubungkan sistem toko online Anda (Misal: MazzDQ Store).</div>
                    </div>
                </div>

                <div class="row g-4">
                    <div class="col-md-6">
                        <form action="" method="POST">
                            <label class="form-label text-dim small fw-bold text-uppercase text-gold" style="letter-spacing: 1px;">Kunci API (API Key)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-warning text-gold" style="border-radius: 12px 0 0 12px;"><i class="fa-solid fa-key"></i></span>
                                <input type="text" class="form-control form-control-glass border-warning border-start-0 fw-bold text-white" style="background: rgba(0,0,0,0.5) !important;" value="<?= htmlspecialchars($api_key) ?>" readonly>
                                <button type="submit" name="generate_api" class="btn btn-outline-gold" style="border-radius: 0 12px 12px 0;" onclick="return confirm('Yakin ingin mereset API Key? Koneksi toko lama Anda akan terputus hingga API Key baru dipasang.')">Generate</button>
                            </div>
                            <div class="form-text text-white-50 mt-2" style="font-size: 0.75rem;"><i class="fa-solid fa-lock me-1"></i> Masukkan kunci ini di file <code>checkout.php</code> MazzDQ Store Anda.</div>
                        </form>
                    </div>

                    <div class="col-md-6">
                        <form action="" method="POST">
                            <label class="form-label text-dim small fw-bold text-uppercase text-gold" style="letter-spacing: 1px;">URL Callback / Webhook</label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-warning text-gold" style="border-radius: 12px 0 0 12px;"><i class="fa-solid fa-globe"></i></span>
                                <input type="url" name="webhook_url" class="form-control form-control-glass border-warning border-start-0" value="<?= htmlspecialchars($webhook_url) ?>" placeholder="https://dqstore.xyz/callback_mazzbot.php" required>
                                <button type="submit" name="simpan_webhook" class="btn btn-gold" style="border-radius: 0 12px 12px 0;">Simpan</button>
                            </div>
                            <div class="form-text text-white-50 mt-2" style="font-size: 0.75rem;"><i class="fa-solid fa-satellite-dish me-1"></i> Sistem akan mengirimkan laporan <b>Lunas</b> ke URL ini.</div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>
    <?php endif; ?>

</div>

<?php include 'footer.php'; ?>