import os
import re
import time
import asyncio
import json
import random
import urllib.request
from datetime import datetime
from fastapi import FastAPI, BackgroundTasks, Request
from fastapi.middleware.cors import CORSMiddleware
from telethon import TelegramClient
from telethon.sessions import StringSession
from telethon.tl.functions.channels import JoinChannelRequest, LeaveChannelRequest
from telethon.tl.functions.messages import ImportChatInviteRequest

app = FastAPI()
app.add_middleware(CORSMiddleware, allow_origins=["*"], allow_methods=["*"], allow_headers=["*"])

API_ID = 24320158
API_HASH = "a5c079ec20bd770d4c7a10ded441524f"
login_states = {}

def add_log(msg: str):
    time_str = datetime.now().strftime("%H:%M:%S")
    log_msg = f"[{time_str}] {msg}"
    print(log_msg)
    with open("bot_log.txt", "a", encoding="utf-8") as f:
        f.write(log_msg + "\n")

def send_tg_msg(token, chat_id, text):
    if not token or not chat_id: return
    try:
        url = f"https://api.telegram.org/bot{token}/sendMessage"
        data = {"chat_id": chat_id, "text": text, "parse_mode": "HTML"}
        req = urllib.request.Request(url, data=json.dumps(data).encode(), headers={"Content-Type": "application/json"})
        urllib.request.urlopen(req, timeout=5)
    except:
        pass

# ==========================================
# ENDPOINT: LOGIN & GET GROUPS
# ==========================================
@app.post("/botapi/api/sendcode")
async def send_code(request: Request):
    data = await request.json()
    phone = data.get("phone")
    client = TelegramClient(StringSession(""), API_ID, API_HASH)
    await client.connect()
    try:
        result = await client.send_code_request(phone)
        login_states[phone] = {"client": client, "phone_code_hash": result.phone_code_hash}
        return {"success": True, "message": "OTP berhasil dikirim"}
    except Exception as e:
        return {"success": False, "error": str(e)}

@app.post("/botapi/api/verifycode")
async def verify_code(request: Request):
    data = await request.json()
    phone = data.get("phone")
    code = data.get("code")
    state = login_states.get(phone)
    if not state: return {"success": False, "error": "Sesi kadaluarsa"}
    client = state["client"]
    try:
        await client.sign_in(phone=phone, code=code, phone_code_hash=state["phone_code_hash"])
        session_string = client.session.save()
        await client.disconnect()
        del login_states[phone]
        return {"success": True, "session": session_string}
    except Exception as e:
        return {"success": False, "error": str(e)}

@app.post("/botapi/api/get_groups")
async def get_groups(request: Request):
    data = await request.json()
    sessions = data.get("sessions", [])
    if not sessions: return {"success": False, "error": "Tidak ada sesi."}
    
    all_groups = {}
    for sess in sessions:
        try:
            client = TelegramClient(StringSession(sess), API_ID, API_HASH)
            await client.connect()
            dialogs = await client.get_dialogs()
            for d in dialogs:
                if d.is_group: all_groups[str(d.id)] = d.title
            await client.disconnect()
        except Exception as e:
            add_log(f"Gagal mengambil grup: {str(e)}")
            
    group_list = [{"id": k, "name": v} for k, v in all_groups.items()]
    return {"success": True, "groups": group_list}

# ==========================================
# ENDPOINT: BROADCAST SUPER (AUTO-FALLBACK)
# ==========================================
async def bg_broadcast_joined(sessions: list, message: str, media_url: str, target_ids: list, bot_token: str, chat_id: str):
    total_bot = len(sessions)
    send_tg_msg(bot_token, chat_id, f"⚙️ <b>PROSES BROADCAST SUPER DIMULAI</b>\nMenyiapkan {total_bot} akun Userbot dengan fitur Auto-Fallback untuk {len(target_ids)} grup...")
    
    clients = []
    for sess in sessions:
        c = TelegramClient(StringSession(sess), API_ID, API_HASH)
        await c.connect()
        clients.append(c)

    if not clients: return

    # Download Media ke Lokal
    local_media = None
    if media_url and media_url.startswith("http"):
        try:
            req = urllib.request.Request(media_url, headers={'User-Agent': 'Mozilla/5.0'})
            with urllib.request.urlopen(req, timeout=10) as response:
                local_media = f"temp_{chat_id}_{int(time.time())}.jpg"
                with open(local_media, 'wb') as out_file: out_file.write(response.read())
        except Exception as e:
            add_log(f"Gagal download gambar eksternal: {e}")

    berhasil, gagal, log_report = 0, 0, ""

    for idx, group_id in enumerate(target_ids):
        bot_aktif = clients[idx % total_bot]
        bot_num = (idx % total_bot) + 1
        pesan_final = message + f"\n\n<a href='https://t.me/'>&#8203;</a><i>[Ref: {random.randint(10000, 99999)}]</i>"

        try:
            # Cast ke int jika berupa angka, biarkan string jika username
            entity = int(group_id) if str(group_id).lstrip('-').isdigit() else str(group_id)
            
            # COBA KIRIM NORMAL (GAMBAR + TEKS)
            if local_media and os.path.exists(local_media):
                await bot_aktif.send_message(entity, pesan_final, file=local_media, parse_mode='HTML')
            else:
                await bot_aktif.send_message(entity, pesan_final, parse_mode='HTML')
            
            berhasil += 1
            log_report += f"✅ [Bot {bot_num}] Sukses ke ID {group_id}\n"
            await asyncio.sleep(random.randint(15, 30))
            
        except Exception as e:
            error_msg = str(e).lower()
            
            # FITUR 1: AUTO-FALLBACK LOLOSKAN TEKS JIKA GAMBAR DIBLOKIR
            if "media" in error_msg or "photo" in error_msg or "restricted" in error_msg:
                try:
                    await bot_aktif.send_message(entity, pesan_final, parse_mode='HTML')
                    berhasil += 1
                    log_report += f"✅ [Bot {bot_num}] Lolos Teks (Gambar diblokir)\n"
                    await asyncio.sleep(random.randint(15, 30))
                except Exception:
                    gagal += 1
                    log_report += f"❌ [Bot {bot_num}] Gagal mutlak: Chat diblokir\n"

            # FITUR 2: AUTO-BYPASS GRUP FORUM KE TOPIK GENERAL (ID 1)
            elif "topic" in error_msg or "forum" in error_msg:
                try:
                    if local_media and os.path.exists(local_media):
                        await bot_aktif.send_message(entity, pesan_final, file=local_media, parse_mode='HTML', reply_to=1)
                    else:
                        await bot_aktif.send_message(entity, pesan_final, parse_mode='HTML', reply_to=1)
                    berhasil += 1
                    log_report += f"✅ [Bot {bot_num}] Sukses Tembus Forum General\n"
                    await asyncio.sleep(random.randint(15, 30))
                except Exception:
                    gagal += 1
                    log_report += f"❌ [Bot {bot_num}] Forum terkunci penuh\n"

            # FITUR 3: AUTO-JOIN JIKA BOT BELUM GABUNG DI GRUP TERSEBUT
            elif "could not find the input" in error_msg or "not a valid" in error_msg or "channel invalid" in error_msg:
                try:
                    log_report += f"🔄 [Bot {bot_num}] Mencoba Auto-Join...\n"
                    await bot_aktif(JoinChannelRequest(entity))
                    await asyncio.sleep(5) 
                    
                    if local_media and os.path.exists(local_media):
                        await bot_aktif.send_message(entity, pesan_final, file=local_media, parse_mode='HTML')
                    else:
                        await bot_aktif.send_message(entity, pesan_final, parse_mode='HTML')
                    
                    berhasil += 1
                    log_report += f"✅ [Bot {bot_num}] Sukses (Auto-Join & Kirim)\n"
                    await asyncio.sleep(random.randint(15, 30))
                except Exception:
                    gagal += 1
                    log_report += f"❌ [Bot {bot_num}] Gagal Join (Grup Privat/Akses ditolak)\n"

            # FITUR 4: AUTO-LEAVE KELUAR GRUP OTOMATIS JIKA AKUN DI-BANNED
            elif "banned" in error_msg or "kicked" in error_msg:
                try:
                    await bot_aktif(LeaveChannelRequest(entity))
                    log_report += f"🚮 [Bot {bot_num}] Banned! Auto-Keluar grup.\n"
                except Exception:
                    log_report += f"❌ [Bot {bot_num}] Banned permanen di grup ini.\n"
                gagal += 1

            # PENANGANAN ERROR LIMIT FLOOD
            else:
                gagal += 1
                if "flood_wait" in error_msg:
                    wait_time = int(re.search(r'\d+', error_msg).group())
                    log_report += f"⏳ [Bot {bot_num}] Limit Flood! Jeda {wait_time}s\n"
                    await asyncio.sleep(wait_time + 5)
                else:
                    log_report += f"❌ [Bot {bot_num}] Gagal: {error_msg[:20]}\n"

        if (idx + 1) % 5 == 0:
            send_tg_msg(bot_token, chat_id, f"📊 <b>UPDATE ({idx+1}/{len(target_ids)})</b>\n\n{log_report}")
            log_report = "" 

    if log_report: send_tg_msg(bot_token, chat_id, f"📊 <b>LOG AKHIR:</b>\n\n{log_report}")
    send_tg_msg(bot_token, chat_id, f"🎉 <b>SELESAI!</b>\n✅ Sukses: {berhasil} | ❌ Gagal: {gagal}")

    if local_media and os.path.exists(local_media): os.remove(local_media)
    for c in clients: await c.disconnect()

@app.post("/botapi/api/broadcast")
async def api_broadcast(request: Request, bg_tasks: BackgroundTasks):
    data = await request.json()
    bg_tasks.add_task(bg_broadcast_joined, data.get("sessions"), data.get("message"), data.get("media_url"), data.get("target_ids"), data.get("bot_token"), data.get("chat_id"))
    return {"success": True}

# ==========================================
# ENDPOINT: SCRAPE & AUTOJOIN BAWAAN
# ==========================================
async def bg_scrape(session: str, target_group: str, limit: int):
    clean_target = target_group.strip().replace("https://t.me/", "").replace("https://telegram.me/", "").replace("@", "")
    add_log(f"Memulai scrape dari: {clean_target}")
    client = TelegramClient(StringSession(session), API_ID, API_HASH)
    await client.connect()
    try:
        if clean_target.startswith("+") or clean_target.startswith("joinchat/"):
            hash_code = clean_target.replace("joinchat/", "").replace("+", "")
            await client(ImportChatInviteRequest(hash_code))
        else:
            await client(JoinChannelRequest(clean_target))
            
        links = set()
        async for msg in client.iter_messages(clean_target, limit=limit):
            if msg.message:
                urls = re.findall(r'https?://(?:t\.me|telegram\.me)/([a-zA-Z0-9_+]+)', msg.message)
                for target in urls:
                    links.add(f"https://t.me/{target}" if target.startswith('+') or target.startswith('joinchat') else f"@{target}")
        
        with open("scraped_links.txt", "w", encoding="utf-8") as f:
            f.write("\n".join(links))
        add_log(f"✅ SUKSES! Berhasil mengekstrak {len(links)} link unik.")
    except Exception as e:
        add_log(f"❌ ERROR Scraping: {str(e)}")
    finally:
        await client.disconnect()

@app.post("/botapi/api/scrape")
async def api_scrape(request: Request, bg_tasks: BackgroundTasks):
    data = await request.json()
    bg_tasks.add_task(bg_scrape, data.get("session"), data.get("targetGroup"), int(data.get("limit", 5000)))
    return {"success": True, "message": "Scraping dilempar ke background"}

async def bg_autojoin(session: str):
    if not os.path.exists("scraped_links.txt"):
        add_log("❌ File scraped_links.txt tidak ditemukan.")
        return
    with open("scraped_links.txt", "r", encoding="utf-8") as f:
        links = [line.strip() for line in f if line.strip()]

    add_log(f"Memulai Auto-Join untuk total {len(links)} grup...")
    client = TelegramClient(StringSession(session), API_ID, API_HASH)
    await client.connect()
    try:
        for link in links:
            try:
                if "joinchat/" in link or "+" in link or link.startswith("https://"):
                    hash_code = re.sub(r'https?://(t\.me|telegram\.me)/(joinchat/|\+)', '', link).split('?')[0]
                    await client(ImportChatInviteRequest(hash_code))
                else:
                    username = link.replace("@", "").strip()
                    await client(JoinChannelRequest(username))
                import random
                await asyncio.sleep(random.randint(5, 15))
            except Exception as e:
                if "FLOOD_WAIT" in str(e):
                    wait_time = int(re.search(r'\d+', str(e)).group())
                    await asyncio.sleep(wait_time + 5)
        add_log("🎉 SEMUA PROSES AUTO-JOIN SELESAI!")
    finally:
        await client.disconnect()

@app.post("/botapi/api/autojoin")
async def api_autojoin(request: Request, bg_tasks: BackgroundTasks):
    data = await request.json()
    bg_tasks.add_task(bg_autojoin, data.get("session"))
    return {"success": True, "message": "Auto-join dilempar ke background"}