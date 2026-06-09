<?php
session_start();
require 'koneksi.php';

if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }

// =========================================================================
// LOGIKA PEMROSESAN AI (VIA MAKE.COM + GEMINI AI)
// =========================================================================
if (isset($_POST['action']) && $_POST['action'] == 'generate_ai') {
    header('Content-Type: application/json');
    
    $topik = $_POST['topik'] ?? '';
    $gaya_bahasa = $_POST['gaya'] ?? 'santai dan asik';
    
    // SUNTIKAN PROMPT RAHASIA (Memaksa AI memecah 7 Platform dengan Tag Ekstraksi)
    $instruksi_wajib = "\n\n[INSTRUKSI WAJIB]: Buatkan 7 versi teks promosi yang berbeda dari topik di atas dengan gaya bahasa '$gaya_bahasa'. Masing-masing harus dioptimasi untuk:
1. WhatsApp (Singkat, mendesak, format WA).
2. Telegram (Gaya broadcast grup, rapi, informatif).
3. Facebook (Gaya storytelling panjang, memancing komentar).
4. Instagram (Caption estetik, paragraf pendek, pakai hashtag).
5. TikTok (Caption hook-driven, viral, singkat, hashtag fyp).
6. Google (Formal, menonjolkan keunggulan/USP, untuk Ads).
7. Shopee (Hard selling, tonjolkan promo/diskon, desakan checkout).

SANGAT PENTING: Anda WAJIB mengapit setiap versi dengan tag khusus persis seperti di bawah ini. Jangan tambahkan kata pengantar di luar tag:
[START_WA]
Isi versi WA...
[END_WA]
[START_TELE]
Isi versi Tele...
[END_TELE]
[START_FB]
Isi versi FB...
[END_FB]
[START_IG]
Isi versi IG...
[END_IG]
[START_TIKTOK]
Isi versi Tiktok...
[END_TIKTOK]
[START_GOOGLE]
Isi versi Google...
[END_GOOGLE]
[START_SHOPEE]
Isi versi Shopee...
[END_SHOPEE]";

    $topik_final = $topik . $instruksi_wajib;

    $webhook_url = "https://hook.eu1.make.com/b40qzkxtusmf4x67h3555dqqvk49lo3s"; 

    $data = [
        "topik" => $topik_final,
        "gaya" => "Ikuti instruksi wajib"
    ];

    $ch = curl_init($webhook_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    // Waktu tunggu dinaikkan ke 45 detik karena merangkai 7 platform butuh mikir
    curl_setopt($ch, CURLOPT_TIMEOUT, 45); 

    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpcode == 200 && !empty($response)) {
        echo json_encode(['status' => 'success', 'hasil' => trim($response)]);
    } else {
        echo json_encode(['status' => 'error', 'pesan' => 'Gagal terhubung ke Make.com. Pastikan Skenario sudah ON. (Error: '.$httpcode.')']);
    }
    exit;
}
// =========================================================================

include 'header.php';
include 'sidebar.php';
?>

<script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>

<style>
    /* CSS Khusus Animasi & Hasil AI */
    @keyframes pulseGlow {
        0% { box-shadow: 0 0 0 0 rgba(168, 85, 247, 0.4); }
        70% { box-shadow: 0 0 0 15px rgba(168, 85, 247, 0); }
        100% { box-shadow: 0 0 0 0 rgba(168, 85, 247, 0); }
    }
    .btn-ai-glow { animation: pulseGlow 2s infinite; }
    
    /* Styling Tabs Multi-Platform */
    .ai-nav-tabs::-webkit-scrollbar { height: 6px; }
    .ai-nav-tabs::-webkit-scrollbar-thumb { background: rgba(168, 85, 247, 0.5); border-radius: 10px; }
    
    .ai-nav-tabs .nav-link {
        background: rgba(0,0,0,0.3);
        border: 1px solid rgba(255,255,255,0.05);
        color: #94a3b8;
        border-radius: 12px;
        white-space: nowrap;
        font-weight: 600;
        font-size: 0.85rem;
        padding: 10px 16px;
        transition: 0.3s;
        display: flex;
        align-items: center;
    }
    .ai-nav-tabs .nav-link:hover { background: rgba(255,255,255,0.05); color: #fff; }
    .ai-nav-tabs .nav-link.active {
        background: linear-gradient(135deg, rgba(168, 85, 247, 0.15) 0%, rgba(126, 34, 206, 0.25) 100%);
        border-color: #a855f7;
        color: #fff;
        box-shadow: inset 0 0 15px rgba(168, 85, 247, 0.2);
    }
    
    /* Ikon Filter Warna untuk Mode Non-Aktif */
    .ai-nav-tabs .nav-link i { filter: grayscale(100%) opacity(0.7); transition: 0.3s; }
    .ai-nav-tabs .nav-link.active i { filter: grayscale(0%) opacity(1); }
    .ai-nav-tabs .nav-link:hover i { filter: grayscale(0%) opacity(1); }

    /* Styling Markdown Output */
    .content-raw p { margin-bottom: 1.2rem; }
    .content-raw p:last-child { margin-bottom: 0; }
    .content-raw strong { color: #00f2fe; font-weight: 800; letter-spacing: 0.3px; }
    .content-raw ul, .content-raw ol { padding-left: 1.5rem; margin-bottom: 1.2rem; }
    .content-raw li { margin-bottom: 0.5rem; }
</style>

<div class="main-wrapper animate-slide-up">
    <div class="mb-5 text-center">
        <span class="badge mb-3" style="background: rgba(168, 85, 247, 0.15); color: #c084fc; border: 1px solid rgba(168, 85, 247, 0.3); padding: 8px 16px; letter-spacing: 1px; border-radius: 30px;">
            <i class="fa-solid fa-bolt text-warning me-1"></i> BETA FEATURE
        </span>
        <h2 class="fw-bold text-white mb-2"><i class="fa-solid fa-robot me-2" style="color: #00f2fe;"></i> AI Copywriter <span style="color: #a855f7;">PRO</span></h2>
        <p class="text-dim small">Tulis topik Anda, AI akan langsung membuatkan 7 variasi promosi untuk seluruh Sosmed!</p>
    </div>

    <div class="row justify-content-center mb-5">
        <div class="col-lg-10">
            <div class="glass-card position-relative overflow-hidden delay-1" style="border-top: 4px solid #a855f7;">
                <div style="position: absolute; top: -50px; right: -50px; width: 150px; height: 150px; background: rgba(168, 85, 247, 0.2); border-radius: 50%; filter: blur(40px); z-index: 0;"></div>

                <div class="position-relative z-1">
                    <div class="row g-4 mb-4">
                        <div class="col-md-8">
                            <label class="text-white fw-bold mb-2 small"><i class="fa-solid fa-box-open text-info me-2"></i>Apa yang sedang Anda jual?</label>
                            <input type="text" id="inputTopik" class="form-control input-dark" placeholder="Contoh: Diskon Top Up Diamond ML 10% Buruan!" required>
                        </div>
                        <div class="col-md-4">
                            <label class="text-white fw-bold mb-2 small"><i class="fa-solid fa-masks-theater text-warning me-2"></i>Gaya Bahasa</label>
                            <select id="inputGaya" class="form-select input-dark">
                                <option value="santai dan asik dengan emoji">Santai & Asik 😎</option>
                                <option value="mendesak, fomo, buruan beli">Mendesak (FOMO) ⏳</option>
                                <option value="profesional dan meyakinkan">Profesional 💼</option>
                                <option value="lucu dan humoris">Lucu & Menarik 😂</option>
                            </select>
                        </div>
                    </div>
                    
                    <button id="btnGenerate" onclick="jalankanAI()" class="btn w-100 py-3 fw-bold mb-4 text-white btn-ai-glow" style="border-radius: 12px; background: linear-gradient(135deg, #a855f7 0%, #7e22ce 100%); letter-spacing: 1px; transition: 0.3s; border: none;">
                        <i class="fa-solid fa-wand-magic-sparkles me-2"></i> GENERATE MULTI-PLATFORM (7 IN 1)
                    </button>

                    <div class="p-3 p-md-4 mt-2" style="background: rgba(0,0,0,0.3); border: 1px solid rgba(168, 85, 247, 0.3); border-radius: 16px; box-shadow: inset 0 0 20px rgba(0,0,0,0.5);">
                        
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <label class="text-white fw-bold mb-0"><i class="fa-solid fa-pen-nib text-info me-2"></i>Hasil Karangan AI:</label>
                            <button id="btnSalin" class="btn btn-sm" onclick="salinTeksTabAktif()" style="background: rgba(168, 85, 247, 0.15); color: #c084fc; border-radius: 8px; border: 1px solid rgba(168, 85, 247, 0.3); font-weight: 700; transition: 0.2s; display: none;">
                                <i class="fa-regular fa-copy me-1"></i> Salin Teks Ini
                            </button>
                        </div>
                        
                        <div id="loadingAI" class="text-center py-5 d-none">
                            <div class="spinner-grow mb-3" role="status" style="color: #00f2fe; width: 3rem; height: 3rem;"></div>
                            <p class="text-white fw-bold mb-0">Menghubungi Kecerdasan Buatan...</p>
                            <p class="text-dim small italic mt-1">Sabar Bang, AI lagi ngetik 7 platform sekaligus nih 🚀</p>
                        </div>

                        <div id="hasilArea" class="d-none mt-3">
                            
                            <ul class="nav nav-pills mb-3 gap-2 ai-nav-tabs flex-nowrap overflow-auto" id="ai-tabs" role="tablist" style="padding-bottom: 5px;">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#pane-wa" type="button" role="tab">
                                        <i class="fa-brands fa-whatsapp fs-5 me-2" style="color: #25D366;"></i> WhatsApp
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" data-bs-toggle="pill" data-bs-target="#pane-tele" type="button" role="tab">
                                        <i class="fa-brands fa-telegram fs-5 me-2" style="color: #0088cc;"></i> Telegram
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" data-bs-toggle="pill" data-bs-target="#pane-ig" type="button" role="tab">
                                        <i class="fa-brands fa-instagram fs-5 me-2" style="color: #E1306C;"></i> Instagram
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" data-bs-toggle="pill" data-bs-target="#pane-tiktok" type="button" role="tab">
                                        <i class="fa-brands fa-tiktok fs-5 me-2" style="color: #ffffff;"></i> TikTok
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" data-bs-toggle="pill" data-bs-target="#pane-fb" type="button" role="tab">
                                        <i class="fa-brands fa-facebook fs-5 me-2" style="color: #1877F2;"></i> Facebook
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" data-bs-toggle="pill" data-bs-target="#pane-shopee" type="button" role="tab">
                                        <i class="fa-solid fa-bag-shopping fs-5 me-2" style="color: #ee4d2d;"></i> Shopee
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" data-bs-toggle="pill" data-bs-target="#pane-google" type="button" role="tab">
                                        <i class="fa-brands fa-google fs-5 me-2" style="color: #EA4335;"></i> Google
                                    </button>
                                </li>
                            </ul>

                            <div class="d-flex align-items-start mt-3">
                                <div class="d-none d-sm-flex" style="width: 45px; height: 45px; border-radius: 50%; background: linear-gradient(135deg, #00f2fe 0%, #4facfe 100%); align-items: center; justify-content: center; flex-shrink: 0; margin-right: 15px; box-shadow: 0 0 15px rgba(0, 242, 254, 0.4);">
                                    <i class="fa-solid fa-robot text-white fs-5"></i>
                                </div>
                                
                                <div style="background: rgba(255,255,255,0.03); padding: 20px 25px; border-radius: 0 20px 20px 20px; border: 1px solid rgba(255,255,255,0.08); width: 100%;">
                                    <div class="tab-content" id="ai-tab-content">
                                        <div class="tab-pane fade show active" id="pane-wa" role="tabpanel">
                                            <div class="content-raw text-white" id="pane-wa-content" data-raw="">Memuat...</div>
                                        </div>
                                        <div class="tab-pane fade" id="pane-tele" role="tabpanel">
                                            <div class="content-raw text-white" id="pane-tele-content" data-raw="">Memuat...</div>
                                        </div>
                                        <div class="tab-pane fade" id="pane-ig" role="tabpanel">
                                            <div class="content-raw text-white" id="pane-ig-content" data-raw="">Memuat...</div>
                                        </div>
                                        <div class="tab-pane fade" id="pane-tiktok" role="tabpanel">
                                            <div class="content-raw text-white" id="pane-tiktok-content" data-raw="">Memuat...</div>
                                        </div>
                                        <div class="tab-pane fade" id="pane-fb" role="tabpanel">
                                            <div class="content-raw text-white" id="pane-fb-content" data-raw="">Memuat...</div>
                                        </div>
                                        <div class="tab-pane fade" id="pane-shopee" role="tabpanel">
                                            <div class="content-raw text-white" id="pane-shopee-content" data-raw="">Memuat...</div>
                                        </div>
                                        <div class="tab-pane fade" id="pane-google" role="tabpanel">
                                            <div class="content-raw text-white" id="pane-google-content" data-raw="">Memuat...</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div id="placeholderTeks" class="text-dim text-center py-5" style="font-style: italic;">
                            <i class="fa-solid fa-boxes-stacked fa-2x mb-3 opacity-50"></i><br>
                            ✨ 7 Versi teks promosi akan disajikan rapi di sini...
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Fungsi cerdas untuk mengambil teks berdasarkan TAG RAHASIA
function ekstrakKontenAI(textFull, tag) {
    let regex = new RegExp(`\\[START_${tag}\\]([\\s\\S]*?)\\[END_${tag}\\]`, 'i');
    let match = textFull.match(regex);
    if (match) return match[1].trim();
    
    // Fallback darurat jika AI ngeyel pakai format Header lama
    let fallbackRegex = new RegExp(`### \\s*\\[${tag}\\]([\\s\\S]*?)(?=\\[START_|### |$)`, 'i');
    let fallbackMatch = textFull.match(fallbackRegex);
    if (fallbackMatch) return fallbackMatch[1].trim();
    
    return "⚠️ Maaf, AI kelewatan menulis untuk platform ini. Silakan klik Generate ulang.";
}

function jalankanAI() {
    let topik = document.getElementById('inputTopik').value;
    let gaya = document.getElementById('inputGaya').value;
    let btn = document.getElementById('btnGenerate');
    let loading = document.getElementById('loadingAI');
    let hasilArea = document.getElementById('hasilArea');
    let placeholder = document.getElementById('placeholderTeks');
    let btnSalin = document.getElementById('btnSalin');

    if(!topik.trim()) {
        alert("Ketik dulu barang atau promo apa yang ingin Anda jual!");
        return;
    }

    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> AI SEDANG MERACIK 7 PLATFORM...';
    btn.classList.remove('btn-ai-glow');
    btn.style.opacity = '0.7';
    
    placeholder.classList.add('d-none');
    hasilArea.classList.add('d-none');
    btnSalin.style.display = 'none';
    loading.classList.remove('d-none');

    let formData = new FormData();
    formData.append('action', 'generate_ai');
    formData.append('topik', topik);
    formData.append('gaya', gaya);

    fetch('<?= basename($_SERVER['PHP_SELF']) ?>', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(text => {
        loading.classList.add('d-none');
        btn.disabled = false;
        btn.style.opacity = '1';
        btn.classList.add('btn-ai-glow');
        btn.innerHTML = '<i class="fa-solid fa-wand-magic-sparkles me-2"></i> GENERATE MULTI-PLATFORM (7 IN 1)';

        try {
            let data = JSON.parse(text);
            if(data.status === 'success') {
                hasilArea.classList.remove('d-none');
                btnSalin.style.display = 'block';
                
                let rawData = data.hasil;
                
                // Daftar platform yg disuntikkan ke prompt
                let platforms = ['WA', 'TELE', 'FB', 'IG', 'TIKTOK', 'GOOGLE', 'SHOPEE'];
                
                platforms.forEach(p => {
                    let extracted = ekstrakKontenAI(rawData, p);
                    let paneTarget = document.getElementById('pane-' + p.toLowerCase() + '-content');
                    
                    if(paneTarget) {
                        paneTarget.setAttribute('data-raw', extracted); // Simpan mentah untuk fitur Copy
                        paneTarget.innerHTML = marked.parse(extracted); // Render cantik ke layar
                    }
                });

            } else {
                placeholder.classList.remove('d-none');
                placeholder.innerHTML = `<span class="text-danger fw-bold"><i class="fa-solid fa-triangle-exclamation me-2"></i> ${data.pesan}</span>`;
            }
        } catch(e) {
            placeholder.classList.remove('d-none');
            placeholder.innerHTML = `<span class="text-danger fw-bold"><i class="fa-solid fa-triangle-exclamation me-2"></i> Terjadi kesalahan format dari Make.com. Pastikan webhook merespons dengan format yang benar.</span>`;
        }
    })
    .catch(error => {
        loading.classList.add('d-none');
        placeholder.classList.remove('d-none');
        btn.disabled = false;
        btn.style.opacity = '1';
        btn.classList.add('btn-ai-glow');
        btn.innerHTML = '<i class="fa-solid fa-wand-magic-sparkles me-2"></i> GENERATE MULTI-PLATFORM (7 IN 1)';
        placeholder.innerHTML = '<span class="text-danger fw-bold"><i class="fa-solid fa-wifi me-2"></i> Koneksi internet terputus atau timeout.</span>';
    });
}

function salinTeksTabAktif() {
    // Cari tab mana yang sedang aktif saat ini
    let activePane = document.querySelector('.tab-pane.active .content-raw');
    if(!activePane) { alert("Belum ada teks yang bisa disalin!"); return; }
    
    let rawText = activePane.getAttribute('data-raw');
    if(!rawText || rawText.includes('Maaf, AI kelewatan')) { alert("Teks tidak valid untuk disalin!"); return; }
    
    // Fitur Rahasia: Jika tab yang aktif adalah WA, otomatis ubah format tebal ** jadi *
    if(activePane.id === 'pane-wa-content') {
        rawText = rawText.replace(/\*\*(.*?)\*\*/g, '*$1*');
    }
    
    navigator.clipboard.writeText(rawText);
    
    // Animasi tombol sukses
    let btnSalin = document.getElementById('btnSalin');
    let textAsli = btnSalin.innerHTML;
    btnSalin.innerHTML = '<i class="fa-solid fa-check me-1"></i> Tersalin!';
    btnSalin.classList.replace('text-info', 'text-success');
    btnSalin.style.background = 'rgba(16, 185, 129, 0.15)';
    btnSalin.style.color = '#10b981';
    btnSalin.style.borderColor = 'rgba(16, 185, 129, 0.3)';
    
    setTimeout(() => {
        btnSalin.innerHTML = textAsli;
        btnSalin.style.background = 'rgba(168, 85, 247, 0.15)';
        btnSalin.style.color = '#c084fc';
        btnSalin.style.borderColor = 'rgba(168, 85, 247, 0.3)';
    }, 2000);
}
</script>

<?php include 'footer.php'; ?>