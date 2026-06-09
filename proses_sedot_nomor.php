<?php 
error_reporting(0); // Mencegah error minor membuat halaman blank putih
set_time_limit(0); 
session_start();
include 'koneksi.php';
include 'header.php'; 
include 'sidebar.php'; 

// 1. Tangkap Data dari Form
$platform = isset($_POST['platform']) ? $_POST['platform'] : '';
$group_link = isset($_POST['group_link']) ? $_POST['group_link'] : '';

if(empty($group_link)) {
    echo "<script>window.location='bulk_upload.php';</script>";
    exit;
}

// 2. LOGIKA DATA BENERAN (KONEKSI KE ENGINE API MAZZBOT)
if ($platform == 'whatsapp') {
    $port_engine = 3000;
} else if ($platform == 'telegram') {
    $port_engine = 3001;
} else {
    $port_engine = 3000;
}

$route_api = "/api/scrape-group"; 
$api_endpoint = "http://localhost:" . $port_engine . $route_api;

$postData = json_encode([
    'platform' => $platform,
    'url' => $group_link
]);

$ch = curl_init($api_endpoint);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_TIMEOUT, 60); 

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// 3. PARSING DATA HASIL SCRAPING
$nomor_list = [];
$total_didapat = 0;
$total_valid = 0;
$pesan_habis = false;

// LOGIKA PEMBACA ERROR NODE.JS YANG LEBIH PINTAR
if ($http_code == 200 && $response) {
    $result = json_decode($response, true);
    if(isset($result['data']) && is_array($result['data'])) {
        $nomor_list = $result['data'];
        $total_didapat = count($nomor_list);
        $total_valid = $total_didapat;
        
        // Cek jika mesin melaporkan data sudah habis disedot
        if(isset($result['message']) && $result['message'] == 'habis') {
            $pesan_habis = true;
        }
    }
} else {
    $pesan_error = "Terjadi kesalahan sistem (HTTP: $http_code)";
    if ($response) {
        $res_err = json_decode($response, true);
        if (isset($res_err['message'])) {
            $pesan_error = $res_err['message'];
        }
    } else {
        $pesan_error = "Sistem Node.js gagal merespon atau terjadi Timeout.";
    }
    
    $total_didapat = 0;
    $total_valid = 0;
    $nomor_list = [];
}
?>

<style>
    @keyframes slideInRight {
        from { opacity: 0; transform: translateX(-15px); }
        to { opacity: 1; transform: translateX(0); }
    }
    @keyframes popIn {
        from { opacity: 0; transform: scale(0.95); }
        to { opacity: 1; transform: scale(1); }
    }

    .result-wrapper { animation: popIn 0.4s ease-out; }

    .stat-box { 
        background: rgba(30, 41, 59, 0.6); 
        border: 1px solid rgba(255, 255, 255, 0.05); 
        border-radius: 16px; 
        padding: 20px; 
        display: flex; 
        align-items: center; 
        justify-content: space-between; 
    }

    .btn-download {
        background: linear-gradient(135deg, #0ea5e9, #0284c7);
        color: white;
        border-radius: 16px;
        transition: all 0.3s ease;
        border: none;
    }
    .btn-download:not([disabled]):hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 20px rgba(14, 165, 233, 0.3);
    }
    
    .list-wrapper {
        background: rgba(15, 23, 42, 0.4);
        border: 1px solid rgba(255, 255, 255, 0.05);
        border-radius: 20px;
        padding: 25px;
    }

    .data-row { 
        background: rgba(0, 0, 0, 0.2); 
        border: 1px solid rgba(255, 255, 255, 0.03); 
        border-radius: 12px; 
        padding: 14px 20px; 
        margin-bottom: 10px; 
        display: flex; 
        align-items: center; 
        justify-content: space-between; 
        transition: all 0.2s ease; 
        animation: slideInRight 0.4s ease-out forwards;
        opacity: 0;
    }
    .data-row:hover { 
        border-color: rgba(14, 165, 233, 0.4); 
        background: rgba(14, 165, 233, 0.05);
    }
    
    .status-tag { 
        background: rgba(16, 185, 129, 0.1); 
        color: #10b981; 
        padding: 5px 12px; 
        border-radius: 8px; 
        font-size: 0.75rem; 
        font-weight: 600; 
        border: 1px solid rgba(16, 185, 129, 0.2);
    }
</style>

<div class="main-wrapper" style="padding-bottom: 100px;">
    
    <div class="mb-4 d-flex justify-content-between align-items-end flex-wrap gap-3">
        <div>
            <a href="data_scraper.php" class="btn btn-sm btn-outline-secondary mb-3 text-secondary border-secondary" style="border-radius: 8px;">
                <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Form
            </a>
            <h3 class="fw-bolder text-white mb-1">Hasil Ekstraksi Nomor</h3>
            <p class="text-secondary small mb-0">URL Sumber: <span class="text-info"><?= htmlspecialchars($group_link); ?></span></p>
        </div>
        
        <?php if($total_didapat > 0 && !$pesan_habis): ?>
        <form action="proses_sedot_nomor.php" method="POST" class="m-0">
            <input type="hidden" name="platform" value="<?= htmlspecialchars($platform); ?>">
            <input type="hidden" name="group_link" value="<?= htmlspecialchars($group_link); ?>">
            <button type="submit" class="btn fw-bold px-4 py-2 text-white" style="background: #f59e0b; border-radius: 12px; box-shadow: 0 5px 15px rgba(245, 158, 11, 0.2); transition: 0.3s;">
                <i class="fa-solid fa-forward-fast me-2"></i> Lanjutkan Sedot Batch Berikutnya
            </button>
        </form>
        <?php endif; ?>
    </div>

    <?php if($pesan_habis): ?>
        <div class="alert py-3 px-4 small mb-4 border-0 d-flex align-items-center" style="background: rgba(16, 185, 129, 0.1); color: #10b981; border-radius: 12px;">
            <i class="fa-solid fa-circle-check fs-4 me-3"></i> 
            <div>
                <strong class="d-block mb-1 text-white">Target Tuntas Dibersihkan!</strong>
                Semua data member yang tersedia di grup ini telah sukses Anda ekstrak sepenuhnya.
            </div>
        </div>
    <?php endif; ?>
        
    <?php if(isset($pesan_error) && $http_code != 200): ?>
        <div class="alert alert-danger py-3 px-4 small mb-4 border-0 d-flex align-items-center" style="background: rgba(239, 68, 68, 0.1); color: #f87171; border-radius: 12px;">
            <i class="fa-solid fa-triangle-exclamation fs-4 me-3"></i> 
            <div>
                <strong class="d-block mb-1 text-white">Proses Dihentikan</strong>
                <?= htmlspecialchars($pesan_error); ?>
            </div>
        </div>
    <?php endif; ?>

    <div id="resultSection" class="result-wrapper">
        
        <div class="row g-3 mb-4 align-items-stretch">
            <div class="col-md-4">
                <div class="stat-box h-100">
                    <div>
                        <p class="text-secondary small mb-1 fw-bold">Nomor Baru Batch Ini</p>
                        <h2 class="text-white fw-bold mb-0"><?= number_format($total_didapat); ?></h2>
                    </div>
                    <i class="fa-solid fa-layer-group fs-2 text-secondary opacity-50"></i>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-box h-100">
                    <div>
                        <p class="text-secondary small mb-1 fw-bold">Status Validasi</p>
                        <h2 class="text-success fw-bold mb-0"><?= number_format($total_valid); ?></h2>
                    </div>
                    <i class="fa-solid fa-shield-check fs-2 text-success opacity-50"></i>
                </div>
            </div>
            <div class="col-md-4">
                <button onclick="downloadCSV()" <?= ($total_didapat == 0) ? 'disabled' : ''; ?> class="btn btn-download fw-bold w-100 h-100 shadow-sm" style="<?= ($total_didapat == 0) ? 'background: #374151; color: #9ca3af;' : ''; ?>">
                    <i class="fa-solid fa-file-csv me-2 fs-5"></i><br>
                    <span class="small mt-1 d-block">DOWNLOAD CSV BATCH INI</span>
                </button>
            </div>
        </div>

        <div class="list-wrapper">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h6 class="text-white fw-bold mb-0">Preview Data Batch Terbaru</h6>
                <?php if($total_didapat > 0): ?>
                    <span class="badge bg-secondary bg-opacity-25 text-light">Menampilkan max 10 baris</span>
                <?php endif; ?>
            </div>

            <div class="data-container">
                <?php 
                if($total_didapat > 0):
                    $icon_platform = ($platform == 'whatsapp') ? 'fa-whatsapp text-success' : 'fa-telegram text-info';
                    $counter = 1;
                    
                    foreach(array_slice($nomor_list, 0, 10) as $row): 
                        $delay = $counter * 0.05; 
                ?>
                <div class="data-row" style="animation-delay: <?= $delay ?>s;">
                    <div class="d-flex align-items-center">
                        <span class="text-secondary fw-bold text-center" style="width: 30px; font-size: 0.9rem;"><?= $counter; ?>.</span>
                        <div style="width: 1px; height: 20px; background: rgba(255,255,255,0.1); margin: 0 15px;"></div>
                        <i class="fa-brands <?= $icon_platform; ?> fs-5 me-3"></i>
                        <span class="text-white fw-bold" style="font-size: 0.95rem; letter-spacing: 0.5px;">
                            <?= htmlspecialchars(isset($row['nomor']) ? $row['nomor'] : (is_string($row) ? $row : '')); ?>
                        </span>
                    </div>
                    <div>
                        <span class="status-tag">
                            <i class="fa-solid fa-check me-1"></i> Baru & Valid
                        </span>
                    </div>
                </div>
                <?php 
                    $counter++;
                    endforeach; 
                else:
                ?>
                <div class="text-center py-5">
                    <i class="fa-regular fa-folder-open fs-1 text-secondary opacity-25 mb-3 d-block"></i>
                    <h6 class="text-white opacity-75">Tabel Kosong</h6>
                    <p class="text-secondary small mb-0">Tidak ada data baru yang berhasil diekstrak di sesi ini.</p>
                </div>
                <?php endif; ?>
            </div>
            
            <?php if($total_didapat > 10): ?>
            <div class="text-center mt-4 pt-3" style="border-top: 1px dashed rgba(255,255,255,0.05);">
                <p class="text-secondary small mb-0">... dan <b class="text-light"><?= number_format($total_didapat - 10); ?></b> baris data baru lainnya disembunyikan. Silakan unduh CSV.</p>
            </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<script>
function downloadCSV() {
    const dataScrape = <?php echo json_encode($nomor_list); ?>;
    const platform = "<?php echo htmlspecialchars($platform); ?>";

    if (!dataScrape || dataScrape.length === 0) return;

    let csvContent = "target_url,platform,status_data\n";

    dataScrape.forEach(function(row) {
        let nomor = "";
        let status = "Valid Ready";
        
        if(typeof row === 'object' && row !== null) {
            nomor = row.nomor ? row.nomor.toString().replace(/"/g, '""') : "";
            status = row.status ? row.status : "Valid Ready";
        } else {
            nomor = row.toString().replace(/"/g, '""');
        }
        
        csvContent += `"${nomor}","${platform}","${status}"\n`;
    });

    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement("a");
    const url = URL.createObjectURL(blob);

    link.setAttribute("href", url);
    link.setAttribute("download", "MazzBot_Batch_" + platform + "_" + new Date().getTime() + ".csv");
    link.style.visibility = 'hidden';
    
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}
</script>

<?php include 'footer.php'; ?>