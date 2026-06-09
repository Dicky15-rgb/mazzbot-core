<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Syarat & Ketentuan - MazzBot</title>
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
        .ambient-glow-1 { position: fixed; width: 500px; height: 500px; background: radial-gradient(circle, rgba(0,242,254,0.08) 0%, transparent 70%); top: -150px; right: -100px; filter: blur(40px); z-index: -1; animation: floatOrb 8s infinite alternate ease-in-out; }
        .ambient-glow-2 { position: fixed; width: 600px; height: 600px; background: radial-gradient(circle, rgba(59, 130, 246, 0.05) 0%, transparent 70%); bottom: -200px; left: -150px; filter: blur(50px); z-index: -1; animation: floatOrb 10s infinite alternate-reverse ease-in-out; }
        
        @keyframes floatOrb {
            0% { transform: translate(0, 0); }
            100% { transform: translate(-30px, -40px); }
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

        /* BLOK SEKSI SYARAT */
        .legal-section {
            background: rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.03);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 25px;
            transition: all 0.4s ease;
        }
        .legal-section:hover {
            background: rgba(15, 23, 42, 0.8);
            border-color: rgba(0, 242, 254, 0.2);
            box-shadow: 0 15px 30px rgba(0,0,0,0.4), inset 0 0 20px rgba(0, 242, 254, 0.05);
            transform: translateX(10px);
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
            width: 40px; height: 40px; border-radius: 12px;
            background: rgba(0, 242, 254, 0.1); border: 1px solid rgba(0, 242, 254, 0.2);
            color: var(--accent-cyan); display: flex; align-items: center; justify-content: center;
            margin-right: 15px; font-size: 1.1rem; box-shadow: 0 0 15px rgba(0,242,254,0.1);
        }

        .legal-content p { font-size: 1rem; margin-bottom: 1rem; line-height: 1.8; color: #cbd5e1; }
        
        /* CUSTOM LIST BULLET */
        .legal-list { list-style: none; padding-left: 0; margin-bottom: 0; }
        .legal-list li { 
            position: relative; padding-left: 28px; margin-bottom: 12px; font-size: 0.95rem; color: #cbd5e1;
        }
        .legal-list li::before {
            content: ''; position: absolute; left: 0; top: 10px; width: 8px; height: 8px;
            background: var(--accent-blue); border-radius: 50%; box-shadow: 0 0 10px var(--accent-blue);
        }
        .legal-list li strong { color: #fff; font-weight: 700; }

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

        @media (max-width: 768px) { .glass-card { padding: 30px 20px; } .legal-section:hover { transform: none; } }
    </style>
</head>
<body>
    
    <div class="ambient-glow-1"></div>
    <div class="ambient-glow-2"></div>

    <div class="container container-legal">
        <div class="glass-card">
            
            <div class="text-center mb-5 pb-4 anim-item" style="border-bottom: 1px dashed rgba(255,255,255,0.1);">
                <div class="badge bg-dark border border-secondary text-info mb-4 rounded-pill px-4 py-2" style="font-size: 0.8rem; letter-spacing: 1.5px; text-transform: uppercase; box-shadow: 0 0 15px rgba(0,242,254,0.1);">
                    <i class="fa-solid fa-file-contract me-2"></i> Dokumen Syarat
                </div>
                <h1 class="mb-3" style="font-size: 2.8rem; letter-spacing: -1px;">Syarat & <span class="text-gradient">Ketentuan</span></h1>
                <p class="text-dim m-0" style="font-size: 0.95rem;">Terakhir diperbarui: <span class="text-white">Mei 2026</span></p>
            </div>
            
            <div class="legal-content">
                
                <div class="anim-item delay-1 mb-5">
                    <p class="text-center fs-6 px-lg-4" style="color: #cbd5e1;">Dengan mengakses dan menggunakan platform <strong>MazzBot</strong>, Anda secara otomatis menyetujui seluruh syarat dan ketentuan di bawah ini. Harap baca dengan seksama demi kenyamanan dan keamanan bersama.</p>
                </div>

                <div class="legal-section anim-item delay-2">
                    <h3><div class="icon-wrap"><i class="fa-solid fa-scale-balanced"></i></div> 1. Penggunaan Layanan</h3>
                    <p>MazzBot menyediakan alat otomasi SaaS untuk manajemen pesan, periklanan, dan postingan media sosial secara terpusat. Anda setuju untuk menggunakan layanan ini hanya untuk tujuan yang sah, etis, dan tidak melanggar hukum yang berlaku di wilayah hukum tempat Anda beroperasi.</p>
                </div>

                <div class="legal-section anim-item delay-3">
                    <h3><div class="icon-wrap"><i class="fa-solid fa-globe"></i></div> 2. Kepatuhan Platform Pihak Ketiga</h3>
                    <p>MazzBot bekerja melalui integrasi API resmi maupun metode otomasi lainnya. Anda wajib mematuhi <strong>Standar Komunitas</strong> setiap platform (Meta, TikTok, Google, Shopee, Telegram, dan WhatsApp). Pengguna dilarang keras menggunakan MazzBot untuk:</p>
                    <ul class="legal-list">
                        <li><strong>Konten Terlarang:</strong> Mengirimkan materi yang mengandung SARA, pornografi, perjudian ilegal, penipuan, atau kekerasan.</li>
                        <li><strong>Aktivitas Malicious:</strong> Melakukan eksploitasi sistem, serangan siber, atau manipulasi API yang merugikan platform pihak ketiga.</li>
                        <li><strong>Pelanggaran Privasi:</strong> Melakukan scraping data pribadi orang lain tanpa izin atau melakukan spamming massal yang mengganggu.</li>
                    </ul>
                </div>

                <div class="legal-section anim-item delay-4">
                    <h3><div class="icon-wrap"><i class="fa-solid fa-user-shield"></i></div> 3. Keamanan & Tanggung Jawab Akun</h3>
                    <p>Anda bertanggung jawab penuh atas segala aktivitas yang terjadi di dalam akun MazzBot Anda. Kerahasiaan kredensial akses (Password, Access Token, API Key) sepenuhnya berada di bawah kendali pengguna. MazzBot tidak bertanggung jawab atas kerugian akibat kelalaian pengguna dalam menjaga akses akun tersebut.</p>
                </div>

                <div class="legal-section anim-item delay-5 mb-0">
                    <h3><div class="icon-wrap"><i class="fa-solid fa-server"></i></div> 4. Jaminan Layanan (SLA)</h3>
                    <p class="m-0">Kami berkomitmen menjaga kestabilan server secara maksimal. Namun, MazzBot tidak memberikan kompensasi atas gangguan layanan yang disebabkan oleh faktor di luar kendali kami, seperti kebijakan blokir mendadak dari platform pihak ketiga, pemeliharaan darurat penyedia data center, atau perubahan struktur API yang dilakukan oleh pemilik platform asal.</p>
                </div>

            </div>

            <div class="text-center mt-5 pt-4 anim-item delay-5" style="border-top: 1px dashed rgba(255,255,255,0.1);">
                <a href="index.php" class="btn-glass">
                    <i class="fa-solid fa-arrow-left me-2"></i> Kembali ke Beranda
                </a>
            </div>
            
        </div>
    </div>
</body>
</html>