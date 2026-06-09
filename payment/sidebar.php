<?php
$current_page = basename($_SERVER['PHP_SELF']);

// Kumpulan menu untuk dropdown (agar text menu utama tetap bisa di-highlight jika diperlukan)
$menu_referral = ['referral.php', 'referral_setting.php'];
$menu_pengaturan = ['pengaturan.php', 'pengaturan_web.php', 'pengaturan_notif.php'];
$menu_api = ['api.php', 'api_keys.php']; 
$menu_tools = ['tools.php', 'tools_kalkulator.php', 'tools_export.php'];
?>

<aside class="mazzpay-sidebar" id="sidebar">
    <a href="index.php" class="mp-logo-wrapper text-decoration-none">
        <div class="mp-logo-icon">
            <i class="fa-solid fa-wallet"></i>
        </div>
        <div class="mp-logo-text">
            MAZZ<span class="text-emerald">PAY</span>
        </div>
    </a>

    <div class="mp-sidebar-scroll">
        <ul class="mp-nav flex-column mb-0">
            
            <li class="mp-nav-header">MAIN FINANCE</li>
            
            <li class="mp-nav-item">
                <a href="index.php" class="mp-nav-link <?= ($current_page == 'index.php') ? 'active' : '' ?>">
                    <i class="fa-solid fa-house mp-icon"></i> <span>Dashboard</span>
                </a>
            </li>
            <li class="mp-nav-item">
                <a href="mutasi.php" class="mp-nav-link <?= ($current_page == 'mutasi.php') ? 'active' : '' ?>">
                    <i class="fa-solid fa-file-invoice-dollar mp-icon"></i> <span>Transaksi</span>
                </a>
            </li>
            <li class="mp-nav-item">
                <a href="saldo.php" class="mp-nav-link <?= ($current_page == 'saldo.php') ? 'active' : '' ?>">
                    <i class="fa-solid fa-arrow-right-arrow-left mp-icon"></i> <span>Mutasi Saldo</span>
                </a>
            </li>
            <li class="mp-nav-item">
                <a href="kliring.php" class="mp-nav-link <?= ($current_page == 'kliring.php') ? 'active' : '' ?>">
                    <i class="fa-regular fa-clock mp-icon"></i> <span>Kliring</span>
                </a>
            </li>
            <li class="mp-nav-item">
                <a href="penarikan.php" class="mp-nav-link <?= ($current_page == 'penarikan.php') ? 'active' : '' ?>">
                    <i class="fa-solid fa-money-bill-transfer mp-icon text-emerald"></i> <span class="text-white fw-bold">Penarikan</span>
                </a>
            </li>
            <li class="mp-nav-item">
                <a href="channel.php" class="mp-nav-link <?= ($current_page == 'channel.php') ? 'active' : '' ?>">
                    <i class="fa-regular fa-credit-card mp-icon"></i> <span>Metode Pembayaran</span>
                </a>
            </li>

            <li class="mp-nav-header mt-3">SUPPORT SYSTEM</li>
            
            <li class="mp-nav-item">
                <a href="dispute.php" class="mp-nav-link <?= ($current_page == 'dispute.php') ? 'active' : '' ?>">
                    <i class="fa-solid fa-circle-exclamation mp-icon text-warning"></i> <span>Dispute</span>
                </a>
            </li>
            <li class="mp-nav-item">
                <a href="inspeksi.php" class="mp-nav-link <?= ($current_page == 'inspeksi.php') ? 'active' : '' ?>">
                    <i class="fa-regular fa-comment-dots mp-icon"></i> <span>Inspeksi</span>
                </a>
            </li>

            <li class="mp-nav-header mt-3">SYSTEM & TOOLS</li>
            
            <li class="mp-nav-item">
                <a href="#menuReferral" class="mp-nav-link collapsed custom-dropdown-toggle">
                    <i class="fa-solid fa-gift mp-icon"></i> <span>Referral</span>
                    <i class="fa-solid fa-chevron-down ms-auto mp-arrow"></i>
                </a>
                <div class="custom-collapse" id="menuReferral">
                    <ul class="mp-sub-nav">
                        <li><a href="referral.php" class="<?= ($current_page == 'referral.php') ? 'active' : '' ?>">Data Referral</a></li>
                        <li><a href="referral_setting.php" class="<?= ($current_page == 'referral_setting.php') ? 'active' : '' ?>">Setting Komisi</a></li>
                    </ul>
                </div>
            </li>

            <li class="mp-nav-item">
                <a href="#menuPengaturan" class="mp-nav-link collapsed custom-dropdown-toggle">
                    <i class="fa-solid fa-gear mp-icon"></i> <span>Pengaturan</span>
                    <i class="fa-solid fa-chevron-down ms-auto mp-arrow"></i>
                </a>
                <div class="custom-collapse" id="menuPengaturan">
                    <ul class="mp-sub-nav">
                        <li><a href="pengaturan.php" class="<?= ($current_page == 'pengaturan.php') ? 'active' : '' ?>">Pengaturan Umum</a></li>
                        <li><a href="pengaturan_web.php" class="<?= ($current_page == 'pengaturan_web.php') ? 'active' : '' ?>">Gateway / Fee</a></li>
                    </ul>
                </div>
            </li>

            <li class="mp-nav-item">
                <a href="#menuApi" class="mp-nav-link collapsed custom-dropdown-toggle">
                    <i class="fa-solid fa-plug mp-icon text-info"></i> <span>API Playground</span>
                    <i class="fa-solid fa-chevron-down ms-auto mp-arrow"></i>
                </a>
                <div class="custom-collapse" id="menuApi">
                    <ul class="mp-sub-nav">
                        <li><a href="api.php" class="<?= ($current_page == 'api.php') ? 'active' : '' ?>">Dokumentasi Endpoint</a></li>
                        <li><a href="api_keys.php" class="<?= ($current_page == 'api_keys.php') ? 'active' : '' ?>">Manajemen API Key</a></li>
                    </ul>
                </div>
            </li>

            <li class="mp-nav-item">
                <a href="#menuTools" class="mp-nav-link collapsed custom-dropdown-toggle">
                    <i class="fa-solid fa-wrench mp-icon"></i> <span>Tools</span>
                    <i class="fa-solid fa-chevron-down ms-auto mp-arrow"></i>
                </a>
                <div class="custom-collapse" id="menuTools">
                    <ul class="mp-sub-nav">
                        <li><a href="tools.php" class="<?= ($current_page == 'tools.php') ? 'active' : '' ?>">Semua Tools</a></li>
                        <li><a href="tools_export.php" class="<?= ($current_page == 'tools_export.php') ? 'active' : '' ?>">Export / Import</a></li>
                    </ul>
                </div>
            </li>

            <li class="mp-nav-divider"></li>
            
            <li class="mp-nav-item pb-4">
                <a href="../index.php" class="mp-nav-link back-store">
                    <i class="fa-solid fa-store mp-icon"></i> <span>Kembali ke DqStore</span>
                </a>
            </li>
            
        </ul>
    </div>
</aside>

<style>
    :root {
        --mp-bg: #0b1120;
        --mp-emerald: #10b981;
        --mp-emerald-glow: rgba(16, 185, 129, 0.2);
        --mp-text-dim: #94a3b8;
        --mp-border: rgba(255, 255, 255, 0.05);
        --mp-sidebar-width: 260px;
    }

    body { 
        padding-left: 0 !important; /* Diubah jadi 0 agar tidak dobel dorong */
        overflow-x: hidden;
    }

    .mazzpay-sidebar {
        width: var(--mp-sidebar-width);
        height: 100vh;
        position: fixed;
        top: 0; left: 0;
        background: var(--mp-bg);
        border-right: 1px solid var(--mp-border);
        box-shadow: 5px 0 25px rgba(0,0,0,0.5);
        display: flex;
        flex-direction: column;
        z-index: 1040;
        font-family: 'Poppins', sans-serif;
    }

    .mp-logo-wrapper {
        padding: 20px 20px;
        display: flex;
        align-items: center;
        gap: 15px;
        border-bottom: 1px solid var(--mp-border);
        background: linear-gradient(180deg, var(--mp-emerald-glow) 0%, transparent 100%);
    }

    .mp-logo-icon {
        width: 40px; height: 40px;
        background: var(--mp-emerald-glow);
        border: 1px solid var(--mp-emerald);
        border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        color: var(--mp-emerald);
        font-size: 1.1rem;
        box-shadow: 0 0 15px var(--mp-emerald-glow);
    }

    .mp-logo-text {
        color: #fff;
        font-size: 1.3rem;
        font-weight: 900;
        font-family: 'Outfit', sans-serif;
        letter-spacing: 1px;
    }

    .text-emerald { color: var(--mp-emerald) !important; }

    .mp-sidebar-scroll {
        flex: 1;
        overflow-y: auto;
        overflow-x: hidden;
        padding: 15px 10px;
    }
    
    .mp-sidebar-scroll::-webkit-scrollbar { width: 4px; }
    .mp-sidebar-scroll::-webkit-scrollbar-track { background: transparent; }
    .mp-sidebar-scroll::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 10px; }

    .mp-nav-header {
        font-size: 0.65rem;
        font-weight: 800;
        color: var(--mp-text-dim);
        text-transform: uppercase;
        letter-spacing: 2px;
        padding: 10px 15px;
        margin-top: 5px;
    }

    .mp-nav { list-style: none; padding: 0; }
    .mp-nav-item { margin-bottom: 4px; }

    .mp-nav-link {
        display: flex;
        align-items: center;
        padding: 12px 15px;
        color: var(--mp-text-dim);
        text-decoration: none;
        border-radius: 10px;
        font-size: 0.85rem;
        font-weight: 500;
        transition: all 0.3s ease;
        border: 1px solid transparent;
        cursor: pointer;
    }

    .mp-icon {
        width: 25px;
        font-size: 1.1rem;
        margin-right: 10px;
        text-align: center;
        transition: 0.3s;
    }

    /* Arrow icon styling */
    .mp-arrow { font-size: 0.7rem; transition: transform 0.3s ease; }
    .mp-nav-link:not(.collapsed) .mp-arrow { transform: rotate(180deg); }

    .mp-nav-link:hover {
        background: rgba(255,255,255,0.03);
        color: #fff;
        transform: translateX(4px);
    }
    
    .mp-nav-link.active {
        background: linear-gradient(90deg, var(--mp-emerald-glow) 0%, transparent 100%);
        border-left: 3px solid var(--mp-emerald);
        color: #fff;
        font-weight: 700;
    }
    .mp-nav-link.active .mp-icon { color: var(--mp-emerald); }

    /* CSS Custom Buka Tutup (Menggantikan fungsi Bootstrap) */
    .custom-collapse {
        display: none;
        transition: all 0.3s ease;
    }
    .custom-collapse.show {
        display: block;
    }

    .mp-sub-nav {
        list-style: none;
        padding-left: 45px;
        margin: 5px 0 10px 0;
        border-left: 1px dashed var(--mp-border);
        margin-left: 20px;
    }
    .mp-sub-nav li a {
        display: block;
        padding: 8px 10px;
        color: var(--mp-text-dim);
        text-decoration: none;
        font-size: 0.8rem;
        border-radius: 6px;
        transition: 0.3s;
    }
    .mp-sub-nav li a:hover { color: #fff; background: rgba(255,255,255,0.03); }
    .mp-sub-nav li a.active { color: var(--mp-emerald); font-weight: 700; }
    .mp-sub-nav li a.active::before { content: '•'; margin-right: 6px; color: var(--mp-emerald); }

    .mp-nav-divider {
        height: 1px;
        background: var(--mp-border);
        margin: 15px 15px;
    }

    .back-store { color: #f59e0b; background: rgba(245, 158, 11, 0.05); }
    .back-store .mp-icon { color: #f59e0b; }
    .back-store:hover { background: rgba(245, 158, 11, 0.1); color: #fde68a; border-color: rgba(245, 158, 11, 0.2); }

    @media (max-width: 991.98px) {
        body { padding-left: 0; }
        .mazzpay-sidebar { transform: translateX(-100%); transition: 0.3s; }
        .mazzpay-sidebar.show { transform: translateX(0); }
    }
</style>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // Ambil semua tombol menu yang punya class custom-dropdown-toggle
    const toggles = document.querySelectorAll('.custom-dropdown-toggle');
    
    toggles.forEach(toggle => {
        toggle.addEventListener('click', function(e) {
            e.preventDefault(); // Biar halaman gak lompat ke atas saat diklik
            
            const targetId = this.getAttribute('href'); // Ambil href (contoh #menuReferral)
            const targetMenu = document.querySelector(targetId);
            
            if (targetMenu) {
                const isOpen = targetMenu.classList.contains('show');
                
                // Jika ingin hanya 1 menu yang terbuka dalam satu waktu, aktifkan 2 baris di bawah ini:
                // document.querySelectorAll('.custom-collapse').forEach(c => c.classList.remove('show'));
                // toggles.forEach(t => t.classList.add('collapsed'));

                // Logika Buka/Tutup
                if (isOpen) {
                    targetMenu.classList.remove('show');
                    this.classList.add('collapsed');
                } else {
                    targetMenu.classList.add('show');
                    this.classList.remove('collapsed');
                }
            }
        });
    });
});
</script>