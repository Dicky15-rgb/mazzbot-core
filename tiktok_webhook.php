<?php
// =================================================================
// RECEIVER WEBHOOK TIKTOK API (MazzBot Command Center)
// =================================================================

// 1. Tangkap "Surat Laporan" (Payload JSON) yang dikirim oleh server TikTok
$payload = file_get_contents('php://input');

// 2. Jika ada isinya, kita proses dan catat
if (!empty($payload)) {
    $data = json_decode($payload, true);
    
    // Format Waktu Kamboja/WIB sesuai zona server
    $waktu = date('Y-m-d H:i:s');
    
    // ==============================================================
    // SIHIR SPY (MATA-MATA): Catat semua laporan TikTok ke file .txt
    // Biar Bang Dicky bisa pantau "Oh, TikTok ngirim data ini toh"
    // ==============================================================
    $log_pesan = "[$waktu] LAPORAN TIKTOK MASUK:\n" . print_r($data, true) . "\n============================================\n";
    file_put_contents('log_tiktok_webhook.txt', $log_pesan, FILE_APPEND);
    
    
    /* 
    // ==============================================================
    // (OPSIONAL) LOGIKA UPDATE DATABASE OTOMATIS
    // Nanti kalau API udah aktif, kita bisa buka komentar kodingan ini 
    // biar tulisan "Menunggu API" di tabel riwayat langsung berubah
    // otomatis jadi "Sukses Tayang" tanpa di-refresh!
    // ==============================================================
    
    require 'koneksi.php';
    if (isset($data['event']) && $data['event'] == 'video.publish.success') {
        $video_id = $data['data']['video_id'];
        $conn->query("UPDATE riwayat_ads SET status = 'Sukses Tayang di FYP' WHERE placement = 'tiktok' AND status = 'Menunggu API'");
    }
    */
}

// 3. INI YANG PALING PENTING: Wajib balas TikTok dengan senyuman (Kode 200 OK)
// Kalau ini nggak ada, TikTok bakal ngira server MazzBot mati / error.
http_response_code(200);
header('Content-Type: application/json');
echo json_encode([
    "status" => "success", 
    "message" => "Terima kasih TikTok, laporan sudah diterima MazzBot!"
]);
?>