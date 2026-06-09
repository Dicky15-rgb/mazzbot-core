<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'koneksi.php'; 

$query_setting = @mysqli_query($conn, "SELECT nilai FROM pengaturan_global WHERE kunci = 'mode_maintenance'");
if ($query_setting && mysqli_num_rows($query_setting) > 0) {
    $setting = mysqli_fetch_assoc($query_setting);
    if (strtoupper($setting['nilai']) === 'ON' && (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin')) {
        header("Location: sedang_perbaikan.php"); exit();
    }
}

$is_logged_in = isset($_SESSION['log_masuk']);
$panel_url = $is_logged_in ? "dashboard.php" : "login.php";
$logo_url = "https://dqstore20.wordpress.com/wp-content/uploads/2026/04/f6b00655-f303-44b4-b562-589679295851.jpg";
$halaman_sekarang = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="facebook-domain-verification" content="3rxruwabm11lwsg1s1j1mriwu8305p" />
    <title>MazzBot</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <style>
        :root {
            --bg-base: #040914; 
            --accent-cyan: #00f2fe;
            --accent-blue: #4facfe;
            --text-main: #f8fafc;
            --text-dim: #94a3b8;
            --card-glass: rgba(13, 20, 36, 0.6);
            --card-border: rgba(255, 255, 255, 0.08);
        }

        /* BACKGROUND GRID AJAIB */
        body { 
            background-color: var(--bg-base); 
            background-image: 
                linear-gradient(rgba(255, 255, 255, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
            background-size: 40px 40px;
            color: var(--text-main); 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            overflow-x: hidden; 
            display: flex; 
            flex-direction: column; 
            min-height: 100vh; 
        }
        
        .ambient-glow { position: fixed; width: 800px; height: 800px; background: radial-gradient(circle, rgba(0,242,254,0.08) 0%, transparent 70%); top: -200px; left: 50%; transform: translateX(-50%); z-index: -1; pointer-events: none; animation: pulseGlow 8s infinite alternate; }
        @keyframes pulseGlow { 0% { opacity: 0.5; transform: translateX(-50%) scale(1); } 100% { opacity: 1; transform: translateX(-50%) scale(1.1); } }
        
        .navbar { background: rgba(4, 9, 20, 0.85); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); border-bottom: 1px solid rgba(255,255,255,0.05); padding: 15px 0; transition: all 0.3s ease; z-index: 1000; }
        .navbar-brand img { height: 40px; border-radius: 8px; box-shadow: 0 0 15px rgba(0, 242, 254, 0.4); transition: 0.3s; }
        .navbar-brand:hover img { transform: scale(1.05); box-shadow: 0 0 25px rgba(0, 242, 254, 0.6); }
        .nav-link { color: var(--text-main) !important; font-weight: 500; font-size: 0.95rem; margin: 0 10px; transition: 0.3s; position: relative; }
        .nav-link:hover, .nav-link.active { color: var(--accent-cyan) !important; }
        .nav-link.active::after { content: ''; position: absolute; bottom: -5px; left: 10%; width: 80%; height: 2px; background: var(--accent-cyan); border-radius: 2px; box-shadow: 0 0 10px var(--accent-cyan); }

        .btn-gradient { background: linear-gradient(135deg, var(--accent-cyan) 0%, var(--accent-blue) 100%); color: #000; font-weight: 700; padding: 12px 25px; border-radius: 12px; text-decoration: none; transition: all 0.3s ease; display: inline-flex; justify-content: center; align-items: center; position: relative; overflow: hidden; }
        .btn-gradient:hover { transform: translateY(-3px); color: #000; box-shadow: 0 10px 20px rgba(0, 242, 254, 0.4); }
        .btn-glass { background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.1); color: #f8fafc; font-weight: 600; padding: 12px 25px; border-radius: 12px; text-decoration: none; transition: all 0.3s ease; display: inline-flex; justify-content: center; align-items: center; }
        .btn-glass:hover { background: rgba(255, 255, 255, 0.1); border-color: var(--accent-cyan); color: var(--accent-cyan); transform: translateY(-3px); }
        .text-gradient { background: linear-gradient(to right, var(--accent-cyan), var(--accent-blue)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .text-gradient-purple { background: linear-gradient(to right, var(--accent-blue), #b066ff); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }

        .page-wrapper { padding-top: 120px; flex-grow: 1; padding-bottom: 50px; z-index: 1; }

        @media (max-width: 991px) {
            .navbar-collapse { background: rgba(4, 9, 20, 0.95); padding: 20px; border-radius: 15px; margin-top: 15px; text-align: center; border: 1px solid rgba(255,255,255,0.1); }
            .nav-link.active::after { display: none; }
        }
    </style>

<script>
!function (w, d, t) {
  w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie","holdConsent","revokeConsent","grantConsent"],ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(
var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e},ttq.load=function(e,n){var r="https://analytics.tiktok.com/i18n/pixel/events.js",o=n&&n.partner;ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=r,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};n=document.createElement("script")
;n.type="text/javascript",n.async=!0,n.src=r+"?sdkid="+e+"&lib="+t;e=document.getElementsByTagName("script")[0];e.parentNode.insertBefore(n,e)};

  ttq.load('D83TJUJC77UABJ455H7G');
  ttq.page();
}(window, document, 'ttq');
</script>
</head>
<body>
    <div class="ambient-glow"></div>

    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container" data-aos="fade-down" data-aos-duration="800">
            <a class="navbar-brand d-flex align-items-center" href="index.php">
                <img src="<?= $logo_url ?>" alt="MazzBot" class="me-3">
                <span class="fw-bold fs-4 text-white">MAZZ<span class="text-gradient">BOT</span></span>
            </a>
            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"><i class="fa-solid fa-bars-staggered text-white fs-4"></i></button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center gap-2">
                    <li class="nav-item"><a class="nav-link <?= ($halaman_sekarang == 'fitur.php') ? 'active' : '' ?>" href="fitur.php">Fitur Utama</a></li>
                    <li class="nav-item"><a class="nav-link <?= ($halaman_sekarang == 'cara_kerja.php') ? 'active' : '' ?>" href="cara_kerja.php">Cara Kerja</a></li>
                    <li class="nav-item"><a class="nav-link <?= ($halaman_sekarang == 'testimoni.php') ? 'active' : '' ?>" href="testimoni.php">Testimoni</a></li>
                    <li class="nav-item"><a class="nav-link <?= ($halaman_sekarang == 'paket_harga.php') ? 'active' : '' ?>" href="paket_harga.php">Paket Harga</a></li>
                    <li class="nav-item ms-lg-3"><a href="<?= $panel_url ?>" class="btn-glass px-4 py-2"><i class="fa-solid <?= $is_logged_in ? 'fa-table-columns' : 'fa-right-to-bracket' ?> me-2"></i> <?= $is_logged_in ? 'Dashboard' : 'Client Area' ?></a></li>
                </ul>
            </div>
        </div>
    </nav>