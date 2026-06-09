<?php require_once 'header_public.php'; ?>

<style>
    /* =======================================================
       UPGRADE: UI CARA KERJA & GLASSMORPHISM STEPS
       ======================================================= */
    .page-wrapper { padding-top: 140px; flex-grow: 1; padding-bottom: 80px; position: relative; z-index: 2; overflow: hidden;}
    
    /* Step Card Elegan */
    .step-card { 
        background: rgba(15, 23, 42, 0.5); 
        backdrop-filter: blur(12px); 
        border: 1px solid rgba(255,255,255,0.05); 
        border-left: 4px solid #00f2fe;
        border-radius: 16px; 
        padding: 20px 25px; 
        margin-bottom: 20px; 
        display: flex; 
        align-items: flex-start; 
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }
    .step-card:hover { 
        transform: translateX(15px); 
        background: rgba(15, 23, 42, 0.8); 
        border-color: rgba(0, 242, 254, 0.3); 
        box-shadow: 0 15px 30px rgba(0, 0, 0, 0.4), 0 0 20px rgba(0, 242, 254, 0.15); 
    }
    
    /* Ikon Angka Gradient */
    .step-icon { 
        width: 45px; 
        height: 45px; 
        border-radius: 12px; 
        background: linear-gradient(135deg, #00f2fe 0%, #4facfe 100%); 
        color: #000; 
        font-weight: 800; 
        font-size: 1.2rem; 
        display: flex; 
        align-items: center; 
        justify-content: center; 
        flex-shrink: 0; 
        margin-right: 20px; 
        box-shadow: 0 5px 15px rgba(0, 242, 254, 0.3);
    }

    /* Mockup Laptop & Floating Elements */
    .mockup-container { 
        border-radius: 16px; 
        border: 1px solid rgba(255,255,255,0.1); 
        box-shadow: 0 30px 60px rgba(0,0,0,0.6), 0 0 40px rgba(0,242,254,0.15); 
        background: #0f172a; 
        overflow: hidden; 
        animation: float 6s ease-in-out infinite; 
        position: relative;
    }
    .mockup-header { background: #1e293b; padding: 12px 15px; display: flex; gap: 8px; border-bottom: 1px solid rgba(255,255,255,0.05); }
    .mac-dot { width: 12px; height: 12px; border-radius: 50%; } .mac-r { background: #ff5f56; } .mac-y { background: #ffbd2e; } .mac-g { background: #27c93f; }
    
    .floating-badge {
        position: absolute;
        background: rgba(15, 23, 42, 0.85);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(0, 242, 254, 0.4);
        color: #fff;
        padding: 10px 20px;
        border-radius: 30px;
        font-weight: 700;
        font-size: 0.85rem;
        box-shadow: 0 10px 25px rgba(0,0,0,0.5);
        z-index: 10;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .badge-1 { top: 10%; right: -20px; animation: floatBadge 4s infinite alternate; }
    .badge-2 { bottom: 15%; left: -30px; animation: floatBadge 5s infinite alternate-reverse; border-color: #f59e0b;}

    @keyframes float { 0% { transform: translateY(0px); } 50% { transform: translateY(-15px); } 100% { transform: translateY(0px); } }
    @keyframes floatBadge { 0% { transform: translateY(0px); } 100% { transform: translateY(-10px); } }

    @media (max-width: 991px) { 
        .mockup-wrapper { margin-top: 50px; }
        .floating-badge { display: none; } /* Sembunyikan badge melayang di HP biar gak numpuk */
    }
</style>

<div class="page-wrapper">
    <div class="container">
        <div class="row align-items-center">
            
            <div class="col-lg-6 mb-5 mb-lg-0 pe-lg-5 text-lg-start">
                <div data-aos="fade-right" data-aos-duration="800">
                    <h6 class="fw-bold text-uppercase mb-2 text-gradient-purple" style="letter-spacing: 1px;"><i class="fa-solid fa-microchip me-2"></i>ALUR KERJA SISTEM</h6>
                    <h2 class="fw-bold mb-4 fs-1" style="line-height: 1.2;">Cukup 4 Langkah, <br>Sistem Eksekusi 24/7.</h2>
                    <p class="mb-5 fs-5 text-dim">MazzBot dirancang dengan antarmuka <i>User Friendly</i>. Mulai dari urusan AI Copywriting, Broadcast, hingga Iklan Omnichannel, semua diurus otomatis!</p>
                </div>
                
                <div class="step-card" data-aos="fade-right" data-aos-delay="200" data-aos-duration="800">
                    <div class="step-icon">1</div>
                    <div>
                        <h5 class="text-white fw-bold mb-2">Integrasi Multi-Platform</h5>
                        <p class="mb-0 text-dim small" style="line-height: 1.6;">Scan QR WhatsApp, sambungkan Userbot Telegram, dan hubungkan akun Iklan Meta, Google, TikTok, atau Shopee Anda via API Resmi.</p>
                    </div>
                </div>

                <div class="step-card" style="border-left-color: #f59e0b;" data-aos="fade-right" data-aos-delay="400" data-aos-duration="800">
                    <div class="step-icon" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">2</div>
                    <div>
                        <h5 class="text-white fw-bold mb-2">Setup Target & AI Copywriter</h5>
                        <p class="mb-0 text-dim small" style="line-height: 1.6;">Gunakan kecerdasan <b>Gemini AI</b> untuk merangkai teks promosi. Tentukan database kontak tujuan, audiens iklan, dan atur jadwal tayang/blast.</p>
                    </div>
                </div>

                <div class="step-card" style="border-left-color: #10b981;" data-aos="fade-right" data-aos-delay="600" data-aos-duration="800">
                    <div class="step-icon" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">3</div>
                    <div>
                        <h5 class="text-white fw-bold mb-2">Otomatisasi Eksekusi Cloud</h5>
                        <p class="mb-0 text-dim small" style="line-height: 1.6;">Duduk manis. Server Cloud MazzBot akan memproses antrean pesan Anti-Banned dan menayangkan kampanye iklan Anda tanpa perlu PC menyala.</p>
                    </div>
                </div>

                <div class="step-card" style="border-left-color: #b066ff;" data-aos="fade-right" data-aos-delay="800" data-aos-duration="800">
                    <div class="step-icon" style="background: linear-gradient(135deg, #b066ff 0%, #8b5cf6 100%);">4</div>
                    <div>
                        <h5 class="text-white fw-bold mb-2">Pantau Live Chat & Scale Up</h5>
                        <p class="mb-0 text-dim small" style="line-height: 1.6;">Balas prospek masuk dari WA & Tele melalui <b>Live Chat VIP</b>. Pantau analitik CTR dan ROAS secara real-time untuk Scale-Up bisnis Anda!</p>
                    </div>
                </div>

            </div>
            
            <div class="col-lg-6 position-relative mockup-wrapper" data-aos="zoom-in-left" data-aos-duration="1200">
                
                <div class="floating-badge badge-1"><i class="fa-solid fa-robot" style="color: #00f2fe;"></i> AI Copywriter Active</div>
                <div class="floating-badge badge-2"><i class="fa-solid fa-chart-line" style="color: #f59e0b;"></i> Live ROAS: +350%</div>

                <div class="mockup-container">
                    <div class="mockup-header">
                        <div class="mac-dot mac-r"></div>
                        <div class="mac-dot mac-y"></div>
                        <div class="mac-dot mac-g"></div>
                    </div>
                    <img src="https://dqstore20.wordpress.com/wp-content/uploads/2026/04/image-1.png?w=1024" class="img-fluid w-100" style="opacity: 0.95; filter: contrast(1.05);">
                </div>
            </div>

        </div>
    </div>
</div>

<?php require_once 'footer_public.php'; ?>