<?php 
session_start();
require 'koneksi.php';

// Deteksi variabel koneksi otomatis
$db = isset($koneksi) ? $koneksi : (isset($conn) ? $conn : null);

if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }
include 'header.php'; 
include 'sidebar.php'; 

$user_aktif = $_SESSION['username'];
$log_hasil = "";

// ==============================================================================
// AMBIL KREDENSIAL DARI DATABASE
// ==============================================================================
$cek_db = mysqli_query($db, "SELECT api_endpoint, api_token FROM pengguna WHERE username = '$user_aktif'");
$data_user = mysqli_fetch_assoc($cek_db);

$api_url = !empty($data_user['api_endpoint']) ? rtrim($data_user['api_endpoint'], '/') : "";
$api_token = !empty($data_user['api_token']) ? $data_user['api_token'] : "";

// ==============================================================================
// EKSEKUSI KIRIM PESAN JIKA TOMBOL DIKLIK
// ==============================================================================
if (isset($_POST['kirim_tes'])) {
    $nomor_tujuan = trim($_POST['nomor']);
    $pesan = trim($_POST['pesan']);

    // Pastikan nomor diawali dengan 62
    if(substr($nomor_tujuan, 0, 1) == '0') {
        $nomor_tujuan = '62' . substr($nomor_tujuan, 1);
    }

    if (empty($api_url) || empty($api_token)) {
        $log_hasil = "🚨 Error: Server API belum dikonfigurasi. Silakan setting di menu Koneksi.";
    } else {
        // Menggunakan Endpoint WATI: sendSessionMessage
        $url_kirim = $api_url . "/api/v1/sendSessionMessage/" . $nomor_tujuan . "?messageText=" . urlencode($pesan);

        $curl = curl_init();
        curl_setopt_array($curl, array(
          CURLOPT_URL => $url_kirim,
          CURLOPT_RETURNTRANSFER => true,
          CURLOPT_ENCODING => "",
          CURLOPT_MAXREDIRS => 10,
          CURLOPT_TIMEOUT => 30,
          CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
          CURLOPT_CUSTOMREQUEST => "POST",
          CURLOPT_HTTPHEADER => array(
            "Authorization: Bearer " . $api_token
          ),
        ));

        $response = curl_exec($curl);
        $httpcode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        $res_array = json_decode($response, true);

        if ($httpcode == 200 && isset($res_array['result']) && $res_array['result'] === 'info') {
            $log_hasil = "✅ SUKSES: Pesan terkirim ke $nomor_tujuan!";
        } else {
            $log_hasil = "🚨 GAGAL MENGIRIM PESAN!\nHTTP Code: $httpcode\nResponse: $response\n\nInfo: Pastikan nomor tujuan sudah chat ke bot Anda terlebih dahulu (Aturan 24 Jam).";
        }
    }
}
?>

<style>
    @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    .animasi-muncul { animation: fadeUp 0.6s ease-out forwards; }
    .glass-card { background: linear-gradient(145deg, rgba(15, 23, 42, 0.7), rgba(15, 23, 42, 0.4)); backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.05); border-radius: 24px; padding: 25px; box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3); animation: fadeUp 0.8s ease-out; }
    .btn-cloud { background: linear-gradient(135deg, #0dcaf0 0%, #087990 100%); color: #fff; font-weight: 800; border: none; border-radius: 14px; padding: 14px; transition: all 0.3s ease; letter-spacing: 0.5px; width: 100%;}
    .btn-cloud:hover { transform: translateY(-3px); box-shadow: 0 10px 25px rgba(13, 202, 240, 0.4); color: #fff; }
    .form-control-dark { background-color: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; }
    .form-control-dark:focus { background-color: rgba(0,0,0,0.4); border-color: #0dcaf0; color: #fff; box-shadow: none; }
</style>

<div class="main-wrapper">
    <div class="mb-4 d-flex justify-content-between align-items-center animasi-muncul">
        <div>
            <h3 class="fw-bold text-white mb-1"><i class="fa-solid fa-paper-plane text-info me-2"></i> Test Send Message</h3>
            <p class="text-secondary small mb-0">Fitur untuk tes pengiriman pesan API ke nomor pribadi.</p>
        </div>
    </div>

    <div class="row justify-content-center animasi-muncul">
        <div class="col-lg-6">
            <div class="glass-card mb-4" style="border-top: 5px solid #0dcaf0;">
                
                <form method="POST" action="">
                    <div class="mb-3 text-start">
                        <label class="form-label text-secondary small fw-bold">Nomor Tujuan WhatsApp</label>
                        <input type="number" name="nomor" class="form-control form-control-dark" placeholder="Contoh: 628123456789" required>
                        <small class="text-warning" style="font-size: 11px;">*Target wajib nge-chat bot terlebih dahulu agar bisa dikirimi pesan.</small>
                    </div>
                    <div class="mb-4 text-start">
                        <label class="form-label text-secondary small fw-bold">Isi Pesan Test</label>
                        <textarea name="pesan" class="form-control form-control-dark" rows="4" placeholder="Ketik pesan yang ingin Anda kirim..." required></textarea>
                    </div>
                    
                    <button type="submit" name="kirim_tes" class="btn btn-cloud">
                        <i class="fa-solid fa-paper-plane me-2"></i> KIRIM PESAN SEKARANG
                    </button>
                </form>

            </div>

            <?php if(!empty($log_hasil)): ?>
            <div class="glass-card text-start" style="border-top: 5px solid <?php echo strpos($log_hasil, 'SUKSES') !== false ? '#10b981' : '#ef4444'; ?>;">
                <h6 class="text-white fw-bold mb-3"><i class="fa-solid fa-file-lines text-secondary me-2"></i> LOG PENGIRIMAN</h6>
                <div class="bg-dark p-3 rounded text-light" style="font-family: monospace; font-size: 13px; max-height: 200px; overflow-y: auto; white-space: pre-wrap; word-wrap: break-word;">
                    <?php echo htmlspecialchars($log_hasil); ?>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php include 'footer.php'; ?>