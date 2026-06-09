</div> 
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<style>
    /* ==========================================
       ANIMASI KELAS SULTAN (PREMIUM KEYFRAMES)
       ========================================== */
    @keyframes pulseGlowSupport {
        0% { box-shadow: 0 0 0 0 rgba(59, 130, 246, 0.6); }
        70% { box-shadow: 0 0 0 20px rgba(59, 130, 246, 0); }
        100% { box-shadow: 0 0 0 0 rgba(59, 130, 246, 0); }
    }
    
    @keyframes floatLogo {
        0%, 100% { transform: translateY(0) scale(1); box-shadow: 0 15px 35px rgba(59, 130, 246, 0.3); }
        50% { transform: translateY(-10px) scale(1.02); box-shadow: 0 25px 45px rgba(59, 130, 246, 0.5); }
    }
    
    @keyframes slideUpFade {
        from { opacity: 0; transform: translateY(25px); }
        to { opacity: 1; transform: translateY(0); }
    }

    /* CONTAINER PEMBUNGKUS TOMBOL & TEKS */
    .floating-support-container {
        position: fixed;
        bottom: 35px;
        right: 35px;
        z-index: 9999;
        display: flex;
        align-items: center;
    }

    /* SMART TOOLTIP TEKS (MUNCUL HILANG OTOMATIS) */
    .support-tooltip {
        background: linear-gradient(135deg, #0f172a, #1e293b);
        color: #e2e8f0;
        padding: 10px 18px;
        border-radius: 12px;
        font-size: 0.85rem;
        font-weight: 600;
        border: 1px solid rgba(56, 189, 248, 0.3);
        margin-right: 18px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.4);
        position: relative;
        cursor: pointer;
        display: flex;
        align-items: center;
        letter-spacing: 0.3px;
        
        /* State awal: Sembunyi ke kanan dan memudar */
        opacity: 0;
        transform: translateX(30px) scale(0.9);
        pointer-events: none;
        transition: all 0.6s cubic-bezier(0.68, -0.55, 0.265, 1.55); /* Transisi efek membal */
    }

    /* Class yang ditambah/dihapus oleh Javascript untuk memunculkan teks */
    .support-tooltip.show-tooltip {
        opacity: 1;
        transform: translateX(0) scale(1);
        pointer-events: auto;
    }

    .support-tooltip:hover {
        background: #1e293b;
        color: #fff;
        border-color: #0ea5e9;
    }
    
    /* Segitiga panah yang menunjuk ke arah tombol */
    .support-tooltip::after {
        content: "";
        position: absolute;
        top: 50%;
        right: -7px;
        margin-top: -7px;
        border-width: 7px 0 7px 7px;
        border-style: solid;
        border-color: transparent transparent transparent rgba(56, 189, 248, 0.5);
    }

    /* Sembunyikan tooltip teks di HP agar layar tidak penuh */
    @media (max-width: 768px) {
        .support-tooltip {
            display: none !important;
        }
    }

    /* TOMBOL MELAYANG (FLOATING BUTTON) */
    .btn-floating-support {
        width: 65px;
        height: 65px;
        background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        cursor: pointer;
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        border: 2px solid rgba(255, 255, 255, 0.2);
        animation: pulseGlowSupport 2.5s infinite;
    }
    
    .btn-floating-support:hover {
        transform: translateY(-5px) scale(1.1) rotate(-10deg);
        background: linear-gradient(135deg, #60a5fa 0%, #2563eb 100%);
        color: #fff;
        animation: none; /* Hentikan pulse saat disentuh */
        box-shadow: 0 15px 30px rgba(37, 99, 235, 0.6);
    }
    
    /* MODAL POPUP GLASSMORPHISM */
    .modal-support-ultra {
        background: rgba(15, 23, 42, 0.85) !important;
        backdrop-filter: blur(30px) saturate(150%);
        -webkit-backdrop-filter: blur(30px) saturate(150%);
        background-image: radial-gradient(circle at top right, rgba(59, 130, 246, 0.15) 0%, transparent 60%),
                          radial-gradient(circle at bottom left, rgba(16, 185, 129, 0.05) 0%, transparent 60%) !important;
        border: 1px solid rgba(255, 255, 255, 0.1) !important;
        border-radius: 32px !important;
        box-shadow: 0 40px 80px -20px rgba(0, 0, 0, 0.8) !important;
        overflow: hidden;
    }
    
    /* WADAH LOGO MENGAMBANG */
    .logo-ring-premium {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        background: linear-gradient(135deg, #ffffff, #f1f5f9);
        padding: 5px;
        margin: 0 auto;
        position: relative;
        z-index: 2;
        animation: floatLogo 4s ease-in-out infinite;
        border: 1px solid rgba(255,255,255,0.5);
    }
    .logo-ring-premium img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 50%;
    }

    /* TEKS & KONTEN ANIMASI */
    .modal-content-animated {
        opacity: 0;
        animation: slideUpFade 0.6s cubic-bezier(0.2, 0.8, 0.2, 1) forwards;
    }
    .delay-1 { animation-delay: 0.1s; }
    .delay-2 { animation-delay: 0.2s; }
    .delay-3 { animation-delay: 0.3s; }
    .delay-4 { animation-delay: 0.4s; }

    /* TOMBOL KONTAK (WA & TG) */
    .btn-chat-premium {
        border-radius: 18px;
        font-weight: 700;
        letter-spacing: 0.5px;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
        border: 1px solid rgba(255,255,255,0.1);
        color: white !important;
        text-transform: uppercase;
        font-size: 0.9rem;
    }
    
    .btn-chat-wa {
        background: linear-gradient(135deg, #10b981 0%, #047857 100%);
        box-shadow: 0 10px 25px rgba(16, 185, 129, 0.25);
    }
    .btn-chat-wa:hover {
        transform: translateY(-4px);
        background: linear-gradient(135deg, #34d399 0%, #059669 100%);
        box-shadow: 0 15px 35px rgba(16, 185, 129, 0.5);
        border-color: rgba(255,255,255,0.3);
    }
    
    .btn-chat-tg {
        background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
        box-shadow: 0 10px 25px rgba(59, 130, 246, 0.25);
    }
    .btn-chat-tg:hover {
        transform: translateY(-4px);
        background: linear-gradient(135deg, #60a5fa 0%, #2563eb 100%);
        box-shadow: 0 15px 35px rgba(59, 130, 246, 0.5);
        border-color: rgba(255,255,255,0.3);
    }

    /* TOMBOL CLOSE KUSTOM */
    .btn-close-ultra {
        background: rgba(255,255,255,0.05);
        border-radius: 50%;
        width: 35px;
        height: 35px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #94a3b8;
        border: 1px solid rgba(255,255,255,0.05);
        transition: 0.3s;
        cursor: pointer;
    }
    .btn-close-ultra:hover {
        background: rgba(239, 68, 68, 0.2);
        color: #f87171;
        border-color: rgba(239, 68, 68, 0.3);
        transform: rotate(90deg);
    }
</style>

<div class="floating-support-container">
    <div class="support-tooltip" id="helpTooltip" data-bs-toggle="modal" data-bs-target="#modalKontakAdmin">
        Butuh bantuan? Hubungi CS MazzBot di sini <i class="fa-solid fa-hand-point-right ms-2 text-info"></i>
    </div>
    
    <div class="btn-floating-support" data-bs-toggle="modal" data-bs-target="#modalKontakAdmin" title="Pusat Bantuan MazzBot">
        <i class="fa-solid fa-headset text-white"></i>
    </div>
</div>

<?php
// AMBIL DATA KONTAK DARI DATABASE UNTUK POP-UP
$wa_admin = '6281234567890'; // Default jika DB kosong
$tg_admin = 'MazzDQ';        // Default jika DB kosong

if (isset($conn)) {
    $q_kontak_popup = $conn->query("SELECT kunci, nilai FROM pengaturan_global WHERE kunci IN ('whatsapp_admin', 'telegram_admin')");
    if($q_kontak_popup) {
        $kontak_popup = [];
        while($k = $q_kontak_popup->fetch_assoc()) {
            $kontak_popup[$k['kunci']] = $k['nilai'];
        }
        if(!empty($kontak_popup['whatsapp_admin'])) $wa_admin = $kontak_popup['whatsapp_admin'];
        if(!empty($kontak_popup['telegram_admin'])) $tg_admin = $kontak_popup['telegram_admin'];
    }
}
?>

<div class="modal fade" id="modalKontakAdmin" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 400px;">
        <div class="modal-content modal-support-ultra text-white position-relative">
            
            <div class="modal-header border-0 pb-0 pt-4 px-4 z-index-3 d-flex justify-content-end">
                <div class="btn-close-ultra" data-bs-dismiss="modal" aria-label="Close">
                    <i class="fa-solid fa-xmark fs-5"></i>
                </div>
            </div>
            
            <div class="modal-body text-center pt-0 pb-5 px-4 position-relative">
                
                <div class="mb-4 modal-content-animated delay-1">
                    <div class="logo-ring-premium">
                        <img src="https://dqstore20.wordpress.com/wp-content/uploads/2026/04/f6b00655-f303-44b4-b562-589679295851.jpg" alt="MazzBot Logo">
                    </div>
                </div>
                
                <h3 class="fw-bolder mb-2 text-white modal-content-animated delay-2" style="letter-spacing: -0.5px;">Butuh Bantuan?</h3>
                <p class="text-secondary small mb-4 px-2 modal-content-animated delay-2" style="font-size: 0.9rem; line-height: 1.6;">
                    Tim Support <strong class="text-light">MazzBot</strong> siap membantu kendala sistem, laporan error, atau konsultasi fitur.
                </p>
                
                <div class="d-grid gap-3 mt-3">
                    <a href="https://wa.me/<?= htmlspecialchars($wa_admin) ?>?text=Halo%20Admin%20MazzBot,%20saya%20butuh%20bantuan..." target="_blank" class="btn btn-chat-premium btn-chat-wa py-3 d-flex align-items-center justify-content-center modal-content-animated delay-3">
                        <i class="fa-brands fa-whatsapp fs-4 me-3"></i> Chat via WhatsApp
                    </a>
                    
                    <a href="https://t.me/<?= htmlspecialchars($tg_admin) ?>" target="_blank" class="btn btn-chat-premium btn-chat-tg py-3 d-flex align-items-center justify-content-center modal-content-animated delay-4">
                        <i class="fa-brands fa-telegram fs-4 me-3"></i> Chat via Telegram
                    </a>
                </div>
                
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const tooltip = document.getElementById('helpTooltip');
        
        function toggleTooltip() {
            if(tooltip) {
                // Munculkan tooltip dengan efek membal
                tooltip.classList.add('show-tooltip');
                
                // Tarik kembali tooltip setelah 6 detik
                setTimeout(() => {
                    tooltip.classList.remove('show-tooltip');
                }, 6000); 
            }
        }

        // Tembakan pertama: Munculkan 3 detik setelah halaman web selesai di-load
        setTimeout(toggleTooltip, 3000);

        // Tembakan berulang: Munculkan lagi setiap 30 detik sekali
        setInterval(toggleTooltip, 30000);
    });
</script>
</body>
</html>