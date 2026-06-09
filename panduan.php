<?php 
session_start();
require 'koneksi.php';
if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }
include 'header.php'; 
include 'sidebar.php'; 
?>

<style>
    /* ========================================================
       CSS ULTRA GLASSMORPHISM & ANIMATION (TEMA SULTAN)
       ======================================================== */
    .bg-glow-container {
        position: absolute; width: 100%; height: 100%; top: 0; left: 0; z-index: 0; overflow: hidden; pointer-events: none;
    }
    .bg-glow-1 { position: absolute; width: 400px; height: 400px; background: rgba(220, 53, 69, 0.08); filter: blur(80px); border-radius: 50%; top: 0; left: 15%; }
    .bg-glow-2 { position: absolute; width: 400px; height: 400px; background: rgba(16, 185, 129, 0.05); filter: blur(80px); border-radius: 50%; bottom: 10%; right: 15%; }

    .glass-card {
        background: rgba(15, 23, 42, 0.6);
        backdrop-filter: blur(25px) saturate(180%);
        -webkit-backdrop-filter: blur(25px) saturate(180%);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 20px;
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3), inset 0 1px 0 rgba(255, 255, 255, 0.1);
        padding: 30px;
        position: relative;
        z-index: 1;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .glass-card-hover:hover {
        transform: translateY(-5px);
        box-shadow: 0 30px 60px rgba(0, 0, 0, 0.4), inset 0 1px 0 rgba(255, 255, 255, 0.15);
    }

    /* Animasi Masuk berurutan */
    .animate-slide-up {
        animation: slideUpFade 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        opacity: 0; transform: translateY(30px);
    }
    .delay-1 { animation-delay: 0.1s; }
    .delay-2 { animation-delay: 0.2s; }
    .delay-3 { animation-delay: 0.3s; }
    @keyframes slideUpFade { to { opacity: 1; transform: translateY(0); } }

    /* Desain Tab Melayang (Premium Nav Pills) */
    .premium-nav-pills {
        background: rgba(0, 0, 0, 0.3);
        padding: 8px;
        border-radius: 16px;
        display: inline-flex;
        border: 1px solid rgba(255, 255, 255, 0.05);
        box-shadow: inset 0 4px 6px rgba(0,0,0,0.3);
        flex-wrap: wrap;
        gap: 5px;
    }
    .premium-nav-pills .nav-link {
        border-radius: 12px;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        padding: 12px 20px;
        font-weight: 800;
        letter-spacing: 0.5px;
        font-size: 0.85rem;
    }
    
    /* Warna Aktif Spesifik tiap Tab */
    .premium-nav-pills .nav-link.active#wa-tab {
        background: linear-gradient(135deg, rgba(16, 185, 129, 0.15), rgba(5, 150, 105, 0.05));
        border: 1px solid rgba(16, 185, 129, 0.4); box-shadow: 0 5px 15px rgba(16, 185, 129, 0.15); color: #34d399 !important;
    }
    .premium-nav-pills .nav-link.active#tele-tab {
        background: linear-gradient(135deg, rgba(59, 130, 246, 0.15), rgba(37, 99, 235, 0.05));
        border: 1px solid rgba(59, 130, 246, 0.4); box-shadow: 0 5px 15px rgba(59, 130, 246, 0.15); color: #60a5fa !important;
    }
    .premium-nav-pills .nav-link.active#userbot-tab {
        background: linear-gradient(135deg, rgba(245, 158, 11, 0.15), rgba(217, 119, 6, 0.05));
        border: 1px solid rgba(245, 158, 11, 0.4); box-shadow: 0 5px 15px rgba(245, 158, 11, 0.15); color: #fcd34d !important;
    }
    .premium-nav-pills .nav-link.active#livechat-tab {
        background: linear-gradient(135deg, rgba(239, 68, 68, 0.15), rgba(220, 38, 38, 0.05));
        border: 1px solid rgba(239, 68, 68, 0.4); box-shadow: 0 5px 15px rgba(239, 68, 68, 0.15); color: #f87171 !important;
    }
    .premium-nav-pills .nav-link.active#ads-conn-tab {
        background: linear-gradient(135deg, rgba(168, 85, 247, 0.15), rgba(147, 51, 234, 0.05));
        border: 1px solid rgba(168, 85, 247, 0.4); box-shadow: 0 5px 15px rgba(168, 85, 247, 0.15); color: #f472b6 !important;
    }
    .premium-nav-pills .nav-link.active#ads-analitik-tab {
        background: linear-gradient(135deg, rgba(6, 182, 212, 0.15), rgba(8, 145, 178, 0.05));
        border: 1px solid rgba(6, 182, 212, 0.4); box-shadow: 0 5px 15px rgba(6, 182, 212, 0.15); color: #22d3ee !important;
    }

    /* List Panduan Premium */
    .guide-list {
        counter-reset: custom-counter;
        list-style: none;
        padding-left: 0;
    }
    .guide-list li {
        position: relative;
        padding-left: 45px;
        margin-bottom: 20px;
        color: #cbd5e1;
        line-height: 1.8;
        font-size: 0.95rem;
    }
    .guide-list li::before {
        counter-increment: custom-counter;
        content: counter(custom-counter);
        position: absolute;
        left: 0;
        top: 2px;
        width: 28px;
        height: 28px;
        background: rgba(255,255,255,0.05);
        border: 1px solid rgba(255,255,255,0.1);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 0.8rem;
        color: #fff;
        box-shadow: 0 4px 6px rgba(0,0,0,0.2);
    }
    .guide-list b { color: #fff; font-weight: 700; }
    
    code {
        background: rgba(0,0,0,0.5);
        color: #f472b6;
        padding: 3px 8px;
        border-radius: 6px;
        border: 1px solid rgba(255,255,255,0.1);
        font-family: 'Courier New', Courier, monospace;
    }
</style>

<div class="main-wrapper position-relative">
    <div class="bg-glow-container">
        <div class="bg-glow-1"></div>
        <div class="bg-glow-2"></div>
    </div>

    <div class="mb-5 position-relative z-1 animate-slide-up">
        <h2 class="fw-bolder text-white mb-2" style="letter-spacing: -0.5px;">
            <div class="d-inline-flex align-items-center justify-content-center" style="width: 50px; height: 50px; border-radius: 14px; background: linear-gradient(135deg, rgba(220, 53, 69, 0.15), rgba(220, 53, 69, 0.02)); border: 1px solid rgba(220, 53, 69, 0.2); margin-right: 12px; box-shadow: 0 10px 20px rgba(220, 53, 69, 0.1);">
                <i class="fa-solid fa-book-open text-danger"></i>
            </div>
            Buku Panduan MazzBot
        </h2>
        <p class="text-dim fs-6 ms-1" style="max-width: 650px;">Pelajari cara mengkonfigurasi dan mengoperasikan sistem auto-post dan Ads dari nol sampai menjadi profesional.</p>
    </div>
    
    <div class="row g-4 position-relative z-1">
        <div class="col-lg-8 animate-slide-up delay-1">
            
            <div class="mb-4">
                <ul class="nav premium-nav-pills" id="panduanTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="wa-tab" data-bs-toggle="tab" data-bs-target="#wa" type="button" role="tab" style="color: #6ee7b7; background: transparent;"><i class="fa-brands fa-whatsapp me-2 fs-6 align-text-bottom"></i>WA</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tele-tab" data-bs-toggle="tab" data-bs-target="#tele" type="button" role="tab" style="color: #93c5fd; background: transparent;"><i class="fa-brands fa-telegram me-2 fs-6 align-text-bottom"></i>Bot Resmi</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="userbot-tab" data-bs-toggle="tab" data-bs-target="#userbot" type="button" role="tab" style="color: #fde047; background: transparent;"><i class="fa-solid fa-user-ninja me-2 fs-6 align-text-bottom"></i>Userbot</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="livechat-tab" data-bs-toggle="tab" data-bs-target="#livechat" type="button" role="tab" style="color: #fca5a5; background: transparent;"><i class="fa-regular fa-comments me-2 fs-6 align-text-bottom"></i>Chat VIP</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="ads-conn-tab" data-bs-toggle="tab" data-bs-target="#ads-conn" type="button" role="tab" style="color: #f472b6; background: transparent;"><i class="fa-solid fa-link me-2 fs-6 align-text-bottom"></i>Koneksi Ads</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="ads-analitik-tab" data-bs-toggle="tab" data-bs-target="#ads-analitik" type="button" role="tab" style="color: #67e8f9; background: transparent;"><i class="fa-solid fa-chart-line me-2 fs-6 align-text-bottom"></i>Analitik Ads</button>
                    </li>
                </ul>
            </div>

            <div class="tab-content glass-card p-4 p-md-5" id="panduanTabContent">
                
                <div class="tab-pane fade show active" id="wa" role="tabpanel" aria-labelledby="wa-tab">
                    <div class="d-flex align-items-center mb-4 pb-3 border-bottom" style="border-color: rgba(255,255,255,0.05) !important;">
                        <i class="fa-brands fa-whatsapp text-success fs-2 me-3"></i>
                        <h4 class="fw-bold m-0 text-white">Integrasi WhatsApp Personal (Scan QR)</h4>
                    </div>
                    <p class="text-dim mb-4">MazzBot menggunakan sistem mutakhir <b>Multi-Session Local API</b> dengan koneksi instan berbasis QR Code. Anda tidak perlu mendaftar ke pihak ketiga (Meta). Cukup ikuti langkah praktis ini:</p>
                    <ol class="guide-list">
                        <li>Arahkan ke menu utama dan klik <b>WhatsApp API</b> di panel navigasi sebelah kiri.</li>
                        <li>Masukkan <b>Nomor WhatsApp</b> aktif Anda di kolom yang tersedia. <i>(Pastikan menggunakan awalan kode negara 62, contoh: 628123...)</i>.</li>
                        <li>Tekan tombol untuk memunculkan <b>QR Code</b>. Tunggu sejenak selagi sistem kami men-generate gambar QR unik untuk sesi Anda.</li>
                        <li>Layar panel Anda akan menampilkan sebuah gambar <b>QR Code</b>.</li>
                        <li>Ambil HP Anda, buka aplikasi WhatsApp resmi > Ketuk ikon Titik Tiga (Kanan Atas) > Pilih <b>Perangkat Tertaut</b> > Klik tombol <b>Tautkan Perangkat</b>.</li>
                        <li>Arahkan kamera HP Anda untuk <b>Scan QR Code</b> yang tampil di layar panel MazzBot.</li>
                        <li>Tunggu beberapa detik, sistem akan memproses *login* dan otomatis mengubah status indikator menjadi <b>Online</b>. Selesai! Nomor Anda kini tersinkronisasi sempurna dan siap digunakan.</li>
                    </ol>
                </div>

                <div class="tab-pane fade" id="tele" role="tabpanel" aria-labelledby="tele-tab">
                    <div class="d-flex align-items-center mb-4 pb-3 border-bottom" style="border-color: rgba(255,255,255,0.05) !important;">
                        <i class="fa-brands fa-telegram text-primary fs-2 me-3"></i>
                        <h4 class="fw-bold m-0 text-white">Setup Bot Telegram Resmi (API)</h4>
                    </div>
                    <p class="text-dim mb-4">Langkah pertama sebelum Anda menjadwalkan pesan otomatis adalah menciptakan Robot Telegram Anda sendiri melalui BotFather.</p>
                    <ol class="guide-list">
                        <li>Buka aplikasi Telegram Anda dan cari akun bernama <b>@BotFather</b> di kolom pencarian <i>(Pastikan akun tersebut memiliki centang biru resmi)</i>.</li>
                        <li>Kirim pesan perintah <code>/newbot</code> ke BotFather.</li>
                        <li>Masukkan <b>Nama Bot</b> sesuai keinginan Anda <i>(Bebas, contoh: "Info Update Cepat" atau "Admin Store")</i>.</li>
                        <li>Masukkan <b>Username Bot</b>. Syaratnya: tidak boleh ada spasi dan WAJIB diakhiri dengan kata "bot" <i>(Contoh: <code>infoupdate_bot</code>)</i>.</li>
                        <li>BotFather akan memberikan selamat dan mengirimkan teks panjang berisi <b>HTTP API Token</b>. Salin seluruh barisan kode token tersebut!</li>
                        <li>Kembali ke panel kendali MazzBot, masuk ke menu <b>Bot Resmi (API)</b> di panel kiri, paste token tersebut di kolom yang disediakan, lalu klik <b>Simpan</b>.</li>
                    </ol>
                    <div class="mt-5 p-4 rounded-4" style="background: rgba(239, 68, 68, 0.05); border: 1px dashed rgba(239, 68, 68, 0.4);">
                        <h6 class="fw-bold text-danger mb-2"><i class="fa-solid fa-triangle-exclamation me-2"></i> TAHAP KRUSIAL (WAJIB DILAKUKAN)</h6>
                        <p class="text-dim small m-0" style="line-height: 1.6;">Setelah token tersimpan, undang/masukkan bot yang baru Anda buat ke dalam Grup atau Channel Telegram target. <b>Anda WAJIB menaikkan jabatan bot tersebut menjadi ADMIN</b> di dalam grup/channel itu agar bot memiliki hak akses penuh untuk menulis dan mengirim pesan.</p>
                    </div>
                </div>

                <div class="tab-pane fade" id="userbot" role="tabpanel" aria-labelledby="userbot-tab">
                    <div class="d-flex align-items-center mb-4 pb-3 border-bottom" style="border-color: rgba(255,255,255,0.05) !important;">
                        <i class="fa-solid fa-user-ninja text-warning fs-2 me-3"></i>
                        <h4 class="fw-bold m-0 text-white">Integrasi Userbot (Personal)</h4>
                    </div>
                    <p class="text-dim mb-4">Fitur Userbot (Berbasis GramJS) memungkinkan sistem mengirim pesan massal seolah-olah Anda sendiri yang mengetiknya. Sangat efektif untuk promosi ke grup publik tempat Anda tidak memiliki akses Admin.</p>
                    <ol class="guide-list">
                        <li>Navigasikan ke menu <b>Userbot (Personal)</b> di panel sebelah kiri layar.</li>
                        <li>Masukkan <b>Nomor Telegram</b> yang Anda gunakan di aplikasi. <i>(Gunakan awalan kode negara langsung tanpa simbol plus, contoh: 6281...)</i>.</li>
                        <li>Klik tombol pemrosesan untuk meminta kode OTP. Segera periksa aplikasi Telegram Anda <i>(Biasanya ada chat masuk resmi dari akun sistem bernama "Telegram")</i>.</li>
                        <li>Masukkan <b>Kode OTP 5-digit</b> yang dikirimkan tersebut ke dalam *pop-up* di panel MazzBot. <i>(Catatan: Jika akun Anda dilindungi Password 2FA, sistem akan meminta Anda memasukkannya juga)</i>.</li>
                        <li>Tunggu proses sinkronisasi. Setelah layar menampilkan status <b>Userbot Aktif!</b>, sesi enkripsi Anda telah aman tersimpan di *server*.</li>
                    </ol>
                </div>

                <div class="tab-pane fade" id="livechat" role="tabpanel" aria-labelledby="livechat-tab">
                    <div class="d-flex align-items-center mb-4 pb-3 border-bottom" style="border-color: rgba(255,255,255,0.05) !important;">
                        <i class="fa-regular fa-comments text-danger fs-2 me-3"></i>
                        <h4 class="fw-bold m-0 text-white">Panduan Operasional Live Chat VIP</h4>
                    </div>
                    <p class="text-dim mb-4">Fitur sentral yang dirancang eksklusif untuk member VIP. Memungkinkan Anda memantau seluruh balasan prospek secara terpusat. Menggabungkan lalu lintas WhatsApp dan Telegram dalam satu *Command Center*.</p>
                    <div class="row g-4 mt-2">
                        <div class="col-md-12">
                            <div class="p-3 rounded-4" style="background: rgba(255,255,255,0.02); border-left: 4px solid #10b981;">
                                <h6 class="text-white fw-bold mb-1"><i class="fa-solid fa-filter text-success me-2"></i> Anti-Sampah Broadcast (Filter Cerdas)</h6>
                                <p class="text-dim small m-0" style="line-height: 1.6;">Layar *Live Chat* tidak akan dipenuhi oleh pesan *spam* keluar Anda. Sistem menyaringnya, sehingga <b>hanya prospek yang benar-benar "membalas"</b> yang akan dinaikkan ke daftar obrolan sebelah kiri.</p>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="p-3 rounded-4" style="background: rgba(255,255,255,0.02); border-left: 4px solid #3b82f6;">
                                <h6 class="text-white fw-bold mb-1"><i class="fa-solid fa-paper-plane text-primary me-2"></i> Smart Omni-Routing</h6>
                                <p class="text-dim small m-0" style="line-height: 1.6;">Anda tidak perlu repot memikirkan klien menggunakan platform apa. <b>Mesin AI MazzBot akan otomatis mendeteksi platform asalnya</b> (WA/Telegram) dan menembakkan balasan melalui rute yang tepat.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade" id="ads-conn" role="tabpanel" aria-labelledby="ads-conn-tab">
                    <div class="d-flex align-items-center mb-4 pb-3 border-bottom" style="border-color: rgba(255,255,255,0.05) !important;">
                        <i class="fa-solid fa-link text-purple fs-2 me-3" style="color: #c084fc;"></i>
                        <h4 class="fw-bold m-0 text-white">Hubungkan Akun Ads (Khusus VIP)</h4>
                    </div>
                    <p class="text-dim mb-4">Integrasikan akun pengiklan Anda (Meta, Google, TikTok, Shopee) ke dalam MazzBot untuk pemantauan kampanye secara real-time dari satu pintu.</p>
                    <ol class="guide-list">
                        <li>Pergi ke menu <b>Koneksi</b> di sidebar, lalu pilih platform Ads yang ingin dihubungkan <i>(Misal: Hubungkan Ads Meta)</i>.</li>
                        <li>Klik tombol <b>Login with [Platform]</b>.</li>
                        <li>Anda akan diarahkan ke halaman Otorisasi resmi (OAuth) milik Meta/Google/TikTok/Shopee. Sistem kami 100% aman karena menggunakan API resmi dan tidak menyimpan password Anda.</li>
                        <li>Berikan izin (*Approve/Grant Access*) agar MazzBot dapat membaca metrik kampanye iklan Anda.</li>
                        <li>Setelah diarahkan kembali ke MazzBot, pilih <b>Ad Account (Akun Iklan)</b> dan <b>Pixel/Tracker</b> yang ingin Anda pantau, lalu simpan.</li>
                    </ol>
                </div>

                <div class="tab-pane fade" id="ads-analitik" role="tabpanel" aria-labelledby="ads-analitik-tab">
                    <div class="d-flex align-items-center mb-4 pb-3 border-bottom" style="border-color: rgba(255,255,255,0.05) !important;">
                        <i class="fa-solid fa-chart-pie text-cyan fs-2 me-3" style="color: #22d3ee;"></i>
                        <h4 class="fw-bold m-0 text-white">Panduan Membaca Analitik Ads</h4>
                    </div>
                    <p class="text-dim mb-4">Setelah akun terhubung, Anda dapat memantau performa iklan, mengelola budget, hingga mematikan/menyalakan kampanye langsung dari MazzBot.</p>
                    <div class="row g-4 mt-2">
                        <div class="col-md-12">
                            <div class="p-3 rounded-4" style="background: rgba(255,255,255,0.02); border-left: 4px solid #06b6d4;">
                                <h6 class="text-white fw-bold mb-1"><i class="fa-solid fa-gauge-high text-cyan me-2"></i> Dashboard Metrik Utama</h6>
                                <p class="text-dim small m-0" style="line-height: 1.6;">Di menu <b>Analitik Ads</b>, Anda akan melihat ringkasan performa iklan seperti CTR (Click-Through Rate), CPC (Cost Per Click), CPA (Cost Per Action), dan Total Pengeluaran (*Spend*) hari ini. Data di-*refresh* otomatis setiap 15 menit.</p>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="p-3 rounded-4" style="background: rgba(255,255,255,0.02); border-left: 4px solid #f59e0b;">
                                <h6 class="text-white fw-bold mb-1"><i class="fa-solid fa-power-off text-warning me-2"></i> Kendali Kampanye (On/Off)</h6>
                                <p class="text-dim small m-0" style="line-height: 1.6;">Iklan sedang boncos? Anda tidak perlu repot membuka Business Manager. Cukup geser *toggle* di tabel kampanye MazzBot untuk mematikan (*pause*) atau menyalakan kembali (*resume*) kampanye Anda seketika.</p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
        
        <div class="col-lg-4 animate-slide-up delay-2">
            <div class="glass-card glass-card-hover mb-4 text-center position-relative overflow-hidden">
                <div style="position: absolute; top: -30px; right: -30px; width: 100px; height: 100px; background: rgba(220, 53, 69, 0.2); filter: blur(30px); z-index: 0;"></div>
                
                <i class="fa-solid fa-server fa-3x text-danger mb-3 position-relative z-1"></i>
                <h6 class="fw-bold text-white mb-3 position-relative z-1">Mekanisme Mesin Antrean</h6>
                <p class="text-dim small mb-0 position-relative z-1" style="line-height: 1.6;">
                    MazzBot mengadopsi arsitektur <b>Pemrosesan Terpusat (Cron Job)</b>. Pesan yang Anda jadwalkan mungkin membutuhkan jeda 1 hingga 2 menit dari waktu yang ditentukan. Hal ini karena mesin memproses ribuan siklus data pengguna secara bergantian untuk menjaga kestabilan dan keamanan *server*.
                </p>
            </div>
            
            <div class="glass-card glass-card-hover text-center position-relative overflow-hidden" style="border: 1px solid rgba(245, 158, 11, 0.3);">
                <div style="position: absolute; bottom: -30px; left: -30px; width: 100px; height: 100px; background: rgba(245, 158, 11, 0.15); filter: blur(30px); z-index: 0;"></div>
                
                <h6 class="text-warning fw-bold mb-3 position-relative z-1"><i class="fa-solid fa-triangle-exclamation me-2"></i> Mengalami Kendala?</h6>
                <p class="text-dim small mb-4 position-relative z-1" style="line-height: 1.6;">Selalu biasakan mengecek menu <b>Riwayat</b> dan pantau status log pada antrean yang bertanda "Gagal". Log *server* akan memberi tahu secara spesifik di mana letak kesalahan konfigurasi Anda.</p>
                
                <a href="dashboard.php" class="btn w-100 fw-bold position-relative z-1" style="background: rgba(255,255,255,0.05); color: #fff; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; padding: 12px; transition: 0.3s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='rgba(255,255,255,0.05)'">
                    <i class="fa-solid fa-house me-2"></i> Kembali ke Pusat Kendali
                </a>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        var triggerTabList = [].slice.call(document.querySelectorAll('#panduanTab button'))
        triggerTabList.forEach(function (triggerEl) {
            var tabAction = new bootstrap.Tab(triggerEl)
            triggerEl.addEventListener('click', function (event) {
                event.preventDefault()
                tabAction.show()
                
                // Reset warna teks tab agar yang tidak aktif meredup
                document.querySelectorAll('#panduanTab .nav-link').forEach(function(link) {
                    link.style.opacity = '0.4';
                });
                triggerEl.style.opacity = '1';
            })
        });
        
        // Atur opasitas awal saat halaman pertama kali dimuat
        document.querySelectorAll('#panduanTab .nav-link').forEach(function(link) {
            if(!link.classList.contains('active')) {
                link.style.opacity = '0.4';
            }
        });
    });
</script>

<?php include 'footer.php'; ?>