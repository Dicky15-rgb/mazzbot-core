<?php 
session_start();
require 'koneksi.php';

if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }

$user_aktif = $_SESSION['username'];
$notif = '';

// PROSES TAMBAH AUTO REPLY
if (isset($_POST['tambah_ar'])) {
    $keyword = $conn->real_escape_string(strtolower(trim($_POST['kata_kunci'])));
    $balasan = $conn->real_escape_string(trim($_POST['balasan']));
    $platform = $conn->real_escape_string($_POST['platform']);
    
    if (!empty($keyword) && !empty($balasan)) {
        $conn->query("INSERT INTO auto_reply (pemilik, kata_kunci, balasan, platform, status) VALUES ('$user_aktif', '$keyword', '$balasan', '$platform', 'aktif')");
        $notif = "<div class='alert alert-success fw-bold animasi-slide-down' style='background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(52, 211, 153, 0.4); border-radius: 16px; backdrop-filter: blur(10px);'><i class='fa-solid fa-circle-check me-2 fa-lg'></i> Auto-Reply berhasil dilatih & ditambahkan!</div>";
    }
}

// PROSES HAPUS
if (isset($_GET['hapus'])) {
    $id_hapus = intval($_GET['hapus']);
    $conn->query("DELETE FROM auto_reply WHERE id = $id_hapus AND pemilik = '$user_aktif'");
    header("Location: auto_reply.php"); exit;
}

// PROSES UBAH STATUS (Aktif/Nonaktif)
if (isset($_GET['toggle'])) {
    $id_toggle = intval($_GET['toggle']);
    $q_cek = $conn->query("SELECT status FROM auto_reply WHERE id = $id_toggle AND pemilik = '$user_aktif'");
    if($q_cek && $q_cek->num_rows > 0) {
        $status_skrg = $q_cek->fetch_assoc()['status'];
        $status_baru = ($status_skrg == 'aktif') ? 'nonaktif' : 'aktif';
        $conn->query("UPDATE auto_reply SET status = '$status_baru' WHERE id = $id_toggle AND pemilik = '$user_aktif'");
    }
    header("Location: auto_reply.php"); exit;
}

$q_ar = $conn->query("SELECT * FROM auto_reply WHERE pemilik = '$user_aktif' ORDER BY id DESC");

include 'header.php'; 
include 'sidebar.php'; 
?>

<style>
    /* =======================================================
       ANIMASI SULTAN & UI GLASSMORPHISM
       ======================================================= */
    @keyframes fadeUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes slideDown { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes floatElement { 0% { transform: translateY(0px); } 50% { transform: translateY(-8px); } 100% { transform: translateY(0px); } }

    .animasi-muncul { animation: fadeUp 0.7s cubic-bezier(0.16, 1, 0.3, 1) forwards; opacity: 0; }
    .animasi-slide-down { animation: slideDown 0.5s ease-out forwards; }
    .stagger-1 { animation-delay: 0.1s; }
    .stagger-2 { animation-delay: 0.2s; }
    .stagger-3 { animation-delay: 0.3s; }
    .floating-icon { animation: floatElement 4s ease-in-out infinite; }

    /* PREMIUM GLASSMORPHISM CARDS */
    .glass-card-ar { 
        background: linear-gradient(135deg, rgba(15, 23, 42, 0.8) 0%, rgba(15, 23, 42, 0.5) 100%); 
        backdrop-filter: blur(25px); -webkit-backdrop-filter: blur(25px);
        border: 1px solid rgba(16, 185, 129, 0.15); 
        border-radius: 28px; padding: 35px; 
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5); 
        transition: all 0.4s ease;
        position: relative;
        overflow: hidden;
    }
    .glass-card-ar::before {
        content: ''; position: absolute; top: 0; left: -100%; width: 50%; height: 100%;
        background: linear-gradient(to right, transparent, rgba(255,255,255,0.03), transparent);
        transform: skewX(-20deg); transition: 0.5s;
    }
    .glass-card-ar:hover::before { left: 150%; }
    .glass-card-ar:hover { border-color: rgba(16, 185, 129, 0.4); box-shadow: 0 30px 60px rgba(16, 185, 129, 0.1); transform: translateY(-5px); }

    /* MODERN INPUT TERMINAL STYLE */
    .input-ar { 
        background: rgba(0, 0, 0, 0.6) !important; 
        border: 1px solid rgba(16, 185, 129, 0.2) !important; 
        color: #34d399 !important; border-radius: 16px; padding: 16px 20px; transition: 0.3s;
        font-family: 'Courier New', Courier, monospace; letter-spacing: 0.5px;
    }
    .input-ar::placeholder { color: rgba(255,255,255,0.3); font-family: 'Plus Jakarta Sans', sans-serif; letter-spacing: 0px;}
    .input-ar:focus { border-color: #10b981 !important; background: rgba(0,0,0,0.8) !important; box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.15), inset 0 0 15px rgba(16,185,129,0.1) !important; outline: none;}
    
    select.input-ar option { background: #0f172a; color: #fff; padding: 10px; font-family: 'Plus Jakarta Sans', sans-serif; }

    /* GLOWING BUTTONS */
    .btn-ar { 
        background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: #fff; font-weight: 800; 
        border: none; border-radius: 16px; padding: 16px; transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); 
        letter-spacing: 1px; text-transform: uppercase; font-size: 0.95rem;
        box-shadow: 0 10px 20px rgba(16, 185, 129, 0.3);
    }
    .btn-ar:hover { transform: translateY(-4px) scale(1.02); box-shadow: 0 15px 30px rgba(16, 185, 129, 0.5); color: #fff; }

    /* TABLE SULTAN */
    .table-container { background: rgba(0,0,0,0.2); border-radius: 20px; border: 1px solid rgba(255,255,255,0.05); padding: 5px;}
    .table-dark { --bs-table-bg: transparent; margin-bottom: 0;}
    .table-dark th { color: #64748b; font-size: 0.75rem; letter-spacing: 1.5px; border-bottom: 2px solid rgba(255,255,255,0.05); text-transform: uppercase; padding: 15px 20px; font-weight: 800;}
    .table-dark td { border-bottom: 1px solid rgba(255,255,255,0.03); vertical-align: middle; padding: 20px; transition: all 0.3s ease;}
    .table-dark tr { transition: all 0.3s ease; }
    .table-dark tr:hover td { background: rgba(16, 185, 129, 0.03); transform: scale(1.01); border-radius: 12px;}

    ::-webkit-scrollbar { width: 6px; height: 6px; } 
    ::-webkit-scrollbar-track { background: transparent; }
    ::-webkit-scrollbar-thumb { background: rgba(16,185,129,0.3); border-radius: 10px; }
    ::-webkit-scrollbar-thumb:hover { background: #10b981; }

    .badge-plat { padding: 6px 14px; border-radius: 30px; font-size: 0.75rem; font-weight: 800; letter-spacing: 0.5px; text-transform: uppercase; display: inline-flex; align-items: center; gap: 6px;}
</style>

<div class="main-wrapper" style="padding-bottom: 60px;">
    
    <!-- HEADER -->
    <div class="mb-4 d-flex align-items-center gap-4 animasi-muncul stagger-1">
        <div class="floating-icon" style="width: 75px; height: 75px; border-radius: 20px; background: linear-gradient(135deg, rgba(16,185,129,0.15), rgba(16,185,129,0.05)); border: 1px solid rgba(16,185,129,0.5); display: flex; align-items: center; justify-content: center; box-shadow: 0 0 30px rgba(16,185,129,0.2);">
            <i class="fa-solid fa-brain fa-2x text-success" style="filter: drop-shadow(0 0 8px rgba(16,185,129,0.6));"></i>
        </div>
        <div>
            <h2 class="fw-bold text-white mb-1" style="letter-spacing: -0.5px;">Auto-Reply <span style="color: #10b981;">Manager</span></h2>
            <p class="text-secondary mb-0 fs-6">Latih bot asisten Anda untuk merespon Klien secara instan berdasarkan kata kunci spesifik.</p>
        </div>
    </div>

    <!-- PANDUAN PENGGUNAAN (DIREVISI) -->
    <div class="alert alert-dark mb-5 animasi-muncul stagger-1" style="background: rgba(16, 185, 129, 0.05); border: 1px solid rgba(16, 185, 129, 0.2); border-left: 5px solid #10b981; border-radius: 16px; padding: 20px 25px; backdrop-filter: blur(10px);">
        <h6 class="text-success fw-bold mb-3" style="letter-spacing: 0.5px;"><i class="fa-solid fa-circle-info me-2"></i> Panduan Singkat Menggunakan Auto-Reply</h6>
        <div class="row align-items-center">
            <div class="col-md-4 mb-3 mb-md-0 d-flex align-items-start gap-3">
                <div style="background: #10b981; color: white; width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; flex-shrink: 0;">1</div>
                <div style="font-size: 0.85rem; color: #cbd5e1; line-height: 1.5;">Masukkan <b>Kata Kunci</b>. Contoh: jika Anda mengisi kata <i>"Harga"</i>, bot akan merespon setiap pesan yang mengandung kata tersebut.</div>
            </div>
            <div class="col-md-4 mb-3 mb-md-0 d-flex align-items-start gap-3">
                <div style="background: #10b981; color: white; width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; flex-shrink: 0;">2</div>
                <div style="font-size: 0.85rem; color: #cbd5e1; line-height: 1.5;">Ketik <b>Isi Balasan</b> sesuai kebutuhan Anda. Anda juga bisa memilih apakah respon ini untuk WA, Telegram, atau keduanya.</div>
            </div>
            <div class="col-md-4 d-flex align-items-start gap-3">
                <div style="background: #10b981; color: white; width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; flex-shrink: 0;">3</div>
                <div style="font-size: 0.85rem; color: #cbd5e1; line-height: 1.5;"><b>PENTING:</b> Pastikan tombol <b>Status</b> di dalam tabel menyala (warna hijau) agar bot dapat bekerja membalas pesan Klien secara otomatis.</div>
            </div>
        </div>
    </div>

    <!-- NOTIFIKASI -->
    <div class="animasi-slide-down">
        <?= $notif ?>
    </div>

    <div class="row g-4">
        
        <!-- KOLOM KIRI: FORM TAMBAH -->
        <div class="col-lg-4">
            <div class="glass-card-ar animasi-muncul stagger-2" style="border-top: 5px solid #10b981;">
                <h5 class="text-white fw-bold mb-4 pb-2 border-bottom border-secondary border-opacity-25"><i class="fa-solid fa-plus-circle text-success me-2"></i> Latih Mesin Bot</h5>
                
                <form action="" method="POST">
                    <div class="mb-4">
                        <label class="form-label text-success fw-bold small mb-2" style="letter-spacing: 1px;">KATA KUNCI (KEYWORD)</label>
                        <div class="input-group shadow-sm rounded-4">
                            <span class="input-group-text bg-dark border-0 text-success px-3" style="border-radius: 16px 0 0 16px;"><i class="fa-solid fa-key"></i></span>
                            <input type="text" name="kata_kunci" class="form-control input-ar border-start-0" style="border-radius: 0 16px 16px 0; background: rgba(0,0,0,0.4) !important;" placeholder="Cth: harga, daftar, halo" required autocomplete="off">
                        </div>
                        <div class="mt-2 text-secondary" style="font-size: 0.75rem;"><i class="fa-solid fa-circle-info text-success me-1"></i> Huruf besar/kecil tidak masalah.</div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label text-success fw-bold small mb-2" style="letter-spacing: 1px;">PLATFORM TARGET</label>
                        <select name="platform" class="form-select input-ar" style="cursor: pointer; font-family: 'Plus Jakarta Sans', sans-serif;">
                            <option value="semua">🌐 Semua (WA & Telegram)</option>
                            <option value="wa">🟢 WhatsApp Saja</option>
                            <option value="tg">🔵 Telegram Saja</option>
                        </select>
                    </div>
                    
                    <div class="mb-5">
                        <label class="form-label text-success fw-bold small mb-2" style="letter-spacing: 1px;">ISI BALASAN BOT</label>
                        <textarea name="balasan" class="form-control input-ar" rows="6" style="resize: none; font-family: 'Plus Jakarta Sans', sans-serif;" placeholder="Ketik balasan otomatis bot di sini..." required></textarea>
                    </div>
                    
                    <button type="submit" name="tambah_ar" class="btn btn-ar w-100" onclick="this.innerHTML='<i class=\'fa-solid fa-circle-notch fa-spin me-2\'></i> MENYIMPAN...';">
                        <i class="fa-solid fa-floppy-disk me-2"></i> AKTIFKAN RESPON
                    </button>
                </form>
            </div>
        </div>

        <!-- KOLOM KANAN: TABEL DAFTAR -->
        <div class="col-lg-8">
            <div class="glass-card-ar h-100 animasi-muncul stagger-3 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom border-secondary border-opacity-25">
                    <h5 class="text-white fw-bold mb-0"><i class="fa-solid fa-server text-info me-2"></i> Database Respon Pintar</h5>
                    <div class="spinner-grow spinner-grow-sm text-success" role="status"><span class="visually-hidden">Loading...</span></div>
                </div>
                
                <div class="table-container flex-grow-1">
                    <div class="table-responsive">
                        <table class="table table-dark align-middle">
                            <thead>
                                <tr>
                                    <th width="20%">KATA KUNCI</th>
                                    <th width="40%">BALASAN BOT</th>
                                    <th width="15%" class="text-center">JALUR</th>
                                    <th width="10%" class="text-center">STATUS</th>
                                    <th width="15%" class="text-end">TINDAKAN</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($q_ar && $q_ar->num_rows > 0): ?>
                                    <?php while($ar = $q_ar->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <span class="badge border border-success border-opacity-50 p-2 fs-6 text-success" style="background: rgba(16, 185, 129, 0.1); font-family: 'Courier New', Courier, monospace; letter-spacing: 1px; box-shadow: inset 0 0 10px rgba(16, 185, 129, 0.2);">
                                                <?= htmlspecialchars($ar['kata_kunci']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div style="font-size: 0.85rem; color: #cbd5e1; max-height: 70px; overflow-y: auto; padding-right: 10px; line-height: 1.6;">
                                                <?= nl2br(htmlspecialchars($ar['balasan'])) ?>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <?php if($ar['platform'] == 'semua') echo '<span class="badge-plat" style="background: rgba(255,255,255,0.05); color: #cbd5e1; border: 1px solid rgba(255,255,255,0.2);"><i class="fa-solid fa-globe"></i> Semua</span>'; ?>
                                            <?php if($ar['platform'] == 'wa') echo '<span class="badge-plat" style="background: rgba(16,185,129,0.1); color: #34d399; border: 1px solid rgba(16,185,129,0.4);"><i class="fa-brands fa-whatsapp fa-lg"></i> WA</span>'; ?>
                                            <?php if($ar['platform'] == 'tg') echo '<span class="badge-plat" style="background: rgba(14,165,233,0.1); color: #38bdf8; border: 1px solid rgba(14,165,233,0.4);"><i class="fa-brands fa-telegram fa-lg"></i> TG</span>'; ?>
                                        </td>
                                        <td class="text-center">
                                            <a href="?toggle=<?= $ar['id'] ?>" class="text-decoration-none" style="transition: 0.3s; display: inline-block;">
                                                <?php if($ar['status'] == 'aktif'): ?>
                                                    <i class="fa-solid fa-toggle-on fa-2x text-success" title="Bot Menyala (Klik untuk Matikan)" style="filter: drop-shadow(0 0 5px rgba(16,185,129,0.6));"></i>
                                                <?php else: ?>
                                                    <i class="fa-solid fa-toggle-off fa-2x text-secondary opacity-50" title="Bot Mati (Klik untuk Nyalakan)"></i>
                                                <?php endif; ?>
                                            </a>
                                        </td>
                                        <td class="text-end">
                                            <a href="?hapus=<?= $ar['id'] ?>" class="btn btn-outline-danger fw-bold rounded-pill px-3 py-2 shadow-sm" style="border-width: 1px;" onclick="return confirm('Peringatan: Kata kunci ini akan dihapus permanen dari memori bot. Lanjutkan?');">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center py-5">
                                        <div class="py-4 floating-icon">
                                            <i class="fa-solid fa-robot fa-4x mb-4" style="color: rgba(255,255,255,0.05);"></i>
                                            <h5 class="text-secondary fw-bold">Memori Bot Masih Kosong</h5>
                                            <p class="text-secondary opacity-50 small mb-0">Latih bot Anda melalui panel di sebelah kiri agar ia bisa bekerja mandiri.</p>
                                        </div>
                                    </td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
    </div>
</div>

<?php include 'footer.php'; ?>