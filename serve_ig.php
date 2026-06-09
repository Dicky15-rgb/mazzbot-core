<?php
error_reporting(0);
if(isset($_GET['f'])){
    $file = 'uploads/hosting/' . basename($_GET['f']);
    if(file_exists($file)){
        // Menyamar jadi gambar JPG dan ngasih karpet merah ke bot Meta
        header('Content-Type: image/jpeg');
        header('Content-Length: ' . filesize($file));
        header('Access-Control-Allow-Origin: *'); 
        readfile($file);
        exit;
    }
}
http_response_code(404);
echo "Gambar tidak ditemukan.";
?>