<?php include 'slider_partner.php'; ?>
    
    <style>
        /* =======================================================
           CSS SULTAN: FOOTER PUBLIC & MODAL PREMIUM (GOOGLE COMPLIANT)
           ======================================================= */
        .footer-fat { 
            background: #020617; 
            border-top: 1px solid rgba(255,255,255,0.05); 
            padding-top: 80px; 
            padding-bottom: 20px; 
            position: relative; 
            z-index: 10; 
            overflow: hidden;
        }
        
        /* Cahaya Latar Footer */
        .footer-fat::before {
            content: ''; position: absolute; bottom: 0; left: 50%; transform: translateX(-50%);
            width: 600px; height: 300px; background: radial-gradient(circle, rgba(0, 242, 254, 0.05) 0%, transparent 70%);
            filter: blur(40px); z-index: -1; pointer-events: none;
        }

        .footer-heading { color: #fff; font-weight: 800; font-size: 1.15rem; margin-bottom: 25px; letter-spacing: 0.5px; text-transform: uppercase; }
        
        .footer-link { color: #94a3b8; transition: all 0.3s ease; text-decoration: none; font-size: 0.95rem; display: inline-block; margin-bottom: 12px; position: relative; }
        .footer-link:hover { color: #00f2fe; transform: translateX(8px); }
        
        /* Ikon Sosial Media Premium */
        .footer-social { display: flex; gap: 15px; margin-top: 25px; }
        .footer-social a { 
            width: 45px; height: 45px; border-radius: 12px; 
            background: rgba(255,255,255,0.03); display: flex; align-items: center; justify-content: center; 
            color: #94a3b8; transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); 
            border: 1px solid rgba(255,255,255,0.08); font-size: 1.2rem;
        }
        .footer-social a:hover { 
            background: linear-gradient(135deg, #00f2fe 0%, #4facfe 100%); 
            color: #fff; border-color: transparent; 
            transform: translateY(-5px) rotate(8deg); 
            box-shadow: 0 10px 20px rgba(0, 242, 254, 0.4); 
        }
        
        .footer-bottom { border-top: 1px solid rgba(255,255,255,0.05); padding-top: 25px; margin-top: 50px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
        
        /* Kotak Call To Action (CTA) */
        .footer-cta-box { 
            background: linear-gradient(145deg, rgba(15, 23, 42, 0.8) 0%, rgba(2, 6, 23, 0.9) 100%); 
            backdrop-filter: blur(20px);
            border: 1px solid rgba(0, 242, 254, 0.2); 
            border-radius: 24px; 
            padding: 40px; 
            margin-bottom: 60px; 
            display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 25px; 
            box-shadow: 0 20px 40px rgba(0,0,0,0.5), 0 0 40px rgba(0, 242, 254, 0.08);
            transform: translateY(-30px);
            transition: 0.4s;
        }
        .footer-cta-box:hover { transform: translateY(-35px); box-shadow: 0 30px 50px rgba(0,0,0,0.6), 0 0 60px rgba(0, 242, 254, 0.15); border-color: rgba(0, 242, 254, 0.4); }
        
        /* =========================================
           UPGRADE MODAL / POPUP SULTAN ANIMATION
           ========================================= */
        .modal-glass-public { 
            background: rgba(15, 23, 42, 0.85) !important; 
            backdrop-filter: blur(30px) saturate(150%); 
            -webkit-backdrop-filter: blur(30px) saturate(150%); 
            background-image: radial-gradient(circle at top right, rgba(0, 242, 254, 0.15) 0%, transparent 60%),
                              radial-gradient(circle at bottom left, rgba(59, 130, 246, 0.1) 0%, transparent 60%) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important; 
            border-radius: 32px !important; 
            box-shadow: 0 40px 100px -20px rgba(0,0,0,0.9) !important; 
            overflow: hidden;
        }
        
        /* Logo Center di Popup */
        .logo-modal-container {
            width: 100px; height: 100px; 
            border-radius: 50%; overflow: hidden; 
            margin: 0 auto 20px; 
            border: 3px solid rgba(255, 255, 255, 0.5); 
            box-shadow: 0 15px 35px rgba(0, 242, 254, 0.3); 
            background: #fff;
            position: relative;
            z-index: 2;
            animation: floatLogo 4s ease-in-out infinite;
        }
        .logo-modal-container img { width: 100%; height: 100%; object-fit: cover; }
        @keyframes floatLogo { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-10px); } }
        
        /* Cahaya di belakang logo */
        .modal-ambient-glow {
            position: absolute; top: 15%; left: 50%; transform: translate(-50%, -50%);
            width: 180px; height: 180px; 
            background: radial-gradient(circle, rgba(0, 242, 254, 0.25) 0%, transparent 70%); 
            filter: blur(25px); z-index: 1; border-radius: 50%;
        }

        /* Animasi Slide-up untuk konten popup */
        @keyframes slideUpModal {
            0% { transform: translateY(30px); opacity: 0; }
            100% { transform: translateY(0); opacity: 1; }
        }
        .modal.show .anim-1 { animation: slideUpModal 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards; animation-delay: 0.1s; opacity: 0; }
        .modal.show .anim-2 { animation: slideUpModal 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards; animation-delay: 0.2s; opacity: 0; }
        .modal.show .anim-3 { animation: slideUpModal 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards; animation-delay: 0.3s; opacity: 0; }

        /* Tombol Kontak (WA, TG, EMAIL) Gaya Sultan */
        .btn-chat-public {
            border-radius: 18px; font-weight: 800; letter-spacing: 0.5px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative; overflow: hidden; border: 1px solid rgba(255,255,255,0.1);
            color: white !important; font-size: 1rem;
        }
        
        .btn-wa-public { background: linear-gradient(135deg, #10b981 0%, #047857 100%); box-shadow: 0 10px 25px rgba(16, 185, 129, 0.25); }
        .btn-wa-public:hover { transform: translateY(-4px); background: linear-gradient(135deg, #34d399 0%, #059669 100%); box-shadow: 0 15px 35px rgba(16, 185, 129, 0.5); border-color: rgba(255,255,255,0.3); }
        
        .btn-tg-public { background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); box-shadow: 0 10px 25px rgba(59, 130, 246, 0.25); }
        .btn-tg-public:hover { transform: translateY(-4px); background: linear-gradient(135deg, #60a5fa 0%, #2563eb 100%); box-shadow: 0 15px 35px rgba(59, 130, 246, 0.5); border-color: rgba(255,255,255,0.3); }
        
        .btn-em-public { background: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%); box-shadow: 0 10px 25px rgba(239, 68, 68, 0.25); }
        .btn-em-public:hover { transform: translateY(-4px); background: linear-gradient(135deg, #f87171 0%, #dc2626 100%); box-shadow: 0 15px 35px rgba(239, 68, 68, 0.5); border-color: rgba(255,255,255,0.3); }
        
        /* Tombol Close Kustom */
        .btn-close-ultra {
            background: rgba(255,255,255,0.05); border-radius: 50%; width: 38px; height: 38px;
            display: flex; align-items: center; justify-content: center; color: #94a3b8;
            border: 1px solid rgba(255,255,255,0.05); transition: 0.3s; cursor: pointer;
        }
        .btn-close-ultra:hover { background: rgba(239, 68, 68, 0.2); color: #f87171; border-color: rgba(239, 68, 68, 0.3); transform: rotate(90deg); }
    </style>
    
    <footer class="footer-fat" data-aos="fade-in" data-aos-duration="1000">
        <div class="container relative-z">
            
            <div class="footer-cta-box" data-aos="zoom-in" data-aos-delay="200">
                <div>
                    <h3 class="fw-bolder text-white mb-2" style="letter-spacing: -0.5px;">Siap meroketkan penjualan Anda?</h3>
                    <p class="text-secondary mb-0 fs-6">Bergabunglah dengan ribuan marketer yang sudah membuktikannya.</p>
                </div>
                <div>
                    <a href="paket_harga.php" class="btn fw-bold px-5 py-3 text-dark" style="background: linear-gradient(135deg, #00f2fe 0%, #4facfe 100%); border-radius: 16px; box-shadow: 0 10px 20px rgba(0, 242, 254, 0.3); transition: 0.3s;" onmouseover="this.style.transform='scale(1.05)';" onmouseout="this.style.transform='scale(1)';"><i class="fa-solid fa-rocket me-2"></i> Langganan Sekarang</a>
                </div>
            </div>

            <div class="row g-5">
                <div class="col-lg-4 col-md-6 pr-lg-5">
                    <img src="<?= isset($logo_url) ? $logo_url : 'https://dqstore20.wordpress.com/wp-content/uploads/2026/04/f6b00655-f303-44b4-b562-589679295851.jpg' ?>" alt="MazzBot Logo" style="height: 50px; border-radius: 10px; margin-bottom: 25px; box-shadow: 0 5px 15px rgba(0,0,0,0.5);">
                    <p class="text-secondary" style="line-height: 1.8; font-size: 0.95rem;">MazzBot adalah platform All-in-One yang menggabungkan kecerdasan buatan, broadcast chat, dan manajemen iklan (Omnichannel) untuk membantu UMKM & Agensi mendominasi pasar digital.</p>
                    <div class="footer-social">
                        <a href="#"><i class="fa-brands fa-instagram"></i></a>
                        <a href="#"><i class="fa-brands fa-facebook-f"></i></a>
                        <a href="#"><i class="fa-brands fa-youtube"></i></a>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-6">
                    <h6 class="footer-heading">Navigasi</h6>
                    <a href="index.php" class="footer-link">Beranda Utama</a><br>
                    <a href="fitur.php" class="footer-link">Fitur & Layanan</a><br>
                    <a href="cara_kerja.php" class="footer-link">Alur Kerja</a><br>
                    <a href="testimoni.php" class="footer-link">Testimoni Klien</a><br>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <h6 class="footer-heading">Bantuan & Legal</h6>
                    <a href="paket_harga.php" class="footer-link">Paket Berlangganan</a><br>
                    <a href="kebijakan-privasi.php" class="footer-link">Kebijakan Privasi</a><br>
                    <a href="syarat-ketentuan.php" class="footer-link">Syarat & Ketentuan</a><br>
                    <a href="panduan-penghapusan-data.php" class="footer-link">Penghapusan Data</a><br>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <h6 class="footer-heading">Kontak Perusahaan</h6>
                    <ul class="list-unstyled text-secondary mb-4" style="font-size: 0.95rem; line-height: 1.8;">
                        <li class="mb-2"><i class="fa-solid fa-building text-info me-2"></i> MazzBot Auto Marketing</li>
                        <li class="mb-2"><i class="fa-solid fa-map-location-dot text-info me-2"></i> Jakarta Selatan, Indonesia</li>
                        <li class="mb-2"><i class="fa-solid fa-envelope text-info me-2"></i> admin@mazzbot.xyz</li>
                    </ul>
                    <button type="button" class="btn btn-outline-info rounded-pill w-100 fw-bold py-2" style="border-width: 2px; transition: 0.3s;" data-bs-toggle="modal" data-bs-target="#modalSupport" onmouseover="this.style.boxShadow='0 5px 15px rgba(0, 242, 254, 0.3)';">
                        <i class="fa-solid fa-headset me-2"></i> Pusat Bantuan
                    </button>
                </div>
            </div>
            
            <div class="footer-bottom">
                <div class="text-secondary small fw-bold">&copy; <?= date('Y') ?> MazzBot Auto Marketing. Hak Cipta Dilindungi.</div>
                <div class="text-secondary small fw-bold">Dibuat dengan <i class="fa-solid fa-heart text-danger mx-1"></i> di Indonesia</div>
            </div>
        </div>
    </footer>

    <div class="modal fade" id="modalSupport" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 420px;">
            <div class="modal-content modal-glass-public text-white position-relative">
                
                <div class="modal-header border-0 pb-0 pt-4 px-4 z-index-3 d-flex justify-content-end">
                    <div class="btn-close-ultra" data-bs-dismiss="modal" aria-label="Close">
                        <i class="fa-solid fa-xmark fs-5"></i>
                    </div>
                </div>
                
                <div class="modal-body text-center pt-0 pb-5 px-4 position-relative">
                    
                    <div class="modal-ambient-glow"></div>
                    
                    <div class="logo-modal-container anim-1">
                        <img src="<?= isset($logo_url) ? $logo_url : 'https://dqstore20.wordpress.com/wp-content/uploads/2026/04/f6b00655-f303-44b4-b562-589679295851.jpg' ?>" alt="MazzBot Logo">
                    </div>
                    
                    <h3 class="fw-bolder text-white mb-2 position-relative anim-1" style="letter-spacing: -0.5px; z-index: 2;">Pusat Bantuan</h3>
                    <p class="text-secondary small mb-4 position-relative anim-1" style="z-index: 2; font-size: 0.95rem; line-height: 1.6;">Pilih jalur komunikasi yang paling nyaman untuk Anda. Tim CS kami merespons dalam hitungan menit.</p>
                    
                    <div class="d-flex flex-column gap-3 position-relative" style="z-index: 2;">
                        <a href="https://wa.me/855966058391?text=Halo%20Admin%20MazzBot,%20saya%20butuh%20bantuan..." target="_blank" class="btn w-100 py-3 d-flex align-items-center justify-content-center gap-3 btn-chat-public btn-wa-public anim-1">
                            <i class="fa-brands fa-whatsapp fs-4"></i> Chat via WhatsApp
                        </a>
                        
                        <a href="https://t.me/mazzdq1520" target="_blank" class="btn w-100 py-3 d-flex align-items-center justify-content-center gap-3 btn-chat-public btn-tg-public anim-2">
                            <i class="fa-brands fa-telegram fs-4"></i> Chat via Telegram
                        </a>
                        
                        <a href="mailto:admin@mazzbot.xyz?subject=Bantuan%20MazzBot" class="btn w-100 py-3 d-flex align-items-center justify-content-center gap-3 btn-chat-public btn-em-public anim-3">
                            <i class="fa-solid fa-envelope fs-4"></i> Email (admin@mazzbot.xyz)
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init({ once: true, offset: 50, duration: 800, easing: 'ease-out-cubic' });
    </script>
</body>
</html>