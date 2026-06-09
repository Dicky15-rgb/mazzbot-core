<?php
session_start();
require '../koneksi.php';
$conn = new mysqli("localhost", "sql_botautoposting_my_id", "917959c44275a8", "sql_botautoposting_my_id");

$id_user = isset($_SESSION['id_user']) ? $_SESSION['id_user'] : 1; 
$nomor   = isset($_POST['nomor']) ? $conn->real_escape_string($_POST['nomor']) : '';

if($nomor != '') {
    // Hapus semua riwayat percakapan dengan nomor target tersebut
    $sql = "DELETE FROM live_chat WHERE id_user = '$id_user' AND (nomor_pengirim = '$nomor' OR nomor_penerima = '$nomor')";
    if($conn->query($sql)) {
        echo "ok";
    } else {
        echo "gagal";
    }
}
$conn->close();
?>