<?php
session_start();
require_once '../koneksi.php'; 
if(isset($conn)) { $koneksi = $conn; } elseif(isset($db)) { $koneksi = $db; }

if(isset($_POST['simpan_channel'])) {
    $kode = mysqli_real_escape_string($koneksi, strtoupper($_POST['kode']));
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $kategori = mysqli_real_escape_string($koneksi, $_POST['kategori']);
    $fee = (int)$_POST['fee'];
    $tipe_fee = mysqli_real_escape_string($koneksi, $_POST['tipe_fee']);
    $min_trx = (int)$_POST['min_trx'];
    $max_trx = (int)$_POST['max_trx'];
    $settlement = mysqli_real_escape_string($koneksi, $_POST['settlement']);
    $status = mysqli_real_escape_string($koneksi, $_POST['status']);
    
    $gambar = trim($_POST['gambar']);
    if(empty($gambar)) { $gambar = 'https://ui-avatars.com/api/?name='.$kode.'&background=0061ff&color=fff'; }

    if(!empty($_POST['id_edit'])) {
        $id_edit = (int)$_POST['id_edit'];
        $query = "UPDATE pg_channel SET kode='$kode', nama='$nama', kategori='$kategori', fee='$fee', tipe_fee='$tipe_fee', min_trx='$min_trx', max_trx='$max_trx', settlement='$settlement', gambar='$gambar', status='$status' WHERE id=$id_edit";
    } else {
        $query = "INSERT INTO pg_channel (kode, nama, kategori, fee, tipe_fee, min_trx, max_trx, settlement, gambar, status) VALUES ('$kode', '$nama', '$kategori', '$fee', '$tipe_fee', '$min_trx', '$max_trx', '$settlement', '$gambar', '$status')";
    }
    mysqli_query($koneksi, $query);
    header("Location: channel.php"); exit;
}

if(isset($_GET['hapus'])) {
    $id_hapus = (int)$_GET['hapus'];
    mysqli_query($koneksi, "DELETE FROM pg_channel WHERE id=$id_hapus");
    header("Location: channel.php"); exit;
}

$q_channel = mysqli_query($koneksi, "SELECT * FROM pg_channel ORDER BY kategori ASC, nama ASC");
$channels_by_category = [];
while($row = mysqli_fetch_assoc($q_channel)) {
    $channels_by_category[$row['kategori']][] = $row;
}

include 'header.php';
?>

<style>
    .page-title { margin-bottom: 25px; }
    .page-title h1 { font-size: 24px; color: var(--text-dark); margin-bottom: 8px;}
    .page-title p { color: var(--text-muted); font-size: 14px;}

    .filter-tabs { display: flex; gap: 20px; border-bottom: 1px solid var(--border); margin-bottom: 30px; }
    .f-tab { padding: 10px 5px; color: var(--text-muted); font-size: 14px; font-weight: 500; cursor: pointer; border-bottom: 2px solid transparent;}
    .f-tab.active { color: var(--primary); border-bottom-color: var(--primary); font-weight: 600;}

    .cat-header { display: flex; align-items: center; gap: 10px; margin-bottom: 20px; font-size: 16px; font-weight: 700; color: var(--text-dark); border-left: 3px solid var(--primary); padding-left: 10px; }
    .cat-count { font-size: 12px; color: var(--text-muted); font-weight: 500; }

    .channel-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(330px, 1fr)); gap: 20px; margin-bottom: 40px;}
    
    .tkp-card { background: #fff; border: 1px solid var(--border); border-radius: 12px; box-shadow: var(--shadow-sm); position: relative; overflow: hidden; display: flex; flex-direction: column;}
    .tkp-card-inner { padding: 20px; flex: 1;}
    
    .tkp-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;}
    .tkp-logo-wrap { display: flex; gap: 12px; align-items: center; }
    .tkp-logo { width: 50px; height: 50px; border-radius: 8px; border: 1px solid var(--border); padding: 5px; object-fit: contain; }
    .tkp-name { font-size: 14px; color: var(--text-dark); font-weight: 700; margin-bottom: 2px; display: flex; align-items: center; gap: 5px;}
    .tkp-code { font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 500;}

    /* Toggle Switch Asli */
    .tkp-switch { width: 40px; height: 20px; background: #cbd5e1; border-radius: 20px; position: relative; transition: 0.3s; }
    .tkp-switch.active { background: #10b981; }
    .tkp-switch::after { content: ''; position: absolute; top: 2px; left: 2px; width: 16px; height: 16px; background: #fff; border-radius: 50%; transition: 0.3s; }
    .tkp-switch.active::after { transform: translateX(20px); }

    .tkp-fee-switch { display: flex; border: 1px solid var(--border); border-radius: 6px; overflow: hidden; margin-bottom: 20px;}
    .fee-btn { flex: 1; text-align: center; padding: 6px; font-size: 11px; font-weight: 600; color: var(--text-muted); background: #f8fafc;}
    .fee-btn.active { background: #fff; color: var(--text-dark); border-bottom: 2px solid var(--primary); }

    .tkp-bot { background: #f8fafc; padding: 15px 20px; border-top: 1px solid var(--border); margin-top: auto;}
    .bot-row { display: flex; align-items: center; gap: 8px; font-size: 11px; color: var(--text-muted); margin-bottom: 8px; font-weight: 500;}
    .bot-row:last-child { margin-bottom: 0; }
    .bot-row i { color: #94a3b8; width: 14px; text-align: center;}

    .tkp-actions { position: absolute; top: 20px; right: 70px; display: flex; gap: 5px; opacity: 0; transition: 0.3s;}
    .tkp-card:hover .tkp-actions { opacity: 1; }
    .btn-act { width: 28px; height: 28px; border-radius: 6px; background: #fff; border: 1px solid var(--border); display: flex; align-items: center; justify-content: center; cursor: pointer; color: var(--text-muted); font-size: 12px; transition: 0.2s; text-decoration: none;}
    .btn-act:hover { color: var(--primary); border-color: var(--primary); }
    .btn-act.del:hover { color: var(--danger); border-color: var(--danger); }

    /* MODAL */
    .modal { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.6); z-index: 999; display: none; align-items: center; justify-content: center;}
    .modal-content { background: #fff; width: 550px; border-radius: 12px; padding: 25px; max-height: 90vh; overflow-y: auto;}
    .form-group { margin-bottom: 15px;}
    .form-group label { display: block; font-size: 12px; font-weight: 600; margin-bottom: 5px; color: var(--text-dark);}
    .form-control { width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 6px; font-size: 13px; outline: none;}
    .form-control:focus { border-color: var(--primary); }
</style>

<div class="page-title">
    <h1>Metode Pembayaran</h1>
    <p>Kelola channel pembayaran yang tersedia untuk merchant Anda.</p>
</div>

<div class="filter-tabs">
    <div class="f-tab active"><i class="fa-solid fa-list"></i> Semua</div>
    <div class="f-tab"><i class="fa-regular fa-circle-check"></i> Aktif</div>
    <div class="f-tab"><i class="fa-regular fa-circle-xmark"></i> Nonaktif</div>
    <button class="btn-primary" style="margin-left: auto;" onclick="bukaModal('tambah')"><i class="fa-solid fa-plus"></i> Tambah Channel</button>
</div>

<?php if(empty($channels_by_category)): ?>
    <div style="text-align: center; padding: 50px; background: #fff; border-radius: 12px; border: 1px dashed var(--border);">
        <p style="color: var(--text-muted);">Belum ada metode pembayaran.</p>
    </div>
<?php else: foreach($channels_by_category as $kategori => $channels): ?>
    <div class="category-section">
        <div class="cat-header">
            <?= htmlspecialchars($kategori) ?> 
            <span class="cat-count"><?= count($channels) ?> channel</span>
        </div>
        
        <div class="channel-grid">
            <?php foreach($channels as $row): ?>
            <div class="tkp-card">
                <div class="tkp-card-inner">
                    <div class="tkp-top">
                        <div class="tkp-logo-wrap">
                            <img src="<?= htmlspecialchars($row['gambar']) ?>" class="tkp-logo" onerror="this.src='https://ui-avatars.com/api/?name=<?= $row['kode'] ?>&background=0061ff&color=fff';">
                            <div>
                                <div class="tkp-name"><?= htmlspecialchars($row['nama']) ?> <i class="fa-solid fa-circle-info" style="color: #cbd5e1; font-size: 12px;"></i></div>
                                <div class="tkp-code"><?= htmlspecialchars($row['kode']) ?></div>
                            </div>
                        </div>
                        <div class="tkp-switch <?= $row['status'] == 'AKTIF' ? 'active' : '' ?>"></div>
                    </div>

                    <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 5px;">Biaya admin</div>
                    <div class="tkp-fee-switch">
                        <div class="fee-btn <?= $row['tipe_fee'] == 'anda' ? 'active' : '' ?>"><i class="fa-solid fa-store"></i> Anda</div>
                        <div class="fee-btn <?= $row['tipe_fee'] == 'pembeli' ? 'active' : '' ?>"><i class="fa-regular fa-user"></i> Pembeli</div>
                    </div>

                    <div class="tkp-actions">
                        <button class="btn-act" onclick="bukaModal('edit', <?= htmlspecialchars(json_encode($row)) ?>)"><i class="fa-solid fa-pen"></i></button>
                        <a href="?hapus=<?= $row['id'] ?>" class="btn-act del" onclick="return confirm('Hapus?');"><i class="fa-solid fa-trash"></i></a>
                    </div>
                </div>

                <div class="tkp-bot">
                    <div class="bot-row"><i class="fa-solid fa-receipt"></i> Biaya Admin Rp <?= number_format($row['fee'],0,',','.') ?></div>
                    <div class="bot-row"><i class="fa-regular fa-clock"></i> Settlement <?= htmlspecialchars($row['settlement']) ?></div>
                    <div class="bot-row"><i class="fa-solid fa-arrow-down-up-across-line"></i> Min Rp<?= number_format($row['min_trx'],0,',','.') ?> — Max Rp<?= number_format($row['max_trx'],0,',','.') ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endforeach; endif; ?>

<div class="modal" id="modalForm">
    <div class="modal-content">
        <h2 class="modal-title" id="modalTitle">Tambah Channel</h2>
        <form action="" method="POST">
            <input type="hidden" name="id_edit" id="inputIdEdit">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="form-group"><label>KODE API TOKOPAY</label><input type="text" name="kode" id="inputKode" class="form-control" required></div>
                <div class="form-group"><label>Nama Tampilan</label><input type="text" name="nama" id="inputNama" class="form-control" required></div>
                <div class="form-group"><label>Kategori Grup (Cth: Virtual Account, E-Wallet)</label><input type="text" name="kategori" id="inputKategori" class="form-control" required value="E-Wallet"></div>
                <div class="form-group"><label>URL Logo (Opsional)</label><input type="text" name="gambar" id="inputGambar" class="form-control"></div>
                <div class="form-group"><label>Fee Admin (Rp)</label><input type="number" name="fee" id="inputFee" class="form-control" required value="0"></div>
                <div class="form-group">
                    <label>Tanggungan Fee</label>
                    <select name="tipe_fee" id="inputTipeFee" class="form-control">
                        <option value="pembeli">Ditanggung Pembeli</option>
                        <option value="anda">Dipotong dari Saldo Anda</option>
                    </select>
                </div>
                <div class="form-group"><label>Minimal Transaksi (Rp)</label><input type="number" name="min_trx" id="inputMin" class="form-control" required value="1000"></div>
                <div class="form-group"><label>Maksimal Transaksi (Rp)</label><input type="number" name="max_trx" id="inputMax" class="form-control" required value="10000000"></div>
            </div>
            <div class="form-group"><label>Waktu Settlement (Pencairan)</label><input type="text" name="settlement" id="inputSettlement" class="form-control" required value="H+0 (Realtime)"></div>
            <div class="form-group">
                <label>Status Tampil di Web</label>
                <select name="status" id="inputStatus" class="form-control"><option value="AKTIF">AKTIF</option><option value="TIDAK AKTIF">TIDAK AKTIF</option></select>
            </div>
            <div style="display: flex; gap: 10px; margin-top: 20px;">
                <button type="button" class="btn-primary" style="background: #e2e8f0; color: #475569;" onclick="document.getElementById('modalForm').style.display='none'">Batal</button>
                <button type="submit" name="simpan_channel" class="btn-primary" style="flex: 1; justify-content: center;">Simpan Data</button>
            </div>
        </form>
    </div>
</div>

<script>
    function bukaModal(mode, data = null) {
        document.getElementById('modalForm').style.display = 'flex';
        if(mode === 'edit' && data) {
            document.getElementById('modalTitle').innerText = 'Edit Channel';
            document.getElementById('inputIdEdit').value = data.id;
            document.getElementById('inputKode').value = data.kode;
            document.getElementById('inputNama').value = data.nama;
            document.getElementById('inputKategori').value = data.kategori;
            document.getElementById('inputFee').value = data.fee;
            document.getElementById('inputTipeFee').value = data.tipe_fee;
            document.getElementById('inputMin').value = data.min_trx;
            document.getElementById('inputMax').value = data.max_trx;
            document.getElementById('inputSettlement').value = data.settlement;
            document.getElementById('inputGambar').value = data.gambar;
            document.getElementById('inputStatus').value = data.status;
        } else {
            document.getElementById('modalTitle').innerText = 'Tambah Channel Baru';
            document.getElementById('inputIdEdit').value = '';
            document.getElementById('inputTipeFee').value = 'pembeli';
            document.getElementById('inputMin').value = '1000';
            document.getElementById('inputMax').value = '10000000';
            document.getElementById('inputSettlement').value = 'H+0 (Realtime)';
        }
    }
</script>

<?php include 'footer.php'; ?>