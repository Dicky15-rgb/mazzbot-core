<?php require_once 'header_public.php'; ?>

<style>
    /* =======================================================
       UPGRADE: UI TESTIMONIAL CARDS (ADVANCED GLASSMORPHISM)
       ======================================================= */
    .page-wrapper { padding-top: 140px; flex-grow: 1; padding-bottom: 80px; position: relative; z-index: 2; overflow: hidden;}
    
    .testimonial-card { 
        background: rgba(15, 23, 42, 0.6); 
        backdrop-filter: blur(16px); 
        -webkit-backdrop-filter: blur(16px);
        border: 1px solid rgba(255, 255, 255, 0.08); 
        border-radius: 24px; 
        padding: 40px 30px; 
        height: 100%;
        display: flex;
        flex-direction: column;
        transition: all 0.5s ease;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(0,0,0,0.3);
    }
    
    /* Efek Pantulan Cahaya Kaca (Shine/Glare) */
    .testimonial-card::before {
        content: '';
        position: absolute;
        top: 0; left: -150%;
        width: 50%; height: 100%;
        background: linear-gradient(to right, rgba(255,255,255,0) 0%, rgba(255,255,255,0.08) 50%, rgba(255,255,255,0) 100%);
        transform: skewX(-25deg);
        transition: all 0.7s ease;
        z-index: 2;
        pointer-events: none;
    }

    /* Saat Kursor Diarahkan (HOVER) */
    .testimonial-card:hover { 
        transform: translateY(-10px); 
        background: rgba(30, 41, 59, 0.7); /* Background kaca jadi lebih terang */
        backdrop-filter: blur(24px); /* Efek blur ditambah */
        -webkit-backdrop-filter: blur(24px);
        border-color: rgba(0, 242, 254, 0.5); /* Pinggiran kaca nyala biru */
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.7), inset 0 0 20px rgba(0, 242, 254, 0.15); /* Cahaya glow di dalam dan luar */
    }

    /* Trigger animasi cahaya lewat */
    .testimonial-card:hover::before {
        left: 150%;
    }

    /* Ikon Kutipan Air (Watermark Quote) */
    .quote-watermark {
        position: absolute;
        top: 20px;
        right: 20px;
        font-size: 5rem;
        color: rgba(255, 255, 255, 0.03);
        z-index: 0;
        transition: 0.5s ease;
    }
    .testimonial-card:hover .quote-watermark {
        color: rgba(0, 242, 254, 0.1);
        transform: scale(1.1) rotate(10deg);
    }

    .testimonial-content { position: relative; z-index: 1; flex-grow: 1; }
    
    .testimonial-text { 
        font-size: 1.05rem; 
        line-height: 1.8; 
        color: var(--text-dim); 
        font-style: italic; 
        margin-bottom: 30px;
        transition: 0.3s ease;
    }
    .testimonial-card:hover .testimonial-text {
        color: #fff; /* Teks makin terang saat disentuh kursor */
    }

    .rating-stars { color: #f59e0b; font-size: 0.9rem; margin-bottom: 15px; }

    /* Info Pengguna */
    .user-info { display: flex; align-items: center; gap: 15px; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 20px; transition: 0.3s;}
    .testimonial-card:hover .user-info { border-top-color: rgba(0, 242, 254, 0.2); }
    
    .user-avatar { width: 50px; height: 50px; border-radius: 50%; object-fit: cover; border: 2px solid rgba(255,255,255,0.1); transition: 0.3s;}
    .testimonial-card:hover .user-avatar { border-color: #00f2fe; box-shadow: 0 0 10px rgba(0,242,254,0.4); } /* Foto ikut nyala */
    
    .user-details h6 { color: #fff; font-weight: 700; margin: 0 0 3px 0; font-size: 1rem;}
    .user-details p { color: var(--accent-cyan); font-size: 0.8rem; margin: 0; font-weight: 600;}

    /* Badge Platform */
    .platform-badge {
        position: absolute;
        top: 30px;
        left: 30px;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 6px;
        z-index: 1;
        transition: 0.3s;
    }
    .badge-wa { background: rgba(37, 211, 102, 0.1); color: #25D366; border: 1px solid rgba(37, 211, 102, 0.3); }
    .badge-tele { background: rgba(34, 158, 217, 0.1); color: #229ED9; border: 1px solid rgba(34, 158, 217, 0.3); }
    .badge-omni { background: rgba(6, 104, 225, 0.1); color: #4facfe; border: 1px solid rgba(6, 104, 225, 0.3); }

    .testimonial-card:hover .badge-wa { background: rgba(37, 211, 102, 0.2); box-shadow: 0 0 10px rgba(37, 211, 102, 0.3);}
    .testimonial-card:hover .badge-tele { background: rgba(34, 158, 217, 0.2); box-shadow: 0 0 10px rgba(34, 158, 217, 0.3);}
    .testimonial-card:hover .badge-omni { background: rgba(6, 104, 225, 0.2); box-shadow: 0 0 10px rgba(6, 104, 225, 0.3);}

    @media (max-width: 991px) {
        .mobile-slider { display: flex; flex-wrap: nowrap; overflow-x: auto; overflow-y: hidden; scroll-snap-type: x mandatory; padding-bottom: 20px; -webkit-overflow-scrolling: touch; scrollbar-width: none; }
        .mobile-slider::-webkit-scrollbar { display: none; }
        .mobile-slider > .col-lg-4 { flex: 0 0 90%; max-width: 90%; scroll-snap-align: center; }
        .testimonial-card { padding: 30px 25px; }
        .platform-badge { top: 20px; left: 20px; }
        .quote-watermark { top: 10px; right: 10px; font-size: 4rem; }
    }
</style>

<div class="page-wrapper">
    <div class="container">
        <div class="text-center mb-5 pb-4">
            <h6 class="fw-bold text-uppercase mb-2 text-gradient-purple" data-aos="fade-down" data-aos-duration="800" style="letter-spacing: 1px;">BUKTI NYATA PELANGGAN</h6>
            <h1 class="fw-bold mb-3 fs-1" data-aos="fade-up" data-aos-delay="200" data-aos-duration="800">Apa Kata Mereka?</h1>
            <p class="mx-auto mb-3 text-dim" data-aos="fade-up" data-aos-delay="400" data-aos-duration="800" style="max-width: 600px; line-height: 1.8;">Bukan sekadar janji. Ribuan pebisnis dan pemasar digital telah membuktikan efektivitas sistem otomatisasi MazzBot.</p>
            <div class="d-lg-none text-info small mt-3" data-aos="fade-in" data-aos-delay="600"><i class="fa-solid fa-arrows-left-right me-2"></i>Geser ke samping</div>
        </div>
        
        <div class="row g-4 justify-content-center mobile-slider">
            
            <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="200" data-aos-duration="1000">
                <div class="testimonial-card">
                    <i class="fa-solid fa-quote-right quote-watermark"></i>
                    <div class="platform-badge badge-wa">
                        <i class="fa-brands fa-whatsapp fs-6"></i> WhatsApp API
                    </div>
                    
                    <div class="testimonial-content mt-5">
                        <div class="rating-stars">
                            <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                        </div>
                        <p class="testimonial-text">"Wah gila min, pakai fitur Facebook Ads dari panel MazzBot gampang banget. Teks iklannya otomatis pakai AI Copywriter. Omset naik drastis, ROAS aman! Nyesel gak pakai dari dulu 🔥"</p>
                    </div>
                    
                    <div class="user-info">
                        <img src="https://ui-avatars.com/api/?name=Rizky&background=25D366&color=fff&font-size=0.4" class="user-avatar" alt="Rizky">
                        <div class="user-details">
                            <h6>Rizky Setiawan</h6>
                            <p>Owner TopUp Store</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="400" data-aos-duration="1000">
                <div class="testimonial-card">
                    <i class="fa-solid fa-quote-right quote-watermark"></i>
                    <div class="platform-badge badge-tele">
                        <i class="fa-brands fa-telegram fs-6"></i> Telegram Userbot
                    </div>
                    
                    <div class="testimonial-content mt-5">
                        <div class="rating-stars">
                            <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                        </div>
                        <p class="testimonial-text">"Admin, aku abis blast promo baju ke 5.000 kontak kok WA aku aman ya ga kena banned? Ternyata karena ada Filter Nomor Aktif & Smart Delay. Asli tools ini nyelamatin bisnis olshop aku banget! 🙏"</p>
                    </div>
                    
                    <div class="user-info">
                        <img src="https://ui-avatars.com/api/?name=Siska&background=229ED9&color=fff&font-size=0.4" class="user-avatar" alt="Siska">
                        <div class="user-details">
                            <h6>Siska Amalia</h6>
                            <p>Founder Fashion Olshop</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="600" data-aos-duration="1000">
                <div class="testimonial-card">
                    <i class="fa-solid fa-quote-right quote-watermark"></i>
                    <div class="platform-badge badge-omni">
                        <i class="fa-brands fa-meta fs-6"></i> Omnichannel Ads
                    </div>
                    
                    <div class="testimonial-content mt-5">
                        <div class="rating-stars">
                            <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                        </div>
                        <p class="testimonial-text">"Gile cuma 300rb dapet WA, Tele, plus Akses Ads Studio. Tools lain jual pisah jutaan! Semuanya nyatu di Live Chat VIP. Tim CS ku seneng banget kerjanya makin efisien. Sangat worth it parah ⭐️"</p>
                    </div>
                    
                    <div class="user-info">
                        <img src="https://ui-avatars.com/api/?name=Bima&background=0084ff&color=fff&font-size=0.4" class="user-avatar" alt="Bima">
                        <div class="user-details">
                            <h6>Bima Nugraha</h6>
                            <p>Digital Marketing Agency</p>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<?php require_once 'footer_public.php'; ?>