const { TelegramClient } = require("telegram");
const { StringSession } = require("telegram/sessions");
const input = require("input");
const fs = require('fs');

// =========================================================
// MINTA TOLONG ABANG ISI KUNCI API DARI MY.TELEGRAM.ORG 
// =========================================================
const apiId = 24320158; // GANTI JADI ANGKA API ID ABANG (Tanpa tanda kutip)
const apiHash = "a5c079ec20bd770d4c7a10ded441524f"; // GANTI JADI API HASH ABANG (Pakai tanda kutip)

(async () => {
    console.log("\n=== SETUP LOGIN TELEGRAM USERBOT ===");
    const stringSession = new StringSession("");
    const client = new TelegramClient(stringSession, apiId, apiHash, { connectionRetries: 5 });

    await client.start({
        phoneNumber: async () => await input.text("Masukkan Nomor HP (cth: 62812...): +"),
        password: async () => await input.text("Masukkan Password 2FA (Enter jika tidak pakai): "),
        phoneCode: async () => await input.text("Masukkan Kode OTP dari pesan Telegram: "),
        onError: (err) => console.log(err),
    });

    console.log("\n[+] BERHASIL LOGIN KE TELEGRAM!");
    const sessionStr = client.session.save();
    
    const phone = await input.text("Ketik ulang nomor HP untuk nama file (cth: 62812...): ");

    if (!fs.existsSync('./sessions')) fs.mkdirSync('./sessions');
    fs.writeFileSync(`./sessions/sesi_${phone}.txt`, sessionStr);

    console.log(`\n[+] FILE SESI BERHASIL DISIMPAN DI: ./sessions/sesi_${phone}.txt`);
    console.log("Mantap Bang! Silakan lanjut ke langkah berikutnya.");
    process.exit(0);
})();