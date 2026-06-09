<?php 
session_start();
require 'koneksi.php';

if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }

include 'header.php'; 
include 'sidebar.php'; 

$username_aktif = $_SESSION['username'];
$pesan_status = '';
$link_hasil = '';
$tab_aktif = 'umum'; // Default tab yang terbuka

// =========================================================================
// LOGIKA AUTO-COMPRESS & UPLOAD (DUAL MODE: GAMBAR UMUM & VIDEO)
// =========================================================================
if (isset($_POST['proses_upload_umum']) || isset($_POST['proses_upload_video'])) {
    
    $is_video = isset($_POST['proses_upload_video']);
    $tab_aktif = $is_video ? 'video' : 'umum';

    $file_name = $_FILES['foto']['name'];
    $file_size = $_FILES['foto']['size'];
    $tmp_name  = $_FILES['foto']['tmp_name'];
    $ext       = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    // Aturan Ekstensi
    $ekstensi_boleh = $is_video ? array("mp4", "webm") : array("jpg", "jpeg", "png", "webp");
    // Aturan Ukuran: Gambar Max 15MB, Video Max 50MB (Bisa disesuaikan)
    $max_size = $is_video ? 50000000 : 15000000; 
    
    if (!in_array($ext, $ekstensi_boleh)) {
        if ($is_video) {
            $pesan_status = "<div class='alert-sultan alert-error'><i class='fa-solid fa-circle-xmark me-2'></i> Mode Video HANYA menerima format MP4 atau WEBM. Format .$ext ditolak!</div>";
        } else {
            $pesan_status = "<div class='alert-sultan alert-error'><i class='fa-solid fa-circle-xmark me-2'></i> Format .$ext tidak didukung! Gunakan JPG, PNG, atau WEBP.</div>";
        }
    } elseif ($file_size > $max_size) { 
        $batas_mb = $max_size / 1000000;
        $pesan_status = "<div class='alert-sultan alert-error'><i class='fa-solid fa-weight-hanging me-2'></i> File terlalu besar! Maksimal {$batas_mb}MB.</div>";
    } else {
        
        // ---------------------------------------------------------------------
        // JALUR VIDEO: UPLOAD & COMPRESS MENGGUNAKAN FFMPEG
        // ---------------------------------------------------------------------
        if ($is_video) {
            $target_dir = "uploads/video/"; 
            if (!is_dir($target_dir)) { mkdir($target_dir, 0775, true); }
            
            $nama_baru = "VID_" . strtoupper($username_aktif) . "_" . time() . "_" . rand(100,999) . "." . $ext;
            $path_upload = $target_dir . $nama_baru;
            $path_compressed = $target_dir . "COMP_" . $nama_baru;

            // Upload video asli ke server
            if (move_uploaded_file($tmp_name, $path_upload)) {
                $ukuran_asli_mb = round(filesize($path_upload) / 1048576, 2);
                $berhasil_kompres = false;

                // MESIN AUTO-COMPRESS VIDEO
                $cmd = "ffmpeg -i " . escapeshellarg($path_upload) . " -vcodec libx264 -crf 28 -preset fast -y " . escapeshellarg($path_compressed) . " 2>&1";
                shell_exec($cmd);

                if (file_exists($path_compressed) && filesize($path_compressed) > 0) {
                    unlink($path_upload); 
                    $path_final = $path_compressed;
                    $berhasil_kompres = true;
                } else {
                    $path_final = $path_upload; 
                }

                $protokol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
                $link_hasil = $protokol . $_SERVER['HTTP_HOST'] . "/" . $path_final;
                
                $ukuran_akhir_mb = round(filesize($path_final) / 1048576, 2);

                if ($berhasil_kompres) {
                    $pesan_status = "<div class='alert-sultan alert-success'><i class='fa-solid fa-wand-magic-sparkles me-2'></i> MANTAP SULTAN! Video berhasil dikompres dari <b>{$ukuran_asli_mb} MB</b> menjadi <b>{$ukuran_akhir_mb} MB</b>!</div>";
                } else {
                    $pesan_status = "<div class='alert-sultan alert-warning'><i class='fa-solid fa-check me-2'></i> Video berhasil diupload (<b>{$ukuran_akhir_mb} MB</b>). <br><small>Kompresi FFmpeg tidak berjalan, ukuran asli dipertahankan.</small></div>";
                }

            } else {
                $pesan_status = "<div class='alert-sultan alert-error'>Gagal menyimpan video ke server lokal.</div>";
            }
            
        } 
        // ---------------------------------------------------------------------
        // JALUR UMUM: AUTO-COMPRESS GAMBAR & SIMPAN DI SERVER LOKAL AAPANEL
        // ---------------------------------------------------------------------
        else {
            $target_dir = "uploads/hosting/"; 
            if (!is_dir($target_dir)) { mkdir($target_dir, 0775, true); }
            
            $nama_baru = "IMG_" . strtoupper($username_aktif) . "_" . time() . "_" . rand(100,999) . "." . $ext;
            $path_upload = $target_dir . $nama_baru;

            $gambar_sumber = @imagecreatefromstring(file_get_contents($tmp_name));
            $berhasil_simpan = false;

            if ($gambar_sumber !== false) {
                if ($ext == 'jpg' || $ext == 'jpeg') {
                    $berhasil_simpan = imagejpeg($gambar_sumber, $path_upload, 60); 
                } elseif ($ext == 'png') {
                    imagealphablending($gambar_sumber, false);
                    imagesavealpha($gambar_sumber, true);
                    $berhasil_simpan = imagepng($gambar_sumber, $path_upload, 7);
                } elseif ($ext == 'webp') {
                    $berhasil_simpan = imagewebp($gambar_sumber, $path_upload, 60);
                }
                imagedestroy($gambar_sumber); 
            } else {
                $berhasil_simpan = move_uploaded_file($tmp_name, $path_upload);
            }

            if ($berhasil_simpan) {
                $protokol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
                $link_hasil = $protokol . $_SERVER['HTTP_HOST'] . "/" . $path_upload;
                
                $ukuran_baru_kb = round(filesize($path_upload) / 1024);
                $pesan_status = "<div class='alert-sultan alert-success'><i class='fa-solid fa-check-circle me-2'></i> KELAS SULTAN! Gambar dikompres jadi <b>{$ukuran_baru_kb} KB</b> dan siap disebar.</div>";
            } else {
                $pesan_status = "<div class='alert-sultan alert-error'>Gagal menyimpan gambar di server lokal.</div>";
            }
        }
    }
}
?>

<style>
    /* =======================================================
       UI GLASSMORPHISM & ANIMASI SULTAN
       ======================================================= */
    @keyframes slideUpFade { from { opacity: 0; transform: translateY(40px) scale(0.98); } to { opacity: 1; transform: translateY(0) scale(1); } }
    @keyframes pulseDash { 0% { border-color: rgba(255,255,255,0.1); } 50% { border-color: rgba(255,255,255,0.5); } 100% { border-color: rgba(255,255,255,0.1); } }
    
    .animate-slide-up { animation: slideUpFade 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards; opacity: 0; }
    .delay-1 { animation-delay: 0.1s; }
    .delay-2 { animation-delay: 0.2s; }

    .title-gradient { background: linear-gradient(135deg, #fff 0%, #cbd5e1 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }

    /* ALERT SULTAN */
    .alert-sultan { border-radius: 16px; padding: 18px 25px; margin-bottom: 25px; font-weight: 700; font-size: 0.95rem; display: flex; align-items: center; letter-spacing: 0.5px; animation: slideUpFade 0.5s ease; border: 1px solid transparent;}
    .alert-success { background: linear-gradient(135deg, rgba(16,185,129,0.15), rgba(16,185,129,0.05)); color: #10b981; border-color: rgba(16,185,129,0.3) !important; box-shadow: 0 5px 20px rgba(16,185,129,0.15);}
    .alert-error { background: linear-gradient(135deg, rgba(239,68,68,0.15), rgba(239,68,68,0.05)); color: #ef4444; border-color: rgba(239,68,68,0.3) !important; box-shadow: 0 5px 20px rgba(239,68,68,0.15);}
    .alert-warning { background: linear-gradient(135deg, rgba(245,158,11,0.15), rgba(245,158,11,0.05)); color: #f59e0b; border-color: rgba(245,158,11,0.3) !important; box-shadow: 0 5px 20px rgba(245,158,11,0.15);}

    /* TAB TOGGLE SWITCH (ALA IOS) - FIXED ANTI OFF-SIDE */
    .tab-switch-container { background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.08); border-radius: 100px; padding: 6px; display: inline-flex; position: relative; box-shadow: inset 0 2px 10px rgba(0,0,0,0.5); margin-bottom: 30px; width: 360px; }
    .tab-switch-btn { background: transparent; border: none; color: #94a3b8; font-weight: 800; font-size: 0.9rem; padding: 12px 0; width: 174px; border-radius: 100px; cursor: pointer; transition: 0.4s; position: relative; z-index: 2; display: flex; align-items: center; justify-content: center; gap: 8px;}
    .tab-switch-btn.active { color: #000; }
    
    /* Background Switch Animasi (Dikunci 174px biar pass) */
    .tab-switch-bg { position: absolute; top: 6px; left: 6px; height: calc(100% - 12px); width: 174px; border-radius: 100px; transition: 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); z-index: 1; }
    
    /* TEMA GAMBAR */
    #uploadTab[data-active="umum"] .tab-switch-bg { transform: translateX(0); background: linear-gradient(135deg, #00f2fe 0%, #4facfe 100%); box-shadow: 0 5px 15px rgba(0,242,254,0.4); }
    /* TEMA VIDEO */
    #uploadTab[data-active="video"] .tab-switch-bg { transform: translateX(174px); background: linear-gradient(135deg, #a855f7 0%, #7e22ce 100%); box-shadow: 0 5px 15px rgba(168,85,247,0.4); }

    /* DROPZONE UPLOAD SULTAN */
    .dropzone-sultan { background: rgba(15, 23, 42, 0.5); backdrop-filter: blur(20px); border: 2px dashed rgba(255,255,255,0.1); border-radius: 28px; padding: 50px 30px; text-align: center; transition: 0.3s; position: relative; overflow: hidden; }
    .dropzone-sultan:hover { border-color: rgba(255,255,255,0.3); animation: pulseDash 2s infinite; background: rgba(255,255,255,0.02); transform: translateY(-5px); box-shadow: 0 20px 50px rgba(0,0,0,0.3);}
    
    .dropzone-sultan input[type="file"] { position: absolute; top: 0; left: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; z-index: 10; }
    
    .upload-icon-box { width: 80px; height: 80px; border-radius: 20px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; transition: 0.3s;}
    .dropzone-sultan:hover .upload-icon-box { transform: scale(1.1) rotate(-5deg); }

    .btn-generate { border: none; border-radius: 16px; padding: 18px; font-weight: 800; font-size: 1.05rem; letter-spacing: 1px; transition: 0.3s; color: #fff; width: 100%; position: relative; overflow: hidden; z-index: 1; box-shadow: 0 10px 30px rgba(0,0,0,0.3);}
    .btn-generate::after { content: ''; position: absolute; top: -50%; left: -50%; width: 200%; height: 200%; background: rgba(255,255,255,0.2); transform: rotate(45deg); transition: 0.5s; z-index: -1; opacity: 0; }
    .btn-generate:hover { transform: translateY(-3px); }
    .btn-generate:hover::after { opacity: 1; left: 100%; }

    /* PREVIEW HASIL LINK */
    .result-card { background: rgba(10, 15, 25, 0.6); backdrop-filter: blur(25px); border: 1px solid rgba(255,255,255,0.05); border-radius: 28px; padding: 35px; height: 100%; display: flex; flex-direction: column; justify-content: center; align-items: center; position: relative;}
    
    .copy-input { background: rgba(0,0,0,0.5) !important; border: 1px solid rgba(255,255,255,0.1) !important; color: #fff !important; font-family: monospace; font-size: 0.95rem; border-radius: 12px 0 0 12px; padding: 15px 20px; transition: 0.3s; }
    .copy-input:focus { outline: none; box-shadow: none !important; }
    
    .btn-copy { border: none; border-radius: 0 12px 12px 0; padding: 15px 25px; transition: 0.3s; font-weight: 800;}
    .btn-copy:hover { transform: scale(1.05); }

    /* TEMA DINAMIS */
    .theme-img .upload-icon-box { background: rgba(0,242,254,0.1); border: 1px solid rgba(0,242,254,0.3); box-shadow: 0 0 20px rgba(0,242,254,0.2); }
    .theme-img .dropzone-sultan:hover { border-color: #00f2fe; box-shadow: 0 15px 40px rgba(0,242,254,0.15); }
    .theme-img .btn-generate { background: linear-gradient(135deg, #00f2fe 0%, #4facfe 100%); color: #000; }
    .theme-img .copy-input { border-color: rgba(0,242,254,0.3) !important; color: #00f2fe !important;}
    .theme-img .btn-copy { background: #00f2fe; color: #000; }

    .theme-vid .upload-icon-box { background: rgba(168,85,247,0.1); border: 1px solid rgba(168,85,247,0.3); box-shadow: 0 0 20px rgba(168,85,247,0.2); }
    .theme-vid .dropzone-sultan:hover { border-color: #a855f7; box-shadow: 0 15px 40px rgba(168,85,247,0.15); }
    .theme-vid .btn-generate { background: linear-gradient(135deg, #a855f7 0%, #7e22ce 100%); }
    .theme-vid .copy-input { border-color: rgba(168,85,247,0.3) !important; color: #d8b4fe !important;}
    .theme-vid .btn-copy { background: #a855f7; color: #fff; }
</style>

<div class="main-wrapper pb-5">
    
    <div class="mb-5 animate-slide-up d-flex align-items-center gap-3">
        <div style="width: 65px; height: 65px; border-radius: 18px; background: linear-gradient(135deg, rgba(239,68,68,0.2), rgba(239,68,68,0.05)); border: 1px solid rgba(239,68,68,0.4); display: flex; align-items: center; justify-content: center; box-shadow: 0 0 25px rgba(239,68,68,0.2);">
            <i class="fa-solid fa-server fa-2x" style="color: #ef4444;"></i>
        </div>
        <div>
            <h2 class="fw-bold mb-1 title-gradient" style="font-size: 2.2rem; letter-spacing: -1px;">MazzBot <span style="color: #ef4444;">Media Hosting</span></h2>
            <p class="text-dim mb-0" style="font-size: 1.05rem;">Ubah foto dan video promosi Anda menjadi Direct Link sakti yang didukung semua platform Bot.</p>
        </div>
    </div>

    <div class="animate-slide-up delay-1">
        <?= $pesan_status ?>
    </div>

    <div class="text-center animate-slide-up delay-1">
        <div class="tab-switch-container" id="uploadTab" data-active="<?= $tab_aktif ?>">
            <div class="tab-switch-bg"></div>
            <button class="tab-switch-btn <?= $tab_aktif == 'umum' ? 'active' : '' ?>" onclick="switchMode('umum')" type="button">
                <i class="fa-solid fa-image"></i> Mode Gambar
            </button>
            <button class="tab-switch-btn <?= $tab_aktif == 'video' ? 'active' : '' ?>" onclick="switchMode('video')" type="button">
                <i class="fa-solid fa-film"></i> Mode Video
            </button>
        </div>
    </div>

    <div class="tab-content" id="uploadTabContent">
        
        <div class="tab-pane fade <?= $tab_aktif == 'umum' ? 'show active' : '' ?> theme-img animate-slide-up delay-2" id="umum">
            <div class="alert mb-4" style="background: rgba(0, 242, 254, 0.05); border: 1px solid rgba(0, 242, 254, 0.2); border-radius: 16px; padding: 20px;">
                <h6 class="fw-bold mb-2" style="color: #00f2fe;"><i class="fa-solid fa-wand-magic-sparkles me-2"></i> Info Mode Gambar</h6>
                <p class="text-dim small mb-0 ps-4" style="line-height: 1.6;">Sistem akan mengkompres secara otomatis (JPG, PNG, WEBP) hingga ukurannya sangat kecil agar pesan Broadcast WA/Telegram Anda melesat kilat tanpa delay!</p>
            </div>
            
            <div class="row g-4">
                <div class="col-lg-6">
                    <form action="" method="POST" enctype="multipart/form-data" class="h-100 d-flex flex-column">
                        <div class="dropzone-sultan mb-4 flex-grow-1">
                            <input type="file" name="foto" id="fileImage" accept=".jpg,.jpeg,.png,.webp" required onchange="showFileName('Image')">
                            
                            <div class="upload-icon-box">
                                <i class="fa-solid fa-images fa-2x" style="color: #00f2fe;"></i>
                            </div>
                            <h4 class="text-white fw-bold mb-2">Drag & Drop Gambar</h4>
                            <p class="text-dim small mb-3">Atau klik area ini untuk memilih file.</p>
                            <span class="badge" style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); font-weight: 800; letter-spacing: 1px;">Maksimal 15MB (JPG, PNG, WEBP)</span>
                            
                            <div id="fileNameImage" class="mt-4 fw-bold" style="color: #00f2fe; display: none;"></div>
                        </div>
                        <button type="submit" name="proses_upload_umum" class="btn-generate">
                            <i class="fa-solid fa-cloud-arrow-up me-2"></i> GENERATE LINK GAMBAR
                        </button>
                    </form>
                </div>
                
                <div class="col-lg-6">
                    <div class="result-card">
                        <?php if ($link_hasil && $tab_aktif == 'umum'): ?>
                            <div class="mb-4 text-center">
                                <img src="<?= $link_hasil ?>" class="img-fluid rounded-4 shadow-lg" style="max-height: 220px; border: 4px solid #00f2fe; box-shadow: 0 20px 40px rgba(0,242,254,0.3) !important;">
                            </div>
                            <h6 class="text-white fw-bold mb-3 w-100"><i class="fa-solid fa-link me-2 text-info"></i> Direct Link Sakti Anda:</h6>
                            <div class="input-group w-100">
                                <input type="text" id="hasilLinkUmum" class="form-control copy-input" value="<?= $link_hasil ?>" readonly>
                                <button type="button" class="btn btn-copy" onclick="copyLink('hasilLinkUmum')"><i class="fa-solid fa-copy me-2"></i> SALIN</button>
                            </div>
                        <?php else: ?>
                            <i class="fa-solid fa-link-slash fa-4x mb-4" style="color: rgba(255,255,255,0.1);"></i>
                            <h5 class="text-white fw-bold mb-2">Belum Ada File</h5>
                            <p class="text-dim text-center">Silakan upload gambar di sebelah kiri untuk mendapatkan link hosting SULTAN.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="tab-pane fade <?= $tab_aktif == 'video' ? 'show active' : '' ?> theme-vid animate-slide-up delay-2" id="video">
            <div class="alert mb-4" style="background: rgba(168, 85, 247, 0.05); border: 1px solid rgba(168, 85, 247, 0.2); border-radius: 16px; padding: 20px;">
                <h6 class="fw-bold mb-2" style="color: #a855f7;"><i class="fa-solid fa-film me-2"></i> Hosting Video Broadcast</h6>
                <p class="text-dim small mb-0 ps-4" style="line-height: 1.6;">Upload video promosi berformat <b>MP4</b>. Mesin FFmpeg server akan mengkompres ukurannya secara otomatis dan membuatkan Direct Link agar aman menembus WhatsApp/Telegram limit.</p>
            </div>
            
            <div class="row g-4">
                <div class="col-lg-6">
                    <form action="" method="POST" enctype="multipart/form-data" class="h-100 d-flex flex-column">
                        <div class="dropzone-sultan mb-4 flex-grow-1">
                            <input type="file" name="foto" id="fileVideo" accept=".mp4,.webm" required onchange="showFileName('Video')">
                            
                            <div class="upload-icon-box">
                                <i class="fa-solid fa-clapperboard fa-2x" style="color: #a855f7;"></i>
                            </div>
                            <h4 class="text-white fw-bold mb-2">Drag & Drop Video</h4>
                            <p class="text-dim small mb-3">Atau klik area ini untuk memilih file MP4.</p>
                            <span class="badge" style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); font-weight: 800; letter-spacing: 1px;">Maksimal 50MB (MP4, WEBM)</span>
                            
                            <div id="fileNameVideo" class="mt-4 fw-bold" style="color: #d8b4fe; display: none;"></div>
                        </div>
                        <button type="submit" name="proses_upload_video" class="btn-generate">
                            <i class="fa-solid fa-cloud-arrow-up me-2"></i> GENERATE LINK VIDEO
                        </button>
                    </form>
                </div>
                
                <div class="col-lg-6">
                    <div class="result-card">
                        <?php if ($link_hasil && $tab_aktif == 'video'): ?>
                            <div class="mb-4 w-100 text-center">
                                <video width="100%" controls class="rounded-4 shadow-lg" style="max-height: 220px; border: 4px solid #a855f7; background: #000; box-shadow: 0 20px 40px rgba(168,85,247,0.3) !important;">
                                    <source src="<?= $link_hasil ?>" type="video/mp4">
                                </video>
                            </div>
                            <h6 class="text-white fw-bold mb-3 w-100"><i class="fa-solid fa-link me-2" style="color: #a855f7;"></i> Direct Link Video Anda:</h6>
                            <div class="input-group w-100">
                                <input type="text" id="hasilLinkVideo" class="form-control copy-input" value="<?= $link_hasil ?>" readonly>
                                <button type="button" class="btn btn-copy" onclick="copyLink('hasilLinkVideo')"><i class="fa-solid fa-copy me-2"></i> SALIN</button>
                            </div>
                        <?php else: ?>
                            <i class="fa-solid fa-video-slash fa-4x mb-4" style="color: rgba(255,255,255,0.1);"></i>
                            <h5 class="text-white fw-bold mb-2">Belum Ada Video</h5>
                            <p class="text-dim text-center">Silakan upload file MP4 di sebelah kiri untuk dikompres dan mendapatkan link SULTAN.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
// FUNGSI ANIMASI SWITCH TAB (VANILLA JS ANTI-ERROR)
function switchMode(mode) {
    const container = document.getElementById('uploadTab');
    const btns = document.querySelectorAll('.tab-switch-btn');
    
    // Ganti Data Atribut (Buat geser background warna)
    container.setAttribute('data-active', mode);
    
    // Ganti warna teks tombol
    btns.forEach(btn => btn.classList.remove('active'));
    
    const tabUmum = document.getElementById('umum');
    const tabVideo = document.getElementById('video');

    if(mode === 'umum') {
        btns[0].classList.add('active');
        
        // Hilangkan video dengan jeda smooth
        tabVideo.classList.remove('show', 'active');
        setTimeout(() => { tabVideo.style.display = 'none'; }, 150); 
        
        // Munculkan gambar
        setTimeout(() => { 
            tabUmum.style.display = 'block'; 
            setTimeout(() => { tabUmum.classList.add('show', 'active'); }, 50);
        }, 150);
        
    } else {
        btns[1].classList.add('active');
        
        // Hilangkan gambar dengan jeda smooth
        tabUmum.classList.remove('show', 'active');
        setTimeout(() => { tabUmum.style.display = 'none'; }, 150);
        
        // Munculkan video
        setTimeout(() => { 
            tabVideo.style.display = 'block'; 
            setTimeout(() => { tabVideo.classList.add('show', 'active'); }, 50);
        }, 150);
    }
}

// Pastikan tab yang tidak aktif disembunyikan saat halaman dimuat
document.addEventListener("DOMContentLoaded", function() {
    var tabAktif = "<?= $tab_aktif ?>";
    if(tabAktif === 'umum') {
        document.getElementById('video').style.display = 'none';
    } else {
        document.getElementById('umum').style.display = 'none';
    }
});

// FUNGSI COPY LINK SULTAN
function copyLink(elementId) {
  var copyText = document.getElementById(elementId);
  copyText.select();
  copyText.setSelectionRange(0, 99999);
  document.execCommand("copy");
  
  // Efek ganti teks tombol sekejap
  var btn = event.currentTarget;
  var originalHTML = btn.innerHTML;
  btn.innerHTML = '<i class="fa-solid fa-check"></i> TERSALIN!';
  setTimeout(function() {
      btn.innerHTML = originalHTML;
  }, 2000);
}

// FUNGSI SHOW FILE NAME SETELAH PILIH FILE
function showFileName(type) {
    var input = document.getElementById('file' + type);
    var display = document.getElementById('fileName' + type);
    if(input.files && input.files[0]) {
        display.innerHTML = '<i class="fa-solid fa-file-circle-check me-2"></i> File Terpilih:<br>' + input.files[0].name;
        display.style.display = 'block';
    }
}
</script>

<?php include 'footer.php'; ?>