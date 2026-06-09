<?php
if (!file_exists('madeline.php')) {
    die('Download dulu madeline.php!');
}
require_once 'madeline.php';

use \danog\MadelineProto\API;

// Pengaturan Sesi: File sesi akan disimpan dengan nama session.madeline
$settings = [
    'app_info' => [
        'api_id' => 6, // API ID bawaan Telegram
        'api_hash' => 'eb06d4abfb49dc3eeb1aeb98ae0f581e' // API Hash bawaan Telegram
    ]
];

$MadelineProto = new API('session.madeline', $settings);

// Fungsi start() ini akan otomatis membuat halaman web untuk Login Nomor HP
$MadelineProto->start();

echo "<h2>Akun berhasil login dan terhubung ke server!</h2>";
echo "<p>Sekarang server kamu sudah menyamar menjadi HP kamu.</p>";
?>