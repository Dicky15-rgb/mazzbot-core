<?php 
session_start();
require 'koneksi.php';

$role_user = $_SESSION['role'] ?? '';
$level_user = $_SESSION['level'] ?? '';
$username_aktif = $_SESSION['username'] ?? ''; 

if (!isset($_SESSION['log_masuk']) || ($role_user != 'admin' && $level_user != 'pro')) {
    header("Location: harga.php"); 
    exit;
}

include 'header.php'; 
include 'sidebar.php'; 

$pesan_status = '';
$err_make = ''; $err_zapier = ''; $err_custom = '';
$tab_aktif = 'make'; // Tab default yang terbuka

// ==========================================
// PROSES SIMPAN URL WEBHOOK UTAMA
// ==========================================
if (isset($_POST['simpan_webhook'])) {
    $layanan = $conn->real_escape_string($_POST['layanan']);
    $url = trim($conn->real_escape_string($_POST['webhook_url']));
    
    // Pertahankan tab yang sedang dibuka saat di-refresh
    if($layanan == 'zapier') $tab_aktif = 'zapier';
    if($layanan == 'custom_api') $tab_aktif = 'custom';

    if (empty($url)) {
        $conn->query("DELETE FROM pengaturan_sistem WHERE nama_layanan = '$layanan' AND pemilik = '$username_aktif'");
        $pesan_status = "<div class='alert alert-warning mb-4 fw-bold shadow-sm'><i class='fa-solid fa-trash me-2'></i> Koneksi platform berhasil dihapus.</div>";
    } elseif (filter_var($url, FILTER_VALIDATE_URL) === false) {
        $pesan_status = "<div class='alert alert-danger mb-4 fw-bold shadow-sm'><i class='fa-solid fa-xmark me-2'></i> Format URL salah! Pastikan diawali dengan http:// atau https://</div>";
    } else {
        // Auto-Ping Webhook
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5); 
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(["pesan" => "Test koneksi dari MazzBot"]));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        $resp = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code >= 200 && $code < 300) {
            $cek = $conn->query("SELECT * FROM pengaturan_sistem WHERE nama_layanan = '$layanan' AND pemilik = '$username_aktif'");
            if ($cek->num_rows > 0) {
                $conn->query("UPDATE pengaturan_sistem SET webhook_url = '$url' WHERE nama_layanan = '$layanan' AND pemilik = '$username_aktif'");
            } else {
                $conn->query("INSERT INTO pengaturan_sistem (nama_layanan, webhook_url, pemilik) VALUES ('$layanan', '$url', '$username_aktif')");
            }
            $pesan_status = "<div class='alert alert-success mb-4 fw-bold shadow-sm'><i class='fa-solid fa-check me-2'></i> Koneksi API Sukses Disimpan & Terhubung!</div>";
        } else {
            $err_msg = "HTTP CODE: $code. RESPONS: " . htmlspecialchars($resp);
            if($layanan == 'make_com') $err_make = $err_msg;
            if($layanan == 'zapier') $err_zapier = $err_msg;
            if($layanan == 'custom_api') $err_custom = $err_msg;
        }
    }
}

// AMBIL DATA URL DARI DATABASE
$wh_make = ''; $wh_zap = ''; $wh_cus = '';
$q_webhook = $conn->query("SELECT nama_layanan, webhook_url FROM pengaturan_sistem WHERE pemilik = '$username_aktif'");
if($q_webhook) {
    while($w = $q_webhook->fetch_assoc()) {
        if($w['nama_layanan'] == 'make_com') $wh_make = $w['webhook_url'];
        if($w['nama_layanan'] == 'zapier') $wh_zap = $w['webhook_url'];
        if($w['nama_layanan'] == 'custom_api') $wh_cus = $w['webhook_url'];
    }
}
?>

<style>
    .nav-pills .nav-link {
        color: #94a3b8;
        background: rgba(255,255,255,0.03);
        border: 1px solid rgba(255,255,255,0.05);
        border-radius: 12px;
        padding: 12px 25px;
        font-weight: 700;
        letter-spacing: 0.5px;
        transition: 0.3s;
    }
    .nav-pills .nav-link:hover {
        background: rgba(255,255,255,0.1);
        color: #fff;
    }
    .nav-pills .nav-link.active {
        background: linear-gradient(135deg, #00E5FF 0%, #0077ff 100%);
        color: #fff;
        border-color: transparent;
        box-shadow: 0 5px 15px rgba(0, 229, 255, 0.3);
    }
    .tab-content .custom-card {
        border-top-left-radius: 0; 
    }
    .guide-box { background: rgba(0, 229, 255, 0.05); border: 1px solid rgba(0, 229, 255, 0.2); border-radius: 12px; }
    
    /* Style untuk Accordion Tutorial */
    .accordion-button { font-weight: 600; letter-spacing: 0.3px; }
    .accordion-button:not(.collapsed) { background-color: rgba(0, 229, 255, 0.05); color: #00E5FF; box-shadow: none; }
    .accordion-button::after { filter: invert(1) grayscale(100%) brightness(200%); }
    .accordion-item { border-color: rgba(255,255,255,0.1) !important; }
</style>

<div class="main-wrapper">
    <div class="mb-4">
        <h3 class="fw-bold text-white mb-1">Integrasi Webhooks</h3>
        <p class="text-dim small">Pilih platform penghubung yang ingin Anda gunakan.</p>
    </div>

    <?= $pesan_status ?>

    <ul class="nav nav-pills mb-4" id="webhookTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= ($tab_aktif == 'make') ? 'active' : '' ?> me-2" id="make-tab" data-bs-toggle="pill" data-bs-target="#make" type="button" role="tab">
                <i class="fa-solid fa-share-nodes me-2"></i>Make.com
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= ($tab_aktif == 'zapier') ? 'active' : '' ?> me-2" id="zapier-tab" data-bs-toggle="pill" data-bs-target="#zapier" type="button" role="tab">
                <i class="fa-solid fa-bolt me-2"></i>Zapier
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= ($tab_aktif == 'custom') ? 'active' : '' ?>" id="custom-tab" data-bs-toggle="pill" data-bs-target="#custom" type="button" role="tab">
                <i class="fa-solid fa-layer-group me-2"></i>Custom API
            </button>
        </li>
    </ul>

    <div class="tab-content" id="webhookTabsContent">
        
        <div class="tab-pane fade <?= ($tab_aktif == 'make') ? 'show active' : '' ?>" id="make" role="tabpanel">
            
            <div class="row align-items-stretch">
                <div class="col-lg-6 mb-4">
                    <div class="custom-card border-info h-100">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div class="d-flex align-items-center">
                                <div style="width: 50px; height: 50px; border-radius: 12px; background: rgba(0, 229, 255, 0.1); display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                                    <i class="fa-solid fa-share-nodes fa-2x text-cyan"></i>
                                </div>
                                <div>
                                    <h5 class="fw-bold text-white mb-1">Make.com</h5>
                                    <p class="text-dim small mb-0">Hubungkan ke platform sosial media.</p>
                                </div>
                            </div>
                            <?php 
                                if($err_make != '') echo '<span class="badge bg-danger px-3 py-2">Gagal</span>';
                                elseif($wh_make != '') echo '<span class="badge bg-success px-3 py-2"><i class="fa-solid fa-check me-1"></i> Terhubung</span>';
                                else echo '<span class="badge bg-secondary px-3 py-2">Belum Terhubung</span>';
                            ?>
                        </div>

                        <?php if($err_make != ''): ?>
                            <div class="alert alert-danger p-3 small mb-4" style="background: rgba(239, 68, 68, 0.1); border: 1px dashed #ef4444; color: #fca5a5; word-break: break-all;"><i class="fa-solid fa-triangle-exclamation me-2"></i> <?= $err_make ?></div>
                        <?php endif; ?>

                        <div class="guide-box p-3 mb-4">
                            <h6 class="fw-bold" style="color: #00E5FF;"><i class="fa-solid fa-circle-info me-2"></i>Panduan Penggunaan Template</h6>
                            <ol class="text-dim small mb-0 ps-3">
                                <li>Simpan template Automasi kami melalui link ini: <a href="https://eu1.make.com/public/shared-scenario/1t51VRWCdec/integration-webhooks"  return false;" class="text-white fw-bold text-decoration-underline" target="_blank">Template Pro/VIP</a>.</li>
                                <li>Di Make.com, klik modul Webhook (petir merah), lalu salin URL Webhook-nya.</li>
                                <li>Tempel URL tersebut pada form di bawah, lalu klik <b>Simpan & Hubungkan</b>.</li>
                                <li>Pastikan ID tujuan (Page/Akun) di setting Make.com Anda sudah benar sesuai tutorial di sebelah kanan.</li>
                            </ol>
                        </div>

                        <form action="" method="POST">
                            <input type="hidden" name="layanan" value="make_com">
                            <div class="mb-3">
                                <label class="form-label text-dim fw-bold small">WEBHOOK URL</label>
                                <input type="text" name="webhook_url" class="form-control p-3" placeholder="https://hook.make.com/..." value="<?= htmlspecialchars($wh_make) ?>">
                            </div>
                            <button type="submit" name="simpan_webhook" class="btn w-100 fw-bold" style="background: rgba(0, 229, 255, 0.1); color: #00E5FF; border: 1px solid rgba(0, 229, 255, 0.3); padding: 12px;">
                                <i class="fa-solid fa-plug me-2"></i> SIMPAN & HUBUNGKAN
                            </button>
                        </form>
                    </div>
                </div>

                <div class="col-lg-6 mb-4">
                    <div class="custom-card border-secondary h-100" style="background: rgba(255,255,255,0.02);">
                        <div class="mb-4">
                            <h5 class="fw-bold text-white mb-1"><i class="fa-solid fa-book-open text-cyan me-2"></i>Cara Menemukan ID Target</h5>
                            <p class="text-dim small mb-0">Panduan mencari ID/Username untuk dihubungkan ke Make.com.</p>
                        </div>
                        
                        <div class="accordion accordion-flush mt-3" id="accordionTutorial">
                            
                            <div class="accordion-item bg-transparent border-bottom">
                                <h2 class="accordion-header" id="headingFb">
                                    <button class="accordion-button collapsed bg-transparent text-white shadow-none px-2" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFb">
                                        <i class="fa-brands fa-facebook text-primary me-3 fa-lg"></i> ID Halaman Facebook (Page ID)
                                    </button>
                                </h2>
                                <div id="collapseFb" class="accordion-collapse collapse" data-bs-parent="#accordionTutorial">
                                    <div class="accordion-body text-dim small p-3" style="background: rgba(0,0,0,0.2); border-radius: 8px;">
                                        <ol class="mb-0 ps-3">
                                            <li class="mb-1">Buka Facebook dan masuk ke Halaman (Page) Anda.</li>
                                            <li class="mb-1">Klik menu <b>Tentang (About)</b>.</li>
                                            <li class="mb-1">Pilih tab <b>Transparansi Halaman (Page Transparency)</b>.</li>
                                            <li class="mb-1">Gulir ke bawah, Anda akan melihat <b>ID Halaman</b> yang berisi deretan angka.</li>
                                            <li>Gunakan deretan angka tersebut di modul Facebook Pages Make.com Anda.</li>
                                        </ol>
                                        <div class="mt-2 text-warning" style="font-size: 11px;"><i class="fa-solid fa-lightbulb me-1"></i> Tips: Anda juga bisa menggunakan website seperti <i>findmyfbid.in</i> dengan memasukkan URL Facebook Page Anda.</div>
                                    </div>
                                </div>
                            </div>

                            <div class="accordion-item bg-transparent border-bottom">
                                <h2 class="accordion-header" id="headingIg">
                                    <button class="accordion-button collapsed bg-transparent text-white shadow-none px-2" type="button" data-bs-toggle="collapse" data-bs-target="#collapseIg">
                                        <i class="fa-brands fa-instagram text-danger me-3 fa-lg"></i> Username Instagram
                                    </button>
                                </h2>
                                <div id="collapseIg" class="accordion-collapse collapse" data-bs-parent="#accordionTutorial">
                                    <div class="accordion-body text-dim small p-3" style="background: rgba(0,0,0,0.2); border-radius: 8px;">
                                        <p class="mb-2">Untuk Instagram, Make.com umumnya hanya membutuhkan koneksi otorisasi akun biasa atau ID Username Anda.</p>
                                        <ol class="mb-0 ps-3">
                                            <li class="mb-1">Pastikan akun Instagram Anda sudah berstatus <b>Akun Bisnis / Kreator</b>.</li>
                                            <li class="mb-1">Pastikan akun IG tersebut sudah tertaut ke sebuah Halaman Facebook.</li>
                                            <li>Username yang Anda gunakan adalah teks setelah logo @ (contoh: <i>@mazzdq</i>).</li>
                                        </ol>
                                    </div>
                                </div>
                            </div>

                            <div class="accordion-item bg-transparent border-bottom">
                                <h2 class="accordion-header" id="headingX">
                                    <button class="accordion-button collapsed bg-transparent text-white shadow-none px-2" type="button" data-bs-toggle="collapse" data-bs-target="#collapseX">
                                        <i class="fa-brands fa-x-twitter text-white me-3 fa-lg"></i> Akun X (Twitter) & Lainnya
                                    </button>
                                </h2>
                                <div id="collapseX" class="accordion-collapse collapse" data-bs-parent="#accordionTutorial">
                                    <div class="accordion-body text-dim small p-3" style="background: rgba(0,0,0,0.2); border-radius: 8px;">
                                        Untuk platform lain seperti X, LinkedIn, atau Telegram:
                                        <ul class="mb-0 mt-2 ps-3">
                                            <li class="mb-1">Gunakan Username (Handle) akun Anda.</li>
                                            <li>Pada Make.com, Anda biasanya hanya perlu melakukan klik <b>Add Connection</b> dan login ke platform tersebut tanpa perlu memasukkan ID angka secara manual.</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                        </div>
                        </div>
                </div>
            </div>

        </div>

        <div class="tab-pane fade <?= ($tab_aktif == 'zapier') ? 'show active' : '' ?>" id="zapier" role="tabpanel">
            <div class="custom-card border-warning" style="max-width: 800px;">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="d-flex align-items-center">
                        <div style="width: 50px; height: 50px; border-radius: 12px; background: rgba(245, 158, 11, 0.1); display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                            <i class="fa-solid fa-bolt fa-2x text-warning"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold text-white mb-1">Zapier Webhooks</h5>
                            <p class="text-dim small mb-0">Alternatif integrasi untuk workflow bisnis Anda.</p>
                        </div>
                    </div>
                </div>
                <form action="" method="POST">
                    <input type="hidden" name="layanan" value="zapier">
                    <div class="mb-3">
                        <label class="form-label text-dim fw-bold small">CATCH HOOK URL</label>
                        <input type="text" name="webhook_url" class="form-control p-3" placeholder="https://hooks.zapier.com/hooks/catch/..." value="<?= htmlspecialchars($wh_zap) ?>">
                    </div>
                    <button type="submit" name="simpan_webhook" class="btn w-100 fw-bold" style="background: rgba(245, 158, 11, 0.1); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.3); padding: 12px;">
                        <i class="fa-solid fa-plug me-2"></i> SIMPAN & HUBUNGKAN
                    </button>
                </form>
            </div>
        </div>

        <div class="tab-pane fade <?= ($tab_aktif == 'custom') ? 'show active' : '' ?>" id="custom" role="tabpanel">
            <div class="custom-card border-success" style="max-width: 800px;">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="d-flex align-items-center">
                        <div style="width: 50px; height: 50px; border-radius: 12px; background: rgba(16, 185, 129, 0.1); display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                            <i class="fa-solid fa-layer-group fa-2x text-success"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold text-white mb-1">Custom API (Buffer / Hootsuite)</h5>
                            <p class="text-dim small mb-0">Tembak langsung ke Endpoint server Anda (JSON Format).</p>
                        </div>
                    </div>
                </div>
                <form action="" method="POST">
                    <input type="hidden" name="layanan" value="custom_api">
                    <div class="mb-3">
                        <label class="form-label text-dim fw-bold small">ENDPOINT URL</label>
                        <input type="text" name="webhook_url" class="form-control p-3" placeholder="https://api.domain-kamu.com/v1/..." value="<?= htmlspecialchars($wh_cus) ?>">
                    </div>
                    <button type="submit" name="simpan_webhook" class="btn w-100 fw-bold" style="background: rgba(16, 185, 129, 0.1); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.3); padding: 12px;">
                        <i class="fa-solid fa-floppy-disk me-2"></i> SIMPAN API
                    </button>
                </form>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<?php include 'footer.php'; ?>