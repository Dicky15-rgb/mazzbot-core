<?php
// Pastikan session sudah dimulai di file yang memanggil (atau mulai di sini)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Ambil status maintenance dari database
// ASUMSI: Anda sudah punya koneksi database ($koneksi) sebelumnya
// Sesuaikan "tabel_pengaturan" dan "status_maintenance" dengan database Anda!
$query_setting = mysqli_query($koneksi, "SELECT status_maintenance FROM tabel_pengaturan LIMIT 1");
$setting = mysqli_fetch_assoc($query_setting);

$is_maintenance = ($setting['status_maintenance'] == 'ON'); // Cek apakah ON

// 2. Cek Siapa yang Mengakses
// ASUMSI: Session admin Anda bernama $_SESSION['role'] == 'admin'
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

// 3. Eksekusi Logika Pemblokiran
if ($is_maintenance && !$is_admin) {
    // Jika sedang maintenance DAN yang buka BUKAN admin, arahkan ke halaman perbaikan!
    header("Location: sedang_perbaikan.php");
    exit(); // Wajib ada exit() agar script di bawahnya berhenti dieksekusi
}
?>