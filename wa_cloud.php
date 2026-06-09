<?php 
session_start();
require 'koneksi.php';

// Deteksi variabel koneksi otomatis
$db = isset($koneksi) ? $koneksi : (isset($conn) ? $conn : null);

if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }
include 'header.php'; 
include 'sidebar.php'; 

$user_aktif = $_SESSION['username'];

$status_koneksi = "Not Checked";
$cctv_log = ""; 

// ==============================================================================
// AMBIL DATA API DARI DATABASE JIKA SUDAH PERNAH DISIMPAN
// ==============================================================================
$cek_db = mysqli_query($db, "SELECT api_endpoint, api_token FROM pengguna WHERE username = '$user_aktif'");
$data_user = mysqli_fetch_assoc($cek_db);

$api_url = !empty($data_user['api_endpoint']) ? $data_user['api_endpoint'] : "";
$api_token = !empty($data_user['api_token']) ? $data_user['api_token'] : "";

// ==============================================================================
// INJEKSI OTOMATIS KHUSUS MASTER ADMIN
// ==============================================================================
$master_admin = "MazzDQ"; // <--- GANTI "admin" DENGAN USERNAME LOGIN ANDA

if ($user_aktif === $master_admin) {
    if (empty($api_url)) {
        $api_url = "https://live-mt-server.wati.io/10177370";
    }
    if (empty($api_token)) {
        $api_token = "wati_80630854-e972-41f5-a028-611045c90377.wEglRaiX8T6GjxoBYnO6v6v1yyEgR2oQmSGROMq0m6QSNzM18kEvz8l6acReUDXg6jWUaMJN9drW8WduP-WHpLkdhlmwA7EOD5EVWm6KfvNKe97rMx1leNIuFcQtTfqc";
    }
}

// ==============================================================================
// PROSES JIKA TOMBOL SIMPAN & TEST DIKLIK
// ==============================================================================
if (isset($_POST['simpan_api'])) {
    
    $input_url = rtrim($_POST['api_url'], '/'); // Hilangkan garis miring di akhir jika ada
    $input_token = trim($_POST['api_token']);
    
    $cctv_log .= "⚙️ Menginisialisasi koneksi ke server MazzBot API...\n";
    $cctv_log .= "📡 Endpoint: $input_url/api/v1/getContacts\n";
    
    // UJI KONEKSI (MENGGUNAKAN GET CONTACTS SEBAGAI PING)
    $curl = curl_init();
    curl_setopt_array($curl, array(
      CURLOPT_URL => $input_url . "/api/v1/getContacts",
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_ENCODING => "",
      CURLOPT_MAXREDIRS => 10,
      CURLOPT_TIMEOUT => 30,
      CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
      CURLOPT_CUSTOMREQUEST => "GET",
      CURLOPT_HTTPHEADER => array(
        "Authorization: Bearer " . $input_token,
        "Content-Type: text/json"
      ),
    ));

    $response = curl_exec($curl);
    $httpcode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    
    // JIKA BERHASIL (HTTP 200)
    if ($httpcode == 200) {
        $status_koneksi = "Device Successfully Connected!";
        $cctv_log .= "✅ Sukses terhubung! Autentikasi API Berhasil.\n";
        
        // Simpan ke database
        mysqli_query($db, "UPDATE pengguna SET api_endpoint = '$input_url', api_token = '$input_token' WHERE username = '$user_aktif'");
        
        // Update variabel agar inputan form terisi dengan data terbaru
        $api_url = $input_url;
        $api_token = $input_token;
        
    } else {
        $status_koneksi = "Connection Error ($httpcode)";
        $cctv_log .= "🚨 Gagal terhubung ke Server API. HTTP Code: $httpcode\n";
        $cctv_log .= "💬 Pastikan Token dan URL Endpoint sudah benar.\n";
    }
}
?>

<style>
    @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    .animasi-muncul { animation: fadeUp 0.6s ease-out forwards; }
    .glass-card { background: linear-gradient(145deg, rgba(15, 23, 42, 0.7), rgba(15, 23, 42, 0.4)); backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.05); border-radius: 24px; padding: 25px; box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3); animation: fadeUp 0.8s ease-out; }
    .btn-cloud { background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: #fff; font-weight: 800; border: none; border-radius: 14px; padding: 14px; transition: all 0.3s ease; letter-spacing: 0.5px; width: 100%;}
    .btn-cloud:hover { transform: translateY(-3px); box-shadow: 0 10px 25px rgba(16, 185, 129, 0.4); color: #fff; }
    .text-dim { color: #94a3b8; }
    .api-container { border: 2px dashed rgba(255,255,255,0.2); width: 100%; min-height: 150px; background: rgba(0,0,0,0.2); padding: 20px; border-radius: 12px; }
    .form-control-dark { background-color: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; }
    .form-control-dark:focus { background-color: rgba(0,0,0,0.4); border-color: #10b981; color: #fff; box-shadow: none; }
</style>

<div class="main-wrapper">
    <div class="mb-4 d-flex justify-content-between align-items-center animasi-muncul">
        <div>
            <h3 class="fw-bold text-white mb-1"><i class="fa-brands fa-whatsapp text-success me-2"></i> MazzBot API Connection</h3>
            <p class="text-dim small mb-0">Official Business API Integration.</p>
        </div>
    </div>

    <div class="row justify-content-center animasi-muncul">
        <div class="col-lg-6">
            <div class="glass-card text-center mb-4" style="border-top: 5px solid #10b981;">
                
                <h5 class="text-white mb-4">Integration Status: 
                    <span style="color: <?php echo (strpos($status_koneksi, 'Connected') !== false) ? '#10b981' : (strpos($status_koneksi, 'Error') !== false ? '#ef4444' : '#f59e0b'); ?>; font-weight: bold;">
                        <?php echo $status_koneksi; ?>
                    </span>
                </h5>

                <div class="api-container mb-4 mx-auto d-flex flex-column align-items-center justify-content-center">
                    <?php if (strpos($status_koneksi, 'Connected') !== false): ?>
                         <div class="text-success mb-3" style="background: transparent;">
                            <i class="fa-solid fa-server fa-3x mb-2"></i><br>
                            Server Linked and Ready!
                        </div>
                    <?php else: ?>
                        <div class="text-secondary small mb-3" style="background: transparent;">
                            <i class="fa-solid fa-key fa-3x mb-2 opacity-25"></i><br>
                            Input credentials below to connect
                        </div>
                    <?php endif; ?>
                    
                    <!-- FORM INPUT KREDENSIAL -->
                    <form method="POST" action="" style="width: 100%;">
                        <div class="mb-3 text-start">
                            <label class="form-label text-dim small fw-bold">API Endpoint URL</label>
                            <input type="text" name="api_url" class="form-control form-control-dark" placeholder="https://live-mt-server..." value="<?php echo htmlspecialchars($api_url); ?>" required>
                        </div>
                        <div class="mb-4 text-start">
                            <label class="form-label text-dim small fw-bold">Access Token</label>
                            <!-- Menjadikan input token sebagai text sementara jika master admin login agar Anda bisa memastikannya terisi, setelah itu bisa diganti jadi password -->
                            <input type="<?php echo ($user_aktif === $master_admin && empty($data_user['api_token'])) ? 'text' : 'password'; ?>" name="api_token" class="form-control form-control-dark" placeholder="Enter your token string..." value="<?php echo htmlspecialchars($api_token); ?>" required>
                        </div>
                        
                        <button type="submit" name="simpan_api" class="btn btn-cloud">
                            <i class="fa-solid fa-link me-2"></i> SAVE & TEST CONNECTION
                        </button>
                    </form>
                </div>

            </div>

            <?php if(!empty($cctv_log)): ?>
            <div class="glass-card text-start" style="border-top: 5px solid #ef4444;">
                <h6 class="text-white fw-bold mb-3"><i class="fa-solid fa-terminal text-danger me-2"></i> SYSTEM LOGS (DEBUG)</h6>
                <div class="bg-dark p-3 rounded text-warning" style="font-family: monospace; font-size: 12px; max-height: 200px; overflow-y: auto; white-space: pre-wrap; word-wrap: break-word;">
                    <?php echo htmlspecialchars($cctv_log); ?>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php include 'footer.php'; ?>