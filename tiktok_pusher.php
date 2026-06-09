<?php
// =================================================================
// ENGINE TIKTOK ADS API (MAZZBOT PUSHER - BERBAYAR)
// Eksekusi otomatis dari antrean Database
// =================================================================
error_reporting(E_ALL);
ini_set('display_errors', 1);

require 'koneksi.php';

// FUNGSI BANTUAN CURL UNTUK TIKTOK API
function callTikTokAPI($url, $payload, $access_token, $is_multipart = false) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, 1);
    
    if ($is_multipart) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ["Access-Token: {$access_token}"]);
    } else {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Access-Token: {$access_token}",
            "Content-Type: application/json"
        ]);
    }
    
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($err) throw new Exception("Koneksi cURL Gagal: " . $err);
    
    $res = json_decode($response, true);
    if ($http_code != 200 || !isset($res['code']) || $res['code'] !== 0) {
        $error_msg = $res['message'] ?? json_encode($res);
        throw new Exception("API Error: " . $error_msg);
    }
    
    return $res['data'];
}

// 1. CARI ANTREAN IKLAN DI DATABASE
// Ambil 1 iklan tertua yang statusnya 'Diproses API'
$q_antrean = $conn->query("SELECT * FROM riwayat_ads WHERE placement = 'tiktok' AND status = 'Diproses API' ORDER BY id ASC LIMIT 1");

if ($q_antrean && $q_antrean->num_rows > 0) {
    $iklan = $q_antrean->fetch_assoc();
    $id_riwayat = $iklan['id'];
    $username = $iklan['username'];
    $adv_id = $iklan['adv_id'];
    
    echo "<h3>Memproses Iklan ID: {$id_riwayat} untuk user: {$username}</h3>";

    try {
        // 2. AMBIL ACCESS TOKEN DARI TABEL PENGGUNA
        $q_user = $conn->query("SELECT tiktok_access_token FROM pengguna WHERE username = '$username'");
        if (!$q_user || $q_user->num_rows == 0) throw new Exception("User tidak ditemukan.");
        
        $token_data = $q_user->fetch_assoc();
        $access_token = $token_data['tiktok_access_token'];
        if (empty($access_token)) throw new Exception("Access Token TikTok kosong.");

        // =========================================================
        // TAHAP 1: UPLOAD VIDEO
        // =========================================================
        echo "Tahap 1: Uploading Video...<br>";
        
        // Ubah URL web (https://...) menjadi path folder lokal (/www/wwwroot/...)
        $parse_url = parse_url($iklan['media_url']);
        $lokasi_lokal = $_SERVER['DOCUMENT_ROOT'] . $parse_url['path'];
        
        if (!file_exists($lokasi_lokal)) throw new Exception("File MP4 tidak ditemukan di server lokal: " . $lokasi_lokal);
        
        // 1. Buat CURLFile
        $cfile = new CURLFile($lokasi_lokal, mime_content_type($lokasi_lokal), basename($lokasi_lokal));
        
        // 2. Buat Sidik Jari Video (MD5 Hash) WAJIB UNTUK TIKTOK
        $video_signature = md5_file($lokasi_lokal); 

        $payload_video = [
            "advertiser_id" => $adv_id,
            "video_signature" => $video_signature, // <--- Ini yang diminta TikTok
            "video_file" => $cfile,
            "upload_type" => "UPLOAD_BY_FILE"
        ];
        
        $res_video = callTikTokAPI("https://business-api.tiktok.com/open_api/v1.3/file/video/ad/upload/", $payload_video, $access_token, true);
        $video_id = $res_video[0]['video_id'];
        echo "Sukses Upload! Video ID: $video_id <br><br>";
        
        // =========================================================
        // TAHAP 2: CREATE CAMPAIGN
        // =========================================================
        echo "Tahap 2: Membuat Kampanye...<br>";
        $payload_campaign = [
            "advertiser_id" => $adv_id,
            "campaign_name" => $iklan['nama_kampanye'] . " - " . time(),
            "objective_type" => "TRAFFIC", // Bisa disesuaikan dinamis jika ada kolom objective di DB
            "budget_mode" => "BUDGET_MODE_DAY",
            "budget" => (float)$iklan['budget']
        ];
        
        $res_camp = callTikTokAPI("https://business-api.tiktok.com/open_api/v1.3/campaign/create/", $payload_campaign, $access_token);
        $campaign_id = $res_camp['campaign_id'];
        echo "Sukses Buat Campaign! ID: $campaign_id <br><br>";

        // =========================================================
        // TAHAP 3: CREATE AD GROUP (TARGETING)
        // =========================================================
        echo "Tahap 3: Mengatur Targeting Ad Group...<br>";
        
        // Pemetaan Kode Negara HTML ke Kode Lokasi TikTok
        $map_lokasi = ['ID' => [6255148], 'MY' => [1733045], 'SG' => [1880251], 'KH' => [1821381]]; 
        $loc_id = $map_lokasi[$iklan['lokasi']] ?? [6255148]; // Default ID

        // Pemetaan Umur (Jika bukan Unlimited, masukkan ke array)
        $age_arr = ($iklan['umur'] == 'AGE_UNLIMITED') ? [] : [$iklan['umur']];

        $payload_adgroup = [
            "advertiser_id" => $adv_id,
            "campaign_id" => $campaign_id,
            "adgroup_name" => "AdGroup - " . $iklan['lokasi'],
            "placement_type" => "PLACEMENT_TYPE_NORMAL",
            "placements" => ["PLACEMENT_TIKTOK"],
            "location" => $loc_id,
            "gender" => $iklan['gender'],
            "budget_mode" => "BUDGET_MODE_DAY",
            "budget" => (float)$iklan['budget'],
            "optimization_goal" => "CLICK",
            "billing_event" => "CPC",
            "bid_type" => "BID_TYPE_NO_BID", // Lowest Cost strategy
            "schedule_type" => "SCHEDULE_START_END",
            "schedule_start_time" => date("Y-m-d H:i:s", strtotime("+1 hour")) // Mulai sejam dari sekarang
        ];

        // Masukkan umur kalau tidak unlimited
        if (!empty($age_arr)) $payload_adgroup["age"] = $age_arr;

        $res_adgroup = callTikTokAPI("https://business-api.tiktok.com/open_api/v1.3/adgroup/create/", $payload_adgroup, $access_token);
        $adgroup_id = $res_adgroup['adgroup_id'];
        echo "Sukses Buat Ad Group! ID: $adgroup_id <br><br>";

        // =========================================================
        // TAHAP 4: CREATE AD (IKLAN FINAL)
        // =========================================================
        echo "Tahap 4: Menggabungkan Video & Teks menjadi Iklan...<br>";
        
        // Ambil nama identitas dari nama kampanye sementara waktu, atau hardcode
        $display_name = "MazzBot Ads"; 

        $payload_ad = [
            "advertiser_id" => $adv_id,
            "adgroup_id" => $adgroup_id,
            "creatives" => [
                [
                    "ad_name" => "Ad Kreatif - " . time(),
                    "identity_type" => "CUSTOMIZED_USER",
                    "display_name" => $display_name,
                    "video_id" => $video_id,
                    "ad_text" => $iklan['caption_iklan'],
                    "call_to_action" => "SHOP_NOW", // Sesuaikan dengan DB jika perlu
                    "landing_page_url" => $iklan['link_tujuan']
                ]
            ]
        ];

        if (!empty($iklan['pixel_id'])) {
            $payload_ad["creatives"][0]["pixel_id"] = $iklan['pixel_id'];
        }

        $res_ad = callTikTokAPI("https://business-api.tiktok.com/open_api/v1.3/ad/create/", $payload_ad, $access_token);
        
        // =========================================================
        // TAHAP 5: UPDATE DATABASE SUKSES!
        // =========================================================
        $ad_id = $res_ad['ad_ids'][0] ?? 'BERHASIL';
        $conn->query("UPDATE riwayat_ads SET status = 'Aktif (Sedang Ditinjau)' WHERE id = $id_riwayat");
        
        echo "<h2 style='color:green;'>WOOHOO! Iklan Berhasil Dikirim ke TikTok! Status diubah menjadi Aktif.</h2>";

    } catch (Exception $e) {
        // Ambil pesan error asli dari TikTok
        $pesan_asli = $e->getMessage();
        
        // Batasi panjang teks agar tidak merusak database (maksimal 200 karakter)
        $pesan_pendek = substr($pesan_asli, 0, 200);
        
        // Bersihkan teks agar aman masuk ke database SQL
        $pesan_aman = $conn->real_escape_string("Gagal: " . $pesan_pendek);
        
        // Update database dengan pesan error yang sebenarnya
        $conn->query("UPDATE riwayat_ads SET status = '$pesan_aman' WHERE id = $id_riwayat");
        
        echo "<h2 style='color:red;'>GAGAL MEMPROSES IKLAN!</h2>";
        echo "Pesan Error: " . $pesan_asli;
    }
} else {
    echo "Tidak ada antrean iklan TikTok yang perlu diproses saat ini.";
}
?>