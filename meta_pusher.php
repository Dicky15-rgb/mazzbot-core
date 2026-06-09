<?php
// =================================================================
// ENGINE PENERBIT IKLAN META (MAZZBOT API PUSHER) - HYBRID FB & IG
// =================================================================

function terbitkanIklanMeta($ad_account_id, $access_token, $data_iklan) {
    $api_version = 'v19.0';
    $base_url = "https://graph.facebook.com/{$api_version}";
    $act_id = (strpos($ad_account_id, 'act_') === 0) ? $ad_account_id : 'act_' . $ad_account_id;

    $hasil = ['status' => 'error', 'pesan' => ''];

    try {
        // TAHAP 1: BUAT KAMPANYE (CAMPAIGN)
        $camp_data = [
            'name' => $data_iklan['nama_kampanye'],
            'objective' => 'OUTCOME_TRAFFIC', 
            'status' => 'ACTIVE',
            'special_ad_categories' => '["NONE"]',
            'is_adset_budget_sharing_enabled' => 'false', 
            'access_token' => $access_token
        ];
        $camp_res = kirimCurlMeta("{$base_url}/{$act_id}/campaigns", $camp_data);
        if (!isset($camp_res['id'])) throw new Exception("Gagal buat Kampanye: " . json_encode($camp_res));
        $campaign_id = $camp_res['id'];

        // TAHAP 2: BUAT SET IKLAN (AD SET) - TARGETING & BUDGET
        // --- LOGIKA FILTER PLATFORM SUPER KETAT ---
        $targeting_aturan = [
            'geo_locations' => ['countries' => [$data_iklan['target_lokasi']]],
            'age_min' => $data_iklan['umur_min'],
            'age_max' => $data_iklan['umur_max'],
            'targeting_automation' => ['advantage_audience' => 0]
        ];

        // SINKRONISASI PENEMPATAN DARI FORM UI TERBARU
        $pilihan_placement = $data_iklan['placement'] ?? '';

        if ($pilihan_placement === 'facebook') {
            $targeting_aturan['publisher_platforms'] = ['facebook'];
            $targeting_aturan['facebook_positions'] = ['feed', 'video_feeds']; // Paksa FB Feed
        } elseif ($pilihan_placement === 'instagram_feed') {
            $targeting_aturan['publisher_platforms'] = ['instagram'];
            $targeting_aturan['instagram_positions'] = ['stream']; // Paksa IG Feed
        } elseif ($pilihan_placement === 'instagram_stories') {
            $targeting_aturan['publisher_platforms'] = ['instagram'];
            $targeting_aturan['instagram_positions'] = ['story']; // Paksa IG Story
        } elseif ($pilihan_placement === 'instagram_reels') {
            $targeting_aturan['publisher_platforms'] = ['instagram'];
            $targeting_aturan['instagram_positions'] = ['reels']; // Paksa IG Reels
        } else {
            $targeting_aturan['publisher_platforms'] = ['facebook', 'instagram'];
        }

        // TAMBAHKAN TARGET INTEREST (MINAT) JIKA DIISI OLEH MEMBER
        if (!empty($data_iklan['target_interest'])) {
            $targeting_aturan['flexible_spec'] = [
                [
                    'interests' => [
                        ['name' => $data_iklan['target_interest']]
                    ]
                ]
            ];
        }

        $adset_data = [
            'name' => 'AdSet - ' . $data_iklan['nama_kampanye'],
            'campaign_id' => $campaign_id,
            'daily_budget' => $data_iklan['budget'], 
            'billing_event' => 'IMPRESSIONS',
            'optimization_goal' => 'LINK_CLICKS',
            'bid_strategy' => 'LOWEST_COST_WITHOUT_CAP', 
            'targeting' => json_encode($targeting_aturan), // Suntikkan aturan ketat ke sini
            'status' => 'ACTIVE',
            'access_token' => $access_token
        ];
        $adset_res = kirimCurlMeta("{$base_url}/{$act_id}/adsets", $adset_data);
        if (!isset($adset_res['id'])) throw new Exception("Gagal buat Ad Set: " . json_encode($adset_res));
        $adset_id = $adset_res['id'];

        // TAHAP 2.5: UPLOAD GAMBAR LANGSUNG KE META (JURUS BYPASS FIREWALL)
        $ch_img = curl_init($data_iklan['media_url']);
        curl_setopt($ch_img, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch_img, CURLOPT_SSL_VERIFYPEER, false);
        $image_raw = curl_exec($ch_img);
        curl_close($ch_img);

        if (!$image_raw) {
            throw new Exception("Server gagal membaca file gambar lokal. Pastikan gambar valid.");
        }

        $image_upload_data = [
            'bytes' => base64_encode($image_raw),
            'access_token' => $access_token
        ];
        $img_res = kirimCurlMeta("{$base_url}/{$act_id}/adimages", $image_upload_data);
        
        if (isset($img_res['images'])) {
            $images_array = $img_res['images'];
            $first_image = reset($images_array);
            $image_hash = $first_image['hash'];
        } else {
            throw new Exception("Gagal menyuntikkan gambar ke server Meta: " . json_encode($img_res));
        }

        // TAHAP 3: UPLOAD MEDIA & BUAT CREATIVE (MATERI IKLAN)
        $creative_data = [
            'name' => 'Creative - ' . $data_iklan['nama_kampanye'],
            'object_story_spec' => json_encode([
                'page_id' => $data_iklan['page_id'],
                'link_data' => [
                    'image_hash' => $image_hash, 
                    'link' => $data_iklan['link_tujuan'],
                    'message' => $data_iklan['pesan'],
                    'call_to_action' => ['type' => $data_iklan['cta_button']]
                ]
            ]),
            'access_token' => $access_token
        ];
        $creative_res = kirimCurlMeta("{$base_url}/{$act_id}/adcreatives", $creative_data);
        if (!isset($creative_res['id'])) throw new Exception("Gagal buat Ad Creative: " . json_encode($creative_res));
        $creative_id = $creative_res['id'];

        // TAHAP 4: TERBITKAN IKLAN (AD) KE TAHAP REVIEW META
        $ad_data = [
            'name' => 'Ads - ' . $data_iklan['nama_kampanye'],
            'adset_id' => $adset_id,
            'creative' => json_encode(['creative_id' => $creative_id]), 
            'status' => 'ACTIVE', 
            'access_token' => $access_token
        ];

        // SUNTIKKAN FACEBOOK PIXEL ID JIKA DIISI OLEH MEMBER
        if (!empty($data_iklan['pixel_id'])) {
            $ad_data['tracking_specs'] = json_encode([
                [
                    'action.type' => ['offsite_conversion'],
                    'fb_pixel' => [$data_iklan['pixel_id']]
                ]
            ]);
        }

        $ad_res = kirimCurlMeta("{$base_url}/{$act_id}/ads", $ad_data);
        if (!isset($ad_res['id'])) throw new Exception("Gagal menerbitkan Iklan: " . json_encode($ad_res));

        $hasil['status'] = 'sukses';
        $hasil['pesan'] = "Iklan berhasil dikirim ke Meta dengan ID: " . $ad_res['id'];

    } catch (Exception $e) {
        $hasil['pesan'] = $e->getMessage();
    }

    return $hasil;
}

// Fungsi Helper CURL
function kirimCurlMeta($url, $data) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    curl_close($ch);
    return json_decode($response, true);
}
?>