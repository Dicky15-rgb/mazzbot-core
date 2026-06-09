<?php
include 'koneksi.php'; 

$pesan_status = "";

if (isset($_POST['jadwalkan_post'])) {
    // Sudah diganti ke $conn semua
    $page_id = mysqli_real_escape_string($conn, $_POST['page_id']);
    $message = mysqli_real_escape_string($conn, $_POST['message']);
    $schedule = $_POST['schedule'];
    
    // Gunakan Token Halaman Meta Anda di sini
    $token = "MASUKKAN_PAGE_ACCESS_TOKEN_ANDA_DI_SINI"; 

    $query = "INSERT INTO fb_posts (page_id, page_token, message, scheduled_at) 
              VALUES ('$page_id', '$token', '$message', '$schedule')";
    
    if (mysqli_query($conn, $query)) {
        $pesan_status = "<div style='color: #2ecc71; padding: 10px; margin-bottom: 10px; border: 1px solid #2ecc71; border-radius: 4px;'>✅ Postingan berhasil dijadwalkan!</div>";
    } else {
        $pesan_status = "<div style='color: #e74c3c; padding: 10px; margin-bottom: 10px; border: 1px solid #e74c3c; border-radius: 4px;'>❌ Gagal menyimpan: " . mysqli_error($conn) . "</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <style>
        .form-container { background: #1a1a1a; padding: 20px; border-radius: 8px; border: 1px solid #333; color: white; font-family: sans-serif; max-width: 600px;}
        .input-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; color: #bbb; font-size: 14px;}
        input, textarea { width: 100%; padding: 10px; background: #262626; border: 1px solid #444; color: white; border-radius: 4px; box-sizing: border-box;}
        button { background: #3498db; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; width: 100%;}
        button:hover { background: #2980b9; }
    </style>
</head>
<body>
    <div class="form-container">
        <h2>📅 Jadwal Postingan Facebook</h2>
        <?php echo $pesan_status; ?>
        
        <form method="POST">
            <div class="input-group">
                <label>ID Halaman Facebook</label>
                <input type="text" name="page_id" placeholder="Contoh: 12127805803055049" required>
            </div>
            
            <div class="input-group">
                <label>Pesan Promosi</label>
                <textarea name="message" rows="5" placeholder="Tulis caption promosi Anda..." required></textarea>
            </div>
            
            <div class="input-group">
                <label>Waktu Tayang</label>
                <input type="datetime-local" name="schedule" required>
            </div>
            
            <button type="submit" name="jadwalkan_post">SIMPAN JADWAL</button>
        </form>
    </div>
</body>
</html>