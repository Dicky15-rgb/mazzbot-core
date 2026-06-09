<?php 
session_start();
require 'koneksi.php';

$lokasi_sesi_wa = '/www/wwwroot/mazzbot.xyz/wa-api/sessions/'; 
$NODE_SERVER = 'http://127.0.0.1:3000'; 

// JEMBATAN AJAX CURL UNTUK MINTA QR
if (isset($_POST['action']) && $_POST['action'] === 'get_qr') {
    header('Content-Type: application/json');
    $nomor_req = $_POST['nomor'];
    
    $ch = curl_init($NODE_SERVER . '/create-session');
    $payload = json_encode(array("session_id" => $nomor_req));
    
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type:application/json'));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 45); 
    
    $result = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    
    if ($result === false || $httpcode == 0) {
        echo json_encode(['status' => 'error', 'message' => "Node.js WA Offline. Error: $err"]);
    } else {
        echo $result; 
    }
    exit; 
}

// CEK STATUS
if (isset($_POST['action']) && $_POST['action'] === 'check_status') {
    header('Content-Type: application/json');
    $nomor_req = $_POST['nomor'];
    
    $ch_status = curl_init($NODE_SERVER . '/check-number');
    $payload_status = json_encode(['session_id' => $nomor_req, 'number' => $nomor_req]);
    
    curl_setopt($ch_status, CURLOPT_POSTFIELDS, $payload_status);
    curl_setopt($ch_status, CURLOPT_HTTPHEADER, array('Content-Type:application/json'));
    curl_setopt($ch_status, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch_status, CURLOPT_TIMEOUT, 3);
    
    $res_status = curl_exec($ch_status);
    curl_close($ch_status);

    if ($res_status) {
        $json_status = json_decode($res_status, true);
        if (isset($json_status['status']) && $json_status['status'] === 'success') {
            echo json_encode(['status' => 'connected']);
            exit;
        }
    }
    
    echo json_encode(['status' => 'waiting']);
    exit;
}

if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }
include 'header.php'; 
include 'sidebar.php'; 

$user_aktif = $_SESSION['username'];
$level_member = strtolower($_SESSION['level'] ?? 'free');
$role_member = strtolower($_SESSION['role'] ?? 'member');

$limit_akun = 1; 
if ($level_member === 'vip' || $role_member === 'admin') {
    $limit_akun = 7; 
}

$notif = '';

// HAPUS WA
if (isset($_GET['hapus_wa'])) {
    $nomor_hapus = $conn->real_escape_string($_GET['hapus_wa']);
    
    $ch = curl_init($NODE_SERVER . '/delete');
    $payload = json_encode(array("session_id" => $nomor_hapus));
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type:application/json'));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5); 
    curl_exec($ch);
    curl_close($ch);

    $conn->query("DELETE FROM akun_koneksi WHERE pemilik = '$user_aktif' AND platform = 'whatsapp' AND nomor_akun = '$nomor_hapus'");
    
    $folder_sesi = $lokasi_sesi_wa . 'auth_info_' . $nomor_hapus;
    if (is_dir($folder_sesi)) {
        $files = glob("$folder_sesi/*");
        foreach($files as $file){
            if(is_file($file)) { @unlink($file); }
        }
        @rmdir($folder_sesi);
    }
    $notif = "<div class='alert alert-success fw-bold animasi-muncul' style='background: rgba(16, 185, 129, 0.15); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.4); border-radius: 12px;'><i class='fa-solid fa-check-circle me-2'></i> Nomor $nomor_hapus berhasil dihapus.</div>";
}

// TAMBAH WA
if (isset($_POST['tambah_wa'])) {
    $nomor_baru = preg_replace('/[^0-9]/', '', $_POST['nomor_wa']);
    $q_hitung = $conn->query("SELECT COUNT(*) as total FROM akun_koneksi WHERE pemilik = '$user_aktif' AND platform = 'whatsapp'");
    $total_sekarang = $q_hitung->fetch_assoc()['total'];

    if ($total_sekarang >= $limit_akun) {
        $notif = "<div class='alert alert-danger fw-bold animasi-muncul' style='background: rgba(239, 68, 68, 0.15); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.4); border-radius: 12px;'><i class='fa-solid fa-lock me-2'></i> Batas maksimal akun tercapai ($limit_akun Nomor). Silakan upgrade VIP!</div>";
    } else {
        $q_cek = $conn->query("SELECT id FROM akun_koneksi WHERE pemilik = '$user_aktif' AND platform = 'whatsapp' AND nomor_akun = '$nomor_baru'");
        if ($q_cek->num_rows == 0) {
            $conn->query("INSERT INTO akun_koneksi (pemilik, platform, nomor_akun, status) VALUES ('$user_aktif', 'whatsapp', '$nomor_baru', 'pending')");
            $notif = "<div class='alert alert-success fw-bold animasi-muncul' style='background: rgba(16, 185, 129, 0.15); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.4); border-radius: 12px;'><i class='fa-solid fa-check me-2'></i> Nomor $nomor_baru ditambahkan! Silakan klik 'Scan QR' pada tabel.</div>";
        } else {
            $notif = "<div class='alert alert-warning fw-bold animasi-muncul' style='background: rgba(245, 158, 11, 0.15); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.4); border-radius: 12px;'><i class='fa-solid fa-triangle-exclamation me-2'></i> Nomor tersebut sudah ada di daftar Anda.</div>";
        }
    }
}

$q_daftar_wa = $conn->query("SELECT * FROM akun_koneksi WHERE pemilik = '$user_aktif' AND platform = 'whatsapp' ORDER BY id DESC");
$total_akun_tersimpan = $q_daftar_wa->num_rows;
?>

<style>
    @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes pulseGlow { 0% { box-shadow: 0 0 15px rgba(16, 185, 129, 0.2); } 50% { box-shadow: 0 0 35px rgba(16, 185, 129, 0.6); } 100% { box-shadow: 0 0 15px rgba(16, 185, 129, 0.2); } }
    @keyframes float { 0% { transform: translateY(0px); } 50% { transform: translateY(-5px); } 100% { transform: translateY(0px); } }

    .animasi-muncul { animation: fadeUp 0.6s ease-out forwards; }
    .glass-card { background: linear-gradient(145deg, rgba(15, 23, 42, 0.7), rgba(15, 23, 42, 0.4)); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.05); border-radius: 24px; padding: 25px; box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3); transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); animation: fadeUp 0.8s ease-out; }
    .glass-card:hover { border-color: rgba(16, 185, 129, 0.3); box-shadow: 0 25px 50px rgba(16, 185, 129, 0.15); transform: translateY(-3px); }
    .input-dark { background: rgba(0, 0, 0, 0.4) !important; border: 1px solid rgba(255, 255, 255, 0.08) !important; color: #f8fafc !important; border-radius: 14px; padding: 14px 18px; transition: all 0.3s; font-size: 0.95rem; }
    .input-dark:focus { border-color: #10b981 !important; box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.2) !important; background: rgba(0,0,0,0.6) !important;}
    .btn-wa { background: linear-gradient(135deg, #10b981 0%, #047857 100%); color: #fff; font-weight: 800; border: none; border-radius: 14px; padding: 14px; transition: all 0.3s ease; letter-spacing: 0.5px; position: relative; overflow: hidden; }
    .btn-wa::after { content: ''; position: absolute; top: 0; left: -100%; width: 50%; height: 100%; background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent); transition: all 0.5s; }
    .btn-wa:hover { transform: translateY(-3px); box-shadow: 0 10px 25px rgba(16, 185, 129, 0.4); color: #fff; }
    .btn-wa:hover::after { left: 100%; }
    .status-badge { padding: 8px 18px; border-radius: 30px; font-size: 0.75rem; font-weight: 800; letter-spacing: 0.8px; text-transform: uppercase; display: inline-block; }
    .badge-on { background: rgba(16, 185, 129, 0.15); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.4); box-shadow: 0 0 10px rgba(16, 185, 129, 0.2); }
    .badge-off { background: rgba(239, 68, 68, 0.15); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.4); }
    .table-dark { --bs-table-bg: transparent; margin-bottom: 0;}
    .table-dark th { color: #94a3b8; font-size: 0.8rem; letter-spacing: 1px; border-bottom: 2px solid rgba(255,255,255,0.05); text-transform: uppercase; padding-bottom: 15px;}
    .table-dark td { border-bottom: 1px solid rgba(255,255,255,0.02); vertical-align: middle; padding: 20px 10px; transition: 0.3s;}
    .table-dark tr:hover td { background: rgba(255,255,255,0.02); }

    /* MODAL QR SULTAN V2 */
    .modal-glass { background: linear-gradient(180deg, rgba(15, 23, 42, 0.95), rgba(15, 23, 42, 0.98)); backdrop-filter: blur(25px); border: 1px solid rgba(16, 185, 129, 0.3); border-radius: 28px; box-shadow: 0 30px 80px rgba(0,0,0,0.8), inset 0 0 30px rgba(16, 185, 129, 0.05); }
    .modal-header { border-bottom: 1px solid rgba(255,255,255,0.05); padding: 20px 25px; }
    .qr-frame { background: #fff; padding: 12px; border-radius: 20px; border: 4px solid #10b981; display: inline-block; animation: pulseGlow 2.5s infinite; position: relative; }
    .qr-frame::before { content: ''; position: absolute; top: 10px; left: 10px; right: 10px; height: 3px; background: #10b981; box-shadow: 0 0 10px #10b981, 0 0 20px #10b981; animation: scanLine 2s linear infinite; z-index: 10; opacity: 0.8; }
    @keyframes scanLine { 0% { top: 10px; } 50% { top: 90%; } 100% { top: 10px; } }
    .step-box { background: rgba(0,0,0,0.4); border: 1px solid rgba(255,255,255,0.05); border-radius: 16px; padding: 20px; transition: 0.3s; }
    .step-box:hover { border-color: rgba(16, 185, 129, 0.2); }
</style>

<div class="main-wrapper">
    <div class="mb-4 d-flex justify-content-between align-items-center animasi-muncul">
        <div>
            <h3 class="fw-bold text-white mb-1"><i class="fa-brands fa-whatsapp text-success me-2" style="text-shadow: 0 0 15px rgba(16,185,129,0.5);"></i> Koneksi WhatsApp</h3>
            <p class="text-dim small mb-0">Kelola antrean & broadcast layaknya Sultan.</p>
        </div>
    </div>

    <?= $notif ?>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="glass-card mb-4" style="border-top: 5px solid #10b981;">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h6 class="text-white fw-bold mb-0">Kuota Mesin WA</h6>
                    <span class="badge status-badge badge-on"><?= $total_akun_tersimpan ?> / <?= $limit_akun ?></span>
                </div>
                
                <?php if ($total_akun_tersimpan < $limit_akun): ?>
                    <form action="" method="POST">
                        <label class="form-label text-dim small fw-bold mb-2">TAMBAH NOMOR BARU</label>
                        <input type="text" name="nomor_wa" class="form-control input-dark mb-2" placeholder="Contoh: 6281234567890" required>
                        <div class="form-text text-dim mb-4" style="font-size: 0.75rem;"><i class="fa-solid fa-circle-info me-1 text-success"></i> Gunakan kode negara (misal 62), tanpa +</div>
                        <button type="submit" name="tambah_wa" class="btn btn-wa w-100">
                            <i class="fa-solid fa-plus me-2"></i> RAKIT MESIN BARU
                        </button>
                    </form>
                <?php else: ?>
                    <div class="alert text-center mb-0 p-4" style="background: rgba(245, 158, 11, 0.1); border: 1px dashed #f59e0b; border-radius: 20px;">
                        <i class="fa-solid fa-crown text-warning fa-3x mb-3 animation-float" style="animation: float 3s infinite;"></i><br>
                        <span class="fw-bold text-white fs-5">Kuota Maksimal!</span><br>
                        <p class="text-dim small mt-2 mb-3">Upgrade ke tier Sultan untuk membuka 7 slot nomor WhatsApp secara bersamaan.</p>
                        <a href="harga.php" class="btn btn-sm btn-outline-warning w-100 fw-bold rounded-pill">Upgrade Sekarang</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="glass-card h-100">
                <h6 class="text-white fw-bold mb-4"><i class="fa-solid fa-server text-success me-2"></i> Radar Mesin Tertaut</h6>
                <div class="table-responsive">
                    <table class="table table-dark align-middle">
                        <thead>
                            <tr>
                                <th width="35%">IDENTITAS MESIN</th>
                                <th width="30%">STATUS JARINGAN</th>
                                <th width="35%" class="text-end">KENDALI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($total_akun_tersimpan > 0): ?>
                                <?php while($row = $q_daftar_wa->fetch_assoc()): 
                                    $nomor = $row['nomor_akun'];
                                    
                                    $is_connected = false;
                                    $ch_tabel = curl_init($NODE_SERVER . '/check-number');
                                    curl_setopt($ch_tabel, CURLOPT_POSTFIELDS, json_encode(['session_id' => $nomor, 'number' => $nomor]));
                                    curl_setopt($ch_tabel, CURLOPT_HTTPHEADER, array('Content-Type:application/json'));
                                    curl_setopt($ch_tabel, CURLOPT_RETURNTRANSFER, true);
                                    curl_setopt($ch_tabel, CURLOPT_TIMEOUT, 2);
                                    $res_tabel = curl_exec($ch_tabel);
                                    curl_close($ch_tabel);

                                    if ($res_tabel) {
                                        $json_tabel = json_decode($res_tabel, true);
                                        if (isset($json_tabel['status']) && $json_tabel['status'] === 'success') {
                                            $is_connected = true;
                                        }
                                    }
                                ?>
                                <tr class="animasi-muncul">
                                    <td class="fw-bold text-white">
                                        <div class="d-flex align-items-center">
                                            <div class="bg-dark rounded-circle p-2 me-3" style="border: 1px solid rgba(255,255,255,0.1);">
                                                <i class="fa-brands fa-whatsapp text-success fs-5"></i>
                                            </div>
                                            +<?= $nomor ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($is_connected): ?>
                                            <span class="status-badge badge-on"><i class="fa-solid fa-satellite-dish me-2"></i>Online</span>
                                        <?php else: ?>
                                            <span class="status-badge badge-off"><i class="fa-solid fa-link-slash me-2"></i>Offline</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <?php if (!$is_connected): ?>
                                            <button type="button" class="btn btn-sm btn-outline-success fw-bold rounded-pill px-3 py-2 me-2" onclick="mintaQRCode(event, '<?= $nomor ?>')"><i class="fa-solid fa-qrcode me-1"></i> Scan QR</button>
                                        <?php endif; ?>
                                        <a href="?hapus_wa=<?= $nomor ?>" class="btn btn-sm btn-outline-danger fw-bold rounded-pill px-3 py-2" onclick="return confirm('Hancurkan mesin ini dari database?');"><i class="fa-solid fa-trash-can"></i></a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="3" class="text-center text-dim py-5 animasi-muncul">
                                    <i class="fa-solid fa-ghost fa-3x mb-3 opacity-25"></i><br>Belum ada mesin yang dirakit.
                                </td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalQR" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 modal-glass">
            
            <div class="modal-header d-flex justify-content-between align-items-center">
                <h5 class="fw-bold text-white mb-0" id="teksJudulQR"><i class="fa-solid fa-qrcode text-success me-2"></i> Sinkronisasi Mesin</h5>
                <button type="button" class="btn-close btn-close-white opacity-50" data-bs-dismiss="modal" aria-label="Close" onclick="hentikanCekOtomatis()"></button>
            </div>
            
            <div class="modal-body text-center p-4 p-md-5">
                
                <div id="loadingQR" class="py-5">
                    <div class="spinner-border text-success mb-4" role="status" style="width: 3.5rem; height: 3.5rem; border-width: 0.3rem;"></div>
                    <h5 class="text-white fw-bold mb-1">Membangun Koneksi...</h5>
                    <p class="text-dim small">Mengontak Node.js Server PM2</p>
                </div>

                <div id="boxQR" class="d-none animasi-muncul">
                    <div class="qr-frame mb-4 mt-2">
                        <img id="gambarQR" src="" alt="QR Code" style="width: 220px; height: 220px; border-radius: 12px;">
                    </div>
                    
                    <div class="step-box text-start mb-4">
                        <p class="text-white fw-bold mb-3 border-bottom border-secondary pb-2"><i class="fa-solid fa-mobile-screen-button me-2 text-success"></i>Instruksi Tautkan:</p>
                        <ol class="text-dim mb-0" style="font-size: 0.85rem; padding-left: 20px; line-height: 1.8;">
                            <li>Buka WhatsApp di HP Anda.</li>
                            <li>Ketuk ikon <strong>Tiga Titik</strong> <i class="fa-solid fa-ellipsis-vertical mx-1 text-white"></i> di kanan atas.</li>
                            <li>Pilih <strong>Perangkat Tertaut</strong>.</li>
                            <li>Arahkan kamera ke area Scanner di atas.</li>
                        </ol>
                    </div>
                    
                    <button type="button" id="btnManualReload" class="btn btn-wa w-100 py-3" onclick="manualReload(this)">
                        <span id="btnText"><i class="fa-solid fa-check-double me-2"></i> Saya Sudah Scan di HP</span>
                    </button>
                </div>
                
                <div id="suksesTerhubung" class="py-5 d-none animasi-muncul">
                    <div style="animation: float 2s ease-in-out infinite;">
                        <i class="fa-solid fa-circle-check text-success fa-5x mb-4" style="text-shadow: 0 0 30px rgba(16,185,129,0.5);"></i>
                    </div>
                    <h4 class="text-white fw-bold mb-2">Sinkronisasi Berhasil!</h4>
                    <p class="text-dim">Mengamankan sesi ke dalam database...</p>
                    <div class="progress mt-4 mx-auto" style="height: 6px; width: 60%; background: rgba(255,255,255,0.1); border-radius: 10px;">
                        <div class="progress-bar bg-success progress-bar-striped progress-bar-animated" style="width: 100%"></div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
let modalQRObject = null;
let intervalCekStatus = null; 

function mintaQRCode(event, nomor) {
    const btn = event.target;
    const teksAsli = btn.innerHTML;
    
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Loading...';
    btn.disabled = true;

    if (!modalQRObject) {
        modalQRObject = new bootstrap.Modal(document.getElementById('modalQR'));
    }
    
    document.getElementById('loadingQR').classList.remove('d-none');
    document.getElementById('boxQR').classList.add('d-none');
    document.getElementById('suksesTerhubung').classList.add('d-none');
    document.getElementById('teksJudulQR').innerHTML = '<i class="fa-solid fa-qrcode text-success me-2"></i> Sinkronisasi Mesin';
    hentikanCekOtomatis();
    
    modalQRObject.show();

    const formData = new FormData();
    formData.append('action', 'get_qr');
    formData.append('nomor', nomor);

    fetch('', { method: 'POST', body: formData })
    .then(response => response.json())
    .then(data => {
        btn.innerHTML = teksAsli;
        btn.disabled = false;
        
        if (data.qr) {
            document.getElementById('loadingQR').classList.add('d-none');
            document.getElementById('boxQR').classList.remove('d-none');
            // Menyesuaikan untuk data URL (Baileys kirim data URL)
            let qrSource = data.qr.startsWith('data:image') ? data.qr : "https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=" + encodeURIComponent(data.qr);
            document.getElementById('gambarQR').src = qrSource;
            
            intervalCekStatus = setInterval(() => {
                let checkData = new FormData();
                checkData.append('action', 'check_status');
                checkData.append('nomor', nomor);
                
                fetch('', { method: 'POST', body: checkData })
                .then(res => res.json())
                .then(statusData => {
                    if (statusData.status === 'connected') {
                        triggerSukses();
                    }
                });
            }, 3000);

        } else if (data.status === 'connected') {
            triggerSukses();
        } else {
            modalQRObject.hide();
            alert("Gagal: " + (data.message || "Sistem API Node.js sedang offline."));
        }
    })
    .catch(error => {
        modalQRObject.hide();
        btn.innerHTML = teksAsli;
        btn.disabled = false;
        alert("Terjadi kesalahan koneksi ke Server Node.js (Pastikan PM2 berjalan).");
    });
}

function triggerSukses() {
    hentikanCekOtomatis(); 
    document.getElementById('boxQR').classList.add('d-none');
    document.getElementById('loadingQR').classList.add('d-none');
    document.getElementById('teksJudulQR').innerHTML = 'Selesai!';
    document.getElementById('suksesTerhubung').classList.remove('d-none');
    
    setTimeout(() => {
        window.location.href = window.location.pathname;
    }, 2000); 
}

function manualReload(btnElement) {
    btnElement.disabled = true;
    document.getElementById('btnText').innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> Memeriksa Status...';
    triggerSukses();
}

function hentikanCekOtomatis() {
    if (intervalCekStatus) {
        clearInterval(intervalCekStatus);
        intervalCekStatus = null;
    }
}
</script>

<?php include 'footer.php'; ?>
