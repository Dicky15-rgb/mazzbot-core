<?php
session_start();
require 'koneksi.php';

// Cuma Admin yang boleh akses
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') { 
    header("Location: dashboard.php"); 
    exit; 
}

$pesan = '';
$profil_pusat = null;

// Nilai default untuk ditampilkan di form (Biar nggak capek ngetik ulang)
$val_api_id = $_POST['api_id'] ?? '40330';
$val_api_key = $_POST['api_key'] ?? 'ijmpdt-hflwmd-hypzu3-ap6yfq-i1eskd';
$val_margin = $_POST['margin'] ?? '25'; // Default margin 25%

// JIKA TOMBOL CEK PROFIL ATAU SINKRON DIKLIK
if (isset($_POST['cek_profil']) || isset($_POST['sinkron_layanan'])) {
    $api_id  = trim($_POST['api_id']);
    $api_key = trim($_POST['api_key']);
    $margin_persen = (float)$_POST['margin'];

    // =========================================================
    // 1. CEK PROFIL & SALDO DARI MEDANPEDIA
    // =========================================================
    $ch_prof = curl_init();
    curl_setopt($ch_prof, CURLOPT_URL, 'https://api.medanpedia.co.id/profile');
    curl_setopt($ch_prof, CURLOPT_POST, 1);
    curl_setopt($ch_prof, CURLOPT_POSTFIELDS, http_build_query(['api_id' => $api_id, 'api_key' => $api_key]));
    curl_setopt($ch_prof, CURLOPT_RETURNTRANSFER, true);
    
    // 🚀 FIX ERROR IPV6 DITOLAK PUSAT: Paksa VPS pakai IPv4
    curl_setopt($ch_prof, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
    
    curl_setopt($ch_prof, CURLOPT_SSL_VERIFYHOST, 0); 
    curl_setopt($ch_prof, CURLOPT_SSL_VERIFYPEER, 0); 
    $res_prof = curl_exec($ch_prof); 
    curl_close($ch_prof);

    $data_profil = json_decode($res_prof, true);

    // JIKA API BENAR DAN DITERIMA PUSAT
    if ($data_profil && isset($data_profil['status']) && $data_profil['status'] == true) {
        $profil_pusat = $data_profil['data'];
        
        // =========================================================
        // 2. JIKA YANG DIKLIK ADALAH TOMBOL SINKRONISASI
        // =========================================================
        if (isset($_POST['sinkron_layanan'])) {
            $margin_multiplier = 1 + ($margin_persen / 100);

            $ch_serv = curl_init();
            curl_setopt($ch_serv, CURLOPT_URL, 'https://api.medanpedia.co.id/services');
            curl_setopt($ch_serv, CURLOPT_POST, 1);
            curl_setopt($ch_serv, CURLOPT_POSTFIELDS, http_build_query(['api_id' => $api_id, 'api_key' => $api_key]));
            curl_setopt($ch_serv, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch_serv, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4); // FIX IPv4
            curl_setopt($ch_serv, CURLOPT_SSL_VERIFYHOST, 0); 
            curl_setopt($ch_serv, CURLOPT_SSL_VERIFYPEER, 0); 
            $res_serv = curl_exec($ch_serv); 
            curl_close($ch_serv);

            $data_pusat = json_decode($res_serv, true);

            if ($data_pusat && isset($data_pusat['status']) && $data_pusat['status'] == true) {
                // Kosongkan tabel lama
                $conn->query("TRUNCATE TABLE smm_services");
                
                $sukses = 0;
                foreach ($data_pusat['data'] as $l) {
                    $id = $l['id'];
                    $kategori = $conn->real_escape_string($l['category']);
                    $nama = $conn->real_escape_string($l['name']);
                    $modal = $l['price'];
                    $jual = $modal * $margin_multiplier; // Harga jual otomatis naik sesuai form
                    $min = $l['min'];
                    $max = $l['max'];

                    $conn->query("INSERT INTO smm_services (service_id, category, name, harga_modal, harga_jual, min_order, max_order) 
                                  VALUES ('$id', '$kategori', '$nama', '$modal', '$jual', '$min', '$max')");
                    $sukses++;
                }
                $pesan = "<div class='alert alert-success fw-bold animasi-muncul' style='background: rgba(16, 185, 129, 0.15); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.4); border-radius: 12px;'><i class='fa-solid fa-circle-check me-2'></i> SUKSES! $sukses Layanan berhasil ditarik dengan margin +$margin_persen%.</div>";
            } else {
                $error_msg = $data_pusat['data'] ?? 'Gagal tarik layanan pusat.';
                $pesan = "<div class='alert alert-danger fw-bold animasi-muncul' style='background: rgba(239, 68, 68, 0.15); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.4); border-radius: 12px;'><i class='fa-solid fa-triangle-exclamation me-2'></i> GAGAL SINKRON: $error_msg</div>";
            }
        }
    } else {
        // JIKA API SALAH ATAU DITOLAK PUSAT
        $error_msg = $data_profil['data'] ?? 'Koneksi ke API Medanpedia Gagal.';
        if (is_array($error_msg)) $error_msg = json_encode($error_msg); // Jaga-jaga balasan array
        $pesan = "<div class='alert alert-danger fw-bold animasi-muncul' style='background: rgba(239, 68, 68, 0.15); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.4); border-radius: 12px;'><i class='fa-solid fa-triangle-exclamation me-2'></i> DITOLAK PUSAT: $error_msg</div>";
    }
}

include 'header.php'; 
include 'sidebar.php'; 
?>

<style>
    @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    .animasi-muncul { animation: fadeUp 0.6s ease-out forwards; }

    .glass-card { 
        background: linear-gradient(145deg, rgba(15, 23, 42, 0.7), rgba(15, 23, 42, 0.4)); 
        backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px);
        border: 1px solid rgba(255, 255, 255, 0.05); 
        border-radius: 24px; padding: 30px; 
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3); 
        margin-bottom: 25px;
    }
    
    .input-dark { 
        background: rgba(0, 0, 0, 0.4) !important; 
        border: 1px solid rgba(255, 255, 255, 0.08) !important; 
        color: #f8fafc !important; border-radius: 14px; padding: 14px 18px; 
        font-family: monospace; font-size: 1rem;
    }
    .input-dark:focus { border-color: #00f2fe !important; box-shadow: 0 0 0 4px rgba(0, 242, 254, 0.15) !important; }
    
    .addon-dark {
        background: rgba(0,0,0,0.6); border: 1px solid rgba(255,255,255,0.08); border-right: none; color: #94a3b8; border-radius: 14px 0 0 14px; padding: 0 20px; font-weight: bold;
    }

    .btn-cek {
        background: rgba(255, 255, 255, 0.05); color: #fff; border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 14px; padding: 15px; font-weight: 700; transition: 0.3s;
    }
    .btn-cek:hover { background: rgba(0, 242, 254, 0.1); border-color: #00f2fe; color: #00f2fe; }

    .btn-sinkron {
        background: linear-gradient(135deg, #00f2fe 0%, #4facfe 100%); color: #0f172a; border-radius: 14px; border: none; padding: 15px; font-weight: 900; letter-spacing: 1px; transition: 0.3s; box-shadow: 0 10px 20px rgba(0, 242, 254, 0.3); text-transform: uppercase;
    }
    .btn-sinkron:hover { transform: translateY(-3px); box-shadow: 0 15px 30px rgba(0, 242, 254, 0.5); color: #fff; }

    .profil-box {
        background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(16, 185, 129, 0.02) 100%);
        border: 1px solid rgba(16, 185, 129, 0.3); border-radius: 20px; padding: 25px;
        display: flex; align-items: center; justify-content: space-between; margin-bottom: 25px;
    }
</style>

<div class="main-wrapper">
    <div class="mb-4 d-flex justify-content-between align-items-center animasi-muncul">
        <div>
            <h3 class="fw-bold text-white mb-1"><i class="fa-solid fa-satellite-dish text-info me-2"></i> Pusat Sinkronisasi SMM</h3>
            <p class="text-dim small mb-0">Tarik data layanan & harga secara otomatis dari API Provider.</p>
        </div>
    </div>

    <?= $pesan ?>

    <?php if ($profil_pusat): ?>
    <div class="profil-box animasi-muncul">
        <div class="d-flex align-items-center">
            <div class="bg-dark rounded-circle p-3 me-3" style="border: 2px solid #10b981; box-shadow: 0 0 15px rgba(16,185,129,0.3);">
                <i class="fa-solid fa-user-tie text-success fs-3"></i>
            </div>
            <div>
                <div class="text-dim small fw-bold text-uppercase" style="letter-spacing: 1px;">Akun Terhubung</div>
                <h4 class="text-white fw-bold mb-0"><?= $profil_pusat['username'] ?? 'Tamu' ?></h4>
            </div>
        </div>
        <div class="text-end">
            <div class="text-dim small fw-bold text-uppercase" style="letter-spacing: 1px;">Sisa Saldo Pusat</div>
            <h2 class="fw-bolder mb-0" style="color: #10b981; letter-spacing: -1px;">Rp <?= number_format($profil_pusat['balance'] ?? 0, 0, ',', '.') ?></h2>
        </div>
    </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="glass-card animasi-muncul">
                <form action="" method="POST">
                    
                    <div class="mb-4">
                        <label class="form-label text-dim small fw-bold mb-2">API ID PROVIDER</label>
                        <input type="text" name="api_id" class="form-control input-dark" value="<?= $val_api_id ?>" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label text-dim small fw-bold mb-2">API KEY PROVIDER</label>
                        <input type="text" name="api_key" class="form-control input-dark" value="<?= $val_api_key ?>" required>
                    </div>

                    <div class="mb-5">
                        <label class="form-label text-dim small fw-bold mb-2">MARKUP / KEUNTUNGAN HARGA JUAL (%)</label>
                        <div class="input-group">
                            <input type="number" step="0.1" name="margin" class="form-control input-dark border-end-0" value="<?= $val_margin ?>" required>
                            <span class="input-group-text addon-dark border-start-0" style="background: rgba(0,0,0,0.4);"><i class="fa-solid fa-percent text-info"></i></span>
                        </div>
                        <div class="form-text text-dim mt-2" style="font-size: 0.8rem;"><i class="fa-solid fa-circle-info me-1 text-info"></i> Harga Jual = Harga Modal + Margin Keuntungan. Contoh isi <b>25</b> untuk untung 25%.</div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <button type="submit" name="cek_profil" class="btn w-100 btn-cek">
                                <i class="fa-solid fa-magnifying-glass me-2"></i> Cek Profil & Saldo
                            </button>
                        </div>
                        <div class="col-md-6">
                            <button type="submit" name="sinkron_layanan" class="btn w-100 btn-sinkron" onclick="return confirm('Ini akan menghapus seluruh data layanan SMM lama dan menggantinya dengan yang baru dari Pusat. Lanjutkan?');">
                                <i class="fa-solid fa-cloud-arrow-down me-2"></i> Tarik Layanan SMM
                            </button>
                        </div>
                    </div>

                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>