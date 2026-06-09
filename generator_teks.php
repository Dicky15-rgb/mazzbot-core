<?php
session_start();
require 'koneksi.php';
if (!isset($_SESSION['log_masuk'])) { header("Location: login.php"); exit; }
include 'header.php';
include 'sidebar.php';
?>

<div class="main-wrapper">
    <div class="mb-5 text-center">
        <h3 class="fw-bold text-white mb-2"><i class="fa-solid fa-wand-magic-sparkles text-warning me-2"></i> Generator Teks Spinner</h3>
        <p class="text-dim small">Buat ribuan variasi teks promosi secara instan agar terhindar dari pemblokiran SPAM WhatsApp.</p>
    </div>

    <div class="row g-4 justify-content-center">
        <div class="col-lg-8">
            <div class="custom-card p-4 border-0" style="background: rgba(30, 41, 59, 0.4); border-radius: 24px; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
                
                <div class="mb-4">
                    <label class="text-dim small fw-bold mb-2">Input Format Spinner</label>
                    <div class="alert bg-dark text-dim border-secondary small mb-3" style="border-radius: 12px; font-size: 0.75rem;">
                        <i class="fa-solid fa-circle-info me-2 text-warning"></i>Gunakan kurung kurawal <b>{ }</b> dan garis lurus <b>|</b> untuk membuat pilihan kata.
                    </div>
                    <textarea id="inputText" class="form-control bg-dark text-white shadow-none" rows="7" placeholder="Contoh: {Halo|Hai|Permisi} kak, {kami|DQ Store} lagi ada promo {Diamond ML|Diamond FF} murah nih! {Buruan|Segera} cek ya!" style="border: 1px solid rgba(255,255,255,0.1); border-radius: 16px; resize: none;"></textarea>
                </div>
                
                <div class="row g-3 mb-5">
                    <div class="col-md-8">
                        <button onclick="generateText()" class="btn w-100 py-3 fw-bold border-0 shadow-lg" style="border-radius: 12px; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: #fff; letter-spacing: 1px;">
                            <i class="fa-solid fa-rotate me-2"></i> GENERATE VARIASI
                        </button>
                    </div>
                    <div class="col-md-4">
                        <button onclick="clearText()" class="btn btn-outline-secondary w-100 py-3 fw-bold" style="border-radius: 12px;">
                            <i class="fa-solid fa-eraser me-2"></i> Bersihkan
                        </button>
                    </div>
                </div>

                <hr style="border-color: rgba(255,255,255,0.05); margin-bottom: 25px;">

                <div class="d-flex justify-content-between align-items-end mb-3">
                    <label class="text-white fw-bold"><i class="fa-solid fa-square-poll-horizontal text-success me-2"></i>Hasil Teks Acak:</label>
                    <button class="btn btn-sm" onclick="copyResult()" style="background: rgba(255,255,255,0.05); color: #cbd5e1; border-radius: 8px;">
                        <i class="fa-regular fa-copy me-1"></i> Salin Hasil
                    </button>
                </div>
                
                <div id="resultArea" class="p-4 bg-dark text-white" style="border: 1px dashed rgba(255,255,255,0.2); border-radius: 16px; min-height: 120px; white-space: pre-wrap; line-height: 1.6;">
                    <span class="text-dim" style="font-style: italic;">Hasil putaran teks (*spinner*) akan muncul di sini...</span>
                </div>
                
            </div>
        </div>
    </div>
</div>

<script>
// Fungsi utama untuk mengacak teks
function generateText() {
    let input = document.getElementById('inputText').value;
    
    if(!input.trim()) {
        alert("Silakan masukkan teks spinner terlebih dahulu!");
        return;
    }
    
    // Logika Spin Regex: Mencari teks di antara kurung kurawal { } lalu memilih salah satu string
    let spunText = input.replace(/\{([^{}]*)\}/g, function(match, choices) {
        let options = choices.split('|');
        return options[Math.floor(Math.random() * options.length)];
    });
    
    // Tampilkan hasil
    document.getElementById('resultArea').innerText = spunText;
}

// Fungsi untuk menghapus layar
function clearText() {
    document.getElementById('inputText').value = "";
    document.getElementById('resultArea').innerHTML = '<span class="text-dim" style="font-style: italic;">Hasil putaran teks (*spinner*) akan muncul di sini...</span>';
}

// Fungsi untuk menyalin hasil
function copyResult() {
    let result = document.getElementById('resultArea').innerText;
    
    if(result.includes('Hasil putaran teks')) {
        alert("Belum ada teks yang bisa disalin!");
        return;
    }
    
    navigator.clipboard.writeText(result);
    alert("Teks variasi berhasil disalin ke Clipboard!");
}
</script>

<?php include 'footer.php'; ?>