<?php
session_start();
// Proteksi ganda: Harus login DAN harus berstatus Admin
if (!isset($_SESSION['log_masuk']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}
require 'koneksi.php';

$pesan = '';

// Proses Update IP oleh Admin
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_ip_member'])) {
    $id_member = (int)$_POST['id_member'];
    $ip_raw = trim($_POST['ip_address']);

    if (empty($ip_raw)) {
        // Jika form dikosongkan, hapus kunci IP di DB (Set ke NULL)
        $conn->query("UPDATE pengguna SET whitelist_ip = NULL WHERE id = $id_member");
        $pesan = "<div class='alert alert-info d-flex align-items-center mb-4 shadow-lg alert-custom' style='background: rgba(14, 165, 233, 0.15); border: 1px solid rgba(14, 165, 233, 0.4); color: #bae6fd; border-radius: 16px;'><i class='fa-solid fa-unlock-keyhole me-3 fs-4 text-info'></i> <div><strong>Akses Dibuka!</strong> Kunci IP berhasil dihapus. Akun member tersebut sekarang bebas diakses dari jaringan mana saja.</div></div>";
    } else {
        // PERBAIKAN 1: CEGAH IP DUPLIKAT SEBELUM DISIMPAN
        $array_ip = preg_split('/[\s,]+/', $ip_raw);
        $array_ip = array_filter($array_ip);
        $array_ip_bersih = array_unique($array_ip);
        $ip_baru = $conn->real_escape_string(implode(',', $array_ip_bersih));

        $conn->query("UPDATE pengguna SET whitelist_ip = '$ip_baru' WHERE id = $id_member");
        $pesan = "<div class='alert alert-success d-flex align-items-center mb-4 shadow-lg alert-custom' style='background: rgba(34, 197, 94, 0.15); border: 1px solid rgba(34, 197, 94, 0.4); color: #bbf7d0; border-radius: 16px;'><i class='fa-solid fa-shield-check me-3 fs-4 text-success'></i> <div><strong>Berhasil Diamankan!</strong> Daftar IP untuk member berhasil diperbarui (IP duplikat otomatis dibersihkan).</div></div>";
    }
}

// =========================================================================
// FITUR SULTAN: SIMPAN DATA KE ARRAY (AGAR BISA DIPANGGIL 2 KALI)
// =========================================================================
$query_member = $conn->query("SELECT id, username, email, level, whitelist_ip FROM pengguna WHERE role != 'admin' ORDER BY id DESC");
$semua_member = [];
if($query_member && $query_member->num_rows > 0) {
    while($row = $query_member->fetch_assoc()) {
        $semua_member[] = $row;
    }
}
// =========================================================================

include 'header.php';
include 'sidebar.php'; 
?>

<style>
    /* ANIMASI KELAS ATAS */
    @keyframes fadeUp {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes popIn {
        from { opacity: 0; transform: scale(0.95); }
        to { opacity: 1; transform: scale(1); }
    }
    @keyframes float {
        0% { transform: translateY(0px); }
        50% { transform: translateY(-4px); }
        100% { transform: translateY(0px); }
    }

    .kustom-layout-ip {
        margin-left: 260px; 
        padding-top: 100px; 
        padding-bottom: 50px;
        min-height: 100vh;
        animation: fadeIn 0.5s ease-out;
    }
    @media (max-width: 991.98px) {
        .kustom-layout-ip {
            margin-left: 0;
            padding-top: 85px; 
        }
    }

    /* KARTU KACA (GLASSMORPHISM) */
    .glass-card-premium {
        background: rgba(15, 23, 42, 0.65);
        backdrop-filter: blur(25px);
        -webkit-backdrop-filter: blur(25px);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 24px;
        box-shadow: 0 25px 50px rgba(0,0,0,0.4);
        animation: fadeUp 0.6s cubic-bezier(0.2, 0.8, 0.2, 1);
        overflow: hidden;
    }

    /* GAYA TABEL PREMIUM */
    .custom-table th {
        background: rgba(255, 255, 255, 0.03) !important;
        color: #94a3b8 !important;
        font-size: 0.8rem;
        letter-spacing: 1.5px;
        text-transform: uppercase;
        border-bottom: 2px solid rgba(255,255,255,0.05) !important;
        padding: 18px 24px !important;
    }
    
    .custom-table td {
        background: transparent !important;
        border-bottom: 1px solid rgba(255,255,255,0.03) !important;
        padding: 18px 24px !important;
        vertical-align: middle;
        color: #e2e8f0;
    }

    .custom-row {
        transition: all 0.3s ease;
        opacity: 0;
        animation: fadeUp 0.5s ease forwards;
    }
    
    .custom-row:hover {
        background: rgba(14, 165, 233, 0.05) !important;
        box-shadow: inset 4px 0 0 #0ea5e9; /* Garis biru di kiri saat hover */
    }

    /* BADGE & TOMBOL */
    .badge-vip { background: linear-gradient(135deg, #f59e0b, #d97706); color: #fff; box-shadow: 0 0 10px rgba(245,158,11,0.3); }
    .badge-pro { background: linear-gradient(135deg, #0ea5e9, #2563eb); color: #fff; box-shadow: 0 0 10px rgba(14,165,233,0.3); }
    .badge-free { background: rgba(255,255,255,0.1); color: #cbd5e1; border: 1px solid rgba(255,255,255,0.1); }

    .ip-tag {
        background: rgba(0, 0, 0, 0.3);
        border: 1px solid rgba(255, 255, 255, 0.1);
        color: #38bdf8;
        padding: 4px 10px;
        border-radius: 6px;
        font-family: 'Courier New', monospace;
        font-size: 0.8rem;
        display: inline-block;
        margin: 2px;
        transition: 0.3s;
    }
    .ip-tag:hover { border-color: #0ea5e9; color: #fff; background: rgba(14, 165, 233, 0.2); }

    .btn-glow {
        background: rgba(14, 165, 233, 0.1);
        color: #38bdf8;
        border: 1px solid rgba(14, 165, 233, 0.3);
        transition: all 0.3s;
        border-radius: 10px;
    }
    .btn-glow:hover {
        background: #0ea5e9;
        color: white;
        box-shadow: 0 8px 20px rgba(14, 165, 233, 0.4);
        transform: translateY(-2px);
    }

    /* MODAL PREMIUM */
    .modal-glass {
        background: linear-gradient(145deg, rgba(30, 41, 59, 0.95), rgba(15, 23, 42, 0.98));
        backdrop-filter: blur(30px);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 24px;
        box-shadow: 0 25px 50px rgba(0,0,0,0.6);
    }
    
    .form-control-glass {
        background: rgba(0,0,0,0.3);
        border: 1px solid rgba(255,255,255,0.1);
        color: #38bdf8;
        border-radius: 14px;
        padding: 16px;
        font-family: 'Courier New', monospace;
        font-size: 0.95rem;
        transition: all 0.3s;
        line-height: 1.6;
    }
    .form-control-glass:focus {
        background: rgba(0,0,0,0.5);
        border-color: #0ea5e9;
        box-shadow: 0 0 20px rgba(14, 165, 233, 0.15);
        color: #fff;
    }

    .alert-custom { animation: popIn 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
    .floating-icon { animation: float 3s ease-in-out infinite; display: inline-block; }
</style>

<div class="kustom-layout-ip main-content content-wrapper page-content">
    <div class="container-fluid px-4">
        
        <div class="d-flex justify-content-between align-items-center mb-4" style="animation: fadeUp 0.5s ease-out;">
            <div>
                <div class="d-flex align-items-center gap-3 mb-1">
                    <h3 class="fw-bolder mb-0 text-white" style="letter-spacing: 0.5px;">Kelola IP Member</h3>
                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 rounded-pill px-3 py-1 floating-icon" style="font-size: 0.7rem; letter-spacing: 0.5px;">
                        <i class="fa-solid fa-lock me-1"></i> SECURITY CENTER
                    </span>
                </div>
                <p class="text-secondary mb-0" style="font-size: 0.95rem;">Bantu member mereset atau menambahkan akses jaringan (IP Whitelist).</p>
            </div>
        </div>

        <?= $pesan ?>

        <div class="glass-card-premium">
            <div class="table-responsive">
                <table class="table table-borderless custom-table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th class="text-start">Informasi Pengguna</th>
                            <th class="text-center">Level Akun</th>
                            <th class="text-start">Status Akses IP</th>
                            <th class="text-end">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if(count($semua_member) > 0): 
                            $delay = 0.1; 
                            foreach($semua_member as $row): 
                        ?>
                            <tr class="custom-row" style="animation-delay: <?= $delay ?>s;">
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="bg-dark rounded-circle d-flex align-items-center justify-content-center border border-secondary border-opacity-25" style="width: 45px; height: 45px; flex-shrink: 0;">
                                            <i class="fa-solid fa-user text-secondary fs-5"></i>
                                        </div>
                                        <div class="ms-3">
                                            <div class="fw-bolder text-white" style="font-size: 1.05rem;"><?= htmlspecialchars($row['username']) ?></div>
                                            <div class="text-secondary mt-1" style="font-size: 0.8rem;"><i class="fa-solid fa-envelope me-1 opacity-50"></i><?= htmlspecialchars($row['email']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <?php if($row['level'] == 'vip'): ?>
                                        <span class="badge badge-vip fw-bold px-3 py-2 rounded-pill"><i class="fa-solid fa-crown me-1"></i> VIP</span>
                                    <?php elseif($row['level'] == 'pro'): ?>
                                        <span class="badge badge-pro fw-bold px-3 py-2 rounded-pill"><i class="fa-solid fa-star me-1"></i> PRO</span>
                                    <?php else: ?>
                                        <span class="badge badge-free fw-bold px-3 py-2 rounded-pill">FREE</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if(empty($row['whitelist_ip'])): ?>
                                        <span class="text-info fw-bold bg-info bg-opacity-10 px-3 py-1 rounded-pill" style="font-size: 0.85rem; border: 1px solid rgba(14,165,233,0.2);">
                                            <i class="fa-solid fa-globe me-1"></i> Akses Publik Terbuka
                                        </span>
                                    <?php else: ?>
                                        <span class="text-success fw-bold bg-success bg-opacity-10 px-3 py-1 rounded-pill mb-2 d-inline-block" style="font-size: 0.85rem; border: 1px solid rgba(34,197,94,0.2);">
                                            <i class="fa-solid fa-shield-check me-1"></i> IP Dilindungi
                                        </span>
                                        <div class="mt-2 d-flex flex-wrap gap-1">
                                            <?php 
                                                $ip_terdaftar = explode(',', $row['whitelist_ip']);
                                                foreach($ip_terdaftar as $ip) {
                                                    echo "<span class='ip-tag'><i class='fa-solid fa-wifi me-1 opacity-50'></i>".htmlspecialchars(trim($ip))."</span>";
                                                }
                                            ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                
                                <td class="text-end">
                                    <button type="button" class="btn btn-glow fw-bold px-3 py-2 shadow-none" data-bs-toggle="modal" data-bs-target="#editIpModal<?= $row['id'] ?>">
                                        <i class="fa-solid fa-pen-to-square me-1"></i> Kelola IP
                                    </button>
                                </td>
                            </tr>
                        <?php 
                            $delay += 0.1; 
                            endforeach; 
                        else: 
                        ?>
                            <tr>
                                <td colspan="4" class="text-center py-5 text-secondary" style="animation: popIn 0.5s ease-out;">
                                    <div class="mb-3">
                                        <div class="bg-dark rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 80px; height: 80px; border: 1px dashed rgba(255,255,255,0.1);">
                                            <i class="fa-regular fa-folder-open fs-2 opacity-50"></i>
                                        </div>
                                    </div>
                                    <h6 class="text-white opacity-75">Data Kosong</h6>
                                    <p class="m-0 small">Belum ada member yang terdaftar di sistem.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php foreach($semua_member as $row): ?>
            <div class="modal fade text-start" id="editIpModal<?= $row['id'] ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content modal-glass border-0">
                        <div class="modal-header border-0 pb-0 pt-4 px-4">
                            <h5 class="modal-title fw-bolder text-white fs-4">
                                <i class="fa-solid fa-user-shield text-info me-2"></i>Konfigurasi Akses IP
                            </h5>
                            <button type="button" class="btn-close btn-close-white shadow-none opacity-50" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form method="POST">
                            <div class="modal-body px-4 py-4">
                                
                                <div class="d-flex align-items-center mb-4 p-3 rounded-4" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.05);">
                                    <div class="bg-dark rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                        <i class="fa-solid fa-user text-info"></i>
                                    </div>
                                    <div>
                                        <div class="text-secondary small fw-bold" style="letter-spacing: 1px;">TARGET MEMBER</div>
                                        <div class="text-white fs-5 fw-bolder"><?= htmlspecialchars($row['username']) ?></div>
                                    </div>
                                </div>

                                <input type="hidden" name="id_member" value="<?= $row['id'] ?>">
                                
                                <label class="form-label text-info small fw-bold" style="letter-spacing: 1px;"><i class="fa-solid fa-network-wired me-2"></i>DAFTAR WHITELIST IP</label>
                                <?php 
                                    $textarea_ip = '';
                                    if(!empty($row['whitelist_ip'])) {
                                        $textarea_ip = implode("\n", array_map('trim', explode(',', $row['whitelist_ip'])));
                                    }
                                ?>
                                <textarea name="ip_address" class="form-control form-control-glass shadow-none" rows="5" placeholder="Contoh input:&#10;192.168.1.1&#10;10.0.0.5"><?= htmlspecialchars($textarea_ip) ?></textarea>
                                
                                <div class="mt-4 p-3 rounded-4 d-flex align-items-start" style="background: rgba(239, 68, 68, 0.05); border: 1px dashed rgba(239, 68, 68, 0.3);">
                                    <i class="fa-solid fa-circle-info text-danger mt-1 me-3 fs-5"></i>
                                    <p class="text-secondary m-0" style="font-size: 0.85rem; line-height: 1.6;">
                                        Sistem otomatis menghapus IP duplikat. Masukkan IP dengan menekan <b>Enter</b> ke bawah. <br><strong class="text-white">Kosongkan kotak ini</strong> lalu simpan untuk mereset keamanan akun (bebas login dari mana saja).
                                    </p>
                                </div>

                            </div>
                            <div class="modal-footer border-0 pb-4 px-4 pt-0">
                                <button type="button" class="btn fw-bold px-4" data-bs-dismiss="modal" style="background: rgba(255,255,255,0.05); color: #94a3b8; border-radius: 12px; transition: 0.3s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'; this.style.color='#fff';" onmouseout="this.style.background='rgba(255,255,255,0.05)'; this.style.color='#94a3b8';">Batal</button>
                                <button type="submit" name="update_ip_member" class="btn fw-bold px-4 text-white" style="background: linear-gradient(135deg, #0ea5e9, #0284c7); border-radius: 12px; box-shadow: 0 5px 15px rgba(14,165,233,0.3); transition: 0.3s;" onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 8px 20px rgba(14,165,233,0.5)';" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 5px 15px rgba(14,165,233,0.3)';">
                                    <i class="fa-solid fa-save me-2"></i> Simpan Akses
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        </div>
</div>

<?php include 'footer.php'; ?>