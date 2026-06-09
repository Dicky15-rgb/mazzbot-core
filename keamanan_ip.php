<?php
session_start();
if (!isset($_SESSION['log_masuk'])) {
    header("Location: login.php");
    exit;
}
require 'koneksi.php';

$username = $_SESSION['username'];
$ip_sekarang = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
$pesan = '';

// TAMPILKAN PERINGATAN MERAH JIKA MEREKA DIPAKSA MASUK KE SINI OLEH HEADER
if (isset($_GET['wajib_ip']) && $_GET['wajib_ip'] == 1) {
    $pesan = "<div class='alert alert-danger d-flex align-items-center mb-4 shadow-lg' style='background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.5); color: #fca5a5; border-radius: 16px; padding: 20px;'><i class='fa-solid fa-lock fs-1 me-4' style='color: #ef4444;'></i> <div><h6 class='fw-bolder mb-1 text-white' style='letter-spacing: 1px;'>TINDAKAN DIPERLUKAN SEKARANG!</h6><span style='font-size: 0.9rem;'>Sistem mendeteksi Akun Anda belum terlindungi. Anda <b>WAJIB</b> menyimpan IP jaringan Anda saat ini dengan mengklik tombol <b>SIMPAN</b> di bawah sebelum dapat menggunakan menu MazzBot lainnya.</span></div></div>";
}

// Ambil data IP pengguna yang sedang login
$query = $conn->query("SELECT whitelist_ip, role FROM pengguna WHERE username = '$username'");
$row = $query->fetch_assoc();
$ip_tersimpan = $row['whitelist_ip'];
$is_admin = ($row['role'] === 'admin');

// Konversi string IP ke dalam array dan bersihkan spasi
$allowed_ips = empty($ip_tersimpan) ? [] : array_map('trim', explode(',', $ip_tersimpan));

// Proses Tambah / Hapus Spesifik IP
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['tambah_ip'])) {
        $ip_baru = trim($conn->real_escape_string($_POST['ip_address']));
        
        if (!empty($ip_baru) && !in_array($ip_baru, $allowed_ips)) {
            $allowed_ips[] = $ip_baru; // Tambahkan IP baru ke array
            $new_ip_string = implode(',', $allowed_ips); // Gabungkan kembali dengan koma
            
            $conn->query("UPDATE pengguna SET whitelist_ip = '$new_ip_string' WHERE username = '$username'");
            $pesan = "<div class='alert alert-success d-flex align-items-center mb-4 shadow-sm' style='background: rgba(34, 197, 94, 0.15); border: 1px solid rgba(34, 197, 94, 0.3); color: #86efac; border-radius: 12px;'><i class='fa-solid fa-circle-check me-2 fs-5'></i> <div>IP <b>$ip_baru</b> berhasil ditambahkan ke daftar perlindungan.</div></div>";
        } else {
            $pesan = "<div class='alert alert-warning d-flex align-items-center mb-4 shadow-sm' style='background: rgba(245, 158, 11, 0.15); border: 1px solid rgba(245, 158, 11, 0.3); color: #fde68a; border-radius: 12px;'><i class='fa-solid fa-circle-exclamation me-2 fs-5'></i> <div>IP tersebut sudah ada di dalam daftar!</div></div>";
        }
    } elseif (isset($_POST['hapus_ip_spesifik'])) {
        $ip_hapus = trim($_POST['ip_target']);
        
        // Cari IP di dalam array dan hapus jika ketemu
        if (($key = array_search($ip_hapus, $allowed_ips)) !== false) {
            unset($allowed_ips[$key]);
            
            // Jika array kosong, set ke NULL. Jika masih ada isi, gabungkan lagi.
            $new_ip_string = empty($allowed_ips) ? NULL : implode(',', $allowed_ips);
            
            if ($new_ip_string === NULL) {
                $conn->query("UPDATE pengguna SET whitelist_ip = NULL WHERE username = '$username'");
            } else {
                $conn->query("UPDATE pengguna SET whitelist_ip = '$new_ip_string' WHERE username = '$username'");
            }
            $pesan = "<div class='alert alert-info d-flex align-items-center mb-4 shadow-sm' style='background: rgba(0, 229, 255, 0.1); border: 1px solid rgba(0, 229, 255, 0.3); color: #cffafe; border-radius: 12px;'><i class='fa-solid fa-trash me-2 fs-5'></i> <div>IP <b>$ip_hapus</b> berhasil dihapus dari daftar.</div></div>";
        }
    }
}

// Masukkan header DAN sidebar
include 'header.php';
include 'sidebar.php'; 
?>

<!-- === PERBAIKAN TATA LETAK MENGGUNAKAN CSS KUSTOM === -->
<style>
    .kustom-layout-ip {
        margin-left: 260px; /* Geser konten menjauh dari sidebar (PC) */
        padding-top: 100px; /* Turunkan konten agar tidak tertutup header */
        padding-bottom: 50px;
        min-height: 100vh;
    }
    /* Mode HP: Margin kiri dihapus agar konten full screen */
    @media (max-width: 991.98px) {
        .kustom-layout-ip {
            margin-left: 0;
            padding-top: 85px; 
        }
    }
</style>

<!-- BUNGKUS UTAMA DENGAN CLASS KUSTOM -->
<div class="kustom-layout-ip main-content content-wrapper page-content">
    <div class="container-fluid px-4">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bolder mb-1 text-white" style="letter-spacing: 0.5px;">Keamanan IP</h3>
                <p class="text-secondary mb-0" style="font-size: 0.95rem;">Kelola daftar Multi-IP yang diizinkan untuk mengakses akun Anda.</p>
            </div>
        </div>

        <?= $pesan ?>

        <?php if ($is_admin): ?>
            <div class="alert alert-warning d-flex align-items-center mb-4 shadow-sm" style="background: rgba(245, 158, 11, 0.1); border: 1px dashed rgba(245, 158, 11, 0.4); color: #fde68a; border-radius: 16px; padding: 20px;">
                <i class="fa-solid fa-user-shield me-3" style="font-size: 2.5rem; color: #f59e0b;"></i>
                <div>
                    <h6 class="fw-bold mb-1" style="color: #fcd34d;">Pemberitahuan Khusus Admin (Bypass Mode)</h6>
                    <span style="font-size: 0.9rem; opacity: 0.9;">Sebagai Administrator utama, sistem pemblokiran IP ini tidak berlaku untuk akun Anda. Anda bebas mengakses panel ini dari lokasi dan perangkat mana pun.</span>
                </div>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- KOLOM KIRI: Manajemen IP -->
            <div class="col-lg-7">
                <div class="card border-0 shadow-lg h-100" style="background: #111827; border-radius: 20px; overflow: hidden;">
                    <div class="card-header border-0 py-3" style="background: rgba(255,255,255,0.02); border-bottom: 1px solid rgba(255,255,255,0.05) !important;">
                        <div class="d-flex justify-content-between align-items-center">
                            <h6 class="fw-bold m-0" style="color: #00E5FF; letter-spacing: 0.5px;">
                                <i class="fa-solid fa-network-wired me-2"></i>Daftar IP Terdaftar
                            </h6>
                            <span class="badge" style="background: rgba(255,255,255,0.1); color: #cbd5e1; font-weight: 600; padding: 6px 12px; border-radius: 8px;">
                                IP Anda: <span class="text-white"><?= $ip_sekarang ?></span>
                            </span>
                        </div>
                    </div>
                    
                    <div class="card-body p-4">
                        <?php if (empty($allowed_ips)): ?>
                            <div class="p-4 text-center rounded-3 mb-4" style="background: rgba(239, 68, 68, 0.05); border: 1px dashed rgba(239, 68, 68, 0.3);">
                                <div class="mb-3">
                                    <i class="fa-solid fa-unlock-keyhole" style="font-size: 3rem; color: #fca5a5;"></i>
                                </div>
                                <h6 class="fw-bold text-white mb-2">Akun Tidak Terlindungi</h6>
                                <p class="text-secondary mb-0" style="font-size: 0.85rem; max-width: 400px; margin: 0 auto;">Belum ada IP yang dikunci. Saat ini akun Anda dapat diakses dari jaringan Wi-Fi atau seluler mana pun oleh siapa saja yang mengetahui sandi Anda.</p>
                            </div>
                        <?php else: ?>
                            <div class="mb-4">
                                <div class="d-flex flex-column gap-2">
                                    <?php foreach ($allowed_ips as $ip): ?>
                                        <div class="d-flex justify-content-between align-items-center p-3 rounded-3" style="background: #1f2937; border: 1px solid #374151; transition: all 0.3s ease;">
                                            <div class="d-flex align-items-center">
                                                <div class="d-flex align-items-center justify-content-center rounded-circle me-3" style="width: 40px; height: 40px; background: rgba(52, 211, 153, 0.1); color: #34d399;">
                                                    <i class="fa-solid fa-check"></i>
                                                </div>
                                                <div>
                                                    <div class="fw-bold text-white" style="font-size: 1rem; letter-spacing: 0.5px;"><?= $ip ?></div>
                                                    <?php if($ip == $ip_sekarang): ?>
                                                        <span style="font-size: 0.75rem; color: #10b981; font-weight: 600;"><i class="fa-solid fa-circle text-success me-1" style="font-size: 0.5rem;"></i>Sedang Digunakan</span>
                                                    <?php else: ?>
                                                        <span style="font-size: 0.75rem; color: #6b7280; font-weight: 600;"><i class="fa-solid fa-circle text-secondary me-1" style="font-size: 0.5rem;"></i>Offline</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            
                                            <form method="POST" class="m-0" onsubmit="return confirm('Apakah Anda yakin ingin MENCABUT izin akses untuk IP <?= $ip ?> ini?');">
                                                <input type="hidden" name="ip_target" value="<?= $ip ?>">
                                                <button type="submit" name="hapus_ip_spesifik" class="btn btn-sm shadow-none" style="background: rgba(239, 68, 68, 0.1); color: #ef4444; border-radius: 8px; padding: 6px 12px; font-weight: 600;" onmouseover="this.style.background='#ef4444'; this.style.color='#fff';" onmouseout="this.style.background='rgba(239, 68, 68, 0.1)'; this.style.color='#ef4444';">
                                                    <i class="fa-solid fa-xmark me-1"></i> Cabut
                                                </button>
                                            </form>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <hr style="border-color: rgba(255,255,255,0.05); margin: 30px 0;">

                        <form method="POST">
                            <label class="form-label text-white small fw-bolder mb-3" style="letter-spacing: 1px;"><i class="fa-solid fa-plus-circle text-primary me-2"></i>TAMBAHKAN AKSES IP BARU</label>
                            <div class="input-group input-group-lg shadow-sm" style="border-radius: 12px; overflow: hidden;">
                                <span class="input-group-text border-0" style="background: #1f2937; color: #94a3b8;"><i class="fa-solid fa-wifi"></i></span>
                                <input type="text" name="ip_address" class="form-control border-0 shadow-none text-white fw-bold" value="<?= $ip_sekarang ?>" required placeholder="Contoh: 192.168.1.1" style="background: #1f2937; font-size: 0.95rem;">
                                <button type="submit" name="tambah_ip" class="btn fw-bolder px-4" style="background: linear-gradient(135deg, #00E5FF 0%, #0077ff 100%); color: #fff; border: none; letter-spacing: 1px;">
                                    SIMPAN
                                </button>
                            </div>
                            <div class="form-text mt-2" style="color: #64748b; font-size: 0.8rem;">Sistem otomatis mendeteksi IP Anda saat ini. Anda juga bisa mengetik IP lain secara manual.</div>
                        </form>

                    </div>
                </div>
            </div>
            
            <!-- KOLOM KANAN: Edukasi -->
            <div class="col-lg-5">
                <div class="card border-0 shadow-lg h-100" style="background: #111827; border-radius: 20px;">
                    <div class="card-body p-4 p-xl-5">
                        <div class="mb-4">
                            <div class="d-inline-flex align-items-center justify-content-center rounded-3 mb-3" style="width: 48px; height: 48px; background: rgba(59, 130, 246, 0.1); color: #3b82f6;">
                                <i class="fa-solid fa-shield-halved fs-4"></i>
                            </div>
                            <h5 class="fw-bold text-white mb-2">Cara Kerja Keamanan IP</h5>
                            <p class="text-secondary" style="font-size: 0.9rem; line-height: 1.6;">
                                Fitur ini adalah pengaman lapis baja untuk akun Anda. Sistem akan memblokir secara otomatis siapapun yang mencoba login dari luar daftar IP yang Anda masukkan di samping, <b>bahkan jika mereka mengetahui username dan password Anda.</b>
                            </p>
                        </div>

                        <div class="p-4 rounded-3" style="background: #1f2937; border-left: 4px solid #f59e0b;">
                            <h6 class="fw-bold text-white mb-3"><i class="fa-solid fa-lightbulb text-warning me-2"></i>Tips & Saran Penggunaan</h6>
                            <ul class="text-secondary m-0 ps-3" style="font-size: 0.85rem; line-height: 1.7;">
                                <li class="mb-2">Sangat disarankan untuk mendaftarkan IP statis (seperti Wi-Fi Kantor, Komputer Server, atau Wi-Fi Rumah).</li>
                                <li class="mb-2">Hindari mendaftarkan IP dari paket data seluler (HP), karena IP seluler selalu berubah-ubah setiap kali mode pesawat dinyalakan.</li>
                                <li>Jika suatu saat Anda terkunci dari luar karena jaringan berubah, segera hubungi <b>Tim Support MazzBot</b> untuk mereset kunci IP Anda.</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
    </div>
</div>

<?php 
// Masukkan footer dari file utama kamu
include 'footer.php'; 
?>