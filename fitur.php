<?php require_once 'header_public.php'; ?>

<style>
    .page-wrapper { padding-top: 130px; flex-grow: 1; padding-bottom: 60px; position: relative; z-index: 1; }
    
    .glass-card { 
        background: var(--card-glass); 
        backdrop-filter: blur(16px); 
        border: 1px solid var(--card-border); 
        border-radius: 20px; 
        padding: 35px; 
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); /* Efek memantul */
        cursor: pointer;
        position: relative;
        overflow: hidden;
    }
    
    /* Cahaya Sorot saat dihover */
    .glass-card::before {
        content: ''; position: absolute; top: 0; left: -100%; width: 50%; height: 100%;
        background: linear-gradient(to right, transparent, rgba(255,255,255,0.1), transparent);
        transform: skewX(-20deg); transition: 0.5s;
    }
    
    .glass-card:hover { 
        transform: translateY(-10px); 
        border-color: rgba(0, 242, 254, 0.4); 
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.6), 0 0 20px rgba(0, 242, 254, 0.1); 
    }
    .glass-card:hover::before { left: 200%; }
    
    .icon-wrap { 
        width: 65px; height: 65px; border-radius: 18px; 
        background: rgba(0, 242, 254, 0.1); 
        display: flex; align-items: center; justify-content: center; 
        font-size: 2rem; color: #00f2fe; margin-bottom: 25px; 
        border: 1px solid rgba(0, 242, 254, 0.2); transition: 0.4s;
    }
    .glass-card:hover .icon-wrap { box-shadow: 0 0 25px currentColor; transform: scale(1.1) rotate(5deg); }

    /* CSS Khusus Modal (Popup) */
    .modal-content-glass {
        background: rgba(15, 23, 42, 0.85);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border: 1px solid rgba(0, 242, 254, 0.3);
        border-radius: 24px;
        color: #fff;
        box-shadow: 0 25px 50px rgba(0,0,0,0.8), inset 0 1px 0 rgba(255,255,255,0.1);
    }
    .modal-header { border-bottom: 1px solid rgba(255,255,255,0.05); padding: 25px 30px; }
    .modal-body { padding: 30px; }
    .modal-footer { border-top: 1px solid rgba(255,255,255,0.05); padding: 20px 30px; }
    .btn-close-white { filter: invert(1) grayscale(100%) brightness(200%); opacity: 0.8; transition: 0.3s; }
    .btn-close-white:hover { opacity: 1; transform: rotate(90deg); }
    
    .modal-icon-wrap {
        width: 80px; height: 80px; border-radius: 20px;
        display: flex; align-items: center; justify-content: center;
        font-size: 2.5rem; margin: 0 auto 25px auto; border: 2px solid currentColor;
    }
</style>

<div class="page-wrapper">
    <div class="container">
        <div class="text-center mb-5 pb-3">
            <div data-aos="fade-down" data-aos-duration="800">
                <h6 class="fw-bold text-uppercase mb-2 text-gradient" style="letter-spacing: 2px;">FITUR ENTERPRISE KAMI</h6>
                <h1 class="fw-bold mb-3" style="font-size: clamp(2rem, 4vw, 3.5rem);">Mengapa Memilih MazzBot?</h1>
                <p class="text-dim fs-5 mx-auto" style="max-width: 650px;">MazzBot bukan sekadar bot biasa. Ini adalah asisten marketing digital Anda yang bekerja 24/7 tanpa henti. <span class="text-white fw-bold"><br>Klik kartu di bawah ini untuk melihat detail.</span></p>
            </div>
        </div>
        
        <div class="row g-4">
            <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="100">
                <div class="glass-card h-100" data-bs-toggle="modal" data-bs-target="#featureModal" 
                     data-title="Omnichannel Ads Studio" 
                     data-icon="fa-solid fa-bullseye" data-color="text-info border-info"
                     data-desc="Luncurkan dan kelola kampanye iklan Anda di Google Ads, Facebook, Instagram, TikTok, hingga Shopee CPAS dari satu layar panel. <br><br><b>Keunggulan:</b><br><ul><li class='mt-2'>Sinkronisasi API resmi yang aman.</li><li>Monitoring budget terpusat.</li><li>Duplikasi kampanye antar platform hanya dengan 1 kali klik.</li></ul>">
                    <div class="icon-wrap text-info border-info"><i class="fa-solid fa-bullseye"></i></div>
                    <h4 class="fw-bold mb-3">Omnichannel Ads Studio</h4>
                    <p class="text-dim mb-0">Luncurkan kampanye ke Google, FB, IG, TikTok, dan Shopee dari satu layar.</p>
                </div>
            </div>
            
            <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="200">
                <div class="glass-card h-100" data-bs-toggle="modal" data-bs-target="#featureModal" 
                     data-title="AI Copywriter PRO" 
                     data-icon="fa-solid fa-wand-magic-sparkles" data-color="text-warning border-warning"
                     data-desc="Mengalami *writer's block*? AI Copywriter kami yang terintegrasi dengan Gemini AI siap merangkai kata-kata promosi ajaib untuk Anda.<br><br><b>Keunggulan:</b><br><ul><li class='mt-2'>Otomatis menggunakan formula AIDA & PAS.</li><li>Menghasilkan variasi teks untuk A/B Testing.</li><li>Gaya bahasa bisa disesuaikan (Sopan, Gaul, FOMO/Mendesak).</li></ul>">
                    <div class="icon-wrap text-warning border-warning"><i class="fa-solid fa-wand-magic-sparkles"></i></div>
                    <h4 class="fw-bold mb-3">AI Copywriter PRO</h4>
                    <p class="text-dim mb-0">Biarkan Gemini AI merangkai kalimat promosi FOMO secara otomatis.</p>
                </div>
            </div>
            
            <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="300">
                <div class="glass-card h-100" data-bs-toggle="modal" data-bs-target="#featureModal" 
                     data-title="Anti-Banned Broadcast" 
                     data-icon="fa-solid fa-shield-halved" data-color="text-success border-success"
                     data-desc="Fitur *Smart Delay* dan *Message Rotation* kami memastikan pesan massal Anda terkirim dengan aman tanpa memicu sistem spam WhatsApp.<br><br><b>Keunggulan:</b><br><ul><li class='mt-2'>Jeda waktu acak antar pengiriman.</li><li>Variasi kalimat sapaan (Spintax).</li><li>Personalisasi sebut nama pelanggan otomatis.</li></ul>">
                    <div class="icon-wrap text-success border-success"><i class="fa-solid fa-shield-halved"></i></div>
                    <h4 class="fw-bold mb-3">Anti-Banned Broadcast</h4>
                    <p class="text-dim mb-0">Sistem pintar yang memberikan jeda acak pada pesan WA agar terlihat natural.</p>
                </div>
            </div>
            
            <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="400">
                <div class="glass-card h-100" data-bs-toggle="modal" data-bs-target="#featureModal" 
                     data-title="Telegram Userbot" 
                     data-icon="fa-solid fa-user-secret" data-color="text-info border-info"
                     data-desc="Ubah akun Telegram pribadi (nomor HP) Anda menjadi bot penjawab otomatis. Jauh lebih personal dan menghasilkan rasio konversi lebih tinggi dibanding Bot biasa.<br><br><b>Keunggulan:</b><br><ul><li class='mt-2'>Broadcast ke grup & channel tanpa limitasi Bot API.</li><li>Auto-reply pesan masuk dengan cepat.</li><li>Ekstrak (*Scrape*) nomor dari grup kompetitor.</li></ul>">
                    <div class="icon-wrap text-info border-info"><i class="fa-solid fa-user-secret"></i></div>
                    <h4 class="fw-bold mb-3">Telegram Userbot</h4>
                    <p class="text-dim mb-0">Kirim pesan massal menggunakan nomor HP Telegram asli Anda untuk konversi tinggi.</p>
                </div>
            </div>
            
            <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="500">
                <div class="glass-card h-100" data-bs-toggle="modal" data-bs-target="#featureModal" 
                     data-title="Live Chat & Merge" 
                     data-icon="fa-solid fa-comments" data-color="text-primary border-primary"
                     data-desc="Tinggalkan cara lama membuka banyak tab WhatsApp Web. Kumpulkan semua obrolan WhatsApp dan Telegram Anda dalam satu layar inbox.<br><br><b>Keunggulan:</b><br><ul><li class='mt-2'>Multi-agent: Berikan akses ke banyak tim CS Anda.</li><li>Label obrolan (Hot Leads, Cold, Follow Up).</li><li>Kirim file dan gambar dari hosting internal.</li></ul>">
                    <div class="icon-wrap text-primary border-primary"><i class="fa-solid fa-comments"></i></div>
                    <h4 class="fw-bold mb-3">Live Chat & Merge</h4>
                    <p class="text-dim mb-0">Balas semua chat pelanggan WA & Tele langsung dari panel agar CS lebih cepat.</p>
                </div>
            </div>
            
            <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="600">
                <div class="glass-card h-100" data-bs-toggle="modal" data-bs-target="#featureModal" 
                     data-title="Advanced Analytics" 
                     data-icon="fa-solid fa-chart-line" data-color="text-danger border-danger"
                     data-desc="Data adalah raja. MazzBot menyediakan dashboard analitik interaktif untuk melacak setiap rupiah yang Anda keluarkan di iklan.<br><br><b>Keunggulan:</b><br><ul><li class='mt-2'>Laporan CTR, CPC, dan CPM Real-time.</li><li>Kalkulator ROI & ROAS otomatis.</li><li>Laporan performa tim CS Anda (Kecepatan balas, dsb).</li></ul>">
                    <div class="icon-wrap text-danger border-danger"><i class="fa-solid fa-chart-line"></i></div>
                    <h4 class="fw-bold mb-3">Advanced Analytics</h4>
                    <p class="text-dim mb-0">Pantau metrik klik, biaya, dan GMV secara Live untuk scale-up iklan Anda.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="featureModal" tabindex="-1" aria-labelledby="featureModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content modal-content-glass">
            <div class="modal-header">
                <h5 class="modal-title fw-bold fs-4" id="featureModalLabel">Detail Fitur</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <div class="modal-icon-wrap" id="modalIcon" style="background: rgba(255,255,255,0.05);">
                    <i class=""></i>
                </div>
                <div id="modalDesc" class="text-start fs-6 text-dim" style="line-height: 1.8;">
                    Deskripsi dimuat di sini...
                </div>
            </div>
            <div class="modal-footer justify-content-center">
                <a href="paket_harga.php" class="btn btn-gradient px-4 py-2" style="border-radius: 10px; font-weight: 700; color: #000; background: linear-gradient(135deg, #00f2fe, #4facfe); border: none;">
                    <i class="fa-solid fa-rocket me-2"></i> Gunakan Fitur Ini
                </a>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var featureModal = document.getElementById('featureModal');
        featureModal.addEventListener('show.bs.modal', function (event) {
            // Tangkap kartu yang diklik
            var button = event.relatedTarget;
            
            // Ambil data dari atribut kartu
            var title = button.getAttribute('data-title');
            var desc = button.getAttribute('data-desc');
            var icon = button.getAttribute('data-icon');
            var colorClass = button.getAttribute('data-color');
            
            // Masukkan data ke dalam Modal
            var modalTitle = featureModal.querySelector('.modal-title');
            var modalDesc = featureModal.querySelector('#modalDesc');
            var modalIcon = featureModal.querySelector('#modalIcon');
            var modalIconTag = featureModal.querySelector('#modalIcon i');
            
            modalTitle.textContent = title;
            modalDesc.innerHTML = desc;
            
            // Reset class lama, pasang class warna & ikon baru
            modalIcon.className = 'modal-icon-wrap ' + colorClass;
            modalIconTag.className = icon;
        });
    });
</script>

<?php require_once 'footer_public.php'; ?>