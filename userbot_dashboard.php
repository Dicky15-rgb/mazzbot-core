<?php
session_start();
$role = strtolower($_SESSION['role'] ?? 'member');
$level = strtolower($_SESSION['level'] ?? 'free');
$is_vip = ($role == 'admin' || $level == 'vip') ? true : false;

if (!$is_vip) {
    echo "<script>alert('Akses Ditolak! Fitur ini khusus SULTAN (VIP).'); window.location.href='harga.php';</script>";
    exit;
}
include 'header.php';
include 'sidebar.php'; 
?>

<style>
/* --- FIX LAYOUT OVERLAP SIDEBAR --- */
.mazzbot-wrapper {
    margin-left: 260px; /* Mendorong konten ke kanan agar tidak menabrak sidebar */
    padding: 20px 30px;
    min-height: 100vh;
    transition: all 0.3s ease;
}

/* Responsif untuk Layar HP / Tablet */
@media (max-width: 991.98px) {
    .mazzbot-wrapper {
        margin-left: 0; 
        padding: 15px;
    }
}

/* --- KUSTOMISASI TEMA DARK MODE MAZZBOT --- */
.animate-fade { animation: fadeIn 0.4s ease-in-out; }
.animate-slide { animation: slideUp 0.4s ease-out; }

@keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
@keyframes slideUp { from { opacity: 0; transform: translateY(15px); } to { opacity: 1; transform: translateY(0); } }

/* Card Styling - Warna gelap elegan */
.bot-card {
    background-color: #1e1e2d !important;
    border: none !important;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.3);
    color: #e4e6eb;
    margin-bottom: 20px;
}

/* Wadah Tab Navigation */
.nav-pills-wrapper {
    background: #151521;
    padding: 8px;
    border-radius: 12px;
    display: inline-flex;
    border: 1px solid #2b2b40;
    overflow-x: auto; /* Agar tidak terpotong di HP */
    max-width: 100%;
    white-space: nowrap;
}

/* Tab Navigation Horizontal */
.nav-pills-custom .nav-link {
    color: #8c8c9e;
    border-radius: 8px;
    padding: 10px 20px;
    font-weight: 600;
    transition: all 0.3s ease;
    margin: 0 4px;
    background: transparent;
    border: none;
    font-size: 14px;
}
.nav-pills-custom .nav-link:hover {
    color: #fff;
    background: rgba(255,255,255,0.05);
}
.nav-pills-custom .nav-link.active {
    background: linear-gradient(135deg, #0d6efd, #00d2ff) !important;
    color: #fff !important;
    box-shadow: 0 4px 15px rgba(13,110,253,0.3) !important;
}

/* OVERRIDE PAKSA Input Form Menjadi Gelap */
.bot-card input.form-control, 
.bot-card input[type="text"], 
.bot-card input[type="number"], 
.bot-card input[type="password"] {
    background-color: #151521 !important;
    border: 1px solid #323248 !important;
    color: #ffffff !important;
}
.bot-card input.form-control:focus {
    background-color: #1a1a26 !important;
    border-color: #00d2ff !important;
    color: #ffffff !important;
    box-shadow: 0 0 0 0.25rem rgba(0, 210, 255, 0.25) !important;
}
.bot-card input::placeholder {
    color: #6c757d !important;
}

/* Alert Kustom Dark Mode */
.alert-custom {
    background-color: rgba(13, 110, 253, 0.1) !important;
    border: none !important;
    border-left: 4px solid #0d6efd !important;
    color: #8bb9fe !important;
    border-radius: 6px;
}
.alert-warning-custom {
    background-color: rgba(255, 193, 7, 0.1) !important;
    border: none !important;
    border-left: 4px solid #ffc107 !important;
    color: #ffda6a !important;
    border-radius: 6px;
}

.step-box { display: none; }
.step-box.active-step { display: block; animation: slideUp 0.4s ease-in-out; }

/* Terminal & Tables */
.terminal-box { font-family: 'Courier New', Courier, monospace; font-size: 13px; resize: none; background-color: #0b0b13 !important; color: #00ff00 !important; border: 1px solid #323248 !important; }
.table-custom { color: #e4e6eb !important; border-color: #2b2b40 !important; }
.table-custom th { background-color: #151521 !important; border-color: #2b2b40 !important; color: #fff !important; }
.table-custom td { border-color: #2b2b40 !important; background-color: transparent !important; }
.list-group-custom .list-group-item {
    background-color: #151521 !important;
    border: 1px solid #2b2b40 !important;
    color: #e4e6eb !important;
    border-left: 3px solid #0d6efd !important;
    margin-bottom: 6px;
    border-radius: 8px !important;
}
</style>

<div class="mazzbot-wrapper">
    <div class="container-fluid animate-slide">
        
        <div class="text-center mb-4">
            <h3 class="fw-bold text-white"><i class="fas fa-robot text-info"></i> Telegram Automation Hub</h3>
            <p class="text-muted">Eksekusi scraping dan auto-join grup secara masal.</p>
        </div>

        <div class="d-flex justify-content-center mb-4">
            <div class="nav-pills-wrapper shadow-sm">
                <ul class="nav nav-pills nav-pills-custom flex-nowrap" id="bot-tabs">
                    <li class="nav-item">
                        <button class="nav-link active" onclick="switchTab('tab-generate', this)">
                            <i class="fas fa-key"></i> 1. Generate
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" onclick="switchTab('tab-scrape', this)">
                            <i class="fas fa-spider"></i> 2. Scrape
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" onclick="switchTab('tab-join', this)">
                            <i class="fas fa-sign-in-alt"></i> 3. Auto-Join
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" onclick="switchTab('tab-mygroups', this)">
                            <i class="fas fa-users"></i> 4. Grup Saya
                        </button>
                    </li>
                </ul>
            </div>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-11 col-xl-10">
                <div class="bot-card p-4 p-md-5">
                    
                    <div id="tab-generate" class="tab-content animate-fade">
                        <h5 class="fw-bold text-white mb-4"><i class="fas fa-link text-primary"></i> Koneksi Akun Telegram</h5>
                        
                        <div id="step-1" class="step-box active-step">
                            <div class="alert alert-custom p-3 mb-4"><i class="fas fa-info-circle"></i> Jadikan nomor Telegram sebagai bot otomatis di sini.</div>
                            <div class="form-group mb-4">
                                <label class="fw-bold mb-2 text-light">Nomor Telegram Target</label>
                                <input type="text" id="phone_number" class="form-control form-control-lg" placeholder="Cth: +628123456789">
                                <small class="text-muted mt-1 d-block"><i class="fas fa-asterisk text-danger" style="font-size:10px;"></i> Gunakan awalan kode negara (+62).</small>
                            </div>
                            <button class="btn btn-primary py-2 px-4 fw-bold shadow-sm" onclick="sendOTP()" id="btnSend"><i class="fas fa-paper-plane"></i> Kirim Kode OTP</button>
                        </div>

                        <div id="step-2" class="step-box mt-3">
                            <div class="form-group mb-4">
                                <label class="fw-bold text-success mb-2">Kode OTP Telegram</label>
                                <input type="number" id="otp_code" class="form-control form-control-lg" style="border-color: #198754 !important;" placeholder="Masukkan 5 digit angka...">
                            </div>
                            <button class="btn btn-success py-2 px-4 fw-bold shadow-sm" onclick="verifyOTP()" id="btnVerify"><i class="fas fa-check-circle"></i> Verifikasi & Buat Sesi</button>
                        </div>

                        <div id="step-3" class="step-box mt-3">
                            <div class="alert alert-success fw-bold bg-dark border-success text-success p-3 mb-3"><i class="fas fa-check-circle"></i> Sesi Aktif Ditemukan / Berhasil Dibuat!</div>
                            <textarea id="result_session" class="form-control terminal-box mb-3 p-3" rows="4" readonly></textarea>
                            
                            <div class="d-flex gap-2">
                                <button class="btn btn-outline-light fw-bold shadow-sm w-50" onclick="copySession()"><i class="fas fa-copy"></i> Salin Session</button>
                                <button class="btn btn-danger fw-bold shadow-sm w-50" onclick="clearSessionAndReset()"><i class="fas fa-trash"></i> Cabut Sesi Ini</button>
                            </div>
                        </div>
                    </div>

                    <div id="tab-scrape" class="tab-content" style="display: none;">
                        <h5 class="fw-bold text-white mb-4"><i class="fas fa-search text-primary"></i> Scrape Link Grup / Username</h5>
                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <div class="form-group mb-4">
                                    <label class="fw-bold text-light mb-2">String Session Aktif</label>
                                    <div class="input-group">
                                        <input type="password" id="tg_session_scrape" class="form-control" placeholder="Sesi otomatis terisi...">
                                        <button class="btn btn-danger px-3" onclick="clearSessionAndReset()" title="Cabut Sesi"><i class="fas fa-trash"></i></button>
                                    </div>
                                </div>
                                <div class="form-group mb-4">
                                    <label class="fw-bold text-light mb-2">Username Grup Target</label>
                                    <input type="text" id="target_group" class="form-control form-control-lg" placeholder="Cth: @GrupPromosiBase">
                                </div>
                                <button class="btn btn-primary w-100 py-2 fw-bold shadow-sm" onclick="startScrape()"><i class="fas fa-search"></i> Mulai Scraping Data</button>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="fw-bold text-info mb-3"><i class="fas fa-list"></i> Hasil Scraping List:</label>
                                <div id="scrapeResultList" class="list-group list-group-custom" style="max-height: 260px; overflow-y: auto; padding-right: 5px;">
                                    <div class="alert alert-custom text-center border-0 text-muted">Menunggu hasil pencarian...</div>
                                </div>
                                <div class="text-end mt-3">
                                    <span class="badge bg-primary px-3 py-2" id="totalScrapedBadge" style="font-size: 14px;">Total: 0 Data</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="tab-join" class="tab-content" style="display: none;">
                        <h5 class="fw-bold text-white mb-4"><i class="fas fa-rocket text-primary"></i> Eksekusi Auto-Join Masal</h5>
                        <div class="alert alert-warning-custom p-3 mb-4"><i class="fas fa-exclamation-triangle"></i> Pastikan Anda sudah memiliki data hasil <b>Scrape</b> di Tab 2. Sistem akan otomatis memasukkan akun ke seluruh grup di bawah ini.</div>
                        
                        <div class="row mb-4">
                            <div class="col-md-8 mb-2">
                                <input type="password" id="tg_session_join" class="form-control" placeholder="Session string (Otomatis terisi)...">
                            </div>
                            <div class="col-md-4">
                                <button class="btn btn-success w-100 fw-bold shadow-sm py-2" onclick="startAutoJoin()"><i class="fas fa-play-circle"></i> Mulai Auto-Join</button>
                            </div>
                        </div>

                        <div class="table-responsive" style="max-height: 350px; overflow-y: auto; border: 1px solid #2b2b40; border-radius: 10px;">
                            <table class="table table-custom table-hover mb-0">
                                <thead class="sticky-top">
                                    <tr>
                                        <th class="py-3 px-4">Target Grup / Link</th>
                                        <th class="text-center py-3 px-4" style="width: 180px;">Status Progress</th>
                                    </tr>
                                </thead>
                                <tbody id="joinTableBody">
                                    <tr><td colspan="2" class="text-center text-muted py-4">Belum ada data target. Lakukan scraping terlebih dahulu.</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div id="tab-mygroups" class="tab-content" style="display: none;">
                        <h5 class="fw-bold text-white mb-4"><i class="fas fa-users text-primary"></i> Daftar Grup yang Diikuti</h5>
                        
                        <div class="row mb-4">
                            <div class="col-md-8 mb-2">
                                <input type="password" id="tg_session_mygroups" class="form-control" placeholder="Session string (Otomatis terisi)...">
                            </div>
                            <div class="col-md-4">
                                <button class="btn btn-info text-white w-100 fw-bold shadow-sm py-2" onclick="fetchMyGroups()" id="btnFetchGroups"><i class="fas fa-sync-alt"></i> Tarik Data Grup</button>
                            </div>
                        </div>

                        <div class="text-end mb-2">
                            <span class="badge bg-primary px-3 py-2" id="totalMyGroupsBadge" style="font-size: 14px;">Total: 0 Grup</span>
                        </div>

                        <div class="table-responsive" style="max-height: 350px; overflow-y: auto; border: 1px solid #2b2b40; border-radius: 10px;">
                            <table class="table table-custom table-hover mb-0">
                                <thead class="sticky-top">
                                    <tr>
                                        <th class="py-3 px-4" style="width: 30%;">ID Grup</th>
                                        <th class="py-3 px-4">Nama Grup</th>
                                        <th class="text-center py-3 px-4" style="width: 20%;">Pesan Baru</th>
                                    </tr>
                                </thead>
                                <tbody id="myGroupsTableBody">
                                    <tr><td colspan="3" class="text-center text-muted py-4">Klik tombol "Tarik Data Grup" untuk memuat...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <div id="global-console" class="row justify-content-center mt-2" style="display: none;">
            <div class="col-lg-11 col-xl-10">
                <div class="bot-card" style="border: 1px solid #2b2b40 !important;">
                    <div class="card-header bg-transparent border-bottom border-secondary py-3 d-flex justify-content-between align-items-center">
                        <span class="text-success fw-bold"><i class="fas fa-terminal"></i> Live Server Terminal</span>
                        <span class="badge bg-success shadow-sm">Online</span>
                    </div>
                    <div class="card-body p-0">
                        <textarea id="logBox" class="form-control terminal-box border-0 p-4 w-100" style="border-radius: 0 0 12px 12px; height: 180px;" readonly></textarea>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
const API_URL = "/botapi/api"; // Ganti dengan path atau URL IP lengkap panel Node.js Anda jika diperlukan misal: "http://IP_ANDA:3002/botapi/api"

let scrapedDataList = [];
let joinStateMap = {};

window.onload = function() {
    const saved = localStorage.getItem("mazzbot_tg_session");
    if (saved) {
        syncSessionInputs(saved);
        document.getElementById("result_session").value = saved;
        
        document.getElementById("step-1").classList.remove('active-step');
        document.getElementById("step-2").classList.remove('active-step');
        document.getElementById("step-3").classList.add('active-step');
    }
    fetchScrapedLinks();
};

function switchTab(tabId, btnElement) {
    document.querySelectorAll('.tab-content').forEach(t => t.style.display = 'none');
    document.querySelectorAll('.nav-link').forEach(b => b.classList.remove('active'));

    const target = document.getElementById(tabId);
    target.style.display = 'block';
    target.classList.add('animate-fade');
    btnElement.classList.add('active');

    // Sembunyikan console log jika berada di tab generate atau mygroups
    document.getElementById('global-console').style.display = (tabId === 'tab-generate' || tabId === 'tab-mygroups') ? 'none' : 'block';
}

function syncSessionInputs(val) {
    if(document.getElementById("tg_session_scrape")) document.getElementById("tg_session_scrape").value = val;
    if(document.getElementById("tg_session_join")) document.getElementById("tg_session_join").value = val;
    if(document.getElementById("tg_session_mygroups")) document.getElementById("tg_session_mygroups").value = val; // Sinkronisasi tab baru
    localStorage.setItem("mazzbot_tg_session", val);
}

function clearSessionAndReset() {
    if(confirm("Yakin ingin mencabut sesi Telegram ini? Anda harus login ulang dengan nomor HP baru jika dicabut.")) {
        localStorage.removeItem("mazzbot_tg_session");
        syncSessionInputs("");
        document.getElementById("result_session").value = "";
        
        document.getElementById("step-3").classList.remove('active-step');
        document.getElementById("step-2").classList.remove('active-step');
        document.getElementById("step-1").classList.add('active-step');
        
        if(document.getElementById("phone_number")) document.getElementById("phone_number").value = "";
        if(document.getElementById("otp_code")) document.getElementById("otp_code").value = "";
        
        alert("Sesi Telegram berhasil dicabut! Silakan input nomor baru.");
    }
}

async function sendOTP() {
    const phone = document.getElementById("phone_number").value;
    if(!phone) return alert("Masukkan nomor telepon!");
    
    document.getElementById("btnSend").innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengirim...';
    try {
        const res = await fetch(`${API_URL}/sendcode`, {
            method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ phone })
        });
        const data = await res.json();
        if(data.success) {
            document.getElementById("step-1").classList.remove('active-step');
            document.getElementById("step-2").classList.add('active-step');
        } else alert("Error: " + data.error);
    } catch(e) { alert("Gagal terhubung ke server Node.js. Pastikan script berjalan."); }
    document.getElementById("btnSend").innerHTML = '<i class="fas fa-paper-plane"></i> Kirim Kode OTP';
}

async function verifyOTP() {
    const phone = document.getElementById("phone_number").value;
    const code = document.getElementById("otp_code").value;
    if(!code) return alert("Masukkan OTP!");
    
    document.getElementById("btnVerify").innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memverifikasi...';
    try {
        const res = await fetch(`${API_URL}/verifycode`, {
            method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ phone, code })
        });
        const data = await res.json();
        if(data.success) {
            document.getElementById("step-2").classList.remove('active-step');
            document.getElementById("step-3").classList.add('active-step');
            document.getElementById("result_session").value = data.session;
            syncSessionInputs(data.session);
        } else alert("Error: " + data.error);
    } catch(e) { alert("Gagal terhubung ke backend."); }
    document.getElementById("btnVerify").innerHTML = '<i class="fas fa-check-circle"></i> Verifikasi & Buat Sesi';
}

function copySession() {
    const copyText = document.getElementById("result_session");
    copyText.select(); document.execCommand("copy");
    alert("Session berhasil disalin!");
}

async function startScrape() {
    const session = document.getElementById("tg_session_scrape").value;
    const targetGroup = document.getElementById("target_group").value;
    if(!session || !targetGroup) return alert("Sesi dan Target Grup wajib diisi!");

    syncSessionInputs(session);
    document.getElementById("scrapeResultList").innerHTML = '<div class="alert alert-custom text-center"><i class="fas fa-spinner fa-spin"></i> Sedang menggali data...</div>';
    joinStateMap = {}; 
    renderJoinTable();

    try {
        const res = await fetch(`${API_URL}/scrape`, {
            method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ session, targetGroup })
        });
        const data = await res.json();
        if(data.error) alert("Error: " + data.error);
    } catch (err) { alert("Gagal menghubungi server Node.js!"); }
}

async function startAutoJoin() {
    const session = document.getElementById("tg_session_join").value;
    if(!session) return alert("Sesi tidak boleh kosong!");
    if(scrapedDataList.length === 0) return alert("Belum ada data target! Lakukan scraping terlebih dahulu.");

    syncSessionInputs(session);
    renderJoinTable();

    try {
        const res = await fetch(`${API_URL}/autojoin`, {
            method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ session })
        });
        const data = await res.json();
        if(data.error) alert("Error: " + data.error);
    } catch (err) { alert("Gagal memanggil API Auto-Join!"); }
}

// LOGIKA BARU UNTUK MENARIK DATA GRUP (TAB 4)
async function fetchMyGroups() {
    const session = document.getElementById("tg_session_mygroups").value;
    if(!session) return alert("Sesi tidak boleh kosong! Generate sesi di Tab 1 terlebih dahulu.");

    syncSessionInputs(session);
    const tbody = document.getElementById("myGroupsTableBody");
    const badge = document.getElementById("totalMyGroupsBadge");
    const btn = document.getElementById("btnFetchGroups");
    
    tbody.innerHTML = '<tr><td colspan="3" class="text-center text-info py-4"><i class="fas fa-spinner fa-spin"></i> Sedang menarik data dari Telegram...</td></tr>';
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
    btn.disabled = true;

    try {
        const res = await fetch(`${API_URL}/getgroups`, {
            method: 'POST', 
            headers: { 'Content-Type': 'application/json' }, 
            body: JSON.stringify({ session })
        });
        const data = await res.json();
        
        if(data.success) {
            badge.innerText = `Total: ${data.total} Grup`;
            if(data.total === 0) {
                tbody.innerHTML = '<tr><td colspan="3" class="text-center text-muted py-4">Akun ini belum bergabung dengan grup manapun.</td></tr>';
            } else {
                let html = '';
                data.groups.forEach(g => {
                    html += `<tr>
                                <td class="text-light px-4">${g.id}</td>
                                <td class="fw-bold text-info px-4">${g.title}</td>
                                <td class="text-center text-warning px-4">${g.unreadCount}</td>
                             </tr>`;
                });
                tbody.innerHTML = html;
            }
        } else {
            tbody.innerHTML = '<tr><td colspan="3" class="text-center text-danger py-4">Gagal memuat data.</td></tr>';
            alert("Error: " + (data.error || "Terjadi kesalahan"));
        }
    } catch (err) { 
        tbody.innerHTML = '<tr><td colspan="3" class="text-center text-danger py-4">Koneksi ke server backend gagal!</td></tr>';
        alert("Gagal memanggil API Get Groups!"); 
    } finally {
        btn.innerHTML = '<i class="fas fa-sync-alt"></i> Tarik Data Grup';
        btn.disabled = false;
    }
}

async function fetchScrapedLinks() {
    try {
        const res = await fetch(`${API_URL}/getlinks`);
        const text = await res.text();
        if(text && text.trim() !== "") {
            scrapedDataList = text.split('\n').filter(l => l.trim() !== '');
            renderScrapeUI();
            
            if(Object.keys(joinStateMap).length === 0) {
                scrapedDataList.forEach(link => {
                    joinStateMap[link] = '<span class="badge bg-secondary px-2 py-1"><i class="fas fa-clock"></i> Menunggu</span>';
                });
                renderJoinTable();
            }
        }
    } catch (err) {}
}

function renderScrapeUI() {
    const listContainer = document.getElementById("scrapeResultList");
    document.getElementById("totalScrapedBadge").innerText = `Total: ${scrapedDataList.length} Data`;
    
    if(scrapedDataList.length === 0) {
        listContainer.innerHTML = '<div class="alert alert-custom text-center border-0 text-muted">Belum ada hasil scrape.</div>';
        return;
    }
    
    let html = '';
    scrapedDataList.forEach(link => {
        html += `<div class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                    <span><i class="fas fa-link text-primary me-2"></i> ${link}</span>
                 </div>`;
    });
    listContainer.innerHTML = html;
}

function updateJoinTableFromLog(logText) {
    const lines = logText.split('\n');
    let currentTarget = null;
    let tableNeedsUpdate = false;

    lines.forEach(line => {
        if(line.includes("Memproses: ")) {
            currentTarget = line.split("Memproses: ")[1].trim();
            if(joinStateMap[currentTarget] && !joinStateMap[currentTarget].includes("Proses")) {
                joinStateMap[currentTarget] = '<span class="badge bg-primary px-2 py-1"><i class="fas fa-spinner fa-spin"></i> Proses</span>';
                tableNeedsUpdate = true;
            }
        }
        if(line.includes("✅ SUKSES Join!") && currentTarget) {
            if(joinStateMap[currentTarget] && !joinStateMap[currentTarget].includes("Sukses")) {
                joinStateMap[currentTarget] = '<span class="badge bg-success px-2 py-1"><i class="fas fa-check-circle"></i> Sukses</span>';
                tableNeedsUpdate = true;
            }
        }
        if(line.includes("❌ Gagal (")) {
            let match = line.match(/\((.*?)\)/);
            if(match) {
                let failTarget = match[1];
                if(joinStateMap[failTarget] && !joinStateMap[failTarget].includes("Gagal")) {
                    joinStateMap[failTarget] = '<span class="badge bg-danger px-2 py-1"><i class="fas fa-times-circle"></i> Gagal</span>';
                    tableNeedsUpdate = true;
                }
            }
        }
    });

    if(tableNeedsUpdate) renderJoinTable();
}

function renderJoinTable() {
    const tbody = document.getElementById("joinTableBody");
    if(Object.keys(joinStateMap).length === 0) {
        tbody.innerHTML = '<tr><td colspan="2" class="text-center text-muted py-4">Belum ada data target. Lakukan scraping terlebih dahulu.</td></tr>';
        return;
    }

    let html = '';
    for(let link in joinStateMap) {
        html += `<tr>
                    <td class="fw-bold text-light px-4">${link}</td>
                    <td class="text-center px-4">${joinStateMap[link]}</td>
                 </tr>`;
    }
    tbody.innerHTML = html;
}

setInterval(async () => {
    try {
        const res = await fetch(`${API_URL}/logs`);
        const text = await res.text();
        const logBox = document.getElementById("logBox");
        
        if (logBox.value !== text) {
            logBox.value = text;
            logBox.scrollTop = logBox.scrollHeight;
            
            if(text.includes("🎉 Berhasil mengekstrak") || text.includes("SUKSES! Berhasil mengekstrak")) {
                fetchScrapedLinks();
            }
            updateJoinTableFromLog(text);
        }
    } catch (err) {}
}, 2000);
</script>

<?php include 'footer.php'; ?>
