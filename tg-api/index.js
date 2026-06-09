const { TelegramClient, Api } = require("telegram");
const { StringSession } = require("telegram/sessions");
const { NewMessage } = require("telegram/events"); 
const { CustomFile } = require("telegram/client/uploads"); 
const express = require('express');
const bodyParser = require('body-parser');
const cors = require('cors');
const fs = require('fs');
const https = require('https'); 

const app = express();
app.use(cors());
app.use(bodyParser.json());

const apiId = 24320158; 
const apiHash = "a5c079ec20bd770d4c7a10ded441524f";

const sessions = {};
const loginAttempts = {}; 

async function startClient(phone, sessionString) {
    try {
        const client = new TelegramClient(new StringSession(sessionString), apiId, apiHash, { 
            connectionRetries: 5,
            useWSS: true 
        });
        await client.connect();
        sessions[phone] = client;
        
        // =====================================================================
        // LOGIKA WEBHOOK TELEGRAM SULTAN
        // =====================================================================
        client.addEventHandler(async (event) => {
            const msg = event.message;
            if (!event.isPrivate || msg.out) return;
            
            let senderId = msg.senderId ? msg.senderId.toString() : '';
            if (!senderId && msg.peerId && msg.peerId.userId) {
                senderId = msg.peerId.userId.toString();
            }
            if (!senderId) return;

            let senderName = senderId; 
            try {
                const sender = await msg.getSender();
                if (sender) {
                    if (sender.firstName) {
                        senderName = sender.firstName + (sender.lastName ? ' ' + sender.lastName : '');
                    } else if (sender.username) {
                        senderName = '@' + sender.username;
                    }
                }
            } catch (err) {}

            let textMessage = msg.text || '';
            let mediaPath = '';
            let ppUrl = `https://ui-avatars.com/api/?name=${encodeURIComponent(senderName)}&background=random&color=fff`;

            if (msg.media) {
                try {
                    // [UPGRADE] Mencegah Crash akibat Out of Memory (OOM)
                    let fileSize = 0;
                    if (msg.document) fileSize = Number(msg.document.size || 0);
                    
                    const MAX_SIZE = 15 * 1024 * 1024; // Batas maksimal 15MB
                    
                    if (fileSize > MAX_SIZE) {
                        console.log(`\n[SKIP] Ukuran media dari ${senderName} terlalu besar (${(fileSize / 1024 / 1024).toFixed(2)} MB), melewati proses download agar tidak loop/crash.`);
                        textMessage = '[Media Terlalu Besar - Tidak Diunduh]';
                    } else {
                        // Jika aman, lanjutkan proses unduh
                        const buffer = await client.downloadMedia(msg, { workers: 1 });
                        if (buffer) {
                            const fileName = `in_${Date.now()}_${Math.floor(Math.random() * 1000)}.jpg`;
                            const saveDir = `../uploads/chat/`;
                            if (!fs.existsSync(saveDir)) { fs.mkdirSync(saveDir, { recursive: true }); }
                            fs.writeFileSync(saveDir + fileName, buffer);
                            mediaPath = `../uploads/chat/${fileName}`;
                            textMessage = msg.message || '[Kirim Media]';
                        }
                    }
                } catch (e) {
                    // [UPGRADE] Menangkap error jaringan saat download agar node.js tidak mati
                    console.error("[ERROR CCTV] Gagal download media:", e.message);
                }
            }

            if (!textMessage && !mediaPath) return;

            console.log(`\n[+] [TG CCTV] Pesan Masuk dari ${senderName} (${senderId}): ${textMessage}`);

            const dataStr = JSON.stringify({
                platform: 'tg', nomor_bot: phone, nomor_target: senderId, nama_target: senderName, pesan: textMessage, media: mediaPath, pp_url: ppUrl
            });

            const options = {
                hostname: '127.0.0.1', port: 443, path: '/webhook_chat.php', method: 'POST',
                headers: { 'Host': 'mazzbot.xyz', 'Content-Type': 'application/json', 'Content-Length': Buffer.byteLength(dataStr) },
                rejectUnauthorized: false
            };

            const req = https.request(options, (res) => {
                res.on('data', () => {}); res.on('end', () => {});
            });
            // [UPGRADE] Logging error jika webhook gagal (opsional tapi bagus untuk monitoring)
            req.on('error', (e) => {
                console.error("[ERROR WEBHOOK] Gagal mengirim data ke Mazzbot:", e.message);
            });
            req.write(dataStr);
            req.end();

        }, new NewMessage({ incoming: true }));
        console.log(`[INFO] Sesi Userbot ${phone} Berhasil Dimuat & Siap Menerima Chat.`);
    } catch (e) { console.log(`[ERROR] Gagal muat sesi ${phone}: ` + e.message); }
}

app.post('/login-request', async (req, res) => {
    const { phone } = req.body;
    const client = new TelegramClient(new StringSession(""), apiId, apiHash, { connectionRetries: 5, useWSS: true });
    loginAttempts[phone] = client;
    try {
        await client.connect();
        const sendCode = await client.sendCode({ apiId: apiId, apiHash: apiHash }, phone);
        res.json({ status: 'success', phone_code_hash: sendCode.phoneCodeHash });
    } catch (error) { res.json({ status: 'error', message: error.message }); }
});

app.post('/login-verify', async (req, res) => {
    const { phone, otp, phone_code_hash } = req.body;
    const client = loginAttempts[phone];
    if (!client) return res.json({ status: 'error', message: 'Sesi login kadaluarsa, silakan ulangi.' });

    try {
        await client.invoke(new Api.auth.SignIn({ phoneNumber: phone, phoneCodeHash: phone_code_hash, phoneCode: otp }));
        const sessionStr = client.session.save();
        const phone_clean = phone.replace('+', '');
        if (!fs.existsSync('./sessions')) fs.mkdirSync('./sessions');
        fs.writeFileSync(`./sessions/sesi_${phone_clean}.txt`, sessionStr);
        sessions[phone_clean] = client;
        delete loginAttempts[phone];
        await startClient(phone_clean, sessionStr);
        res.json({ status: 'success', session: sessionStr });
    } catch (error) {
        delete loginAttempts[phone];
        res.json({ status: 'error', message: error.message });
    }
});

// =====================================================================
// ENDPOINT SEND DENGAN LOGIKA ANTI-LIMIT & AUTO RETRY
// =====================================================================
app.post('/send', async (req, res) => {
    const { session_id, number, message, image_path } = req.body;
    const phone = session_id.replace('sesi_', '');
    const client = sessions[phone];
    if (!client) return res.json({ status: 'error', message: 'Bot Telegram tidak ditemukan atau tidak aktif.' });
    
    // Pindahkan targetId ke luar try agar terbaca saat catch error utama
    let targetId = number.toString().trim().replace(/["'\\]/g, ""); 
    
    try {
        if (!client.connected) await client.connect();
        let topicId = null;

        targetId = targetId.replace(/^https?:\/\//i, '').replace(/^www\./i, '');
        if (targetId.startsWith('t.me/')) {
            let parts = targetId.split('t.me/')[1].split('/');
            targetId = '@' + parts[0]; 
            if (parts.length > 1 && parts[1]) { topicId = parseInt(parts[1].replace(/\D/g, '')); }
        } else if (targetId.includes('/')) {
            let parts = targetId.split('/');
            targetId = parts[0];
            if (!targetId.startsWith('@') && /[a-zA-Z]/.test(targetId)) targetId = '@' + targetId;
            if (parts.length > 1 && parts[1]) { topicId = parseInt(parts[1].replace(/\D/g, '')); }
        } else {
            if (!targetId.startsWith('@') && /[a-zA-Z]/.test(targetId)) targetId = '@' + targetId;
        }

        const sendOptions = { message: message };
        if (image_path && image_path.trim() !== '') {
            try { 
                if (fs.existsSync(image_path)) {
                    sendOptions.file = new CustomFile("media.jpg", fs.statSync(image_path).size, image_path); 
                } else if (image_path.startsWith('http')) {
                    sendOptions.file = image_path;
                }
            } catch (fileErr) {}
        }
        if (topicId) sendOptions.replyTo = topicId;

        // =========================================================================
        // [FIX 403 CHAT_WRITE_FORBIDDEN] AUTO GET ENTITY & JOIN GRUP PUBLIK
        // =========================================================================
        let finalTarget = targetId;
        try {
            // Pancing API untuk mengenali Entity target terlebih dahulu
            finalTarget = await client.getEntity(targetId);
            
            // Khusus grup/channel publik (yang pakai @), paksa Join API agar tidak ditolak saat upload media
            if (typeof targetId === 'string' && targetId.startsWith('@')) {
                await client.invoke(new Api.channels.JoinChannel({ channel: targetId }));
            }
        } catch (entityError) {
            // Abaikan jika error (misal target berupa nomor HP pribadi atau ID Private)
        }

        // =========================================================================
        // UPGRADE SISTEM: AUTO-RETRY JIKA KENA LIMIT & PERBESAR TIMEOUT UPLOAD MEDIA
        // =========================================================================
        const sleep = (ms) => new Promise(resolve => setTimeout(resolve, ms));
        let attempt = 0;
        const maxAttempts = 3;
        let success = false;

        while (attempt < maxAttempts && !success) {
            try {
                // Timeout dinaikkan jadi 60 detik untuk memberi waktu upload media selesai
                let isTimeout = false;
                const timeoutLimit = new Promise((_, reject) => setTimeout(() => {
                    isTimeout = true;
                    reject(new Error("Timeout: Proses upload media terlalu lama atau koneksi lemot (> 60 detik)"));
                }, 60000));

                // Gunakan finalTarget (Entity resmi), bukan targetId (String mentah)
                const sendTask = client.sendMessage(finalTarget, sendOptions);
                await Promise.race([ sendTask, timeoutLimit ]);
                
                success = true; // Eksekusi lolos

            } catch (err) {
                // Tangkap jika kena limit (FloodWait) dari Telegram
                if (err.errorMessage && err.errorMessage.includes('FLOOD_WAIT')) {
                    const waitTime = err.seconds || 30;
                    console.log(`\n[⚠️ FLOOD WAIT] Telegram membatasi kecepatan! Menunggu otomatis ${waitTime} detik...`);
                    
                    // Sistem akan diam/jeda sesuai permintaan Telegram + 2 detik buffer, lalu ngulang otomatis
                    await sleep((waitTime + 2) * 1000);
                    attempt++;
                } else {
                    // Kalau error lain (bukan limit), langsung lempar agar dianggap gagal
                    throw err;
                }
            }
        }

        if (!success) {
            throw new Error("Gagal mengirim pesan! Akun Anda terkena limit Telegram terlalu parah (Terus-terusan FloodWait).");
        }

        return res.json({ status: 'success' });
        
    } catch (e) { 
        console.error(`[GAGAL KIRIM] Target: ${targetId} | Alasan:`, e.message);
        // Mengembalikan status 'error' ke MazzBot PHP
        return res.json({ status: 'error', message: e.message }); 
    }
});
// =====================================================================

app.post('/check', async (req, res) => { 
    const { session_id, number } = req.body;
    const phone = session_id.replace('sesi_', '');
    const client = sessions[phone];
    if (!client) return res.json({ status: 'error', message: 'Sesi bot TG tidak ditemukan.', registered: false });
    
    try {
        let targetAsli = number.toString().replace(/[^0-9]/g, '');
        if (targetAsli.startsWith('0')) targetAsli = '62' + targetAsli.substring(1);
        const result = await client.invoke(new Api.contacts.ImportContacts({
            contacts: [new Api.InputPhoneContact({ clientId: BigInt(Math.floor(Math.random() * 1000000)), phone: '+' + targetAsli, firstName: "MazzBot", lastName: "Cek" })]
        }));
        if (result.users && result.users.length > 0) res.json({ status: 'success', registered: true });
        else res.json({ status: 'success', registered: false });
    } catch (e) { res.json({ status: 'success', registered: false }); }
});


// =====================================================================
// FITUR: API SCRAPER BATCH & MEMORY (CEPAT, ANTI BLANK, ANTI DUPLIKAT)
// =====================================================================
const groupScrapeCache = {}; 

app.post('/api/scrape-group', async (req, res) => {
    const { url } = req.body;
    const activeSessions = Object.keys(sessions);
    if (activeSessions.length === 0) return res.status(400).json({ status: 'error', message: 'Tidak ada bot TG aktif.' });
    
    const client = sessions[activeSessions[0]];
    const { Api } = require("telegram");

    try {
        let targetEntity;
        if (url.includes('+') || url.includes('joinchat')) {
            let hash = url.includes('+') ? url.split('+')[1] : url.split('joinchat/')[1];
            hash = hash.split('/')[0].split('?')[0]; 
            console.log(`[+] Mendeteksi link private, mencoba JOIN...`);
            try {
                let result = await client.invoke(new Api.messages.ImportChatInvite({ hash: hash }));
                targetEntity = result.chats[0].id;
            } catch (err) {
                if (err.message.includes('USER_ALREADY_PARTICIPANT')) {
                    let check = await client.invoke(new Api.messages.CheckChatInvite({ hash: hash }));
                    targetEntity = check.chat.id;
                } else throw new Error("Gagal join grup private: " + err.message);
            }
        } else {
            let targetId = url.replace(/^https?:\/\//i, '').replace(/^www\./i, '');
            if (targetId.startsWith('t.me/')) targetId = '@' + targetId.split('t.me/')[1].split('/')[0];
            else if (!targetId.startsWith('@')) targetId = '@' + targetId;
            targetEntity = targetId;

            console.log(`[+] Mendeteksi link publik ${targetEntity}, mencoba JOIN...`);
            try { await client.invoke(new Api.channels.JoinChannel({ channel: targetEntity })); } 
            catch (err) {}
        }

        const cacheKey = targetEntity.toString();
        if (!groupScrapeCache[cacheKey]) {
            groupScrapeCache[cacheKey] = { offset: 0, savedIds: new Set() };
        }
        let cache = groupScrapeCache[cacheKey];

        console.log(`[+] Mulai mengekstrak dari offset: ${cache.offset}...`);

        let isLockedByAdmin = false;
        let scrapedData = [];
        const limitPerBatch = 500; 

        try {
            const participants = await client.getParticipants(targetEntity, { 
                limit: limitPerBatch,
                offset: cache.offset 
            });

            for (let user of participants) {
                let uid = user.id.toString();
                if (!cache.savedIds.has(uid)) {
                    cache.savedIds.add(uid);
                    if (user.username) scrapedData.push({ nomor: '@' + user.username, status: 'Username Valid' });
                    else if (user.phone) scrapedData.push({ nomor: '+' + user.phone, status: 'Phone Valid' });
                    else scrapedData.push({ nomor: uid, status: 'User ID Valid' });
                }
            }

            cache.offset += participants.length;

            if (participants.length === 0 && cache.offset > 0) {
                return res.json({ status: 'success', data: [], message: 'habis' });
            }

        } catch(e) {
            if(e.message.includes('CHANNEL_PRIVATE') || e.message.includes('CHAT_ADMIN_REQUIRED')) {
                isLockedByAdmin = true;
            }
        }

        if (isLockedByAdmin && cache.offset === 0) {
            throw new Error("CHANNEL_PRIVATE");
        }

        console.log(`[+] Batch Selesai! Dapat ${scrapedData.length} data baru.`);
        res.json({ status: 'success', data: scrapedData });

    } catch (e) {
        let errorMsg = e.message;
        if(errorMsg.includes('CHANNEL_PRIVATE') || errorMsg.includes('CHAT_ADMIN_REQUIRED')) {
            errorMsg = "Grup digembok oleh Admin (Hide Members) atau berupa Saluran (Channel). Tidak bisa disedot secara penuh.";
        }
        res.status(500).json({ status: 'error', message: errorMsg });
    }
});

app.listen(3001, () => {
    console.log('🚀 Mesin TG Aktif di Port 3001 (Sistem Batch & Cache Memory)');
    if (fs.existsSync('./sessions')) {
        fs.readdirSync('./sessions').forEach(file => {
            if (file.endsWith('.txt')) {
                const phone = file.replace('sesi_', '').replace('.txt', '');
                if (/^\d+$/.test(phone)) startClient(phone, fs.readFileSync(`./sessions/${file}`, 'utf-8'));
            }
        });
    }
});