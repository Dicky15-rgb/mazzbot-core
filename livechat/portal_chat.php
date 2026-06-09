<?php
session_start();
// Mundur 1 folder karena sekarang ada di dalam folder 'livechat'
require '../koneksi.php'; 

if (!isset($_SESSION['log_masuk']) || empty($_SESSION['username'])) { 
    die("<div style='text-align:center; margin-top:50px; font-family:sans-serif;'><h3>Akses Ditolak!</h3><p>Silakan login ke panel terlebih dahulu.</p></div>"); 
}

$username_aktif = $_SESSION['username'];

$id_login = 1; 
$cek_user = $conn->query("SELECT id FROM pengguna WHERE username = '$username_aktif' LIMIT 1");
if ($cek_user && $cek_user->num_rows > 0) {
    $row_user = $cek_user->fetch_assoc();
    $id_login = $row_user['id'];
}

// LOGIKA BARU: ANTI SAMPAH BROADCAST & CEK PLATFORM WA/TELE!
$kontak_query = "SELECT 
                    nomor_pengirim AS no_target, 
                    nomor_penerima AS bot_penerima,
                    MAX(platform) AS platform_chat,
                    MAX(waktu) as last_waktu 
                 FROM live_chat 
                 WHERE id_user = '$id_login' 
                   AND nomor_pengirim != 'Anda' 
                   AND nomor_pengirim != 'MazzBot'
                 GROUP BY nomor_pengirim 
                 ORDER BY last_waktu DESC LIMIT 50";
$list_kontak = $conn->query($kontak_query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>MazzBot VIP - Command Center</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link rel="stylesheet" href="chat_style.css?v=<?php echo time(); ?>">
    <?php include 'chat_css.php'; ?>
    
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>

    <div id="img-modal" onclick="tutupPopupGambar()">
        <button class="btn-close-modal"><i class="fa-solid fa-times"></i></button>
        <img id="img-modal-content" src="" onclick="event.stopPropagation()">
    </div>

    <div style="display: flex; width: 100vw; height: 100vh; position: relative; overflow: hidden;">
        
        <?php include 'chat_sidebar.php'; ?>
        <?php include 'chat_content.php'; ?>

    </div> 
    
    <audio id="ting-sound" src="https://assets.mixkit.co/active_storage/sfx/2354/2354-preview.mp3" preload="auto"></audio>

    <?php include 'chat_js.php'; ?>

</body>
</html>