<?php
// Script untuk mengecek kenapa server gagal menembak Telegram
$botToken = "8738999106:AAHf0EZNMwJm2sxWyWlQgz7RweLLG7uBrMo";
$url = "https://api.telegram.org/bot" . $botToken . "/getMe";

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
// Bypass SSL
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);

$hasil = curl_exec($ch);
$error_curl = curl_error($ch);
curl_close($ch);

echo "<h3>Hasil Tes Koneksi Keluar Server:</h3>";
if ($error_curl) {
    echo "<b style='color:red;'>CURL ERROR:</b> " . $error_curl;
} else {
    echo "<b style='color:green;'>KONEKSI SUKSES! Balasan Telegram:</b><br>";
    echo $hasil;
}
?>