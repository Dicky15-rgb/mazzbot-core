<?php 
error_reporting(E_ALL & ~E_DEPRECATED & ~E_WARNING & ~E_NOTICE);
session_start();
require 'koneksi.php';

if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }

$username_aktif = $_SESSION['username'];

// FUNGSI PENDETEKSI TARGET
function formatTampilanTarget($target_raw) {
    if (preg_match('/t\.me\/(?:c\/)?([a-zA-Z0-9_]+)\/([0-9]+)/i', $target_raw, $matches) || preg_match('/^(-100[0-9]+)_([0-9]+)$/', $target_raw, $matches)) {
        return "<span class='badge' style='background: rgba(13,202,240,0.15); color: #0dcaf0; border: 1px solid rgba(13,202,240,0.3); font-size: 0.65rem; font-weight: 800; letter-spacing: 0.5px; padding: 4px 8px;'><i class='fa-solid fa-hashtag me-1'></i> Topik ID: {$matches[2]}</span><br><span class='text-dim mt-1 d-inline-block' style='font-size: 0.75rem;'>" . htmlspecialchars($target_raw) . "</span>";
    } else {
        return "<span class='badge' style='background: rgba(255,255,255,0.1); color: #cbd5e1; border: 1px solid rgba(255,255,255,0.2); font-size: 0.65rem; font-weight: 800; letter-spacing: 0.5px; padding: 4px 8px;'><i class='fa-solid fa-globe me-1'></i> Target Chat/Grup</span><br><span class='text-dim mt-1 d-inline-block' style='font-size: 0.75rem;'>" . htmlspecialchars($target_raw) . "</span>";
    }
}

// =========================================================================
// LOGIKA FILTER STATUS & PAGINATION (GLOBAL)
// =========================================================================
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';
$where_clause = "pemilik = '$username_aktif'";

if ($filter_status === 'sukses') { $where_clause .= " AND status = 'sukses'"; } 
elseif ($filter_status === 'tertunda') { $where_clause .= " AND status IN ('pending', 'tertunda')"; } 
elseif ($filter_status === 'proses') { $where_clause .= " AND status = 'proses'"; } 
elseif ($filter_status === 'gagal') { $where_clause .= " AND status NOT IN ('sukses', 'pending', 'tertunda', 'proses')"; }

$param_status = ($filter_status != '') ? "&status=" . urlencode($filter_status) : "";

$limit = 30; 
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$q_total = $conn->query("SELECT COUNT(id) as total FROM jadwal_post WHERE $where_clause");
$total_data = $q_total->fetch_assoc()['total'];
$total_pages = ceil($total_data / $limit);

// =========================================================================
// FITUR AJAX AUTO-REFRESH (DIJALANKAN DI LATAR BELAKANG)
// =========================================================================
if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
    header('Content-Type: application/json');
    $rows_html = "";
    $modals_html = "";

    $query = $conn->query("SELECT * FROM jadwal_post WHERE $where_clause ORDER BY jadwal DESC LIMIT $limit OFFSET $offset");
    
    if ($query->num_rows > 0) {
        while ($row = $query->fetch_assoc()) {
            
            // LOGIKA BADGE SULTAN
            if ($row['status'] == 'pending' || $row['status'] == 'tertunda') {
                $badge_style = 'background: rgba(59, 130, 246, 0.1); color: #60a5fa; border: 1px solid rgba(59, 130, 246, 0.4);';
                $status_text = 'Pending / Antre';
                $status_icon = '<i class="fa-regular fa-clock me-1"></i>';
                $modal_icon = 'fa-clock'; $modal_color = '#60a5fa'; $modal_bg = 'rgba(59, 130, 246, 0.1)'; $modal_border = 'rgba(59, 130, 246, 0.3)';
            } elseif ($row['status'] == 'proses') {
                $badge_style = 'background: rgba(245, 158, 11, 0.15); color: #fcd34d; border: 1px solid rgba(245, 158, 11, 0.5); box-shadow: 0 0 10px rgba(245, 158, 11, 0.3); animation: pulseGlow 1.5s infinite;';
                $status_text = 'Sedang Dikirim';
                $status_icon = '<i class="fa-solid fa-spinner fa-spin me-1"></i>';
                $modal_icon = 'fa-spinner fa-spin'; $modal_color = '#f59e0b'; $modal_bg = 'rgba(245, 158, 11, 0.1)'; $modal_border = 'rgba(245, 158, 11, 0.3)';
            } elseif ($row['status'] == 'sukses') {
                $badge_style = 'background: rgba(16, 185, 129, 0.15); color: #6ee7b7; border: 1px solid rgba(16, 185, 129, 0.4);';
                $status_text = 'Sukses';
                $status_icon = '<i class="fa-solid fa-check-double me-1"></i>';
                $modal_icon = 'fa-circle-check'; $modal_color = '#10b981'; $modal_bg = 'rgba(16, 185, 129, 0.1)'; $modal_border = 'rgba(16, 185, 129, 0.3)';
            } else {
                $badge_style = 'background: rgba(239, 68, 68, 0.15); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.4);';
                $status_text = 'Gagal';
                $status_icon = '<i class="fa-solid fa-circle-xmark me-1"></i>';
                $modal_icon = 'fa-triangle-exclamation'; $modal_color = '#ef4444'; $modal_bg = 'rgba(239, 68, 68, 0.1)'; $modal_border = 'rgba(239, 68, 68, 0.3)';
            }

            // IKON PLATFORM
            $plat_icon = 'fa-solid fa-robot'; $icon_bg = 'rgba(255, 255, 255, 0.05)'; $icon_color = '#94a3b8'; $platform_name = strtoupper($row['platform']);
            if(strpos(strtolower($row['platform']), 'telegram') !== false || strpos(strtolower($row['platform']), 'userbot') !== false) {
                $plat_icon = 'fa-brands fa-telegram'; $icon_bg = 'rgba(0, 242, 254, 0.1)'; $icon_color = '#00f2fe'; $platform_name = 'TELEGRAM';
            } elseif(strpos(strtolower($row['platform']), 'whatsapp') !== false) {
                $plat_icon = 'fa-brands fa-whatsapp'; $icon_bg = 'rgba(16, 185, 129, 0.1)'; $icon_color = '#10b981'; $platform_name = 'WHATSAPP';
            }

            $log_tampil = htmlspecialchars($row['log_eksekusi'] ?? 'Belum ada log/masih antre.');
            if ($row['status'] == 'sukses') {
                $log_tampil = "<strong class='text-success'><i class='fa-solid fa-check-circle me-2'></i> Pesan berhasil mendarat di target.</strong><br><br><span class='text-dim small'>Sistem meta mencatat pengiriman sukses.</span>";
            }

            $rows_html .= '
            <tr>
                <td class="text-center"><input class="custom-chk checkItem" type="checkbox" name="cek_id[]" value="'.$row['id'].'"></td>
                <td><span class="text-dim fw-bold" style="font-family: monospace; font-size: 0.9rem;">#'.$row['id'].'</span></td>
                <td>
                    <div class="fw-bold text-white mb-1" style="font-size: 1.1rem;">'.date('H:i', strtotime($row['jadwal'])).'</div>
                    <div class="text-dim" style="font-size: 0.75rem;">'.date('d M Y', strtotime($row['jadwal'])).'</div>
                </td>
                <td>
                    <div class="d-flex align-items-center gap-2">
                        <div style="width: 32px; height: 32px; border-radius: 10px; background: '.$icon_bg.'; display: flex; justify-content: center; align-items: center; border: 1px solid '.str_replace('0.1)', '0.2)', $icon_bg).';">
                            <i class="'.$plat_icon.'" style="color: '.$icon_color.'; font-size: 1rem;"></i>
                        </div>
                        <span class="text-white fw-bold" style="font-size: 0.8rem;">'.$platform_name.'</span>
                    </div>
                </td>
                <td>
                    <div class="text-white text-truncate fw-semibold mb-2" style="max-width: 300px; font-size: 0.95rem;" title="'.htmlspecialchars($row['pesan'] ?? '').'">'.htmlspecialchars($row['pesan'] ?? '').'</div>
                    <div>'.formatTampilanTarget($row['target_url']).'</div>
                </td>
                <td class="text-center">
                    <div class="badge px-3 py-2" style="border-radius: 10px; font-weight: 800; font-size: 0.7rem; '.$badge_style.'">
                        '.$status_icon.' '.strtoupper($status_text).'
                    </div>
                </td>
                <td class="text-center">
                    <div class="d-flex justify-content-center gap-2">
                        <button type="button" class="btn-action-sultan view" data-bs-toggle="modal" data-bs-target="#logModal'.$row['id'].'" title="Detail Log"><i class="fa-solid fa-eye"></i></button>
                        <button type="button" class="btn-action-sultan edit" data-bs-toggle="modal" data-bs-target="#editModal'.$row['id'].'" title="Edit & Resend"><i class="fa-solid fa-pen-to-square"></i></button>
                        <a href="?hapus='.$row['id'].'&page='.$page.$param_status.'" class="btn-action-sultan delete" onclick="return confirm(\'Hapus jadwal ini?\')"><i class="fa-solid fa-trash-can"></i></a>
                    </div>
                </td>
            </tr>';

            // HTML MODALS
            $modals_html .= '
            <div class="modal fade" id="logModal'.$row['id'].'" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content" style="background: rgba(10, 15, 25, 0.95); backdrop-filter: blur(25px); border: 1px solid '.$modal_border.'; border-radius: 24px; box-shadow: 0 25px 60px rgba(0,0,0,0.8), inset 0 0 20px '.$modal_bg.';">
                        <div class="modal-header border-0 pb-0 justify-content-end"><button type="button" class="btn-close btn-close-white opacity-50" data-bs-dismiss="modal"></button></div>
                        <div class="modal-body text-center p-4 pt-0">
                            <div style="width: 80px; height: 80px; background: '.$modal_bg.'; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; border: 1px solid '.$modal_border.';">
                                <i class="fa-solid '.$modal_icon.' fa-3x" style="color: '.$modal_color.';"></i>
                            </div>
                            <h5 class="text-white fw-bold mb-4">Status Pesan: <span style="color: '.$modal_color.';">'.strtoupper($status_text).'</span></h5>
                            <div class="text-start p-3" style="background: rgba(0,0,0,0.4); border-radius: 16px; border: 1px solid rgba(255,255,255,0.05); font-size: 0.95rem; color: #cbd5e1;">'.$log_tampil.'</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="modal fade" id="editModal'.$row['id'].'" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content" style="background: rgba(10, 15, 25, 0.95); backdrop-filter: blur(25px); border: 1px solid rgba(245, 158, 11, 0.3); border-radius: 24px;">
                        <div class="modal-header" style="border-bottom: 1px solid rgba(255,255,255,0.05); padding: 20px 25px;">
                            <h5 class="modal-title text-warning fw-bold"><i class="fa-solid fa-pen-to-square me-2"></i> Edit & Kirim Ulang</h5>
                            <button type="button" class="btn-close btn-close-white opacity-50" data-bs-dismiss="modal"></button>
                        </div>
                        <form action="" method="POST">
                            <div class="modal-body text-start p-4">
                                <input type="hidden" name="id_edit" value="'.$row['id'].'">
                                <div class="mb-4">
                                    <label class="form-label text-dim small fw-bold text-uppercase">Target URL / Nomor</label>
                                    <input type="text" name="target_edit" class="form-control input-modal-sultan" value="'.htmlspecialchars($row['target_url']).'" required>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label text-dim small fw-bold text-uppercase">URL Media (Opsional)</label>
                                    <input type="text" name="url_gambar_edit" class="form-control input-modal-sultan" value="'.htmlspecialchars($row['url_gambar'] ?? '').'">
                                </div>
                                <div class="mb-2">
                                    <label class="form-label text-dim small fw-bold text-uppercase">Isi Pesan Promosi</label>
                                    <textarea name="pesan_edit" class="form-control input-modal-sultan" rows="6" required>'.htmlspecialchars($row['pesan']).'</textarea>
                                </div>
                            </div>
                            <div class="modal-footer border-0 pt-0 pb-4 px-4">
                                <button type="submit" name="simpan_edit" class="btn w-100 fw-bold text-dark" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); border-radius: 14px; padding: 15px;">LUNCURKAN ULANG SEKARANG</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>';
        }
    } else {
        $rows_html = '<tr><td colspan="7" class="text-center py-5 border-0"><div style="width: 80px; height: 80px; margin: 0 auto 20px; background: rgba(255,255,255,0.02); border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 1px dashed rgba(255,255,255,0.1);"><i class="fa-solid fa-folder-open fa-2x text-dim"></i></div><h6 class="text-white fw-bold mb-1">Riwayat Kosong</h6><p class="text-dim small">Belum ada antrean saat ini.</p></td></tr>';
    }

    echo json_encode(['rows' => $rows_html, 'modals' => $modals_html]);
    exit;
}

// =========================================================================
// PROSES AKSI PENGGUNA (POST/GET)
// =========================================================================
if (isset($_POST['simpan_edit'])) {
    $id_edit = (int)$_POST['id_edit'];
    $pesan_baru = $conn->real_escape_string($_POST['pesan_edit']);
    $target_baru = $conn->real_escape_string($_POST['target_edit']);
    $url_gambar_baru = $conn->real_escape_string(trim($_POST['url_gambar_edit']));
    $conn->query("UPDATE jadwal_post SET pesan = '$pesan_baru', target_url = '$target_baru', url_gambar = '$url_gambar_baru', status = 'pending', jadwal = NOW(), log_eksekusi = '' WHERE id = $id_edit AND pemilik = '$username_aktif'");
    echo "<script>alert('Pesan diedit dan dijadwalkan ulang!'); window.location='riwayat.php?page=$page$param_status';</script>";
}

if (isset($_GET['hapus'])) {
    $id_hapus = (int)$_GET['hapus'];
    $conn->query("DELETE FROM jadwal_post WHERE id = $id_hapus AND pemilik = '$username_aktif'");
    echo "<script>window.location='riwayat.php?page=$page$param_status';</script>";
}

if (isset($_POST['hapus_massal']) && !empty($_POST['cek_id'])) {
    $id_list = implode(',', array_map('intval', $_POST['cek_id']));
    $conn->query("DELETE FROM jadwal_post WHERE id IN ($id_list) AND pemilik = '$username_aktif'");
    echo "<script>alert('Antrean dihapus!'); window.location='riwayat.php?page=$page$param_status';</script>";
}

if (isset($_POST['resend_massal']) && !empty($_POST['cek_id'])) {
    $id_list = implode(',', array_map('intval', $_POST['cek_id']));
    $conn->query("UPDATE jadwal_post SET status = 'pending', jadwal = NOW(), log_eksekusi = '' WHERE id IN ($id_list) AND pemilik = '$username_aktif'");
    echo "<script>alert('Antrean dijadwalkan ulang!'); window.location='riwayat.php?page=$page$param_status';</script>";
}

if (isset($_GET['bersihkan'])) {
    $conn->query("DELETE FROM jadwal_post WHERE pemilik = '$username_aktif'"); 
    echo "<script>window.location='riwayat.php';</script>";
}

// HTML LAYOUT (HANYA DIMUAT SAAT PERTAMA KALI ATAU REFRESH MANUAL)
include 'header.php'; 
include 'sidebar.php'; 
?>

<style>
    @keyframes slideUpFade { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes pulseGlow { 0% { opacity: 1; box-shadow: 0 0 5px rgba(245,158,11,0.2); } 50% { opacity: 0.7; box-shadow: 0 0 20px rgba(245,158,11,0.6); } 100% { opacity: 1; box-shadow: 0 0 5px rgba(245,158,11,0.2); } }
    .animate-slide-up { animation: slideUpFade 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards; opacity: 0; }
    .delay-1 { animation-delay: 0.1s; } .delay-2 { animation-delay: 0.2s; }
    
    .table-wrapper { width: 100%; overflow-x: auto; padding-bottom: 20px;}
    .table-sultan { width: 100%; border-collapse: separate; border-spacing: 0 12px; min-width: 900px; }
    .table-sultan thead th { border: none; color: #64748b; font-size: 0.75rem; letter-spacing: 1.5px; padding: 0 20px 5px 20px; font-weight: 800; text-transform: uppercase; }
    .table-sultan tbody tr { background: rgba(255,255,255,0.015); transition: 0.3s; box-shadow: inset 0 0 0 1px rgba(255,255,255,0.03); }
    .table-sultan tbody tr:hover { background: rgba(255,255,255,0.04); transform: translateY(-4px); box-shadow: 0 15px 35px rgba(0,0,0,0.4), inset 0 0 0 1px rgba(255,255,255,0.1); }
    .table-sultan td { border: none; padding: 20px; vertical-align: middle; }
    .table-sultan td:first-child { border-top-left-radius: 16px; border-bottom-left-radius: 16px; }
    .table-sultan td:last-child { border-top-right-radius: 16px; border-bottom-right-radius: 16px; }

    .custom-chk { width: 22px; height: 22px; background: rgba(0,0,0,0.4); border: 2px solid rgba(255,255,255,0.15); border-radius: 6px; cursor: pointer; transition: 0.3s; appearance: none; position: relative; display: flex; align-items: center; justify-content: center; margin: 0 auto; }
    .custom-chk:checked { background: #00E5FF; border-color: #00E5FF; box-shadow: 0 0 15px rgba(0,229,255,0.5); }
    .custom-chk:checked::after { content: '\f00c'; font-family: 'Font Awesome 6 Free'; font-weight: 900; color: #000; font-size: 0.8rem; }

    .btn-action-sultan { width: 38px; height: 38px; display: inline-flex; align-items: center; justify-content: center; border-radius: 12px; transition: 0.3s; border: 1px solid transparent; background: rgba(255,255,255,0.03); color: #94a3b8;}
    .btn-action-sultan.view:hover { background: rgba(0, 229, 255, 0.1); color: #00E5FF; border-color: rgba(0, 229, 255, 0.4); box-shadow: 0 0 15px rgba(0,229,255,0.2); transform: translateY(-2px);}
    .btn-action-sultan.edit:hover { background: rgba(245, 158, 11, 0.1); color: #f59e0b; border-color: rgba(245, 158, 11, 0.4); box-shadow: 0 0 15px rgba(245,158,11,0.2); transform: translateY(-2px);}
    .btn-action-sultan.delete:hover { background: rgba(239, 68, 68, 0.1); color: #ef4444; border-color: rgba(239, 68, 68, 0.4); box-shadow: 0 0 15px rgba(239,68,68,0.2); transform: translateY(-2px);}

    .filter-sultan { background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.08); border-radius: 14px; padding: 8px 15px; color: #fff; outline: none; cursor: pointer; font-size: 0.85rem; font-weight: 700;}
    .btn-bulk { border-radius: 12px; padding: 8px 18px; font-weight: 800; font-size: 0.85rem; transition: 0.3s; }
    .btn-bulk-danger { background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.3); }
    .btn-bulk-warning { background: rgba(245, 158, 11, 0.1); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.3); }
    .input-modal-sultan { background: rgba(0,0,0,0.4) !important; border: 1px solid rgba(255,255,255,0.08) !important; color: #fff !important; border-radius: 12px; padding: 12px 15px;}
</style>

<div class="main-wrapper pb-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-end mb-5 animate-slide-up">
        <div>
            <h2 class="fw-bold mb-1" style="color: #fff; font-size: 2.2rem;">Riwayat & Antrean</h2>
            <p class="text-dim mb-0" style="font-size: 1rem;">Pantau status otomatis. (Total: <b class="text-white"><?= number_format($total_data) ?></b> Data)</p>
        </div>
        <div class="mt-3 mt-md-0">
            <a href="?bersihkan=true" class="btn btn-bulk-danger" onclick="return confirm('Yakin bersihkan log?')"><i class="fa-solid fa-fire me-2"></i> Bersihkan Log</a>
        </div>
    </div>

    <div class="d-flex justify-content-end mb-4 animate-slide-up delay-1">
        <form action="" method="GET" class="d-flex align-items-center gap-2">
            <span class="text-dim small fw-bold mb-0"><i class="fa-solid fa-filter me-1 text-info"></i> Filter:</span>
            <select name="status" class="filter-sultan" onchange="this.form.submit()">
                <option value="" style="background: #0f172a;">Semua Status</option>
                <option value="proses" style="background: #0f172a; color: #f59e0b;" <?= ($filter_status == 'proses') ? 'selected' : '' ?>>🔄 Sedang Dikirim</option>
                <option value="sukses" style="background: #0f172a; color: #10b981;" <?= ($filter_status == 'sukses') ? 'selected' : '' ?>>✅ Sukses</option>
                <option value="tertunda" style="background: #0f172a; color: #3b82f6;" <?= ($filter_status == 'tertunda') ? 'selected' : '' ?>>⏳ Pending</option>
                <option value="gagal" style="background: #0f172a; color: #ef4444;" <?= ($filter_status == 'gagal') ? 'selected' : '' ?>>❌ Gagal</option>
            </select>
        </form>
    </div>

    <form action="" method="POST" id="formBulkDelete" class="animate-slide-up delay-2">
        <div id="bulkActionContainer" style="min-height: 45px; display: none; margin-bottom: 15px;">
            <button type="submit" name="hapus_massal" class="btn btn-bulk btn-bulk-danger me-2" onclick="return confirm('Hapus antrean terpilih?')"><i class="fa-solid fa-trash-can me-2"></i> Hapus (<span id="countSelected">0</span>)</button>
            <button type="submit" name="resend_massal" class="btn btn-bulk btn-bulk-warning" onclick="return confirm('Kirim ulang antrean terpilih?')"><i class="fa-solid fa-rotate-right me-2"></i> Kirim Ulang (<span id="countResendSelected">0</span>)</button>
        </div>

        <div class="table-wrapper">
            <table class="table-sultan">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 60px;"><input class="custom-chk" type="checkbox" id="checkAll"></th>
                        <th style="width: 80px;">ID</th><th style="width: 150px;">WAKTU</th><th style="width: 150px;">JALUR</th>
                        <th>TARGET & PESAN</th><th class="text-center" style="width: 140px;">STATUS</th><th class="text-center" style="width: 160px;">AKSI</th>
                    </tr>
                </thead>
                <tbody id="tabel-body">
                    <tr><td colspan="7" class="text-center py-5"><i class="fa-solid fa-spinner fa-spin fa-2x text-dim mb-3"></i><br><span class="text-dim">Memuat data...</span></td></tr>
                </tbody>
            </table>
        </div>
        
        <?php if ($total_pages > 1): ?>
        <div class="p-3 mt-2" style="background: rgba(0,0,0,0.2); border-radius: 16px;">
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center mb-0" style="gap: 5px;">
                    <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $page - 1 ?><?= $param_status ?>" style="background: rgba(255,255,255,0.05); border: none; color: #cbd5e1; border-radius: 8px;"><i class="fa-solid fa-chevron-left"></i> Prev</a>
                    </li>
                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                        <li class="page-item"><a class="page-link fw-bold" href="?page=<?= $i ?><?= $param_status ?>" style="<?= ($i == $page) ? 'background: #00E5FF; color: #000;' : 'background: rgba(255,255,255,0.05); color: #cbd5e1;' ?> border: none; border-radius: 8px; width: 35px; text-align: center;"><?= $i ?></a></li>
                    <?php endfor; ?>
                    <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $page + 1 ?><?= $param_status ?>" style="background: rgba(255,255,255,0.05); border: none; color: #cbd5e1; border-radius: 8px;">Next <i class="fa-solid fa-chevron-right"></i></a>
                    </li>
                </ul>
            </nav>
        </div>
        <?php endif; ?>
    </form>
</div>

<div id="modals-container"></div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // VARIABEL AJAX
    const currentPage = <?= $page ?>;
    const currentFilter = "<?= $filter_status ?>";
    const tbody = document.getElementById('tabel-body');
    const modalsContainer = document.getElementById('modals-container');
    const checkAll = document.getElementById('checkAll');
    const bulkContainer = document.getElementById('bulkActionContainer');

    // FUNGSI TARIK DATA (AJAX)
    function muatDataRiwayat() {
        // Simpan state checkbox yang lagi dicentang user sebelum ditimpa AJAX
        let checkedIds = Array.from(document.querySelectorAll('.checkItem:checked')).map(cb => cb.value);

        fetch(`riwayat.php?ajax=1&page=${currentPage}&status=${currentFilter}`)
            .then(response => response.json())
            .then(data => {
                // Ganti HTML Body & Modal
                tbody.innerHTML = data.rows;
                modalsContainer.innerHTML = data.modals;
                
                // Centang kembali kotak yang sebelumnya dipilih
                checkedIds.forEach(id => {
                    let cb = document.querySelector(`.checkItem[value="${id}"]`);
                    if(cb) cb.checked = true;
                });
                updateActionButtons();
            })
            .catch(error => console.error('Gagal mengambil data:', error));
    }

    // UPDATE TOMBOL HAPUS/RESEND MASSAL
    function updateActionButtons() {
        const checkedBoxes = document.querySelectorAll('.checkItem:checked');
        const checkedCount = checkedBoxes.length;
        const totalBoxes = document.querySelectorAll('.checkItem').length;
        
        document.getElementById('countSelected').textContent = checkedCount;
        document.getElementById('countResendSelected').textContent = checkedCount;
        
        if(checkedCount > 0) {
            bulkContainer.style.display = 'block';
        } else {
            bulkContainer.style.display = 'none';
        }
        
        if (checkAll) checkAll.checked = (checkedCount === totalBoxes && totalBoxes > 0);
    }

    // EVENT LISTENER DELEGASI (Agar Checkbox hasil AJAX tetap bisa di-klik)
    tbody.addEventListener('change', function(e) {
        if(e.target && e.target.classList.contains('checkItem')) {
            updateActionButtons();
        }
    });

    if (checkAll) {
        checkAll.addEventListener('change', function() {
            document.querySelectorAll('.checkItem').forEach(item => {
                item.checked = checkAll.checked;
            });
            updateActionButtons();
        });
    }

    // EKSEKUSI AJAX PERTAMA KALI SAAT HALAMAN DIBUKA
    muatDataRiwayat();

    // JALANKAN AUTO-REFRESH SETIAP 3 DETIK (DENGAN PENDETEKSI MODAL)
    setInterval(function() {
        let adaModalTerbuka = document.querySelector('.modal.show');
        if (!adaModalTerbuka) {
            muatDataRiwayat();
        }
    }, 3000);
});
</script>

<?php include 'footer.php'; ?>
