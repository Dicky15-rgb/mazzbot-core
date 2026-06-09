<?php
declare(strict_types=1);

if (!isset($argv)) { die("Hanya bisa dijalankan via CLI/Terminal."); }

require_once 'madeline-8.6.5.phar';

use \danog\MadelineProto\API;
use \danog\MadelineProto\EventHandler;
use \danog\MadelineProto\Settings;

class MazzBotHandler extends EventHandler {
    public static string $session_phone = '';
    public static string $session_owner = '';

    public function onUpdateNewMessage(array $update): void {
        if ($update['message']['_'] === 'messageEmpty' || ($update['message']['out'] ?? false)) return;

        $message = $update['message'];

        $message_date = $message['date'] ?? 0;
        if (time() - $message_date > 300) {
            return; 
        }

        $from_id = $message['from_id']['user_id'] ?? null;
        if (!$from_id) return;

        $text = $message['message'] ?? '';

        try {
            $sender = $this->getInfo($from_id);
            $nama = trim(($sender['User']['first_name'] ?? '') . ' ' . ($sender['User']['last_name'] ?? ''));
            $username = $sender['User']['username'] ?? '';
            $nama = $nama ?: (string)$from_id;
        } catch (\Exception $e) { $nama = (string)$from_id; }

        $id_target_final = !empty($username) ? '@' . $username : (string)$from_id;

        // ==============================================================
        // [FITUR ANTI HANG DEWA] LEMPAR TUGAS KE ASISTEN LOKAL
        // Madeline tidak boleh memproses mysqli, jadi kita lempar ke simpan_tg.php
        // ==============================================================
        if ($text !== '') {
            $data_webhook = json_encode([
                'platform'     => 'tg', 
                'nomor_bot'    => self::$session_phone,
                'nomor_target' => $id_target_final,
                'nama_target'  => $nama,
                'pesan'        => $text,
                'pemilik'      => self::$session_owner
            ]);

            // Tembak kilat ke file asisten yang baru kita buat
            $ch = curl_init('http://127.0.0.1/userbot/simpan_tg.php');
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data_webhook);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Host: botautoposting.my.id']);
            curl_setopt($ch, CURLOPT_TIMEOUT_MS, 200); 
            curl_setopt($ch, CURLOPT_NOSIGNAL, 1);
            curl_exec($ch);
            curl_close($ch);
        }
    }
}

// ==============================================================
// INISIASI MESIN TELINGA
// ==============================================================
require_once '../koneksi.php'; 
global $conn;
$q = $conn->query("SELECT session_file, nomor_hp, pemilik FROM userbot_sessions WHERE status_login = 'aktif' LIMIT 1");

if ($row = $q->fetch_assoc()) {
    MazzBotHandler::$session_phone = $row['nomor_hp'];
    MazzBotHandler::$session_owner = $row['pemilik'];
    
    echo "\n=== MEMULAI MESIN TELINGA UNTUK: " . $row['nomor_hp'] . " ===\n";
    echo "Sistem Anti-Hang Aktif. Beban MySQL dipindah ke asisten lokal.\n";
    
    $session_path = '../' . $row['session_file'];
    
    $settings = new Settings();
    $settings->getLogger()->setLevel(\danog\MadelineProto\Logger::FATAL_ERROR);
    
    try {
        MazzBotHandler::startAndLoop($session_path, $settings);
    } catch (\Exception $e) {
        echo "FATAL ERROR: " . $e->getMessage() . "\n";
    }
} else {
    echo "Tidak ada sesi Telegram aktif.\n";
}
?>