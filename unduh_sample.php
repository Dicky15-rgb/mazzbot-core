<?php
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=template_mazzbot.csv');

$output = fopen('php://output', 'w');

// Header CSV
fputcsv($output, array('pesan', 'url_gambar', 'jadwal', 'platform', 'target_url'));

// Baris Contoh
fputcsv($output, array(
    'Halo ini contoh postingan bulk 1', 
    'https://mazzdq.xyz/img/promo.jpg', 
    '2026-04-21 10:00:00', 
    'telegram', 
    '-100123456789'
));

fputcsv($output, array(
    'Halo ini contoh postingan bulk 2 tanpa gambar', 
    '', 
    '2026-04-21 11:30:00', 
    'make_com', 
    'https://hook.make.com/xxx'
));

fclose($output);
?>