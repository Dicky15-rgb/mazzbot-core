<?php
session_start();
require 'koneksi.php';

// Pastikan hanya admin yang bisa akses
if (!isset($_SESSION['log_masuk']) || $_SESSION['role'] != 'admin') { 
    header("Location: login.php"); 
    exit; 
}

$pesan_sukses = '';
$pesan_error = '';

// ==========================================
// LOGIKA CRUD (TAMBAH, EDIT, HAPUS)
// ==========================================

// 1. TAMBAH PENGUMUMAN
if (isset($_POST['tambah_pengumuman'])) {
    $pesan_baru = $conn->real_escape_string($_POST['pesan']);
    $tgl_sekarang = date('Y-m-d H:i:s');
    
    if (!empty($pesan_baru)) {
        $insert = $conn->query("INSERT INTO pengumuman (pesan, diupdate_pada) VALUES ('$pesan_baru', '$tgl_sekarang')");
        if ($insert) {
            $pesan_sukses = "Pengumuman baru berhasil dipublikasikan!";
        } else {
            $pesan_error = "Gagal menambahkan pengumuman: " . $conn->error;
        }
    }
}

// 2. HAPUS PENGUMUMAN
if (isset($_POST['hapus_pengumuman'])) {
    $id_hapus = (int)$_POST['id_hapus'];
    $delete = $conn->query("DELETE FROM pengumuman WHERE id = $id_hapus");
    if ($delete) {
        $pesan_sukses = "Satu pengumuman berhasil ditarik/dihapus!";
    } else {
        $pesan_error = "Gagal menghapus pengumuman.";
    }
}

// 3. EDIT PENGUMUMAN
if (isset($_POST['edit_pengumuman'])) {
    $id_edit = (int)$_POST['id_edit'];
    $pesan_edit = $conn->real_escape_string($_POST['pesan']);
    $tgl_sekarang = date('Y-m-d H:i:s');
    
    $update = $conn->query("UPDATE pengumuman SET pesan = '$pesan_edit', diupdate_pada = '$tgl_sekarang' WHERE id = $id_edit");
    if ($update) {
        $pesan_sukses = "Pengumuman berhasil diperbarui!";
    } else {
        $pesan_error = "Gagal memperbarui pengumuman.";
    }
}

include 'header.php';
include 'sidebar.php';
?>

<style>
    /* =======================================================
       MAZZBOT PREMIUM GLASS UI 
       ======================================================= */
    @keyframes slideUpFade { 
        from { opacity: 0; transform: translateY(30px); } 
        to { opacity: 1; transform: translateY(0); } 
    }
    .animate-slide-up { animation: slideUpFade 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards; opacity: 0; }
    .delay-1 { animation-delay: 0.1s; }
    .delay-2 { animation-delay: 0.2s; }

    .glass-card-premium { 
        background: rgba(10, 15, 25, 0.5); 
        backdrop-filter: blur(25px); 
        -webkit-backdrop-filter: blur(25px); 
        border: 1px solid rgba(255, 255, 255, 0.05); 
        border-radius: 24px; 
        padding: 30px; 
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4), inset 0 1px 0 rgba(255,255,255,0.02); 
        position: relative; 
        overflow: hidden;
    }

    /* FORM INPUT GLASS */
    .glass-input {
        background: rgba(0, 0, 0, 0.3) !important;
        border: 1px solid rgba(255, 255, 255, 0.08) !important;
        color: #fff !important;
        border-radius: 16px !important;
        padding: 15px !important;
        transition: 0.3s;
    }
    .glass-input:focus {
        border-color: rgba(0, 242, 254, 0.5) !important;
        box-shadow: 0 0 15px rgba(0, 242, 254, 0.2) !important;
        background: rgba(0, 0, 0, 0.5) !important;
    }

    /* TOMBOL GRADIENT SULTAN */
    .btn-gradient-cyan {
        background: linear-gradient(135deg, #00f2fe 0%, #4facfe 100%);
        border: none;
        color: #000;
        font-weight: bold;
        border-radius: 14px;
        padding: 12px 20px;
        transition: 0.3s;
        box-shadow: 0 8px 20px rgba(0, 242, 254, 0.2);
    }
    .btn-gradient-cyan:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 25px rgba(0, 242, 254, 0.4);
        color: #000;
    }

    /* TABEL MODERN */
    .table-glass {
        border-collapse: separate;
        border-spacing: 0 12px;
        width: 100%;
    }
    .table-glass th {
        border: none;
        color: #94a3b8;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 1px;
        padding: 10px 20px;
    }
    .table-glass td {
        background: rgba(255, 255, 255, 0.02);
        border: 1px solid rgba(255, 255, 255, 0.03);
        border-style: solid none;
        padding: 20px;
        color: #e2e8f0;
        vertical-align: middle;
    }
    .table-glass td:first-child {
        border-left: 1px solid rgba(255, 255, 255, 0.03);
        border-top-left-radius: 16px;
        border-bottom-left-radius: 16px;
    }
    .table-glass td:last-child {
        border-right: 1px solid rgba(255, 255, 255, 0.03);
        border-top-right-radius: 16px;
        border-bottom-right-radius: 16px;
    }
    .table-glass tr {
        transition: 0.3s;
    }
    .table-glass tr:hover td {
        background: rgba(255, 255, 255, 0.05);
        border-color: rgba(255, 255, 255, 0.1);
    }

    /* CUSTOM ALERTS */
    .alert-premium {
        background: rgba(16, 185, 129, 0.1);
        border: 1px solid rgba(16, 185, 129, 0.3);
        backdrop-filter: blur(10px);
        color: #fff;
        border-radius: 16px;
        padding: 15px 25px;
        display: flex;
        align-items: center;
        gap: 15px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    }
    .alert-premium.alert-danger {
        background: rgba(239, 68, 68, 0.1);
        border-color: rgba(239, 68, 68, 0.3);
    }
    
    .text-gradient-welcome { background: linear-gradient(to right, #ffffff, #94a3b8); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
</style>

<div class="main-wrapper" style="padding-bottom: 50px;">
    
    <div class="mb-5 animate-slide-up">
        <h2 class="fw-bold mb-1" style="font-size: 2.2rem; letter-spacing: -1px;">
            <span class="text-gradient-welcome">Kelola</span> <span style="color: #00f2fe;">Pengumuman</span>
        </h2>
        <p class="text-dim mb-0" style="font-size: 1.05rem;">Semua teks di sini akan digabungkan menjadi teks berjalan (Marquee) di Dashboard seluruh Member.</p>
    </div>

    <?php if ($pesan_sukses): ?>
        <div class="alert-premium animate-slide-up mb-4">
            <div style="width: 40px; height: 40px; background: rgba(16, 185, 129, 0.2); border-radius: 50%; display: flex; justify-content: center; align-items: center; border: 1px solid rgba(16, 185, 129, 0.5);">
                <i class="fa-solid fa-check text-success"></i>
            </div>
            <div>
                <h6 class="fw-bold mb-0 text-success">Berhasil!</h6>
                <span class="text-white" style="font-size: 0.9rem;"><?= $pesan_sukses ?></span>
            </div>
        </div>
    <?php endif; ?>
    
    <?php if ($pesan_error): ?>
        <div class="alert-premium alert-danger animate-slide-up mb-4">
            <div style="width: 40px; height: 40px; background: rgba(239, 68, 68, 0.2); border-radius: 50%; display: flex; justify-content: center; align-items: center; border: 1px solid rgba(239, 68, 68, 0.5);">
                <i class="fa-solid fa-xmark text-danger"></i>
            </div>
            <div>
                <h6 class="fw-bold mb-0 text-danger">Gagal!</h6>
                <span class="text-white" style="font-size: 0.9rem;"><?= $pesan_error ?></span>
            </div>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-4 animate-slide-up delay-1">
            <div class="glass-card-premium h-100" style="border-top: 4px solid #00f2fe;">
                <div style="position: absolute; top: -50px; left: -50px; width: 150px; height: 150px; background: rgba(0, 242, 254, 0.15); border-radius: 50%; filter: blur(40px); z-index: 0;"></div>
                
                <div class="position-relative z-1">
                    <div class="d-flex align-items-center mb-4">
                        <div style="width: 45px; height: 45px; border-radius: 12px; background: rgba(0, 242, 254, 0.1); display: flex; align-items: center; justify-content: center; margin-right: 15px; border: 1px solid rgba(0, 242, 254, 0.3);">
                            <i class="fa-solid fa-plus text-info fs-5"></i>
                        </div>
                        <h5 class="text-white fw-bold mb-0">Tambah Baru</h5>
                    </div>
                    
                    <form method="POST" action="">
                        <div class="mb-4">
                            <label class="form-label text-dim small fw-bold" style="letter-spacing: 1px;">ISI PENGUMUMAN</label>
                            <textarea class="form-control glass-input" name="pesan" rows="6" placeholder="Contoh: 🚀 UPDATE 1.5: Fitur Meta Ads Kini Live di MazzBot!" required></textarea>
                            <div class="form-text mt-2" style="font-size: 0.75rem; color: #64748b;"><i class="fa-solid fa-circle-info me-1"></i>Gunakan emoji agar lebih menarik. Jangan gunakan tombol Enter (baris baru).</div>
                        </div>
                        <button type="submit" name="tambah_pengumuman" class="btn-gradient-cyan w-100">
                            <i class="fa-solid fa-paper-plane me-2"></i> Publikasikan Sekarang
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8 animate-slide-up delay-2">
            <div class="glass-card-premium h-100" style="border-top: 4px solid #a855f7;">
                <div style="position: absolute; top: -50px; right: -50px; width: 200px; height: 200px; background: rgba(168, 85, 247, 0.1); border-radius: 50%; filter: blur(50px); z-index: 0;"></div>
                
                <div class="position-relative z-1">
                    <div class="d-flex align-items-center mb-4">
                        <div style="width: 45px; height: 45px; border-radius: 12px; background: rgba(168, 85, 247, 0.1); display: flex; align-items: center; justify-content: center; margin-right: 15px; border: 1px solid rgba(168, 85, 247, 0.3);">
                            <i class="fa-solid fa-list-check" style="color: #a855f7; font-size: 1.2rem;"></i>
                        </div>
                        <h5 class="text-white fw-bold mb-0">Daftar Pengumuman Aktif</h5>
                    </div>
                    
                    <div class="table-responsive" style="overflow-x: auto;">
                        <table class="table-glass">
                            <thead>
                                <tr>
                                    <th width="5%" class="text-center">#</th>
                                    <th width="60%">Isi Pesan</th>
                                    <th width="20%">Diupdate</th>
                                    <th width="15%" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $q_list = $conn->query("SELECT * FROM pengumuman ORDER BY diupdate_pada DESC");
                                $no = 1;
                                $kumpulan_modal = ""; // Variabel baru untuk menampung HTML modal
                                
                                if ($q_list->num_rows > 0):
                                    while ($row = $q_list->fetch_assoc()):
                                        // MENGUMPULKAN KODE MODAL KE DALAM VARIABEL (Tidak langsung di-echo di dalam tabel)
                                        $kumpulan_modal .= '
                                        <div class="modal fade" id="editModal'.$row['id'].'" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content" style="background: rgba(15, 20, 30, 0.95); backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.1); border-radius: 24px; box-shadow: 0 25px 50px rgba(0,0,0,0.5);">
                                                    <div class="modal-header border-bottom border-secondary" style="padding: 20px 25px;">
                                                        <h5 class="modal-title text-white fw-bold"><i class="fa-solid fa-pen text-info me-2"></i> Edit Pengumuman</h5>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <form method="POST" action="">
                                                        <div class="modal-body" style="padding: 25px;">
                                                            <input type="hidden" name="id_edit" value="'.$row['id'].'">
                                                            <div class="mb-3">
                                                                <label class="form-label text-dim small fw-bold">ISI PENGUMUMAN</label>
                                                                <textarea class="form-control glass-input" name="pesan" rows="4" required>'.htmlspecialchars($row['pesan']).'</textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer border-top border-secondary" style="padding: 15px 25px;">
                                                            <button type="button" class="btn text-dim" data-bs-dismiss="modal" style="background: rgba(255,255,255,0.05); border-radius: 12px;">Batal</button>
                                                            <button type="submit" name="edit_pengumuman" class="btn-gradient-cyan" style="padding: 8px 20px;">Simpan Perubahan</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>';
                                ?>
                                <tr>
                                    <td class="text-center text-dim fw-bold"><?= $no++ ?></td>
                                    <td>
                                        <div style="font-size: 0.95rem; line-height: 1.6;">
                                            <?= htmlspecialchars($row['pesan']) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div style="background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.05); padding: 6px 12px; border-radius: 10px; display: inline-flex; align-items: center; gap: 8px;">
                                            <i class="fa-regular fa-clock text-info" style="font-size: 0.8rem;"></i>
                                            <span class="text-dim" style="font-size: 0.8rem;"><?= date('d M Y', strtotime($row['diupdate_pada'])) ?></span>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-2">
                                            <button class="btn btn-sm" style="background: rgba(168,85,247,0.15); color: #d8b4fe; border: 1px solid rgba(168,85,247,0.3); border-radius: 8px;" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id'] ?>"><i class="fa-solid fa-pen"></i></button>
                                            
                                            <form method="POST" action="" class="d-inline" onsubmit="return confirm('Yakin ingin menarik pengumuman ini dari dashboard member?');">
                                                <input type="hidden" name="id_hapus" value="<?= $row['id'] ?>">
                                                <button type="submit" name="hapus_pengumuman" class="btn btn-sm" style="background: rgba(239,68,68,0.15); color: #fca5a5; border: 1px solid rgba(239,68,68,0.3); border-radius: 8px;"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php 
                                    endwhile;
                                else: 
                                ?>
                                <tr>
                                    <td colspan="4" class="text-center py-5">
                                        <div class="d-flex flex-column align-items-center justify-content-center">
                                            <i class="fa-regular fa-folder-open mb-3" style="font-size: 3rem; color: rgba(255,255,255,0.1);"></i>
                                            <p class="text-dim mb-0">Belum ada pengumuman yang mengudara.</p>
                                        </div>
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?= isset($kumpulan_modal) ? $kumpulan_modal : '' ?>

<?php include 'footer.php'; ?>