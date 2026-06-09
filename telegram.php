<?php 
session_start();
require 'koneksi.php';

if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }

include 'header.php'; 
include 'sidebar.php'; 

$user_aktif = $_SESSION['username'];
$notif = '';

// PROSES SIMPAN TOKEN & SET WEBHOOK
if (isset($_POST['simpan_token'])) {
    $token_input = trim($conn->real_escape_string($_POST['token']));

    $cek = $conn->query("SELECT id FROM token_api WHERE platform = 'telegram' AND pemilik = '$user_aktif'");

    if (empty($token_input)) {
        $conn->query("DELETE FROM token_api WHERE platform = 'telegram' AND pemilik = '$user_aktif'");
        $notif = "<div class='alert alert-warning fw-bold animasi-muncul'><i class='fa-solid fa-trash me-2'></i> Token berhasil dihapus.</div>";
    } else {
        if ($cek->num_rows > 0) {
            $sql = "UPDATE token_api SET api_key = '$token_input' WHERE platform = 'telegram' AND pemilik = '$user_aktif'";
        } else {
            $sql = "INSERT INTO token_api (pemilik, platform, api_key) VALUES ('$user_aktif', 'telegram', '$token_input')";
        }

        if ($conn->query($sql)) {
            // =======================================================
            // PERBAIKAN: AUTO-SET WEBHOOK KE DOMAIN BARU (MAZZBOT.XYZ)
            // =======================================================
            $webhook_url = "https://mazzbot.xyz/webhook_tg.php";
            $api_url = "https://api.telegram.org/bot{$token_input}/setWebhook?url={$webhook_url}";
            
            $ch = curl_init($api_url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
            $response = curl_exec($ch);
            curl_close($ch);
            // =======================================================

            $notif = "<div class='alert alert-success fw-bold shadow-sm animasi-muncul' style='background: rgba(16, 185, 129, 0.15); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.4); border-radius: 12px;'><i class='fa-solid fa-check-circle me-2'></i> Token Berhasil Disimpan & Webhook Diaktifkan!</div>";
        } else {
            $notif = "<div class='alert alert-danger fw-bold animasi-muncul'>Gagal menyimpan: " . $conn->error . "</div>";
        }
    }
}

// AMBIL DATA TOKEN UNTUK DITAMPILKAN DI INPUT
$tampil = $conn->query("SELECT api_key FROM token_api WHERE platform = 'telegram' AND pemilik = '$user_aktif'");
$data_token = ($tampil && $tampil->num_rows > 0) ? $tampil->fetch_assoc()['api_key'] : '';
?>

<style>
    @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes pulseGlowTG { 0% { box-shadow: 0 0 15px rgba(0, 168, 255, 0.3); } 50% { box-shadow: 0 0 35px rgba(0, 168, 255, 0.6); } 100% { box-shadow: 0 0 15px rgba(0, 168, 255, 0.3); } }
    
    .animasi-muncul { animation: fadeUp 0.6s ease-out forwards; }

    .glass-card-tg { 
        background: linear-gradient(145deg, rgba(15, 23, 42, 0.8), rgba(15, 23, 42, 0.5)); 
        backdrop-filter: blur(25px); border: 1px solid rgba(0, 168, 255, 0.15); 
        border-radius: 24px; padding: 30px; 
        box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4); 
        transition: 0.4s;
    }
    .glass-card-tg:hover { border-color: rgba(0, 168, 255, 0.4); box-shadow: 0 25px 60px rgba(0, 168, 255, 0.1); transform: translateY(-3px); }

    .input-tg { 
        background: rgba(0, 0, 0, 0.5) !important; border: 1px solid rgba(0, 168, 255, 0.2) !important; 
        color: #00E5FF !important; border-radius: 14px; padding: 16px 20px; 
        font-family: monospace; font-size: 1rem; transition: 0.3s;
    }
    .input-tg:focus { border-color: #00E5FF !important; box-shadow: inset 0 0 10px rgba(0,0,0,0.6), 0 0 20px rgba(0, 229, 255, 0.3) !important; background: rgba(0, 0, 0, 0.7) !important; outline: none; }

    .btn-tg { 
        background: linear-gradient(135deg, #00c6ff 0%, #0072ff 100%); 
        color: #fff; font-weight: 800; border: none; border-radius: 16px; 
        padding: 16px; transition: all 0.3s ease; letter-spacing: 1px; font-size: 1.05rem; 
        box-shadow: 0 10px 25px rgba(0, 198, 255, 0.4); position: relative; overflow: hidden;
        animation: pulseGlowTG 3s infinite;
    }
    .btn-tg::after { content: ''; position: absolute; top: -50%; left: -50%; width: 200%; height: 200%; background: rgba(255,255,255,0.15); transform: rotate(45deg); transition: 0.5s; opacity: 0; }
    .btn-tg:hover { transform: translateY(-4px); box-shadow: 0 15px 35px rgba(0, 198, 255, 0.6); color: #fff; }
    .btn-tg:hover::after { opacity: 1; left: 100%; }
</style>

<div class="main-wrapper">
    <div class="mb-4 d-flex align-items-center animasi-muncul">
        <div style="width: 60px; height: 60px; border-radius: 16px; background: linear-gradient(135deg, rgba(0,198,255,0.2), rgba(0,114,255,0.1)); border: 1px solid rgba(0,198,255,0.4); display: flex; align-items: center; justify-content: center; box-shadow: 0 0 20px rgba(0,198,255,0.2); margin-right: 15px;">
            <i class="fa-brands fa-telegram fa-2x text-cyan"></i>
        </div>
        <div>
            <h3 class="fw-bold text-white mb-1">Konfigurasi <span class="text-cyan">Bot Resmi</span></h3>
            <p class="text-dim small mb-0">Hubungkan API BotFather untuk menjalankan otomasi Telegram.</p>
        </div>
    </div>

    <div class="animasi-muncul" style="animation-delay: 0.1s;">
        <?= $notif ?>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="glass-card-tg animasi-muncul" style="animation-delay: 0.2s;">
                <div class="d-flex align-items-center mb-4 pb-3 border-bottom" style="border-color: rgba(255,255,255,0.05) !important;">
                    <div style="width: 45px; height: 45px; border-radius: 12px; background: rgba(0, 229, 255, 0.1); display: flex; align-items: center; justify-content: center; margin-right: 15px; border: 1px solid rgba(0, 229, 255, 0.2);">
                        <i class="fa-solid fa-robot text-cyan fs-5"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold text-white mb-0">Integrasi Sistem API</h6>
                        <p class="text-dim small mb-0">User Active: <span class="text-cyan fw-bold"><?= htmlspecialchars($user_aktif) ?></span></p>
                    </div>
                </div>

                <form action="" method="POST">
                    <div class="mb-5">
                        <label class="form-label text-cyan small fw-bold mb-2" style="letter-spacing: 1px;">TOKEN HTTP API (DARI BOTFATHER)</label>
                        <input type="text" name="token" class="form-control input-tg text-center" 
                               placeholder="Contoh: 123456789:ABCDefghIJKLmnopQRSTuvwxyz" 
                               value="<?= htmlspecialchars($data_token) ?>" required>
                        <div class="form-text text-dim mt-3" style="font-size: 0.8rem;">
                            <i class="fa-solid fa-shield-halved text-cyan me-1"></i> Token Anda dienkripsi dan sistem akan mengatur <b>Webhook otomatis</b> ke server saat disimpan.
                        </div>
                    </div>
                    
                    <button type="submit" name="simpan_token" class="btn btn-tg w-100 py-3" onclick="this.innerHTML='<i class=\'fa-solid fa-circle-notch fa-spin me-2\'></i> MENGHUBUNGKAN SERVER...'; this.style.animation='none';">
                        <i class="fa-solid fa-link me-2"></i> SIMPAN & SINKRONISASI WEBHOOK
                    </button>
                </form>
            </div>
        </div>
        
        <div class="col-lg-5">
            <div class="glass-card-tg h-100 animasi-muncul" style="animation-delay: 0.3s; background: rgba(15, 23, 42, 0.4); border: 1px dashed rgba(0, 168, 255, 0.3);">
                <div class="d-flex align-items-center mb-3 text-cyan">
                    <i class="fa-solid fa-circle-info fa-lg me-2"></i>
                    <h6 class="fw-bold mb-0 text-white">Panduan Tautkan Bot</h6>
                </div>
                <div class="text-dim small" style="line-height: 1.8;">
                    <ol class="ps-3 mb-0">
                        <li class="mb-2">Buka aplikasi Telegram, cari <strong>@BotFather</strong>.</li>
                        <li class="mb-2">Ketik perintah <code class="bg-dark px-2 py-1 rounded text-cyan border border-info">/newbot</code> dan ikuti langkah pembuatan nama.</li>
                        <li class="mb-2">Anda akan diberikan barisan teks panjang bernama <strong>HTTP API Token</strong>.</li>
                        <li class="mb-2">Salin token tersebut dan tempelkan (Paste) di kotak sebelah kiri.</li>
                        <li class="mb-2 text-warning fw-bold">PENTING: Masukkan Bot Anda ke Grup/Channel target dan jadikan sebagai ADMIN agar Bot memiliki izin mengirim pesan.</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>