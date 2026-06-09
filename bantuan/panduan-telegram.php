<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panduan Telegram Campaign - MazzBot</title>
    <style>
        /* === TEMA TERANG (TELEGRAM BLUE EDITION) === */
        :root {
            --bg-body: #F8FAFC; 
            --bg-card: #FFFFFF; 
            --primary: #2AABEE; /* Biru Telegram */
            --primary-glow: rgba(42, 171, 238, 0.25);
            --secondary: #10B981; 
            --text-main: #0F172A; 
            --text-muted: #64748B; 
            --border: #E2E8F0; 
            --danger: #F59E0B; 
        }

        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background-color: var(--bg-body);
            background-image: radial-gradient(circle at 50% 0%, rgba(42, 171, 238, 0.08) 0%, transparent 50%);
            color: var(--text-main);
            margin: 0;
            padding: 0;
            line-height: 1.6;
            overflow-x: hidden;
        }

        /* === ANIMASI === */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(40px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes floatImage {
            0% { transform: translateY(0px); box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1); }
            50% { transform: translateY(-8px); box-shadow: 0 20px 35px -5px rgba(42, 171, 238, 0.15); }
            100% { transform: translateY(0px); box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1); }
        }

        @keyframes pulseGlow {
            0% { box-shadow: 0 0 0 0 var(--primary-glow); }
            70% { box-shadow: 0 0 15px 10px rgba(42, 171, 238, 0); }
            100% { box-shadow: 0 0 0 0 rgba(42, 171, 238, 0); }
        }

        code {
            background-color: #F1F5F9;
            color: #2AABEE;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: Consolas, monospace;
            font-size: 0.9em;
            font-weight: bold;
        }

        /* === LAYOUT UTAMA === */
        .container { max-width: 1100px; margin: 0 auto; padding: 50px 20px; }

        /* === SPLIT LAYOUT === */
        .main-split-container {
            display: flex;
            gap: 50px; 
            align-items: flex-start;
        }

        /* SISI KIRI (GAMBAR UI) */
        .main-image-side {
            flex: 1;
            max-width: 400px; 
            position: sticky; 
            top: 50px;
            background-color: var(--bg-card);
            border-radius: 20px;
            border: 1px solid var(--border);
            padding: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            animation: floatImage 6s ease-in-out infinite;
        }

        .hero-image {
            width: 100%;
            height: auto;
            border-radius: 16px;
            border: 1px solid var(--border);
        }

        /* SISI KANAN (KONTEN TEKS) */
        .main-content-side {
            flex: 1.8; 
            text-align: left; 
        }

        /* === HERO SECTION (HEADER) === */
        .hero { margin-bottom: 30px; animation: fadeInUp 0.8s ease-out forwards; }
        
        .icon-badge {
            display: inline-block; background: rgba(42, 171, 238, 0.15); color: var(--primary);
            padding: 8px 16px; border-radius: 30px; font-weight: 700; font-size: 0.85rem;
            margin-bottom: 15px; border: 1px solid rgba(42, 171, 238, 0.3); letter-spacing: 1px;
        }
        
        .hero h1 {
            font-size: 2.5rem; margin: 0 0 10px 0; font-weight: 800;
            background: linear-gradient(to right, #0F172A, #1E293B);
            -webkit-background-clip: text; color: transparent; line-height: 1.2;
        }
        
        .hero p { color: var(--text-muted); font-size: 1.05rem; max-width: 600px; margin: 0; }
        
        /* === KARTU LANGKAH (STEPS) === */
        .step-container { position: relative; margin-top: 30px; }

        .step-card {
            background: var(--bg-card); border: 1px solid var(--border); border-radius: 20px;
            padding: 30px 30px 30px 75px; margin-bottom: 25px; position: relative;
            box-shadow: 0 8px 20px rgba(0,0,0,0.02); transition: all 0.3s ease;
            opacity: 0; animation: fadeInUp 0.8s cubic-bezier(0.2, 0.8, 0.2, 1) forwards; z-index: 1;
        }

        .step-icon {
            position: absolute; top: 30px; left: -15px; 
            background: var(--bg-card);
            color: var(--text-main); font-size: 1.4rem; width: 50px; height: 50px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center; border: 3px solid var(--primary);
            box-shadow: 0 0 15px var(--primary-glow); animation: pulseGlow 3s infinite; z-index: 2;
        }

        .step-card h3 { margin-top: 0; font-size: 1.3rem; margin-bottom: 12px; color: var(--text-main); }
        .step-card p { margin-top: 0; color: var(--text-muted); font-size: 0.95rem; line-height: 1.6; }
        
        /* Delay Animasi Kartu */
        .step-card:nth-child(1) { animation-delay: 0.2s; }
        .step-card:nth-child(2) { animation-delay: 0.4s; }
        .step-card:nth-child(3) { animation-delay: 0.6s; }
        .step-card:nth-child(4) { animation-delay: 0.8s; }

        .step-card:hover {
            transform: translateX(10px); border-color: rgba(42, 171, 238, 0.3);
            box-shadow: 0 15px 30px rgba(42, 171, 238, 0.05);
        }

        /* === BOX MODE & ALERT === */
        .mode-box {
            background: #F8FAFC; border: 1px solid var(--border); border-radius: 12px;
            padding: 18px; margin-bottom: 15px; transition: background 0.3s;
        }
        .mode-title { font-weight: 700; display: flex; align-items: center; gap: 8px; margin-bottom: 8px; font-size: 1rem; }
        .mode-safe .mode-title { color: #10B981; }
        .mode-fast .mode-title { color: #F59E0B; }
        
        .alert-warning {
            background: #FFFBEB; border-left: 4px solid var(--danger);
            padding: 15px; margin-top: 15px; border-radius: 8px; color: #B45309; font-size: 0.9rem;
        }

        /* === FOOTER ACTION === */
        .footer-action {
            text-align: center; margin-top: 50px; padding-top: 25px; border-top: 1px solid var(--border);
            animation: fadeInUp 1s ease-out forwards; animation-delay: 1s; opacity: 0;
        }
        
        .btn-kembali {
            display: inline-block; background: #FFFFFF; color: var(--text-main); padding: 12px 28px;
            border-radius: 8px; text-decoration: none; font-weight: 600; border: 1px solid var(--border);
            box-shadow: 0 2px 4px rgba(0,0,0,0.02); transition: all 0.3s;
        }
        .btn-kembali:hover {
            background: #F8FAFC; border-color: #CBD5E1; transform: translateY(-2px); box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }

        /* === MOBILE RESPONSIVE === */
        @media (max-width: 768px) {
            .container { padding: 30px 15px; }
            
            .main-split-container {
                flex-direction: column;
                align-items: center;
                gap: 40px;
            }

            .main-image-side {
                flex: none;
                width: 100%;
                max-width: 350px; 
                position: relative; 
                top: 0;
                padding: 10px;
            }

            .main-content-side {
                flex: none;
                width: 100%;
                text-align: center; 
            }

            .hero h1 { font-size: 2rem; }
            .hero p { margin: 0 auto; }
            
            .step-card {
                padding: 30px 20px 20px 20px;
                margin-top: 40px; 
                text-align: left;
            }
            
            .step-icon {
                top: -25px;
                left: 50%;
                transform: translateX(-50%);
                width: 50px;
                height: 50px;
                font-size: 1.3rem;
            }
        }
    </style>
</head>
<body>

    <div class="container">
        
        <div class="main-split-container">
            
            <div class="main-image-side">
                <img src="https://mazzbot.xyz/uploads/hosting/IMG_MAZZDQ_1778987716_804.png" alt="Telegram Campaign UI" class="hero-image">
            </div>

            <div class="main-content-side">
                
                <div class="hero">
                    <div class="icon-badge">✈️ TUTORIAL MAZZBOT</div>
                    <h1>Cara Kirim Telegram Campaign</h1>
                    <p>Panduan lengkap menjalankan promosi massal berhari-hari via Telegram dengan perlindungan Anti-Banned (PEER_FLOOD) maksimal.</p>
                </div>

                <div class="step-container">
                    
                    <div class="step-card">
                        <div class="step-icon">🤖</div>
                        <h3>Pilih Jalur & Kecepatan Pengiriman</h3>
                        <p>Telegram memiliki aturan yang jauh lebih ketat dari platform lain. Pilih jalur pengirim Anda (Bot Resmi atau Nomor Pribadi) lalu tentukan kecepatannya:</p>
                        
                        <div class="mode-box mode-safe">
                            <div class="mode-title">🛡️ Mode Safe (Aman - Jeda 5 Menit)</div>
                            <p style="margin:0; color:var(--text-muted);">Sangat diwajibkan untuk pengguna Nomor Pribadi (Userbot) biasa. Jeda waktu panjang ini didesain khusus agar Anda tidak terkena limit <code>PEER_FLOOD</code> dari server Telegram.</p>
                        </div>
                        
                        <div class="mode-box mode-fast">
                            <div class="mode-title">⚡ Mode Fast (Premium - Jeda 20 Detik)</div>
                            <p style="margin:0; color:var(--text-muted);">Pengiriman cepat untuk skala besar.</p>
                            <div class="alert-warning">
                                <strong>⚠️ Panduan Anti-Banned:</strong> HANYA gunakan Mode Fast jika akun Telegram Anda sudah berlangganan <strong>Telegram Premium</strong>, atau Anda menggunakan Bot Telegram Resmi (BotFather) yang limit-nya lebih besar.
                            </div>
                        </div>
                    </div>

                    <div class="step-card">
                        <div class="step-icon">🎯</div>
                        <h3>Masukkan Data Target Penerima</h3>
                        <p>Tempel daftar target Anda. Sistem MazzBot Telegram sangat canggih dan bisa membaca berbagai jenis format target:</p>
                        <ul style="color:var(--text-muted); padding-left: 20px;">
                            <li>Username individual (Contoh: <code>@username_target</code>)</li>
                            <li>Username grup/saluran (Contoh: <code>@grupjualbeli</code>)</li>
                            <li>Link ID internal (Contoh: <code>https://t.me/c/123456</code>)</li>
                        </ul>
                    </div>

                    <div class="step-card">
                        <div class="step-icon">🖼️</div>
                        <h3>Desain Pesan & Upload Media</h3>
                        <p>Susun copywriting penawaran Anda. Untuk lampiran gambar, Anda memiliki dua cara praktis:</p>
                        <ul style="color:var(--text-muted); padding-left: 20px; margin-bottom:0;">
                            <li><strong>Upload Langsung:</strong> Klik tombol 'Pilih File' untuk mengunggah gambar baru dari perangkat.</li>
                            <li><strong>Gunakan URL:</strong> Atau salin link gambar dari Hosting Media MazzBot jika Anda sudah mengunggahnya sebelumnya.</li>
                        </ul>
                    </div>

                    <div class="step-card">
                        <div class="step-icon">🔁</div>
                        <h3>Setel Automasi Pengulangan (Looping)</h3>
                        <p>Isi Durasi Kampanye (Hari) untuk menentukan berapa hari kampanye ini akan diulang otomatis. Tentukan juga Frekuensi Kirim Per Target dalam sehari agar target yang sama tidak menerima pesan ganda.</p>
                    </div>

                </div>

            </div>
        </div>

        <div class="footer-action">
            <a href="https://mazzbot.xyz/telegram.php" class="btn-kembali">⬅️ Tutup Panduan & Kembali ke Aplikasi</a>
        </div>

    </div>

</body>
</html>