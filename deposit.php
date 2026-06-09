<?php
session_start();
require 'koneksi.php';

// =========================================================================
// [FITUR BARU SULTAN] AJAX RADAR CEK STATUS OTOMATIS (AUTO-REFRESH)
// =========================================================================
if (isset($_POST['action']) && $_POST['action'] === 'cek_status_otomatis') {
    header('Content-Type: application/json');
    $ref = $conn->real_escape_string($_POST['ref']);
    
    $q_cek = $conn->query("SELECT status FROM riwayat_deposit WHERE merchant_ref = '$ref'");
    if ($q_cek && $q_cek->num_rows > 0) {
        $data = $q_cek->fetch_assoc();
        echo json_encode(['status' => strtoupper($data['status'])]);
    } else {
        echo json_encode(['status' => 'UNKNOWN']);
    }
    exit; // Stop render HTML untuk respon AJAX
}
// =========================================================================

// Pastikan user sudah login
$username_login = $_SESSION['username'] ?? 'Tamu';
if ($username_login == 'Tamu') {
    header("Location: login.php");
    exit;
}

// Ambil Saldo User Saat Ini
$saldo_user = 0;
$q_saldo = $conn->query("SELECT saldo FROM pengguna WHERE username = '$username_login'");
if ($q_saldo && $q_saldo->num_rows > 0) {
    $data_saldo = $q_saldo->fetch_assoc();
    $saldo_user = $data_saldo['saldo'] ?? 0;
}

// =========================================================================
// KONFIGURASI API TOKOPAY (DINAMIS DARI DATABASE)
// =========================================================================
$merchantId = '';
$secretKey  = '';

// Ambil kredensial dari database 
$q_api = $conn->query("SELECT merchant_id, secret_key FROM pengaturan_tokopay LIMIT 1");

if ($q_api && $q_api->num_rows > 0) {
    $api_data = $q_api->fetch_assoc();
    $merchantId = $api_data['merchant_id'];
    $secretKey  = $api_data['secret_key'];
} else {
    // Fallback darurat
    $merchantId = 'M241001DPOGO368';
    $secretKey  = '4ede2069a97d677a02b9828a6d4765084633ac393522d63fa5b314940'; 
}

$show_modal = false;
$modal_data = [];

// PROSES PEMBUATAN TIKET DEPOSIT (SIMPLE ORDER - GET REQUEST)
if (isset($_POST['buat_deposit'])) {
    $nominal = (int)$_POST['nominal'];
    $metode = $_POST['metode']; 

    if ($nominal < 10000) {
        echo "<script>alert('Minimal deposit adalah Rp 10.000!'); window.location.href='deposit.php';</script>";
    } else {
        $merchantRef = 'DEP-' . time() . '-' . rand(100, 999);

        // BUAT URL ENDPOINT DENGAN QUERY PARAMETERS (Metode GET)
        $api_url = "https://api.tokopay.id/v1/order?merchant=" . $merchantId . "&secret=" . $secretKey . "&ref_id=" . $merchantRef . "&nominal=" . $nominal . "&metode=" . $metode;

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $api_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
        
        $response = curl_exec($ch);
        $curl_error = curl_error($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false) {
            echo "<script>alert('🚨 CCTV ERROR JARINGAN:\\nHTTP: $http_code\\nCURL Error: $curl_error');</script>";
        } else {
            $hasil = json_decode($response, true);

            // CEK RESPON TOKOPAY BERSARKAN FORMAT PLAYGROUND
            if (isset($hasil['status']) && $hasil['status'] == 'Success') {
                
                $reference = $hasil['data']['trx_id'] ?? $merchantRef;
                $pay_code = $hasil['data']['pay_code'] ?? $hasil['data']['nomor_va'] ?? ''; 
                $qr_url = $hasil['data']['qr_link'] ?? ''; 
                $checkout_url = $hasil['data']['pay_url'] ?? ''; 
                
                $query_insert = "INSERT INTO riwayat_deposit (username, merchant_ref, reference, metode, jumlah, pay_code, qr_url, checkout_url, status) 
                                 VALUES ('$username_login', '$merchantRef', '$reference', '$metode', '$nominal', '$pay_code', '$qr_url', '$checkout_url', 'UNPAID')";
                
                if ($conn->query($query_insert)) {
                    $show_modal = true;
                    $modal_data = [
                        'ref' => $merchantRef,
                        'jumlah' => $nominal,
                        'metode' => $metode,
                        'qr_url' => $qr_url,
                        'pay_code' => $pay_code
                    ];
                } else {
                    echo "<script>alert('Gagal menyimpan ke database lokal: " . $conn->error . "');</script>";
                }
            } else {
                $error_msg = $hasil['error_msg'] ?? 'Koneksi ke Tokopay gagal.';
                $raw_response = addslashes(strip_tags($response)); 
                echo "<script>alert('🚨 GAGAL MEMBUAT DEPOSIT:\\n\\nPesan: $error_msg\\n\\nBalasan Mentah Server:\\n$raw_response');</script>";
            }
        }
    }
}

include 'header.php'; 
include 'sidebar.php'; 
?>

<style>
    /* ANIMASI MASUK */
    @keyframes slideUpFade { from { opacity: 0; transform: translateY(40px); } to { opacity: 1; transform: translateY(0); } }
    .anim-enter { animation: slideUpFade 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards; opacity: 0; }
    .delay-1 { animation-delay: 0.1s; } .delay-2 { animation-delay: 0.2s; }

    /* BACKGROUND GLOW */
    .bg-glow-container { position: absolute; width: 100%; height: 100%; top: 0; left: 0; overflow: hidden; pointer-events: none; z-index: 0; }
    .bg-glow-1 { position: absolute; width: 400px; height: 400px; background: rgba(0, 242, 254, 0.12); filter: blur(90px); border-radius: 50%; top: 5%; left: -5%; }
    .bg-glow-2 { position: absolute; width: 450px; height: 450px; background: rgba(168, 85, 247, 0.1); filter: blur(100px); border-radius: 50%; bottom: -10%; right: -5%; }

    /* KARTU GLASSMORPHISM */
    .glass-card {
        background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(25px) saturate(200%); -webkit-backdrop-filter: blur(25px) saturate(200%);
        border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 24px; padding: 40px; box-shadow: 0 30px 60px rgba(0, 0, 0, 0.5);
        position: relative; z-index: 1;
    }

    .wallet-box {
        background: linear-gradient(135deg, rgba(0, 242, 254, 0.15) 0%, rgba(79, 172, 254, 0.03) 100%);
        border: 1px solid rgba(0, 242, 254, 0.25); border-radius: 20px; padding: 30px;
        display: flex; align-items: center; justify-content: space-between; margin-bottom: 30px; box-shadow: inset 0 0 20px rgba(0, 242, 254, 0.05);
    }

    /* INPUT NOMINAL */
    .form-label-custom { color: #94a3b8; font-weight: 700; font-size: 0.75rem; letter-spacing: 1px; text-transform: uppercase; margin-bottom: 12px; }
    .input-sultan { background: rgba(0,0,0,0.5) !important; border: 1px solid rgba(255,255,255,0.1) !important; color: #fff !important; padding: 18px 20px; font-size: 1.2rem; font-weight: 700; border-radius: 0 14px 14px 0; transition: all 0.3s; }
    .input-sultan:focus { border-color: #00f2fe !important; box-shadow: 0 0 15px rgba(0,242,254,0.3) !important; }
    .addon-sultan { background: rgba(0,0,0,0.7); border: 1px solid rgba(255,255,255,0.1); border-right: none; color: #00f2fe; border-radius: 14px 0 0 14px; font-weight: 800; font-size: 1.2rem; padding: 0 20px; }
    
    .btn-nominal { background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: #cbd5e1; border-radius: 12px; padding: 10px 0; font-weight: 600; font-size: 0.9rem; transition: 0.3s; cursor: pointer; width: 100%; text-align: center; }
    .btn-nominal:hover { background: rgba(0,242,254,0.1); border-color: #00f2fe; color: #00f2fe; transform: translateY(-2px); }

    /* KATEGORI ACCORDION */
    .cat-header { 
        cursor: pointer; background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); 
        border-radius: 14px; padding: 15px 20px; margin-bottom: 15px; display: flex; justify-content: space-between; 
        align-items: center; transition: 0.3s; 
    }
    .cat-header:hover { background: rgba(255,255,255,0.06); border-color: rgba(0,242,254,0.3); }
    .cat-title-text { color: #00f2fe; font-size: 0.9rem; font-weight: 800; letter-spacing: 1px; display: flex; align-items: center; }
    .cat-title-text i { margin-right: 10px; font-size: 1.1rem; }
    .cat-header[aria-expanded="true"] .fa-chevron-down { transform: rotate(180deg); color: #00f2fe; transition: 0.3s; }
    .cat-header[aria-expanded="false"] .fa-chevron-down { transform: rotate(0deg); transition: 0.3s; }

    /* KARTU METODE PEMBAYARAN */
    .payment-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 15px; padding-bottom: 20px; }
    .payment-radio { display: none; }
    .payment-card {
        background: rgba(0, 0, 0, 0.4); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 16px;
        padding: 12px 15px; cursor: pointer; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        display: flex; align-items: center; gap: 12px; height: 100%; position: relative; overflow: hidden;
    }
    .payment-card::before {
        content: ''; position: absolute; top: 0; left: -100%; width: 50%; height: 100%;
        background: linear-gradient(to right, transparent, rgba(255,255,255,0.05), transparent);
        transform: skewX(-25deg); transition: 0.5s;
    }
    .payment-card:hover::before { left: 150%; }
    .payment-card:hover { border-color: rgba(0, 242, 254, 0.4); transform: translateY(-3px); background: rgba(0, 242, 254, 0.05); }
    
    .payment-radio:checked + .payment-card {
        background: rgba(0, 242, 254, 0.1); border-color: #00f2fe; box-shadow: 0 5px 20px rgba(0, 242, 254, 0.2); transform: translateY(-3px);
    }
    .payment-radio:checked + .payment-card .pay-name { color: #00f2fe !important; }

    .brand-logo-img {
        width: 50px; height: 35px; border-radius: 6px; background: #fff; display: flex; align-items: center; justify-content: center;
        padding: 5px; flex-shrink: 0; box-shadow: 0 4px 10px rgba(0,0,0,0.3);
    }
    .brand-logo-img img { width: 100%; height: 100%; object-fit: contain; }

    .pay-name { font-weight: 700; color: #fff; font-size: 0.9rem; margin-bottom: 2px; transition: 0.3s; line-height: 1.2; }
    .pay-fee { font-size: 0.7rem; color: #64748b; }

    /* TOMBOL PROSES */
    .btn-sultan {
        background: linear-gradient(135deg, #00f2fe 0%, #4facfe 100%); color: #0f172a; font-weight: 900;
        border-radius: 14px; border: none; padding: 18px; text-transform: uppercase; letter-spacing: 1.5px;
        width: 100%; transition: all 0.3s; margin-top: 15px; box-shadow: 0 10px 25px rgba(0, 242, 254, 0.3);
    }
    .btn-sultan:hover { transform: translateY(-3px); box-shadow: 0 15px 35px rgba(0, 242, 254, 0.5); color: #fff; }

    /* MODAL */
    .glass-modal { background: rgba(15, 23, 42, 0.8) !important; backdrop-filter: blur(25px); border: 1px solid rgba(0, 242, 254, 0.3) !important; border-radius: 24px !important; box-shadow: 0 30px 60px rgba(0, 0, 0, 0.6); }
    .modal-logo { width: 50px; height: 50px; border-radius: 50%; object-fit: cover; border: 2px solid #00f2fe; }
    .qr-box-modal img { width: 220px; height: 220px; object-fit: contain; background: #fff; padding: 10px; border-radius: 16px; margin: 15px 0; border: 4px solid rgba(255,255,255,0.2); }
    .va-box-modal { background: rgba(0,0,0,0.4); border: 1px solid #FFD700; border-radius: 12px; padding: 15px; margin: 15px 0; }
    .va-code-modal { font-family: monospace; font-size: 2rem; color: #FFD700; font-weight: bold; letter-spacing: 2px; word-break: break-all; }
</style>

<div class="main-wrapper position-relative">
    <div class="bg-glow-container">
        <div class="bg-glow-1"></div>
        <div class="bg-glow-2"></div>
    </div>

    <div class="text-center mb-5 pb-2 anim-enter position-relative z-1">
        <h6 class="fw-bold mb-2 text-uppercase" style="color: #4facfe; letter-spacing: 3px; font-size: 0.75rem;"><i class="fa-solid fa-bolt text-warning me-2"></i>MazzBot Financial</h6>
        <h1 class="fw-bolder text-white mb-2" style="font-size: 2.8rem; letter-spacing: -1px;">Top Up <span style="color: #00f2fe;">Saldo</span></h1>
        <p class="text-dim mx-auto" style="max-width: 500px; font-size: 0.95rem;">Isi saldo dompet digital Anda secara otomatis & nikmati layanan eksklusif.</p>
    </div>

    <div class="glass-card mb-5 anim-enter delay-1">
        <div class="wallet-box">
            <div>
                <span class="text-dim small fw-bold d-block mb-1 text-uppercase" style="letter-spacing: 1.5px;">Dompet Anda Saat Ini</span>
                <h1 class="text-white fw-bolder mb-0" style="font-size: 2.5rem; letter-spacing: -1px;">Rp <?= number_format($saldo_user, 0, ',', '.') ?></h1>
            </div>
            <i class="fa-solid fa-wallet" style="font-size: 3.5rem; color: #00f2fe; opacity: 0.9;"></i>
        </div>

        <form method="POST" action="">
            <div class="mb-4">
                <label class="form-label-custom"><i class="fa-solid fa-coins me-2 text-warning"></i>Nominal Deposit</label>
                <div class="input-group mb-3">
                    <span class="input-group-text addon-sultan">Rp</span>
                    <input type="number" name="nominal" id="inputNominal" class="form-control input-sultan border-start-0" placeholder="Min. 10000" min="10000" required>
                </div>
                
                <div class="row g-2">
                    <div class="col-3"><div class="btn-nominal" onclick="setNominal(20000)">20.000</div></div>
                    <div class="col-3"><div class="btn-nominal" onclick="setNominal(50000)">50.000</div></div>
                    <div class="col-3"><div class="btn-nominal" onclick="setNominal(100000)">100.000</div></div>
                    <div class="col-3"><div class="btn-nominal" onclick="setNominal(500000)">500.000</div></div>
                </div>
            </div>

            <hr style="border-color: rgba(255,255,255,0.1); margin: 30px 0;">

            <div class="mb-2" id="accordionPayment">
                
                <div class="cat-header" data-bs-toggle="collapse" data-bs-target="#collapseEwallet" aria-expanded="true">
                    <div class="cat-title-text"><i class="fa-solid fa-qrcode"></i> E-WALLET & QRIS</div>
                    <i class="fa-solid fa-chevron-down"></i>
                </div>
                <div id="collapseEwallet" class="collapse show" data-bs-parent="#accordionPayment">
                    <div class="payment-grid">
                        <label>
                            <input type="radio" name="metode" value="QRIS" class="payment-radio" required>
                            <div class="payment-card">
                                <div class="brand-logo-img"><img src="https://upload.wikimedia.org/wikipedia/commons/a/a2/Logo_QRIS.svg" alt="QRIS"></div>
                                <div><div class="pay-name">QRIS</div><div class="pay-fee">Semua Pembayaran</div></div>
                            </div>
                        </label>
                        <label>
                            <input type="radio" name="metode" value="GOPAY" class="payment-radio">
                            <div class="payment-card">
                                <div class="brand-logo-img"><img src="https://upload.wikimedia.org/wikipedia/commons/8/86/Gopay_logo.svg" alt="Gopay"></div>
                                <div><div class="pay-name">Gopay</div><div class="pay-fee">Otomatis Masuk</div></div>
                            </div>
                        </label>
                        <label>
                            <input type="radio" name="metode" value="DANA" class="payment-radio">
                            <div class="payment-card">
                                <div class="brand-logo-img"><img src="https://upload.wikimedia.org/wikipedia/commons/7/72/Logo_dana_blue.svg" alt="DANA"></div>
                                <div><div class="pay-name">DANA</div><div class="pay-fee">Otomatis Masuk</div></div>
                            </div>
                        </label>
                        <label>
                            <input type="radio" name="metode" value="OVOPUSH" class="payment-radio">
                            <div class="payment-card">
                                <div class="brand-logo-img" style="border-radius:50%;"><img src="https://upload.wikimedia.org/wikipedia/commons/e/eb/Logo_OVO.svg" alt="OVO"></div>
                                <div><div class="pay-name">OVO</div><div class="pay-fee">Push Notification</div></div>
                            </div>
                        </label>
                        <label>
                            <input type="radio" name="metode" value="SHOPEEPAY" class="payment-radio">
                            <div class="payment-card">
                                <div class="brand-logo-img"><img src="https://upload.wikimedia.org/wikipedia/commons/f/fe/Shopee_logo.svg" alt="ShopeePay"></div>
                                <div><div class="pay-name">ShopeePay</div><div class="pay-fee">Otomatis Masuk</div></div>
                            </div>
                        </label>
                        <label>
                            <input type="radio" name="metode" value="LINKAJA" class="payment-radio">
                            <div class="payment-card">
                                <div class="brand-logo-img"><img src="https://upload.wikimedia.org/wikipedia/commons/8/85/LinkAja.svg" alt="LinkAja"></div>
                                <div><div class="pay-name">LinkAja</div><div class="pay-fee">Otomatis Masuk</div></div>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="cat-header" data-bs-toggle="collapse" data-bs-target="#collapseVA" aria-expanded="false">
                    <div class="cat-title-text"><i class="fa-solid fa-building-columns"></i> VIRTUAL ACCOUNT</div>
                    <i class="fa-solid fa-chevron-down"></i>
                </div>
                <div id="collapseVA" class="collapse" data-bs-parent="#accordionPayment">
                    <div class="payment-grid">
                        <label>
                            <input type="radio" name="metode" value="BCAVA" class="payment-radio">
                            <div class="payment-card">
                                <div class="brand-logo-img"><img src="https://upload.wikimedia.org/wikipedia/commons/5/5c/Bank_Central_Asia.svg" alt="BCA"></div>
                                <div><div class="pay-name">BCA VA</div><div class="pay-fee">Otomatis</div></div>
                            </div>
                        </label>
                        <label>
                            <input type="radio" name="metode" value="BRIVA" class="payment-radio">
                            <div class="payment-card">
                                <div class="brand-logo-img"><img src="https://upload.wikimedia.org/wikipedia/commons/2/2e/BRI_2020.svg" alt="BRI"></div>
                                <div><div class="pay-name">BRI VA</div><div class="pay-fee">Otomatis</div></div>
                            </div>
                        </label>
                        <label>
                            <input type="radio" name="metode" value="BNIVA" class="payment-radio">
                            <div class="payment-card">
                                <div class="brand-logo-img"><img src="https://upload.wikimedia.org/wikipedia/id/5/55/BNI_logo.svg" alt="BNI"></div>
                                <div><div class="pay-name">BNI VA</div><div class="pay-fee">Otomatis</div></div>
                            </div>
                        </label>
                        <label>
                            <input type="radio" name="metode" value="MANDIRIVA" class="payment-radio">
                            <div class="payment-card">
                                <div class="brand-logo-img"><img src="https://upload.wikimedia.org/wikipedia/commons/a/ad/Bank_Mandiri_logo_2016.svg" alt="Mandiri"></div>
                                <div><div class="pay-name">Mandiri VA</div><div class="pay-fee">Otomatis</div></div>
                            </div>
                        </label>
                        <label>
                            <input type="radio" name="metode" value="CIMBVA" class="payment-radio">
                            <div class="payment-card">
                                <div class="brand-logo-img"><img src="https://upload.wikimedia.org/wikipedia/commons/e/e0/CIMB_Niaga_logo.svg" alt="CIMB"></div>
                                <div><div class="pay-name">CIMB Niaga VA</div><div class="pay-fee">Otomatis</div></div>
                            </div>
                        </label>
                        <label>
                            <input type="radio" name="metode" value="BSIVA" class="payment-radio">
                            <div class="payment-card">
                                <div class="brand-logo-img"><img src="https://upload.wikimedia.org/wikipedia/commons/a/a0/Bank_Syariah_Indonesia.svg" alt="BSI"></div>
                                <div><div class="pay-name">BSI VA</div><div class="pay-fee">Syariah</div></div>
                            </div>
                        </label>
                        <label>
                            <input type="radio" name="metode" value="BNCVA" class="payment-radio">
                            <div class="payment-card">
                                <div class="brand-logo-img"><img src="https://upload.wikimedia.org/wikipedia/commons/d/dd/Neo_Bank.png" alt="Neo Bank"></div>
                                <div><div class="pay-name">Bank Neo VA</div><div class="pay-fee">Otomatis</div></div>
                            </div>
                        </label>
                        <label>
                            <input type="radio" name="metode" value="PERMATAVA" class="payment-radio">
                            <div class="payment-card">
                                <div class="brand-logo-img"><img src="https://upload.wikimedia.org/wikipedia/commons/7/77/Logo_Bank_Permata.svg" alt="Permata"></div>
                                <div><div class="pay-name">Permata VA</div><div class="pay-fee">Otomatis</div></div>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="cat-header" data-bs-toggle="collapse" data-bs-target="#collapseStore" aria-expanded="false">
                    <div class="cat-title-text"><i class="fa-solid fa-shop"></i> MINIMARKET</div>
                    <i class="fa-solid fa-chevron-down"></i>
                </div>
                <div id="collapseStore" class="collapse" data-bs-parent="#accordionPayment">
                    <div class="payment-grid">
                        <label>
                            <input type="radio" name="metode" value="ALFAMART" class="payment-radio">
                            <div class="payment-card">
                                <div class="brand-logo-img"><img src="https://upload.wikimedia.org/wikipedia/commons/8/86/Alfamart_logo.svg" alt="Alfamart"></div>
                                <div><div class="pay-name">Alfamart</div><div class="pay-fee">Bayar di Kasir</div></div>
                            </div>
                        </label>
                        <label>
                            <input type="radio" name="metode" value="INDOMARET" class="payment-radio">
                            <div class="payment-card">
                                <div class="brand-logo-img"><img src="https://upload.wikimedia.org/wikipedia/commons/9/9d/Logo_Indomaret.png" alt="Indomaret"></div>
                                <div><div class="pay-name">Indomaret</div><div class="pay-fee">Bayar di Kasir</div></div>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="cat-header" data-bs-toggle="collapse" data-bs-target="#collapsePulsa" aria-expanded="false">
                    <div class="cat-title-text"><i class="fa-solid fa-mobile-screen-button"></i> TRANSFER PULSA</div>
                    <i class="fa-solid fa-chevron-down"></i>
                </div>
                <div id="collapsePulsa" class="collapse" data-bs-parent="#accordionPayment">
                    <div class="payment-grid">
                        <label>
                            <input type="radio" name="metode" value="TELKOMSEL" class="payment-radio">
                            <div class="payment-card">
                                <div class="brand-logo-img"><img src="https://upload.wikimedia.org/wikipedia/commons/b/bc/Telkomsel_2021_icon.svg" alt="Telkomsel"></div>
                                <div><div class="pay-name">Telkomsel</div><div class="pay-fee">Potongan Admin</div></div>
                            </div>
                        </label>
                        <label>
                            <input type="radio" name="metode" value="XL" class="payment-radio">
                            <div class="payment-card">
                                <div class="brand-logo-img"><img src="https://upload.wikimedia.org/wikipedia/commons/b/b2/XL_logo_2016.svg" alt="XL"></div>
                                <div><div class="pay-name">XL Axiata</div><div class="pay-fee">Potongan Admin</div></div>
                            </div>
                        </label>
                        <label>
                            <input type="radio" name="metode" value="AXIS" class="payment-radio">
                            <div class="payment-card">
                                <div class="brand-logo-img"><img src="https://upload.wikimedia.org/wikipedia/commons/1/18/Axis_logo_2015.svg" alt="AXIS"></div>
                                <div><div class="pay-name">AXIS</div><div class="pay-fee">Potongan Admin</div></div>
                            </div>
                        </label>
                        <label>
                            <input type="radio" name="metode" value="TRI" class="payment-radio">
                            <div class="payment-card">
                                <div class="brand-logo-img"><img src="https://upload.wikimedia.org/wikipedia/commons/4/40/Hutchison_3G_logo.svg" alt="Tri"></div>
                                <div><div class="pay-name">Tri (3)</div><div class="pay-fee">Potongan Admin</div></div>
                            </div>
                        </label>
                        <label>
                            <input type="radio" name="metode" value="SMARTFREN" class="payment-radio">
                            <div class="payment-card">
                                <div class="brand-logo-img"><img src="https://upload.wikimedia.org/wikipedia/commons/c/c8/Smartfren_Logo_2015.svg" alt="Smartfren"></div>
                                <div><div class="pay-name">Smartfren</div><div class="pay-fee">Potongan Admin</div></div>
                            </div>
                        </label>
                    </div>
                </div>

            </div>

            <button type="submit" name="buat_deposit" class="btn-sultan">
                Proses Pembayaran <i class="fa-solid fa-arrow-right-long ms-2"></i>
            </button>
        </form>
    </div>

</div>

<div class="modal fade" id="modalInvoice" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content glass-modal text-center p-4">
        
        <div class="d-flex justify-content-center align-items-center gap-3 mb-4 border-bottom pb-3" style="border-color: rgba(255,255,255,0.1) !important;">
            <img src="https://dqstore20.wordpress.com/wp-content/uploads/2026/04/f6b00655-f303-44b4-b562-589679295851.jpg" class="modal-logo" alt="Logo">
            <h3 class="text-white fw-bold mb-0">Mazz<span style="color: #00f2fe;">Bot</span> Pay</h3>
        </div>

        <div class="text-secondary small fw-bold mb-1">TOTAL PEMBAYARAN</div>
        <h1 class="text-info fw-bolder mb-4" style="font-size: 3rem;" id="modalTotal">Rp 0</h1>

        <div class="text-secondary small mb-1">NOMOR INVOICE</div>
        <div class="text-white bg-dark d-inline-block px-3 py-1 rounded border border-secondary mb-4" style="font-family: monospace;" id="modalRef">#INV</div>

        <div id="modalBoxQR" style="display: none;">
            <p class="text-white small mb-2">Scan QR Code di bawah menggunakan <b class="text-info">E-Wallet</b> / <b class="text-info">M-Banking</b></p>
            <div class="qr-box-modal mx-auto">
                <img id="modalImgQR" src="" alt="QR Code">
            </div>
        </div>

        <div id="modalBoxVA" style="display: none;">
            <p class="text-white small mb-2">Gunakan Kode Pembayaran berikut untuk metode <b class="text-warning" id="modalMetodeVA">VA</b>:</p>
            <div class="va-box-modal">
                <div class="va-code-modal" id="modalTextVA">12345678</div>
            </div>
        </div>

        <div id="radarLoading" class="mt-3 mb-1">
            <span class="spinner-grow spinner-grow-sm text-info me-2" role="status" aria-hidden="true"></span>
            <span class="text-info small fw-bold">Menunggu pembayaran otomatis...</span>
        </div>

        <button type="button" id="btnCekStatus" class="btn-sultan mt-2 py-3" onclick="window.location.href='deposit.php';">
            <i class="fa-solid fa-rotate me-2"></i> SELESAI / TUTUP
        </button>
    </div>
  </div>
</div>

<script>
    function setNominal(amount) {
        document.getElementById('inputNominal').value = amount;
    }

    let intervalRadar;

    // Fungsi Buka Modal & Jalankan Radar
    function bukaInvoiceModal(ref, metode, jumlah, qr, va) {
        document.getElementById('modalRef').innerText = '#' + ref;
        document.getElementById('modalTotal').innerText = 'Rp ' + jumlah;
        
        // Cek jika QR Code ada, tampilkan. Jika tidak, tampilkan kode VA.
        if(qr && qr !== '' && qr !== 'null') {
            document.getElementById('modalBoxQR').style.display = 'block';
            document.getElementById('modalBoxVA').style.display = 'none';
            document.getElementById('modalImgQR').src = qr;
        } else {
            document.getElementById('modalBoxQR').style.display = 'none';
            document.getElementById('modalBoxVA').style.display = 'block';
            document.getElementById('modalMetodeVA').innerText = metode;
            document.getElementById('modalTextVA').innerText = va || 'Menunggu Kode...';
        }

        var invoiceModal = new bootstrap.Modal(document.getElementById('modalInvoice'));
        invoiceModal.show();

        // JALANKAN RADAR AUTO-REFRESH SULTAN (Cek Tiap 3 Detik)
        if (intervalRadar) clearInterval(intervalRadar);
        
        intervalRadar = setInterval(() => {
            let formData = new FormData();
            formData.append('action', 'cek_status_otomatis');
            formData.append('ref', ref);

            fetch('', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'PAID' || data.status === 'SUCCESS') {
                    clearInterval(intervalRadar); // Hentikan radar
                    
                    // Ubah UI Jadi Hijau Sukses
                    document.getElementById('radarLoading').innerHTML = '<i class="fa-solid fa-circle-check text-success fa-2x mb-2"></i><br><span class="text-success fw-bold">PEMBAYARAN DITERIMA!</span>';
                    
                    let btn = document.getElementById('btnCekStatus');
                    btn.classList.remove('btn-sultan');
                    btn.style.background = '#10b981'; // Warna sukses
                    btn.style.color = '#fff';
                    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> Memuat ulang saldo...';
                    
                    // Auto Refresh Halaman Setelah 2 Detik
                    setTimeout(() => {
                        window.location.href = 'deposit.php';
                    }, 2000);
                }
            })
            .catch(err => console.log('Radar Error:', err));
        }, 3000);
    }

    // Matikan Radar kalau user klik "Tutup" manual
    document.getElementById('modalInvoice').addEventListener('hidden.bs.modal', function () {
        if (intervalRadar) clearInterval(intervalRadar);
    });

    // Otomatis Buka Modal Jika Baru Selesai Buat Tiket
    <?php if($show_modal): ?>
        document.addEventListener("DOMContentLoaded", function() {
            bukaInvoiceModal(
                '<?= $modal_data['ref'] ?>', 
                '<?= $modal_data['metode'] ?>', 
                '<?= number_format($modal_data['jumlah'], 0, ',', '.') ?>', 
                '<?= $modal_data['qr_url'] ?>', 
                '<?= $modal_data['pay_code'] ?>'
            );
        });
    <?php endif; ?>
</script>

<?php include 'footer.php'; ?>