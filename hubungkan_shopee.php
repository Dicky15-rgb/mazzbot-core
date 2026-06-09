<?php
session_start();
require 'koneksi.php'; 

if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }

$user_aktif = $_SESSION['username'];
$role_user = strtolower($_SESSION['role'] ?? 'member');
$pesan_sukses = "";
$is_connected = false;

$q_cek = $conn->query("SHOW COLUMNS FROM pengguna LIKE 'shopee_partner_id'");
if ($q_cek->num_rows == 0) { $conn->query("ALTER TABLE pengguna ADD shopee_partner_id VARCHAR(100) NULL, ADD shopee_partner_key VARCHAR(255) NULL"); }

if (isset($_GET['putuskan']) && $role_user == 'admin') {
    $conn->query("UPDATE pengguna SET shopee_partner_id = NULL, shopee_partner_key = NULL WHERE username = '$user_aktif'");
    header("Location: hubungkan_shopee.php"); exit;
}

if (isset($_POST['simpan_shopee']) && $role_user == 'admin') {
    $id_input = $conn->real_escape_string($_POST['shopee_id']);
    $key_input = $conn->real_escape_string($_POST['shopee_key']);
    $conn->query("UPDATE pengguna SET shopee_partner_id = '$id_input', shopee_partner_key = '$key_input' WHERE username = '$user_aktif'");
    $pesan_sukses = "Kredensial Shopee tersimpan!";
}

$q_data = ($role_user == 'admin') ? $conn->query("SELECT shopee_partner_id FROM pengguna WHERE username = '$user_aktif'") : $conn->query("SELECT shopee_partner_id FROM pengguna WHERE role = 'admin' AND shopee_partner_id IS NOT NULL LIMIT 1");

if ($q_data && $q_data->num_rows > 0) {
    $data_user = $q_data->fetch_assoc();
    if (!empty($data_user['shopee_partner_id'])) { $is_connected = true; }
}

include 'header.php'; 
include 'sidebar.php'; 
?>

<style>
    .neon-border-1 { border: 2px solid #EE4D2D; border-radius: 15px; padding: 25px; margin-bottom: 25px; background: transparent; }
    .form-dark-ig { background-color: #13151a !important; border: 1px solid #2d323b !important; color: white !important; border-radius: 8px; padding: 12px 15px; font-size: 0.9rem; }
    .form-dark-ig:focus { border-color: #EE4D2D !important; box-shadow: none !important; }
    .label-ig { font-size: 0.75rem; font-weight: 800; letter-spacing: 0.5px; color: #a0aec0; text-transform: uppercase; margin-bottom: 8px; }
    .title-ig { font-size: 1.1rem; font-weight: 800; color: white; margin-bottom: 20px; display: flex; align-items: center; }
    .btn-gradient-shopee { background: linear-gradient(90deg, #ff7300, #EE4D2D); color: white; font-weight: bold; border-radius: 8px; padding: 10px 25px; border: none; transition: 0.3s; display: inline-block; text-decoration: none; }
    .btn-gradient-shopee:hover { box-shadow: 0 5px 15px rgba(238, 77, 45, 0.4); color: white; transform: translateY(-2px); }
    
    /* Box panduan kanan */
    .info-box-dark { background-color: #13151a; border: 1px solid #2d323b; border-radius: 15px; padding: 25px; height: 100%; }
</style>

<div class="main-wrapper">
    <div class="mb-4">
        <h3 class="fw-bold text-white mb-1"><i class="fa-solid fa-link me-2" style="color: #EE4D2D;"></i> Integrasi Shopee Ads</h3>
        <p class="text-dim small">Pusat kendali kampanye CPAS Shopee Anda.</p>
    </div>

    <?php if($pesan_sukses != ""): ?>
        <div class="alert bg-success text-white border-0 rounded mb-4"><i class="fa-solid fa-circle-check me-2"></i> <?= $pesan_sukses ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="neon-border-1 mb-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h5 class="fw-bold text-white mb-2 fs-5">Status Koneksi Akun</h5>
                        <?php if($is_connected): ?>
                            <span class="badge rounded-pill" style="background: rgba(238, 77, 45, 0.15); color: #EE4D2D;"><i class="fa-solid fa-link me-1"></i> Sistem Terhubung</span>
                        <?php else: ?>
                            <span class="badge rounded-pill" style="background: rgba(239, 68, 68, 0.15); color: #ef4444;"><i class="fa-solid fa-link-slash me-1"></i> Belum Terhubung</span>
                        <?php endif; ?>
                    </div>
                    <?php if($is_connected && $role_user == 'admin'): ?>
                        <a href="?putuskan=true" class="btn btn-outline-danger rounded px-4 fw-bold">Putuskan</a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if($role_user == 'admin'): ?>
                <div class="neon-border-1">
                    <div class="title-ig"><i class="fa-solid fa-store" style="color: #EE4D2D;"></i> Detail Akun Shopee CPAS</div>
                    <form method="POST" action="">
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="label-ig">PARTNER ID (APP KEY) *</label>
                                <input type="text" name="shopee_id" class="form-control form-dark-ig" required>
                            </div>
                            <div class="col-md-6">
                                <label class="label-ig">PARTNER KEY (APP SECRET) *</label>
                                <input type="password" name="shopee_key" class="form-control form-dark-ig" required>
                            </div>
                        </div>
                        <button type="submit" name="simpan_shopee" class="btn btn-gradient-shopee"><i class="fa-solid fa-cloud-arrow-up me-2"></i> Simpan Kredensial Shopee</button>
                    </form>
                </div>
            <?php else: ?>
                <div class="neon-border-1 text-center py-5">
                    <i class="fa-solid fa-store fs-1 mb-3" style="color: #EE4D2D;"></i>
                    <h5 class="text-white fw-bold">Sistem Dikelola Admin</h5>
                    <p class="text-secondary small mb-4">Kredensial API Shopee CPAS dikonfigurasi secara terpusat oleh MazzBot. Anda dapat langsung mengiklankan produk toko Anda tanpa perlu mengatur API Key.</p>
                    <a href="autopost_shopee.php" class="btn btn-gradient-shopee"><i class="fa-solid fa-pen-to-square me-2"></i> Buat Iklan Shopee</a>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-4">
            <div class="info-box-dark">
                <div class="title-ig fs-6"><i class="fa-solid fa-circle-info text-info me-2"></i> Pusat Informasi</div>
                
                <div class="mb-4 mt-3">
                    <h6 class="text-white fw-bold mb-1" style="font-size: 0.85rem;"><i class="fa-solid fa-bolt text-warning me-2"></i> Optimasi CPAS</h6>
                    <p class="text-secondary small" style="line-height: 1.6;">Tingkatkan visibilitas produk di ekosistem Shopee menggunakan Iklan Pencarian (Search Ads) dan Iklan Rekomendasi.</p>
                </div>

                <div class="mb-4">
                    <h6 class="text-white fw-bold mb-1" style="font-size: 0.85rem;"><i class="fa-solid fa-shield-halved text-success me-2"></i> Keamanan Sentralisasi</h6>
                    <p class="text-secondary small" style="line-height: 1.6;">Sistem beroperasi dalam mode terpusat. Member cukup memasukkan link produk, dan mesin MazzBot yang akan mengurus peluncurannya.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>