<?php
session_start();
require 'koneksi.php';

// Cek apakah sistem benar-benar sedang maintenance (hanya untuk keamanan ekstra)
$query_setting = mysqli_query($conn, "SELECT nilai FROM pengaturan_global WHERE kunci = 'mode_maintenance'");
$is_maintenance = false;
if ($query_setting && mysqli_num_rows($query_setting) > 0) {
    $setting = mysqli_fetch_assoc($query_setting);
    $is_maintenance = (strtoupper($setting['nilai']) === 'ON');
}

// Jika ternyata tidak maintenance, langsung lemparkan ke halaman depan
if (!$is_maintenance) {
    header("Location: index.php");
    exit();
}

$error = '';

// =========================================================================
// LOGIKA "PINTU BELAKANG" KHUSUS ADMIN (BYPASS)
// =========================================================================
if (isset($_POST['admin_login'])) {
    $username = $conn->real_escape_string($_POST['username']);
    $password = $_POST['password'];

    $query = $conn->query("SELECT * FROM pengguna WHERE username = '$username'");
    
    if ($query->num_rows > 0) {
        $row = $query->fetch_assoc();
        
        // Pastikan dia adalah admin
        if ($row['role'] === 'admin') {
            if (password_verify($password, $row['password'])) {
                $_SESSION['log_masuk'] = true;
                $_SESSION['username'] = $row['username'];
                $_SESSION['role'] = $row['role']; 
                $_SESSION['level'] = $row['level']; 
                
                $ip_user = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
                $conn->query("INSERT INTO log_aktivitas (username, aksi, detail, ip_address) VALUES ('$username', 'Login Bypass', 'Admin masuk menembus sistem maintenance', '$ip_user')");

                // Langsung arahkan ke dashboard admin
                header("Location: dashboard.php");
                exit;
            } else {
                $error = 'Kata sandi Admin salah!';
            }
        } else {
            $error = 'Akses Ditolak! Hanya Master Admin yang bisa membobol pintu ini.';
        }
    } else {
        $error = 'Username tidak ditemukan!';
    }
}
// =========================================================================
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Server Maintenance - MazzBot</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #040914; 
            color: #fff;
            height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .ambient-glow { position: absolute; width: 100%; height: 100%; z-index: -1; }
        .glow-1 { position: absolute; width: 500px; height: 500px; background: radial-gradient(circle, rgba(0, 242, 254, 0.15) 0%, transparent 70%); top: -100px; left: -100px; border-radius: 50%; filter: blur(60px); animation: float1 10s infinite alternate ease-in-out; }
        .glow-2 { position: absolute; width: 600px; height: 600px; background: radial-gradient(circle, rgba(79, 172, 254, 0.1) 0%, transparent 70%); bottom: -200px; right: -100px; border-radius: 50%; filter: blur(80px); animation: float2 12s infinite alternate ease-in-out; }
        
        @keyframes float1 { 0% { transform: translate(0, 0); } 100% { transform: translate(100px, 100px); } }
        @keyframes float2 { 0% { transform: translate(0, 0); } 100% { transform: translate(-100px, -100px); } }

        .maintenance-card {
            background: rgba(13, 20, 36, 0.6);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(0, 242, 254, 0.2);
            padding: 50px 40px;
            border-radius: 24px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5), inset 0 1px 0 rgba(255, 255, 255, 0.05);
            text-align: center;
            max-width: 500px;
            width: 90%;
            position: relative;
            z-index: 10;
        }

        .loader-container { position: relative; width: 120px; height: 120px; margin: 0 auto 30px; }
        .circle-1, .circle-2 { position: absolute; top: 0; left: 0; right: 0; bottom: 0; border-radius: 50%; border: 3px solid transparent; }
        .circle-1 { border-top-color: #00f2fe; border-bottom-color: #00f2fe; animation: spin 2s linear infinite; }
        .circle-2 { border-left-color: #4facfe; border-right-color: #4facfe; margin: 15px; animation: spin-reverse 1.5s linear infinite; }
        .icon-center { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); font-size: 2.2rem; color: #00f2fe; animation: pulse 2s infinite alternate; }

        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        @keyframes spin-reverse { 0% { transform: rotate(360deg); } 100% { transform: rotate(0deg); } }
        @keyframes pulse { 
            0% { transform: translate(-50%, -50%) scale(0.9); text-shadow: 0 0 10px rgba(0,242,254,0.2); } 
            100% { transform: translate(-50%, -50%) scale(1.1); text-shadow: 0 0 25px rgba(0,242,254,0.9); } 
        }

        .text-gradient { background: linear-gradient(to right, #00f2fe, #4facfe); -webkit-background-clip: text; -webkit-text-fill-color: transparent; font-weight: 800; margin-bottom: 15px; font-size: 2rem; }
        .desc-text { color: #94a3b8; line-height: 1.7; font-size: 1rem; margin-bottom: 0; }

        .status-badge { margin-top: 35px; display: inline-flex; align-items: center; padding: 8px 20px; background: rgba(0, 242, 254, 0.1); border-radius: 30px; border: 1px solid rgba(0, 242, 254, 0.3); font-size: 0.8rem; color: #00f2fe; font-weight: 700; letter-spacing: 1.5px; }
        .dot-blink { width: 8px; height: 8px; background-color: #00f2fe; border-radius: 50%; margin-right: 10px; box-shadow: 0 0 10px #00f2fe; animation: blink 1s infinite alternate; }
        @keyframes blink { 0% { opacity: 0.4; } 100% { opacity: 1; } }

        /* Form Rahasia Admin */
        .admin-login-box { margin-top: 30px; border-top: 1px dashed rgba(255,255,255,0.1); padding-top: 25px; text-align: left; }
        .admin-login-box .form-control { background: rgba(0,0,0,0.5); border: 1px solid rgba(0, 242, 254, 0.3); color: #fff; border-radius: 10px; }
        .admin-login-box .form-control:focus { box-shadow: 0 0 10px rgba(0, 242, 254, 0.2); border-color: #00f2fe; }
        .btn-bypass { background: linear-gradient(to right, #00f2fe, #4facfe); color: #000; font-weight: bold; border-radius: 10px; border: none; padding: 10px; }
    </style>
</head>
<body>
    <div class="ambient-glow">
        <div class="glow-1"></div>
        <div class="glow-2"></div>
    </div>

    <div class="maintenance-card">
        
        <?php if(!isset($_GET['admin_bypass'])): ?>
            <div class="loader-container">
                <div class="circle-1"></div>
                <div class="circle-2"></div>
                <i class="fa-solid fa-server icon-center"></i>
            </div>
            
            <h2 class="text-gradient">Sistem Sedang Diperbarui</h2>
            <p class="desc-text">MazzBot sedang melakukan proses <i>upgrade</i> server atau pemeliharaan sistem rutin. <br><br>Mohon kembali beberapa saat lagi. Aktivitas bot dan data target Anda tetap aman di dalam <i>database</i> kami.</p>
            
            <div class="status-badge">
                <div class="dot-blink"></div> MODE MAINTENANCE AKTIF
            </div>
            
            <a href="?admin_bypass=true" style="position:absolute; bottom:10px; right:15px; color:rgba(255,255,255,0.05); text-decoration:none;"><i class="fa-solid fa-lock"></i></a>

        <?php else: ?>
            <h4 class="text-white fw-bold mb-1"><i class="fa-solid fa-user-shield text-info me-2"></i> Admin Bypass</h4>
            <p class="text-secondary small mb-4">Masuk untuk menembus mode maintenance.</p>

            <?php if($error) : ?>
                <div class="alert py-2 text-center mb-4" style="font-size: 0.8rem; background: rgba(239, 68, 68, 0.15); color: #fecaca; border: 1px solid rgba(239, 68, 68, 0.4); border-radius: 10px;">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i> <?= $error ?>
                </div>
            <?php endif; ?>

            <div class="admin-login-box">
                <form action="" method="POST">
                    <div class="mb-3">
                        <label class="form-label text-info small fw-bold">USERNAME ADMIN</label>
                        <input type="text" name="username" class="form-control" required placeholder="Master Admin">
                    </div>
                    <div class="mb-4">
                        <label class="form-label text-info small fw-bold">KATA SANDI</label>
                        <input type="password" name="password" class="form-control" required placeholder="••••••••">
                    </div>
                    <button type="submit" name="admin_login" class="btn-bypass w-100">Buka Panel <i class="fa-solid fa-arrow-right-to-bracket ms-1"></i></button>
                </form>
            </div>
            
            <a href="sedang_perbaikan.php" class="d-block mt-4 text-secondary small text-decoration-none"><i class="fa-solid fa-arrow-left me-1"></i> Kembali</a>
        <?php endif; ?>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>