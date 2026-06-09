<?php
require 'koneksi.php';

$ref = mysqli_real_escape_string($conn, $_GET['ref'] ?? '');
$q_inv = $conn->query("SELECT * FROM riwayat_deposit WHERE merchant_ref = '$ref' LIMIT 1");

if ($q_inv->num_rows == 0) {
    die("<div style='background:#0f172a; height:100vh; color:white; text-align:center; padding-top:100px; font-family:sans-serif;'><h2>Invoice tidak ditemukan atau kadaluarsa!</h2></div>");
}
$inv = $q_inv->fetch_assoc();

include 'header.php';
?>

<style>
    body { background-color: #0f172a; margin: 0; padding: 0; }
    @keyframes slideUpFade { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
    .anim-enter { animation: slideUpFade 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
    
    @keyframes pulseGlow {
        0%, 100% { box-shadow: 0 0 15px rgba(0, 242, 254, 0.2); }
        50% { box-shadow: 0 0 30px rgba(0, 242, 254, 0.6); }
    }

    .bg-glow-container { position: absolute; inset: 0; overflow: hidden; pointer-events: none; z-index: 0; }
    .bg-glow-1 { position: absolute; width: 350px; height: 350px; background: rgba(0, 242, 254, 0.15); filter: blur(90px); border-radius: 50%; top: 10%; left: 10%; }
    .bg-glow-2 { position: absolute; width: 350px; height: 350px; background: rgba(168, 85, 247, 0.1); filter: blur(90px); border-radius: 50%; bottom: 10%; right: 10%; }

    .glass-invoice {
        background: rgba(15, 23, 42, 0.7); backdrop-filter: blur(25px); -webkit-backdrop-filter: blur(25px);
        border: 1px solid rgba(0, 242, 254, 0.3); border-radius: 30px; 
        padding: 45px 40px; box-shadow: 0 30px 60px rgba(0, 0, 0, 0.5), inset 0 1px 0 rgba(255,255,255,0.1);
        max-width: 550px; margin: 40px auto; text-align: center; position: relative; z-index: 1;
    }

    .brand-header { display: flex; align-items: center; justify-content: center; gap: 15px; margin-bottom: 30px; padding-bottom: 20px; border-bottom: 1px dashed rgba(255,255,255,0.1); }
    .brand-logo { width: 65px; height: 65px; border-radius: 50%; object-fit: cover; border: 2px solid #00f2fe; animation: pulseGlow 2s infinite; }
    .brand-title { font-size: 1.8rem; font-weight: 900; color: #fff; margin: 0; letter-spacing: -0.5px; }
    .brand-title span { color: #00f2fe; }

    .inv-label { font-size: 0.8rem; color: #94a3b8; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 5px; }
    .inv-number { font-family: monospace; font-size: 1.1rem; color: #fff; background: rgba(255,255,255,0.05); padding: 5px 15px; border-radius: 8px; display: inline-block; margin-bottom: 25px; border: 1px solid rgba(255,255,255,0.1); }
    .total-amount { font-size: 3.5rem; font-weight: 900; color: #00f2fe; margin-bottom: 30px; text-shadow: 0 0 20px rgba(0,242,254,0.3); letter-spacing: -1px; }
    
    .qr-wrapper { background: #ffffff; padding: 20px; border-radius: 20px; display: inline-block; margin-bottom: 25px; box-shadow: 0 15px 35px rgba(0,0,0,0.4); border: 4px solid rgba(255,255,255,0.2); transition: 0.3s; }
    .qr-box img { width: 220px; height: 220px; object-fit: contain; }

    .btn-refresh { background: linear-gradient(135deg, #00f2fe, #4facfe); color: #000; font-weight: 900; border-radius: 14px; padding: 18px; width: 100%; border: none; text-transform: uppercase; letter-spacing: 1px; transition: 0.3s; cursor: pointer; margin-bottom: 10px; }
    .btn-tele { background: rgba(255,255,255,0.1); color: #fff; border: 1px solid rgba(255,255,255,0.2); font-weight: bold; border-radius: 14px; padding: 15px; width: 100%; cursor: pointer; transition: 0.3s; }
</style>

<div class="main-wrapper position-relative" style="min-height: 100vh; overflow: hidden;">
    <div class="bg-glow-container"><div class="bg-glow-1"></div><div class="bg-glow-2"></div></div>

    <div class="glass-invoice anim-enter">
        <div class="brand-header">
            <img src="https://dqstore20.wordpress.com/wp-content/uploads/2026/04/f6b00655-f303-44b4-b562-589679295851.jpg" alt="MazzBot Logo" class="brand-logo">
            <h2 class="brand-title">Mazz<span>Bot</span> Pay</h2>
        </div>

        <?php if ($inv['status'] == 'PAID' || $inv['status'] == 'SUCCESS'): ?>
            <h2 style="font-size: 4rem; margin: 10px 0;">✅</h2>
            <h2 class="text-white fw-bold mb-2">Pembayaran Berhasil!</h2>
            <p class="text-secondary mb-4" style="color: #94a3b8;">Terima kasih, saldo bot Anda telah ditambahkan.</p>
            <button onclick="window.location.href='https://t.me/mazzbotauto_bot';" class="btn-refresh">KEMBALI KE TELEGRAM</button>

        <?php else: ?>
            <div class="inv-label">Total Pembayaran</div>
            <div class="total-amount">Rp <?= number_format($inv['jumlah'], 0, ',', '.') ?></div>
            <div class="inv-label">Nomor Invoice</div>
            <div class="inv-number">#<?= $inv['merchant_ref'] ?></div>

            <?php if ($inv['metode'] == 'QRIS' && !empty($inv['qr_url'])): ?>
                <p class="text-white mb-3" style="color: #fff;">Scan QR Code menggunakan <b style="color: #00f2fe;">E-Wallet</b></p>
                <div class="qr-wrapper"><div class="qr-box"><img src="<?= $inv['qr_url'] ?>" alt="QRIS"></div></div>
            <?php endif; ?>

            <button onclick="window.location.reload();" class="btn-refresh">CEK STATUS PEMBAYARAN</button>
            <button onclick="window.location.href='https://t.me/mazzbotauto_bot';" class="btn-tele">BATAL & KEMBALI KE BOT</button>
        <?php endif; ?>
    </div>
</div>
<?php include 'footer.php'; ?>