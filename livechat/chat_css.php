<style>
    /* =======================================================
       VIP ANIMATIONS & PREMIUM ELEMENTS
       ======================================================= */
    @keyframes portalLoad { 
        0% { opacity: 0; transform: translateY(30px) scale(0.98); filter: blur(10px); } 
        100% { opacity: 1; transform: translateY(0) scale(1); filter: blur(0); } 
    }
    @keyframes vipFloatIcon { 
        0% { transform: translateY(0px) rotate(0deg); box-shadow: 0 5px 25px rgba(239,68,68,0.2); } 
        50% { transform: translateY(-12px) rotate(3deg); box-shadow: 0 15px 40px rgba(239,68,68,0.6); } 
        100% { transform: translateY(0px) rotate(0deg); box-shadow: 0 5px 25px rgba(239,68,68,0.2); } 
    }
    
    .portal-animate { animation: portalLoad 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
    .vip-floating-icon { animation: vipFloatIcon 5s ease-in-out infinite; }

    ::-webkit-scrollbar { width: 5px; height: 5px; }
    ::-webkit-scrollbar-track { background: transparent; }
    ::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.08); border-radius: 10px; transition: 0.3s; }
    ::-webkit-scrollbar-thumb:hover { background: rgba(239, 68, 68, 0.5); box-shadow: 0 0 10px rgba(239,68,68,0.3); }
    
    body { background-color: #040710; color: #f8fafc; font-family: 'Plus Jakarta Sans', 'Inter', sans-serif; overflow: hidden; }
    .vip-text-gradient { background: linear-gradient(135deg, #ef4444 0%, #f97316 50%, #facc15 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; filter: drop-shadow(0 2px 5px rgba(239,68,68,0.3));}

    /* =======================================================
       SIDEBAR & CONTACTS UI 
       ======================================================= */
    .sidebar { background: rgba(6, 10, 18, 0.85) !important; border-right: 1px solid rgba(255,255,255,0.03) !important; backdrop-filter: blur(25px); -webkit-backdrop-filter: blur(25px); display: flex; flex-direction: column; box-shadow: 10px 0 30px rgba(0,0,0,0.5);}
    .sidebar-header { border-bottom: 1px solid rgba(255,255,255,0.05) !important; padding-bottom: 15px; margin-bottom: 15px; }
    
    .search-box input { background: rgba(255,255,255,0.02) !important; border: 1px solid rgba(255,255,255,0.06) !important; color: #fff !important; border-radius: 12px !important; padding: 12px 15px !important; transition: 0.3s; font-family: 'Inter', sans-serif; font-size: 0.9rem; }
    .search-box input:focus { border-color: rgba(239, 68, 68, 0.6) !important; box-shadow: 0 0 20px rgba(239, 68, 68, 0.2), inset 0 0 10px rgba(0,0,0,0.3) !important; outline: none; background: rgba(0,0,0,0.6) !important; }
    
    .contact-list { overflow-y: auto; flex-grow: 1; padding-right: 2px; }
    .contact-item { background: rgba(255,255,255,0.005); border-radius: 14px !important; margin: 0 10px 10px 10px !important; padding: 14px 18px !important; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important; border: 1px solid transparent; cursor: pointer; position: relative; overflow: visible;}
    .contact-item:hover { background: rgba(255,255,255,0.03) !important; border-color: rgba(255,255,255,0.06); transform: translateX(4px); box-shadow: 0 5px 20px rgba(0,0,0,0.3);}
    .contact-item.active { background: linear-gradient(135deg, rgba(239, 68, 68, 0.12) 0%, transparent 100%) !important; border-left: 3px solid #ef4444 !important; border-radius: 4px 14px 14px 4px !important; border-top: 1px solid rgba(239,68,68,0.1); border-bottom: 1px solid rgba(239,68,68,0.1); box-shadow: inset 0 0 20px rgba(239,68,68,0.05);}
    
    .btn-delete-contact { position: absolute; top: -8px; right: -8px; width: 22px; height: 22px; background: #991b1b; border: none; border-radius: 50%; color: #fff; font-size: 0.75rem; display: flex; align-items: center; justify-content: center; opacity: 0; transform: scale(0.5); transition: 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275); cursor: pointer; box-shadow: 0 0 10px rgba(239,68,68,0.6); z-index: 5; font-family: 'Font Awesome 6 Free'; font-weight: 900; }
    .contact-item:hover .btn-delete-contact { opacity: 1; transform: scale(1); }
    .btn-delete-contact:hover { background: #ef4444; transform: scale(1.15) rotate(90deg) !important; box-shadow: 0 0 15px rgba(239,68,68,0.9); }

    /* =======================================================
       MAIN CHAT & HEADER/FOOTER
       ======================================================= */
    .main-chat { background: radial-gradient(circle at 50% 0%, rgba(239, 68, 68, 0.05), transparent 60%), #040710 !important; position: relative; display: flex; flex-direction: column;}
    .chat-header { background: rgba(8, 12, 20, 0.8) !important; backdrop-filter: blur(25px); -webkit-backdrop-filter: blur(25px); border-bottom: 1px solid rgba(255,255,255,0.04) !important; padding: 15px 25px !important; box-shadow: 0 10px 30px rgba(0,0,0,0.5);}
    .chat-footer { background: rgba(8, 12, 20, 0.85) !important; backdrop-filter: blur(25px); -webkit-backdrop-filter: blur(25px); border-top: 1px solid rgba(255,255,255,0.04) !important; padding: 20px 25px !important; box-shadow: 0 -10px 30px rgba(0,0,0,0.3); }
    
    #input-pesan { background: rgba(0,0,0,0.3) !important; border: 1px solid rgba(255,255,255,0.06) !important; color: #fff !important; border-radius: 25px !important; padding: 14px 25px !important; transition: 0.3s; font-family: 'Inter', sans-serif; font-size: 0.95rem; }
    #input-pesan:focus { border-color: rgba(239, 68, 68, 0.8) !important; outline: none; box-shadow: inset 0 0 15px rgba(239, 68, 68, 0.1), 0 0 20px rgba(239,68,68,0.25) !important; background: rgba(0,0,0,0.6) !important; }
    
    .btn-kirim { background: linear-gradient(135deg, #ef4444 0%, #991b1b 100%) !important; border: none !important; border-radius: 50% !important; width: 50px; height: 50px; display: flex; align-items: center; justify-content: center; color: #fff; transition: all 0.3s ease; box-shadow: 0 5px 20px rgba(239, 68, 68, 0.4); }
    .btn-kirim:hover { transform: scale(1.1) rotate(5deg); box-shadow: 0 8px 30px rgba(239, 68, 68, 0.7); }
    
    .btn-attach { background: rgba(255,255,255,0.03) !important; border: 1px solid rgba(255,255,255,0.06) !important; border-radius: 50% !important; width: 50px; height: 50px; color: #64748b !important; transition: 0.3s; display: flex; justify-content: center; align-items: center; }
    .btn-attach:hover { background: rgba(255,255,255,0.06) !important; color: #fff !important; box-shadow: 0 0 20px rgba(255,255,255,0.1); border-color: rgba(255,255,255,0.1) !important; }

    /* =======================================================
       CHAT BUBBLES
       ======================================================= */
    .chat-body { padding: 25px; overflow-y: auto; flex-grow: 1;}
    .masuk, .keluar { margin-bottom: 15px; }
    .keluar .bubble { background: linear-gradient(135deg, #ef4444 0%, #991b1b 100%) !important; color: #fff !important; box-shadow: 0 5px 15px rgba(239, 68, 68, 0.2) !important; border-radius: 18px 18px 0 18px !important; padding: 14px 18px !important; font-family: 'Inter', sans-serif; font-size: 0.95rem; line-height: 1.6;}
    .masuk .bubble { background: rgba(255,255,255,0.05) !important; backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.08) !important; color: #f8fafc !important; border-radius: 18px 18px 18px 0 !important; padding: 14px 18px !important; box-shadow: 0 5px 20px rgba(0,0,0,0.2) !important; font-family: 'Inter', sans-serif; font-size: 0.95rem; line-height: 1.6; }
    .bubble img { max-width: 100%; border-radius: 12px; margin-top: 10px; cursor: pointer;}
    .pengirim-nama { color: #00f2fe; font-weight: 700; display: block; margin-bottom: 6px; font-size: 0.85rem; font-family: 'Plus Jakarta Sans', sans-serif;}
    .status-dot { display: inline-block; width: 9px; height: 9px; border-radius: 50%; background: #10b981; box-shadow: 0 0 12px #10b981; margin-right: 6px; }

    .btn-back-mobile { display: none; }
    @media screen and (max-width: 768px) {
        body { overflow: hidden; position: relative; }
        .sidebar { width: 100% !important; max-width: 100% !important; z-index: 10; position: absolute; top: 0; left: 0; bottom: 0; }
        .main-chat { position: absolute !important; top: 0; left: 0; width: 100% !important; height: 100% !important; z-index: 20; transform: translateX(100%); transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1); background-color: #040710 !important; }
        .main-chat.mobile-active { transform: translateX(0); }
        .btn-back-mobile { display: inline-flex; align-items: center; justify-content: center; width: 40px; height: 40px; background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; color: #fff; font-size: 1.2rem; margin-right: 15px; cursor: pointer; transition: 0.2s; }
        .btn-back-mobile:active { background: rgba(255,255,255,0.1); }
        .welcome-screen { display: none !important; }
    }
    /* =======================================================
   TAMBAHAN FIX MOBILE UI - IPHONE 13 PRO MAX
   ======================================================= */

/* 1. Mencegah tombol silang merah keluar batas / gepeng */
.btn-delete-contact {
    background: rgba(239, 68, 68, 0.1);
    color: #ef4444;
    border: 1px solid rgba(239, 68, 68, 0.3);
    width: 32px;
    height: 32px;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: 0.3s;
    flex-shrink: 0; /* Ini kunci agar tidak overflow di HP */
    margin-left: 10px;
}
.btn-delete-contact:hover {
    background: #ef4444;
    color: white;
}

/* 2. Responsif Header untuk Mobile agar tidak sempit */
@media (max-width: 768px) {
    .chat-header {
        padding: 12px 15px;
    }
    .chat-header-text #nama-target {
        font-size: 15px; 
    }
    .header-left .avatar {
        width: 40px !important;
        height: 40px !important;
    }
    .btn-hapus-chat {
        padding: 8px 12px !important;
        font-size: 0.85rem !important;
    }
    /* Sembunyikan teks "Hapus Chat" di HP, sisakan icon sampah saja */
    .btn-hapus-chat span {
        display: none; 
    }
    .btn-hapus-chat i {
        margin-right: 0 !important;
    }
}
</style>