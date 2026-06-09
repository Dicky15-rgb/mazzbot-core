<?php
session_start();
if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }

require 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $pesan = $conn->real_escape_string($_POST['pesan']);
    $url_gambar = $conn->real_escape_string($_POST['url_gambar']);
    $jadwal = $_POST['jadwal'];
    
    // Platform dan URL spesifik
    $platform = $conn->real_escape_string($_POST['platform']);
    $target_url = trim($conn->real_escape_string($_POST['target_url']));

    if (!empty($pesan) && !empty($jadwal) && !empty($platform) && !empty($target_url)) {
        
       // Di dalam simpan_post.php
$pemilik = $conn->real_escape_string($_POST['pemilik']);
// ... variabel lain ...

$sql = "INSERT INTO jadwal_post (pemilik, pesan, url_gambar, jadwal, platform, target_url, status) 
        VALUES ('$pemilik', '$pesan', '$url_gambar', '$jadwal', '$platform', '$target_url', 'pending')";
        
        if ($conn->query($sql)) {
            // Jika sukses, arahkan kembali ke Dashboard Utama
            echo "<script>alert('Postingan berhasil dijadwalkan!'); window.location='index.php';</script>";
        } else {
            echo "Ralat: " . $conn->error;
        }
    } else {
        echo "<script>alert('Gagal! Sila isikan semua ruangan yang wajib.'); window.location='buat_post.php';</script>";
    }
}
?>