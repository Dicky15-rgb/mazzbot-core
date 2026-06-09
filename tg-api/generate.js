const { TelegramClient } = require("telegram");
const { StringSession } = require("telegram/sessions");
const input = require("input"); 

const apiId = 24320158;
const apiHash = "a5c079ec20bd770d4c7a10ded441524f";
const stringSession = new StringSession("");

(async () => {
    console.log("Memulai proses login Telegram...");
    const client = new TelegramClient(stringSession, apiId, apiHash, {
        connectionRetries: 5,
    });

    await client.start({
        phoneNumber: async () => await input.text("Masukkan Nomor HP Telegram (contoh: +62812...): "),
        password: async () => await input.text("Masukkan Password 2FA (jika tidak ada, langsung tekan Enter): "),
        phoneCode: async () => await input.text("Masukkan Kode OTP dari Telegram: "),
        onError: (err) => console.log(err),
    });

    console.log("\n✅ Berhasil terhubung!");
    console.log("⬇️ COPY STRING SESSION DI BAWAH INI (SIMPAN BAIK-BAIK) ⬇️\n");
    console.log(client.session.save()); 
    console.log("\n⬆️ Masukkan string di atas ke file scraper.js dan autojoin.js ⬆️");
    
    process.exit(0);
})();
