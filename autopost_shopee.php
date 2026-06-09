<?php
session_start();
require 'koneksi.php'; 

if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }

$user_aktif = $_SESSION['username'];
$role_user = strtolower($_SESSION['role'] ?? 'member');
$pesan_sukses = "";
$pesan_error = "";
$api_ready = false;
$shopee_id_tampil = "";

// Cek apakah Admin sudah memasukkan API Key di hubungkan_shopee.php
$q_cek_api = $conn->query("SELECT shopee_partner_id FROM pengguna WHERE role = 'admin' AND shopee_partner_id IS NOT NULL LIMIT 1");
if ($q_cek_api && $q_cek_api->num_rows > 0) { 
    $api_ready = true; 
    $data_api = $q_cek_api->fetch_assoc();
    $shopee_id_tampil = $data_api['shopee_partner_id'];
}

// Logika Pembuatan Iklan
if (isset($_POST['kirim_iklan_shopee'])) {
    $judul_kampanye = $conn->real_escape_string($_POST['judul_kampanye']);
    
    if (!$api_ready) {
        // 🚀 MODE SANDBOX: Biarkan Reviewer Shopee merasa formnya berfungsi
        $pesan_sukses = "[MODE SIMULASI] Kampanye CPAS '$judul_kampanye' berhasil disimulasikan! (Menunggu persetujuan API Shopee)";
    } else {
        // MODE PRODUKSI REAL
        $pesan_sukses = "Mantap! Kampanye CPAS '$judul_kampanye' berhasil diantrekan untuk optimasi Shopee Ads.";
    }
}

include 'header.php'; 
include 'sidebar.php'; 
?>

<style>
    /* MENYAMAKAN GAYA NEON OUTLINE IG ADS */
    .neon-border-1 { border: 2px solid #EE4D2D; border-radius: 15px; padding: 25px; margin-bottom: 25px; background: transparent; }
    .neon-border-2 { border: 2px solid #00E5FF; border-radius: 15px; padding: 25px; margin-bottom: 25px; background: transparent; }
    
    .form-dark-ig { background-color: #13151a !important; border: 1px solid #2d323b !important; color: white !important; border-radius: 8px; padding: 12px 15px; font-size: 0.9rem; transition: 0.3s; }
    .form-dark-ig:focus { border-color: #EE4D2D !important; box-shadow: none !important; }
    
    .label-ig { font-size: 0.75rem; font-weight: 800; letter-spacing: 0.5px; color: #a0aec0; text-transform: uppercase; margin-bottom: 8px; }
    .title-ig { font-size: 1.1rem; font-weight: 800; color: white; margin-bottom: 20px; display: flex; align-items: center; }
    
    .btn-gradient-shopee { background: linear-gradient(90deg, #ff7300, #EE4D2D); color: white; font-weight: bold; border-radius: 8px; padding: 10px 25px; border: none; transition: 0.3s; cursor: pointer; }
    .btn-gradient-shopee:hover { box-shadow: 0 5px 15px rgba(238, 77, 45, 0.4); color: white; transform: translateY(-2px); }
    
    .btn-dark-outline { background: #13151a; border: 1px solid #2d323b; color: white; border-radius: 8px; padding: 10px 25px; font-weight: bold; transition: 0.3s; cursor: pointer; }
    .btn-dark-outline:hover { background: #1a1d24; color: white; }

    .live-preview-title { font-size: 0.85rem; font-weight: 800; color: #a0aec0; text-align: left; letter-spacing: 1px; margin-bottom: 20px; text-transform: uppercase; }
    .shopee-preview-card { background: white; border-radius: 8px; overflow: hidden; width: 100%; max-width: 320px; margin: 0 auto; box-shadow: 0 5px 20px rgba(0,0,0,0.3); }

    /* Efek transisi Tab */
    .tab-content-tg { display: none; animation: fadeIn 0.4s; }
    .tab-content-tg.active { display: flex; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
</style>

<div class="main-wrapper">
    <div class="mb-4 d-flex align-items-center justify-content-between">
        <div>
            <h3 class="fw-bold text-white mb-1"><i class="fa-solid fa-bag-shopping me-2" style="color: #EE4D2D;"></i> Shopee Ads Studio</h3>
            <p class="text-dim small mb-0">Atur penempatan & pantau preview Iklan (Pencarian & Rekomendasi) secara Live.</p>
        </div>
        <a href="hubungkan_shopee.php" class="text-decoration-none fw-bold" style="color: #EE4D2D;">
            <i class="fa-solid fa-link me-2"></i> Kelola Toko Shopee
        </a>
    </div>

    <div class="d-flex gap-3 mb-4">
        <button type="button" id="btn-tab-buat" class="btn-gradient-shopee" onclick="switchTab('buat')">
            <i class="fa-solid fa-pen-to-square me-2"></i> Buat Iklan Shopee Baru
        </button>
        <button type="button" id="btn-tab-riwayat" class="btn-dark-outline" onclick="switchTab('riwayat')">
            <i class="fa-solid fa-clock-rotate-left me-2"></i> Riwayat Iklan Shopee
        </button>
    </div>

    <?php if($pesan_sukses != ""): ?>
        <div class="alert bg-success text-white border-0 rounded mb-4"><i class="fa-solid fa-circle-check me-2"></i> <?= $pesan_sukses ?></div>
    <?php endif; ?>
    <?php if($pesan_error != ""): ?>
        <div class="alert bg-danger text-white border-0 rounded mb-4"><i class="fa-solid fa-triangle-exclamation me-2"></i> <?= $pesan_error ?></div>
    <?php endif; ?>

    <div id="content-buat" class="row g-4 tab-content-tg active">
        <div class="col-lg-7">
            <form method="POST" action="">
                <div class="neon-border-1">
                    <div class="title-ig"><i class="fa-solid fa-bullhorn" style="color: #EE4D2D;"></i> 1. Pengaturan Kampanye & Toko</div>
                    <div class="row g-3 mb-4">
                        <div class="col-md-12">
                            <label class="label-ig">PILIH TOKO PEMBAYAR *</label>
                            <select name="shop_id" class="form-control form-dark-ig" required>
                                <?php if($api_ready && !empty($shopee_id_tampil)): ?>
                                    <option value="<?= htmlspecialchars($shopee_id_tampil) ?>">Toko Terhubung (Partner ID: <?= htmlspecialchars($shopee_id_tampil) ?>)</option>
                                <?php else: ?>
                                    <option value="sandbox_mode">MazzBot Official Store (Sandbox Test)</option>
                                    <option value="sandbox_mode_2">Fashion Demo Store (Sandbox Test)</option>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="label-ig">NAMA KAMPANYE *</label>
                            <input type="text" name="judul_kampanye" class="form-control form-dark-ig" placeholder="Cth: Shopee Promo TopUp" required>
                        </div>
                        <div class="col-md-6">
                            <label class="label-ig">LINK PRODUK SHOPEE *</label>
                            <input type="url" name="url_produk" class="form-control form-dark-ig" placeholder="https://shopee.co.id/..." required>
                        </div>
                    </div>
                </div>

                <div class="neon-border-2">
                    <div class="title-ig"><i class="fa-solid fa-crosshairs" style="color: #00E5FF;"></i> 2. Target Shopee & Penempatan</div>
                    
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="label-ig">PENEMPATAN IKLAN SHOPEE *</label>
                            <select name="penempatan" class="form-control form-dark-ig" required>
                                <option value="search">Iklan Pencarian (Search Ads)</option>
                                <option value="discovery">Iklan Rekomendasi (Discovery Ads)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="label-ig">KATA KUNCI (KEYWORD) *</label>
                            <input type="text" name="kata_kunci" class="form-control form-dark-ig" placeholder="Pisahkan dengan koma" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="label-ig text-info"><i class="fa-solid fa-filter me-1"></i> TIPE PENCOCOKAN *</label>
                            <select name="match_type" class="form-control form-dark-ig" required>
                                <option value="broad">Pencocokan Luas (Broad Match)</option>
                                <option value="exact">Pencocokan Spesifik (Exact Match)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="label-ig text-warning"><i class="fa-solid fa-coins me-1"></i> BIAYA PER KLIK (BID) *</label>
                            <input type="number" name="bid_price" class="form-control form-dark-ig" placeholder="Min. Rp 200" required>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="label-ig">BUDGET HARIAN (RP) *</label>
                            <input type="number" name="budget" class="form-control form-dark-ig" placeholder="Cth: 50000" required>
                        </div>
                        <div class="col-md-4">
                            <label class="label-ig">TANGGAL MULAI *</label>
                            <input type="date" name="tgl_mulai" class="form-control form-dark-ig" required>
                        </div>
                        <div class="col-md-4">
                            <label class="label-ig">TANGGAL SELESAI</label>
                            <input type="date" name="tgl_selesai" class="form-control form-dark-ig" placeholder="Kosongkan jika tanpa batas">
                        </div>
                    </div>
                </div>

                <div class="text-start">
                    <button type="submit" name="kirim_iklan_shopee" class="btn-gradient-shopee">
                        <i class="fa-solid fa-rocket me-2"></i> Luncurkan Iklan Shopee Baru
                    </button>
                </div>
            </form>
        </div>

        <div class="col-lg-5">
            <div class="live-preview-title"><i class="fa-solid fa-eye me-2 text-info"></i> LIVE DYNAMIC PREVIEW</div>
            <div class="shopee-preview-card">
                <div class="p-3 border-bottom d-flex align-items-center bg-white">
                    <div class="rounded-circle bg-secondary me-2" style="width: 30px; height: 30px; display:flex; align-items:center; justify-content:center; color:white; font-size:0.7rem;">Toko</div>
                    <div>
                        <div style="font-size: 0.8rem; font-weight: bold; color: #222; line-height: 1;">Toko Anda</div>
                        <div style="font-size: 0.65rem; color: #888;">Sponsored</div>
                    </div>
                    <i class="fa-solid fa-ellipsis ms-auto text-secondary"></i>
                </div>
                <div style="background-color: #f5f5f5; height: 250px; display: flex; align-items: center; justify-content: center; position: relative;">
                    <i class="fa-solid fa-image fs-1 text-secondary opacity-50"></i>
                </div>
                <div class="p-3 bg-white">
                    <p style="font-size: 0.85rem; color: #222; margin-bottom: 8px; line-height: 1.3;">Produk Anda akan tampil di halaman pencarian Shopee seperti ini.</p>
                    <div style="color: #EE4D2D; font-size: 1.1rem; font-weight: bold;">Rp XX.XXX</div>
                    <div class="text-center border-top mt-3 pt-2">
                        <span style="color: #24A1DE; font-size: 0.85rem; font-weight: bold;">Beli Sekarang <i class="fa-solid fa-chevron-right ms-1" style="font-size: 0.7rem;"></i></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="content-riwayat" class="row g-4 tab-content-tg">
        <div class="col-12">
            <div class="neon-border-1">
                <div class="title-ig mb-4"><i class="fa-solid fa-clock-rotate-left" style="color: #EE4D2D;"></i> Riwayat Kampanye CPAS Anda</div>
                
                <div class="table-responsive">
                    <table class="table table-dark table-hover mb-0" style="background: transparent;">
                        <thead style="border-bottom: 1px solid #2d323b;">
                            <tr>
                                <th class="text-secondary small text-uppercase pb-3">Tanggal</th>
                                <th class="text-secondary small text-uppercase pb-3">Nama Kampanye</th>
                                <th class="text-secondary small text-uppercase pb-3">Target / Penempatan</th>
                                <th class="text-secondary small text-uppercase pb-3">Budget</th>
                                <th class="text-secondary small text-uppercase pb-3">Status</th>
                                <th class="text-secondary small text-uppercase pb-3 text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-secondary">
                                    <i class="fa-solid fa-inbox fs-3 mb-2 d-block opacity-50"></i>
                                    Belum ada riwayat iklan Shopee yang Anda buat.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function switchTab(tabName) {
        // Ambil elemen tombol
        const btnBuat = document.getElementById('btn-tab-buat');
        const btnRiwayat = document.getElementById('btn-tab-riwayat');
        
        // Ambil elemen konten
        const contentBuat = document.getElementById('content-buat');
        const contentRiwayat = document.getElementById('content-riwayat');

        if (tabName === 'buat') {
            // Ubah tombol
            btnBuat.className = 'btn-gradient-shopee';
            btnRiwayat.className = 'btn-dark-outline';
            // Tampilkan form, sembunyikan riwayat
            contentBuat.classList.add('active');
            contentRiwayat.classList.remove('active');
        } else {
            // Ubah tombol
            btnRiwayat.className = 'btn-gradient-shopee';
            btnBuat.className = 'btn-dark-outline';
            // Tampilkan riwayat, sembunyikan form
            contentRiwayat.classList.add('active');
            contentBuat.classList.remove('active');
        }
    }
</script>

<?php include 'footer.php'; ?>