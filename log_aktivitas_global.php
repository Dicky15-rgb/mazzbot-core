<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'koneksi.php';

// ==============================================================
// PROTEKSI HALAMAN: HANYA ADMIN YANG BOLEH MASUK
// ==============================================================
if (!isset($_SESSION['username']) || strtolower($_SESSION['role']) !== 'admin') {
    echo "<script>alert('Akses Ditolak! Anda bukan Admin.'); window.location.href='dashboard.php';</script>";
    exit;
}

// Ambil data log dari database (Maksimal 100 terbaru agar web tidak berat)
$log_data = [];
$q_log = $conn->query("SELECT * FROM log_aktivitas ORDER BY created_at DESC LIMIT 100");
if ($q_log && $q_log->num_rows > 0) {
    while ($row = $q_log->fetch_assoc()) {
        $log_data[] = $row;
    }
}

// Memanggil Header dan Sidebar
require_once 'header.php';
require_once 'sidebar.php';
?>

<div class="main-wrapper">
    <div class="container-fluid p-0">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold text-white m-0" style="letter-spacing: 0.5px;">
                    <i class="fa-solid fa-clipboard-list text-success me-2"></i>Log Aktivitas Global
                </h4>
                <p class="text-dim small mt-1 mb-0">Pantau seluruh pergerakan dan aktivitas member secara real-time.</p>
            </div>
            <div>
                <button onclick="location.reload()" class="btn btn-sm btn-dark" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1) !important;">
                    <i class="fa-solid fa-rotate-right me-1 text-info"></i> Refresh Data
                </button>
            </div>
        </div>

        <div class="custom-card">
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle">
                    <thead>
                        <tr>
                            <th width="15%">WAKTU</th>
                            <th width="15%">USERNAME</th>
                            <th width="20%">AKSI</th>
                            <th width="35%">DETAIL</th>
                            <th width="15%">IP ADDRESS</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($log_data)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-4 text-dim">Belum ada aktivitas yang tercatat di sistem.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($log_data as $log): 
                                // Bikin warna label (badge) berdasarkan jenis aksi biar keren
                                $badge_color = 'bg-secondary';
                                $aksi_kecil = strtolower($log['aksi']);
                                
                                if (strpos($aksi_kecil, 'login') !== false) $badge_color = 'bg-primary';
                                if (strpos($aksi_kecil, 'broadcast') !== false) $badge_color = 'bg-success';
                                if (strpos($aksi_kecil, 'hapus') !== false || strpos($aksi_kecil, 'gagal') !== false) $badge_color = 'bg-danger';
                                if (strpos($aksi_kecil, 'pengaturan') !== false || strpos($aksi_kecil, 'update') !== false) $badge_color = 'bg-warning text-dark';
                            ?>
                                <tr>
                                    <td>
                                        <span class="text-white" style="font-size: 0.85rem;"><?= date('d M Y', strtotime($log['created_at'])) ?></span><br>
                                        <span class="text-dim" style="font-size: 0.75rem;"><i class="fa-regular fa-clock me-1"></i><?= date('H:i:s', strtotime($log['created_at'])) ?> WIB</span>
                                    </td>
                                    <td>
                                        <span class="fw-bold text-white"><?= htmlspecialchars($log['username']) ?></span>
                                    </td>
                                    <td>
                                        <span class="badge <?= $badge_color ?>" style="font-size: 0.7rem; padding: 5px 8px; letter-spacing: 0.5px;">
                                            <?= strtoupper(htmlspecialchars($log['aksi'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="text-dim" style="font-size: 0.85rem;">
                                            <?= htmlspecialchars($log['detail']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="text-dim" style="font-size: 0.8rem; font-family: monospace;">
                                            <i class="fa-solid fa-network-wired me-1" style="font-size: 0.7rem;"></i> <?= htmlspecialchars($log['ip_address'] ?? 'Tidak diketahui') ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

</body>
</html>