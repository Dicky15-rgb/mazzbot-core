<?php
session_start();
require_once '../koneksi.php'; 
if(isset($conn)) { $koneksi = $conn; } elseif(isset($db)) { $koneksi = $db; }

include 'header.php';
?>

<style>
    /* ==========================================
       MAZZPAY DASHBOARD - TOKOPAY STYLE
       ========================================== */
    body {
        background-color: #f8fafc !important; /* Warna dasar abu sangat terang */
    }

    .dashboard-container {
        padding: 25px 30px;
        color: #0f172a;
        font-family: 'Poppins', sans-serif;
    }

    /* HEADER SECTION */
    .dash-header h1 {
        font-family: 'Outfit', sans-serif;
        font-size: 24px;
        font-weight: 700;
        margin-bottom: 4px;
    }
    .dash-header p {
        color: #64748b;
        font-size: 14px;
        margin-bottom: 20px;
    }

    /* ALERT BANNER */
    .alert-banner {
        background-color: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #3b82f6;
        padding: 12px 20px;
        border-radius: 8px;
        font-size: 13px;
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 20px;
    }
    .alert-banner .ms-auto {
        margin-left: auto;
        cursor: pointer;
    }

    /* GRID LAYOUTS */
    .grid-row-3 {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 20px;
        margin-bottom: 20px;
    }
    .grid-row-mid {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 20px;
        margin-bottom: 20px;
    }
    .grid-mid-left {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }
    .grid-mid-inner-2 {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }

    /* CARD STYLING GENERAL */
    .tp-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.02);
        display: flex;
        flex-direction: column;
    }

    /* TOP CARDS SPECIFIC */
    .tp-card-top-flex {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 15px;
    }
    .tp-icon-box {
        width: 40px; height: 40px;
        border-radius: 10px;
        display: flex; align-items: center; justify-content: center;
        font-size: 18px;
    }
    .icon-blue { background: #eff6ff; color: #3b82f6; }
    .icon-orange { background: #fffbeb; color: #f59e0b; }
    .icon-green { background: #f0fdf4; color: #10b981; }

    .tp-btn-dark {
        background: #0f172a;
        color: #fff;
        border: none;
        padding: 6px 15px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 500;
        display: flex; align-items: center; gap: 6px;
        cursor: pointer;
    }
    .tp-btn-outline {
        background: transparent;
        color: #64748b;
        border: 1px solid #cbd5e1;
        padding: 6px 15px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 500;
        display: flex; align-items: center; gap: 6px;
        cursor: pointer;
    }

    .tp-card-label {
        font-size: 11px;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-weight: 600;
        margin-bottom: 5px;
    }
    .tp-card-value {
        font-family: 'Outfit', sans-serif;
        font-size: 28px;
        font-weight: 700;
        color: #0f172a;
    }
    .tp-card-subtext {
        font-size: 12px;
        color: #10b981;
        margin-top: 5px;
    }
    .text-muted { color: #94a3b8 !important; }

    /* NEWS & UPDATES */
    .news-card {
        padding: 0;
        overflow: hidden;
    }
    .news-header {
        padding: 15px 20px;
        font-weight: 700;
        font-size: 14px;
        border-bottom: 1px solid #e2e8f0;
    }
    .news-list {
        height: 250px;
        overflow-y: auto;
        padding: 10px 20px;
    }
    .news-item {
        border-bottom: 1px solid #e2e8f0;
        padding: 12px 0;
    }
    .news-item:last-child { border-bottom: none; }
    .news-badge {
        background: #eff6ff; color: #3b82f6;
        font-size: 10px; padding: 2px 6px; border-radius: 4px;
        float: right; font-weight: 600;
    }
    .news-title {
        font-size: 13px; font-weight: 600; margin-bottom: 5px; color: #1e293b;
        line-height: 1.4;
    }
    .news-meta {
        display: flex; justify-content: space-between;
        font-size: 11px; color: #94a3b8;
    }

    /* CHART CARD */
    .chart-header {
        display: flex; justify-content: space-between; align-items: center;
        padding-bottom: 15px; border-bottom: 1px solid #e2e8f0; margin-bottom: 20px;
    }
    .chart-title { font-weight: 600; font-size: 14px; display: flex; align-items: center; gap: 8px;}
    .chart-date-picker {
        border: 1px solid #cbd5e1;
        padding: 6px 12px;
        border-radius: 6px;
        font-size: 12px;
        color: #64748b;
        display: flex; align-items: center; gap: 8px;
    }

    /* RESPONSIVE */
    @media (max-width: 1024px) {
        .grid-row-3 { grid-template-columns: repeat(2, 1fr); }
        .grid-row-mid { grid-template-columns: 1fr; }
    }
    @media (max-width: 768px) {
        .grid-row-3 { grid-template-columns: 1fr; }
        .grid-mid-inner-2 { grid-template-columns: 1fr; }
    }
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="dashboard-container">
    
    <div class="dash-header">
        <h1>Dashboard</h1>
        <p>Selamat datang kembali di MazzPay.</p>
    </div>

    <div class="alert-banner">
        <i class="fa-regular fa-file-lines"></i>
        Dengan mengakses layanan MazzPay, Anda setuju untuk terikat pada Syarat dan Ketentuan kami.
        <i class="fa-solid fa-arrow-right ms-auto"></i>
    </div>

    <div class="grid-row-3">
        <div class="tp-card">
            <div class="tp-card-top-flex">
                <div class="tp-icon-box icon-blue"><i class="fa-solid fa-wallet"></i></div>
                <button class="tp-btn-dark"><i class="fa-solid fa-money-bill-transfer"></i> Tarik</button>
            </div>
            <div class="tp-card-label">SALDO TERSEDIA</div>
            <div class="tp-card-value">Rp0</div>
        </div>

        <div class="tp-card">
            <div class="tp-card-top-flex">
                <div class="tp-icon-box icon-orange"><i class="fa-solid fa-hourglass-half"></i></div>
            </div>
            <div class="tp-card-label">SALDO KLIRING</div>
            <div class="tp-card-value">Rp0</div>
        </div>

        <div class="tp-card">
            <div class="tp-card-top-flex">
                <div class="tp-icon-box icon-green"><i class="fa-solid fa-gift"></i></div>
                <button class="tp-btn-outline"><i class="fa-solid fa-link"></i> Detail</button>
            </div>
            <div class="tp-card-label">SALDO REFERRAL</div>
            <div class="tp-card-value">Rp0</div>
        </div>
    </div>

    <div class="grid-row-mid">
        <div class="grid-mid-left">
            <div class="grid-mid-inner-2">
                <div class="tp-card">
                    <div class="tp-card-label">TRANSAKSI KEMARIN</div>
                    <div class="tp-card-value">Rp0</div>
                    <div class="tp-card-subtext">0 Transaksi</div>
                </div>
                <div class="tp-card">
                    <div class="tp-card-label">TRANSAKSI HARI INI</div>
                    <div class="tp-card-value">Rp0</div>
                    <div class="tp-card-subtext text-muted">0 Transaksi</div>
                </div>
            </div>
            
            <div class="tp-card" style="position: relative; overflow: hidden;">
                <div class="tp-card-label">TRANSAKSI MEI 2026</div>
                <div class="tp-card-value">Rp0</div>
                <div class="tp-card-subtext">0 Transaksi</div>
                <svg style="position: absolute; right: 20px; bottom: 20px; width: 100px; height: 30px;" viewBox="0 0 100 30">
                    <path d="M0,15 Q25,5 50,15 T100,25" fill="none" stroke="#10b981" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </div>
        </div>

        <div class="tp-card news-card">
            <div class="news-header">News & Updates</div>
            <div class="news-list">
                <div class="news-item">
                    <span class="news-badge">Info</span>
                    <div class="news-title">Informasi Settlement Selama Libur Nasional</div>
                    <div class="news-meta">
                        <span>5 hari yang lalu</span>
                        <span>11 Mei 2026</span>
                    </div>
                </div>
                <div class="news-item">
                    <span class="news-badge">Info</span>
                    <div class="news-title">Pembaruan Sistem API Gateway V2.0</div>
                    <div class="news-meta">
                        <span>18 hari yang lalu</span>
                        <span>28 April 2026</span>
                    </div>
                </div>
                 <div class="news-item">
                    <span class="news-badge">Promo</span>
                    <div class="news-title">Diskon Fee Gateway Spesial Bulan Ini</div>
                    <div class="news-meta">
                        <span>20 hari yang lalu</span>
                        <span>26 April 2026</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="tp-card" style="margin-bottom: 40px;">
        <div class="chart-header">
            <div class="chart-title"><i class="fa-solid fa-chart-line"></i> Statistik Transaksi</div>
            <div class="chart-date-picker">
                <i class="fa-regular fa-calendar"></i> 03/05/2026 - 16/05/2026 <i class="fa-solid fa-xmark" style="margin-left:5px; cursor:pointer;"></i>
            </div>
        </div>
        <div style="height: 300px; width: 100%;">
            <canvas id="txChart"></canvas>
        </div>
    </div>

</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const ctx = document.getElementById('txChart').getContext('2d');
    
    // Membuat efek Gradasi Oranye di bawah garis
    let gradientFill = ctx.createLinearGradient(0, 0, 0, 300);
    gradientFill.addColorStop(0, 'rgba(245, 158, 11, 0.4)'); // Oranye pekat di atas
    gradientFill.addColorStop(1, 'rgba(245, 158, 11, 0.0)'); // Transparan di bawah

    const txChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['03-05', '04-05', '05-05', '06-05', '07-05', '08-05', '09-05', '10-05', '11-05', '12-05', '13-05', '14-05', '15-05', '16-05'],
            datasets: [{
                label: 'Total Nominal',
                data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 60000, 0, 9000, 0], // Data dummy mirip referensi
                borderColor: '#f59e0b', // Warna Garis Oranye
                backgroundColor: gradientFill,
                borderWidth: 2,
                pointRadius: 0, // Sembunyikan titik agar mulus
                pointHoverRadius: 6,
                fill: true,
                tension: 0.4 // Membuat garisnya bergelombang (smooth curve)
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    align: 'end',
                    labels: {
                        usePointStyle: true,
                        boxWidth: 8,
                        font: { family: 'Poppins', size: 12 }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: '#f1f5f9', drawBorder: false },
                    ticks: {
                        callback: function(value) {
                            return value.toLocaleString('id-ID'); // Format angka ribuan
                        },
                        font: { family: 'Poppins', size: 11 },
                        color: '#94a3b8'
                    }
                },
                x: {
                    grid: { display: false, drawBorder: false },
                    ticks: {
                        font: { family: 'Poppins', size: 11 },
                        color: '#94a3b8'
                    }
                }
            }
        }
    });
});
</script>

<?php include 'footer.php'; ?>