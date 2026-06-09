<?php 
require_once 'header_public.php'; 
// Variabel panel_url otomatis mengarah ke login.php jika belum login, atau dashboard.php jika sudah login
$is_logged_in = isset($_SESSION['log_masuk']);
$panel_url = $is_logged_in ? "dashboard.php" : "login.php";
?>

<style>
    /* =======================================================
       UPGRADE: PRICING CARDS (ADVANCED GLASSMORPHISM)
       ======================================================= */
    .page-wrapper { padding-top: 120px; flex-grow: 1; padding-bottom: 80px; position: relative; z-index: 2; overflow: hidden;}
    
    .pricing-card { 
        background: rgba(15, 23, 42, 0.6); 
        backdrop-filter: blur(16px); 
        -webkit-backdrop-filter: blur(16px);
        border: 1px solid rgba(255, 255, 255, 0.08); 
        border-radius: 28px; 
        padding: 50px 40px; 
        height: 100%;
        display: flex;
        flex-direction: column;
        transition: all 0.5s ease;
        position: relative;
        overflow: hidden;
        box-shadow: 0 20px 40px rgba(0,0,0,0.4);
    }
    
    /* Efek Pantulan Cahaya Kaca (Shine/Glare) */
    .pricing-card::before {
        content: ''; position: absolute; top: 0; left: -150%; width: 50%; height: 100%;
        background: linear-gradient(to right, rgba(255,255,255,0) 0%, rgba(255,255,255,0.08) 50%, rgba(255,255,255,0) 100%);
        transform: skewX(-25deg); transition: all 0.7s ease; z-index: 2; pointer-events: none;
    }

    .pricing-card:hover { transform: translateY(-12px); }
    .pricing-card:hover::before { left: 150%; }

    /* Tema Warna Kartu */
    .card-free { border-color: rgba(0, 242, 254, 0.2); }
    .card-free:hover { border-color: rgba(0, 242, 254, 0.5); box-shadow: 0 20px 50px rgba(0, 242, 254, 0.15), inset 0 0 20px rgba(0, 242, 254, 0.05); }
    
    .card-vip { border-color: rgba(245, 158, 11, 0.4); transform: scale(1.02); z-index: 10; background: rgba(15, 23, 42, 0.8);} 
    .card-vip:hover { transform: scale(1.04) translateY(-10px); border-color: #f59e0b; box-shadow: 0 25px 60px rgba(245, 158, 11, 0.25), inset 0 0 30px rgba(245, 158, 11, 0.1); }

    /* List Fitur */
    .feature-list { list-style: none; padding: 0; margin-top: 30px; margin-bottom: 40px; flex-grow: 1; }
    .feature-list li { margin-bottom: 18px; color: #cbd5e1; display: flex; align-items: flex-start; gap: 12px; font-size: 1rem; transition: 0.3s ease; }
    .pricing-card:hover .feature-list li { color: #f8fafc; transform: translateX(5px); }
    .feature-list i { margin-top: 4px; font-size: 1.1rem; }

    /* Badge Label */
    .badge-label { position: absolute; top: 20px; right: 20px; padding: 6px 15px; border-radius: 20px; font-size: 0.75rem; font-weight: 800; letter-spacing: 1px; box-shadow: 0 5px 15px rgba(0,0,0,0.3); z-index: 5;}
    
    /* Tombol Beli */
    .btn-pricing { padding: 16px; border-radius: 16px; font-weight: 800; letter-spacing: 1px; transition: 0.3s; text-decoration: none; display: flex; justify-content: center; align-items: center; gap: 8px; z-index: 5; text-transform: uppercase;}
    .btn-free { background: rgba(0, 242, 254, 0.1); border: 1px solid rgba(0, 242, 254, 0.3); color: #00f2fe; }
    .btn-free:hover { background: #00f2fe; color: #000; box-shadow: 0 10px 25px rgba(0, 242, 254, 0.4); }
    .btn-sultan { background: linear-gradient(135deg, #FFD700 0%, #FFA500 100%); color: #000; box-shadow: 0 10px 25px rgba(255, 215, 0, 0.3); }
    .btn-sultan:hover { transform: translateY(-3px); box-shadow: 0 15px 35px rgba(255, 215, 0, 0.5); }

    /* Promo Banner SMM */
    .smm-banner { background: linear-gradient(90deg, rgba(168, 85, 247, 0.1), rgba(0, 242, 254, 0.1)); border: 1px solid rgba(168, 85, 247, 0.3); border-radius: 20px; padding: 20px 30px; display: inline-flex; align-items: center; gap: 15px; margin-bottom: 40px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); }
    .smm-icon { width: 50px; height: 50px; background: linear-gradient(135deg, #a855f7, #00f2fe); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 1.5rem; flex-shrink: 0; box-shadow: 0 5px 15px rgba(168, 85, 247, 0.4); }
</style>

<div class="page-wrapper">
    <div class="container">
        <div class="text-center mb-5 pb-2">
            <h6 class="fw-bold text-uppercase mb-2" data-aos="fade-down" data-aos-duration="800" style="letter-spacing: 2px; color: #a855f7;">PENAWARAN TERBAIK</h6>
            <h1 class="fw-bold mb-4 text-white" data-aos="fade-up" data-aos-delay="100" data-aos-duration="800" style="font-size: clamp(2.5rem, 4vw, 3.5rem); letter-spacing: -1px;">Satu Platform, <span style="color: #00f2fe;">Ribuan Peluang</span></h1>
            
            <div class="smm-banner" data-aos="zoom-in" data-aos-delay="300" data-aos-duration="800">
                <div class="smm-icon"><i class="fa-solid fa-users-rays"></i></div>
                <div class="text-start">
                    <h5 class="fw-bold text-white mb-1">Sekarang Dilengkapi SMM Booster! 🚀</h5>
                    <p class="text-dim mb-0 small">Suntik Followers, Likes, dan Traffic untuk mendominasi sosial media Anda dalam satu dashboard.</p>
                </div>
            </div>
        </div>
        
        <div class="row g-4 justify-content-center align-items-center">
            
            <div class="col-lg-5 col-md-6" data-aos="fade-right" data-aos-delay="200" data-aos-duration="1000">
                <div class="pricing-card card-free">
                    <h4 class="fw-bold text-info mb-1">PAKET PEMULA</h4>
                    <p class="small text-dim mb-4">Cocok untuk mencoba kedahsyatan sistem kami.</p>
                    
                    <div style="font-size: 3.5rem; font-weight: 800; color: #fff; line-height: 1; margin-bottom: 10px;">Gratis</div>
                    <span class="badge bg-secondary mb-4 px-3 py-2 rounded-pill" style="background: rgba(255,255,255,0.1) !important;">Selamanya Tanpa Kartu Kredit</span>
                    
                    <ul class="feature-list">
                        <li><i class="fa-solid fa-circle-check text-info"></i> <div><b>1 Akses</b> Bot Telegram Resmi</div></li>
                        <li><i class="fa-solid fa-circle-check text-info"></i> <div><b>Akses SMM Panel</b> (Harga Standar)</div></li>
                        <li><i class="fa-solid fa-circle-check text-info"></i> <div>Maksimal 2 Antrean Broadcast Aktif</div></li>
                        <li style="opacity: 0.5;"><i class="fa-solid fa-lock text-danger"></i> <div>Koneksi WhatsApp API (Terkunci)</div></li>
                        <li style="opacity: 0.5;"><i class="fa-solid fa-lock text-danger"></i> <div>Akses Omnichannel Ads (Terkunci)</div></li>
                        <li style="opacity: 0.5;"><i class="fa-solid fa-lock text-danger"></i> <div>Live Chat Interaktif (Terkunci)</div></li>
                    </ul>
                    
                    <a href="<?= $panel_url ?>" class="btn-free btn-pricing w-100 mt-auto"><i class="fa-solid fa-rocket"></i> Daftar Gratis Sekarang</a>
                </div>
            </div>

            <div class="col-lg-5 col-md-6" data-aos="fade-left" data-aos-delay="400" data-aos-duration="1000">
                <div class="pricing-card card-vip">
                    <div class="badge-label bg-warning text-dark"><i class="fa-solid fa-crown me-1"></i> SUPER SULTAN</div>
                    
                    <h4 class="fw-bold mb-1" style="color: #FFD700;">VIP AKSES</h4>
                    <p class="small text-dim mb-4">Senjata rahasia untuk Agensi & Digital Marketer.</p>
                    
                    <div style="font-size: 3.5rem; font-weight: 800; color: #FFD700; line-height: 1; margin-bottom: 10px; letter-spacing: -1px;">300<span style="font-size: 2rem;">.000</span></div>
                    <span class="badge mb-4 px-3 py-2 rounded-pill" style="background: rgba(245, 158, 11, 0.15); color: #FFD700; border: 1px solid rgba(245, 158, 11, 0.3);">Berlaku untuk 30 Hari</span>
                    
                    <ul class="feature-list">
                        <li><i class="fa-solid fa-check-double text-warning"></i> <div><b>Hingga 7 Nomor</b> WhatsApp & Userbot!</div></li>
                        <li><i class="fa-solid fa-check-double text-warning"></i> <div><b>SMM Panel Harga Modal</b> (Lebih Murah)</div></li>
                        <li><i class="fa-solid fa-check-double text-warning"></i> <div><b>Akses Penuh</b> Meta, TikTok & Google Ads</div></li>
                        <li><i class="fa-solid fa-check-double text-warning"></i> <div>Live Chat VIP Interaktif</div></li>
                        <li><i class="fa-solid fa-check-double text-warning"></i> <div>Multi-Sender Broadcast Acak</div></li>
                        <li><i class="fa-solid fa-check-double text-warning"></i> <div>Prioritas Support Server 24/7</div></li>
                    </ul>
                    
                    <a href="<?= $panel_url ?>" class="btn-sultan btn-pricing w-100 mt-auto"><i class="fa-solid fa-gem fs-5"></i> Mulai Akses VIP</a>
                </div>
            </div>

        </div>
    </div>
</div>

<?php require_once 'footer_public.php'; ?><?php 
require_once 'header_public.php'; 
// Variabel panel_url otomatis mengarah ke login.php jika belum login, atau dashboard.php jika sudah login
$is_logged_in = isset($_SESSION['log_masuk']);
$panel_url = $is_logged_in ? "dashboard.php" : "login.php";
?>

<style>
    /* =======================================================
       UPGRADE: PRICING CARDS (ADVANCED GLASSMORPHISM)
       ======================================================= */
    .page-wrapper { padding-top: 120px; flex-grow: 1; padding-bottom: 80px; position: relative; z-index: 2; overflow: hidden;}
    
    .pricing-card { 
        background: rgba(15, 23, 42, 0.6); 
        backdrop-filter: blur(16px); 
        -webkit-backdrop-filter: blur(16px);
        border: 1px solid rgba(255, 255, 255, 0.08); 
        border-radius: 28px; 
        padding: 50px 40px; 
        height: 100%;
        display: flex;
        flex-direction: column;
        transition: all 0.5s ease;
        position: relative;
        overflow: hidden;
        box-shadow: 0 20px 40px rgba(0,0,0,0.4);
    }
    
    /* Efek Pantulan Cahaya Kaca (Shine/Glare) */
    .pricing-card::before {
        content: ''; position: absolute; top: 0; left: -150%; width: 50%; height: 100%;
        background: linear-gradient(to right, rgba(255,255,255,0) 0%, rgba(255,255,255,0.08) 50%, rgba(255,255,255,0) 100%);
        transform: skewX(-25deg); transition: all 0.7s ease; z-index: 2; pointer-events: none;
    }

    .pricing-card:hover { transform: translateY(-12px); }
    .pricing-card:hover::before { left: 150%; }

    /* Tema Warna Kartu */
    .card-free { border-color: rgba(0, 242, 254, 0.2); }
    .card-free:hover { border-color: rgba(0, 242, 254, 0.5); box-shadow: 0 20px 50px rgba(0, 242, 254, 0.15), inset 0 0 20px rgba(0, 242, 254, 0.05); }
    
    .card-vip { border-color: rgba(245, 158, 11, 0.4); transform: scale(1.02); z-index: 10; background: rgba(15, 23, 42, 0.8);} 
    .card-vip:hover { transform: scale(1.04) translateY(-10px); border-color: #f59e0b; box-shadow: 0 25px 60px rgba(245, 158, 11, 0.25), inset 0 0 30px rgba(245, 158, 11, 0.1); }

    /* List Fitur */
    .feature-list { list-style: none; padding: 0; margin-top: 30px; margin-bottom: 40px; flex-grow: 1; }
    .feature-list li { margin-bottom: 18px; color: #cbd5e1; display: flex; align-items: flex-start; gap: 12px; font-size: 1rem; transition: 0.3s ease; }
    .pricing-card:hover .feature-list li { color: #f8fafc; transform: translateX(5px); }
    .feature-list i { margin-top: 4px; font-size: 1.1rem; }

    /* Badge Label */
    .badge-label { position: absolute; top: 20px; right: 20px; padding: 6px 15px; border-radius: 20px; font-size: 0.75rem; font-weight: 800; letter-spacing: 1px; box-shadow: 0 5px 15px rgba(0,0,0,0.3); z-index: 5;}
    
    /* Tombol Beli */
    .btn-pricing { padding: 16px; border-radius: 16px; font-weight: 800; letter-spacing: 1px; transition: 0.3s; text-decoration: none; display: flex; justify-content: center; align-items: center; gap: 8px; z-index: 5; text-transform: uppercase;}
    .btn-free { background: rgba(0, 242, 254, 0.1); border: 1px solid rgba(0, 242, 254, 0.3); color: #00f2fe; }
    .btn-free:hover { background: #00f2fe; color: #000; box-shadow: 0 10px 25px rgba(0, 242, 254, 0.4); }
    .btn-sultan { background: linear-gradient(135deg, #FFD700 0%, #FFA500 100%); color: #000; box-shadow: 0 10px 25px rgba(255, 215, 0, 0.3); }
    .btn-sultan:hover { transform: translateY(-3px); box-shadow: 0 15px 35px rgba(255, 215, 0, 0.5); }

    /* Promo Banner SMM */
    .smm-banner { background: linear-gradient(90deg, rgba(168, 85, 247, 0.1), rgba(0, 242, 254, 0.1)); border: 1px solid rgba(168, 85, 247, 0.3); border-radius: 20px; padding: 20px 30px; display: inline-flex; align-items: center; gap: 15px; margin-bottom: 40px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); }
    .smm-icon { width: 50px; height: 50px; background: linear-gradient(135deg, #a855f7, #00f2fe); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 1.5rem; flex-shrink: 0; box-shadow: 0 5px 15px rgba(168, 85, 247, 0.4); }
</style>

<div class="page-wrapper">
    <div class="container">
        <div class="text-center mb-5 pb-2">
            <h6 class="fw-bold text-uppercase mb-2" data-aos="fade-down" data-aos-duration="800" style="letter-spacing: 2px; color: #a855f7;">PENAWARAN TERBAIK</h6>
            <h1 class="fw-bold mb-4 text-white" data-aos="fade-up" data-aos-delay="100" data-aos-duration="800" style="font-size: clamp(2.5rem, 4vw, 3.5rem); letter-spacing: -1px;">Satu Platform, <span style="color: #00f2fe;">Ribuan Peluang</span></h1>
            
            <div class="smm-banner" data-aos="zoom-in" data-aos-delay="300" data-aos-duration="800">
                <div class="smm-icon"><i class="fa-solid fa-users-rays"></i></div>
                <div class="text-start">
                    <h5 class="fw-bold text-white mb-1">Sekarang Dilengkapi SMM Booster! 🚀</h5>
                    <p class="text-dim mb-0 small">Suntik Followers, Likes, dan Traffic untuk mendominasi sosial media Anda dalam satu dashboard.</p>
                </div>
            </div>
        </div>
        
        <div class="row g-4 justify-content-center align-items-center">
            
            <div class="col-lg-5 col-md-6" data-aos="fade-right" data-aos-delay="200" data-aos-duration="1000">
                <div class="pricing-card card-free">
                    <h4 class="fw-bold text-info mb-1">PAKET PEMULA</h4>
                    <p class="small text-dim mb-4">Cocok untuk mencoba kedahsyatan sistem kami.</p>
                    
                    <div style="font-size: 3.5rem; font-weight: 800; color: #fff; line-height: 1; margin-bottom: 10px;">Gratis</div>
                    <span class="badge bg-secondary mb-4 px-3 py-2 rounded-pill" style="background: rgba(255,255,255,0.1) !important;">Selamanya Tanpa Kartu Kredit</span>
                    
                    <ul class="feature-list">
                        <li><i class="fa-solid fa-circle-check text-info"></i> <div><b>1 Akses</b> Bot Telegram Resmi</div></li>
                        <li><i class="fa-solid fa-circle-check text-info"></i> <div><b>Akses SMM Panel</b> (Harga Standar)</div></li>
                        <li><i class="fa-solid fa-circle-check text-info"></i> <div>Maksimal 2 Antrean Broadcast Aktif</div></li>
                        <li style="opacity: 0.5;"><i class="fa-solid fa-lock text-danger"></i> <div>Koneksi WhatsApp API (Terkunci)</div></li>
                        <li style="opacity: 0.5;"><i class="fa-solid fa-lock text-danger"></i> <div>Akses Omnichannel Ads (Terkunci)</div></li>
                        <li style="opacity: 0.5;"><i class="fa-solid fa-lock text-danger"></i> <div>Live Chat Interaktif (Terkunci)</div></li>
                    </ul>
                    
                    <a href="<?= $panel_url ?>" class="btn-free btn-pricing w-100 mt-auto"><i class="fa-solid fa-rocket"></i> Daftar Gratis Sekarang</a>
                </div>
            </div>

            <div class="col-lg-5 col-md-6" data-aos="fade-left" data-aos-delay="400" data-aos-duration="1000">
                <div class="pricing-card card-vip">
                    <div class="badge-label bg-warning text-dark"><i class="fa-solid fa-crown me-1"></i> SUPER SULTAN</div>
                    
                    <h4 class="fw-bold mb-1" style="color: #FFD700;">VIP AKSES</h4>
                    <p class="small text-dim mb-4">Senjata rahasia untuk Agensi & Digital Marketer.</p>
                    
                    <div style="font-size: 3.5rem; font-weight: 800; color: #FFD700; line-height: 1; margin-bottom: 10px; letter-spacing: -1px;">300<span style="font-size: 2rem;">.000</span></div>
                    <span class="badge mb-4 px-3 py-2 rounded-pill" style="background: rgba(245, 158, 11, 0.15); color: #FFD700; border: 1px solid rgba(245, 158, 11, 0.3);">Berlaku untuk 30 Hari</span>
                    
                    <ul class="feature-list">
                        <li><i class="fa-solid fa-check-double text-warning"></i> <div><b>Hingga 7 Nomor</b> WhatsApp & Userbot!</div></li>
                        <li><i class="fa-solid fa-check-double text-warning"></i> <div><b>SMM Panel Harga Modal</b> (Lebih Murah)</div></li>
                        <li><i class="fa-solid fa-check-double text-warning"></i> <div><b>Akses Penuh</b> Meta, TikTok & Google Ads</div></li>
                        <li><i class="fa-solid fa-check-double text-warning"></i> <div>Live Chat VIP Interaktif</div></li>
                        <li><i class="fa-solid fa-check-double text-warning"></i> <div>Multi-Sender Broadcast Acak</div></li>
                        <li><i class="fa-solid fa-check-double text-warning"></i> <div>Prioritas Support Server 24/7</div></li>
                    </ul>
                    
                    <a href="<?= $panel_url ?>" class="btn-sultan btn-pricing w-100 mt-auto"><i class="fa-solid fa-gem fs-5"></i> Mulai Akses VIP</a>
                </div>
            </div>

        </div>
    </div>
</div>

<?php require_once 'footer_public.php'; ?>