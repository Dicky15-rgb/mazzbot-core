<?php
session_start();
require 'koneksi.php';

if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }

$user_aktif = $_SESSION['username'];

if (isset($_POST['topup_iklan'])) {
    $nominal = preg_replace('/[^0-9]/', '', $_POST['nominal_topup']);
    
    if ($nominal >= 10000) {
        // Ambil saldo yang ada sekarang
        $q_cek = $conn->query("SELECT saldo_ads FROM pengguna WHERE username = '$user_aktif'");
        if ($q_cek && $q_cek->num_rows > 0) {
            $saldo_sekarang = (int)$q_cek->fetch_assoc()['saldo_ads'];
            $saldo_baru = $saldo_sekarang + (int)$nominal;
            
            // Tambahkan saldo!
            $conn->query("UPDATE pengguna SET saldo_ads = $saldo_baru WHERE username = '$user_aktif'");
            
            // Redirect kembali ke halaman Meta dengan pesan sukses
            echo "<script>
                    alert('Top Up Berhasil! Saldo Iklan Anda telah bertambah Rp " . number_format($nominal,0,',','.') . ".');
                    window.location.href = 'hubungkan_ads.php';
                  </script>";
        } else {
            echo "<script>alert('Gagal! Akun tidak ditemukan.'); window.history.back();</script>";
        }
    } else {
        echo "<script>alert('Minimal Top Up adalah Rp 10.000!'); window.history.back();</script>";
    }
} else {
    header("Location: hubungkan_ads.php");
}
?>