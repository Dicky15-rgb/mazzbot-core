<?php 
session_start();
require 'koneksi.php';

if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }

include 'header.php'; 
include 'sidebar.php'; 

$username_aktif = $_SESSION['username'];
$role_user = $_SESSION['role'] ?? 'user';
$level_user = $_SESSION['level'] ?? 'free';
$pesan_status = '';

// CEK SISA KUOTA (Jika FREE maks 2 pending)
$q_pending = $conn->query("SELECT count(*) as c FROM jadwal_post WHERE pemilik='$username_aktif' AND status='pending'");
$pending_count = $q_pending->fetch_assoc()['c'];

$is_unlimited = ($level_user == 'pro' || $role_user == 'admin');
$sisa_kuota = $is_unlimited ? 'Unlimited' : (2 - $pending_count);

if (isset($_POST['simpan_jadwal'])) {
    if (!$is_unlimited && $sisa_kuota <= 0) {
        $pesan_status = "<div class='alert alert-danger fw-bold shadow-sm'><i class='fa-solid fa-triangle-exclamation me-2'></i> Kuota antrean penuh! Tunggu hingga terkirim atau Upgrade ke PRO.</div>";
    } else {
        $platform = $conn->real_escape_string($_POST['platform']);
        $pesan = $conn->real_escape_string($_POST['pesan']);
        $url_gambar = $conn->real_escape_string($_POST['url_gambar']);
        $waktu_awal = strtotime($_POST['jadwal']); // Ambil waktu dasar (detik)
        $jeda_menit = (int)$_POST['jeda_waktu']; // Ambil jeda waktu

        // Pecah target berdasarkan enter (baris baru)
        $target_mentah = $_POST['target_url'];
        $list_target = explode("\n", str_replace("\r", "", $target_mentah));
        $list_target = array_filter(array_map('trim', $list_target)); // Bersihkan baris kosong

        $urutan = 0;
        $sukses_simpan = 0;

        // Looping untuk eksekusi multi-grup
        foreach ($list_target as $t_url) {
            // Cek limit kuota lagi di dalam loop (untuk user gratis)
            if (!$is_unlimited && $sisa_kuota <= 0) break;

            // Kalkulasi jadwal: Waktu Awal + (Urutan * Jeda * 60 Detik)
            $jadwal_kirim = $waktu_awal + ($urutan * $jeda_menit * 60);
            $jadwal_format = date('Y-m-d H:i:s', $jadwal_kirim);
            $t_url_clean = $conn->real_escape_string($t_url);

            $query = "INSERT INTO jadwal_post (pesan, url_gambar, jadwal, platform, target_url, status, pemilik) 
                      VALUES ('$pesan', '$url_gambar', '$jadwal_format', '$platform', '$t_url_clean', 'pending', '$username_aktif')";
            
            if ($conn->query($query)) {
                $sukses_simpan++;
                $pending_count++;
                $sisa_kuota = $is_unlimited ? 'Unlimited' : (2 - $pending_count);
            }
            $urutan++;
        }

        if ($sukses_simpan > 0) {
            $pesan_status = "<div class='alert alert-success fw-bold shadow-sm'><i class='fa-solid fa-check-circle me-2'></i> Berhasil menjadwalkan $sukses_simpan postingan ke antrean!</div>";
        } else {
            $pesan_status = "<div class='alert alert-danger fw-bold shadow-sm'>Gagal memproses antrean. Pastikan data target valid.</div>";
        }
    }
}
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<link rel="stylesheet" type="text/css" href="https://npmcdn.com/flatpickr/dist/themes/dark.css">

<style>
    .custom-select-dark { background-color: rgba(0,0,0,0.5); color: #fff; border: 1px solid rgba(255,255,255,0.15); padding: 12px 15px; border-radius: 8px; }
    .custom-select-dark:focus { background-color: rgba(0,0,0,0.6); border-color: #00E5FF; box-shadow: 0 0 0 0.25rem rgba(0, 229, 255, 0.25); color: #fff; }
    .custom-select-dark option { background-color: #0f172a; color: #fff; padding: 10px; }
    .custom-select-dark optgroup { background-color: #070b14; color: #94a3b8; font-weight: bold; font-style: normal; }
    #jadwal_picker { cursor: pointer; }
</style>

<div class="main-wrapper">
    <div class="mb-4">
        <h3 class="fw-bold text-white mb-1">Jadwalkan Postingan</h3>
        <p class="text-dim small">Buat konten baru dan atur waktu pengiriman massal dengan jeda aman.</p>
    </div>

    <?= $pesan_status ?>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="custom-card border-info" style="background: rgba(18, 25, 40, 0.8);">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold text-white mb-0"><i class="fa-regular fa-calendar-plus text-cyan me-2"></i> Editor Konten</h5>
                    <span class="badge <?= $is_unlimited ? 'bg-success' : ($sisa_kuota > 0 ? 'bg-info text-dark' : 'bg-danger') ?> px-3 py-2" style="letter-spacing: 1px;">
                        Sisa Kuota: <?= $sisa_kuota ?>
                    </span>
                </div>

                <form action="" method="POST">
                    <div class="mb-3">
                        <label class="form-label text-dim small fw-bold">JALUR PENGIRIMAN</label>
                        <select name="platform" class="form-select custom-select-dark" required>
                            <optgroup label="⚡ Jalur Native">
                                <option value="userbot">Telegram (Userbot)</option>
                                <option value="telegram">Telegram Bot</option>
                            </optgroup>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-dim small fw-bold">MULTI TARGET (GRUP / TOPIK)</label>
                        <textarea name="target_url" class="form-control p-3" rows="4" style="background: rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.1); color: #fff;" placeholder="Masukkan target (1 baris = 1 target). Contoh:&#10;https://t.me/grupA/29&#10;-100123456789_30&#10;@grupGeneral" required></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-dim small fw-bold">TEKS / CAPTION</label>
                        <textarea name="pesan" class="form-control p-3" rows="5" style="background: rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.1); color: #fff;" placeholder="Tulis pesan promosi di sini..." required></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-dim small fw-bold">URL GAMBAR (OPSIONAL)</label>
                        <input type="url" name="url_gambar" class="form-control p-3" style="background: rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.1); color: #fff;" placeholder="https://link.com/gambar.jpg">
                    </div>

                    <div class="row">
                        <div class="col-md-8 mb-4">
                            <label class="form-label text-dim small fw-bold">WAKTU START</label>
                            <div class="input-group">
                                <span class="input-group-text" style="background: rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.1); border-right: none; color: #00E5FF;"><i class="fa-regular fa-clock"></i></span>
                                <input type="text" id="jadwal_picker" name="jadwal" class="form-control p-3" style="background: rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.1); border-left: none; color: #fff;" placeholder="Kapan pesan pertama dikirim?" required>
                            </div>
                        </div>
                        <div class="col-md-4 mb-4">
                            <label class="form-label text-dim small fw-bold">JEDA (MENIT)</label>
                            <input type="number" name="jeda_waktu" class="form-control p-3" style="background: rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.1); color: #fff;" value="5" min="0" required>
                        </div>
                    </div>

                    <button type="submit" name="simpan_jadwal" class="btn w-100 fw-bold shadow-sm" style="background: linear-gradient(135deg, #00E5FF 0%, #0077ff 100%); color: #fff; padding: 14px; border-radius: 10px; letter-spacing: 1px;" <?= (!$is_unlimited && $sisa_kuota <= 0) ? 'disabled' : '' ?>>
                        <i class="fa-solid fa-paper-plane me-2"></i> JADWALKAN ANTREAN
                    </button>
                </form>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="custom-card h-100" style="background: rgba(255,255,255,0.02);">
                <div class="d-flex align-items-center mb-4">
                    <i class="fa-solid fa-circle-info fa-2x text-info me-3"></i>
                    <h5 class="fw-bold text-white mb-0">Format Target</h5>
                </div>
                <div class="mb-4">
                    <h6 class="text-white fw-bold small">Kirim ke Topik Khusus:</h6>
                    <p class="text-dim small mb-0">Gunakan ID Topik di belakang Grup ID dengan tanda garis bawah (_).<br>Contoh: <code>-10012345678_29</code></p>
                    <p class="text-dim small mt-2 mb-0">Atau gunakan link langsung Topik.<br>Contoh: <code>https://t.me/grup/29</code></p>
                </div>
                <div class="mb-4">
                    <h6 class="text-white fw-bold small">Kirim ke Grup General:</h6>
                    <p class="text-dim small mb-0">Cukup gunakan Username atau ID Grup.<br>Contoh: <code>@grupjualbeli</code> atau <code>-100987654321</code></p>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        flatpickr("#jadwal_picker", {
            enableTime: true,
            dateFormat: "Y-m-d H:i",
            time_24hr: true,
            minDate: "today",
            disableMobile: "true"
        });
    });
</script>

<?php include 'footer.php'; ?>