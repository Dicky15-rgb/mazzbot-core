<?php
require 'koneksi.php';

// ==========================================
// KONFIGURASI BOT (HARUS SAMA DENGAN PROSES_BAYAR)
// ==========================================
$bot_token = "8738999106:AAHf0EZNMwJm2sxWyWlQgz7RweLLG7uBrMo"; // GANTI DENGAN TOKEN ANDA
$admin_chat_id = "6338524304"; // GANTI DENGAN ID ANDA
// ==========================================

$action = $_GET['action'] ?? ''; // approve atau reject
$user_target = $_GET['user'] ?? '';
$level_target = $_GET['level'] ?? '';
$key = $_GET['key'] ?? '';
$msg_id = $_GET['msg_id'] ?? ''; 

if ($key !== "MAZZBOT_SECRET_2026") {
    die("<h3 style='color:red;'>Akses Ditolak! Kunci keamanan tidak valid.</h3>");
}

if (!empty($user_target) && !empty($level_target) && !empty($action)) {
    $user_safe = $conn->real_escape_string($user_target);
    $level_safe = $conn->real_escape_string($level_target);

    // =========================================
    // JIKA ADMIN KLIK "APPROVE"
    // =========================================
    if ($action === 'approve') {
        $query = "UPDATE pengguna 
                  SET level = '$level_safe', 
                      expired_date = DATE_ADD(NOW(), INTERVAL 30 DAY) 
                  WHERE username = '$user_safe'";

        if ($conn->query($query)) {
            if(!empty($msg_id)) {
                $new_caption = "✅ *PEMBAYARAN SELESAI DIPROSES*\n\n"
                             . "👤 Username: *$user_safe*\n"
                             . "📦 Status Baru: *" . strtoupper($level_safe) . "*\n\n"
                             . "_Status akun telah diperbarui dan masa aktif ditambahkan 30 Hari._";

                update_telegram_caption($bot_token, $admin_chat_id, $msg_id, $new_caption);
            }

            echo "
            <div style='font-family: Arial, sans-serif; text-align: center; margin-top: 50px;'>
                <h1 style='color: #10b981;'>✅ Approval Sukses!</h1>
                <p style='font-size: 18px;'>Akun <b>{$user_safe}</b> telah berhasil di-upgrade menjadi <b>" . strtoupper($level_safe) . "</b>.</p>
                <p><i>Silakan kembali ke Telegram.</i></p>
            </div>
            ";
        } else {
            echo "<h3>Gagal meng-upgrade akun: " . $conn->error . "</h3>";
        }
    } 
    // =========================================
    // JIKA ADMIN KLIK "TOLAK"
    // =========================================
    elseif ($action === 'reject') {
        if(!empty($msg_id)) {
            $new_caption = "❌ *PEMBAYARAN DITOLAK*\n\n"
                         . "👤 Username: *$user_safe*\n"
                         . "📦 Request Paket: *" . strtoupper($level_safe) . "*\n\n"
                         . "_Bukti transfer tidak valid atau tidak terbaca._";

            update_telegram_caption($bot_token, $admin_chat_id, $msg_id, $new_caption);
        }

        echo "
        <div style='font-family: Arial, sans-serif; text-align: center; margin-top: 50px;'>
            <h1 style='color: #ef4444;'>❌ Pembayaran Ditolak</h1>
            <p style='font-size: 18px;'>Permintaan upgrade untuk <b>{$user_safe}</b> telah ditolak.</p>
            <p><i>Tidak ada perubahan pada database. Silakan kembali ke Telegram.</i></p>
        </div>
        ";
    }

} else {
    echo "<h3>Data tidak lengkap. Gagal memproses.</h3>";
}

// =========================================
// FUNGSI UNTUK MENGUPDATE PESAN TELEGRAM
// =========================================
function update_telegram_caption($token, $chat_id, $message_id, $caption) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "https://api.telegram.org/bot$token/editMessageCaption");
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_POSTFIELDS, [
        "chat_id" => $chat_id,
        "message_id" => $message_id,
        "caption" => $caption,
        "parse_mode" => "Markdown",
        "reply_markup" => json_encode(["inline_keyboard" => []]) // Kosongkan tombol
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_exec($ch);
    curl_close($ch);
}
?>