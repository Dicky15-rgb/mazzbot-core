<?php
require_once 'koneksi.php';

// Token bot langsung di-define di sini agar mudah dipanggil fungsi lain
$botToken = "8738999106:AAHf0EZNMwJm2sxWyWlQgz7RweLLG7uBrMo";
$telegram_api = "https://api.telegram.org/bot" . $botToken . "/";

// Fungsi Core CURL (Lebih efisien)
function eksekusiCurl($url, $data) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_TIMEOUT, 3);
    curl_setopt($ch, CURLOPT_NOSIGNAL, 1); 
    $result = curl_exec($ch);
    curl_close($ch);
    return $result;
}

// Fungsi Kirim Pesan Baru
function kirimPesan($chat_id, $pesan, $keyboard = null) {
    global $telegram_api;
    $data = [
        'chat_id' => $chat_id,
        'text' => $pesan,
        'parse_mode' => 'HTML',
        'disable_web_page_preview' => true
    ];
    if ($keyboard != null) {
        $data['reply_markup'] = json_encode($keyboard);
    }
    eksekusiCurl($telegram_api . "sendMessage", $data);
}

// Fungsi Edit Pesan (Kunci utama agar menu berubah di tempat)
function editPesan($chat_id, $message_id, $pesan, $keyboard = null) {
    global $telegram_api;
    $data = [
        'chat_id' => $chat_id,
        'message_id' => $message_id,
        'text' => $pesan,
        'parse_mode' => 'HTML',
        'disable_web_page_preview' => true
    ];
    if ($keyboard != null) {
        $data['reply_markup'] = json_encode($keyboard);
    }
    eksekusiCurl($telegram_api . "editMessageText", $data);
}

// Fungsi Menghilangkan Loading di Tombol
function answerCallback($callback_id, $text = "") {
    global $telegram_api;
    $data = ['callback_query_id' => $callback_id];
    if($text != "") { 
        $data['text'] = $text; 
        $data['show_alert'] = true; // Munculkan pop-up alert jika ada teks
    }
    eksekusiCurl($telegram_api . "answerCallbackQuery", $data);
}
?>