<?php
declare(strict_types=1); // <--- MANTRA WAJIB MADELINE V8

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'madeline-8.6.5.phar';
use \danog\MadelineProto\API;
use \danog\MadelineProto\Settings;
use \danog\MadelineProto\Settings\AppInfo;
use \danog\MadelineProto\EventHandler; // WAJIB DIPANGGIL UNTUK IPC

// SOLUSI ERROR ASSERTION: KENALKAN CLASS INI KE SISTEM IPC
class MazzBotHandler extends EventHandler {
    public function onUpdateNewMessage(array $update): void {}
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $session_file = isset($_POST['session_file']) ? trim($_POST['session_file']) : '';
    $target_raw = isset($_POST['target']) ? trim($_POST['target']) : '';
    $pesan_promosi = isset($_POST['pesan']) ? $_POST['pesan'] : '';
    $file_path = isset($_POST['file_path']) ? trim($_POST['file_path']) : ''; 

    if (empty($session_file) || empty($target_raw) || empty($pesan_promosi)) {
        echo "GAGAL: Data parameter tidak lengkap.";
        exit;
    }

    try {
        $settings = new Settings();
        $appInfo = new AppInfo();
        $appInfo->setApiId(24320158); 
        $appInfo->setApiHash('a5c079ec20bd770d4c7a10ded441524f'); 
        $settings->setAppInfo($appInfo);
        
        // [PENTING] Bungkam log agar memori tidak penuh saat menembak
        $settings->getLogger()->setLevel(\danog\MadelineProto\Logger::FATAL_ERROR);

        $real_session_path = __DIR__ . '/../' . $session_file; 
        
        $peer = $target_raw;
        $topic_id = null;

        // Parsing Target
        if (preg_match('/^(-100[0-9]+)_([0-9]+)$/', $target_raw, $matches)) {
            $peer = $matches[1]; $topic_id = (int)$matches[2];
        } elseif (preg_match('/t\.me\/c\/([0-9]+)\/([0-9]+)/i', $target_raw, $matches)) {
            $peer = '-100' . $matches[1]; $topic_id = (int)$matches[2];
        } elseif (preg_match('/t\.me\/c\/([0-9]+)/i', $target_raw, $matches)) {
            $peer = '-100' . $matches[1];
        } elseif (preg_match('/t\.me\/(?!joinchat|c\/)([a-zA-Z0-9_]+)\/([0-9]+)/i', $target_raw, $matches)) {
            $peer = '@' . $matches[1]; $topic_id = (int)$matches[2];
        } elseif (preg_match('/t\.me\/(?!joinchat|c\/)([a-zA-Z0-9_]+)/i', $target_raw, $matches)) {
            $peer = '@' . $matches[1];
        }

        // Koneksi ke mesin PM2 (Via IPC Socket)
        $MadelineProto = new API($real_session_path, $settings);
        
        // [KUNCI UTAMA] BANGUNKAN SESI MADELINE AGAR MAU BEKERJA!
        $MadelineProto->start(); 

        $pesan_promosi = preg_replace('/&(?![A-Za-z0-9#]+;)/', '&amp;', $pesan_promosi);

        $msg_params = [
            'peer' => $peer,
            'message' => $pesan_promosi,
            'parse_mode' => 'HTML'
        ];

        if ($topic_id !== null) {
            $msg_params['reply_to'] = [ '_' => 'inputReplyToMessage', 'reply_to_msg_id' => $topic_id ];
        }

        $gambar_sukses = false;
        $alasan_gagal = "";

        // EKSEKUSI KIRIM FILE LOKAL
        if (!empty($file_path) && file_exists($file_path)) {
            $msg_params['media'] = [
                '_' => 'inputMediaUploadedPhoto',
                'file' => $file_path
            ]; 
            
            try {
                $MadelineProto->messages->sendMedia($msg_params);
                $gambar_sukses = true;
                echo "BERHASIL: Pesan dan Gambar terkirim.";
            } catch (\Exception $ex) {
                $alasan_gagal = "Madeline Error: " . $ex->getMessage();
            }
        }

        // FALLBACK: JIKA FILE KOSONG ATAU ERROR, KIRIM TEKS SAJA
        if (!$gambar_sukses) {
            unset($msg_params['media']);
            $MadelineProto->messages->sendMessage($msg_params);
            
            if (empty($file_path)) {
                echo "BERHASIL: Pesan teks terkirim.";
            } else {
                echo "BERHASIL: Pesan teks terkirim (Gambar gagal: $alasan_gagal).";
            }
        }

    } catch (\Exception $e) {
        $error_msg = $e->getMessage();
        if (strpos($error_msg, 'This peer is not present') !== false || strpos($error_msg, 'Could not find peer') !== false) {
            echo "GAGAL: Nomor Anda BELUM PERNAH CHAT dengan orang ini (Anti-Spam Telegram).";
        } else {
            echo "GAGAL EKSEKUSI MADELINE: " . $error_msg;
        }
    }
} else {
    echo "GAGAL: Akses langsung ditolak.";
}
?>