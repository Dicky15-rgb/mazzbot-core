<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panduan Broadcast WA - MazzBot</title>
    <style>
        /* === TEMA TERANG PREMIUM (LIGHT MODE) === */
        :root {
            --bg-body: #F8FAFC; /* Putih keabu-abuan (Slate 50) */
            --bg-card: #FFFFFF; /* Putih bersih untuk kartu */
            --primary: #10B981; /* Hijau MazzBot */
            --primary-glow: rgba(16, 185, 129, 0.25);
            --secondary: #3B82F6;
            --text-main: #0F172A; /* Abu-abu sangat gelap (Slate 900) */
            --text-muted: #64748B; /* Abu-abu netral (Slate 500) */
            --border: #E2E8F0; /* Garis batas abu-abu terang */
            --danger: #EF4444; /* Merah terang */
        }

        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background-color: var(--bg-body);
            /* Gradien radial halus di atas agar tidak terlalu polos */
            background-image: radial-gradient(circle at 50% 0%, rgba(16, 185, 129, 0.08) 0%, transparent 50%);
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
            0% { transform: translateY(0px); box-shadow: 0 15px 35px -10px rgba(0,0,0,0.1); }
            50% { transform: translateY(-10px); box-shadow: 0 25px 45px -10px rgba(16, 185, 129, 0.2); }
            100% { transform: translateY(0px); box-shadow: 0 15px 35px -10px rgba(0,0,0,0.1); }
        }

        @keyframes pulseGlow {
            0% { box-shadow: 0 0 0 0 var(--primary-glow); }
            70% { box-shadow: 0 0 15px 10px rgba(16, 185, 129, 0); }
            100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }

        /* Teks Format Code */
        code {
            background-color: #F1F5F9;
            color: #E11D48;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: Consolas, monospace;
            font-size: 0.9em;
        }

        /* === LAYOUT UTAMA === */
        .container {
            max-width: 850px;
            margin: 0 auto;
            padding: 50px 20px;
        }

        /* === HERO SECTION (HEADER) === */
        .hero {
            text-align: center;
            margin-bottom: 50px;
            animation: fadeInUp 0.8s ease-out forwards;
        }

        .icon-badge {
            display: inline-block;
            background: rgba(16, 185, 129, 0.15);
            color: var(--primary);
            padding: 8px 16px;
            border-radius: 30px;
            font-weight: 700;
            font-size: 0.9rem;
            margin-bottom: 20px;
            border: 1px solid rgba(16, 185, 129, 0.3);
            letter-spacing: 1px;
        }

        .hero h1 {
            font-size: 2.8rem;
            margin: 0 0 15px 0;
            /* Gradien gelap untuk judul di tema terang */
            background: linear-gradient(to right, #0F172A, #334155);
            -webkit-background-clip: text;
            color: transparent;
            line-height: 1.2;
            font-weight: 800;
        }

        .hero p {
            color: var(--text-muted);
            font-size: 1.15rem;
            max-width: 600px;
            margin: 0 auto;
        }

        /* Gambar Utama (Gambar gelap akan sangat kontras di sini) */
        .hero-image {
            width: 100%;
            border-radius: 20px;
            border: 1px solid var(--border);
            margin-top: 40px;
            animation: floatImage 6s ease-in-out infinite;
        }

        /* === KARTU LANGKAH (STEPS) === */
        .step-container {
            position: relative;
            margin-top: 40px;
        }

        /* Garis Vertikal Penghubung di Desktop */
        .step-container::before {
            content: '';
            position: absolute;
            top: 20px;
            bottom: 20px;
            left: 35px;
            width: 2px;
            background: linear-gradient(to bottom, var(--primary), transparent);
            z-index: 0;
        }

        .step-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 35px 35px 35px 85px;
            margin-bottom: 30px;
            position: relative;
            box-shadow: 0 10px 30px rgba(0,0,0,0.03); /* Bayangan sangat halus */
            transition: all 0.3s ease;
            opacity: 0;
            animation: fadeInUp 0.8s cubic-bezier(0.2, 0.8, 0.2, 1) forwards;
            z-index: 1;
        }

        /* Delay Animasi */
        .step-card:nth-child(1) { animation-delay: 0.2s; }
        .step-card:nth-child(2) { animation-delay: 0.4s; }
        .step-card:nth-child(3) { animation-delay: 0.6s; }

        .step-card:hover {
            transform: translateX(10px);
            border-color: rgba(16, 185, 129, 0.4);
            box-shadow: -10px 15px 30px rgba(16, 185, 129, 0.08);
        }

        /* Ikon Lingkaran Mengapung */
        .step-icon {
            position: absolute;
            top: 30px;
            left: 10px;
            background: var(--bg-card);
            color: var(--text-main);
            font-size: 1.5rem;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 3px solid var(--primary);
            box-shadow: 0 0 15px var(--primary-glow);
            animation: pulseGlow 3s infinite;
            z-index: 2;
        }

        .step-card h3 {
            margin-top: 0;
            font-size: 1.4rem;
            margin-bottom: 15px;
            color: var(--text-main);
        }

        /* === BOX MODE & ALERT === */
        .mode-box {
            background: #F1F5F9; /* Abu-abu sangat terang */
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            transition: background 0.3s;
        }
        
        .mode-box:hover { background: #E2E8F0; border-color: #CBD5E1; }
        .mode-title { font-weight: 700; display: flex; align-items: center; gap: 10px; margin-bottom: 10px; font-size: 1.1rem; }
        .mode-normal .mode-title { color: var(--primary); }
        .mode-fast .mode-title { color: var(--danger); }
        
        .alert-danger {
            background: #FEE2E2; /* Merah sangat terang */
            border-left: 4px solid var(--danger);
            padding: 15px; margin-top: 15px; border-radius: 8px;
            color: #991B1B; /* Teks merah gelap agar terbaca jelas */
            font-size: 0.95rem;
        }

        /* === FOOTER ACTION === */
        .footer-action {
            text-align: center;
            margin-top: 60px;
            padding-top: 30px;
            border-top: 1px solid var(--border);
            animation: fadeInUp 1s ease-out forwards;
            animation-delay: 0.8s;
            opacity: 0;
        }

        .btn-kembali {
            display: inline-block;
            background: #FFFFFF;
            color: var(--text-main);
            padding: 12px 30px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            border: 1px solid var(--border);
            box-shadow: 0 2px 4px rgba(0,0,0,0.02);
            transition: all 0.3s;
        }

        .btn-kembali:hover {
            background: #F1F5F9;
            border-color: #CBD5E1;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }

        /* === MOBILE RESPONSIVE === */
        @media (max-width: 768px) {
            .hero h1 { font-size: 2.2rem; }
            .hero-image { margin-top: 30px; }
            .step-container::before { display: none; } /* Hilangkan garis vertikal di HP */
            
            .step-card {
                padding: 30px 20px 20px 20px;
                margin-top: 40px; /* Jarak untuk ikon yang naik ke atas */
            }
            
            .step-card:hover { transform: translateY(-5px); } /* Ganti efek hover ke atas */
            
            /* Pindahkan ikon ke tengah atas kartu pada layar kecil */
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
        
        <div class="hero">
            <div class="icon-badge">✨ TUTORIAL MAZZBOT</div>
            <h1>Cara Kirim WA Broadcast</h1>
            <p>Panduan lengkap menggunakan Campaign Builder untuk mengirim pesan promosi massal dengan aman, cepat, dan terotomatisasi penuh.</p>
            
            <img src="https://mazzbot.xyz/uploads/hosting/IMG_MAZZDQ_1778946086_939.jpg" alt="Campaign Builder UI" class="hero-image">
        </div>

        <div class="step-container">
            
            <div class="step-card">
                <div class="step-icon">⚙️</div>
                <h3>Pilih Akun & Kecepatan Pengiriman</h3>
                <p>Tentukan nomor pengirim Anda dan pilih "kendaraan" mesin kampanye Anda:</p>
                
                <div class="mode-box mode-normal">
                    <div class="mode-title">🛡️ Mode Safe (Normal & Natural)</div>
                    <p style="margin:0; color:var(--text-muted);">Sistem menyuntikkan jeda acak 5-8 detik antar pesan. Strategi terbaik untuk meniru perilaku manusia agar nomor WhatsApp Anda aman dari blokir Meta.</p>
                </div>
                
                <div class="mode-box mode-fast">
                    <div class="mode-title">⚡ Mode Fast (Sultan Speed)</div>
                    <p style="margin:0; color:var(--text-muted);">Tembakan tanpa jeda dengan performa hingga 1.000 pesan per menit.</p>
                    <div class="alert-danger">
                        <strong>⚠️ Peringatan:</strong> Hanya untuk pengguna WhatsApp API Cloud berlimit tinggi atau nomor sekali pakai. Menggunakannya di nomor reguler berisiko sangat tinggi diblokir permanen.
                    </div>
                </div>
            </div>

            <div class="step-card">
                <div class="step-icon">👥</div>
                <h3>Siapkan Data Target Penerima</h3>
                <p>Tempel daftar target *leads* atau pelanggan Anda di kotak yang tersedia. Pastikan Anda mengikuti aturan format berikut:</p>
                <ul style="color:var(--text-muted); padding-left: 20px;">
                    <li>Gunakan kode negara, bukan angka nol (Contoh benar: <code>628123...</code>).</li>
                    <li>Wajib satu baris untuk satu nomor WhatsApp.</li>
                    <li>Punya ribuan kontak? Klik tombol biru <strong>Import TXT/CSV</strong> di pojok kanan atas untuk memuat data otomatis.</li>
                </ul>
            </div>

            <div class="step-card">
                <div class="step-icon">✍️</div>
                <h3>Susun Pesan & Lampirkan Media</h3>
                <p>Ketik "kata-kata sakti" penawaran Anda. Gunakan format standar WhatsApp seperti <strong>*Tebal*</strong> untuk judul atau <em>_Miring_</em> untuk syarat ketentuan.</p>
                <p style="color:var(--text-muted); margin-bottom: 0;"><strong>Ingin mengirim gambar?</strong> Unggah brosur Anda ke menu *Hosting Gambar* di MazzBot, lalu *copy-paste* tautannya ke kolom URL Media di atas kotak pesan.</p>
            </div>

        </div>

        <div class="footer-action">
            <a href="https://mazzbot.xyz/broadcast_wa.php" class="btn-kembali" onclick="window.close();">⬅️ Tutup Panduan & Kembali ke Aplikasi</a>
        </div>

    </div>

</body>
</html>
