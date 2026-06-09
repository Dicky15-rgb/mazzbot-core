<?php
// =================================================================
// ENGINE PENERBIT IKLAN SHOPEE (MAZZBOT SHOPEE CPAS PUSHER)
// Khusus untuk Iklan Pencarian & Rekomendasi (Shopee Open API v2)
// =================================================================

function terbitkanIklanShopee($api_config, $data_iklan) {
    // Tarik Kredensial dari Config (Khusus Admin/Sentral)
    $partner_id = $api_config['shopee_partner_id'];
    $partner_key = $api_config['shopee_partner_key'];
    $shop_id = $data_iklan['shop_id'] ?? '0'; // Ambil dari form jika ada
    
    // Endpoint Shopee API v2 (Gunakan URL Production saat rilis)
    $host = "https://partner.shopeemobile.com";
    $timestamp = time();
    
    $hasil = ['status' => 'error', 'pesan' => ''];

    try {
        // ========================================================
        // TAHAP 1: SIAPKAN DATA PAYLOAD IKLAN
        // ========================================================
        
        // Sesuaikan match_type dengan format Shopee
        $keyword_match_type = ($data_iklan['match_type'] == 'exact') ? 1 : 2; // 1: Exact, 2: Broad
        
        $payload_kampanye = [
            'campaign_name' => $data_iklan['nama_kampanye'] . ' - ' . date('d/m'),
            'placement' => ($data_iklan['penempatan'] == 'search') ? 'search_ads' : 'discovery_ads',
            'daily_budget' => (float)$data_iklan['budget'],
            'start_time' => strtotime($data_iklan['tgl_mulai']),
            'end_time' => empty($data_iklan['tgl_selesai']) ? 0 : strtotime($data_iklan['tgl_selesai']),
            'state' => 'paused', // Selalu buat dalam keadaan pause dulu untuk safety
            'product_url' => $data_iklan['url_produk']
        ];

        // Format Keywords
        $keywords_array = explode(',', $data_iklan['keywords']);
        $keyword_list = [];
        foreach ($keywords_array as $kw) {
            $kw = trim($kw);
            if (!empty($kw)) {
                $keyword_list[] = [
                    'keyword' => $kw,
                    'match_type' => $keyword_match_type,
                    'bid_price' => (float)$data_iklan['bid_price']
                ];
            }
        }
        $payload_kampanye['keywords'] = $keyword_list;
        $body_json = json_encode($payload_kampanye);

        // ========================================================
        // TAHAP 2: BIKIN TANDA TANGAN DIGITAL (HMAC-SHA256)
        // Shopee mewajibkan semua request ditandatangani
        // ========================================================
        $path = "/api/v2/marketing/cpas/campaign/create"; // Endpoint CPAS Shopee
        $base_string = sprintf("%s%s%s%s", $partner_id, $path, $timestamp, $shop_id);
        $sign = hash_hmac('sha256', $base_string, $partner_key);

        // Build URL dengan Signature
        $url_lengkap = sprintf("%s%s?partner_id=%s&timestamp=%s&sign=%s&shop_id=%s", 
                                $host, $path, $partner_id, $timestamp, $sign, $shop_id);

        // ========================================================
        // TAHAP 3: TEMBAK SERVER SHOPEE PAKAI CURL
        // ========================================================
        $response = kirimCurlShopee($url_lengkap, $body_json);
        
        if (isset($response['error']) && !empty($response['error'])) {
            throw new Exception("Shopee API Error: " . $response['message']);
        }
        
        // Cek Respon Sukses
        if (isset($response['response']['campaign_id'])) {
            $hasil['status'] = 'sukses';
            $hasil['pesan'] = "Iklan Shopee CPAS berhasil dibuat dengan ID: " . $response['response']['campaign_id'];
        } else {
            throw new Exception("Gagal membuat kampanye. Server menolak format data.");
        }

    } catch (Exception $e) {
        $hasil['pesan'] = $e->getMessage();
    }

    return $hasil;
}

// Fungsi Helper CURL Khusus Shopee
function kirimCurlShopee($url, $payload_json) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload_json);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json"
    ]);
    
    $response = curl_exec($ch);
    if(curl_errno($ch)){
        return ['error' => 'curl_error', 'message' => curl_error($ch)];
    }
    curl_close($ch);
    
    return json_decode($response, true);
}
?>