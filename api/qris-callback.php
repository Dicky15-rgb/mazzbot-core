<?php
$conn = new mysqli("localhost", "sql_botautoposting_my_id", "917959c44275a8", "sql_botautoposting_my_id");

$json_data = file_get_contents('php://input');
$data = json_decode($json_data, true);

if (isset($data['nominal'])) {
    $nominal = $data['nominal']; // Angka dari MacroDroid (misal: 300124)

    // Cari tagihan pending dengan nominal tersebut
    $sql = "SELECT id, username, paket FROM transaksi WHERE nominal = '$nominal' AND status = 'pending' LIMIT 1";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $trx_id = $row['id'];
        $uname = $row['username'];
        $pkt = strtolower($row['paket']);

        // 1. Ubah status transaksi jadi sukses
        $conn->query("UPDATE transaksi SET status = 'success' WHERE id = '$trx_id'");

        // 2. OTOMATIS UPDATE LEVEL DI TABEL PENGGUNA (Menggantikan fungsi approve_manual.php)
        $update_level = "UPDATE pengguna SET level = '$pkt' WHERE username = '$uname'";
        if ($conn->query($update_level) === TRUE) {
            
            // ==========================================
            // DI SINI TEMPAT API BAILEYS ANDA NANTI
            // Contoh format tembakan cURL ke Baileys lokal:
            // file_get_contents("http://127.0.0.1:3000/send?number=628xxx&message=Akun+$uname+berhasil+diupgrade");
            // ==========================================

            echo json_encode(["status" => "sukses"]);
        }
    } else {
        echo json_encode(["status" => "gagal", "pesan" => "Nominal tidak ditemukan"]);
    }
}
$conn->close();
?>