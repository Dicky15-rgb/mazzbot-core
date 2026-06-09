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
$tahap_daftar = isset($_SESSION['temp_daftar']) ? 2 : 1;

// TAHAP 1: Validasi Data dan Kirim OTP
if (isset($_POST['req_register'])) {
    $username = $conn->real_escape_string($_POST['username']);
    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password'];
    $konfirmasi = $_POST['konfirmasi'];

    $cek_user = $conn->query("SELECT * FROM pengguna WHERE username='$username' OR email='$email'");
    
    if ($cek_user->num_rows > 0) {
        $message = '<div class="alert alert-danger py-2" style="font-size:0.8rem; background: rgba(239, 68, 68, 0.15); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.4);"><i class="fa-solid fa-triangle-exclamation me-1"></i> Username atau Email sudah terdaftar!</div>';
    } elseif ($password != $konfirmasi) {
        $message = '<div class="alert alert-warning py-2" style="font-size:0.8rem; background: rgba(245, 158, 11, 0.15); color: #fde68a; border: 1px solid rgba(245, 158, 11, 0.4);"><i class="fa-solid fa-circle-exclamation me-1"></i> Kata sandi tidak cocok!</div>';
    } else {
        // Jika lolos, buat OTP
        $otp = rand(100000, 999999);
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Simpan data sementara di Sesi
        $_SESSION['temp_daftar'] = [
            'username' => $username,
            'email' => $email,
            'password' => $hashed_password,
            'otp' => $otp
        ];

        // Proses Kirim Email OTP
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            // MASUKKAN GMAIL ABANG DI SINI
            $mail->Username   = 'andikadiki700@gmail.com'; 
            $mail->Password   = 'tlokwggxgtektzjm'; // Sandi Aplikasi
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port       = 465;

            $mail->setFrom('andikadiki700@gmail.com', 'MazzBot Admin');
            $mail->addAddress($email);

            $mail->isHTML(true);
            $mail->Subject = 'Kode OTP Pendaftaran MazzBot';
            $mail->Body    = "<div style='font-family:sans-serif; padding:20px;'><h2>Selamat Datang $username!</h2><p>Satu langkah lagi untuk mengaktifkan akun Anda.</p><p>Berikut adalah 6-Digit Kode OTP Anda:</p><h1 style='background:#00E5FF; color:#000; padding:10px; display:inline-block; border-radius:5px;'>$otp</h1><p>Masukkan kode ini di halaman pendaftaran.</p></div>";

            $mail->send();
            $message = '<div class="alert alert-success py-2" style="font-size:0.8rem; background: rgba(16, 185, 129, 0.15); color: #a7f3d0; border: 1px solid rgba(16, 185, 129, 0.4);"><i class="fa-solid fa-check-circle me-1"></i> OTP berhasil dikirim ke email Anda!</div>';
            $tahap_daftar = 2; // Ubah tampilan
        } catch (Exception $e) {
            unset($_SESSION['temp_daftar']); // Batalkan sesi jika gagal
            $message = '<div class="alert alert-danger py-2" style="font-size:0.8rem; background: rgba(239, 68, 68, 0.15); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.4);"><i class="fa-solid fa-triangle-exclamation me-1"></i> Gagal mengirim email OTP. Pastikan email aktif.</div>';
        }
    }
}
// TAHAP 2: Eksekusi Simpan DB Jika OTP Benar
elseif (isset($_POST['verifikasi_daftar'])) {
    $otp_input = trim($_POST['otp_daftar']);
    
    if ($otp_input == $_SESSION['temp_daftar']['otp']) {
        $u = $_SESSION['temp_daftar']['username'];
        $e = $_SESSION['temp_daftar']['email'];
        $p = $_SESSION['temp_daftar']['password'];
        
        $sql = "INSERT INTO pengguna (username, email, password, role, level) VALUES ('$u', '$e', '$p', 'user', 'free')";
        if ($conn->query($sql)) {
            $message = '<div class="alert alert-success py-2" style="font-size:0.8rem; background: rgba(16, 185, 129, 0.15); color: #a7f3d0; border: 1px solid rgba(16, 185, 129, 0.4);"><i class="fa-solid fa-check-circle me-1"></i> Pendaftaran berhasil! <a href="login.php" class="fw-bold text-decoration-underline" style="color:#fff;">Log Masuk Sekarang</a></div>';
            unset($_SESSION['temp_daftar']);
            $tahap_daftar = 1;
        } else {
            $message = '<div class="alert alert-danger py-2" style="font-size:0.8rem;"><i class="fa-solid fa-triangle-exclamation me-1"></i> Terjadi kesalahan database.</div>';
            $tahap_daftar = 2;
        }
    } else {
        $message = '<div class="alert alert-danger py-2" style="font-size:0.8rem; background: rgba(239, 68, 68, 0.15); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.4);"><i class="fa-solid fa-triangle-exclamation me-1"></i> Kode OTP Salah!</div>';
        $tahap_daftar = 2;
    }
}
// Jika tekan tombol Batal
elseif (isset($_POST['batal_daftar'])) {
    unset($_SESSION['temp_daftar']);
    $tahap_daftar = 1;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - MazzBot</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <style>
        :root {
            --bg-base: #040914; 
            --accent-cyan: #00f2fe;
            --accent-blue: #4facfe;
            --text-main: #f8fafc;
            --text-dim: #94a3b8;
        }

        body { font-family: 'Plus Jakarta Sans', sans-serif; margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background-color: var(--bg-base); color: var(--text-main); overflow-x: hidden; padding: 20px 0; }
        
        .ambient-glow { position: fixed; width: 100%; height: 100%; z-index: -1; overflow: hidden; background: var(--bg-base); top:0; left:0;}
        .glow-1 { position: absolute; width: 600px; height: 600px; background: radial-gradient(circle, rgba(0, 242, 254, 0.15) 0%, transparent 70%); top: -100px; left: -100px; border-radius: 50%; filter: blur(60px); animation: float1 15s infinite alternate ease-in-out; }
        .glow-2 { position: absolute; width: 800px; height: 800px; background: radial-gradient(circle, rgba(79, 172, 254, 0.15) 0%, transparent 70%); bottom: -200px; right: -100px; border-radius: 50%; filter: blur(80px); animation: float2 20s infinite alternate ease-in-out; }
        
        /* Animasi Partikel Melayang */
        .particle { position: absolute; border-radius: 50%; filter: blur(2px); animation: floatUp 15s infinite linear; opacity: 0; }
        @keyframes floatUp { 0% { transform: translateY(100vh) scale(0.5); opacity: 0; } 20% { opacity: 0.6; } 80% { opacity: 0.6; } 100% { transform: translateY(-100px) scale(1.2); opacity: 0; } }
        @keyframes float1 { 0% { transform: translate(0, 0) scale(1); } 100% { transform: translate(150px, 100px) scale(1.2); } }
        @keyframes float2 { 0% { transform: translate(0, 0) scale(1); } 100% { transform: translate(-150px, -150px) scale(1.1); } }
        
        .auth-card { background: rgba(13, 20, 36, 0.65); backdrop-filter: blur(24px); -webkit-backdrop-filter: blur(24px); border: 1px solid rgba(255, 255, 255, 0.08); padding: 45px 40px; border-radius: 24px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5), inset 0 1px 0 rgba(255, 255, 255, 0.05); width: 100%; max-width: 450px; z-index: 10; position: relative; transition: 0.4s; margin: auto;}
        .auth-card:hover { border-color: rgba(0, 242, 254, 0.3); box-shadow: 0 30px 60px rgba(0, 0, 0, 0.6), 0 0 40px rgba(0, 242, 254, 0.1); }
        
        .logo-container { width: 70px; height: 70px; border-radius: 50%; overflow: hidden; margin: 0 auto 15px; border: 2px solid rgba(0, 242, 254, 0.5); box-shadow: 0 0 20px rgba(0, 242, 254, 0.3); transition: 0.5s;}
        .auth-card:hover .logo-container { transform: scale(1.05) rotate(5deg); box-shadow: 0 0 30px rgba(0, 242, 254, 0.6); }
        .logo-container img { width: 100%; height: 100%; object-fit: cover; }
        
        .form-label { color: var(--text-dim) !important; font-weight: 700; font-size: 0.75rem; letter-spacing: 1px; margin-bottom: 8px; }
        .text-desc { color: var(--text-dim); }
        
        .input-group-text { background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); border-right: none; color: var(--accent-cyan); transition: 0.3s;}
        .form-control { background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); border-left: none; color: #fff; padding: 12px 15px; font-size: 0.9rem; transition: 0.3s;}
        .form-control::placeholder { color: #475569; font-weight: 400; }
        .form-control:focus { background: rgba(0,0,0,0.5); border-color: var(--accent-cyan); box-shadow: none; color: #fff; }
        .input-group:focus-within .input-group-text, .input-group:focus-within .form-control { border-color: var(--accent-cyan); box-shadow: inset 0 1px 1px rgba(0,0,0,0.075), 0 0 10px rgba(0, 242, 254, 0.2); }
        
        /* Tombol Pulse Glow */
        .btn-gradient { background: linear-gradient(135deg, var(--accent-cyan) 0%, var(--accent-blue) 100%); color: #000; font-weight: 800; border: none; padding: 14px; border-radius: 12px; transition: 0.3s; letter-spacing: 1px; text-transform: uppercase; animation: pulseBtn 2s infinite; position: relative; width: 100%;}
        .btn-gradient:hover { transform: translateY(-3px); color: #000; }
        @keyframes pulseBtn { 0% { box-shadow: 0 0 0 0 rgba(0, 242, 254, 0.6); } 70% { box-shadow: 0 0 0 15px rgba(0, 242, 254, 0); } 100% { box-shadow: 0 0 0 0 rgba(0, 242, 254, 0); } }
        
        .btn-outline-custom { background: rgba(255,255,255,0.03); color: var(--text-main); font-weight: 700; border: 1px solid rgba(255,255,255,0.1); padding: 12px; border-radius: 12px; transition: 0.3s; width: 100%;}
        .btn-outline-custom:hover { background: rgba(255,255,255,0.1); border-color: rgba(255,255,255,0.3); color: #fff; }

        .auth-link { color: var(--accent-cyan); text-decoration: none; font-weight: 600; transition: 0.3s; }
        .auth-link:hover { color: #fff; text-shadow: 0 0 10px rgba(0, 242, 254, 0.8); }
        
        .btn-back { position: absolute; top: 15px; left: 15px; color: var(--text-dim); text-decoration: none; font-size: 0.85rem; font-weight: 600; transition: 0.3s; background: rgba(255,255,255,0.03); padding: 8px 15px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.08); z-index: 20;}
        .btn-back:hover { color: var(--accent-cyan); background: rgba(255,255,255,0.1); border-color: var(--accent-cyan); }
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
        <a href="login.php" class="btn-back">
            <i class="fa-solid fa-arrow-left me-1"></i> Kembali
        </a>

        <div class="text-center mb-4 mt-3" data-aos="fade-down" data-aos-delay="200" data-aos-duration="800">
            <div class="logo-container">
                <img src="https://dqstore20.wordpress.com/wp-content/uploads/2026/04/f6b00655-f303-44b4-b562-589679295851.jpg" alt="MazzBot Logo">
            </div>
            <h4 class="fw-bold mb-1" style="color: #fff; letter-spacing: 1px;">Buat Akun Baru</h4>
            <p class="text-desc small fw-medium">Bergabunglah untuk otomatisasi postingan.</p>
        </div>
        
        <?php if($message): ?>
            <div data-aos="shake" data-aos-delay="100">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <?php if($tahap_daftar == 1): ?>
        <form action="" method="POST" data-aos="fade-up" data-aos-delay="400" data-aos-duration="800">
            <div class="mb-3">
                <label class="form-label">USERNAME</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-at"></i></span>
                    <input type="text" name="username" class="form-control" required placeholder="pilih_username">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">EMAIL AKTIF</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-envelope"></i></span>
                    <input type="email" name="email" class="form-control" required placeholder="email@anda.com">
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">KATA SANDI</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-key"></i></span>
                        <input type="password" name="password" class="form-control" required placeholder="••••••">
                    </div>
                </div>
                <div class="col-md-6 mb-4">
                    <label class="form-label">ULANGI SANDI</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-check-double"></i></span>
                        <input type="password" name="konfirmasi" class="form-control" required placeholder="••••••">
                    </div>
                </div>
            </div>
            
            <button type="submit" name="req_register" class="btn-gradient mb-4">KIRIM KODE OTP</button>
            
            <div class="text-center text-desc small fw-medium">
                Sudah punya akun? <a href="login.php" class="auth-link">Login Sekarang</a>
            </div>
        </form>

        <?php else: ?>
        <form action="" method="POST" data-aos="zoom-in" data-aos-duration="800">
            <div class="mb-4 text-center" style="background: rgba(0, 242, 254, 0.1); border: 1px solid rgba(0, 242, 254, 0.3); border-radius: 12px; padding: 15px; color: var(--accent-cyan); font-size:0.85rem;">
                <i class="fa-solid fa-paper-plane me-1 mb-2 fs-4"></i><br> 
                OTP 6-Digit telah dikirim ke email:<br>
                <b class="text-white"><?= htmlspecialchars($_SESSION['temp_daftar']['email']) ?></b>
            </div>
            <div class="mb-4">
                <label class="form-label">KODE OTP</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-hashtag"></i></span>
                    <input type="text" name="otp_daftar" class="form-control" required placeholder="123456" maxlength="6" style="letter-spacing: 10px; font-weight: 800; font-size: 1.2rem; text-align: center; color: #fff;">
                </div>
            </div>
            
            <button type="submit" name="verifikasi_daftar" class="btn-gradient mb-3">VERIFIKASI & DAFTAR</button>
            <button type="submit" name="batal_daftar" class="btn-outline-custom mb-4">Batal / Ganti Email</button>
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