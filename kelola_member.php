<?php 
require 'koneksi.php';
include 'header.php'; 
include 'sidebar.php'; 

// KEAMANAN: Khusus Admin
if (!isset($_SESSION['log_masuk']) || $_SESSION['role'] != 'admin') {
    echo "<script>alert('Akses Ditolak! Halaman ini khusus Master Admin.'); window.location='index.php';</script>";
    exit;
}

// UPDATE LEVEL MEMBER
if (isset($_POST['update_level']) && isset($_POST['level_baru'])) {
    $id_user = (int)$_POST['id_user'];
    $level_baru = $conn->real_escape_string($_POST['level_baru']);
    
    if ($id_user != 1) { // Proteksi Admin Utama
        if ($level_baru == 'ads' || $level_baru == 'vip') {
            $conn->query("UPDATE pengguna SET level='$level_baru', expired_date = DATE_ADD(NOW(), INTERVAL 30 DAY) WHERE id=$id_user");
        } else {
            $conn->query("UPDATE pengguna SET level='$level_baru', expired_date = NULL WHERE id=$id_user");
        }
        echo "<script>window.location='kelola_member.php?pesan=sukses';</script>";
    }
}

// HAPUS MEMBER
if (isset($_GET['hapus'])) {
    $id_hapus = (int)$_GET['hapus'];
    if ($id_hapus != 1) { 
        $conn->query("DELETE FROM pengguna WHERE id=$id_hapus");
        $q_pemilik = $conn->query("SELECT username FROM pengguna WHERE id=$id_hapus");
        if($q_pemilik && $q_pemilik->num_rows > 0) {
            $pemilik = $conn->real_escape_string($q_pemilik->fetch_assoc()['username']);
            $conn->query("DELETE FROM jadwal_post WHERE pemilik='$pemilik'"); 
        }
    }
    echo "<script>window.location='kelola_member.php';</script>";
}
?>

<style>
    /* ========================================================
       SUPER PREMIUM UI / UX - FLOATING ROW STYLE
       ======================================================== */
    .admin-wrapper { padding-bottom: 50px; }
    
    /* Tabel Dihilangkan Border-nya, diganti Spacing */
    .table-floating {
        border-collapse: separate !important;
        border-spacing: 0 16px !important; /* Jarak antar baris (Lega) */
        width: 100%;
    }

    .table-floating th {
        border: none !important;
        padding: 0 20px 10px 20px !important;
        color: #64748b;
        font-size: 0.75rem;
        font-weight: 800;
        letter-spacing: 1.5px;
        text-transform: uppercase;
    }

    /* Baris Member (Card Style) */
    .table-floating tbody tr {
        background: rgba(15, 23, 42, 0.4);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }

    /* Efek Glow & Mengambang saat Hover */
    .table-floating tbody tr:hover {
        transform: translateY(-5px) scale(1.01);
        background: rgba(30, 41, 59, 0.8);
        box-shadow: 0 15px 40px rgba(0, 242, 254, 0.1), inset 0 1px 0 rgba(255,255,255,0.1);
    }

    .table-floating td {
        border: none !important;
        padding: 18px 20px !important;
        vertical-align: middle;
    }

    /* Membulatkan ujung baris */
    .table-floating td:first-child { border-top-left-radius: 20px; border-bottom-left-radius: 20px; border-left: 3px solid transparent; }
    .table-floating td:last-child { border-top-right-radius: 20px; border-bottom-right-radius: 20px; }
    
    /* Garis Kiri Menyala saat Hover */
    .table-floating tbody tr:hover td:first-child { border-left-color: #00f2fe; }

    /* ========================================================
       ANIMASI MUNCUL (STAGGERED FADE-UP)
       ======================================================== */
    @keyframes fadeUpIn {
        0% { opacity: 0; transform: translateY(30px); }
        100% { opacity: 1; transform: translateY(0); }
    }
    .anim-row {
        opacity: 0;
        animation: fadeUpIn 0.7s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    /* ========================================================
       AVATAR & BADGE MODERN
       ======================================================== */
    .avatar-neo {
        width: 50px; height: 50px;
        border-radius: 16px;
        background: linear-gradient(135deg, rgba(0, 242, 254, 0.15) 0%, rgba(79, 172, 254, 0.05) 100%);
        color: #00f2fe;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.4rem;
        box-shadow: inset 0 0 0 1px rgba(0, 242, 254, 0.2);
    }

    .badge-neo {
        padding: 8px 16px;
        border-radius: 50rem; /* Bentuk Pill */
        font-weight: 700;
        font-size: 0.7rem;
        letter-spacing: 0.5px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    /* ========================================================
       ACTION DOCK (KUMPULAN TOMBOL)
       ======================================================== */
    .action-dock {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        background: rgba(0,0,0,0.2);
        padding: 6px;
        border-radius: 14px;
        border: 1px solid rgba(255,255,255,0.03);
        width: fit-content;
        margin: 0 auto;
    }

    .btn-dock {
        height: 38px;
        padding: 0 14px;
        border-radius: 10px;
        font-size: 0.75rem;
        font-weight: 800;
        display: flex;
        align-items: center;
        gap: 6px;
        border: none;
        transition: all 0.3s;
        cursor: pointer;
    }
    
    .btn-dock.icon-only { padding: 0; width: 38px; justify-content: center; }

    .btn-dock:hover { transform: translateY(-3px); }
    
    .btn-up-ads { background: rgba(168, 85, 247, 0.15); color: #c084fc; box-shadow: inset 0 0 0 1px rgba(168, 85, 247, 0.3); }
    .btn-up-ads:hover { background: rgba(168, 85, 247, 0.3); box-shadow: 0 5px 15px rgba(168, 85, 247, 0.3); }

    .btn-up-vip { background: rgba(251, 191, 36, 0.15); color: #FBBF24; box-shadow: inset 0 0 0 1px rgba(251, 191, 36, 0.3); }
    .btn-up-vip:hover { background: rgba(251, 191, 36, 0.3); box-shadow: 0 5px 15px rgba(251, 191, 36, 0.3); }

    .btn-power { background: rgba(239, 68, 68, 0.1); color: #ef4444; }
    .btn-power:hover { background: #ef4444; color: #fff; box-shadow: 0 5px 15px rgba(239, 68, 68, 0.4); }

    .btn-trash { background: rgba(255, 255, 255, 0.05); color: #94a3b8; }
    .btn-trash:hover { background: rgba(255, 255, 255, 0.15); color: #fff; }

    .admin-lock { color: #00f2fe; background: rgba(0, 242, 254, 0.1); padding: 8px 16px; border-radius: 10px; font-size: 0.75rem; font-weight: 800; }
</style>

<div class="main-wrapper admin-wrapper position-relative z-1">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bolder text-white mb-2" style="font-size: 2.2rem; letter-spacing: -1px;">
                <i class="fa-solid fa-layer-group me-2" style="color: #00f2fe; text-shadow: 0 0 20px rgba(0,242,254,0.5);"></i> Data Member
            </h2>
            <p class="text-dim m-0" style="font-size: 1rem;">Manajemen pengguna, level akses, dan durasi langganan.</p>
        </div>
    </div>

    <?php if(isset($_GET['pesan']) && $_GET['pesan'] == 'sukses'): ?>
        <div class="alert alert-success py-3 mb-4 d-flex align-items-center shadow-sm" style="background: rgba(16, 185, 129, 0.1); color: #a7f3d0; border: 1px solid rgba(16, 185, 129, 0.3); border-radius: 16px;">
            <i class="fa-solid fa-circle-check fa-xl me-3 text-success"></i> 
            <div class="fw-bold">Level dan masa aktif berhasil diperbarui!</div>
        </div>
    <?php endif; ?>

    <div class="table-responsive" style="overflow-x: visible;">
        <table class="table-floating">
            <thead>
                <tr>
                    <th class="ps-4">Informasi Pengguna</th>
                    <th class="text-center">Akses Sistem</th>
                    <th class="text-center">Masa Aktif</th>
                    <th class="text-center pe-4">Panel Kendali</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $query = $conn->query("SELECT * FROM pengguna ORDER BY id ASC");
                $delay = 0.1; // Variabel untuk efek animasi bergelombang
                
                while ($row = $query->fetch_assoc()):
                    
                    // ================= 1. BADGE LEVEL =================
                    if ($row['level'] == 'vip') {
                        $lvl_style = 'background: rgba(251, 191, 36, 0.15); color: #FBBF24; box-shadow: inset 0 0 0 1px rgba(251, 191, 36, 0.4);';
                        $lvl_icon = '<i class="fa-solid fa-crown"></i>';
                        $lvl_text = 'VIP SULTAN';
                    } elseif ($row['level'] == 'ads') {
                        $lvl_style = 'background: rgba(168, 85, 247, 0.15); color: #c084fc; box-shadow: inset 0 0 0 1px rgba(168, 85, 247, 0.4);';
                        $lvl_icon = '<i class="fa-solid fa-bolt"></i>';
                        $lvl_text = 'PAKET ADS';
                    } else {
                        $lvl_style = 'background: rgba(255, 255, 255, 0.05); color: #94a3b8; box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.1);';
                        $lvl_icon = '<i class="fa-solid fa-seedling"></i>';
                        $lvl_text = 'FREE (PEMULA)';
                    }

                    // ================= 2. MASA AKTIF =================
                    if ($row['role'] == 'admin') {
                        $aktif_html = '<div class="text-info fw-bold" style="font-size: 0.9rem;"><i class="fa-solid fa-infinity me-1"></i> Selamanya</div>';
                    } elseif ($row['level'] == 'free') {
                        $aktif_html = '<div class="text-secondary fw-bold" style="font-size: 0.85rem;"><i class="fa-solid fa-lock me-1"></i> Belum Upgrade</div>';
                    } else {
                        if (!empty($row['expired_date'])) {
                            $exp_time = strtotime($row['expired_date']);
                            $now = time();
                            if ($exp_time > $now) {
                                $sisa = ceil(($exp_time - $now) / 86400); 
                                $aktif_html = '
                                    <div class="text-white fw-bold mb-1" style="font-size: 0.95rem;">' . date('d M Y', $exp_time) . '</div>
                                    <div class="badge bg-success bg-opacity-20 text-success border border-success border-opacity-25 rounded-pill px-2 py-1"><i class="fa-regular fa-clock me-1"></i> Sisa ' . $sisa . ' Hari</div>
                                ';
                            } else {
                                $aktif_html = '
                                    <div class="text-danger fw-bold mb-1" style="font-size: 0.95rem;">EXPIRED</div>
                                    <div class="badge bg-danger bg-opacity-20 text-danger border border-danger border-opacity-25 rounded-pill px-2 py-1">Harus Perpanjang</div>
                                ';
                            }
                        } else {
                            $aktif_html = '<div class="text-warning fw-bold"><i class="fa-solid fa-triangle-exclamation"></i> Error Data</div>';
                        }
                    }
                ?>
                <tr class="anim-row" style="animation-delay: <?= $delay ?>s;">
                    
                    <td class="ps-4">
                        <div class="d-flex align-items-center">
                            <div class="avatar-neo me-3">
                                <i class="fa-solid fa-user-astronaut"></i>
                            </div>
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <h5 class="fw-bold text-white m-0" style="font-size: 1.1rem; letter-spacing: -0.3px;">
                                        <?= htmlspecialchars($row['username']) ?>
                                    </h5>
                                    <?php if($row['role'] == 'admin'): ?>
                                        <span class="badge bg-warning text-dark px-2 rounded-pill" style="font-size: 0.6rem;">ADMIN</span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-dim" style="font-size: 0.8rem;"><i class="fa-regular fa-envelope me-1"></i> <?= htmlspecialchars($row['email']) ?></div>
                            </div>
                        </div>
                    </td>
                    
                    <td class="text-center">
                        <div class="badge-neo" style="<?= $lvl_style ?>">
                            <?= $lvl_icon ?> <?= $lvl_text ?>
                        </div>
                    </td>

                    <td class="text-center">
                        <?= $aktif_html ?>
                    </td>
                    
                    <td class="text-center pe-4">
                        <?php if($row['id'] == 1): // Master Admin tidak ada tombol aksi ?>
                            <div class="admin-lock mx-auto" style="width: fit-content;">
                                <i class="fa-solid fa-shield-halved me-2"></i> MASTER
                            </div>
                        <?php else: ?>
                            <div class="action-dock">
                                <form action="" method="POST" class="m-0 d-flex gap-2">
                                    <input type="hidden" name="id_user" value="<?= $row['id'] ?>">
                                    <input type="hidden" name="update_level" value="1">
                                    
                                    <?php if($row['level'] == 'free'): ?>
                                        <button type="submit" name="level_baru" value="ads" class="btn-dock btn-up-ads" title="Upgrade ke ADS"><i class="fa-solid fa-arrow-up"></i> ADS</button>
                                        <button type="submit" name="level_baru" value="vip" class="btn-dock btn-up-vip" title="Upgrade ke VIP"><i class="fa-solid fa-arrow-up"></i> VIP</button>
                                        
                                    <?php elseif($row['level'] == 'ads'): ?>
                                        <button type="submit" name="level_baru" value="vip" class="btn-dock btn-up-vip" title="Upgrade ke VIP"><i class="fa-solid fa-arrow-up"></i> VIP</button>
                                        <button type="submit" name="level_baru" value="free" class="btn-dock icon-only btn-power" title="Matikan Akses (Downgrade ke Free)" onclick="return confirm('Cabut akses paket Ads dari member ini?')"><i class="fa-solid fa-power-off"></i></button>
                                        
                                    <?php else: // VIP ?>
                                        <button type="submit" name="level_baru" value="ads" class="btn-dock btn-up-ads" title="Turunkan ke ADS" onclick="return confirm('Turunkan ke paket Ads?')"><i class="fa-solid fa-arrow-down"></i> ADS</button>
                                        <button type="submit" name="level_baru" value="free" class="btn-dock icon-only btn-power" title="Matikan Akses (Downgrade ke Free)" onclick="return confirm('Cabut akses paket VIP dari member ini?')"><i class="fa-solid fa-power-off"></i></button>
                                    <?php endif; ?>
                                </form>
                                
                                <a href="?hapus=<?= $row['id'] ?>" class="btn-dock icon-only btn-trash" onclick="return confirm('HAPUS PERMANEN akun <?= $row['username'] ?> beserta seluruh datanya?')" title="Hapus Akun"><i class="fa-solid fa-trash-can"></i></a>
                            </div>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php 
                    $delay += 0.05; // Tambah delay 0.05 detik per baris
                endwhile; 
                ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'footer.php'; ?>