<?php
session_start();
require 'koneksi.php'; 

if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }

$api_ready = true; // Anggap terkoneksi untuk melihat UI
include 'header.php'; 
include 'sidebar.php'; 
?>

<style>
    .neon-border-1 { border: 2px solid #EE4D2D; border-radius: 15px; padding: 25px; background: transparent; }
    .stat-card-ig { background-color: #13151a; border: 1px solid #2d323b; border-radius: 12px; padding: 20px; border-left: 4px solid #EE4D2D; }
    .icon-circle-shopee { width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; background: rgba(238, 77, 45, 0.1); color: #EE4D2D; }
</style>

<div class="main-wrapper">
    <div class="mb-4">
        <h3 class="fw-bold text-white mb-1"><i class="fa-solid fa-chart-line me-2" style="color: #EE4D2D;"></i> Analitik Shopee CPAS</h3>
        <p class="text-dim small">Pantau metrik penjualan dan Return On Ad Spend (ROAS) Anda secara real-time.</p>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="stat-card-ig">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <p class="text-secondary small fw-bold mb-0 text-uppercase">Dilihat</p>
                    <div class="icon-circle-shopee"><i class="fa-solid fa-eye"></i></div>
                </div>
                <h3 class="text-white fw-bold mb-0">0</h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card-ig">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <p class="text-secondary small fw-bold mb-0 text-uppercase">Jumlah Klik</p>
                    <div class="icon-circle-shopee"><i class="fa-solid fa-hand-pointer"></i></div>
                </div>
                <h3 class="text-white fw-bold mb-0">0</h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card-ig">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <p class="text-secondary small fw-bold mb-0 text-uppercase">Pesanan Masuk</p>
                    <div class="icon-circle-shopee"><i class="fa-solid fa-box-open"></i></div>
                </div>
                <h3 class="text-white fw-bold mb-0">0</h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card-ig">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <p class="text-secondary small fw-bold mb-0 text-uppercase">ROAS</p>
                    <div class="icon-circle-shopee"><i class="fa-solid fa-scale-balanced"></i></div>
                </div>
                <h3 class="text-white fw-bold mb-0">0.00x</h3>
            </div>
        </div>
    </div>

    <div class="neon-border-1">
        <h6 class="fw-bold text-white mb-4"><i class="fa-solid fa-list-check me-2" style="color: #EE4D2D;"></i> Performa Iklan Produk</h6>
        <table class="table table-dark table-hover mb-0" style="background: transparent;">
            <thead style="border-bottom: 1px solid #2d323b;">
                <tr>
                    <th class="text-secondary small text-uppercase">Nama Iklan</th>
                    <th class="text-secondary small text-uppercase">Status</th>
                    <th class="text-secondary small text-uppercase text-end">Pesanan</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td colspan="3" class="text-center py-4 text-secondary">Belum ada data iklan.</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<?php include 'footer.php'; ?>