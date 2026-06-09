const nodeCrypto = require('crypto');
if (!global.crypto) { global.crypto = nodeCrypto.webcrypto || nodeCrypto; }

const { default: makeWASocket, useMultiFileAuthState, DisconnectReason, Browsers, fetchLatestBaileysVersion } = require('@whiskeysockets/baileys');
const express = require('express');
const bodyParser = require('body-parser');
const cors = require('cors');
const fs = require('fs');
const https = require('https');
const pino = require('pino');
const QRCode = require('qrcode');

process.on('uncaughtException', (err) => { console.error('[CRITICAL] Error:', err.message); });
process.on('unhandledRejection', (reason) => { console.error('[CRITICAL] Rejection:', reason); });

const app = express();
app.use(cors());
app.use(bodyParser.json({ limit: '50mb' }));
app.use(bodyParser.urlencoded({ extended: true, limit: '50mb' }));

const sessions = new Map();
const stores = new Map(); 

function cleanSessionId(id) {
    if (!id) return '';
    return id.toString().replace(/^(sesi_|auth_info_|session-)/, '');
}

function formatTargetNumber(number) {
    if (!number) return '';
    let formatted = number.toString().replace(/(?!^\+)[^\d]/g, '');
    if (formatted.startsWith('+')) formatted = formatted.substring(1);
    if (formatted.startsWith('0')) formatted = '62' + formatted.substring(1);
    return formatted + '@s.whatsapp.net';
}

// 🔥 FITUR DEWA: SULAP SHORTCODE JADI TEKS DINAMIS (PEKA WAKTU)
function renderDynamicMessage(text, targetJid, store) {
    if (!text) return text;

    // 1. Kamus Khusus {sapaan} dengan Detektor Jam (WIB)
    text = text.replace(/\{sapaan\}/gi, () => {
        // Ambil waktu saat ini dengan patokan zona waktu Asia/Jakarta
        const now = new Date(new Date().toLocaleString("en-US", {timeZone: "Asia/Jakarta"}));
        const hour = now.getHours();
        
        let sapaanWaktu = [];
        
        if (hour >= 0 && hour < 11) {
            // Pagi hari (00:00 - 10:59)
            sapaanWaktu = ['Halo', 'Hai', 'Selamat Pagi', 'Pagi', 'Salam'];
        } else if (hour >= 11 && hour < 15) {
            // Siang hari (11:00 - 14:59)
            sapaanWaktu = ['Halo', 'Hai', 'Selamat Siang', 'Siang', 'Salam'];
        } else if (hour >= 15 && hour < 18) {
            // Sore hari (15:00 - 17:59)
            sapaanWaktu = ['Halo', 'Hai', 'Selamat Sore', 'Sore', 'Salam'];
        } else {
            // Malam hari (18:00 - 23:59)
            sapaanWaktu = ['Halo', 'Hai', 'Selamat Malam', 'Malam', 'Salam'];
        }
        
        // Acak sapaan sesuai waktu agar tetap natural & Anti-Spam
        return sapaanWaktu[Math.floor(Math.random() * sapaanWaktu.length)];
    });

    // 2. Deteksi Nama Asli {nama} dari Super Memory
    text = text.replace(/\{nama\}/gi, () => {
        let namaTarget = '';
        if (store && store.contacts && store.contacts[targetJid]) {
            const c = store.contacts[targetJid];
            namaTarget = c.name || c.notify || c.pushName || '';
        }
        return namaTarget ? namaTarget : 'Kak'; // Fallback otomatis jika nama tidak disave
    });

    // 3. Kamus Khusus {panggilan}
    const panggilanArr = ['Kak', 'Bos', 'Juragan', 'Bapak/Ibu', 'Agan'];
    text = text.replace(/\{panggilan\}/gi, () => panggilanArr[Math.floor(Math.random() * panggilanArr.length)]);

    // 4. Kamus Khusus {penutup}
    const penutupArr = ['Terima kasih.', 'Have a nice day!', 'Sukses selalu.', 'Sehat selalu.', 'Semoga harinya menyenangkan.'];
    text = text.replace(/\{penutup\}/gi, () => penutupArr[Math.floor(Math.random() * penutupArr.length)]);

    // 5. Spintax Biasa (Jaga-jaga kalau member masih pakai {Teks1|Teks2})
    text = text.replace(/\{([^{}]*)\}/g, function(match, content) {
        const options = content.split('|');
        return options[Math.floor(Math.random() * options.length)];
    });

    return text;
}

async function startSession(sessionId, res = null) {
    const sessionDir = `./sessions/auth_info_${sessionId}`;
    const storePath = `./sessions/store_${sessionId}.json`;
    const { state, saveCreds } = await useMultiFileAuthState(sessionDir);
    const { version } = await fetchLatestBaileysVersion();

    let myStore = { contacts: {} };
    if (fs.existsSync(storePath)) {
        try { myStore.contacts = JSON.parse(fs.readFileSync(storePath)); } catch(e){}
    }
    stores.set(sessionId, myStore);

    const storeInterval = setInterval(() => {
        try { fs.writeFileSync(storePath, JSON.stringify(myStore.contacts)); } catch(e){}
    }, 10000);

    let isResponded = false;

    const sock = makeWASocket({
        version,
        logger: pino({ level: 'silent' }), 
        printQRInTerminal: false,
        auth: state, 
        browser: ['Ubuntu', 'Chrome', '20.0.04'],
        syncFullHistory: false, 
        generateHighQualityLinkPreview: false,
        getMessage: async (key) => { return { conversation: 'MazzBot System' }; }
    });

    sock.ev.on('contacts.upsert', (contacts) => {
        for (const contact of contacts) {
            if(!myStore.contacts[contact.id]) myStore.contacts[contact.id] = contact;
            else Object.assign(myStore.contacts[contact.id], contact);
        }
    });
    
    sock.ev.on('contacts.update', (updates) => {
        for (const update of updates) {
            if (myStore.contacts[update.id]) {
                if(update.name) myStore.contacts[update.id].name = update.name;
                if(update.notify) myStore.contacts[update.id].notify = update.notify;
                if(update.pushName) myStore.contacts[update.id].pushName = update.pushName;
            } else {
                myStore.contacts[update.id] = update;
            }
        }
    });

    sock.ev.on('chats.upsert', (chats) => {
        for (const chat of chats) {
            if (chat.id && chat.id.endsWith('@s.whatsapp.net')) {
                if (!myStore.contacts[chat.id]) myStore.contacts[chat.id] = { id: chat.id };
                if (chat.name) myStore.contacts[chat.id].name = chat.name;
            }
        }
    });

    sock.ev.on('chats.update', (updates) => {
        for (const update of updates) {
            if (update.id && update.id.endsWith('@s.whatsapp.net')) {
                if (!myStore.contacts[update.id]) myStore.contacts[update.id] = { id: update.id };
                if (update.name) myStore.contacts[update.id].name = update.name;
            }
        }
    });

    sessions.set(sessionId, sock);

    sock.ev.on('connection.update', async (update) => {
        const { connection, lastDisconnect, qr } = update;

        if (qr && res && !isResponded) {
            isResponded = true;
            try {
                const qrBase64 = await QRCode.toDataURL(qr);
                res.json({ status: 'success', qr: qrBase64, message: 'Scan QR Code ini' });
            } catch (err) { res.status(500).json({ status: 'error', message: 'QR Error' }); }
        }

        if (connection === 'close') {
            clearInterval(storeInterval); 
            const shouldReconnect = lastDisconnect.error?.output?.statusCode !== DisconnectReason.loggedOut;
            if (shouldReconnect) {
                sessions.delete(sessionId);
                setTimeout(() => startSession(sessionId), 3000);
            } else {
                sessions.delete(sessionId);
                stores.delete(sessionId);
                if (fs.existsSync(sessionDir)) fs.rmSync(sessionDir, { recursive: true, force: true });
                if (fs.existsSync(storePath)) fs.unlinkSync(storePath);
            }
        } else if (connection === 'open') {
            console.log(`[BOT AKTIF] Sesi ${sessionId} Terhubung Sempurna & Siap Kirim.`);
            if (res && !isResponded) {
                isResponded = true;
                res.json({ status: 'connected', message: 'WhatsApp Ready' });
            }
        }
    });

    sock.ev.on('creds.update', saveCreds);

    sock.ev.on('messages.upsert', async ({ messages, type }) => {
        if (type !== 'notify') return;
        const msg = messages[0];
        if (!msg.message) return;

        let targetPhone = msg.key.remoteJid.split('@')[0];
        let textMessage = msg.message.conversation || msg.message.extendedTextMessage?.text || '';

        if (msg.pushName) {
            if (!myStore.contacts[msg.key.remoteJid]) {
                 myStore.contacts[msg.key.remoteJid] = { id: msg.key.remoteJid, name: msg.pushName };
            } else if (!myStore.contacts[msg.key.remoteJid].name) {
                 myStore.contacts[msg.key.remoteJid].name = msg.pushName;
            }
        }

        if (textMessage && !msg.key.fromMe) {
            const dataStr = JSON.stringify({ platform: 'wa', nomor_bot: sessionId, nomor_target: targetPhone, pesan: textMessage });
            const options = { hostname: '127.0.0.1', port: 443, path: '/webhook_chat.php', method: 'POST', headers: { 'Host': 'mazzbot.xyz', 'Content-Type': 'application/json', 'Content-Length': Buffer.byteLength(dataStr) }, rejectUnauthorized: false };
            const req = https.request(options);
            req.on('error', e => {}); req.write(dataStr); req.end();
        }
    });
}

app.post('/create-session', (req, res) => {
    const rawId = req.body.session_id || req.body.sender || req.body.device;
    const sessionId = cleanSessionId(rawId);
    if (sessions.has(sessionId)) return res.json({ status: 'connected' });
    startSession(sessionId, res);
});

app.post('/check-number', async (req, res) => {
    const rawId = req.body.session_id || req.body.sender || req.body.device;
    const sessionId = cleanSessionId(rawId);
    const targetNumber = req.body.number || req.body.target;
    
    const sock = sessions.get(sessionId);
    if (!sock) return res.json({ status: 'error', message: 'offline' });

    try {
        const jid = formatTargetNumber(targetNumber);
        const [result] = await sock.onWhatsApp(jid);
        if (result && result.exists) res.json({ status: 'success', registered: true, jid: result.jid });
        else res.json({ status: 'success', registered: false });
    } catch (err) { res.json({ status: 'error', message: err.message, registered: false }); }
});

app.post('/get-contacts', async (req, res) => {
    const rawId = req.body.session_id || req.body.sender;
    const sessionId = cleanSessionId(rawId);
    const myStore = stores.get(sessionId);

    if (!myStore) return res.json({ status: 'error', message: 'Sesi tidak ditemukan atau mesin sedang dimuat ulang.' });

    const contacts = Object.values(myStore.contacts).filter(c => c.id && c.id.endsWith('@s.whatsapp.net'));
    
    let formatContacts = contacts.map(c => {
        return {
            name: c.name || c.notify || c.pushName || 'Unknown Contact',
            number: c.id.split('@')[0]
        }
    });

    res.json({ status: 'success', total: formatContacts.length, data: formatContacts });
});

const sendMessageHandler = async (req, res) => {
    const rawId = req.body.session_id || req.body.sender || req.body.device || req.body.nomor_bot;
    const sessionId = cleanSessionId(rawId);
    const targetNumber = req.body.number || req.body.target || req.body.nomor || req.body.to;
    const msgText = req.body.message || req.body.pesan || req.body.text;
    const mediaUrl = req.body.media; 

    const sock = sessions.get(sessionId);
    if (!sock) {
        return res.status(400).json({ status: 'error', message: 'Sesi Offline/Timeout' });
    }

    let waitTime = 0;
    while ((!sock.user || !sock.ws.isOpen) && waitTime < 35000) { 
        await new Promise(resolve => setTimeout(resolve, 1000));
        waitTime += 1000;
    }

    if (!sock.user || !sock.ws.isOpen) {
        return res.status(400).json({ status: 'error', message: 'Mesin WA sedang reconnecting.' });
    }

    try {
        const finalJid = formatTargetNumber(targetNumber);
        const myStore = stores.get(sessionId);

        await sock.presenceSubscribe(finalJid).catch(()=>{});
        await sock.sendPresenceUpdate('composing', finalJid).catch(()=>{});
        await new Promise(resolve => setTimeout(resolve, 1500));
        await sock.sendPresenceUpdate('paused', finalJid).catch(()=>{});

        // 🔥 Eksekusi Teks Ajaib
        const processedMsg = renderDynamicMessage(msgText, finalJid, myStore);
        
        let payload = (mediaUrl && mediaUrl !== '') ? { image: { url: mediaUrl }, caption: processedMsg } : { text: processedMsg };

        await sock.sendMessage(finalJid, payload);
        console.log(`[CCTV] ✅ SUKSES Kirim ke: ${targetNumber} | Sapaan Akurat`);
        res.json({ status: 'success', message: 'Terkirim' });

    } catch (error) {
        console.log(`[CCTV] ❌ GAGAL Kirim ke ${targetNumber} | Error: ${error.message}`);
        res.status(500).json({ status: 'error', message: error.message });
    }
};

app.post('/send-message', sendMessageHandler);
app.post('/send', sendMessageHandler);

app.post('/delete', async (req, res) => {
    const rawId = req.body.session_id || req.body.sender || req.body.device;
    const sessionId = cleanSessionId(rawId);
    const storePath = `./sessions/store_${sessionId}.json`;
    const sock = sessions.get(sessionId);
    if (sock) { try { await sock.logout(); } catch(e){} sessions.delete(sessionId); stores.delete(sessionId); }
    const sessionDir = `./sessions/auth_info_${sessionId}`;
    if (fs.existsSync(sessionDir)) fs.rmSync(sessionDir, { recursive: true, force: true });
    if (fs.existsSync(storePath)) fs.unlinkSync(storePath);
    res.json({ status: 'success', message: `Sesi dihapus` });
});

app.listen(3000, () => {
    console.log('🚀 MAZZBOT FINAL STABLE: READY PORT 3000');
    if (!fs.existsSync('./sessions')) fs.mkdirSync('./sessions');
    fs.readdirSync('./sessions').forEach(dir => {
        if (dir.startsWith('auth_info_')) {
            startSession(dir.replace('auth_info_', ''));
        }
    });
});
