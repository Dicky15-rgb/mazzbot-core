<div class="main-chat">
    <div class="chat-header" id="header-target" style="display: none;">
        <div class="header-left">
            <button class="btn-back-mobile" onclick="tutupChatMobile()"><i class="fa-solid fa-arrow-left"></i></button>
            <div class="avatar" style="border: 2px solid rgba(239, 68, 68, 0.8); box-shadow: 0 0 15px rgba(239,68,68,0.3);"><i class="fa-solid fa-user"></i></div>
            <div class="chat-header-text">
                <span id="nama-target">Pilih target...</span>
                <span id="subnama-target"></span>
            </div>
        </div>
        <div class="header-actions">
            <button title="Hapus Seluruh Riwayat Pesan Ini" class="btn-hapus-chat" onclick="hapusObrolanAktif()"><i class="fa-solid fa-trash-can"></i></button>
        </div>
    </div>
    
    <div class="chat-body" id="area-chat" style="display: flex; align-items: center; justify-content: center;">
        <div class="welcome-screen portal-animate">
            <div style="margin-bottom: 40px;">
                <div class="vip-floating-icon" style="display: inline-flex; justify-content: center; align-items: center; width: 100px; height: 100px; background: linear-gradient(135deg, rgba(239,68,68,0.15) 0%, rgba(239,68,68,0.05) 100%); border: 1px solid rgba(239,68,68,0.4); border-radius: 50%; margin-bottom: 25px;">
                    <i class="fa-solid fa-headset fa-3x" style="color: #ef4444; filter: drop-shadow(0 0 10px rgba(239,68,68,0.5));"></i>
                </div>
                <h1 style="color: #fff; font-size: 2.8rem; font-weight: 900; margin-bottom: 15px; letter-spacing: -1px;">Portal Live Chat <span class="vip-text-gradient" style="background: linear-gradient(135deg, #f43f5e, #e11d48); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">VIP</span></h1>
                <p style="color: #94a3b8; font-size: 1.1rem; max-width: 500px; margin: 0 auto; line-height: 1.6;">Pusat kendali komunikasi terenkripsi. Kelola ratusan pesan pelanggan dalam satu layar futuristik.</p>
            </div>

            <div class="guide-box" style="background: rgba(0,0,0,0.4); border-radius: 24px; padding: 35px 30px; border: 1px solid rgba(255,255,255,0.05); text-align: left; box-shadow: 0 20px 40px rgba(0,0,0,0.5), inset 0 1px 0 rgba(255,255,255,0.02);">
                <h5 class="fw-bold text-white mb-4" style="font-size: 1.15rem; display: flex; align-items: center; gap: 10px;">
                    <i class="fa-solid fa-bolt text-warning"></i> Cara Memulai Obrolan:
                </h5>
                <div style="display: flex; align-items: flex-start; gap: 15px; margin-bottom: 20px;">
                    <div style="width: 35px; height: 35px; border-radius: 50%; background: rgba(239,68,68,0.15); color: #ef4444; display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 1rem; flex-shrink: 0; border: 1px solid rgba(239,68,68,0.3);">1</div>
                    <div style="color: #cbd5e1; font-size: 1rem; padding-top: 5px; line-height: 1.5;">Pilih salah satu <strong>Kontak Klien</strong> yang ada di daftar menu sebelah kiri.</div>
                </div>
                <div style="display: flex; align-items: flex-start; gap: 15px; margin-bottom: 20px;">
                    <div style="width: 35px; height: 35px; border-radius: 50%; background: rgba(239,68,68,0.15); color: #ef4444; display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 1rem; flex-shrink: 0; border: 1px solid rgba(239,68,68,0.3);">2</div>
                    <div style="color: #cbd5e1; font-size: 1rem; padding-top: 5px; line-height: 1.5;">Ketik pesan teks atau lampirkan media (gambar) di kolom bawah.</div>
                </div>
                <div style="display: flex; align-items: flex-start; gap: 15px;">
                    <div style="width: 35px; height: 35px; border-radius: 50%; background: rgba(239,68,68,0.15); color: #ef4444; display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 1rem; flex-shrink: 0; border: 1px solid rgba(239,68,68,0.3);">3</div>
                    <div style="color: #cbd5e1; font-size: 1rem; padding-top: 5px; line-height: 1.5;">Tekan <strong>Enter</strong> atau klik tombol Kirim. Riwayat obrolan akan tersimpan otomatis.</div>
                </div>
            </div>
        </div>
    </div>

    <div id="preview-container">
        <div style="position: relative; display: inline-block;">
            <img id="preview-img" src="">
            <button class="btn-close-preview" onclick="hapusGambar()"><i class="fa-solid fa-times"></i></button>
        </div>
    </div>

    <div class="chat-footer" id="footer-chat" style="display: none;">
        <input type="file" id="input-gambar" accept="image/*" style="display:none;" onchange="tampilkanPreview(this)">
        <button class="btn-attach me-3" title="Kirim Gambar" onclick="document.getElementById('input-gambar').click()">
            <i class="fa-solid fa-image"></i>
        </button>
        <input type="hidden" id="input-tujuan">
        <input type="text" id="input-pesan" placeholder="Ketik pesan balasan di sini..." autocomplete="off">
        <button class="btn-kirim ms-3" id="btn-send" onclick="kirimPesan()">
            <i class="fa-solid fa-paper-plane"></i>
        </button>
    </div>
</div>