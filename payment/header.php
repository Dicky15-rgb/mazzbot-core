<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MAZZPAY - Payment Gateway</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --sidebar-width: 250px;
            --bg-sidebar: #0f172a;
            --bg-main: #f8fafc;
            --bg-surface: #ffffff;
            --primary: #0061ff;
            --text-dark: #1e293b;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --success-bg: #dcfce7;
            --success-text: #16a34a;
            --warning-bg: #fef3c7;
            --warning-text: #d97706;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Inter', sans-serif; }
        body { background: var(--bg-main); color: var(--text-dark); display: flex; min-height: 100vh; }

        /* SIDEBAR TOKOPAY STYLE */
        .pg-sidebar { width: var(--sidebar-width); background: var(--bg-sidebar); position: fixed; height: 100vh; top: 0; left: 0; display: flex; flex-direction: column; z-index: 100;}
        .pg-logo { height: 70px; display: flex; align-items: center; padding: 0 25px; gap: 12px; font-size: 22px; font-weight: 800; color: #fff; letter-spacing: -0.5px;}
        .pg-nav { list-style: none; padding: 15px 0; flex: 1; overflow-y: auto;}
        .pg-nav a { display: flex; align-items: center; gap: 15px; padding: 14px 25px; color: #94a3b8; text-decoration: none; font-size: 14px; font-weight: 500; border-left: 3px solid transparent; transition: 0.2s;}
        .pg-nav a:hover { color: #fff; background: rgba(255,255,255,0.03); }
        .pg-nav a.active { color: #fff; background: rgba(255,255,255,0.05); border-left-color: var(--primary); font-weight: 600;}
        .pg-nav i { font-size: 18px; width: 20px; text-align: center;}
        
        .nav-divider { border-top: 1px solid rgba(255,255,255,0.1); margin: 15px 25px; }

        /* MAIN CONTENT */
        .pg-main { flex: 1; margin-left: var(--sidebar-width); display: flex; flex-direction: column; min-height: 100vh; }
        .pg-topbar { height: 70px; background: var(--bg-surface); border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: flex-end; padding: 0 30px; position: sticky; top: 0; z-index: 99;}
        
        .user-menu { display: flex; align-items: center; gap: 10px; cursor: pointer; }
        .user-avatar { width: 35px; height: 35px; border-radius: 50%; background: var(--primary); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px;}
        .user-info { display: flex; flex-direction: column; }
        .user-name { font-size: 13px; font-weight: 700; color: var(--text-dark); line-height: 1.2;}
        .user-email { font-size: 11px; color: var(--text-muted); }

        .pg-content { padding: 30px; flex: 1; }
        
        /* GENERAL BUTTONS & BADGES */
        .btn-primary { background: var(--primary); color: #fff; padding: 10px 20px; border-radius: 6px; font-weight: 600; border: none; cursor: pointer; font-size: 13px; text-decoration: none; display: inline-flex; align-items: center; gap: 8px;}
        .btn-primary:hover { background: #0050d6; }
        
        .badge { padding: 4px 10px; border-radius: 50px; font-size: 12px; font-weight: 600; display: inline-flex; align-items: center; gap: 5px; }
        .badge-success { background: var(--success-bg); color: var(--success-text); }
        .badge-warning { background: var(--warning-bg); color: var(--warning-text); }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <div class="pg-main">
        <div class="pg-topbar">
            <div class="user-menu">
                <div class="user-avatar">MZ</div>
                <div class="user-info">
                    <span class="user-name">MAZZDQ STORE</span>
                    <span class="user-email">admin@mazzdq.xyz <i class="fa-solid fa-chevron-down" style="font-size: 10px; margin-left:5px;"></i></span>
                </div>
            </div>
        </div>
        <div class="pg-content">