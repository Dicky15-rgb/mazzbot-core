<?php
// =================================================================
// ENGINE PENERBIT IKLAN GOOGLE (MAZZBOT GOOGLE ADS PUSHER)
// Khusus untuk Jaringan Pencarian (Search Ads) - REST API v16
// =================================================================

function terbitkanIklanGoogle($api_config, $data_iklan) {
    // Tarik Kredensial dari Config
    $dev_token = $api_config['developer_token'];
    $access_token = $api_config['access_token'];
    $mcc_id = str_replace('-', '', $api_config['mcc_id']); // Hilangkan strip
    $customer_id = str_replace('-', '', $data_iklan['akun_pembayar']); // Hilangkan strip

    $api_version = 'v16';
    $base_url = "https://googleads.googleapis.com/{$api_version}/customers/{$customer_id}";

    // Headers Wajib Google Ads API
    $headers = [
        "Authorization: Bearer {$access_token}",
        "developer-token: {$dev_token}",
        "login-customer-id: {$mcc_id}",
        "Content-Type: application/json"
    ];

    $hasil = ['status' => 'error', 'pesan' => ''];

    try {
        // ========================================================
        // TAHAP 1: BUAT KAMPANYE (BUDGET & JARINGAN PENCARIAN)
        // ========================================================
        $budget_micros = $data_iklan['budget'] * 1000000; // Google pakai hitungan micros
        
        // Buat Budget Campaign Dulu
        $budget_payload = json_encode([
            'operations' => [
                ['create' => ['amount_micros' => $budget_micros, 'delivery_method' => 'STANDARD']]
            ]
        ]);
        $budget_res = kirimCurlGoogle("{$base_url}/campaignBudgets:mutate", $budget_payload, $headers);
        if (!isset($budget_res['results'][0]['resourceName'])) throw new Exception("Gagal membuat Budget: " . json_encode($budget_res));
        $budget_resource = $budget_res['results'][0]['resourceName'];

        // Buat Campaign Induk
        $camp_payload = json_encode([
            'operations' => [
                [
                    'create' => [
                        'name' => $data_iklan['nama_kampanye'] . ' - ' . time(),
                        'status' => 'PAUSED', // Standar API: Mulai dari Paused
                        'advertising_channel_type' => 'SEARCH',
                        'campaign_budget' => $budget_resource,
                        'network_settings' => [
                            'target_google_search' => true,
                            'target_search_network' => false,
                            'target_content_network' => false,
                            'target_partner_search_network' => false
                        ],
                        'target_spend' => ['cpc_bid_ceiling_micros' => 1500 * 1000000] // Max CPC 1500 perak
                    ]
                ]
            ]
        ]);
        $camp_res = kirimCurlGoogle("{$base_url}/campaigns:mutate", $camp_payload, $headers);
        if (!isset($camp_res['results'][0]['resourceName'])) throw new Exception("Gagal buat Kampanye: " . json_encode($camp_res));
        $campaign_resource = $camp_res['results'][0]['resourceName'];

        // ========================================================
        // TAHAP 2: BUAT AD GROUP (GRUP IKLAN)
        // ========================================================
        $adgroup_payload = json_encode([
            'operations' => [
                [
                    'create' => [
                        'name' => 'AdGroup - ' . time(),
                        'campaign' => $campaign_resource,
                        'status' => 'ENABLED',
                        'type' => 'SEARCH_STANDARD',
                        'cpc_bid_micros' => 1000 * 1000000 // Default Bid 1000 perak
                    ]
                ]
            ]
        ]);
        $adgroup_res = kirimCurlGoogle("{$base_url}/adGroups:mutate", $adgroup_payload, $headers);
        if (!isset($adgroup_res['results'][0]['resourceName'])) throw new Exception("Gagal buat Ad Group: " . json_encode($adgroup_res));
        $adgroup_resource = $adgroup_res['results'][0]['resourceName'];

        // ========================================================
        // TAHAP 3: SUNTIK KATA KUNCI (KEYWORDS)
        // ========================================================
        $keywords_array = explode(',', $data_iklan['keywords']);
        $kw_operations = [];
        foreach ($keywords_array as $kw) {
            $kw = trim($kw);
            if (!empty($kw)) {
                $kw_operations[] = [
                    'create' => [
                        'ad_group' => $adgroup_resource,
                        'status' => 'ENABLED',
                        'keyword' => [
                            'text' => $kw,
                            'match_type' => 'BROAD' // Bisa diubah ke PHRASE atau EXACT nanti
                        ]
                    ]
                ];
            }
        }
        
        if (count($kw_operations) > 0) {
            $kw_payload = json_encode(['operations' => $kw_operations]);
            kirimCurlGoogle("{$base_url}/adGroupCriteria:mutate", $kw_payload, $headers); // Tembak langsung
        }

        // ========================================================
        // TAHAP 4: BUAT MATERI IKLAN RESPONSIVE SEARCH (RSA)
        // ========================================================
        // Google v16 mewajibkan minimal 3 Headline dan 2 Deskripsi
        $ad_payload = json_encode([
            'operations' => [
                [
                    'create' => [
                        'ad_group' => $adgroup_resource,
                        'status' => 'ENABLED',
                        'ad' => [
                            'final_urls' => [$data_iklan['link_tujuan']],
                            'responsive_search_ad' => [
                                'headlines' => [
                                    ['text' => $data_iklan['h1']],
                                    ['text' => $data_iklan['h2']],
                                    ['text' => $data_iklan['h3']]
                                ],
                                'descriptions' => [
                                    ['text' => $data_iklan['d1']],
                                    ['text' => $data_iklan['d2']]
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ]);
        $ad_res = kirimCurlGoogle("{$base_url}/adGroupAds:mutate", $ad_payload, $headers);
        if (!isset($ad_res['results'][0]['resourceName'])) throw new Exception("Gagal menyuntik teks Iklan: " . json_encode($ad_res));

        $hasil['status'] = 'sukses';
        $hasil['pesan'] = "Iklan Google Search berhasil diluncurkan ke antrean Mbah Google!";

    } catch (Exception $e) {
        $hasil['pesan'] = $e->getMessage();
    }

    return $hasil;
}

// Fungsi Helper CURL Khusus Google Ads
function kirimCurlGoogle($url, $payload_json, $headers) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload_json);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    
    // Tangkap error CURL jika ada
    if(curl_errno($ch)){
        return ['error' => curl_error($ch)];
    }
    
    curl_close($ch);
    return json_decode($response, true);
}
?>