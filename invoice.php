<?php
session_start();
require 'koneksi.php';

if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }

$ref = mysqli_real_escape_string($conn, $_GET['ref'] ?? '');
$q_inv = $conn->query("SELECT * FROM riwayat_deposit WHERE merchant_ref = '$ref' AND username = '{$_SESSION['username']}' LIMIT 1");

if ($q_inv->num_rows == 0) {
    die("<div style='color:white; text-align:center; margin-top:100px; font-family:sans-serif;'><h2>Invoice tidak ditemukan atau bukan milik Anda!</h2></div>");
}
$inv = $q_inv->fetch_assoc();

include 'header.php';
include 'sidebar.php';
?>

<style>
    /* Animasi Masuk */
    @keyframes slideUpFade { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
    .anim-enter { animation: slideUpFade 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
    
    @keyframes pulseGlow {
        0%, 100% { box-shadow: 0 0 15px rgba(0, 242, 254, 0.2); }
        50% { box-shadow: 0 0 30px rgba(0, 242, 254, 0.6); }
    }

    /* Background Glow - DIPERBAIKI MENGGUNAKAN INSET AGAR TIDAK LEBIH BESAR DARI WRAPPER */
    .bg-glow-container { position: absolute; inset: 0; overflow: hidden; pointer-events: none; z-index: 0; }
    .bg-glow-1 { position: absolute; width: 350px; height: 350px; background: rgba(0, 242, 254, 0.15); filter: blur(90px); border-radius: 50%; top: 10%; left: 10%; }
    .bg-glow-2 { position: absolute; width: 350px; height: 350px; background: rgba(168, 85, 247, 0.1); filter: blur(90px); border-radius: 50%; bottom: 10%; right: 10%; }

    /* Kartu Invoice Utama */
    .glass-invoice {
        background: rgba(15, 23, 42, 0.7); backdrop-filter: blur(25px); -webkit-backdrop-filter: blur(25px);
        border: 1px solid rgba(0, 242, 254, 0.3); border-radius: 30px; 
        padding: 45px 40px; box-shadow: 0 30px 60px rgba(0, 0, 0, 0.5), inset 0 1px 0 rgba(255,255,255,0.1);
        max-width: 550px; margin: 40px auto; text-align: center; position: relative; z-index: 1;
    }

    /* Branding Header */
    .brand-header { display: flex; align-items: center; justify-content: center; gap: 15px; margin-bottom: 30px; padding-bottom: 20px; border-bottom: 1px dashed rgba(255,255,255,0.1); }
    .brand-logo { width: 65px; height: 65px; border-radius: 50%; object-fit: cover; border: 2px solid #00f2fe; animation: pulseGlow 2s infinite; }
    .brand-title { font-size: 1.8rem; font-weight: 900; color: #fff; margin: 0; letter-spacing: -0.5px; }
    .brand-title span { color: #00f2fe; }

    /* Nomor Invoice & Nominal */
    .inv-label { font-size: 0.8rem; color: #94a3b8; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 5px; }
    .inv-number { font-family: monospace; font-size: 1.1rem; color: #fff; background: rgba(255,255,255,0.05); padding: 5px 15px; border-radius: 8px; display: inline-block; margin-bottom: 25px; border: 1px solid rgba(255,255,255,0.1); }
    .total-amount { font-size: 3.5rem; font-weight: 900; color: #00f2fe; margin-bottom: 30px; text-shadow: 0 0 20px rgba(0,242,254,0.3); letter-spacing: -1px; }
    
    /* Area QRIS */
    .qr-wrapper { background: #ffffff; padding: 20px; border-radius: 20px; display: inline-block; margin-bottom: 25px; box-shadow: 0 15px 35px rgba(0,0,0,0.4); border: 4px solid rgba(255,255,255,0.2); transition: 0.3s; }
    .qr-wrapper:hover { transform: scale(1.03); }
    .qr-box img { width: 220px; height: 220px; object-fit: contain; }

    /* Area Virtual Account */
    .va-box { background: rgba(0,0,0,0.4); border: 1px solid rgba(255,215,0,0.3); border-radius: 16px; padding: 20px; margin-bottom: 25px; }
    .pay-code { font-family: monospace; font-size: 2.2rem; font-weight: 900; color: #FFD700; letter-spacing: 3px; margin: 10px 0; word-break: break-all; }
    .btn-copy { background: rgba(255,215,0,0.1); border: 1px solid #FFD700; color: #FFD700; border-radius: 8px; padding: 6px 15px; font-size: 0.8rem; font-weight: bold; cursor: pointer; transition: 0.2s; }
    .btn-copy:hover { background: #FFD700; color: #000; }

    /* Alert & Tombol */
    .alert-sultan { background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.3); color: #fcd34d; border-radius: 14px; text-align: left; font-size: 0.85rem; padding: 15px; margin-bottom: 25px; }
    .btn-refresh { background: linear-gradient(135deg, #00f2fe, #4facfe); color: #000; font-weight: 900; border-radius: 14px; padding: 18px; width: 100%; border: none; text-transform: uppercase; letter-spacing: 1px; transition: 0.3s; box-shadow: 0 10px 20px rgba(0, 242, 254, 0.3); cursor: pointer; }
    .btn-refresh:hover { transform: translateY(-3px); box-shadow: 0 15px 30px rgba(0, 242, 254, 0.5); color: #fff; }
    
    /* Lunas State */
    .success-icon { font-size: 5rem; color: #10b981; margin-bottom: 20px; text-shadow: 0 0 20px rgba(16,185,129,0.5); animation: slideUpFade 0.5s ease; }
</style>

<div class="main-wrapper position-relative">
    <div class="bg-glow-container">
        <div class="bg-glow-1"></div>
        <div class="bg-glow-2"></div>
    </div>

    <div class="glass-invoice anim-enter">
        <div class="brand-header">
            <img src="https://dqstore20.wordpress.com/wp-content/uploads/2026/04/f6b00655-f303-44b4-b562-589679295851.jpg" alt="MazzBot Logo" class="brand-logo">
            <h2 class="brand-title">Mazz<span>Bot</span> Pay</h2>
        </div>

        <?php if ($inv['status'] == 'PAID' || $inv['status'] == 'SUCCESS'): ?>
            <i class="fa-solid fa-circle-check success-icon"></i>
            <h2 class="text-white fw-bold mb-2">Pembayaran Berhasil!</h2>
            <p class="text-secondary mb-4">Terima kasih, pembayaran untuk invoice <b><?= $inv['merchant_ref'] ?></b> telah kami terima.</p>
            <button onclick="window.location.href='dashboard.php';" class="btn-refresh">KEMBALI KE DASHBOARD</button>

        <?php else: ?>
            <div class="inv-label">Total Pembayaran</div>
            <div class="total-amount">Rp <?= number_format($inv['jumlah'], 0, ',', '.') ?></div>
            
            <div class="inv-label">Nomor Invoice</div>
            <div class="inv-number">#<?= $inv['merchant_ref'] ?></div>

            <?php if ($inv['metode'] == 'QRIS' && !empty($inv['qr_url'])): ?>
                <p class="text-white mb-3" style="font-size: 0.95rem;">Scan QR Code di bawah menggunakan <b class="text-info">E-Wallet</b> atau <b class="text-info">M-Banking</b> Anda</p>
                <div class="qr-wrapper">
                    <div class="qr-box">
                        <img src="<?= $inv['qr_url'] ?>" alt="QRIS Payment">
                    </div>
                </div>
            <?php else: ?>
                <p class="text-white mb-2" style="font-size: 0.95rem;">Metode: <strong class="text-uppercase" style="color: #FFD700;"><?= $inv['metode'] ?></strong></p>
                <div class="va-box">
                    <div class="text-secondary small fw-bold">KODE PEMBAYARAN / VIRTUAL ACCOUNT</div>
                    <div class="pay-code" id="payCodeText">
                        <?= !empty($inv['pay_code']) ? $inv['pay_code'] : 'MENUNGGU KODE...' ?>
                    </div>
                    <?php if(!empty($inv['pay_code'])): ?>
                        <button onclick="copyPayCode()" class="btn-copy"><i class="fa-regular fa-copy me-1"></i> Salin Kode</button>
                    <?php endif; ?>
                </div>
                
                <script>
                function copyPayCode() {
                    var code = document.getElementById("payCodeText").innerText.trim();
                    navigator.clipboard.writeText(code).then(function() {
                        alert("Kode berhasil disalin: " + code);
                    });
                }
                </script>
            <?php endif; ?>

            <div class="alert-sultan">
                <i class="fa-solid fa-triangle-exclamation me-2 text-warning"></i> <b>PENTING:</b><br>
                Pembayaran akan diverifikasi otomatis oleh sistem. Jangan tutup halaman ini jika Anda belum melakukan transfer.
            </div>

            <button onclick="window.location.reload();" class="btn-refresh">
                <i class="fa-solid fa-arrows-rotate me-2"></i> CEK STATUS PEMBAYARAN
            </button>
        <?php endif; ?>
        
    </div>
</div>

<?php include 'footer.php'; ?>