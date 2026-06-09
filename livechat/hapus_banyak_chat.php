<?php
session_start();
require '../koneksi.php';

if(isset($_POST['nomors']) && isset($_SESSION['username'])) {
    $nomors = $_POST['nomors'];
    
    // Ambil ID User
    $id_user = 1; 
    $cek_user = $conn->query("SELECT id FROM pengguna WHERE username = '{$_SESSION['username']}' LIMIT 1");
    if ($cek_user && $cek_user->num_rows > 0) {
        $id_user = $cek_user->fetch_assoc()['id'];
    }

    // Amankan setiap nomor untuk mencegah SQL Injection
    $nomors_clean = [];
    foreach($nomors as $n) {
        $nomors_clean[] = "'" . $conn->real_escape_string($n) . "'";
    }
    $nomors_str = implode(',', $nomors_clean);

    // Hapus seluruh riwayat chat yang pengirim atau penerimanya ada di daftar nomor yang dicentang
    $sql = "DELETE FROM live_chat WHERE id_user = '$id_user' AND (nomor_pengirim IN ($nomors_str) OR nomor_penerima IN ($nomors_str))";
    
    if($conn->query($sql)) {
        echo 'ok';
    } else {
        echo 'gagal';
    }
}
?>