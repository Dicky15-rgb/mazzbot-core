<?php
session_start();

// Cek akses: Pastikan hanya admin yang bisa buka
if (strtolower($_SESSION['role'] ?? 'member') !== 'admin') {
    die("Akses Ditolak! Halaman ini khusus Admin.");
}

$conn = new mysqli("localhost", "sql_botautoposting_my_id", "917959c44275a8", "sql_botautoposting_my_id");
if ($conn->connect_error) {
    die("Koneksi DB Gagal: " . $conn->connect_error);
}

$pesan_sukses = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_maintenance'])) {
    $status_baru = $_POST['aksi_maintenance'] === 'aktifkan' ? 'on' : 'off';
    
    $conn->query("UPDATE pengaturan_global SET nilai = '$status_baru' WHERE kunci = 'mode_maintenance'");
    if ($conn->affected_rows == 0) {
        $conn->query("INSERT INTO pengaturan_global (kunci, nilai) VALUES ('mode_maintenance', '$status_baru')");
    }
    
    $pesan_sukses = "Mode Maintenance berhasil diubah menjadi: <b>" . strtoupper($status_baru) . "</b>";
}

$status_saat_ini = 'off';
$q_maint = $conn->query("SELECT nilai FROM pengaturan_global WHERE kunci = 'mode_maintenance' LIMIT 1");
if ($q_maint && $q_maint->num_rows > 0) {
    $status_saat_ini = strtolower(trim($q_maint->fetch_assoc()['nilai']));
}

include 'header.php';  
include 'sidebar.php'; 
?>

<style>
    /* Desain Kartu Modern */
    .maint-card {
        border-radius: 15px;
        overflow: hidden;
        border: none;
        box-shadow: 0 10px 30px rgba(0,0,0,0.08);
    }
    .maint-header {
        background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
        color: white;
        padding: 35px 20px;
    }
    .maint-box-status {
        background-color: #f8f9fa; 
        border-radius: 12px; 
        border: 2px dashed #e9ecef;
    }
    
    /* Indikator Animasi Sinyal */
    .signal-box {
        display: inline-flex;
        align-items: center;
        background: white;
        padding: 15px 30px;
        border-radius: 50px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
    }
    .signal-dot {
        width: 14px;
        height: 14px;
        border-radius: 50%;
        margin-right: 15px;
    }
    .signal-text {
        font-weight: 800;
        font-size: 1.1rem;
        letter-spacing: 0.5px;
    }
    
    /* Warna Dinamis */
    .state-off .signal-dot { background-color: #10b981; box-shadow: 0 0 10px #10b981; animation: pulse-green 1.5s infinite; }
    .state-off .signal-text { color: #10b981; }
    
    .state-on .signal-dot { background-color: #ef4444; box-shadow: 0 0 10px #ef4444; animation: pulse-red 1.5s infinite; }
    .state-on .signal-text { color: #ef4444; }

    @keyframes pulse-green {
        0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
        70% { box-shadow: 0 0 0 10px rgba(16, 185, 129, 0); }
        100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
    }
    @keyframes pulse-red {
        0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
        70% { box-shadow: 0 0 0 10px rgba(239, 68, 68, 0); }
        100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
    }
</style>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0 text-dark fw-bold"><i class="fa-solid fa-screwdriver-wrench text-danger me-2"></i> Pengaturan Sistem</h1>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="row justify-content-center mt-2">
                <div class="col-lg-6 col-md-8">
                    
                    <?php if ($pesan_sukses !== ""): ?>
                        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert" style="border-radius: 10px;">
                            <i class="fa-solid fa-circle-check me-2 fs-5 align-middle"></i> 
                            <span class="align-middle"><?php echo $pesan_sukses; ?></span>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <div class="card maint-card">
                        <div class="maint-header text-center">
                            <i class="fa-solid fa-server fa-4x mb-3 text-light opacity-75"></i>
                            <h3 class="fw-bold mb-0">Kontrol Maintenance</h3>
                            <p class="text-light opacity-50 mb-0 mt-1">Pusat Kendali Server Mazzbot</p>
                        </div>
                        
                        <div class="card-body p-4 p-md-5 text-center">
                            <p class="text-muted mb-4" style="font-size: 1.05rem; line-height: 1.6;">
                                Aktifkan mode ini saat Anda sedang melakukan <b>Upgrade VPS</b> atau <b>Perbaikan Sistem</b>. 
                                Sistem AI akan dijeda sementara dan pelanggan akan otomatis menerima pesan bahwa sistem sedang dalam pemeliharaan.
                            </p>

                            <div class="p-4 mb-4 maint-box-status">
                                <span class="d-block text-secondary mb-3 fw-bold text-uppercase" style="letter-spacing: 1px; font-size: 0.85rem;">Status Server Saat Ini</span>
                                
                                <?php if ($status_saat_ini === 'on'): ?>
                                    <div class="signal-box state-on">
                                        <div class="signal-dot"></div>
                                        <span class="signal-text">MAINTENANCE AKTIF</span>
                                    </div>
                                <?php else: ?>
                                    <div class="signal-box state-off">
                                        <div class="signal-dot"></div>
                                        <span class="signal-text">SISTEM NORMAL</span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <form method="POST" action="">
                                <?php if ($status_saat_ini === 'on'): ?>
                                    <button type="submit" name="aksi_maintenance" value="matikan" class="btn btn-success btn-lg w-100 fw-bold py-3 shadow-sm" style="border-radius: 10px;">
                                        <i class="fa-solid fa-play me-2"></i> KEMBALIKAN KE NORMAL
                                    </button>
                                <?php else: ?>
                                    <button type="submit" name="aksi_maintenance" value="aktifkan" class="btn btn-danger btn-lg w-100 fw-bold py-3 shadow-sm" style="border-radius: 10px;">
                                        <i class="fa-solid fa-power-off me-2"></i> AKTIFKAN MAINTENANCE SEKARANG
                                    </button>
                                <?php endif; ?>
                            </form>
                            
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<?php 
include 'footer.php'; 
?>