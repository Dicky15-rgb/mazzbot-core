<?php
$current_page = basename($_SERVER['PHP_SELF']);
$role_sidebar = strtolower($_SESSION['role'] ?? 'member');
$level_sidebar = strtolower($_SESSION['level'] ?? 'free');
$username_session = strtolower($_SESSION['username'] ?? '');

$is_ads = in_array($level_sidebar, ['ads', 'pro', 'vip']) || $role_sidebar == 'admin';
$is_vip = ($level_sidebar == 'vip' || $role_sidebar == 'admin');
$is_shopee_tester = ($role_sidebar == 'admin' || $username_session == 'tester_shopee');

$menu_campaigns = ['broadcast_wa.php', 'broadcast.php', 'riwayat.php', 'data_scraper.php', 'upload_gambar.php'];
$menu_growth = ['auto_reply.php', 'generator_ai.php', 'smm_panel.php']; 
$menu_ads_fitur = ['autopost_fb.php', 'autopost_ig.php', 'autopost_google.php', 'autopost_tiktok.php', 'autopost_shopee.php'];
$menu_analitik = ['analitik_ads.php', 'analitik_google.php', 'analitik_shopee.php']; 
$menu_integrations = ['telegram.php', 'userbot_setup.php', 'whatsapp.php', 'wa_cloud.php', 'hubungkan_google.php', 'hubungkan_ads.php', 'hubungkan_tiktok.php', 'hubungkan_shopee.php']; 
$menu_admin = ['kelola_member.php', 'kelola_ip.php', 'pengaturan_global.php', 'log_aktivitas_global.php', 'kelola_pengumuman.php', 'maintenance.php', 'kelola_banner.php', 'admin_sinkron_smm.php', 'admin_tokopay.php'];
?>

<style>
    /* =======================================================
       SIDEBAR INTERAKTIF & COLORED ICONS
       ======================================================= */
    .sidebar { 
        background-color: #ffffff !important; 
        border-right: 1px solid #cbd5e1 !important; 
        font-family: 'Inter', system-ui, sans-serif !important;
        overflow-y: auto; overflow-x: hidden;
        width: 260px;
        transition: width 0.3s ease;
        z-index: 1000;
    }
    
    .sidebar.collapsed { width: 70px; }
    .sidebar.collapsed .menu-text, 
    .sidebar.collapsed .saas-section-title, 
    .sidebar.collapsed .fa-chevron-down, 
    .sidebar.collapsed .nav-badge { display: none !important; }
    .sidebar.collapsed .sidebar-link { justify-content: center; padding: 12px 0 !important; }
    .sidebar.collapsed .sidebar-link i { margin: 0 !important; font-size: 1.2rem !important; }
    .sidebar.collapsed .collapse { display: none !important; } 

    .sidebar::-webkit-scrollbar { width: 4px; }
    .sidebar::-webkit-scrollbar-track { background: transparent; }
    .sidebar::-webkit-scrollbar-thumb { background-color: transparent; border-radius: 10px; }
    .sidebar:hover::-webkit-scrollbar-thumb { background-color: #cbd5e1; }
    
    .saas-section-title { font-size: 0.65rem !important; font-weight: 700 !important; color: #94a3b8 !important; text-transform: uppercase !important; letter-spacing: 1px !important; margin: 24px 24px 10px 24px !important; white-space: nowrap;}
    
    /* 3. MENGHILANGKAN TITIK BULLET DAN GARIS BIRU YANG MENGGANGGU */
    .sidebar-menu, .sidebar-menu ul { list-style: none !important; padding: 0 !important; margin: 0 !important; }
    .sidebar-item { list-style-type: none !important; }
    .sidebar-link { 
        color: #475569 !important; 
        font-size: 0.85rem !important; 
        font-weight: 500 !important; 
        border-left: 3px solid transparent !important; 
        background: transparent !important; 
        transition: all 0.2s ease !important; 
        white-space: nowrap;
        text-decoration: none !important; /* Menghilangkan garis biru */
    }
    .sidebar-link i { width: 22px !important; text-align: center;}
    
    /* WARNA IKON KHUSUS SESUAI FUNGSI */
    .ic-dash { color: #3b82f6 !important; } 
    .ic-chat { color: #ec4899 !important; } 
    .ic-support { color: #8b5cf6 !important; } 
    .ic-camp { color: #f59e0b !important; } 
    .ic-growth { color: #10b981 !important; } 
    .ic-ads { color: #ef4444 !important; } 
    .ic-chart { color: #0ea5e9 !important; } 
    .ic-plug { color: #6366f1 !important; } 
    .ic-admin { color: #64748b !important; } 

    .sidebar-link:hover { background-color: #f8fafc !important; color: #0f172a !important; }
    .sidebar-link.active { background-color: #eff6ff !important; color: #2563eb !important; border-left-color: #2563eb !important; font-weight: 600 !important; }
    
    #sidebarAccordion .collapse, #sidebarAccordion .collapsing { background-color: #ffffff !important; }
    #sidebarAccordion .list-unstyled { border-left: none !important; margin-left: 0 !important; padding-left: 0 !important; }
    #sidebarAccordion .list-unstyled .sidebar-link { padding-left: 55px !important; font-size: 0.8rem !important; }
    #sidebarAccordion .list-unstyled .sidebar-link.active { background-color: transparent !important; }
    
    .nav-badge { background-color: #f1f5f9; color: #64748b; font-size: 0.65rem; padding: 2px 6px; border-radius: 4px; margin-left: auto; font-weight: 600; border: 1px solid #cbd5e1; }
    .nav-badge-lock { background-color: #fef2f2; color: #ef4444; border-color: #fca5a5; }

    .sidebar-toggle-btn {
        width: 100%; text-align: right; padding: 10px 20px; background: transparent; border: none; color: #94a3b8; cursor: pointer; transition: 0.3s; border-bottom: 1px solid #f1f5f9;
    }
    .sidebar-toggle-btn:hover { color: #0f172a; background: #f8fafc; }
    .sidebar.collapsed .sidebar-toggle-btn { text-align: center; padding: 10px 0; }
</style>

<aside class="sidebar" id="sidebar">
    <button class="sidebar-toggle-btn" id="toggleSidebarBtn">
        <i class="fa-solid fa-bars-staggered"></i>
    </button>

    <ul class="sidebar-menu list-unstyled p-0 m-0" id="sidebarAccordion">
        <div class="saas-section-title">Overview</div>
        <li class="sidebar-item">
            <a href="dashboard.php" class="sidebar-link <?= ($current_page == 'dashboard.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-chart-pie ic-dash"></i><span class="menu-text">Dashboard</span>
            </a>
        </li>
        <li class="sidebar-item">
            <?php if($is_vip): ?>
                <a href="livechat/portal_chat.php" class="sidebar-link <?= ($current_page == 'portal_chat.php') ? 'active' : '' ?>">
                    <i class="fa-solid fa-headset ic-chat"></i><span class="menu-text">Priority Chat</span>
                </a>
            <?php else: ?>
                <a href="#" onclick="alert('🔒 Locked!'); return false;" class="sidebar-link">
                    <i class="fa-solid fa-headset ic-chat" style="opacity: 0.5;"></i><span class="menu-text" style="color: #94a3b8;">Priority Chat</span>
                    <span class="nav-badge nav-badge-lock menu-text"><i class="fa-solid fa-lock" style="font-size:8px; color:inherit;"></i></span>
                </a>
            <?php endif; ?>
        </li>
        <li class="sidebar-item">
            <a href="#" data-bs-toggle="modal" data-bs-target="#modalKontakAdmin" class="sidebar-link">
                <i class="fa-regular fa-life-ring ic-support"></i><span class="menu-text">Help Desk</span>
            </a>
        </li>

        <div class="saas-section-title">Workspace</div>
        
        <li class="sidebar-item mt-2">
            <div class="sidebar-link collapse-toggle d-flex justify-content-between align-items-center" data-bs-toggle="collapse" data-bs-target="#colCampaigns" role="button" aria-expanded="<?= in_array($current_page, $menu_campaigns) ? 'true' : 'false' ?>" style="cursor: pointer;">
                <div class="d-flex align-items-center gap-2"><i class="fa-solid fa-tower-broadcast ic-camp"></i><span class="menu-text">Broadcast & Scraping</span></div>
                <i class="fa-solid fa-chevron-down"></i>
            </div>
            <div class="collapse <?= in_array($current_page, $menu_campaigns) ? 'show' : '' ?>" id="colCampaigns" data-bs-parent="#sidebarAccordion">
                <ul class="list-unstyled p-0 m-0 mt-1 mb-1">
                    <li class="sidebar-item"><a href="broadcast_wa.php" class="sidebar-link <?= ($current_page == 'broadcast_wa.php') ? 'active' : '' ?>"><span class="menu-text">WhatsApp Broadcast</span></a></li>
                    <li class="sidebar-item"><a href="broadcast.php" class="sidebar-link <?= ($current_page == 'broadcast.php') ? 'active' : '' ?>"><span class="menu-text">Telegram Broadcast</span></a></li>
                    <li class="sidebar-item"><a href="riwayat.php" class="sidebar-link <?= ($current_page == 'riwayat.php') ? 'active' : '' ?>"><span class="menu-text">Campaign History</span></a></li>
                    <li class="sidebar-item"><a href="data_scraper.php" class="sidebar-link <?= ($current_page == 'data_scraper.php') ? 'active' : '' ?>"><span class="menu-text">Contact Scraper</span></a></li>
                    <li class="sidebar-item"><a href="upload_gambar.php" class="sidebar-link <?= ($current_page == 'upload_gambar.php') ? 'active' : '' ?>"><span class="menu-text">File Manager</span></a></li>
                </ul>
            </div>
        </li>

        <li class="sidebar-item mt-2">
            <div class="sidebar-link collapse-toggle d-flex justify-content-between align-items-center" data-bs-toggle="collapse" data-bs-target="#colGrowth" role="button" aria-expanded="<?= in_array($current_page, $menu_growth) ? 'true' : 'false' ?>" style="cursor: pointer;">
                <div class="d-flex align-items-center gap-2"><i class="fa-solid fa-robot ic-growth"></i><span class="menu-text">Automation & AI</span></div>
                <i class="fa-solid fa-chevron-down"></i>
            </div>
            <div class="collapse <?= in_array($current_page, $menu_growth) ? 'show' : '' ?>" id="colGrowth" data-bs-parent="#sidebarAccordion">
                <ul class="list-unstyled p-0 m-0 mt-1 mb-1">
                    <li class="sidebar-item">
                        <?php if($is_vip): ?>
                            <a href="auto_reply.php" class="sidebar-link <?= ($current_page == 'auto_reply.php') ? 'active' : '' ?>"><span class="menu-text">Smart Auto-Reply</span></a>
                        <?php else: ?>
                            <a href="#" onclick="alert('🔒 Locked!'); return false;" class="sidebar-link"><span class="menu-text" style="color:#94a3b8">Smart Auto-Reply</span> <span class="nav-badge nav-badge-lock menu-text"><i class="fa-solid fa-lock" style="font-size:8px;"></i></span></a>
                        <?php endif; ?>
                    </li>
                    <li class="sidebar-item">
                        <?php if($is_ads): ?>
                            <a href="generator_ai.php" class="sidebar-link <?= ($current_page == 'generator_ai.php') ? 'active' : '' ?>"><span class="menu-text">AI Promo Builder</span></a>
                        <?php else: ?>
                            <a href="#" onclick="alert('🔒 Locked!'); return false;" class="sidebar-link"><span class="menu-text" style="color:#94a3b8">AI Promo Builder</span> <span class="nav-badge nav-badge-lock menu-text"><i class="fa-solid fa-lock" style="font-size:8px;"></i></span></a>
                        <?php endif; ?>
                    </li>
                    <li class="sidebar-item"><a href="smm_panel.php" class="sidebar-link <?= ($current_page == 'smm_panel.php') ? 'active' : '' ?>"><span class="menu-text">Social Booster</span></a></li>
                </ul>
            </div>
        </li>

        <li class="sidebar-item mt-2">
            <div class="sidebar-link collapse-toggle d-flex justify-content-between align-items-center" data-bs-toggle="collapse" data-bs-target="#colAds" role="button" aria-expanded="<?= in_array($current_page, $menu_ads_fitur) ? 'true' : 'false' ?>" style="cursor: pointer;">
                <div class="d-flex align-items-center gap-2"><i class="fa-solid fa-bullhorn ic-ads"></i><span class="menu-text">Ad Campaigns</span></div>
                <i class="fa-solid fa-chevron-down"></i>
            </div>
            <div class="collapse <?= in_array($current_page, $menu_ads_fitur) ? 'show' : '' ?>" id="colAds" data-bs-parent="#sidebarAccordion">
                <ul class="list-unstyled p-0 m-0 mt-1 mb-1">
                    <li class="sidebar-item">
                        <?php if($is_ads): ?>
                            <a href="autopost_fb.php" class="sidebar-link <?= ($current_page == 'autopost_fb.php') ? 'active' : '' ?>"><span class="menu-text">FB Ads Manager</span></a>
                        <?php else: ?>
                            <a href="#" onclick="alert('🔒 Locked!'); return false;" class="sidebar-link"><span class="menu-text" style="color:#94a3b8">FB Ads Manager</span> <span class="nav-badge nav-badge-lock menu-text"><i class="fa-solid fa-lock" style="font-size:8px;"></i></span></a>
                        <?php endif; ?>
                    </li>
                    <li class="sidebar-item">
                        <?php if($is_ads): ?>
                            <a href="autopost_ig.php" class="sidebar-link <?= ($current_page == 'autopost_ig.php') ? 'active' : '' ?>"><span class="menu-text">IG Ads Manager</span></a>
                        <?php else: ?>
                            <a href="#" onclick="alert('🔒 Locked!'); return false;" class="sidebar-link"><span class="menu-text" style="color:#94a3b8">IG Ads Manager</span> <span class="nav-badge nav-badge-lock menu-text"><i class="fa-solid fa-lock" style="font-size:8px;"></i></span></a>
                        <?php endif; ?>
                    </li>
                    <li class="sidebar-item">
                        <?php if($is_ads): ?>
                            <a href="autopost_tiktok.php" class="sidebar-link <?= ($current_page == 'autopost_tiktok.php') ? 'active' : '' ?>"><span class="menu-text">TikTok Ads</span></a>
                        <?php else: ?>
                            <a href="#" onclick="alert('🔒 Locked!'); return false;" class="sidebar-link"><span class="menu-text" style="color:#94a3b8">TikTok Ads</span> <span class="nav-badge nav-badge-lock menu-text"><i class="fa-solid fa-lock" style="font-size:8px;"></i></span></a>
                        <?php endif; ?>
                    </li>
                    <li class="sidebar-item">
                        <?php if($role_sidebar == 'admin'): ?>
                            <a href="autopost_google.php" class="sidebar-link <?= ($current_page == 'autopost_google.php') ? 'active' : '' ?>"><span class="menu-text">Google Ads</span></a>
                        <?php else: ?>
                            <a href="#" onclick="alert('In Dev'); return false;" class="sidebar-link"><span class="menu-text" style="color:#94a3b8">Google Ads</span> <span class="nav-badge menu-text">BETA</span></a>
                        <?php endif; ?>
                    </li>
                    <li class="sidebar-item">
                        <?php if($is_shopee_tester): ?>
                            <a href="autopost_shopee.php" class="sidebar-link <?= ($current_page == 'autopost_shopee.php') ? 'active' : '' ?>"><span class="menu-text">Shopee Ads</span></a>
                        <?php else: ?>
                            <a href="#" onclick="alert('In Dev'); return false;" class="sidebar-link"><span class="menu-text" style="color:#94a3b8">Shopee Ads</span> <span class="nav-badge menu-text">BETA</span></a>
                        <?php endif; ?>
                    </li>
                </ul>
            </div>
        </li>

        <li class="sidebar-item mt-2">
            <div class="sidebar-link collapse-toggle d-flex justify-content-between align-items-center" data-bs-toggle="collapse" data-bs-target="#colAnalitik" role="button" aria-expanded="<?= in_array($current_page, $menu_analitik) ? 'true' : 'false' ?>" style="cursor: pointer;">
                <div class="d-flex align-items-center gap-2"><i class="fa-solid fa-chart-line ic-chart"></i><span class="menu-text">Analytics</span></div>
                <i class="fa-solid fa-chevron-down"></i>
            </div>
            <div class="collapse <?= in_array($current_page, $menu_analitik) ? 'show' : '' ?>" id="colAnalitik" data-bs-parent="#sidebarAccordion">
                <ul class="list-unstyled p-0 m-0 mt-1 mb-1">
                    <li class="sidebar-item">
                        <?php if($is_ads): ?>
                            <a href="analitik_ads.php" class="sidebar-link <?= ($current_page == 'analitik_ads.php') ? 'active' : '' ?>"><span class="menu-text">Ad Performance</span></a>
                        <?php else: ?>
                            <a href="#" onclick="alert('🔒 Locked!'); return false;" class="sidebar-link"><span class="menu-text" style="color:#94a3b8">Ad Performance</span> <span class="nav-badge nav-badge-lock menu-text"><i class="fa-solid fa-lock" style="font-size:8px;"></i></span></a>
                        <?php endif; ?>
                    </li>
                    <li class="sidebar-item">
                        <?php if($role_sidebar == 'admin'): ?>
                            <a href="analitik_google.php" class="sidebar-link <?= ($current_page == 'analitik_google.php') ? 'active' : '' ?>"><span class="menu-text">Google Analytics</span></a>
                        <?php else: ?>
                            <a href="#" onclick="alert('In Dev'); return false;" class="sidebar-link"><span class="menu-text" style="color:#94a3b8">Google Analytics</span> <span class="nav-badge menu-text">BETA</span></a>
                        <?php endif; ?>
                    </li>
                    <li class="sidebar-item">
                        <?php if($is_shopee_tester): ?>
                            <a href="analitik_shopee.php" class="sidebar-link <?= ($current_page == 'analitik_shopee.php') ? 'active' : '' ?>"><span class="menu-text">Shopee Analytics</span></a>
                        <?php else: ?>
                            <a href="#" onclick="alert('In Dev'); return false;" class="sidebar-link"><span class="menu-text" style="color:#94a3b8">Shopee Analytics</span> <span class="nav-badge menu-text">BETA</span></a>
                        <?php endif; ?>
                    </li>
                </ul>
            </div>
        </li>

        <li class="sidebar-item mt-2">
            <div class="sidebar-link collapse-toggle d-flex justify-content-between align-items-center" data-bs-toggle="collapse" data-bs-target="#colIntegrations" role="button" aria-expanded="<?= in_array($current_page, $menu_integrations) ? 'true' : 'false' ?>" style="cursor: pointer;">
                <div class="d-flex align-items-center gap-2"><i class="fa-solid fa-plug ic-plug"></i><span class="menu-text">Device & API Connect</span></div>
                <i class="fa-solid fa-chevron-down"></i>
            </div>
            <div class="collapse <?= in_array($current_page, $menu_integrations) ? 'show' : '' ?>" id="colIntegrations" data-bs-parent="#sidebarAccordion">
                <ul class="list-unstyled p-0 m-0 mt-1 mb-1">
                    <li class="sidebar-item"><a href="whatsapp.php" class="sidebar-link <?= ($current_page == 'whatsapp.php') ? 'active' : '' ?>"><span class="menu-text">WhatsApp Devices</span></a></li>
                    <li class="sidebar-item"><a href="wa_cloud.php" class="sidebar-link <?= ($current_page == 'wa_cloud.php') ? 'active' : '' ?>"><span class="menu-text">Meta Cloud Hub</span></a></li>
                    <li class="sidebar-item"><a href="telegram.php" class="sidebar-link <?= ($current_page == 'telegram.php') ? 'active' : '' ?>"><span class="menu-text">Telegram Bot</span></a></li>
                    <li class="sidebar-item">
                        <?php if($is_vip): ?>
                            <a href="userbot_setup.php" class="sidebar-link <?= ($current_page == 'userbot_setup.php') ? 'active' : '' ?>"><span class="menu-text">Userbot Sessions</span></a>
                        <?php else: ?>
                            <a href="#" onclick="alert('🔒 Locked!'); return false;" class="sidebar-link"><span class="menu-text" style="color:#94a3b8">Userbot Sessions</span> <span class="nav-badge nav-badge-lock menu-text"><i class="fa-solid fa-lock" style="font-size:8px;"></i></span></a>
                        <?php endif; ?>
                    </li>
                    <li class="sidebar-item"><a href="hubungkan_ads.php" class="sidebar-link <?= ($current_page == 'hubungkan_ads.php') ? 'active' : '' ?>"><span class="menu-text">Connect Meta</span></a></li>
                    <li class="sidebar-item"><a href="hubungkan_tiktok.php" class="sidebar-link <?= ($current_page == 'hubungkan_tiktok.php') ? 'active' : '' ?>"><span class="menu-text">Connect TikTok</span></a></li>
                    <li class="sidebar-item">
                        <?php if($role_sidebar == 'admin'): ?>
                            <a href="hubungkan_google.php" class="sidebar-link <?= ($current_page == 'hubungkan_google.php') ? 'active' : '' ?>"><span class="menu-text">Connect Google</span></a>
                        <?php else: ?>
                            <a href="#" onclick="alert('In Dev'); return false;" class="sidebar-link"><span class="menu-text" style="color:#94a3b8">Connect Google</span> <span class="nav-badge menu-text">BETA</span></a>
                        <?php endif; ?>
                    </li>
                </ul>
            </div>
        </li>

        <?php if($role_sidebar == 'admin'): ?>
            <div class="saas-section-title" style="color: #2563eb !important; margin-top: 30px !important;">Admin Panel</div>
            <li class="sidebar-item"><a href="kelola_member.php" class="sidebar-link <?= ($current_page == 'kelola_member.php') ? 'active' : '' ?>"><i class="fa-solid fa-users ic-admin"></i><span class="menu-text">User Management</span></a></li>
            <li class="sidebar-item"><a href="kelola_ip.php" class="sidebar-link <?= ($current_page == 'kelola_ip.php') ? 'active' : '' ?>"><i class="fa-solid fa-network-wired ic-admin"></i><span class="menu-text">Access Logs</span></a></li>
            <li class="sidebar-item"><a href="pengaturan_global.php" class="sidebar-link <?= ($current_page == 'pengaturan_global.php') ? 'active' : '' ?>"><i class="fa-solid fa-server ic-admin"></i><span class="menu-text">System Config</span></a></li>
            <li class="sidebar-item"><a href="log_aktivitas_global.php" class="sidebar-link <?= ($current_page == 'log_aktivitas_global.php') ? 'active' : '' ?>"><i class="fa-solid fa-clipboard-list ic-admin"></i><span class="menu-text">Audit Logs</span></a></li>
            <li class="sidebar-item"><a href="kelola_pengumuman.php" class="sidebar-link <?= ($current_page == 'kelola_pengumuman.php') ? 'active' : '' ?>"><i class="fa-solid fa-bullhorn ic-admin"></i><span class="menu-text">Global Notices</span></a></li>
            <li class="sidebar-item"><a href="maintenance.php" class="sidebar-link <?= ($current_page == 'maintenance.php') ? 'active' : '' ?>"><i class="fa-solid fa-tools ic-admin"></i><span class="menu-text">Maintenance Mode</span></a></li>
            <li class="sidebar-item"><a href="kelola_banner.php" class="sidebar-link <?= ($current_page == 'kelola_banner.php') ? 'active' : '' ?>"><i class="fa-solid fa-images ic-admin"></i><span class="menu-text">Manage Banners</span></a></li>
            <li class="sidebar-item"><a href="admin_sinkron_smm.php" class="sidebar-link <?= ($current_page == 'admin_sinkron_smm.php') ? 'active' : '' ?>"><i class="fa-solid fa-rotate ic-admin"></i><span class="menu-text">Sync SMM API</span></a></li>
            <li class="sidebar-item"><a href="admin_tokopay.php" class="sidebar-link <?= ($current_page == 'admin_tokopay.php') ? 'active' : '' ?>"><i class="fa-solid fa-wallet ic-admin"></i><span class="menu-text">Tokopay API</span></a></li>
        <?php endif; ?>
        
        <li style="height: 40px; list-style: none;"></li>
    </ul>
</aside>

<script>
    document.getElementById('toggleSidebarBtn').addEventListener('click', function() {
        var sidebar = document.getElementById('sidebar');
        sidebar.classList.toggle('collapsed');
        
        var mainWrapper = document.querySelector('.main-wrapper');
        if(mainWrapper) {
            if(sidebar.classList.contains('collapsed')) {
                mainWrapper.style.marginLeft = '70px';
            } else {
                mainWrapper.style.marginLeft = '260px'; 
            }
        }
    });
</script>