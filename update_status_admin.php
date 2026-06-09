<?php
session_start();
require 'koneksi.php';

// Pastikan hanya admin yang bisa mengubah status
if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin' && isset($_POST['status'])) {
    $status_baru = $conn->real_escape_string($_POST['status']);

    // Update database
    $update = $conn->query("UPDATE pengaturan_global SET nilai = '$status_baru' WHERE kunci = 'status_admin'");

    if($update) {
        echo "Sukses";
    } else {
        echo "Gagal database";
    }
} else {
    echo "Akses ditolak";
}
?>