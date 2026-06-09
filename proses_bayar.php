<?php
session_start();
if (!isset($_SESSION['log_masuk'])) { 
    header("Location: login.php"); 
    exit; 
}

// Koneksi Database (Sesuaikan dengan milik Anda)
$conn = new mysqli("localhost", "username_db_anda", "password_db_anda", "sql_botautoposting_my_id");

$username_aktif = $_SESSION['username'];
$paket = strtolower($_POST['paket'] ?? 'pro'); 

// Tentukan harga dasar
$harga_dasar = ($paket == 'vip') ? 300000 : 150000; // Contoh harga, ubah sesuai aslinya

// Buat 3 digit angka unik acak (111 sampai 999)
$kode_unik = rand(111, 999);
$total_bayar = $harga_dasar + $kode_unik; // Misal: 300124

// Simpan ke database sebagai 'pending'
$sql = "INSERT INTO transaksi (username, paket, nominal, status) VALUES ('$username_aktif', '$paket', '$total_bayar', 'pending')";

if ($conn->query($sql) === TRUE) {
    // Tampilkan halaman QRIS dengan nominal unik
    echo "<h2>Silakan Selesaikan Pembayaran</h2>";
    echo "<h3>Transfer TEPAT SESUAI NOMINAL: <b style='color:red;'>Rp " . number_format($total_bayar, 0, ',', '.') . "</b></h3>";
    echo "<p>PENTING: Jangan bulatkan nominal! Sistem akan mendeteksi otomatis jika nominal transfer sesuai hingga 3 digit terakhir.</p>";
    echo "<img src='url_gambar_qris_anda.jpg' width='300'>";
    echo "<p>Menunggu pembayaran masuk... (Jangan tutup halaman ini sebelum transfer)</p>";
    
    // (Opsional) Anda bisa mempercantik HTML ini sesuai desain modal pop-up Anda
} else {
    echo "Gagal membuat tagihan: " . $conn->error;
}
?>