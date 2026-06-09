<?php
// ==========================================================
// SCRIPT CEK DAFTAR LAYANAN SMM MEDANPEDIA
// ==========================================================
$api_url = 'https://api.medanpedia.co.id/services'; // Atau coba https://medanpedia.co.id/api/services jika error
$api_id  = '40330';
$api_key = 'ijmpdt-hflwmd-hypzu3-ap6yfq-i1eskd';

$data_post = [
    'api_id'  => $api_id,
    'api_key' => $api_key
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $api_url);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data_post));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0); 
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0); 
$response = curl_exec($ch); 
curl_close($ch);

$hasil_api = json_decode($response, true);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Layanan Pusat</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
</head>
<body class="bg-dark text-white p-4">
    <div class="container-fluid">
        <h2 class="mb-4 text-info fw-bold">Katalog Layanan SMM Pusat</h2>
        
        <?php if(isset($hasil_api['status']) && $hasil_api['status'] == true): ?>
            <div class="table-responsive bg-white rounded p-3 text-dark">
                <table id="tabelLayanan" class="table table-striped table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>ID Layanan</th>
                            <th>Kategori</th>
                            <th>Nama Layanan</th>
                            <th>Harga Modal (/1000)</th>
                            <th>Min Pesan</th>
                            <th>Max Pesan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($hasil_api['data'] as $layanan): ?>
                        <tr>
                            <td class="fw-bold text-danger"><?= $layanan['id'] ?></td>
                            <td><?= $layanan['category'] ?></td>
                            <td><?= $layanan['name'] ?></td>
                            <td class="fw-bold text-success">Rp <?= number_format($layanan['price'], 0, ',', '.') ?></td>
                            <td><?= $layanan['min'] ?></td>
                            <td><?= $layanan['max'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-danger">
                Gagal menarik data dari pusat! Cek kembali API ID dan API Key.
                <br>Respon: <?= json_encode($hasil_api) ?>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            // Mengaktifkan fitur Search biar Abang gampang nyari ID nya
            $('#tabelLayanan').DataTable();
        });
    </script>
</body>
</html>
