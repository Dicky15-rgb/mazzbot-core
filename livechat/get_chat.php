<?php
session_start();
require '../koneksi.php';

if (!isset($_SESSION['log_masuk']) || empty($_SESSION['username'])) { 
    die("<div style='text-align:center; padding:20px; color:#ef4444;'>Akses ditolak.</div>"); 
}

$username_aktif = $_SESSION['username'];

$id_user = 1; 
$cek_user = $conn->query("SELECT id FROM pengguna WHERE username = '$username_aktif' LIMIT 1");
if ($cek_user && $cek_user->num_rows > 0) {
    $row_user = $cek_user->fetch_assoc();
    $id_user = $row_user['id'];
}

$nomor_target = isset($_POST['nomor']) ? $conn->real_escape_string($_POST['nomor']) : '';

if($nomor_target != '') {
    $nomor_bersih = preg_replace('/[^0-9]/', '', $nomor_target);
    $nomor_0 = $nomor_bersih;
    $nomor_62 = $nomor_bersih;
    $nomor_lid = $nomor_target . '@lid';
    
    if (substr($nomor_bersih, 0, 2) == '62') {
        $nomor_0 = '0' . substr($nomor_bersih, 2);
    } elseif (substr($nomor_bersih, 0, 1) == '0') {
        $nomor_62 = '62' . substr($nomor_bersih, 1);
    }

    $sql = "SELECT * FROM (SELECT * FROM live_chat WHERE id_user = '$id_user' AND (nomor_pengirim IN ('$nomor_target', '$nomor_bersih', '$nomor_0', '$nomor_62', '+$nomor_62', '$nomor_lid') OR nomor_penerima IN ('$nomor_target', '$nomor_bersih', '$nomor_0', '$nomor_62', '+$nomor_62', '$nomor_lid')) ORDER BY id DESC LIMIT 50) sub ORDER BY id ASC";
    $result = $conn->query($sql);
    
    while($row = $result->fetch_assoc()) {
        $tipe = 'keluar'; 
        if ($row['nomor_pengirim'] == $nomor_target || $row['nomor_pengirim'] == $nomor_bersih || $row['nomor_pengirim'] == $nomor_0 || $row['nomor_pengirim'] == $nomor_62 || $row['nomor_pengirim'] == '+'.$nomor_62 || $row['nomor_pengirim'] == $nomor_lid) {
            $tipe = 'masuk';
        }
        
        $waktu = date('H:i', strtotime($row['waktu']));
        $pesan = strip_tags(htmlspecialchars_decode($row['pesan']));
        
        // PERBAIKAN: Tag <br> di akhir [IMG] dihapus agar tidak menambah ruang kosong berlebih
        $pesan = preg_replace('/\[IMG\](.*?)\[\/IMG\]/', '<img src="../$1" onclick="bukaPopupGambar(\'../$1\')" class="img-premium-bubble" alt="Media">', $pesan);
        
        if($tipe == 'masuk') {
            echo "
            <div class='chat-message masuk slide-in-left'>
                <div class='bubble'>
                    <span class='pengirim-nama'>Klien</span>
                    {$pesan}
                    <div class='waktu'>{$waktu}</div>
                </div>
            </div>";
        } else {
            echo "
            <div class='chat-message keluar slide-in-right'>
                <div class='bubble'>
                    {$pesan}
                    <div class='waktu'>{$waktu} <i class='fa-solid fa-check-double ms-1'></i></div>
                </div>
            </div>";
        }
    }
}
?>