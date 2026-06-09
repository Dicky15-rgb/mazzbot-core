<style>
    .partner-strip {
        border-top: 1px solid rgba(255,255,255,0.05);
        border-bottom: 1px solid rgba(255,255,255,0.05);
        background: rgba(0,0,0,0.2);
        padding: 35px 0;
        margin-top: auto;
        overflow: hidden; /* Sembunyikan yang lewat batas layar */
        width: 100%;
        position: relative;
    }

    /* Efek Gradient Gelap di Kiri & Kanan biar logo seolah muncul dari bayangan */
    .partner-strip::before, .partner-strip::after {
        content: ""; 
        position: absolute; 
        top: 0; 
        width: 120px; 
        height: 100%; 
        z-index: 2;
        pointer-events: none;
    }
    .partner-strip::before { 
        left: 0; 
        background: linear-gradient(to right, #040914 0%, transparent 100%); 
    }
    .partner-strip::after { 
        right: 0; 
        background: linear-gradient(to left, #040914 0%, transparent 100%); 
    }
    
    /* Track Slider yang Berjalan */
    .partner-track {
        display: flex;
        width: max-content;
        /* Animasi scroll jalan ke kiri selama 25 detik */
        animation: slidePartner 25s linear infinite;
    }

    /* Kalau di-hover (disentuh mouse), slidernya berhenti biar bisa dibaca */
    .partner-track:hover {
        animation-play-state: paused;
    }

    .partner-logos {
        display: flex;
        align-items: center;
        gap: 60px;
        padding: 0 30px;
    }

    .partner-logos span {
        font-size: 1.25rem;
        font-weight: 700;
        letter-spacing: 1px;
        display: flex;
        align-items: center;
        gap: 12px;
        color: #fff;
        transition: 0.3s;
        /* Warna asli diaktifkan (tanpa grayscale) */
    }

    .partner-logos span:hover {
        transform: scale(1.1);
        text-shadow: 0 0 10px rgba(255,255,255,0.3);
    }
    
    /* Keyframe untuk menggeser tepat 50% lebar karena kita pakai 2 set logo (Duplikat) */
    @keyframes slidePartner {
        0% { transform: translateX(0); }
        100% { transform: translateX(-50%); }
    }
</style>

<div class="partner-strip" data-aos="fade-up" data-aos-duration="800">
    <div class="container-fluid px-0">
        <p class="text-center text-dim small fw-bold mb-4 position-relative" style="letter-spacing: 1px; z-index: 3;">
            TERINTEGRASI RESMI DENGAN PLATFORM TERBESAR:
        </p>
        
        <div class="partner-track">
            <div class="partner-logos">
                <span><i class="fa-brands fa-whatsapp fs-3" style="color:#25D366;"></i> WhatsApp</span>
                <span><i class="fa-brands fa-telegram fs-3" style="color:#229ED9;"></i> Telegram</span>
                <span><i class="fa-brands fa-meta fs-3" style="color:#0668E1;"></i> Meta Ads</span>
                <span><i class="fa-brands fa-google fs-3" style="color:#DB4437;"></i> Google Ads</span>
                <span><i class="fa-brands fa-tiktok fs-3" style="color:#ff0050;"></i> TikTok Ads</span>
                <span><i class="fa-solid fa-bag-shopping fs-3" style="color:#EE4D2D;"></i> Shopee CPAS</span>
            </div>
            
            <div class="partner-logos">
                <span><i class="fa-brands fa-whatsapp fs-3" style="color:#25D366;"></i> WhatsApp</span>
                <span><i class="fa-brands fa-telegram fs-3" style="color:#229ED9;"></i> Telegram</span>
                <span><i class="fa-brands fa-meta fs-3" style="color:#0668E1;"></i> Meta Ads</span>
                <span><i class="fa-brands fa-google fs-3" style="color:#DB4437;"></i> Google Ads</span>
                <span><i class="fa-brands fa-tiktok fs-3" style="color:#ff0050;"></i> TikTok Ads</span>
                <span><i class="fa-solid fa-bag-shopping fs-3" style="color:#EE4D2D;"></i> Shopee CPAS</span>
            </div>
        </div>
    </div>
</div>