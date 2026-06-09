<?php
session_start();
require 'koneksi.php'; 

// Proteksi Khusus Admin
$role_admin = strtolower($_SESSION['role'] ?? 'member');
if ($role_admin !== 'admin') {
    echo "<script>alert('Akses Ditolak! Hanya untuk Administrator.'); window.location.href='dashboard.php';</script>";
    exit;
}

// OTOMATIS BUAT TABEL JIKA BELUM ADA (SULTAN MODE)
$conn->query("CREATE TABLE IF NOT EXISTS `pengaturan_tokopay` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `merchant_id` varchar(255) NOT NULL,
  `secret_key` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

// Proses Simpan Data
if (isset($_POST['simpan'])) {
    $m_id = mysqli_real_escape_string($conn, $_POST['merchant_id']);
    $s_key = mysqli_real_escape_string($conn, $_POST['secret_key']);

    $cek = $conn->query("SELECT * FROM pengaturan_tokopay");
    if ($cek->num_rows > 0) {
        $conn->query("UPDATE pengaturan_tokopay SET merchant_id = '$m_id', secret_key = '$s_key'");
    } else {
        $conn->query("INSERT INTO pengaturan_tokopay (merchant_id, secret_key) VALUES ('$m_id', '$s_key')");
    }
    echo "<script>alert('Kredensial Tokopay Berhasil Disimpan!'); window.location.href='admin_tokopay.php';</script>";
}

// Ambil Data Saat Ini
$q = $conn->query("SELECT * FROM pengaturan_tokopay LIMIT 1");
$d = $q->fetch_assoc();

include 'header.php';
include 'sidebar.php';
?>

<div class="main-wrapper">
    <div class="container-fluid px-4 py-5">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="card" style="background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(25px); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 24px; box-shadow: 0 30px 60px rgba(0, 0, 0, 0.5);">
                    <div class="card-body p-5">
                        
                        <div class="text-center mb-4 border-bottom pb-4" style="border-color: rgba(255,255,255,0.1) !important;">
                            <i class="fa-solid fa-wallet mb-3" style="font-size: 3rem; color: #00f2fe;"></i>
                            <h3 class="text-white fw-bold mb-1">Pengaturan API Tokopay</h3>
                            <p class="text-dim small mb-0">Hubungkan MazzBot langsung ke Payment Gateway Tokopay.</p>
                        </div>

                        <form method="POST">
                            <div class="mb-4">
                                <label class="form-label text-info fw-bold small text-uppercase" style="letter-spacing: 1px;">Merchant ID</label>
                                <input type="text" name="merchant_id" class="form-control" value="<?= $d['merchant_id'] ?? '' ?>" placeholder="Contoh: M241..." required style="background: rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 15px; border-radius: 12px;">
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label text-info fw-bold small text-uppercase" style="letter-spacing: 1px;">Secret Key</label>
                                <input type="text" name="secret_key" class="form-control" value="<?= $d['secret_key'] ?? '' ?>" placeholder="Masukkan Secret Key Tokopay" required style="background: rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 15px; border-radius: 12px;">
                            </div>

                            <div class="alert alert-warning small py-2 px-3 border-0" style="background: rgba(245, 158, 11, 0.1); color: #fcd34d; border-radius: 10px;">
                                <i class="fa-solid fa-triangle-exclamation me-2"></i> Pastikan IP VPS Anda sudah di-Whitelist di dashboard Tokopay.
                            </div>

                            <button type="submit" name="simpan" class="btn w-100 fw-bold mt-3" style="background: linear-gradient(135deg, #00f2fe, #4facfe); color: #0f172a; padding: 15px; border-radius: 14px; text-transform: uppercase; letter-spacing: 1px;">
                                Simpan Kredensial
                            </button>
                        </form>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>