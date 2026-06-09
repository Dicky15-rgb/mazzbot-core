<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'koneksi.php'; // WAJIB ADA AGAR DATABASE TERBACA

$nama_aktif = $_SESSION['username'] ?? 'Tamu';
$avatar_google = $_SESSION['avatar'] ?? null; // <-- BACA AVATAR JIKA ADA

// ==============================================================
// AWAL GATEKEEPER KEAMANAN IP
// ==============================================================
$gatekeeper_uname = $_SESSION['username'] ?? '';
$gatekeeper_role = $_SESSION['role'] ?? 'member';

// 🚀 BYPASS VVIP: Jika yang login BUKAN admin, dan BUKAN testerShopee, MAKA CEK IP-NYA
if ($gatekeeper_role !== 'admin' && $gatekeeper_uname !== 'tester_shopee' && !empty($gatekeeper_uname)) {
    
    $cek_ip_db = $conn->query("SELECT whitelist_ip FROM pengguna WHERE username = '$gatekeeper_uname'");
    if($cek_ip_db && $cek_ip_db->num_rows > 0) {
        $data_ip_db = $cek_ip_db->fetch_assoc();
        $halaman_sekarang = basename($_SERVER['PHP_SELF']);
        
        // Jika IP kosong dan mencoba buka halaman selain keamanan_ip.php/logout.php, paksa redirect!
        if (empty($data_ip_db['whitelist_ip']) && $halaman_sekarang !== 'keamanan_ip.php' && $halaman_sekarang !== 'logout.php') {
            header("Location: keamanan_ip.php?wajib_ip=1");
            exit;
        }
    }
}
// ==============================================================

// ==============================================================
// AMBIL STATUS SAKLAR ADMIN DARI DATABASE
// ==============================================================
$status_admin_saat_ini = 'online'; // Default
if (isset($conn)) {
    $q_status = $conn->query("SELECT nilai FROM pengaturan_global WHERE kunci = 'status_admin' LIMIT 1");
    if ($q_status && $q_status->num_rows > 0) {
        $status_admin_saat_ini = strtolower(trim($q_status->fetch_assoc()['nilai']));
    } else {
        // Jika belum ada di DB, buat otomatis
        $conn->query("INSERT INTO pengaturan_global (kunci, nilai) VALUES ('status_admin', 'online')");
    }
}
$is_saklar_on = ($status_admin_saat_ini === 'online');
// ==============================================================

// ==============================================================
// SINKRONISASI PANGKAT & AUTO-DOWNGRADE REALTIME
// ==============================================================
if ($nama_aktif !== 'Tamu' && isset($conn)) {
    $cek_user = $conn->query("SELECT role, level, expired_date FROM pengguna WHERE username = '$nama_aktif'");
    
    if ($cek_user && $cek_user->num_rows > 0) {
        $data_user = $cek_user->fetch_assoc();
        
        // PAKSA BROWSER UPDATE PANGKAT DARI DATABASE
        $_SESSION['role'] = $data_user['role'];
        $_SESSION['level'] = $data_user['level'];

        $role_sekarang = strtolower($data_user['role']); 
        $level_sekarang = strtolower($data_user['level']); 
        
        // Cek Expired (Kecuali Admin)
        if ($role_sekarang !== 'admin' && $level_sekarang !== 'free' && !empty($data_user['expired_date'])) {
            if (time() > strtotime($data_user['expired_date'])) {
                $conn->query("UPDATE pengguna SET level = 'free' WHERE username = '$nama_aktif'");
                $_SESSION['level'] = 'free'; 
            }
        }
    }
}
// ==============================================================

// ==============================================================
// AMBIL DATA PENGUMUMAN SISTEM & NOTIFIKASI
// ==============================================================
$jml_notif_baru = 0;
$data_notifikasi = [];
$pengumuman_sistem = [];

if ($nama_aktif !== 'Tamu' && isset($conn)) {
    // 1. Ambil Pengumuman Sistem
    $q_pengumuman = $conn->query("SELECT pesan, diupdate_pada FROM pengumuman ORDER BY diupdate_pada DESC LIMIT 2");
    if ($q_pengumuman && $q_pengumuman->num_rows > 0) {
        while($row = $q_pengumuman->fetch_assoc()) {
            $pengumuman_sistem[] = $row;
        }
    }

    // 2. Hitung notif yang belum dibaca
    $cek_notif = $conn->query("SELECT COUNT(id) as total FROM notifikasi WHERE username = '$nama_aktif' AND is_read = 0");
    if ($cek_notif && $cek_notif->num_rows > 0) {
        $jml_notif_baru = $cek_notif->fetch_assoc()['total'];
    }

    // 3. Ambil 5 notif terbaru
    $q_notif = $conn->query("SELECT * FROM notifikasi WHERE username = '$nama_aktif' ORDER BY created_at DESC LIMIT 5");
    if ($q_notif && $q_notif->num_rows > 0) {
        while ($row = $q_notif->fetch_assoc()) {
            $data_notifikasi[] = $row;
        }
    }
}
// ==============================================================

$role_teks = (isset($_SESSION['role']) && $_SESSION['role'] == 'admin') ? 'Admin' : (ucfirst($_SESSION['level'] ?? 'Member'));
$inisial = strtoupper(substr($nama_aktif, 0, 2));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MazzBot - Command Center Premium</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        :root {
            /* TEMA TERANG ENTERPRISE */
            --bg-base: #f8fafc; 
            --bg-component: #ffffff;
            --primary: #0ea5e9; /* Biru profesional */
            --primary-glow: rgba(14, 165, 233, 0.2);
            --border: #e2e8f0; 
            --text-main: #0f172a; /* Gelap elegan */
            --text-dim: #64748b; /* Abu-abu profesional */
        }

        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            background-color: var(--bg-base); 
            color: var(--text-main); 
            margin: 0; 
            overflow-x: hidden; 
        }
        .text-dim { color: var(--text-dim); }
        .text-cyan { color: var(--primary) !important; }
        .text-warning { color: #f59e0b !important; }
        .text-success { color: #10b981 !important; } 
        .text-danger { color: #ef4444 !important; }
        
        .custom-card { 
            border-radius: 16px; 
            padding: 24px; 
            background: var(--bg-component) !important; 
            border: 1px solid var(--border); 
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
            transition: all 0.3s ease;
        }
        .custom-card:hover { border-color: #cbd5e1; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1); transform: translateY(-2px); }
        
        .form-control, .form-select { 
            background: #ffffff !important; 
            border: 1px solid #cbd5e1 !important; 
            color: var(--text-main) !important; 
            font-size: 0.95rem; 
            padding: 12px 15px; 
            border-radius: 10px;
            transition: 0.3s;
        }
        .form-control::placeholder { color: #94a3b8; }
        .form-control:focus, .form-select:focus { border-color: var(--primary) !important; box-shadow: 0 0 0 4px var(--primary-glow) !important; outline: none; }
        .form-label { color: var(--text-dim); font-weight: 700; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;}

        .btn { border-radius: 10px; font-weight: 600; padding: 10px 20px; transition: 0.3s; }
        
        /* KOMPONEN HEADER & SIDEBAR TERANG */
        .topbar { background: var(--bg-component); border-bottom: 1px solid var(--border); padding: 0 25px; height: 70px; display: flex; align-items: center; position: fixed; top: 0; width: 100%; z-index: 1000; justify-content: space-between; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.02); }
        .brand-logo { font-size: 1.25rem; font-weight: 800; color: var(--text-main); text-decoration: none; display: flex; align-items: center; gap: 12px; letter-spacing: -0.5px;}
        
        .sidebar { width: 240px; position: fixed; top: 70px; left: 0; height: calc(100vh - 70px); background: var(--bg-component); border-right: 1px solid var(--border); overflow-y: auto; padding: 15px 0; transition: transform 0.3s ease; z-index: 999; }
        .main-wrapper { margin-left: 240px; margin-top: 70px; padding: 30px; min-height: calc(100vh - 70px); transition: margin 0.3s ease; }
        
        /* CSS Sidebar Links */
        .sidebar-menu { list-style: none; padding: 0; margin: 0; }
        .sidebar-link { display: flex; align-items: center; padding: 10px 18px; color: var(--text-dim); text-decoration: none; font-weight: 600; font-size: 0.9rem; transition: 0.2s; border-radius: 8px; margin: 4px 15px; }
        .sidebar-link i.icon-main { width: 24px; text-align: center; font-size: 1.1rem; margin-right: 10px; transition: 0.2s; color: #94a3b8;}
        .sidebar-link:hover { color: var(--text-main); background: #f1f5f9; }
        .sidebar-link:hover i.icon-main { color: var(--text-main); }
        .sidebar-link.active { color: var(--primary); background: #f0f9ff; font-weight: 700; border-left: 3px solid var(--primary); border-radius: 0 8px 8px 0;}
        .sidebar-link.active i.icon-main { color: var(--primary); }
        
        /* CSS Nav Icon Button (Lonceng & Utils) */
        .nav-icon-btn { width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; border-radius: 50%; color: var(--text-dim); text-decoration: none; transition: 0.2s; position: relative; }
        .nav-icon-btn:hover { background-color: #f1f5f9; color: var(--text-main); }
        
        /* CSS Dropdown Notifikasi Terang */
        .dropdown-menu-custom { background: var(--bg-component); border: 1px solid var(--border); box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1); border-radius: 12px; padding: 0; overflow: hidden; margin-top: 10px !important;}
        .dropdown-menu-custom .dropdown-item { color: var(--text-main); transition: 0.2s; padding: 12px 16px; border-bottom: 1px solid var(--border); }
        .dropdown-menu-custom .dropdown-item:hover { background: #f8fafc; color: var(--primary); }
        .dropdown-menu-custom .dropdown-item:last-child { border-bottom: none; }
        .notif-badge { position: absolute; top: 4px; right: 4px; font-size: 0.55rem; padding: 3px 5px; border: 2px solid var(--bg-component); }

        /* SAKLAR ADMIN BOT */
        .switch-container { display: flex; align-items: center; gap: 10px; }
        .switch { position: relative; display: inline-block; width: 40px; height: 22px; margin-bottom: 0; }
        .switch input { opacity: 0; width: 0; height: 0; }
        .slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #cbd5e1; transition: .3s; border-radius: 22px; }
        .slider:before { position: absolute; content: ""; height: 16px; width: 16px; left: 3px; bottom: 3px; background-color: white; transition: .3s; border-radius: 50%; box-shadow: 0 2px 4px rgba(0,0,0,0.2); }
        input:checked + .slider { background-color: #10b981; } 
        input:checked + .slider:before { transform: translateX(18px); }
        .status-text { font-size: 0.75rem; font-weight: 700; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.5px; transition: 0.3s; }
        .status-text.online-text { color: #10b981; }

        /* SAAS PROFILE COMPONENT */
        .profile-wrapper { display: flex; align-items: center; gap: 12px; padding: 6px 10px; border-radius: 10px; transition: 0.2s; cursor: pointer; text-decoration: none;}
        .profile-wrapper:hover { background-color: #f1f5f9; }
        .status-dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; background-color: #10b981; margin-right: 4px; box-shadow: 0 0 0 2px #d1fae5; }

        #sidebar-overlay { position: fixed; top: 70px; left: 0; right: 0; bottom: 0; background: rgba(15, 23, 42, 0.4); backdrop-filter: blur(2px); z-index: 998; opacity: 0; visibility: hidden; transition: 0.3s; }
        #sidebar-overlay.active { opacity: 1; visibility: visible; }

        /* Vertical Divider Custom */
        .v-divider { width: 1px; height: 28px; background-color: var(--border); margin: 0 5px; }

        @media (max-width: 991.98px) {
            .topbar { padding: 0 15px; } 
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            .main-wrapper { margin-left: 0; padding: 20px 15px; }
            .profile-text, .status-text, .v-divider { display: none; }
        }
    </style>

    <script>
    !function(f,b,e,v,n,t,s)
    {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
    n.callMethod.apply(n,arguments):n.queue.push(arguments)};
    if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
    n.queue=[];t=b.createElement(e);t.async=!0;
    t.src=v;s=b.getElementsByTagName(e)[0];
    s.parentNode.insertBefore(t,s)}(window, document,'script',
    'https://connect.facebook.net/en_US/fbevents.js');
    fbq('init', '1270929838009006');
    fbq('track', 'PageView');
    </script>
    <noscript><img height="1" width="1" style="display:none"
    src="https://www.facebook.com/tr?id=1270929838009006&ev=PageView&noscript=1"
    /></noscript>
</head>
<body>
    <header class="topbar">
        <div class="d-flex align-items-center">
            <button id="mobile-toggle" class="btn text-dark d-lg-none me-3 p-1" style="border: none; outline: none; background: transparent;">
                <i class="fa-solid fa-bars fa-lg"></i>
            </button>
            
            <a href="dashboard.php" class="brand-logo">
                <img src="https://dqstore20.wordpress.com/wp-content/uploads/2026/04/f6b00655-f303-44b4-b562-589679295851.jpg" alt="MazzBot" style="width: 34px; height: 34px; border-radius: 8px; object-fit: cover; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                MazzBot
            </a>
        </div>
        
        <div class="d-flex align-items-center gap-2 gap-md-3">
            
            <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <div class="switch-container">
                <span class="status-text <?= $is_saklar_on ? 'online-text' : '' ?>" id="teksStatusAdmin">
                    <?= $is_saklar_on ? 'ONLINE' : 'BOT MODE' ?>
                </span>
                <label class="switch" title="Nyalakan saat Anda Online, Matikan agar Bot membalas">
                    <input type="checkbox" id="saklarAdminChat" <?= $is_saklar_on ? 'checked' : '' ?>>
                    <span class="slider"></span>
                </label>
            </div>
            
            <div class="v-divider"></div>
            <?php endif; ?>
            
            <div class="dropdown">
                <a href="#" class="nav-icon-btn text-decoration-none" id="dropdownNotif" data-bs-toggle="dropdown" aria-expanded="false" role="button">
                    <i class="fa-regular fa-bell fa-lg"></i>
                    <?php if($jml_notif_baru > 0 || !empty($pengumuman_sistem)): ?>
                        <span class="position-absolute badge rounded-pill bg-danger notif-badge">
                            <?= ($jml_notif_baru > 0) ? ($jml_notif_baru > 99 ? '99+' : $jml_notif_baru) : '!' ?>
                        </span>
                    <?php endif; ?>
                </a>
                
                <ul class="dropdown-menu dropdown-menu-end dropdown-menu-custom" aria-labelledby="dropdownNotif" style="width: 340px;">
                    <li class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center" style="background: #f8fafc;">
                        <span class="fw-bold fs-6 text-dark">Updates</span>
                        <?php if($jml_notif_baru > 0): ?>
                            <a href="tandai_baca.php" class="text-primary text-decoration-none" style="font-size: 0.75rem;">Mark all as read</a>
                        <?php endif; ?>
                    </li>

                    <?php if(!empty($pengumuman_sistem)): ?>
                        <?php foreach($pengumuman_sistem as $pengumuman): ?>
                            <li>
                                <a class="dropdown-item" href="#" style="background: #eff6ff;">
                                    <div class="d-flex justify-content-between align-items-start mb-1">
                                        <span class="fw-bold small" style="color: #1e40af;">
                                            <i class="fa-solid fa-bullhorn me-1"></i> System Announcement
                                        </span>
                                    </div>
                                    <div style="font-size: 0.8rem; color: #1e3a8a; white-space: normal; line-height: 1.4;">
                                        <?= htmlspecialchars($pengumuman['pesan']) ?>
                                    </div>
                                </a>
                            </li>
                        <?php endforeach; ?>
                        <li><div style="height: 1px; background: #e2e8f0; width: 100%;"></div></li>
                    <?php endif; ?>
                    
                    <?php if(empty($data_notifikasi)): ?>
                        <li>
                            <div class="text-center py-4 text-dim" style="font-size: 0.8rem;">You're all caught up!</div>
                        </li>
                    <?php else: ?>
                        <?php foreach($data_notifikasi as $notif): 
                            $icon = 'fa-circle-info text-info';
                            if($notif['tipe'] == 'warning') $icon = 'fa-triangle-exclamation text-warning';
                            if($notif['tipe'] == 'success') $icon = 'fa-circle-check text-success';
                            if($notif['tipe'] == 'danger') $icon = 'fa-circle-xmark text-danger';
                            
                            $bg_belum_baca = ($notif['is_read'] == 0) ? 'background: #f0f9ff;' : '';
                        ?>
                            <li>
                                <a class="dropdown-item" href="#" style="<?= $bg_belum_baca ?>">
                                    <div class="d-flex justify-content-between align-items-start mb-1">
                                        <span class="fw-bold text-dark small">
                                            <i class="fa-solid <?= $icon ?> me-1"></i> <?= htmlspecialchars($notif['judul']) ?>
                                            <?php if($notif['is_read'] == 0): ?>
                                                <span class="badge bg-danger ms-1" style="font-size: 0.5rem;">New</span>
                                            <?php endif; ?>
                                        </span>
                                        <span class="text-dim" style="font-size: 0.65rem;"><?= date('d/m H:i', strtotime($notif['created_at'])) ?></span>
                                    </div>
                                    <div class="text-dim" style="font-size: 0.8rem; white-space: normal; line-height: 1.4;">
                                        <?= htmlspecialchars($notif['pesan']) ?>
                                    </div>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    
                    <li>
                        <a class="dropdown-item py-2 text-center text-primary fw-bold" href="semua_notifikasi.php" style="font-size: 0.8rem; background: #f8fafc;">View All Notifications</a>
                    </li>
                </ul>
            </div>

            <div class="v-divider"></div>
            
            <div class="dropdown">
                <a href="#" class="profile-wrapper me-1 text-decoration-none" id="dropdownProfile" data-bs-toggle="dropdown" aria-expanded="false" role="button">
                    <div class="text-end profile-text d-none d-md-block">
                        <div class="fw-bold text-dark lh-1" style="font-size: 0.85rem;"><?= htmlspecialchars($nama_aktif) ?></div>
                        <div class="text-dim mt-1 d-flex align-items-center justify-content-end" style="font-size: 0.7rem;">
                            <span class="status-dot"></span> <?= $role_teks ?>
                        </div>
                    </div>
                    
                    <?php if($avatar_google): ?>
                        <img src="<?= $avatar_google ?>" alt="Avatar" class="rounded-circle" style="width: 36px; height: 36px; object-fit: cover; border: 1px solid var(--border);">
                    <?php else: ?>
                        <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white" style="width: 36px; height: 36px; background: linear-gradient(135deg, #0f172a 0%, #334155 100%); font-size: 0.9rem; border: 1px solid var(--border);">
                            <?= $inisial ?>
                        </div>
                    <?php endif; ?>
                    
                    <i class="fa-solid fa-chevron-down text-dim ms-1 d-none d-md-inline" style="font-size: 0.7rem;"></i>
                </a>
                
                <ul class="dropdown-menu dropdown-menu-end dropdown-menu-custom mt-2" aria-labelledby="dropdownProfile" style="width: 230px;">
                    <li class="px-3 py-2 border-bottom mb-1 d-md-none">
                        <div class="fw-bold text-dark" style="font-size: 0.85rem;"><?= htmlspecialchars($nama_aktif) ?></div>
                        <div class="text-dim" style="font-size: 0.75rem;"><?= $role_teks ?></div>
                    </li>
                    <li><a class="dropdown-item" href="harga.php" style="font-weight: 500;"><i class="fa-regular fa-credit-card text-dim me-2" style="width: 20px; text-align: center;"></i> Billing & Plans</a></li>
                    <li><a class="dropdown-item" href="deposit.php" style="font-weight: 500;"><i class="fa-solid fa-wallet text-dim me-2" style="width: 20px; text-align: center;"></i> Credits & Balance</a></li>
                    <li><a class="dropdown-item" href="pengaturan_akun.php" style="font-weight: 500;"><i class="fa-solid fa-user-gear text-dim me-2" style="width: 20px; text-align: center;"></i> Profile Settings</a></li>
                    <li><a class="dropdown-item" href="keamanan_ip.php" style="font-weight: 500;"><i class="fa-solid fa-shield-halved text-dim me-2" style="width: 20px; text-align: center;"></i> Security & Access</a></li>
                    <li><a class="dropdown-item" href="panduan.php" style="font-weight: 500;"><i class="fa-solid fa-book-open text-dim me-2" style="width: 20px; text-align: center;"></i> Developer Docs</a></li>
                    
                    <li><hr class="dropdown-divider" style="margin: 4px 0;"></li>
                    
                    <li><a class="dropdown-item text-danger fw-bold" href="logout.php"><i class="fa-solid fa-arrow-right-from-bracket me-2" style="width: 20px; text-align: center;"></i> Sign Out</a></li>
                </ul>
            </div>
            
        </div>
    </header>
    <div id="sidebar-overlay" class="d-lg-none"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const toggleBtn = document.getElementById('mobile-toggle');
            const sidebar = document.querySelector('.sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            if(toggleBtn && sidebar && overlay) {
                toggleBtn.addEventListener('click', function() {
                    sidebar.classList.toggle('active'); overlay.classList.toggle('active');
                });
                overlay.addEventListener('click', function() {
                    sidebar.classList.remove('active'); overlay.classList.remove('active');
                });
            }

            // =========================================
            // JS: FUNGSI SAKLAR OTOMATIS
            // =========================================
            const saklar = document.getElementById('saklarAdminChat');
            const teksStatus = document.getElementById('teksStatusAdmin');

            if(saklar) {
                saklar.addEventListener('change', function() {
                    if(this.checked) {
                        teksStatus.textContent = 'ONLINE';
                        teksStatus.classList.add('online-text');
                    } else {
                        teksStatus.textContent = 'BOT MODE';
                        teksStatus.classList.remove('online-text');
                    }

                    const statusBaru = this.checked ? 'online' : 'offline';
                    
                    fetch('https://mazzbot.xyz/update_status_admin.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: 'status=' + statusBaru
                    })
                    .then(response => response.text())
                    .then(data => {
                        console.log("Status tersimpan:", data);
                    })
                    .catch(error => {
                        console.error("Gagal menyimpan status:", error);
                        alert("Koneksi gagal. Status mungkin belum tersimpan.");
                    });
                });
            }
        });
    </script>