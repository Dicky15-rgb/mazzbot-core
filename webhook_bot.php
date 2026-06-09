<?php
// ==========================================
// MAZZBOT AUTOMATION - JASA SEBAR V2.5 (STABIL + UI CHECKBOX)
// ==========================================
require_once 'koneksi.php';

$conn->query("CREATE TABLE IF NOT EXISTS users_bot (chat_id VARCHAR(50) PRIMARY KEY, username VARCHAR(100), level VARCHAR(20) DEFAULT 'free', saldo INT DEFAULT 0, tanggal_daftar TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
$conn->query("CREATE TABLE IF NOT EXISTS riwayat_deposit (id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(100), merchant_ref VARCHAR(100), jumlah INT, metode VARCHAR(50), qr_url TEXT, pay_code VARCHAR(100), status VARCHAR(20) DEFAULT 'UNPAID', tanggal TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");

$input_mentah = file_get_contents('php://input');
$update = json_decode($input_mentah, TRUE);
if (!$update) { exit; }

http_response_code(200);
if (function_exists('fastcgi_finish_request')) { fastcgi_finish_request(); }

$botToken = "8738999106:AAHf0EZNMwJm2sxWyWlQgz7RweLLG7uBrMo";
$telegram_api = "https://api.telegram.org/bot" . $botToken . "/";
$python_api = "http://127.0.0.1:3002/botapi/api/";
$ADMIN_ID = "6338524304"; 

function eksekusiKirim($url, $data) {
    $ch = curl_init($url); curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data)); curl_setopt($ch, CURLOPT_TIMEOUT, 5); curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0); curl_exec($ch); curl_close($ch);
}
function requestPython($endpoint, $data) {
    global $python_api; $ch = curl_init($python_api . $endpoint); curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']); curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data)); curl_setopt($ch, CURLOPT_TIMEOUT, 10); $res = curl_exec($ch); curl_close($ch); return json_decode($res, true);
}
function kirimPesan($chat_id, $pesan, $keyboard = null) {
    global $telegram_api; $data = ['chat_id' => $chat_id, 'text' => $pesan, 'parse_mode' => 'HTML', 'disable_web_page_preview' => false]; if ($keyboard) $data['reply_markup'] = json_encode($keyboard); eksekusiKirim($telegram_api . "sendMessage", $data);
}
function editPesan($chat_id, $message_id, $pesan, $keyboard = null) {
    global $telegram_api; $data = ['chat_id' => $chat_id, 'message_id' => $message_id, 'text' => $pesan, 'parse_mode' => 'HTML', 'disable_web_page_preview' => false]; if ($keyboard) $data['reply_markup'] = json_encode($keyboard); eksekusiKirim($telegram_api . "editMessageText", $data);
}
function answerCallback($callback_id) {
    global $telegram_api; eksekusiKirim($telegram_api . "answerCallbackQuery", ['callback_query_id' => $callback_id]);
}

// FUNGSI MEMBUAT TOMBOL CHECKBOX BERHALAMAN
function buildGroupKeyboard($groups, $page = 0) {
    $per_page = 10;
    $total = count($groups);
    $total_pages = max(1, ceil($total / $per_page));
    $start = $page * $per_page;
    $end = min($start + $per_page, $total);

    $keyboard = [];
    
    // Baris Checklist Grup
    for ($i = $start; $i < $end; $i++) {
        $g = $groups[$i];
        $mark = !empty($g['selected']) ? "✅" : "⬛";
        // Potong nama agar tombol tidak error karena kepanjangan
        $name = strip_tags($g['name']);
        $name = mb_substr($name, 0, 30) . (mb_strlen($name) > 30 ? "..." : "");
        $keyboard[] = [['text' => "$mark $name", 'callback_data' => "tgl_{$i}_{$page}"]];
    }

    // Baris Navigasi Halaman
    $nav = [];
    if ($page > 0) $nav[] = ['text' => '⬅️ Prev', 'callback_data' => "pg_" . ($page - 1)];
    $nav[] = ['text' => ($page + 1) . " / " . $total_pages, 'callback_data' => "noop"];
    if ($page < $total_pages - 1) $nav[] = ['text' => 'Next ➡️', 'callback_data' => "pg_" . ($page + 1)];
    if (!empty($nav)) $keyboard[] = $nav;

    // Baris Aksi Eksekusi
    $keyboard[] = [
        ['text' => '✅ Pilih Semua', 'callback_data' => "selall_{$page}"],
        ['text' => '❌ Kosongkan', 'callback_data' => "deselall_{$page}"]
    ];
    $keyboard[] = [['text' => '🚀 MULAI BROADCAST SEKARANG', 'callback_data' => 'start_bc']];
    $keyboard[] = [['text' => '✖️ Batal', 'callback_data' => 'cmd_home']];

    return ['inline_keyboard' => $keyboard];
}

$chat_id = $update['callback_query']['message']['chat']['id'] ?? $update['message']['chat']['id'] ?? null;
if (!$chat_id) exit;

if ($chat_id == $ADMIN_ID) { $conn->query("UPDATE users_bot SET level = 'premium' WHERE chat_id = '$ADMIN_ID'"); }

$menu_utama = [
    'inline_keyboard' => [
        [['text' => '🛒 Beli Akun Userbot (20K)', 'callback_data' => 'cmd_beli_userbot']],
        [['text' => '🤖 Hubungkan Akun (Login)', 'callback_data' => 'menu_session']],
        [['text' => '📢 Sebar Promosi (Broadcast)', 'callback_data' => 'cmd_broadcast']],
        [['text' => '💳 Isi Saldo', 'callback_data' => 'cmd_topup'], ['text' => '🛡️ Akun Saya', 'callback_data' => 'cmd_dashboard']]
    ]
];
if ($chat_id != $ADMIN_ID) { array_unshift($menu_utama['inline_keyboard'], [['text' => '📦 Beli Langganan Sistem (15K)', 'callback_data' => 'cmd_premium']]); }
$btn_batal = ['inline_keyboard' => [[['text' => '✖️ Kembali ke Awal', 'callback_data' => 'cmd_home']]]];

$state_file = __DIR__ . "/state_" . $chat_id . ".txt";
$phone_file = __DIR__ . "/phone_" . $chat_id . ".txt";
$sessions_file = __DIR__ . "/sessions_" . $chat_id . ".txt"; 
$msg_temp_file = __DIR__ . "/msg_temp_" . $chat_id . ".txt"; 
$img_temp_file = __DIR__ . "/img_temp_" . $chat_id . ".txt"; 
$groups_temp_file = __DIR__ . "/groups_temp_" . $chat_id . ".json"; 

if (isset($update['callback_query'])) {
    $callback_data = $update['callback_query']['data'];
    $message_id = $update['callback_query']['message']['message_id'];
    
    // Wajib panggil agar loading klik tombol di Telegram berhenti
    answerCallback($update['callback_query']['id']);
    
    // --- HANDLER TOMBOL CHECKBOX ---
    if ($callback_data == 'noop') { exit; } // Tombol statis (indikator halaman)

    if (strpos($callback_data, 'tgl_') === 0) {
        list($_, $idx, $page) = explode('_', $callback_data);
        $groups = json_decode(file_get_contents($groups_temp_file), true);
        if ($groups && isset($groups[$idx])) {
            $groups[$idx]['selected'] = empty($groups[$idx]['selected']) ? true : false;
            file_put_contents($groups_temp_file, json_encode($groups));
            editPesan($chat_id, $message_id, "🎯 <b>PILIH GRUP TARGET [TAHAP 3/3]</b>\nSilakan centang grup yang ingin dikirimkan pesan:", buildGroupKeyboard($groups, (int)$page));
        }
        exit;
    }
    if (strpos($callback_data, 'pg_') === 0) {
        $page = (int)str_replace('pg_', '', $callback_data);
        $groups = json_decode(file_get_contents($groups_temp_file), true);
        if ($groups) editPesan($chat_id, $message_id, "🎯 <b>PILIH GRUP TARGET [TAHAP 3/3]</b>\nSilakan centang grup yang ingin dikirimkan pesan:", buildGroupKeyboard($groups, $page));
        exit;
    }
    if (strpos($callback_data, 'selall_') === 0) {
        $page = (int)str_replace('selall_', '', $callback_data);
        $groups = json_decode(file_get_contents($groups_temp_file), true);
        if ($groups) {
            foreach($groups as &$g) { $g['selected'] = true; }
            file_put_contents($groups_temp_file, json_encode($groups));
            editPesan($chat_id, $message_id, "🎯 <b>PILIH GRUP TARGET [TAHAP 3/3]</b>\nSilakan centang grup yang ingin dikirimkan pesan:", buildGroupKeyboard($groups, $page));
        }
        exit;
    }
    if (strpos($callback_data, 'deselall_') === 0) {
        $page = (int)str_replace('deselall_', '', $callback_data);
        $groups = json_decode(file_get_contents($groups_temp_file), true);
        if ($groups) {
            foreach($groups as &$g) { $g['selected'] = false; }
            file_put_contents($groups_temp_file, json_encode($groups));
            editPesan($chat_id, $message_id, "🎯 <b>PILIH GRUP TARGET [TAHAP 3/3]</b>\nSilakan centang grup yang ingin dikirimkan pesan:", buildGroupKeyboard($groups, $page));
        }
        exit;
    }
    
    // --- TOMBOL MULAI BROADCAST ---
    if ($callback_data == 'start_bc') {
        $groups = json_decode(file_get_contents($groups_temp_file), true);
        $target_ids = [];
        if ($groups) {
            foreach($groups as $g) { if (!empty($g['selected'])) { $target_ids[] = $g['id']; } }
        }
        
        if (count($target_ids) == 0) {
            editPesan($chat_id, $message_id, "⚠️ <b>GAGAL: Anda belum memilih grup satupun!</b>\nSilakan centang minimal 1 grup di bawah ini sebelum memulai:", buildGroupKeyboard($groups, 0));
            exit;
        }

        $pesan_promosi = file_exists($msg_temp_file) ? file_get_contents($msg_temp_file) : '';
        $media_url = file_exists($img_temp_file) ? file_get_contents($img_temp_file) : 'SKIP';
        if ($media_url == 'SKIP') $media_url = null;
        
        // Bersihkan state & file temp
        unlink($state_file);
        
        $sessions_array = file_exists($sessions_file) ? file($sessions_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
        editPesan($chat_id, $message_id, "🚀 <b>SISTEM MULAI BEKERJA!</b>\n\nPesan disebar ke " . count($target_ids) . " grup. Log dikirim otomatis ke sini.", $menu_utama);
        
        global $botToken;
        requestPython("broadcast", [
            "sessions" => $sessions_array, 
            "message" => $pesan_promosi, 
            "media_url" => $media_url, 
            "target_ids" => $target_ids, 
            "bot_token" => $botToken, 
            "chat_id" => (string)$chat_id
        ]);
        exit;
    }

    // --- TOMBOL BAWAAN V2.5 ---
    if ($callback_data == 'cmd_home') {
        if(file_exists($state_file)) unlink($state_file); if(file_exists($phone_file)) unlink($phone_file); if(file_exists($msg_temp_file)) unlink($msg_temp_file);
        $pesan = "<a href='LINK_GAMBAR_ANDA_DISINI.jpg'>&#8203;</a>🚀 <b>Selamat Datang di Jasa Sebar Otomatis!</b>\n\nSistem ini akan membantu Anda mengotomatiskan broadcast promosi ke ratusan grup Telegram tanpa ribet.\n\n➡ <i>Pilih menu di bawah untuk memulai:</i>";
        editPesan($chat_id, $message_id, $pesan, $menu_utama); exit;
    }
    if ($callback_data == 'cmd_dashboard') {
        $q_user = $conn->query("SELECT * FROM users_bot WHERE chat_id = '$chat_id' LIMIT 1"); $data_user = $q_user->fetch_assoc();
        $jml_bot = file_exists($sessions_file) ? count(file($sessions_file, FILE_SKIP_EMPTY_LINES)) : 0;
        $status_vip = ($chat_id == $ADMIN_ID) ? "👑 VVIP / OWNER" : strtoupper($data_user['level']);
        $pesan = "🛡️ <b>INFORMASI AKUN SAYA</b>\n\n🆔 ID: <code>$chat_id</code>\n💎 Status: " . $status_vip . "\n💰 Saldo: Rp " . number_format($data_user['saldo'], 0, ',', '.') . "\n🤖 Userbot: <b>$jml_bot Akun Terkoneksi</b>\n\n<i>Pastikan saldo Anda cukup untuk bertransaksi.</i>";
        editPesan($chat_id, $message_id, $pesan, $btn_batal); exit;
    }
    if ($callback_data == 'cmd_premium') {
        $q_user = $conn->query("SELECT level FROM users_bot WHERE chat_id = '$chat_id' LIMIT 1"); $data = $q_user->fetch_assoc();
        if ($data['level'] == 'premium') { editPesan($chat_id, $message_id, "⚠️ <b>Anda sudah memiliki paket aktif!</b>\nSilakan langsung menuju menu Hubungkan Akun.", $btn_batal); exit; }
        $pesan = "💎 <b>LANGGANAN PANEL SEBAR</b>\n\nBuka akses panel otomatisasi Broadcast. Anda bisa login menggunakan akun Telegram Anda sendiri.\n\n💵 <b>Harga: Rp 15.000 / Bulan</b>";
        $btn = ['inline_keyboard' => [[['text' => '💳 Bayar Sekarang (QRIS)', 'callback_data' => 'bayar_premium']], [['text' => '✖️ Batal', 'callback_data' => 'cmd_home']]]];
        editPesan($chat_id, $message_id, $pesan, $btn); exit;
    }
    if ($callback_data == 'bayar_premium') {
        $nominal = 15000; $ref_id = "JSB-" . time(); $username_tele = $update['callback_query']['from']['username'] ?? $chat_id;
        $url_api_pusat = "https://mazzbot.xyz/api_create_invoice.php"; $api_key_vip = "MazzVIP_479DFD2B4E0685C0941223883D30195B"; 
        $ch_api = curl_init($url_api_pusat); curl_setopt($ch_api, CURLOPT_RETURNTRANSFER, true); curl_setopt($ch_api, CURLOPT_POST, true); curl_setopt($ch_api, CURLOPT_POSTFIELDS, http_build_query(['ref_id' => $ref_id, 'nominal' => $nominal, 'metode' => 'QRIS'])); curl_setopt($ch_api, CURLOPT_HTTPHEADER, ['X-API-KEY: ' . $api_key_vip]); $response_api = curl_exec($ch_api); curl_close($ch_api);
        $res = json_decode($response_api, true);
        if (isset($res['status']) && $res['status'] == true) {
            $qr_link = $res['data']['qr_link'] ?? '';
            $conn->query("INSERT INTO riwayat_deposit (username, merchant_ref, jumlah, metode, qr_url, status) VALUES ('$username_tele', '$ref_id', '$nominal', 'QRIS', '$qr_link', 'UNPAID')");
            $btn = ['inline_keyboard' => [[['text' => '💳 Buka Halaman QRIS', 'url' => "https://mazzbot.xyz/invoice_bot.php?ref=" . $ref_id]], [['text' => '✖️ Kembali', 'callback_data' => 'cmd_home']]]];
            editPesan($chat_id, $message_id, "🧾 <b>INVOICE JASA SEBAR DIBUAT</b>\n\nID Transaksi: <code>$ref_id</code>\nNominal: <b>Rp 15.000</b>", $btn);
        } else { editPesan($chat_id, $message_id, "❌ <b>Gagal membuat invoice.</b>", $btn_batal); }
        exit;
    }
    if ($callback_data == 'cmd_beli_userbot') {
        $pesan = "🛒 <b>BELI AKUN TELEGRAM JADI</b>\n\nTakut nomor pribadi kena limit? Beli nomor matang siap pakai dari kami.\n\n💵 <b>Harga: Rp 20.000 / Akun</b>";
        $btn = ['inline_keyboard' => [[['text' => '💳 Beli Akun (Potong Saldo 20K)', 'callback_data' => 'bayar_userbot']], [['text' => '✖️ Batal', 'callback_data' => 'cmd_home']]]];
        editPesan($chat_id, $message_id, $pesan, $btn); exit;
    }
    if ($callback_data == 'bayar_userbot') {
        $q_user = $conn->query("SELECT saldo FROM users_bot WHERE chat_id = '$chat_id' LIMIT 1"); $data = $q_user->fetch_assoc();
        if ($data['saldo'] >= 20000) {
            $conn->query("UPDATE users_bot SET saldo = saldo - 20000 WHERE chat_id = '$chat_id'");
            $pesan = "🎉 <b>PEMBELIAN AKUN SUKSES!</b>\n\nSaldo dipotong Rp 20.000.\nSilakan Chat Admin untuk mengambil sesi Anda.";
            $btn = ['inline_keyboard' => [[['text' => '💬 Chat Admin Ambil Akun', 'url' => 'https://t.me/adminmazzbot']], [['text' => '✖️ Kembali', 'callback_data' => 'cmd_home']]]];
            editPesan($chat_id, $message_id, $pesan, $btn);
        } else { editPesan($chat_id, $message_id, "❌ <b>SALDO TIDAK MENCUKUPI</b>\nSaldo Anda: Rp " . number_format($data['saldo'], 0, ',', '.'), [['inline_keyboard' => [[['text' => '✖️ Kembali', 'callback_data' => 'cmd_home']]]]]); }
        exit;
    }
    if ($callback_data == 'cmd_topup') {
        $btn = ['inline_keyboard' => [[['text' => 'Rp 15.000', 'callback_data' => 'topup_val_15000'], ['text' => 'Rp 30.000', 'callback_data' => 'topup_val_30000']], [['text' => 'Rp 50.000', 'callback_data' => 'topup_val_50000'], ['text' => 'Rp 100.000', 'callback_data' => 'topup_val_100000']], [['text' => '✖️ Kembali', 'callback_data' => 'cmd_home']]]];
        editPesan($chat_id, $message_id, "💳 <b>ISI SALDO QRIS (Otomatis Masuk)</b>", $btn); exit;
    }
    if (strpos($callback_data, 'topup_val_') === 0) {
        $nominal = (int)str_replace('topup_val_', '', $callback_data); $ref_id = "TOPUP-" . time(); $username_tele = $update['callback_query']['from']['username'] ?? $chat_id;
        $url_api_pusat = "https://mazzbot.xyz/api_create_invoice.php"; $api_key_vip = "MazzVIP_479DFD2B4E0685C0941223883D30195B"; 
        $ch_api = curl_init($url_api_pusat); curl_setopt($ch_api, CURLOPT_RETURNTRANSFER, true); curl_setopt($ch_api, CURLOPT_POST, true); curl_setopt($ch_api, CURLOPT_POSTFIELDS, http_build_query(['ref_id' => $ref_id, 'nominal' => $nominal, 'metode' => 'QRIS'])); curl_setopt($ch_api, CURLOPT_HTTPHEADER, ['X-API-KEY: ' . $api_key_vip]); $response_api = curl_exec($ch_api); curl_close($ch_api);
        $res = json_decode($response_api, true);
        if (isset($res['status']) && $res['status'] == true) {
            $qr_link = $res['data']['qr_link'] ?? '';
            $conn->query("INSERT INTO riwayat_deposit (username, merchant_ref, jumlah, metode, qr_url, status) VALUES ('$username_tele', '$ref_id', '$nominal', 'QRIS', '$qr_link', 'UNPAID')");
            $btn = ['inline_keyboard' => [[['text' => '💳 Buka Halaman QRIS', 'url' => "https://mazzbot.xyz/invoice_bot.php?ref=" . $ref_id]], [['text' => '✖️ Kembali', 'callback_data' => 'cmd_home']]]];
            editPesan($chat_id, $message_id, "🧾 <b>INVOICE SALDO BERHASIL DIBUAT</b>\nID: <code>$ref_id</code>\nNominal: <b>Rp " . number_format($nominal, 0, ',', '.') . "</b>", $btn);
        } else { editPesan($chat_id, $message_id, "❌ <b>Gagal membuat invoice.</b>", $btn_batal); }
        exit;
    }
    if ($callback_data == 'menu_session') {
        $q_user = $conn->query("SELECT level FROM users_bot WHERE chat_id = '$chat_id' LIMIT 1"); $data_user = $q_user->fetch_assoc();
        if ($data_user['level'] != 'premium') { editPesan($chat_id, $message_id, "🔒 <b>AKSES DITOLAK</b>\nAnda harus membeli paket langganan (Rp 15K).", $btn_batal); } 
        else { file_put_contents($state_file, "tunggu_phone"); editPesan($chat_id, $message_id, "🤖 <b>HUBUNGKAN AKUN (LOGIN)</b>\n\nSilakan kirimkan <b>Nomor HP Telegram</b> Anda.\n👉 <i>Contoh: +6281234567890</i>", $btn_batal); }
        exit;
    }
    if ($callback_data == 'cmd_broadcast') {
        if (!file_exists($sessions_file) || count(file($sessions_file, FILE_SKIP_EMPTY_LINES)) == 0) {
            editPesan($chat_id, $message_id, "🔒 <b>AKSES DITOLAK</b>\nAnda belum menghubungkan satupun akun Userbot.", $btn_batal);
        } else {
            file_put_contents($state_file, "tunggu_pesan_broadcast");
            editPesan($chat_id, $message_id, "📢 <b>KIRIM PESAN BROADCAST [TAHAP 1/3]</b>\n\n📝 Silakan kirimkan <b>Teks Promosi</b> Anda sekarang.", $btn_batal);
        }
        exit;
    }
}

if (isset($update['message']['text'])) {
    $text = trim($update['message']['text']);
    $state = file_exists($state_file) ? file_get_contents($state_file) : '';

    if ($state == 'tunggu_pesan_broadcast') {
        file_put_contents($msg_temp_file, $text); file_put_contents($state_file, "tunggu_gambar_broadcast"); 
        kirimPesan($chat_id, "✅ <b>Teks Promosi Tersimpan! [TAHAP 2/3]</b>\n\nApakah Anda ingin melampirkan gambar?\nKirimkan <b>Link Gambar (URL)</b> yang valid berakhiran .jpg/.png.\n\n👉 <i>Jika tanpa gambar, ketik:</i> <b>SKIP</b>", $btn_batal); exit;
    }

    if ($state == 'tunggu_gambar_broadcast') {
        $media_url = (strtoupper($text) == 'SKIP') ? 'SKIP' : $text; 
        file_put_contents($img_temp_file, $media_url);
        
        kirimPesan($chat_id, "⏳ <i>Menarik daftar grup dari akun bot Anda... (Mohon tunggu)</i>");
        
        $sessions_array = file_exists($sessions_file) ? file($sessions_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
        $response = requestPython("get_groups", ["sessions" => $sessions_array]);
        
        if (isset($response['success']) && $response['success'] == true) {
            $groups = $response['groups'];
            if(count($groups) == 0) { unlink($state_file); kirimPesan($chat_id, "❌ <b>Akun bot Anda belum bergabung ke grup manapun!</b>", $btn_batal); exit; }
            
            // Set semua grup jadi "belum dicentang" pada awalnya
            foreach($groups as &$g) { $g['selected'] = false; }
            file_put_contents($groups_temp_file, json_encode($groups));
            
            // Pindahkan state ke mode tombol inline agar teks yang diketik tidak diproses
            file_put_contents($state_file, "mode_pilih_grup_checkbox");
            
            kirimPesan($chat_id, "🎯 <b>PILIH GRUP TARGET [TAHAP 3/3]</b>\nSilakan centang grup yang ingin dikirimkan pesan:", buildGroupKeyboard($groups, 0));
        } else { unlink($state_file); kirimPesan($chat_id, "❌ <b>Gagal mengambil daftar grup.</b> Server mesin mati.", $btn_batal); }
        exit;
    }

    if ($state == 'tunggu_phone') {
        kirimPesan($chat_id, "⏳ <i>Mengirim OTP ke Telegram Anda...</i>");
        $response = requestPython("sendcode", ["phone" => $text]);
        if (isset($response['success']) && $response['success'] == true) {
            file_put_contents($phone_file, $text); file_put_contents($state_file, "tunggu_otp"); 
            kirimPesan($chat_id, "✅ <b>OTP Terkirim!</b>\n\nKirimkan <b>5 digit kode</b> tersebut ke sini.", $btn_batal);
        } else { kirimPesan($chat_id, "❌ <b>GAGAL:</b> " . ($response['error'] ?? "Nomor tidak valid"), $btn_batal); unlink($state_file); }
        exit;
    }
    
    if ($state == 'tunggu_otp') {
        $saved_phone = file_exists($phone_file) ? file_get_contents($phone_file) : '';
        kirimPesan($chat_id, "⏳ <i>Memverifikasi Kode OTP...</i>");
        $response = requestPython("verifycode", ["phone" => $saved_phone, "code" => $text]);
        if (isset($response['success']) && $response['success'] == true) {
            file_put_contents($sessions_file, $response['session'] . PHP_EOL, FILE_APPEND);
            unlink($state_file); unlink($phone_file);
            kirimPesan($chat_id, "🎉 <b>LOGIN BERHASIL!</b>\nAkun Anda telah ditambahkan.", $menu_utama);
        } else { kirimPesan($chat_id, "❌ <b>VERIFIKASI GAGAL:</b> " . ($response['error'] ?? "Kode salah."), $btn_batal); }
        exit;
    }
    
    if (strtolower($text) == '/start') {
        if(file_exists($state_file)) unlink($state_file); if(file_exists($phone_file)) unlink($phone_file); if(file_exists($msg_temp_file)) unlink($msg_temp_file);
        
        $username = $update['message']['from']['username'] ?? 'User';
        $cek_user = $conn->query("SELECT chat_id FROM users_bot WHERE chat_id = '$chat_id' LIMIT 1");
        if($cek_user && $cek_user->num_rows == 0) { $conn->query("INSERT INTO users_bot (chat_id, username, level, saldo) VALUES ('$chat_id', '$username', 'free', 0)"); }
        
        if ($chat_id == $ADMIN_ID) {
            $conn->query("UPDATE users_bot SET level = 'premium' WHERE chat_id = '$ADMIN_ID'");
            $pesan = "<a href='LINK_GAMBAR_ANDA_DISINI.jpg'>&#8203;</a>👑 <b>Selamat Datang Owner!</b>\n\nAkses VVIP Anda aktif. Anda bebas mendaftarkan akun bot tanpa batas.";
        } else {
            $pesan = "<a href='LINK_GAMBAR_ANDA_DISINI.jpg'>&#8203;</a>🚀 <b>Selamat Datang di Jasa Sebar Otomatis!</b>\n\nSistem ini akan membantu Anda mengotomatiskan broadcast promosi ke ratusan grup Telegram tanpa ribet.\n\n➡ <i>Pilih menu di bawah untuk memulai:</i>";
        }
        kirimPesan($chat_id, $pesan, $menu_utama);
    }
}
?>