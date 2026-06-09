<?php
session_start();
require 'koneksi.php';

// HANYA ADMIN YANG BISA MASUK
if (!isset($_SESSION['log_masuk']) || $_SESSION['role'] != 'admin') {
    echo "<script>alert('Akses Ditolak! Khusus Master Admin.'); window.location='index.php';</script>";
    exit;
}

include 'header.php';
include 'sidebar.php';

$pesan_notif = '';

// LOGIKA SIMPAN KONTAK SOSMED (DENGAN FILTER ANTI-ERROR)
if (isset($_POST['simpan_kontak'])) {
    // Hilangkan simbol @ jika admin tidak sengaja mengetiknya
    $tele = str_replace('@', '', $conn->real_escape_string($_POST['telegram']));
    $ig = str_replace('@', '', $conn->real_escape_string($_POST['instagram']));
    
    // Hilangkan simbol +, strip, atau spasi pada nomor WA agar format wa.me selalu valid
    $wa = preg_replace('/[^0-9]/', '', $conn->real_escape_string($_POST['whatsapp']));

    $conn->query("UPDATE pengaturan_global SET nilai = '$tele' WHERE kunci = 'telegram_admin'");
    $conn->query("UPDATE pengaturan_global SET nilai = '$wa' WHERE kunci = 'whatsapp_admin'");
    $conn->query("UPDATE pengaturan_global SET nilai = '$ig' WHERE kunci = 'instagram_admin'");

    $pesan_notif = "<div class='alert alert-success fw-bold'><i class='fa-solid fa-circle-check me-2'></i>Kontak Admin berhasil diperbarui! Tombol bantuan sudah diarahkan ke nomor terbaru.</div>";
}

// AMBIL DATA KONTAK SAAT INI
$kontak = [];
$q_kontak = $conn->query("SELECT kunci, nilai FROM pengaturan_global");
while($k = $q_kontak->fetch_assoc()) {
    $kontak[$k['kunci']] = $k['nilai'];
}
?>

<div class="main-wrapper">
    <div class="mb-4">
        <h3 class="fw-bold text-white mb-1">Pengaturan Global & Sosmed</h3>
        <p class="text-dim small">Atur kontak resmi Anda. Tautan ini akan digunakan di tombol Bantuan dan Upgrade Member.</p>
    </div>

    <?= $pesan_notif ?>

    <div class="row">
        <div class="col-lg-6">
            <div class="custom-card border-primary" style="background: rgba(0, 229, 255, 0.02);">
                <div class="d-flex align-items-center mb-4">
                    <i class="fa-solid fa-address-card fa-2x text-cyan me-3"></i>
                    <h5 class="fw-bold text-white mb-0">Sosial Media Admin</h5>
                </div>
                
                <form action="" method="POST">
                    <div class="mb-3">
                        <label class="form-label text-dim small fw-bold"><i class="fa-brands fa-telegram text-info me-1"></i> USERNAME TELEGRAM ADMIN</label>
                        <div class="input-group">
                            <span class="input-group-text" style="background: rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.1); color: #94a3b8; border-right: none;">@</span>
                            <input type="text" name="telegram" class="form-control" style="background: rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.1); border-left: none; color: #fff;" placeholder="MazzDQ" value="<?= htmlspecialchars($kontak['telegram_admin'] ?? '') ?>">
                        </div>
                        <div class="form-text text-dim" style="font-size: 0.7rem;">Tanpa @. Member akan diarahkan ke t.me/username.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-dim small fw-bold"><i class="fa-brands fa-whatsapp text-success me-1"></i> NOMOR WHATSAPP</label>
                        <input type="text" name="whatsapp" class="form-control" style="background: rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.1); color: #fff;" placeholder="6281234567890" value="<?= htmlspecialchars($kontak['whatsapp_admin'] ?? '') ?>">
                        <div class="form-text text-dim" style="font-size: 0.7rem;">Gunakan format awalan kode negara (contoh: 628...).</div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label text-dim small fw-bold"><i class="fa-brands fa-instagram text-danger me-1"></i> USERNAME INSTAGRAM</label>
                        <div class="input-group">
                            <span class="input-group-text" style="background: rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.1); color: #94a3b8; border-right: none;">@</span>
                            <input type="text" name="instagram" class="form-control" style="background: rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.1); border-left: none; color: #fff;" placeholder="mazzbot_id" value="<?= htmlspecialchars($kontak['instagram_admin'] ?? '') ?>">
                        </div>
                    </div>

                    <button type="submit" name="simpan_kontak" class="btn w-100 fw-bold" style="background: linear-gradient(135deg, #00E5FF 0%, #0077ff 100%); color: #fff;">
                        <i class="fa-solid fa-floppy-disk me-2"></i>SIMPAN KONTAK
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>