<?php 
// =========================================================
// JEMBATAN API (PROXY) - SOLUSI "FAILED TO FETCH" & CORS
// =========================================================
if (isset($_GET['ajax_action'])) {
    header('Content-Type: application/json');
    $action = $_GET['ajax_action'];
    $payload = file_get_contents('php://input');
    
    // PHP server menembak Node.js server secara internal
    $ch = curl_init("http://127.0.0.1:3002/botapi/api/" . $action);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 60);
    $response = curl_exec($ch);
    curl_close($ch);
    
    echo $response;
    exit; // Hentikan eksekusi PHP agar tidak me-load halaman HTML
}
// =========================================================

session_start();
include 'koneksi.php';
include 'header.php'; 
include 'sidebar.php'; 
?>

<style>
    /* Style disesuaikan agar menyatu dengan Tema Admin MazzBot */
    .mz-card {
        background-color: #1e1e2d; /* Warna gelap khas admin */
        border: 1px solid #2b2b40;
        border-radius: 12px;
        padding: 24px;
        margin-bottom: 24px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    .mz-label {
        color: #a1a5b7;
        font-size: 0.85rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 8px;
        display: block;
    }
    .mz-input {
        background-color: #151521;
        border: 1px solid #323248;
        color: #ffffff;
        border-radius: 8px;
        padding: 12px 16px;
    }
    .mz-input:focus {
        background-color: #1a1a27;
        border-color: #0ea5e9;
        color: #ffffff;
        box-shadow: none;
        outline: none;
    }
    .mz-btn-primary {
        background: linear-gradient(45deg, #0ea5e9, #2563eb);
        border: none;
        color: white;
        padding: 12px;
        border-radius: 8px;
        font-weight: 600;
        letter-spacing: 0.5px;
    }
    .mz-btn-primary:hover {
        opacity: 0.9;
        color: white;
    }
    .mz-terminal {
        background-color: #000000;
        border: 1px solid #323248;
        border-radius: 8px;
        padding: 16px;
        height: 300px;
        overflow-y: auto;
        font-family: 'Courier New', Courier, monospace;
        font-size: 0.85rem;
        line-height: 1.6;
    }
    .t-info { color: #3b82f6; }
    .t-success { color: #10b981; }
    .t-error { color: #ef4444; }
    .t-warning { color: #f59e0b; }
</style>

<div class="main-wrapper" style="padding-bottom: 100px;">
    
    <div class="mb-4">
        <h2 class="fw-bolder text-white mb-1">Smart Topic Scraper</h2>
        <p class="text-secondary">Buat Session Telegram dan kumpulkan tautan topik aktif tanpa lag.</p>
    </div>

    <div class="row g-4">
        
        <div class="col-lg-5">
            
            <div class="mz-card">
                <h5 class="text-white fw-bold mb-4"><i class="fa-solid fa-key text-warning me-2"></i>1. Generator Session</h5>
                
                <div id="step-phone">
                    <label class="mz-label">Nomor Telegram (Awalan kode negara)</label>
                    <div class="d-flex gap-2 mb-3">
                        <input type="text" id="tg_phone" class="form-control mz-input" placeholder="Contoh: 62812345678">
                        <button class="btn mz-btn-primary px-3" onclick="requestOTP()" id="btn-otp" style="min-width: 120px;">Kirim OTP</button>
                    </div>
                </div>

                <div id="step-otp" style="display:none;">
                    <label class="mz-label text-success"><i class="fa-solid fa-check-circle me-1"></i>OTP Terkirim! Masukkan Kode:</label>
                    <div class="d-flex gap-2 mb-2">
                        <input type="text" id="tg_otp" class="form-control mz-input" placeholder="12345">
                        <button class="btn btn-success px-3" onclick="verifyOTP()" id="btn-verify" style="min-width: 120px; border-radius: 8px;">Verifikasi</button>
                    </div>
                </div>
            </div>

            <div class="mz-card">
                <h5 class="text-white fw-bold mb-4"><i class="fa-solid fa-layer-group text-info me-2"></i>2. Eksekusi Scraper</h5>
                
                <div class="mb-3">
                    <label class="mz-label">String Session TG Aktif</label>
                    <input type="text" id="tg_session" class="form-control mz-input" placeholder="Otomatis terisi..." readonly>
                </div>
                <div class="mb-4">
                    <label class="mz-label">List Grup (1 Link Per Baris)</label>
                    <textarea id="bulk_links" class="form-control mz-input" rows="5" placeholder="https://t.me/infoloker1&#10;@grupkamboja"></textarea>
                </div>
                <button type="button" id="btn-start-bulk" class="btn mz-btn-primary w-100" onclick="startBulkScrape()">
                    <i class="fa-solid fa-play me-2"></i> JALANKAN BULK SCRAPER
                </button>
            </div>

        </div>
        
        <div class="col-lg-7">
            <div class="mz-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <label class="mz-label mb-0"><i class="fa-solid fa-terminal me-2"></i>Live Monitor API</label>
                    <span id="scrape-status" class="badge bg-secondary p-2">Menunggu Perintah</span>
                </div>
                
                <div class="mz-terminal mb-4" id="terminal-log">
                    <span class="t-info">Sistem Bulk Scraper siap digunakan.</span><br>
                    <span class="t-warning">Mode aman aktif: Otomatis memberi jeda 3-5 detik antar link.</span><br><br>
                </div>

                <div class="mb-3">
                    <label class="mz-label text-success">Hasil Ekstraksi Link Topik:</label>
                    <textarea id="result_links" class="form-control mz-input" rows="6" placeholder="Hasil target topik akan terkumpul di sini..." readonly></textarea>
                </div>
                <button class="btn btn-outline-info w-100 py-2" onclick="copyResults()" style="border-radius: 8px; font-weight: 600;">
                    <i class="fa-solid fa-copy me-2"></i> Salin Semua Hasil Link
                </button>
            </div>
        </div>

    </div>
</div>

<script>
    // URL mengarah ke file PHP ini sendiri, bukan ke IP server Node.js lagi
    const API_URL = '?ajax_action=';

    const sleep = ms => new Promise(r => setTimeout(r, ms));

    function appendLog(msg, type = '') {
        const terminal = document.getElementById('terminal-log');
        let colorClass = 't-info';
        if (type === 'error') colorClass = 't-error';
        if (type === 'success') colorClass = 't-success';
        if (type === 'warning') colorClass = 't-warning';
        
        terminal.innerHTML += `<span class="${colorClass}">[${new Date().toLocaleTimeString()}] ${msg}</span><br>`;
        terminal.scrollTop = terminal.scrollHeight;
    }

    // ==========================================
    // LOGIKA GENERATOR STRING SESSION
    // ==========================================
    async function requestOTP() {
        const phone = document.getElementById('tg_phone').value.replace(/[^0-9]/g, '');
        if(!phone) { alert('Masukkan nomor Telegram yang valid!'); return; }
        
        const btnOtp = document.getElementById('btn-otp');
        btnOtp.disabled = true;
        btnOtp.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';

        try {
            const res = await fetch(API_URL + 'sendcode', {
                method: 'POST', 
                headers: {'Content-Type':'application/json'},
                body: JSON.stringify({ phone })
            });
            const data = await res.json();
            
            if(res.ok && data.success) {
                document.getElementById('step-otp').style.display = 'block';
                btnOtp.innerText = 'Kirim Ulang';
                appendLog(`Berhasil mengirim OTP ke nomor ${phone}. Silakan cek Telegram Anda.`, 'success');
            } else {
                alert('Gagal: ' + (data.error || 'Terjadi kesalahan sistem'));
                btnOtp.innerText = 'Kirim OTP';
                appendLog(`Gagal kirim OTP: ${data.error}`, 'error');
            }
        } catch(e) {
            alert('Error sistem: ' + e.message);
            btnOtp.innerText = 'Kirim OTP';
        }
        btnOtp.disabled = false;
    }

    async function verifyOTP() {
        const phone = document.getElementById('tg_phone').value.replace(/[^0-9]/g, '');
        const code = document.getElementById('tg_otp').value.trim();
        if(!code) { alert('Masukkan kode OTP!'); return; }
        
        const btnVerify = document.getElementById('btn-verify');
        btnVerify.disabled = true;
        btnVerify.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';

        try {
            const res = await fetch(API_URL + 'verifycode', {
                method: 'POST', 
                headers: {'Content-Type':'application/json'},
                body: JSON.stringify({ phone, code })
            });
            const data = await res.json();
            
            if(res.ok && data.success) {
                document.getElementById('tg_session').value = data.session;
                document.getElementById('step-otp').style.display = 'none';
                document.getElementById('tg_otp').value = '';
                
                appendLog(`✅ Autentikasi berhasil! String Session siap digunakan.`, 'success');
                alert('Berhasil! Session Anda sudah terisi otomatis.');
            } else {
                alert('Gagal: ' + (data.error || 'Terjadi kesalahan'));
                appendLog(`Gagal verifikasi: ${data.error}`, 'error');
            }
        } catch(e) {
            alert('Error: ' + e.message);
        }
        btnVerify.innerText = 'Verifikasi';
        btnVerify.disabled = false;
    }

    // ==========================================
    // LOGIKA BULK SCRAPER TOPIK
    // ==========================================
    async function startBulkScrape() {
        const session = document.getElementById('tg_session').value.trim();
        const rawLinks = document.getElementById('bulk_links').value;
        const btnStart = document.getElementById('btn-start-bulk');
        const statusBadge = document.getElementById('scrape-status');
        const resultBox = document.getElementById('result_links');
        
        if (!session) { 
            alert("String Session kosong! Silakan generate session di langkah 1 terlebih dahulu."); 
            return; 
        }
        
        const links = rawLinks.split('\n').map(l => l.trim()).filter(l => l !== '');
        if (links.length === 0) { alert("Masukkan minimal 1 link grup!"); return; }

        btnStart.disabled = true;
        btnStart.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> MEMPROSES...';
        statusBadge.className = 'badge bg-warning text-dark p-2';
        statusBadge.innerText = 'Scraping Berjalan...';
        
        let allExtractedLinks = [];
        
        appendLog(`Memulai pemindaian pada ${links.length} tautan target...`, 'warning');

        for (let i = 0; i < links.length; i++) {
            let targetGroup = links[i];
            appendLog(`(${i+1}/${links.length}) Menganalisa grup: ${targetGroup}...`);
            
            try {
                const response = await fetch(API_URL + 'scrapetopics', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ session: session, url: targetGroup })
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    if (data.topics && data.topics.length > 0) {
                        appendLog(`✅ Ditemukan ${data.topics.length} topik aktif.`, 'success');
                        data.topics.forEach(t => {
                            allExtractedLinks.push(t.full_url);
                        });
                    } else {
                        appendLog(`⚠️ Grup ini kosong atau tidak memiliki topik forum.`, 'warning');
                    }
                } else {
                    appendLog(`❌ Gagal: ${data.error}`, 'error');
                }
            } catch (err) {
                appendLog(`❌ Error Jaringan: ${err.message}`, 'error');
            }

            resultBox.value = allExtractedLinks.join('\n');

            if (i < links.length - 1) {
                let delay = Math.floor(Math.random() * (5000 - 3000 + 1) + 3000);
                appendLog(`⏳ Menunggu ${(delay/1000).toFixed(1)} detik untuk keamanan API...`, 'warning');
                await sleep(delay);
            }
        }

        btnStart.disabled = false;
        btnStart.innerHTML = '<i class="fa-solid fa-play me-2"></i> JALANKAN BULK SCRAPER';
        statusBadge.className = 'badge bg-success p-2';
        statusBadge.innerText = 'Selesai';
        appendLog('🎉 SELURUH PROSES BULK SELESAI!', 'success');
    }

    function copyResults() {
        const resBox = document.getElementById('result_links');
        if(!resBox.value) { alert("Belum ada hasil link yang bisa disalin."); return; }
        resBox.select();
        document.execCommand('copy');
        alert("Semua link berhasil disalin!");
    }
</script>

<?php include 'footer.php'; ?>