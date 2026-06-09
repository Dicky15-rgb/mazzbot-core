<?php
session_start();
require 'koneksi.php';

// Cek Keamanan: Pastikan yang masuk adalah ADMIN
if (!isset($_SESSION['log_masuk']) || $_SESSION['role'] !== 'admin') { 
    header("Location: index.php"); 
    exit; 
}

$user_aktif = $_SESSION['username'];
$notif = '';

// --- LOGIKA HAPUS BANNER ---
if (isset($_POST['hapus_banner'])) {
    $id_hapus = (int)$_POST['id_hapus'];
    // Opsional: Bisa tambahin fitur unlink() buat hapus file fisik kalau mau
    $conn->query("DELETE FROM banner_promo WHERE id = $id_hapus");
    $notif = "<div class='alert alert-success fw-bold'><i class='fa-solid fa-trash-can me-2'></i> Banner berhasil dihapus.</div>";
}

// --- LOGIKA UBAH STATUS (ON/OFF) ---
if (isset($_POST['toggle_status'])) {
    $id_toggle = (int)$_POST['id_toggle'];
    $status_baru = (int)$_POST['status_baru'];
    $conn->query("UPDATE banner_promo SET is_active = $status_baru WHERE id = $id_toggle");
    $notif = "<div class='alert alert-info fw-bold'><i class='fa-solid fa-rotate me-2'></i> Status banner diperbarui.</div>";
}

// --- LOGIKA TAMBAH BANNER BARU ---
if (isset($_POST['tambah_banner'])) {
    $title = $conn->real_escape_string($_POST['title']);
    $subtitle = $conn->real_escape_string($_POST['subtitle']);
    $urutan = (int)$_POST['urutan'];
    
    $url_media = '';
    
    // Cek apakah Admin Upload File
    if (isset($_FILES['file_banner']) && $_FILES['file_banner']['error'] == 0) {
        $target_dir = "uploads/banners/";
        if (!is_dir($target_dir)) { mkdir($target_dir, 0775, true); } // Buat folder jika belum ada
        
        $ext = strtolower(pathinfo($_FILES['file_banner']['name'], PATHINFO_EXTENSION));
        $nama_baru = "BANNER_" . time() . "_" . rand(100,999) . "." . $ext;
        
        if (move_uploaded_file($_FILES['file_banner']['tmp_name'], $target_dir . $nama_baru)) {
            $protokol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
            $url_media = $protokol . $_SERVER['HTTP_HOST'] . "/" . $target_dir . $nama_baru;
        }
    } else {
        // Jika tidak upload, cek apakah pakai URL External
        $url_media = trim($_POST['url_gambar']);
    }

    if (!empty($url_media)) {
        $stmt = $conn->prepare("INSERT INTO banner_promo (image_url, title, subtitle, urutan, is_active) VALUES (?, ?, ?, ?, 1)");
        $stmt->bind_param("sssi", $url_media, $title, $subtitle, $urutan);
        if ($stmt->execute()) {
            $notif = "<div class='alert alert-success fw-bold'><i class='fa-solid fa-check-circle me-2'></i> Banner baru berhasil ditambahkan!</div>";
        }
    } else {
        $notif = "<div class='alert alert-danger fw-bold'><i class='fa-solid fa-triangle-exclamation me-2'></i> Gagal! Harap upload gambar atau masukkan URL.</div>";
    }
}

// Tarik data banner
$data_banner = [];
$q_banner = $conn->query("SELECT * FROM banner_promo ORDER BY urutan ASC");
if($q_banner && $q_banner->num_rows > 0) {
    while($row = $q_banner->fetch_assoc()) { $data_banner[] = $row; }
}

include 'header.php';
include 'sidebar.php';
?>

<style>
    .card-dark { background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(16px); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 20px; padding: 25px; box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2); }
    .input-dark { background: rgba(0, 0, 0, 0.3) !important; border: 1px solid rgba(255, 255, 255, 0.1) !important; color: #f8fafc !important; border-radius: 10px; padding: 12px; }
    .input-dark:focus { border-color: #00f2fe !important; box-shadow: 0 0 0 3px rgba(0, 242, 254, 0.15) !important; }
    .btn-gradient { background: linear-gradient(135deg, #00f2fe 0%, #4facfe 100%); color: #000; font-weight: 700; border: none; border-radius: 10px; transition: 0.3s; }
    .btn-gradient:hover { transform: translateY(-2px); box-shadow: 0 8px 15px rgba(0, 242, 254, 0.3); }
    .banner-thumb { width: 100%; height: 120px; object-fit: cover; border-radius: 8px; border: 1px solid rgba(255,255,255,0.1); }
</style>

<div class="main-wrapper">
    <div class="mb-4">
        <h3 class="fw-bold text-white mb-1"><i class="fa-solid fa-images text-info me-2"></i> Manajemen Banner Slider</h3>
        <p class="text-dim small">Atur gambar slider yang melayang di halaman beranda depan (index.php).</p>
    </div>

    <?= $notif ?>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card-dark border-top border-info border-3">
                <h6 class="text-white fw-bold mb-4"><i class="fa-solid fa-plus-circle text-info me-2"></i> Tambah Banner Baru</h6>
                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="text-dim small fw-bold mb-1">UPLOAD GAMBAR</label>
                        <input type="file" name="file_banner" class="form-control input-dark" accept="image/*">
                        <small class="text-secondary" style="font-size: 0.7rem;">Gunakan rasio 16:9 (Landscape) untuk hasil terbaik.</small>
                    </div>
                    <div class="mb-3 text-center">
                        <span class="badge bg-secondary opacity-50">ATAU</span>
                    </div>
                    <div class="mb-3">
                        <label class="text-dim small fw-bold mb-1">URL GAMBAR EXTERNAL</label>
                        <input type="url" name="url_gambar" class="form-control input-dark" placeholder="https://domain.com/gambar.jpg">
                    </div>
                    <div class="mb-3">
                        <label class="text-dim small fw-bold mb-1">JUDUL OVERLAY (OPSIONAL)</label>
                        <input type="text" name="title" class="form-control input-dark" placeholder="Cth: Promo Ramadhan!">
                    </div>
                    <div class="mb-3">
                        <label class="text-dim small fw-bold mb-1">SUBTITLE (OPSIONAL)</label>
                        <input type="text" name="subtitle" class="form-control input-dark" placeholder="Cth: Diskon 50% khusus bulan ini.">
                    </div>
                    <div class="mb-4">
                        <label class="text-dim small fw-bold mb-1">URUTAN TAMPIL</label>
                        <input type="number" name="urutan" class="form-control input-dark" placeholder="1, 2, 3..." required>
                    </div>
                    <button type="submit" name="tambah_banner" class="btn btn-gradient w-100 py-2"><i class="fa-solid fa-cloud-arrow-up me-2"></i> Simpan Banner</button>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card-dark">
                <h6 class="text-white fw-bold mb-4">Daftar Banner Aktif</h6>
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle" style="--bs-table-bg: transparent;">
                        <thead style="border-bottom: 2px solid rgba(255,255,255,0.1);">
                            <tr class="text-secondary small">
                                <th>URUTAN</th>
                                <th>PREVIEW GAMBAR</th>
                                <th>DETAIL TEKS</th>
                                <th>STATUS</th>
                                <th class="text-end">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($data_banner as $row): ?>
                            <tr>
                                <td class="fw-bold text-info fs-5"><?= $row['urutan'] ?></td>
                                <td style="width: 180px;">
                                    <img src="<?= htmlspecialchars($row['image_url']) ?>" class="banner-thumb">
                                </td>
                                <td>
                                    <div class="fw-bold text-white"><?= htmlspecialchars($row['title'] ?? 'Tanpa Judul') ?></div>
                                    <div class="small text-dim"><?= htmlspecialchars($row['subtitle'] ?? '-') ?></div>
                                </td>
                                <td>
                                    <form action="" method="POST">
                                        <input type="hidden" name="id_toggle" value="<?= $row['id'] ?>">
                                        <?php if($row['is_active']): ?>
                                            <input type="hidden" name="status_baru" value="0">
                                            <button type="submit" name="toggle_status" class="badge bg-success border-0 px-3 py-2"><i class="fa-solid fa-eye me-1"></i> AKTIF</button>
                                        <?php else: ?>
                                            <input type="hidden" name="status_baru" value="1">
                                            <button type="submit" name="toggle_status" class="badge bg-danger border-0 px-3 py-2"><i class="fa-solid fa-eye-slash me-1"></i> MATI</button>
                                        <?php endif; ?>
                                    </form>
                                </td>
                                <td class="text-end">
                                    <form action="" method="POST" onsubmit="return confirm('Yakin hapus banner ini?');">
                                        <input type="hidden" name="id_hapus" value="<?= $row['id'] ?>">
                                        <button type="submit" name="hapus_banner" class="btn btn-sm btn-outline-danger rounded-pill px-3"><i class="fa-solid fa-trash-can"></i> Hapus</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(empty($data_banner)): ?>
                                <tr><td colspan="5" class="text-center text-dim py-5">Belum ada banner yang ditambahkan.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>