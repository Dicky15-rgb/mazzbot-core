<?php
session_start();
require_once 'koneksi.php'; 
include 'header_public.php'; 
?>

<style>
    /* =======================================================
       CSS HERO SECTION & MOCKUP CAROUSEL
       ======================================================= */
    .hero-section { padding: 150px 0 60px; flex-grow: 1; display: flex; align-items: center; position: relative; overflow: hidden; }
    
    .badge-pro { background: rgba(0, 242, 254, 0.1); color: var(--accent-cyan); border: 1px solid rgba(0, 242, 254, 0.4); padding: 8px 20px; border-radius: 30px; font-size: 0.85rem; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; margin-bottom: 25px; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 0 20px rgba(0, 242, 254, 0.2); }
    .badge-pro i { color: #f59e0b; font-size: 1.1rem; }

    .btn-pulse { position: relative; animation: pulseShadow 2s infinite; }
    @keyframes pulseShadow { 0% { box-shadow: 0 0 0 0 rgba(0, 242, 254, 0.7); } 70% { box-shadow: 0 0 0 15px rgba(0, 242, 254, 0); } 100% { box-shadow: 0 0 0 0 rgba(0, 242, 254, 0); } }

    /* Avatar Social Proof */
    .user-avatars { display: flex; justify-content: center; align-items: center; margin-top: 35px; gap: 15px;}
    .avatar-group { display: flex; }
    .avatar-group img { width: 40px; height: 40px; border-radius: 50%; border: 3px solid #040914; margin-left: -15px; transition: 0.3s; cursor: pointer; }
    .avatar-group img:hover { transform: translateY(-5px); z-index: 10; border-color: var(--accent-cyan); }
    .avatar-group img:first-child { margin-left: 0; }

    /* Frame Mockup Clean */
    .hero-mockup-container { margin-top: 60px; position: relative; z-index: 2; width: 100%; max-width: 950px; margin-left: auto; margin-right: auto;}
    
    .clean-mockup-frame { 
        background: #0f172a; 
        border-radius: 16px; 
        border: 1px solid rgba(255,255,255,0.08); 
        box-shadow: 0 30px 80px rgba(0,0,0,0.8), 0 0 50px rgba(0,242,254,0.15); 
        transition: all 0.5s ease; 
        animation: floatMockup 6s ease-in-out infinite; 
        overflow: hidden; 
        position: relative;
    }
    .clean-mockup-frame:hover { 
        transform: translateY(-5px); 
        box-shadow: 0 40px 100px rgba(0,0,0,0.95), 0 0 80px rgba(0,242,254,0.3); 
    }
    
    .carousel-inner { aspect-ratio: 16/9; background: #000; }
    .carousel-item img { object-fit: cover; width: 100%; height: 100%; }

    /* Indikator Titik-titik Slider */
    .carousel-indicators { margin-bottom: 15px; }
    .carousel-indicators [data-bs-target] { width: 10px; height: 10px; border-radius: 50%; background-color: rgba(255,255,255,0.5); border: none; margin: 0 5px; transition: 0.3s; }
    .carousel-indicators .active { background-color: #00f2fe; width: 25px; border-radius: 10px; }

    /* Panah Kiri Kanan */
    .carousel-control-prev, .carousel-control-next { width: 10%; opacity: 0; transition: 0.4s; }
    .clean-mockup-frame:hover .carousel-control-prev, .clean-mockup-frame:hover .carousel-control-next { opacity: 1; }
    .carousel-control-prev-icon, .carousel-control-next-icon { background-color: rgba(0,0,0,0.6); border-radius: 50%; padding: 25px; background-size: 50%; }

    .carousel-caption-glass { background: rgba(15, 23, 42, 0.75); backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; bottom: 40px; left: 5%; right: 5%; padding: 15px 20px; text-align: left; }

    @keyframes floatMockup { 0% { transform: translateY(0px); } 50% { transform: translateY(-15px); } 100% { transform: translateY(0px); } }

    @media (max-width: 991px) { 
        .hero-section { padding: 120px 0 40px; } 
        .clean-mockup-frame { transform: none !important; animation: none !important; margin-top: 30px;} 
    }

    /* =======================================================
       CSS SULTAN: LIVE STATS COUNTER
       ======================================================= */
    .glass-stats-wrapper { 
        background: linear-gradient(145deg, rgba(15, 23, 42, 0.8) 0%, rgba(2, 6, 23, 0.9) 100%); 
        backdrop-filter: blur(24px); -webkit-backdrop-filter: blur(24px); 
        border: 1px solid rgba(255, 255, 255, 0.05); 
        border-top: 1px solid rgba(0, 242, 254, 0.4); 
        border-radius: 32px; 
        padding: 50px 20px; 
        box-shadow: 0 30px 60px rgba(0,0,0,0.6), 0 0 40px rgba(0, 242, 254, 0.1); 
        position: relative; overflow: hidden;
    }
    .glass-stats-wrapper::before {
        content: ''; position: absolute; top: -50%; left: 50%; width: 250px; height: 250px;
        background: radial-gradient(circle, rgba(0, 242, 254, 0.25) 0%, transparent 70%);
        transform: translateX(-50%); filter: blur(30px); z-index: 0; pointer-events: none;
    }
    .stat-item { position: relative; z-index: 1; }
    
    .stat-icon-wrap { width: 65px; height: 65px; border-radius: 18px; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; margin: 0 auto 20px; transition: 0.4s; }
    .icon-blue { background: rgba(0, 242, 254, 0.1); color: #00f2fe; border: 1px solid rgba(0, 242, 254, 0.3); box-shadow: 0 0 25px rgba(0, 242, 254, 0.2); }
    .icon-orange { background: rgba(245, 158, 11, 0.1); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.3); box-shadow: 0 0 25px rgba(245, 158, 11, 0.2); }
    .icon-green { background: rgba(16, 185, 129, 0.1); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.3); box-shadow: 0 0 25px rgba(16, 185, 129, 0.2); }
    
    .glass-stats-wrapper:hover .stat-icon-wrap { transform: translateY(-5px) scale(1.05); }
    
    .stat-number { font-size: 3.8rem; font-weight: 800; line-height: 1; margin-bottom: 5px; background: linear-gradient(180deg, #ffffff 0%, #94a3b8 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
    .border-end-md { border-right: 1px dashed rgba(255,255,255,0.1); }
    @media (max-width: 767px) { .border-end-md { border-right: none; border-bottom: 1px dashed rgba(255,255,255,0.1); padding-bottom: 30px; margin-bottom: 30px !important; } }

    /* =======================================================
       CSS SULTAN: F.A.Q ACCORDION GLASSMORPHISM
       ======================================================= */
    .custom-accordion .accordion-item { 
        background: rgba(15, 23, 42, 0.4); backdrop-filter: blur(16px); 
        border: 1px solid rgba(255, 255, 255, 0.05); 
        border-left: 4px solid rgba(255, 255, 255, 0.1); 
        border-radius: 20px !important; margin-bottom: 20px; overflow: hidden; 
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); 
    }
    .custom-accordion .accordion-item:hover { 
        transform: translateX(10px); 
        border-left-color: #00f2fe; background: rgba(15, 23, 42, 0.7); 
        box-shadow: 0 15px 30px rgba(0,0,0,0.5), 0 0 20px rgba(0, 242, 254, 0.1); 
    }
    .custom-accordion .accordion-button { 
        background: transparent; color: #fff; font-weight: 600; padding: 25px 30px; box-shadow: none; font-size: 1.1rem; 
    }
    .custom-accordion .accordion-button::after { display: none; } 
    .custom-accordion .accordion-button .faq-icon {
        width: 35px; height: 35px; border-radius: 50%; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1);
        display: flex; align-items: center; justify-content: center; font-size: 1rem; transition: 0.4s; margin-left: auto; color: #94a3b8; flex-shrink: 0;
    }
    .custom-accordion .accordion-button:not(.collapsed) .faq-icon {
        background: #00f2fe; color: #000; transform: rotate(45deg); 
        border-color: #00f2fe; box-shadow: 0 0 15px rgba(0,242,254,0.5);
    }
    .custom-accordion .accordion-button:not(.collapsed) { 
        color: #00f2fe; background: linear-gradient(90deg, rgba(0, 242, 254, 0.05) 0%, transparent 100%); border-bottom: 1px solid rgba(255,255,255,0.05); 
    }
    .custom-accordion .accordion-body { color: #cbd5e1; padding: 0 30px 25px 30px; line-height: 1.8; font-size: 1rem; border-top: none; }
</style>

<section class="hero-section text-center">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div data-aos="fade-down" data-aos-duration="1000">
                    <div class="badge-pro"><i class="fa-solid fa-bolt"></i> Platform Pemasaran All-in-One</div>
                </div>
                
                <h1 class="hero-title" data-aos="fade-up" data-aos-delay="200" style="font-size: clamp(2.5rem, 5vw, 4.5rem); font-weight: 800; margin-bottom: 25px; line-height: 1.2;">
                    Tingkatkan Omset dengan <br><span class="text-gradient">Automasi & Smart Ads</span>
                </h1>
                
                <p class="fs-5 mb-4 mx-auto" data-aos="fade-up" data-aos-delay="400" style="max-width: 750px; color: var(--text-dim); line-height: 1.8;">
                    MazzBot menggabungkan kekuatan Broadcast WhatsApp, Telegram Userbot, AI Copywriter, dan Ads Manager (Google, Meta, TikTok, Shopee) dalam satu dashboard canggih.
                </p>
                
                <div class="d-flex justify-content-center gap-3 flex-wrap" data-aos="fade-up" data-aos-delay="600">
                    <a href="paket_harga.php" class="btn-gradient btn-pulse fs-6 px-4 py-3"><i class="fa-solid fa-rocket me-2"></i> Mulai Dominasi Sekarang</a>
                    <a href="fitur.php" class="btn-glass fs-6 px-4 py-3"><i class="fa-solid fa-layer-group me-2"></i> Lihat Cara Kerjanya</a>
                </div>

                <div class="user-avatars" data-aos="fade-up" data-aos-delay="700">
                    <div class="avatar-group">
                        <img src="https://ui-avatars.com/api/?name=Budi&background=0d6efd&color=fff" title="Budi - Agensi Ads">
                        <img src="https://ui-avatars.com/api/?name=Siska&background=10b981&color=fff" title="Siska - Olshop Fashion">
                        <img src="https://ui-avatars.com/api/?name=Agus&background=f59e0b&color=fff" title="Agus - TopUp Game">
                        <img src="https://ui-avatars.com/api/?name=Rina&background=8b5cf6&color=fff" title="Rina - Affiliate Marketer">
                    </div>
                    <div class="text-start" style="line-height: 1.2;">
                        <div class="fw-bold" style="color: #fff; font-size: 0.9rem;">Dipercaya 1.200+ Marketer</div>
                        <div style="color: #f59e0b; font-size: 0.8rem;">
                            <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                        </div>
                    </div>
                </div>

                <div class="hero-mockup-container" data-aos="zoom-in-up" data-aos-delay="800">
                    <div class="clean-mockup-frame">
                        
                        <div id="heroBannerSlider" class="carousel slide" data-bs-ride="carousel" data-bs-interval="4000" data-bs-pause="hover">
                            
                            <?php
                            // Ambil banner aktif dari database
                            $q_banner_front = $conn->query("SELECT * FROM banner_promo WHERE is_active = 1 ORDER BY urutan ASC");
                            $total_banners = $q_banner_front ? $q_banner_front->num_rows : 0;
                            ?>

                            <?php if ($total_banners > 1): ?>
                            <div class="carousel-indicators">
                                <?php for ($i = 0; $i < $total_banners; $i++): ?>
                                    <button type="button" data-bs-target="#heroBannerSlider" data-bs-slide-to="<?= $i ?>" class="<?= $i == 0 ? 'active' : '' ?>" aria-current="<?= $i == 0 ? 'true' : 'false' ?>" aria-label="Slide <?= $i + 1 ?>"></button>
                                <?php endfor; ?>
                            </div>
                            <?php endif; ?>

                            <div class="carousel-inner">
                                <?php
                                if ($total_banners > 0) {
                                    $is_first = true;
                                    // Reset pointer agar bisa di-fetch ulang
                                    $q_banner_front->data_seek(0);
                                    while ($banner = $q_banner_front->fetch_assoc()) {
                                        $active_class = $is_first ? 'active' : '';
                                        echo '<div class="carousel-item ' . $active_class . '" style="height: 100%;">';
                                        echo '<img src="' . htmlspecialchars($banner['image_url']) . '" alt="MazzBot Promo">';
                                        
                                        if (!empty($banner['title']) || !empty($banner['subtitle'])) {
                                            echo '<div class="carousel-caption d-none d-md-flex flex-column justify-content-center carousel-caption-glass">';
                                            if (!empty($banner['title'])) echo '<h4 class="fw-bold mb-1" style="color: #00f2fe; text-shadow: 0 2px 4px rgba(0,0,0,0.5);">' . htmlspecialchars($banner['title']) . '</h4>';
                                            if (!empty($banner['subtitle'])) echo '<p class="mb-0 text-white" style="font-size: 1rem; text-shadow: 0 1px 2px rgba(0,0,0,0.5);">' . htmlspecialchars($banner['subtitle']) . '</p>';
                                            echo '</div>';
                                        }
                                        echo '</div>';
                                        $is_first = false;
                                    }
                                } else {
                                    // Fallback Default
                                    echo '<div class="carousel-item active" style="height: 100%;">';
                                    echo '<img src="https://dqstore20.wordpress.com/wp-content/uploads/2026/04/image-1.png?w=1024" alt="MazzBot Default">';
                                    echo '</div>';
                                }
                                ?>
                            </div>
                            
                            <?php if ($total_banners > 1): ?>
                            <button class="carousel-control-prev" type="button" data-bs-target="#heroBannerSlider" data-bs-slide="prev">
                                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                <span class="visually-hidden">Previous</span>
                            </button>
                            <button class="carousel-control-next" type="button" data-bs-target="#heroBannerSlider" data-bs-slide="next">
                                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                <span class="visually-hidden">Next</span>
                            </button>
                            <?php endif; ?>

                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</section>

<section class="py-5 position-relative" style="z-index: 5; margin-top: -30px;">
    <div class="container">
        <div class="glass-stats-wrapper" data-aos="fade-up" data-aos-duration="1000">
            <div class="row text-center align-items-center">
                <div class="col-md-4 mb-4 mb-md-0 border-end-md stat-item">
                    <div class="stat-icon-wrap icon-blue"><i class="fa-solid fa-users"></i></div>
                    <div class="d-flex justify-content-center align-items-baseline mb-1">
                        <h2 class="stat-number counter-value mb-0" data-target="1250">0</h2>
                        <span class="fs-2 text-info fw-bold ms-1">+</span>
                    </div>
                    <p class="text-dim small mb-0 fw-bold text-uppercase" style="letter-spacing: 2px;">Pengguna Aktif</p>
                </div>
                <div class="col-md-4 mb-4 mb-md-0 border-end-md stat-item">
                    <div class="stat-icon-wrap icon-orange"><i class="fa-solid fa-comments"></i></div>
                    <div class="d-flex justify-content-center align-items-baseline mb-1">
                        <h2 class="stat-number counter-value mb-0" data-target="5000000">0</h2>
                        <span class="fs-2 text-warning fw-bold ms-1">+</span>
                    </div>
                    <p class="text-dim small mb-0 fw-bold text-uppercase" style="letter-spacing: 2px;">Pesan Terkirim</p>
                </div>
                <div class="col-md-4 stat-item">
                    <div class="stat-icon-wrap icon-green"><i class="fa-solid fa-chart-line"></i></div>
                    <div class="d-flex justify-content-center align-items-baseline mb-1">
                        <span class="fs-2 text-success fw-bold me-1">+</span>
                        <h2 class="stat-number counter-value mb-0" data-target="350">0</h2>
                        <span class="fs-2 text-success fw-bold ms-1">%</span>
                    </div>
                    <p class="text-dim small mb-0 fw-bold text-uppercase" style="letter-spacing: 2px;">Kenaikan ROAS</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5 my-5 position-relative" style="z-index: 2;">
    <div class="container" style="max-width: 850px;">
        <div class="text-center mb-5">
            <h6 class="fw-bold text-uppercase mb-2 text-gradient-purple" data-aos="fade-down" style="letter-spacing: 1px;"><i class="fa-solid fa-circle-question me-2"></i>PUSAT BANTUAN</h6>
            <h2 class="fw-bold mb-3 fs-1 text-white" data-aos="fade-up">Pertanyaan Sering Diajukan</h2>
            <p class="text-dim" data-aos="fade-up" data-aos-delay="200">Masih ragu? Temukan jawaban untuk pertanyaan umum seputar MazzBot di bawah ini.</p>
        </div>

        <div class="accordion custom-accordion" id="accordionFAQ" data-aos="fade-up" data-aos-delay="300">
            <div class="accordion-item">
                <h2 class="accordion-header" id="headingOne">
                    <button class="accordion-button collapsed d-flex align-items-center" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="false" aria-controls="collapseOne">
                        <span class="pe-3">Apakah sistem broadcast WhatsApp aman dari Banned?</span>
                        <div class="faq-icon"><i class="fa-solid fa-plus"></i></div>
                    </button>
                </h2>
                <div id="collapseOne" class="accordion-collapse collapse" aria-labelledby="headingOne" data-bs-parent="#accordionFAQ">
                    <div class="accordion-body">
                        Ya, sangat aman! MazzBot dilengkapi dengan fitur <b class="text-white">Smart Delay</b> dan <b class="text-white">Filter Nomor Aktif</b> yang membuat pengiriman pesan terlihat natural seperti diketik manual oleh manusia, sehingga meminimalisir risiko terdeteksi sebagai spam oleh sistem WhatsApp.
                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h2 class="accordion-header" id="headingTwo">
                    <button class="accordion-button collapsed d-flex align-items-center" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo">
                        <span class="pe-3">Apakah saya perlu menginstal aplikasi di PC/Laptop?</span>
                        <div class="faq-icon"><i class="fa-solid fa-plus"></i></div>
                    </button>
                </h2>
                <div id="collapseTwo" class="accordion-collapse collapse" aria-labelledby="headingTwo" data-bs-parent="#accordionFAQ">
                    <div class="accordion-body">
                        Tidak perlu! MazzBot adalah <b class="text-white">Sistem Berbasis Cloud (Web-Based)</b>. Anda cukup login melalui browser di PC atau Smartphone. Anda bahkan bisa mematikan perangkat Anda, dan sistem otomatisasi kami akan tetap berjalan 24/7 di server kami.
                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h2 class="accordion-header" id="headingThree">
                    <button class="accordion-button collapsed d-flex align-items-center" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree">
                        <span class="pe-3">Apakah AI Copywriter bisa menyesuaikan gaya bahasa?</span>
                        <div class="faq-icon"><i class="fa-solid fa-plus"></i></div>
                    </button>
                </h2>
                <div id="collapseThree" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#accordionFAQ">
                    <div class="accordion-body">
                        Tentu saja. Fitur AI Copywriter PRO kami ditenagai oleh <b class="text-white">Gemini AI</b>. Anda dapat mengatur <i>tone</i> promosi sesuai target pasar Anda, mulai dari gaya bahasa formal, kasual, santai, hingga bahasa yang memicu FOMO (Fear Of Missing Out).
                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h2 class="accordion-header" id="headingFour">
                    <button class="accordion-button collapsed d-flex align-items-center" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFour" aria-expanded="false" aria-controls="collapseFour">
                        <span class="pe-3">Berapa akun platform yang bisa dihubungkan di fitur Omnichannel?</span>
                        <div class="faq-icon"><i class="fa-solid fa-plus"></i></div>
                    </button>
                </h2>
                <div id="collapseFour" class="accordion-collapse collapse" aria-labelledby="headingFour" data-bs-parent="#accordionFAQ">
                    <div class="accordion-body">
                        Tergantung pada paket langganan Anda. Untuk <b>Paket PRO</b>, Anda dapat menghubungkan 1 akun untuk masing-masing platform (Meta, Google, TikTok, Shopee). Sedangkan untuk <b class="text-warning">Paket VIP SULTAN</b>, Anda dapat menggunakan sistem Multi-Akun tanpa batasan.
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        // Script Slider Banner Depan
        var myCarousel = document.querySelector('#heroBannerSlider');
        if(myCarousel) {
            new bootstrap.Carousel(myCarousel, {
                interval: 4000, 
                ride: 'carousel',
                pause: 'hover' 
            });
        }

        // Script Animasi Counter Angka Berjalan
        const counters = document.querySelectorAll('.counter-value');
        const speed = 80; // Kecepatan hitung (makin kecil makin cepat)

        const animateCount = (counter) => {
            const updateCount = () => {
                const target = +counter.getAttribute('data-target');
                const count = +counter.innerText.replace(/\./g, ''); 
                const inc = target / speed;

                if (count < target) {
                    counter.innerText = Math.ceil(count + inc).toLocaleString('id-ID');
                    setTimeout(updateCount, 30);
                } else {
                    counter.innerText = target.toLocaleString('id-ID');
                }
            };
            updateCount();
        };

        // Jalankan saat layar di-scroll ke arah angka stats
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    animateCount(entry.target);
                    observer.unobserve(entry.target); // Hanya jalan sekali
                }
            });
        }, { threshold: 0.5 });

        counters.forEach(counter => observer.observe(counter));
    });
</script>

<?php include 'footer_public.php'; ?>