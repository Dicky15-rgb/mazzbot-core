<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require 'koneksi.php';
// require 'google_pusher.php'; // Nanti kita buat mesinnya di sesi selanjutnya

if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }

$user_aktif = $_SESSION['username'];
$notif = '';

if (isset($_SESSION['notif_pesan'])) {
    $notif = $_SESSION['notif_pesan'];
    unset($_SESSION['notif_pesan']); 
}

// =========================================================
// TARIK DATA TOKEN GOOGLE & AKUN IKLAN
// =========================================================
$google_connected = false;
$daftar_akun_google = [];

// Cek apakah akun Google sudah terhubung (Asumsi kolom google_access_token ada di DB)
// Jika belum ada, sistem akan tetap menampilkan form tapi tombol disable/peringatan
$q_google = @$conn->query("SELECT * FROM pengguna WHERE username = '$user_aktif'");
if ($q_google && $q_google->num_rows > 0) {
    $data_user = $q_google->fetch_assoc();
    // Simulasi jika sudah terhubung (Bisa disesuaikan dengan nama kolom asli Abang nanti)
    if (isset($data_user['google_access_token']) && !empty($data_user['google_access_token'])) {
        $google_connected = true;
        // TARIK DATA REAL DARI DATABASE
        $real_id = $data_user['google_ads_id'] ?? '';
        if (!empty($real_id) && $real_id != 'Gagal Ditarik') {
            $daftar_akun_google = [
                ['id' => $real_id, 'name' => 'MazzBot Akun Terhubung']
            ];
        } else {
            // Jika ID kosong atau gagal ditarik karena nunggu verifikasi Google
            $daftar_akun_google = []; 
        }
    } else {
        $google_connected = false; 
    }
}

// LOGIKA HAPUS RIWAYAT
if (isset($_POST['hapus_riwayat'])) {
    $id_hapus = (int)$_POST['id_hapus'];
    $conn->query("DELETE FROM riwayat_ads WHERE id = $id_hapus AND username = '$user_aktif'");
    $_SESSION['notif_pesan'] = "<div class='alert alert-success fw-bold d-flex align-items-center' style='border-radius: 16px; padding: 15px 20px; border: 1px solid rgba(16, 185, 129, 0.3); background: rgba(16, 185, 129, 0.1); color: #10b981;'><i class='fa-solid fa-trash-can fs-4 me-3'></i> <div>Riwayat iklan Google berhasil dihapus.</div></div>";
    header("Location: autopost_google.php");
    exit;
}

// LOGIKA SAAT TOMBOL PUBLISH DIKLIK
if (isset($_POST['kirim_ads'])) {
    $nama_kampanye = trim($_POST['nama_kampanye']);
    $akun_pembayar = trim($_POST['akun_pembayar']); 
    $target_lokasi = trim($_POST['target_lokasi']);
    $daily_budget = preg_replace('/[^0-9]/', '', $_POST['daily_budget']); 
    
    // Keywords disimpan di target_interest
    $keywords = trim($_POST['keywords'] ?? '');
    
    $ad_link = trim($_POST['ad_link']);
    
    // Format Text Google Ads
    $h1 = trim($_POST['headline_1']);
    $h2 = trim($_POST['headline_2']);
    $h3 = trim($_POST['headline_3']);
    $d1 = trim($_POST['desc_1']);
    $d2 = trim($_POST['desc_2']);
    
    // Gabungkan copy untuk disimpan di DB
    $pesan_lengkap = "H1: $h1 | H2: $h2 | H3: $h3 \n\nD1: $d1 \nD2: $d2";
    $placement = "google_search";

    if (empty($akun_pembayar)) {
        $notif = "<div class='alert alert-danger fw-bold text-center' style='border-radius: 16px; padding: 20px;'>Akun Google Ads belum dipilih!</div>";
    } else {
        // SIMPAN KE DATABASE (Status Menunggu API karena mesin google_pusher belum dibuat)
        $stmt = $conn->prepare("INSERT INTO riwayat_ads (username, act_id, nama_kampanye, placement, budget, target_interest, link_tujuan, caption_iklan, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Menunggu API Google')");
        $stmt->bind_param("ssssisss", $user_aktif, $akun_pembayar, $nama_kampanye, $placement, $daily_budget, $keywords, $ad_link, $pesan_lengkap);
        $stmt->execute();
        
        $_SESSION['notif_pesan'] = "<div class='alert alert-primary fw-bold d-flex align-items-center' style='border-radius: 16px; padding: 15px 20px; border: 1px solid rgba(66, 133, 244, 0.3); background: rgba(66, 133, 244, 0.1); color: #4285F4;'>
                    <i class='fa-brands fa-google fs-3 me-3'></i> 
                    <div>Draft Iklan Google Search berhasil disimpan! Menunggu sinkronisasi ke mesin Google API.</div>
                  </div>";
        header("Location: autopost_google.php");
        exit; 
    }
}

// AMBIL DATA RIWAYAT KHUSUS GOOGLE
$data_riwayat = [];
$q_riwayat = @$conn->query("SELECT * FROM riwayat_ads WHERE username = '$user_aktif' AND placement = 'google_search' ORDER BY id DESC LIMIT 15");
if($q_riwayat && $q_riwayat->num_rows > 0) {
    while($row = $q_riwayat->fetch_assoc()) { $data_riwayat[] = $row; }
}

include 'header.php';
include 'sidebar.php';
?>

<style>
    .nav-pills-custom { background: rgba(15, 23, 42, 0.4); padding: 8px; border-radius: 16px; display: inline-flex; border: 1px solid rgba(255, 255, 255, 0.05); }
    .nav-pills-custom .nav-link { color: #94a3b8; border-radius: 10px; margin-right: 5px; padding: 10px 25px; transition: all 0.3s ease; }
    .nav-pills-custom .nav-link.active { background: #4285F4; color: #fff; box-shadow: 0 4px 15px rgba(66, 133, 244, 0.3); }
    .card-ads { background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 20px; padding: 30px; margin-bottom: 25px; box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2); }
    .input-ads { background: rgba(0, 0, 0, 0.3) !important; border: 1px solid rgba(255, 255, 255, 0.1) !important; color: #f8fafc !important; border-radius: 12px; transition: all 0.3s ease; }
    .input-ads:focus { border-color: #4285F4 !important; box-shadow: 0 0 0 4px rgba(66, 133, 244, 0.15) !important; background: rgba(0, 0, 0, 0.5) !important; }
    .label-premium { color: #cbd5e1; font-weight: 700; font-size: 0.75rem; letter-spacing: 0.8px; margin-bottom: 8px; display: block; }
    
    /* Tombol gradasi khas warna Google */
    .btn-publish { background: linear-gradient(90deg, #4285F4 0%, #34A853 33%, #FBBC05 66%, #EA4335 100%); background-size: 200% auto; color: #fff; border: none; border-radius: 16px; transition: 0.5s; text-shadow: 0 1px 2px rgba(0,0,0,0.5);}
    .btn-publish:hover { background-position: right center; transform: translateY(-3px); box-shadow: 0 15px 30px rgba(66, 133, 244, 0.4); color: #fff; }
    
    /* CSS GOOGLE SEARCH PREVIEW (DARK MODE) */
    .g-preview-wrapper { width: 100%; display: flex; justify-content: center; }
    .g-preview-card { width: 100%; background: #202124; border-radius: 12px; padding: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.3); font-family: arial, sans-serif; color: #bdc1c6; border: 1px solid #3c4043;}
    
    .g-top-row { display: flex; align-items: center; margin-bottom: 8px; }
    .g-favicon { width: 28px; height: 28px; background: #fff; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 12px; overflow: hidden; border: 1px solid #3c4043;}
    .g-favicon img { width: 18px; height: 18px; }
    
    .g-brand-name { font-size: 14px; color: #e8eaed; line-height: 1.2; display: block;}
    .g-display-url { font-size: 12px; color: #bdc1c6; line-height: 1.2; display: block;}
    
    .g-sponsor-tag { font-size: 12px; font-weight: 700; color: #e8eaed; margin-bottom: 6px; display: block; }
    
    .g-title { font-size: 20px; color: #8ab4f8; text-decoration: none; margin-bottom: 4px; display: inline-block; cursor: pointer;}
    .g-title:hover { text-decoration: underline; }
    
    .g-description { font-size: 14px; color: #bdc1c6; line-height: 1.58; word-wrap: break-word;}
</style>

<div class="main-wrapper">
    <div class="mb-5 d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3">
        <div>
            <h3 class="fw-bold text-white mb-2">
                <i class="fa-brands fa-google me-2" style="color: #4285F4;"></i> Google Ads Studio
            </h3>
            <p class="text-dim small mb-0">Raih peringkat #1 di pencarian Google. Bidik keyword dan atur iklan Search Anda.</p>
        </div>
        <a href="hubungkan_google.php" class="btn btn-outline-light rounded-pill fw-bold px-4 py-2" style="border-width: 2px;">
            <i class="fa-solid fa-link me-2" style="color: #34A853;"></i> Kelola Akun Google
        </a>
    </div>

    <?= $notif ?>

    <div class="text-center text-md-start">
        <ul class="nav nav-pills nav-pills-custom mb-5" id="adsTab" role="tablist">
            <li class="nav-item"><button class="nav-link active fw-bold" data-bs-toggle="pill" data-bs-target="#buat" type="button" role="tab"><i class="fa-solid fa-pen-to-square me-2"></i> Buat Iklan Pencarian</button></li>
            <li class="nav-item"><button class="nav-link fw-bold" data-bs-toggle="pill" data-bs-target="#riwayat" type="button" role="tab"><i class="fa-solid fa-clock-rotate-left me-2"></i> Riwayat Google Ads</button></li>
        </ul>
    </div>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="buat" role="tabpanel">
            <div class="row g-4">
                <div class="col-lg-7">
                    <form action="" method="POST">
                        
                        <div class="card-ads border-top border-3" style="border-color: #4285F4 !important;">
                            <h6 class="text-white fw-bold mb-4"><i class="fa-solid fa-bullhorn me-2" style="color:#4285F4;"></i> 1. Pengaturan Kampanye Google</h6>
                            
                            <div class="mb-4">
                                <label class="label-premium">PILIH AKUN GOOGLE ADS *</label>
                                <select name="akun_pembayar" class="form-select input-ads py-2 fw-bold text-white" required>
                                    <option value="">-- Pilih Akun Ads --</option>
                                    <?php 
                                    if(!empty($daftar_akun_google)) {
                                        foreach($daftar_akun_google as $akun) {
                                            echo "<option value='{$akun['id']}'>{$akun['name']} (ID: {$akun['id']})</option>";
                                        }
                                    } else {
                                        echo "<option value='' disabled>Tidak ada akun terdeteksi. Hubungkan Google dulu.</option>";
                                    }
                                    ?>
                                </select>
                            </div>

                            <div class="row g-4">
                                <div class="col-md-6">
                                    <label class="label-premium">NAMA KAMPANYE *</label>
                                    <input type="text" name="nama_kampanye" class="form-control input-ads py-2" placeholder="Cth: Search - TopUp MLBB" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="label-premium">BUDGET HARIAN (RP) *</label>
                                    <input type="number" name="daily_budget" class="form-control input-ads py-2 fw-bold text-success" placeholder="Min: 50000" required>
                                </div>
                            </div>
                        </div>

                        <div class="card-ads border-top border-3" style="border-color: #34A853 !important;">
                            <h6 class="text-white fw-bold mb-4"><i class="fa-solid fa-magnifying-glass me-2" style="color:#34A853;"></i> 2. Target Lokasi & Kata Kunci (Keywords)</h6>
                            
                            <div class="mb-4">
                                <label class="label-premium">TARGET WILAYAH *</label>
                                <select name="target_lokasi" class="form-select input-ads py-2 text-warning fw-bold" required>
                                    <option value="ID">Indonesia (Seluruh)</option>
                                    <option value="ID-JK">Jakarta Raya</option>
                                    <option value="MY">Malaysia</option>
                                    <option value="SG">Singapura</option>
                                </select>
                            </div>

                            <div class="mb-2">
                                <label class="label-premium text-info"><i class="fa-solid fa-key me-1"></i> KATA KUNCI PENCARIAN (KEYWORDS) *</label>
                                <textarea name="keywords" class="form-control input-ads py-2 text-info" rows="3" placeholder="top up mlbb murah, beli diamond mobile legend, dq store top up..." required></textarea>
                                <div class="small text-dim mt-1"><i class="fa-solid fa-circle-info"></i> Pisahkan dengan koma. Ini adalah kata yang diketik target pembeli Anda di Google.</div>
                            </div>
                        </div>

                        <div class="card-ads border-top border-3 mb-4" style="border-color: #FBBC05 !important;">
                            <h6 class="text-white fw-bold mb-4"><i class="fa-solid fa-pen-nib me-2" style="color:#FBBC05;"></i> 3. Desain Teks Iklan (Copywriting)</h6>
                            
                            <div class="mb-4">
                                <label class="label-premium">FINAL URL (LINK WEBSITE ANDA) *</label>
                                <input type="url" name="ad_link" id="liveUrl" class="form-control input-ads py-2 text-primary" placeholder="https://dqstore.xyz/" required>
                            </div>
                            
                            <hr class="border-secondary opacity-25 my-4">
                            <p class="text-dim small mb-3">Google membutuhkan minimal 3 Headline singkat (Maks 30 huruf) untuk dirotasi secara otomatis mencari performa terbaik.</p>

                            <div class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <label class="label-premium">HEADLINE 1 *</label>
                                    <input type="text" name="headline_1" id="liveH1" class="form-control input-ads py-2" placeholder="Top Up MLBB Murah" maxlength="30" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="label-premium">HEADLINE 2 *</label>
                                    <input type="text" name="headline_2" id="liveH2" class="form-control input-ads py-2" placeholder="Proses Detik Otomatis" maxlength="30" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="label-premium">HEADLINE 3 *</label>
                                    <input type="text" name="headline_3" id="liveH3" class="form-control input-ads py-2" placeholder="Aman & Terpercaya" maxlength="30" required>
                                </div>
                            </div>

                            <p class="text-dim small mb-3">Masukkan 2 Deskripsi panjang (Maks 90 huruf) untuk meyakinkan pembeli.</p>
                            
                            <div class="mb-3">
                                <label class="label-premium">DESKRIPSI 1 *</label>
                                <input type="text" name="desc_1" id="liveD1" class="form-control input-ads py-2" placeholder="Platform top up game termurah se-Indonesia. Buka 24 Jam nonstop." maxlength="90" required>
                            </div>
                            <div class="mb-2">
                                <label class="label-premium">DESKRIPSI 2</label>
                                <input type="text" name="desc_2" id="liveD2" class="form-control input-ads py-2" placeholder="Banyak diskon menarik menanti Anda. Klik untuk beli sekarang!" maxlength="90">
                            </div>
                        </div>

                        <button type="submit" name="kirim_ads" class="btn btn-publish w-100 fw-bold py-3 fs-5 mb-5 mb-lg-0">
                            <i class="fa-solid fa-rocket me-2"></i> LUNCURKAN IKLAN KE GOOGLE
                        </button>
                    </form>
                </div>

                <div class="col-lg-5">
                    <div class="sticky-top" style="top: 100px; z-index: 5;">
                        <h6 class="fw-bold mb-3 text-uppercase text-center" style="color: #94a3b8; letter-spacing: 1px;">
                            <i class="fa-brands fa-google me-2 text-primary"></i> Live Search Preview
                        </h6>
                        
                        <div class="g-preview-wrapper">
                            <div class="g-preview-card">
                                <div class="g-top-row">
                                    <div class="g-favicon">
                                        <i class="fa-solid fa-globe text-dark" style="font-size: 14px;"></i>
                                    </div>
                                    <div>
                                        <span class="g-brand-name" id="prevBrandName">DQ Store</span>
                                        <span class="g-display-url" id="prevDisplayUrl">https://dqstore.xyz</span>
                                    </div>
                                </div>
                                
                                <span class="g-sponsor-tag">Bersponsor</span>
                                
                                <div class="g-title" id="prevTitle">
                                    Top Up MLBB Murah | Proses Detik Otomatis | Aman & Terpercaya
                                </div>
                                
                                <div class="g-description" id="prevDesc">
                                    Platform top up game termurah se-Indonesia. Buka 24 Jam nonstop. Banyak diskon menarik menanti Anda. Klik untuk beli sekarang!
                                </div>
                            </div>
                        </div>
                        
                        <div class="text-dim small text-center mt-4 px-3">
                            <i class="fa-solid fa-circle-check text-success me-1"></i> Preview ini mensimulasikan tampilan iklan pada hasil pencarian Google Dark Mode.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="riwayat" role="tabpanel">
            <div class="card-ads">
                <h5 class="text-white fw-bold mb-4">Riwayat Kampanye Google Search</h5>
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle border-secondary" style="--bs-table-bg: transparent;">
                        <thead>
                            <tr class="text-secondary small" style="border-bottom: 2px solid rgba(255,255,255,0.1);">
                                <th class="py-3">TANGGAL</th>
                                <th class="py-3">NAMA KAMPANYE</th>
                                <th class="py-3">BUDGET (RP)</th>
                                <th class="py-3">KEYWORDS UTAMA</th>
                                <th class="py-3">STATUS</th>
                                <th class="py-3 text-end">AKSI</th>
                            </tr>
                        </thead>
                        <tbody style="border-top: none;">
                            <?php foreach($data_riwayat as $row): ?>
                            <tr style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                                <td class="small py-3 text-dim"><?= date('d/m/y H:i', strtotime($row['dibuat_pada'] ?? 'now')) ?></td>
                                <td class="fw-bold text-white py-3"><?= htmlspecialchars($row['nama_kampanye'] ?? '') ?></td>
                                <td class="text-success fw-bold py-3"><?= number_format($row['budget'] ?? 0,0,',','.') ?></td>
                                <td class="py-3 text-info small" style="max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                    <?= htmlspecialchars($row['target_interest'] ?? 'Broad') ?>
                                </td>
                                <td class="py-3">
                                    <span class="badge px-3 py-2 rounded-pill fw-bold" style="background: rgba(245, 158, 11, 0.2); color: #fbd38d; border: 1px solid rgba(245, 158, 11, 0.4);"><i class="fa-solid fa-satellite-dish me-1"></i> <?= htmlspecialchars($row['status']) ?></span>
                                </td>
                                <td class="text-nowrap py-3 text-end">
                                    <form action="" method="POST" class="d-inline" onsubmit="return confirm('Hapus draft iklan Google ini?');">
                                        <input type="hidden" name="id_hapus" value="<?= $row['id'] ?>">
                                        <button type="submit" name="hapus_riwayat" class="btn btn-sm btn-outline-danger rounded-pill px-3" title="Hapus"><i class="fa-solid fa-trash-can"></i> Hapus</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(empty($data_riwayat)): ?>
                                <tr><td colspan="6" class="text-center text-dim py-5"><i class="fa-brands fa-google fs-1 mb-3 d-block opacity-50"></i> Belum ada draft iklan Google Search.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const inputUrl = document.getElementById('liveUrl');
    const inputH1 = document.getElementById('liveH1');
    const inputH2 = document.getElementById('liveH2');
    const inputH3 = document.getElementById('liveH3');
    const inputD1 = document.getElementById('liveD1');
    const inputD2 = document.getElementById('liveD2');

    const prevDisplayUrl = document.getElementById('prevDisplayUrl');
    const prevBrandName = document.getElementById('prevBrandName');
    const prevTitle = document.getElementById('prevTitle');
    const prevDesc = document.getElementById('prevDesc');

    function updateTitle() {
        let h1 = inputH1.value || 'Top Up MLBB Murah';
        let h2 = inputH2.value || 'Proses Detik Otomatis';
        let h3 = inputH3.value || 'Aman & Terpercaya';
        
        let fullTitle = h1;
        if(inputH2.value) fullTitle += ' | ' + h2;
        if(inputH3.value) fullTitle += ' | ' + h3;
        
        prevTitle.textContent = fullTitle;
    }

    function updateDesc() {
        let d1 = inputD1.value || 'Platform top up game termurah se-Indonesia. Buka 24 Jam nonstop.';
        let d2 = inputD2.value || 'Banyak diskon menarik menanti Anda. Klik untuk beli sekarang!';
        
        prevDesc.textContent = d1 + ' ' + d2;
    }

    inputH1.addEventListener('input', updateTitle);
    inputH2.addEventListener('input', updateTitle);
    inputH3.addEventListener('input', updateTitle);
    
    inputD1.addEventListener('input', updateDesc);
    inputD2.addEventListener('input', updateDesc);

    inputUrl.addEventListener('input', function() {
        try {
            if (this.value) {
                let url = new URL(this.value);
                let hostname = url.hostname.replace('www.', '');
                
                // Format display URL: Kapital di huruf pertama tiap kata
                let brandWords = hostname.split('.')[0].split('-');
                let brandName = brandWords.map(word => word.charAt(0).toUpperCase() + word.slice(1)).join(' ');
                
                prevBrandName.textContent = brandName || 'Situs Web';
                prevDisplayUrl.textContent = url.origin;
            } else {
                prevBrandName.textContent = 'DQ Store';
                prevDisplayUrl.textContent = 'https://dqstore.xyz';
            }
        } catch (e) {
            prevBrandName.textContent = 'DQ Store';
            prevDisplayUrl.textContent = 'https://dqstore.xyz';
        }
    });
});
</script>

<?php include 'footer.php'; ?>