<?php
include 'koneksi.php';

$now = date('Y-m-d H:i:s');

// Cari postingan yang waktunya tiba, gabungkan dengan tabel token
$sql = "SELECT p.id, p.page_id, p.message, p.url_gambar, t.page_token 
        FROM fb_posts p 
        JOIN fb_tokens t ON p.username = t.username 
        WHERE p.status = 'pending' AND p.scheduled_at <= '$now' LIMIT 5";
        
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $id = $row['id'];
        $page_id = $row['page_id'];
        $token = $row['page_token'];
        
        $data = [
            'message' => $row['message'],
            'access_token' => $token
        ];

        // Cek apakah member memasukkan URL Gambar
        if (!empty($row['url_gambar'])) {
            // Jika ada gambar, arahkan ke endpoint foto
            $url = "https://graph.facebook.com/v25.0/" . $page_id . "/photos";
            $data['url'] = $row['url_gambar']; 
        } else {
            // Jika teks saja, arahkan ke feed
            $url = "https://graph.facebook.com/v25.0/" . $page_id . "/feed";
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        $response = curl_exec($ch);
        $res_data = json_decode($response, true);
        curl_close($ch);

        if (isset($res_data['id'])) {
            $conn->query("UPDATE fb_posts SET status = 'sent' WHERE id = $id");
        } else {
            $conn->query("UPDATE fb_posts SET status = 'failed' WHERE id = $id");
        }
    }
}
?>