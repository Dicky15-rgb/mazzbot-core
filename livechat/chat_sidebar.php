<?php
// =========================================================================
// QUERY SIDEBAR FIX - MENGGUNAKAN KOLOM ASLI DATABASE
// =========================================================================
if(session_status() === PHP_SESSION_NONE) session_start();
$user_aktif_sidebar = $_SESSION['username'] ?? '';

// Ambil ID User
$cek_user_sb = $conn->query("SELECT id FROM pengguna WHERE username = '$user_aktif_sidebar' LIMIT 1");
$id_user_sb = ($cek_user_sb && $cek_user_sb->num_rows > 0) ? $cek_user_sb->fetch_assoc()['id'] : 1;

// Query aman tanpa menebak kolom (Anti Double Room)
// Logika: Mengelompokkan pasangan chat secara mutlak. Pengirim pesan pertama otomatis menjadi no_target (Klien)
$sql_kontak_sultan = "SELECT 
        SUBSTRING_INDEX(GROUP_CONCAT(nomor_pengirim ORDER BY id ASC), ',', 1) AS no_target,
        SUBSTRING_INDEX(GROUP_CONCAT(nomor_penerima ORDER BY id ASC), ',', 1) AS bot_penerima,
        MAX(platform) AS platform_chat,
        MAX(waktu) AS last_waktu
    FROM live_chat 
    WHERE id_user = '$id_user_sb' AND nomor_pengirim != '' AND nomor_penerima != ''
    GROUP BY LEAST(nomor_pengirim, nomor_penerima), GREATEST(nomor_pengirim, nomor_penerima) 
    ORDER BY last_waktu DESC";

$list_kontak_sultan = $conn->query($sql_kontak_sultan);
// =========================================================================
?>

<div class="sidebar portal-animate"> 
    <div class="sidebar-header">
        <div style="display: flex; align-items: center; gap: 14px;">
            <a href="../dashboard.php" title="Kembali ke Dashboard" style="color: #64748b; font-size: 1.5rem; text-decoration: none; transition: color 0.3s ease;" onmouseover="this.style.color='#e11d48'" onmouseout="this.style.color='#64748b'">
                <i class="fa-solid fa-circle-arrow-left"></i>
            </a>
            <span onclick="tutupSemuaChat()" title="Tutup Obrolan Aktif" style="cursor: pointer; font-weight: 800; color: #fff; letter-spacing: 0.5px; font-size: 1.15rem;">
                <i class="fa-solid fa-bolt" style="color: #e11d48; filter: drop-shadow(0 0 5px rgba(225,29,72,0.5));"></i> MazzBot
            </span>
        </div>
        <span class="vip-badge">VIP CHAT</span>
    </div>
    
    <div class="search-box">
        <div style="position: relative; width: 100%;">
            <i class="fa-solid fa-search" style="position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: #64748b; font-size: 0.9rem;"></i>
            <input type="text" id="cari-kontak" placeholder="Cari percakapan..." onkeyup="filterKontak()">
        </div>
    </div>

    <div class="contact-list" id="daftar-kontak">
        <?php 
        if($list_kontak_sultan && $list_kontak_sultan->num_rows > 0) {
            while($row = $list_kontak_sultan->fetch_assoc()) { 
                $no_target = $row['no_target']; 
                $bot_penerima = $row['bot_penerima']; 
                $waktu_terakhir = $row['last_waktu'] ?? '';
                
                $platform_db = strtolower($row['platform_chat'] ?? 'wa');
                $icon_platform = ($platform_db == 'tg' || $platform_db == 'telegram') ? '<i class="fa-brands fa-telegram" style="color: #00f2fe; filter: drop-shadow(0 0 5px rgba(0,242,254,0.4));" title="Telegram"></i>' : '<i class="fa-brands fa-whatsapp" style="color: #10b981; filter: drop-shadow(0 0 5px rgba(16,185,129,0.4));" title="WhatsApp"></i>';
        ?>
        <div class="contact-item" onclick="bukaChat('<?php echo $no_target; ?>')" id="kontak-<?php echo $no_target; ?>" data-last-seen="<?php echo $waktu_terakhir; ?>">
            <div class="avatar"><i class="fa-solid fa-user"></i></div>
            
            <div class="contact-info">
                <div class="contact-text">
                    <h4>
                        <?php echo $icon_platform; ?>
                        <span class="nama-pengirim-sidebar text-truncate" id="nama-sidebar-<?php echo $no_target; ?>">Klien <?php echo strtoupper($platform_db); ?></span>
                    </h4>
                    <div class="nomor-sub">+<?php echo $no_target; ?></div>
                    <div style="font-size: 0.65rem; color: #64748b; margin-top: 2px; display: flex; align-items: center; gap: 5px; font-weight: 600;"><i class="fa-solid fa-robot" style="color: #e11d48;"></i> Via: +<?php echo $bot_penerima; ?></div>
                </div>
                <span class="unread-badge" id="unread-<?php echo $no_target; ?>" style="display: none;">0</span>
            </div>

            <button class="btn-delete-contact fa-solid fa-xmark" onclick="event.stopPropagation(); hapusSatuChat('<?php echo $no_target; ?>')" title="Hapus Obrolan" style="position: absolute; right: 10px; top: 10px; background: transparent; border: none; color: #64748b; cursor: pointer; transition: 0.3s;"></button>
        </div>
        <?php } } else { ?>
            <div style="text-align: center; color: #64748b; font-size: 0.85rem; margin-top: 20px;">
                Belum ada percakapan.
            </div>
        <?php } ?>
    </div>
</div>