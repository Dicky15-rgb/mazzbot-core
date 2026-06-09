<?php
session_start();
require_once '../koneksi.php'; 
if(isset($conn)) { $koneksi = $conn; } elseif(isset($db)) { $koneksi = $db; }

// Tarik data Transaksi ASLI DARI DATABASE pg_mutasi
$q_mutasi = mysqli_query($koneksi, "SELECT * FROM pg_mutasi ORDER BY id DESC LIMIT 50");

include 'header.php';
?>

<style>
    .page-title { margin-bottom: 25px; }
    .page-title h1 { font-size: 24px; color: var(--text-dark); margin-bottom: 8px;}
    .page-title p { color: var(--text-muted); font-size: 14px;}

    .filter-bar { display: flex; gap: 15px; margin-bottom: 20px; }
    .form-control { padding: 10px 15px; border: 1px solid var(--border); border-radius: 6px; font-size: 13px; outline: none; background: #fff;}

    .table-card { background: #fff; border: 1px solid var(--border); border-radius: 12px; overflow: hidden; box-shadow: var(--shadow-sm);}
    .table-custom { width: 100%; border-collapse: collapse; text-align: left; }
    .table-custom th { background: #f8fafc; padding: 15px 20px; font-size: 11px; color: var(--text-muted); text-transform: uppercase; border-bottom: 1px solid var(--border); font-weight: 700; letter-spacing: 0.5px;}
    .table-custom td { padding: 15px 20px; border-bottom: 1px solid var(--border); font-size: 13px; vertical-align: top; color: var(--text-dark);}
    .table-custom tr:hover { background: #fdfdfd; }

    .trx-id { font-weight: 700; color: #d97706; background: #fef3c7; padding: 2px 6px; border-radius: 4px; font-size: 12px; display: inline-block; margin-bottom: 3px;}
    .ref-id { color: var(--text-muted); font-size: 11px;}
    
    .c-logo { display: flex; align-items: center; gap: 8px; font-weight: 600; color: var(--text-muted); font-size: 12px;}
    .c-logo img { height: 18px; object-fit: contain; }

    .amt-bayar { font-weight: 700; color: var(--text-dark); margin-bottom: 3px;}
    .amt-terima { color: var(--success-text); font-weight: 600;}

    .cust-info { font-weight: 600; color: var(--text-dark); margin-bottom: 3px; text-transform: uppercase;}
</style>

<div class="page-title">
    <h1>Transaksi</h1>
    <p>Riwayat transaksi pembayaran merchant Anda.</p>
</div>

<div class="filter-bar">
    <input type="text" class="form-control" placeholder="# TRX ID" style="width: 200px;">
    <input type="text" class="form-control" placeholder="REF ID" style="width: 200px;">
    <select class="form-control" style="width: 200px;"><option>Semua Status</option><option>Success</option><option>Unpaid</option></select>
    <button class="btn-primary" style="background: var(--text-dark);"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
    <button class="btn-primary" style="background: #fff; color: var(--text-dark); border: 1px solid var(--border); margin-left: auto;"><i class="fa-solid fa-download"></i> Download Excel</button>
</div>

<div class="table-card">
    <table class="table-custom">
        <thead>
            <tr>
                <th>ID / TRX ID<br><span style="font-weight: 500; font-size: 10px;">Ref ID</span></th>
                <th>Channel</th>
                <th>Jumlah Bayar<br><span style="font-weight: 500; font-size: 10px;">Jumlah Diterima</span></th>
                <th>Biaya Admin</th>
                <th>Customer</th>
                <th>Status</th>
                <th>Waktu</th>
            </tr>
        </thead>
        <tbody>
            <?php if($q_mutasi && mysqli_num_rows($q_mutasi) > 0): while($m = mysqli_fetch_assoc($q_mutasi)): ?>
            <tr>
                <td>
                    <div class="trx-id">#<?= htmlspecialchars($m['reference']) ?></div><br>
                    <div class="ref-id"><?= htmlspecialchars($m['merchant_ref']) ?></div>
                </td>
                <td>
                    <div class="c-logo">
                        <img src="https://ui-avatars.com/api/?name=<?= $m['metode'] ?>&background=fff&color=000" onerror="this.style.display='none'"> 
                        <?= htmlspecialchars($m['metode']) ?>
                    </div>
                </td>
                <td>
                    <div class="amt-bayar">Rp<?= number_format($m['total_bayar'],0,',','.') ?></div>
                    <div class="amt-terima">Rp<?= number_format($m['total_bayar'] - $m['fee'],0,',','.') ?></div>
                </td>
                <td style="color: var(--text-muted);">Rp<?= number_format($m['fee'],0,',','.') ?></td>
                <td>
                    <div class="cust-info"><?= htmlspecialchars($m['username'] ?? 'DQ STORE') ?></div>
                    <div class="ref-id"><?= htmlspecialchars($m['pay_code'] ?? '089660470503') ?></div>
                </td>
                <td>
                    <?php if($m['status'] == 'PAID' || $m['status'] == 'SUCCESS'): ?>
                        <span class="badge badge-success"><i class="fa-solid fa-circle" style="font-size: 6px;"></i> Success</span>
                    <?php else: ?>
                        <span class="badge badge-warning"><i class="fa-solid fa-circle" style="font-size: 6px;"></i> Unpaid</span>
                    <?php endif; ?>
                </td>
                <td style="color: var(--text-muted); font-size: 12px;">
                    <?= date('d M Y H:i:s', strtotime($m['created_at'])) ?>
                </td>
            </tr>
            <?php endwhile; else: ?>
            <tr>
                <td colspan="7" style="text-align: center; padding: 40px; color: var(--text-muted);">Data transaksi tidak ditemukan.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'footer.php'; ?>