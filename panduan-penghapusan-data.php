<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panduan Penghapusan Data - MazzBot</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-base: #020617;
            --accent-cyan: #00f2fe;
            --accent-blue: #4facfe;
            --text-main: #f8fafc;
            --text-dim: #94a3b8;
        }

        body { 
            background-color: var(--bg-base); 
            color: var(--text-dim); 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            line-height: 1.8; 
            padding: 60px 0; 
            overflow-x: hidden; 
            position: relative;
        }

        /* ORBS CAHAYA ANIMASI */
        .ambient-glow-1 { position: fixed; width: 500px; height: 500px; background: radial-gradient(circle, rgba(0,242,254,0.08) 0%, transparent 70%); top: -150px; left: -100px; filter: blur(40px); z-index: -1; animation: floatOrb 8s infinite alternate ease-in-out; }
        .ambient-glow-2 { position: fixed; width: 600px; height: 600px; background: radial-gradient(circle, rgba(59, 130, 246, 0.05) 0%, transparent 70%); bottom: -200px; right: -150px; filter: blur(50px); z-index: -1; animation: floatOrb 10s infinite alternate-reverse ease-in-out; }
        
        @keyframes floatOrb {
            0% { transform: translate(0, 0); }
            100% { transform: translate(30px, 40px); }
        }

        /* KEYFRAMES ANIMASI KONTEN */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .container-legal { max-width: 900px; margin: 0 auto; position: relative; z-index: 10; }
        
        /* KARTU KACA UTAMA */
        .glass-card { 
            background: rgba(15, 23, 42, 0.6); 
            backdrop-filter: blur(25px); 
            -webkit-backdrop-filter: blur(25px); 
            border: 1px solid rgba(255, 255, 255, 0.08); 
            border-radius: 32px; 
            padding: 60px; 
            box-shadow: 0 30px 60px rgba(0,0,0,0.6), inset 0 1px 0 rgba(255,255,255,0.05); 
            animation: fadeUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        .text-gradient { 
            background: linear-gradient(to right, var(--accent-cyan), var(--accent-blue)); 
            -webkit-background-clip: text; 
            -webkit-text-fill-color: transparent; 
        }

        .anim-item { opacity: 0; animation: fadeUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
        .delay-1 { animation-delay: 0.1s; }
        .delay-2 { animation-delay: 0.2s; }
        .delay-3 { animation-delay: 0.3s; }
        .delay-4 { animation-delay: 0.4s; }

        /* BLOK SEKSI PANDUAN */
        .legal-section {
            background: rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.03);
            border-radius: 24px;
            padding: 35px;
            margin-bottom: 25px;
            transition: all 0.4s ease;
        }
        .legal-section:hover {
            background: rgba(15, 23, 42, 0.8);
            border-color: rgba(0, 242, 254, 0.2);
            box-shadow: 0 15px 30px rgba(0,0,0,0.4), inset 0 0 20px rgba(0, 242, 254, 0.05);
            transform: translateY(-3px);
        }

        .legal-section h3 { 
            font-size: 1.25rem; 
            color: var(--text-main); 
            font-weight: 800; 
            display: flex; 
            align-items: center; 
            margin-top: 0;
            margin-bottom: 1.2rem;
            letter-spacing: 0.5px;
        }
        .icon-wrap {
            width: 45px; height: 45px; border-radius: 12px;
            background: rgba(0, 242, 254, 0.1); border: 1px solid rgba(0, 242, 254, 0.2);
            color: var(--accent-cyan); display: flex; align-items: center; justify-content: center;
            margin-right: 15px; font-size: 1.2rem; box-shadow: 0 0 15px rgba(0,242,254,0.1); flex-shrink: 0;
        }

        .legal-content p { font-size: 1rem; margin-bottom: 1rem; line-height: 1.8; color: #cbd5e1; }
        
        /* PLATFORM CARDS (KARTU LANGKAH) */
        .platform-card {
            background: linear-gradient(145deg, rgba(255,255,255,0.03), rgba(0,0,0,0.2));
            border: 1px solid rgba(255,255,255,0.05);
            border-left: 4px solid var(--accent-blue);
            padding: 20px 25px;
            border-radius: 0 16px 16px 0;
            margin-bottom: 15px;
            transition: 0.3s;
        }
        .platform-card:hover {
            background: rgba(0, 242, 254, 0.05);
            border-left-color: var(--accent-cyan);
        }
        .platform-card:last-child { margin-bottom: 0; }
        
        .platform-card strong { color: #fff; font-weight: 700; letter-spacing: 0.5px; display: inline-block; margin-bottom: 5px;}
        .platform-card em { color: var(--accent-cyan); font-style: normal; font-weight: 600; }

        /* CONTACT HIGHLIGHT BOX */
        .contact-highlight {
            background: rgba(14, 165, 233, 0.1);
            border: 1px dashed rgba(14, 165, 233, 0.3);
            border-radius: 16px;
            padding: 20px;
            margin-top: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .contact-highlight .tg-icon {
            width: 50px; height: 50px; border-radius: 50%; background: #0088cc; color: white;
            display: flex; align-items: center; justify-content: center; font-size: 1.5rem;
            box-shadow: 0 5px 15px rgba(0, 136, 204, 0.4); flex-shrink: 0;
        }

        /* TOMBOL KEMBALI */
        .btn-glass { 
            background: rgba(255, 255, 255, 0.03); 
            border: 1px solid rgba(255, 255, 255, 0.1); 
            color: var(--text-main); font-weight: 700; 
            padding: 14px 30px; border-radius: 16px; 
            backdrop-filter: blur(10px); transition: all 0.3s ease; 
            text-decoration: none; display: inline-flex; align-items: center; justify-content: center; 
        }
        .btn-glass:hover { 
            background: rgba(0, 242, 254, 0.1); 
            border-color: var(--accent-cyan); 
            color: var(--accent-cyan); 
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 242, 254, 0.2);
        }

        @media (max-width: 768px) { .glass-card { padding: 30px 20px; } .legal-section { padding: 25px 20px; } }
    </style>
</head>
<body>
    
    <div class="ambient-glow-1"></div>
    <div class="ambient-glow-2"></div>

    <div class="container container-legal">
        <div class="glass-card">
            
            <div class="text-center mb-5 pb-4 anim-item" style="border-bottom: 1px dashed rgba(255,255,255,0.1);">
                <div class="badge bg-dark border border-secondary text-info mb-4 rounded-pill px-4 py-2" style="font-size: 0.8rem; letter-spacing: 1.5px; text-transform: uppercase; box-shadow: 0 0 15px rgba(0,242,254,0.1);">
                    <i class="fa-solid fa-trash-can me-2"></i> Panduan Pengguna
                </div>
                <h1 class="mb-3" style="font-size: 2.8rem; letter-spacing: -1px;">Penghapusan <span class="text-gradient">Data (Data Deletion)</span></h1>
                <p class="text-dim m-0" style="font-size: 0.95rem;">Terakhir diperbarui: <span class="text-white">Mei 2026</span></p>
            </div>
            
            <div class="legal-content">
                
                <div class="anim-item delay-1 mb-5">
                    <p class="text-center fs-6 px-lg-4" style="color: #cbd5e1;">Sesuai dengan pedoman dan kepatuhan privasi global platform pihak ketiga (Meta, TikTok, Google, Shopee, Telegram), Anda memiliki <strong>hak mutlak</strong> untuk mengontrol, mencabut akses, dan menghapus data otorisasi Anda yang terhubung dengan sistem MazzBot kapan saja.</p>
                </div>

                <div class="legal-section anim-item delay-2">
                    <h3><div class="icon-wrap"><i class="fa-solid fa-link-slash"></i></div> Opsi 1: Cabut Akses Instan via Dashboard</h3>
                    <p>Cara paling cepat dan direkomendasikan untuk menghapus Token/API Anda dari server kami:</p>
                    <div class="platform-card" style="border-left-color: #10b981;">
                        <span class="text-dim d-block mb-1" style="font-size: 0.9rem;"><i class="fa-solid fa-1 text-success me-2"></i> Langkah Pertama</span>
                        <strong class="text-white d-block">Login ke dashboard MazzBot Anda.</strong>
                        <hr style="border-color: rgba(255,255,255,0.1); margin: 10px 0;">
                        <span class="text-dim d-block mb-1 mt-2" style="font-size: 0.9rem;"><i class="fa-solid fa-2 text-success me-2"></i> Langkah Kedua</span>
                        <strong class="text-white d-block">Masuk ke menu <em class="text-success">Koneksi / Integrasi</em>.</strong>
                        <hr style="border-color: rgba(255,255,255,0.1); margin: 10px 0;">
                        <span class="text-dim d-block mb-1 mt-2" style="font-size: 0.9rem;"><i class="fa-solid fa-3 text-success me-2"></i> Langkah Ketiga</span>
                        <strong class="text-white d-block">Klik tombol <em class="text-success">Disconnect (Putuskan)</em> pada platform terkait (Meta, TikTok, dll). Data token Anda akan dihancurkan seketika dari database kami.</strong>
                    </div>
                </div>

                <div class="legal-section anim-item delay-3">
                    <h3><div class="icon-wrap"><i class="fa-solid fa-shield-halved"></i></div> Opsi 2: Cabut Akses via Pengaturan Platform</h3>
                    <p>Anda juga dapat mencabut izin aplikasi MazzBot langsung dari pusat keamanan masing-masing penyedia layanan:</p>
                    
                    <div class="platform-card" style="border-left-color: #1877F2;">
                        <strong><i class="fa-brands fa-meta me-2" style="color: #1877F2;"></i>Untuk Meta (Facebook/Instagram)</strong><br>
                        <span class="text-dim" style="font-size: 0.9rem;">Buka <em>Pengaturan & Privasi</em> > <em>Pengaturan</em> > <em>Aplikasi dan Situs Web</em> > Cari akun <strong>MazzBot</strong> > Klik tombol <strong>Hapus</strong>.</span>
                    </div>
                    
                    <div class="platform-card" style="border-left-color: #ff0050;">
                        <strong><i class="fa-brands fa-tiktok me-2" style="color: #ff0050;"></i>Untuk TikTok</strong><br>
                        <span class="text-dim" style="font-size: 0.9rem;">Buka Profil Anda > <em>Pengaturan dan privasi</em> > <em>Keamanan dan login</em> > <em>Kelola izin aplikasi</em> > Cari <strong>MazzBot</strong> > Klik <strong>Hapus akses</strong>.</span>
                    </div>
                    
                    <div class="platform-card" style="border-left-color: #DB4437;">
                        <strong><i class="fa-brands fa-google me-2" style="color: #DB4437;"></i>Untuk Akun Google</strong><br>
                        <span class="text-dim" style="font-size: 0.9rem;">Buka <em>Akun Google Anda (myaccount.google.com)</em> > <em>Keamanan</em> > <em>Aplikasi pihak ketiga yang memiliki akses akun</em> > Cari <strong>MazzBot</strong> > Klik <strong>Hapus Akses</strong>.</span>
                    </div>
                </div>

                <div class="legal-section anim-item delay-4 mb-0">
                    <h3><div class="icon-wrap"><i class="fa-solid fa-server"></i></div> Hapus Akun & Data Penuh Permanen</h3>
                    <p>Jika Anda memutuskan untuk berhenti berlangganan dan ingin kami memusnahkan <strong>seluruh akun MazzBot Anda beserta semua riwayat kampanye, iklan, dan data profil</strong> dari <em>database server utama</em> kami, silakan ajukan permintaan penghapusan data permanen.</p>
                    
                    <div class="contact-highlight">
                        <div class="tg-icon">
                            <i class="fa-brands fa-telegram"></i>
                        </div>
                        <div>
                            <strong class="text-white d-block mb-1" style="font-size: 1.05rem;">Hubungi Tim Administratif (CS)</strong>
                            <p class="text-dim m-0" style="font-size: 0.9rem; line-height: 1.5;">Kirim pesan ke Telegram <a href="https://t.me/mazzdq1520" target="_blank" class="fw-bold" style="color: #38bdf8; text-decoration: none;">@mazzdq1520</a>. Mohon sertakan <strong>Username MazzBot</strong> atau <strong>Email Terdaftar</strong> Anda. Proses pemusnahan data akan diselesaikan selambat-lambatnya dalam 1x24 jam.</p>
                        </div>
                    </div>
                </div>

            </div>

            <div class="text-center mt-5 pt-4 anim-item delay-4" style="border-top: 1px dashed rgba(255,255,255,0.1);">
                <a href="index.php" class="btn-glass">
                    <i class="fa-solid fa-arrow-left me-2"></i> Kembali ke Beranda
                </a>
            </div>
            
        </div>
    </div>
</body>
</html>