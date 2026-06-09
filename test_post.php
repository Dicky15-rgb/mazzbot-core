<?php
// Ganti dengan Token Akses Anda yang panjang
$access_token = 'EAASD52mHaq4BRXid9MynVgDELeXwZAZALhdzkDjUdfwKN8wOu3vnTQsNVcyRq34ZAnMfhPu7d8xOYq6OrR3qZA7qv2wsV4LoAn95TfkggwMc2p2QSoJ374tyZCUJg7IQ1RPv1mID7vsoawH35JAUPKx2qFhtJ38ZCcJW7iGcG6KbOgv2dCGRuUvTxZAcT38M75m5S4o2O2ZAVquDCm4oOe7ZCoF9CqWeKw4GJZCymUOwgMAOio'; 

// Halaman yang dituju (me = halaman Mazzdq Store sesuai token)
$url = "https://graph.facebook.com/v25.0/me/feed";

$data = [
    'message' => 'Halo! Ini tes postingan otomatis perdana langsung dari server Mazzbot.',
    'access_token' => $access_token
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
curl_close($ch);

echo "Hasil dari Meta: <br>";
echo $response;
?>