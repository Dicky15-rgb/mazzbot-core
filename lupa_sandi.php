<?php
session_start();
require 'koneksi.php';

// Memanggil Mesin PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

$message = '';
$tahap = isset($_SESSION['otp_reset']) ? 2 : 1; // Penentu Tampilan Form

// TAHAP 1: Minta OTP
if (isset($_POST['minta_otp'])) {
    $username = $conn->real_escape_string($_POST['username']);
    $email = $conn->real_escape_string($_POST['email']);

    $cek = $conn->query("SELECT id FROM pengguna WHERE username='$username' AND email='$email'");
    
    if ($cek->num_rows > 0) {
        $otp = rand(100000, 999999);
        $_SESSION['otp_reset'] = $otp;
        $_SESSION['reset_user'] = $username;
        $_SESSION['reset_email'] = $email;

        // Proses Kirim Email OTP
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'andikadiki700@gmail.com'; 
            $mail->Password   = 'tlokwggxgtektzjm'; // Sandi Aplikasi
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port       = 465;

            $mail->setFrom('andikadiki700@gmail.com', 'MazzBot Security');
            $mail->addAddress($email);

            $mail->isHTML(true);
            $mail->Subject = 'Kode OTP Reset Sandi MazzBot';
            $mail->Body    = "<div style='font-family:sans-serif; padding:20px;'><h2>Halo $username!</h2><p>Kami menerima permintaan reset kata sandi untuk akun Anda.</p><p>Berikut adalah 6-Digit Kode OTP Anda:</p><h1 style='background:#f59e0b; color:#000; padding:10px; display:inline-block; border-radius:5px;'>$otp</h1><p>Kode ini bersifat rahasia. Jangan berikan kepada siapa pun.</p></div>";

            $mail->send();
            $message = '<div class="alert alert-success py-2" style="font-size:0.8rem; background: rgba(16, 185, 129, 0.15); color: #a7f3d0; border: 1px solid rgba(16, 185, 129, 0.4);"><i class="fa-solid fa-check-circle me-1"></i> OTP berhasil dikirim ke email Anda!</div>';
            $tahap = 2; // Lanjut ke form input OTP
        } catch (Exception $e) {
            $message = '<div class="alert alert-danger py-2" style="font-size:0.8rem; background: rgba(239, 68, 68, 0.15); color: #fecaca; border: 1px solid rgba(239, 68, 68, 0.4);"><i class="fa-solid fa-triangle-exclamation me-1"></i> Gagal mengirim email OTP. Hubungi Admin.</div>';
        }
    } else {
        $message = '<div class="alert alert-danger py-2" style="font-size:0.8rem; background: rgba(239, 68, 68, 0.15); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.4);"><i class="fa-solid fa-triangle-exclamation me-1"></i> Username atau Email tidak cocok.</div>';
    }
} 
// TAHAP 2: Verifikasi OTP dan Reset
elseif (isset($_POST['reset_sandi'])) {
    $otp_input = trim($_POST['otp']);
    $new_password = $_POST['new_password'];
    $username = $_SESSION['reset_user'];

    if ($otp_input == $_SESSION['otp_reset']) {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $conn->query("UPDATE pengguna SET password='$hashed_password' WHERE username='$username'");
        $message = '<div class="alert alert-success py-2" style="font-size:0.8rem; background: rgba(16, 185, 129, 0.15); color: #a7f3d0; border: 1px solid rgba(16, 185, 129, 0.4);"><i class="fa-solid fa-check-circle me-1"></i> Sandi berhasil direset! <a href="login.php" class="fw-bold text-decoration-underline" style="color:#fff;">Log Masuk</a></div>';
        
        // Bersihkan Sesi
        unset($_SESSION['otp_reset']); unset($_SESSION['reset_user']); unset($_SESSION['reset_email']);
        $tahap = 1;
    } else {
        $message = '<div class="alert alert-danger py-2" style="font-size:0.8rem; background: rgba(239, 68, 68, 0.15); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.4);"><i class="fa-solid fa-triangle-exclamation me-1"></i> Kode OTP Salah! Coba lagi.</div>';
        $tahap = 2;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Sandi - MazzBot</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

    <style>
        :root {
            --bg-base: #040914; 
            --accent-warning: #f59e0b; /* Warna Orange Khusus Halaman Ini */
            --accent-warning-dark: #d97706;
            --text-main: #f8fafc;
            --text-dim: #94a3b8;
        }

        body { font-family: 'Plus Jakarta Sans', sans-serif; margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background-color: var(--bg-base); color: var(--text-main); overflow-x: hidden; padding: 20px 0; }
        
        .ambient-glow { position: fixed; width: 100%; height: 100%; z-index: -1; overflow: hidden; background: var(--bg-base); top:0; left:0;}
        .glow-1 { position: absolute; width: 600px; height: 600px; background: radial-gradient(circle, rgba(245, 158, 11, 0.15) 0%, transparent 70%); top: -100px; left: -100px; border-radius: 50%; filter: blur(60px); animation: float1 15s infinite alternate ease-in-out; }
        .glow-2 { position: absolute; width: 800px; height: 800px; background: radial-gradient(circle, rgba(239, 68, 68, 0.1) 0%, transparent 70%); bottom: -200px; right: -100px; border-radius: 50%; filter: blur(80px); animation: float2 20s infinite alternate ease-in-out; }
        
        /* Animasi Partikel Melayang (Bernuansa Api/Orange) */
        .particle { position: absolute; border-radius: 50%; filter: blur(2px); animation: floatUp 15s infinite linear; opacity: 0; }
        @keyframes floatUp { 0% { transform: translateY(100vh) scale(0.5); opacity: 0; } 20% { opacity: 0.6; } 80% { opacity: 0.6; } 100% { transform: translateY(-100px) scale(1.2); opacity: 0; } }
        @keyframes float1 { 0% { transform: translate(0, 0) scale(1); } 100% { transform: translate(150px, 100px) scale(1.2); } }
        @keyframes float2 { 0% { transform: translate(0, 0) scale(1); } 100% { transform: translate(-150px, -150px) scale(1.1); } }
        
        .auth-card { background: rgba(13, 20, 36, 0.65); backdrop-filter: blur(24px); -webkit-backdrop-filter: blur(24px); border: 1px solid rgba(255, 255, 255, 0.08); padding: 45px 40px; border-radius: 24px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5), inset 0 1px 0 rgba(255, 255, 255, 0.05); width: 100%; max-width: 420px; z-index: 10; position: relative; transition: 0.4s; margin: auto;}
        .auth-card:hover { border-color: rgba(245, 158, 11, 0.3); box-shadow: 0 30px 60px rgba(0, 0, 0, 0.6), 0 0 40px rgba(245, 158, 11, 0.1); }
        
        .logo-container { width: 70px; height: 70px; border-radius: 50%; overflow: hidden; margin: 0 auto 15px; border: 2px solid rgba(245, 158, 11, 0.5); box-shadow: 0 0 20px rgba(245, 158, 11, 0.3); filter: grayscale(50%) sepia(50%) hue-rotate(10deg); transition: 0.5s;}
        .auth-card:hover .logo-container { transform: scale(1.05) rotate(5deg); box-shadow: 0 0 30px rgba(245, 158, 11, 0.6); }
        .logo-container img { width: 100%; height: 100%; object-fit: cover; }
        
        .form-label { color: var(--text-dim) !important; font-weight: 700; font-size: 0.75rem; letter-spacing: 1px; margin-bottom: 8px; }
        .text-desc { color: var(--text-dim); }
        
        .input-group-text { background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); border-right: none; color: var(--accent-warning); transition: 0.3s;}
        .form-control { background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); border-left: none; color: #fff; padding: 12px 15px; font-size: 0.9rem; transition: 0.3s;}
        .form-control::placeholder { color: #475569; font-weight: 400; }
        .form-control:focus { background: rgba(0,0,0,0.5); border-color: var(--accent-warning); box-shadow: none; color: #fff; }
        .input-group:focus-within .input-group-text, .input-group:focus-within .form-control { border-color: var(--accent-warning); box-shadow: inset 0 1px 1px rgba(0,0,0,0.075), 0 0 10px rgba(245, 158, 11, 0.2); }
        
        /* Tombol Pulse Glow Orange */
        .btn-warning-custom { background: linear-gradient(135deg, var(--accent-warning) 0%, var(--accent-warning-dark) 100%); color: #000; font-weight: 800; border: none; padding: 14px; border-radius: 12px; transition: 0.3s; letter-spacing: 1px; text-transform: uppercase; animation: pulseBtnWarn 2s infinite; position: relative; width: 100%;}
        .btn-warning-custom:hover { transform: translateY(-3px); color: #000; }
        @keyframes pulseBtnWarn { 0% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.6); } 70% { box-shadow: 0 0 0 15px rgba(245, 158, 11, 0); } 100% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); } }

        .auth-link { color: var(--accent-warning); text-decoration: none; font-weight: 600; transition: 0.3s; }
        .auth-link:hover { color: #fff; text-shadow: 0 0 10px rgba(245, 158, 11, 0.8); }
        
        .btn-back { position: absolute; top: 15px; left: 15px; color: var(--text-dim); text-decoration: none; font-size: 0.85rem; font-weight: 600; transition: 0.3s; background: rgba(255,255,255,0.03); padding: 8px 15px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.08); z-index: 20;}
        .btn-back:hover { color: var(--accent-warning); background: rgba(255,255,255,0.1); border-color: var(--accent-warning); }
    </style>
</head>
<body>
    <div class="ambient-glow">
        <div class="glow-1"></div>
        <div class="glow-2"></div>
        <div class="particle" style="width: 8px; height: 8px; background: #f59e0b; left: 20%; animation-duration: 12s; animation-delay: 1s;"></div>
        <div class="particle" style="width: 12px; height: 12px; background: #ef4444; left: 80%; animation-duration: 18s; animation-delay: 3s;"></div>
        <div class="particle" style="width: 6px; height: 6px; background: #fbbf24; left: 50%; animation-duration: 10s; animation-delay: 0s;"></div>
        <div class="particle" style="width: 10px; height: 10px; background: #f59e0b; left: 35%; animation-duration: 15s; animation-delay: 5s;"></div>
    </div>

    <div class="auth-card" data-aos="zoom-in-up" data-aos-duration="800">
        <a href="login.php" class="btn-back">
            <i class="fa-solid fa-arrow-left me-1"></i> Kembali
        </a>

        <div class="text-center mb-4 mt-3" data-aos="fade-down" data-aos-delay="200" data-aos-duration="800">
            <div class="logo-container">
                <img src="https://dqstore20.wordpress.com/wp-content/uploads/2026/04/f6b00655-f303-44b4-b562-589679295851.jpg" alt="MazzBot Logo">
            </div>
            <h4 class="fw-bold mb-1" style="color: var(--accent-warning); letter-spacing: 1px;">Reset Kata Sandi</h4>
            <p class="text-desc small fw-medium">Verifikasi identitas Anda.</p>
        </div>
        
        <?php if($message): ?>
            <div data-aos="shake" data-aos-delay="100">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <?php if($tahap == 1): ?>
        <form action="" method="POST" data-aos="fade-up" data-aos-delay="400" data-aos-duration="800">
            <div class="mb-3">
                <label class="form-label">USERNAME</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                    <input type="text" name="username" class="form-control" required placeholder="Ketik username Anda...">
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label">EMAIL TERDAFTAR</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-envelope"></i></span>
                    <input type="email" name="email" class="form-control" required placeholder="email@anda.com">
                </div>
            </div>
            <button type="submit" name="minta_otp" class="btn-warning-custom mb-4">KIRIM KODE OTP</button>
            
            <div class="text-center text-desc small fw-medium">
                Ingat sandi Anda? <a href="login.php" class="auth-link">Login Sekarang</a>
            </div>
        </form>

        <?php else: ?>
        <form action="" method="POST" data-aos="zoom-in" data-aos-duration="800">
            <div class="mb-4 text-center" style="background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.3); border-radius: 12px; padding: 15px; color: var(--accent-warning); font-size:0.85rem;">
                <i class="fa-solid fa-paper-plane me-1 mb-2 fs-4"></i><br> 
                OTP 6-Digit telah dikirim ke email:<br>
                <b class="text-white"><?= htmlspecialchars($_SESSION['reset_email']) ?></b>
            </div>
            <div class="mb-3">
                <label class="form-label">KODE OTP</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-hashtag"></i></span>
                    <input type="text" name="otp" class="form-control" required placeholder="123456" maxlength="6" style="letter-spacing: 10px; font-weight: 800; font-size: 1.2rem; text-align: center; color: #fff;">
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label">KATA SANDI BARU</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-key"></i></span>
                    <input type="password" name="new_password" class="form-control" required placeholder="••••••••">
                </div>
            </div>
            <button type="submit" name="reset_sandi" class="btn-warning-custom mb-4">SIMPAN SANDI BARU</button>
            
            <div class="text-center text-desc small fw-medium">
                Ingat sandi Anda? <a href="login.php" class="auth-link">Kembali Login</a>
            </div>
        </form>
        <?php endif; ?>
        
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