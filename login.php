<?php
session_start();
require 'koneksi.php';

// =========================================================================
// PENJAGA PINTU MAINTENANCE (VERSI KEY-VALUE)
// =========================================================================
require_once 'koneksi.php'; 

$query_setting = mysqli_query($conn, "SELECT nilai FROM pengaturan_global WHERE kunci = 'mode_maintenance'");
if ($query_setting && mysqli_num_rows($query_setting) > 0) {
    $setting = mysqli_fetch_assoc($query_setting);
    
    $is_maintenance = (strtoupper($setting['nilai']) === 'ON');
    $is_admin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');
    
    if ($is_maintenance && !$is_admin) {
        header("Location: sedang_perbaikan.php");
        exit();
    }
}
// =========================================================================

require_once 'vendor/autoload.php';

if (isset($_SESSION['log_masuk'])) {
    header("Location: index.php");
    exit;
}

$error = '';

$clientID = '333044342520-8rmgu7hao6fl75c3a9v815ng9ip8bma9.apps.googleusercontent.com';
$clientSecret = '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';
// MIMIN BANTU UPDATE KE DOMAIN BARU YA BANG BIAR GAK ERROR
$redirectUri = 'https://mazzbot.xyz/login.php';

$client = new Google_Client();
$client->setClientId($clientID);
$client->setClientSecret($clientSecret);
$client->setRedirectUri($redirectUri);
$client->addScope("email");
$client->addScope("profile");

// ==============================================================
// PROSES JIKA ADA BALASAN (CALLBACK) DARI GOOGLE
// ==============================================================
if (isset($_GET['code'])) {
    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
    
    if (!isset($token['error'])) {
        $client->setAccessToken($token['access_token']);
        $google_oauth = new Google_Service_Oauth2($client);
        $google_account_info = $google_oauth->userinfo->get();
        
        $g_email = $conn->real_escape_string($google_account_info->email);
        $g_name = $conn->real_escape_string($google_account_info->name);
        $g_picture = $google_account_info->picture; 
        
        $cek_email = $conn->query("SELECT * FROM pengguna WHERE email = '$g_email'");
        
        if ($cek_email->num_rows > 0) {
            $row = $cek_email->fetch_assoc();
            $ip_user = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';

            // --- AWAL FITUR MULTI WHITELIST IP ---
            $izin_login = true;
            
            // 🚀 BYPASS VVIP KHUSUS AKUN TESTER SHOPEE
            if ($row['username'] === 'testerShopee') {
                $izin_login = true; // Langsung lolos tanpa cek IP
            } 
            else if ($row['role'] !== 'admin') { 
                if (!empty($row['whitelist_ip'])) {
                    // PERBAIKAN: Pisahkan berdasarkan koma, spasi, atau baris baru (Enter)
                    $allowed_ips = array_filter(array_map('trim', preg_split('/[\s,]+/', $row['whitelist_ip'])));
                    if (!in_array($ip_user, $allowed_ips)) {
                        $izin_login = false;
                        $error = "Akses Ditolak! IP Perangkat Anda ($ip_user) tidak terdaftar. Hubungi Admin.";
                    }
                }
            }
            // --- AKHIR FITUR MULTI WHITELIST IP ---

            if ($izin_login) {
                $_SESSION['log_masuk'] = true;
                $_SESSION['username'] = $row['username'];
                $_SESSION['role'] = $row['role']; 
                $_SESSION['level'] = $row['level']; 
                $_SESSION['avatar'] = $g_picture; 
                
                $uname_log = $row['username'];
                $conn->query("INSERT INTO log_aktivitas (username, aksi, detail, ip_address) VALUES ('$uname_log', 'Login Google', 'Member berhasil login menggunakan SSO Google', '$ip_user')");
                
                header("Location: dashboard.php");
                exit;
            }

        } else {
            $base_username = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', explode('@', $g_email)[0]));
            $new_username = $base_username;
            
            $cek_uname = $conn->query("SELECT id FROM pengguna WHERE username = '$new_username'");
            if ($cek_uname->num_rows > 0) {
                $new_username = $base_username . rand(100, 9999);
            }
            
            $random_password = password_hash(bin2hex(random_bytes(10)), PASSWORD_DEFAULT);
            $ip_user = $_SERVER['REMOTE_ADDR'] ?? 'Unknown'; 
            
            // PERBAIKAN: Diisi NULL agar IP kosong dan dijegat saat masuk panel
            $sql = "INSERT INTO pengguna (username, email, password, role, level, whitelist_ip) VALUES ('$new_username', '$g_email', '$random_password', 'user', 'free', NULL)";
            
            if ($conn->query($sql)) {
                $_SESSION['log_masuk'] = true;
                $_SESSION['username'] = $new_username;
                $_SESSION['role'] = 'user';
                $_SESSION['level'] = 'free';
                $_SESSION['avatar'] = $g_picture; 
                
                $conn->query("INSERT INTO log_aktivitas (username, aksi, detail, ip_address) VALUES ('$new_username', 'Register Google', 'Pendaftaran otomatis dan login perdana via Google', '$ip_user')");

                header("Location: index.php");
                exit;
            } else {
                $error = 'Gagal membuat akun otomatis. Hubungi Admin.';
            }
        }
    } else {
        $error = 'Autentikasi Google gagal atau dibatalkan.';
    }
}

// ==============================================================
// PROSES LOGIN MANUAL (USERNAME & PASSWORD)
// ==============================================================
if (isset($_POST['submit'])) {
    $username = $conn->real_escape_string($_POST['username']);
    $password = $_POST['password'];

    $query = $conn->query("SELECT * FROM pengguna WHERE username = '$username'");
    
    if ($query->num_rows > 0) {
        $row = $query->fetch_assoc();
        
        if (password_verify($password, $row['password'])) {
            $ip_user = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';

            // --- AWAL FITUR MULTI WHITELIST IP ---
            $izin_login = true;
            
            // 🚀 BYPASS VVIP KHUSUS AKUN TESTER SHOPEE
            if ($row['username'] === 'testerShopee') {
                $izin_login = true; // Langsung lolos tanpa cek IP
            } 
            else if ($row['role'] !== 'admin') { 
                if (!empty($row['whitelist_ip'])) {
                    // PERBAIKAN: Pisahkan berdasarkan koma, spasi, atau baris baru (Enter)
                    $allowed_ips = array_filter(array_map('trim', preg_split('/[\s,]+/', $row['whitelist_ip'])));
                    if (!in_array($ip_user, $allowed_ips)) {
                        $izin_login = false;
                        $error = "Akses Ditolak! IP Perangkat Anda ($ip_user) tidak dikenali oleh sistem.";
                    }
                }
            }
            // --- AKHIR FITUR MULTI WHITELIST IP ---

            if ($izin_login) {
                $_SESSION['log_masuk'] = true;
                $_SESSION['username'] = $row['username'];
                $_SESSION['role'] = $row['role']; 
                $_SESSION['level'] = $row['level']; 
                
                $uname_log = $row['username'];
                $conn->query("INSERT INTO log_aktivitas (username, aksi, detail, ip_address) VALUES ('$uname_log', 'Login Manual', 'Member berhasil login dengan username & password', '$ip_user')");

                header("Location: index.php");
                exit;
            }

        } else {
            $error = 'Kata sandi yang Anda masukkan salah!';
        }
    } else {
        $error = 'Username tidak ditemukan!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - MazzBot</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; margin: 0; height: 100vh; display: flex; align-items: center; justify-content: center; background-color: #040914; overflow: hidden; color: #fff; }
        .ambient-glow { position: absolute; width: 100%; height: 100%; z-index: -1; overflow: hidden; background: #040914; }
        
        .glow-1 { position: absolute; width: 600px; height: 600px; background: radial-gradient(circle, rgba(0, 242, 254, 0.15) 0%, transparent 70%); top: -100px; left: -100px; border-radius: 50%; filter: blur(60px); animation: float1 15s infinite alternate ease-in-out; }
        .glow-2 { position: absolute; width: 800px; height: 800px; background: radial-gradient(circle, rgba(79, 172, 254, 0.15) 0%, transparent 70%); bottom: -200px; right: -100px; border-radius: 50%; filter: blur(80px); animation: float2 20s infinite alternate ease-in-out; }
        
        /* Animasi Partikel Melayang (Biar Hidup) */
        .particle { position: absolute; border-radius: 50%; filter: blur(2px); animation: floatUp 15s infinite linear; opacity: 0; }
        @keyframes floatUp { 0% { transform: translateY(100vh) scale(0.5); opacity: 0; } 20% { opacity: 0.6; } 80% { opacity: 0.6; } 100% { transform: translateY(-100px) scale(1.2); opacity: 0; } }
        
        @keyframes float1 { 0% { transform: translate(0, 0) scale(1); } 100% { transform: translate(150px, 100px) scale(1.2); } }
        @keyframes float2 { 0% { transform: translate(0, 0) scale(1); } 100% { transform: translate(-150px, -150px) scale(1.1); } }
        
        .auth-card { background: rgba(13, 20, 36, 0.65); backdrop-filter: blur(24px); -webkit-backdrop-filter: blur(24px); border: 1px solid rgba(255, 255, 255, 0.08); padding: 45px 40px; border-radius: 24px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5), inset 0 1px 0 rgba(255, 255, 255, 0.05); width: 100%; max-width: 420px; z-index: 10; position: relative; transition: 0.4s; }
        .auth-card:hover { border-color: rgba(0, 242, 254, 0.3); box-shadow: 0 30px 60px rgba(0, 0, 0, 0.6), 0 0 40px rgba(0, 242, 254, 0.1); }
        
        .logo-container { width: 80px; height: 80px; border-radius: 50%; overflow: hidden; margin: 0 auto 15px; border: 2px solid rgba(0, 242, 254, 0.5); box-shadow: 0 0 20px rgba(0, 242, 254, 0.3); transition: 0.5s;}
        .auth-card:hover .logo-container { transform: scale(1.05) rotate(5deg); box-shadow: 0 0 30px rgba(0, 242, 254, 0.6); }
        .logo-container img { width: 100%; height: 100%; object-fit: cover; }
        
        .form-label { color: #94a3b8 !important; font-weight: 700; font-size: 0.75rem; letter-spacing: 1px; margin-bottom: 8px; }
        .text-desc { color: #94a3b8; } 
        
        .input-group-text { background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); border-right: none; color: #00f2fe; transition: 0.3s;}
        .form-control { background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); border-left: none; color: #fff; padding: 12px 15px; font-size: 0.9rem; transition: 0.3s;}
        .form-control::placeholder { color: #475569; font-weight: 400; }
        .form-control:focus { background: rgba(0,0,0,0.5); border-color: #00f2fe; box-shadow: none; color: #fff; }
        .input-group:focus-within .input-group-text, .input-group:focus-within .form-control { border-color: #00f2fe; box-shadow: inset 0 1px 1px rgba(0,0,0,0.075), 0 0 10px rgba(0, 242, 254, 0.2); }
        
        /* Tombol Pulse Glow */
        .btn-cyan { background: linear-gradient(135deg, #00f2fe 0%, #4facfe 100%); color: #000; font-weight: 800; border: none; padding: 14px; border-radius: 12px; transition: 0.3s; letter-spacing: 1px; text-transform: uppercase; animation: pulseBtn 2s infinite; position: relative; }
        .btn-cyan:hover { transform: translateY(-3px); color: #000; }
        @keyframes pulseBtn { 0% { box-shadow: 0 0 0 0 rgba(0, 242, 254, 0.6); } 70% { box-shadow: 0 0 0 15px rgba(0, 242, 254, 0); } 100% { box-shadow: 0 0 0 0 rgba(0, 242, 254, 0); } }
        
        .auth-link { color: #00f2fe; text-decoration: none; font-weight: 600; transition: 0.3s; }
        .auth-link:hover { color: #fff; text-shadow: 0 0 10px rgba(0, 242, 254, 0.8); }
        
        .btn-google { background: rgba(255, 255, 255, 0.03); color: #fff; font-weight: 700; border: 1px solid rgba(255, 255, 255, 0.1); padding: 12px; border-radius: 12px; transition: 0.3s; display: flex; align-items: center; justify-content: center; text-decoration: none; }
        .btn-google:hover { background: rgba(255, 255, 255, 0.1); border-color: rgba(0, 242, 254, 0.5); color: #fff; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.3); }
        .btn-google img { width: 22px; margin-right: 12px; }
        
        .btn-back { position: absolute; top: 15px; left: 15px; color: #94a3b8; text-decoration: none; font-size: 0.85rem; font-weight: 600; transition: 0.3s; background: rgba(255,255,255,0.03); padding: 8px 15px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.08); z-index: 20;}
        .btn-back:hover { color: #00f2fe; background: rgba(255,255,255,0.1); border-color: #00f2fe; }
        
        .text-gradient { background: linear-gradient(to right, #00f2fe, #4facfe); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
    </style>
</head>
<body>
    <div class="ambient-glow">
        <div class="glow-1"></div>
        <div class="glow-2"></div>
        <div class="particle" style="width: 8px; height: 8px; background: #00f2fe; left: 20%; animation-duration: 12s; animation-delay: 1s;"></div>
        <div class="particle" style="width: 12px; height: 12px; background: #4facfe; left: 80%; animation-duration: 18s; animation-delay: 3s;"></div>
        <div class="particle" style="width: 6px; height: 6px; background: #f59e0b; left: 50%; animation-duration: 10s; animation-delay: 0s;"></div>
        <div class="particle" style="width: 10px; height: 10px; background: #00f2fe; left: 35%; animation-duration: 15s; animation-delay: 5s;"></div>
    </div>

    <div class="auth-card" data-aos="zoom-in-up" data-aos-duration="800">
        <a href="index.php" class="btn-back">
            <i class="fa-solid fa-arrow-left me-1"></i> Beranda
        </a>

        <div class="text-center mb-4 mt-3" data-aos="fade-down" data-aos-delay="200" data-aos-duration="800">
            <div class="logo-container">
                <img src="https://dqstore20.wordpress.com/wp-content/uploads/2026/04/f6b00655-f303-44b4-b562-589679295851.jpg" alt="MazzBot Logo">
            </div>
            <h3 class="fw-bold mb-1" style="color: #fff; letter-spacing: 1px;">MAZZ<span class="text-gradient">BOT</span></h3>
            <p class="text-desc small fw-semibold" style="letter-spacing: 1px;">Command Center</p>
        </div>
        
        <?php if($error) : ?>
            <div class="alert py-2 text-center mb-4" style="font-size: 0.8rem; background: rgba(239, 68, 68, 0.15); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.4); border-radius: 10px;" data-aos="shake">
                <i class="fa-solid fa-triangle-exclamation me-1"></i> <?= $error ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" data-aos="fade-up" data-aos-delay="400" data-aos-duration="800">
            <div class="mb-3">
                <label class="form-label">USERNAME</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                    <input type="text" name="username" class="form-control" required placeholder="Ketik username Anda...">
                </div>
            </div>
            
            <div class="mb-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label class="form-label mb-0">KATA SANDI</label>
                    <a href="lupa_sandi.php" class="auth-link" style="font-size: 0.75rem;">Lupa Sandi?</a>
                </div>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
                    <input type="password" name="password" class="form-control" required placeholder="••••••••">
                </div>
            </div>

            <button type="submit" name="submit" class="btn-cyan w-100 mb-3">MASUK SISTEM</button>
            
            <div class="d-flex align-items-center mb-3">
                <hr class="flex-grow-1" style="border-color: rgba(255,255,255,0.1);">
                <span class="mx-3 text-desc small fw-bold">ATAU</span>
                <hr class="flex-grow-1" style="border-color: rgba(255,255,255,0.1);">
            </div>
            
            <a href="<?= $client->createAuthUrl() ?>" class="btn-google mb-4">
                <img src="https://www.svgrepo.com/show/475656/google-color.svg" alt="Google">
                MASUK DENGAN GOOGLE
            </a>
            
            <div class="text-center text-desc small fw-medium">
                Belum punya akses? <a href="daftar.php" class="auth-link">Daftar Akun Baru</a>
            </div>
        </form>
    </div>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init({
            once: true, // Animasi hanya jalan sekali
            easing: 'ease-out-cubic' // Transisi halus
        });
    </script>
</body>
</html>