<?php
session_start();
require 'koneksi.php';
if (!isset($_SESSION['log_masuk'])) { exit; }
$user = $_SESSION['username'];
$action = $_GET['action'] ?? '';

function nembakNode($path, $data) {
    $ch = curl_init("http://127.0.0.1:3001" . $path);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    $res = curl_exec($ch);
    curl_close($ch);
    return json_decode($res, true);
}

if ($action == 'login') {
    $phone = '+' . preg_replace('/[^0-9]/', '', $_POST['phone']);
    if (substr($phone, 1, 2) === '08') { $phone = '+628' . substr($phone, 3); }

    $res = nembakNode('/login-request', ['phone' => $phone]);
    if ($res['status'] == 'success') {
        $phone_db = $conn->real_escape_string($phone);
        $hash = $conn->real_escape_string($res['phone_code_hash']);
        $conn->query("REPLACE INTO userbot_sessions (pemilik, nomor_hp, status_login, phone_code_hash) VALUES ('$user', '$phone_db', 'pending_otp', '$hash')");
    } else {
        $_SESSION['error_userbot'] = "Gagal: " . $res['message'];
    }
    header("Location: userbot_setup.php");

} elseif ($action == 'verify') {
    $otp = trim($_POST['otp']);
    $phone = trim($_POST['phone']);
    $q = $conn->query("SELECT phone_code_hash FROM userbot_sessions WHERE nomor_hp = '$phone' LIMIT 1");
    $hash = $q->fetch_assoc()['phone_code_hash'];

    $res = nembakNode('/login-verify', ['phone' => $phone, 'otp' => $otp, 'phone_code_hash' => $hash]);
    if ($res['status'] == 'success') {
        $conn->query("UPDATE userbot_sessions SET status_login = 'aktif' WHERE nomor_hp = '$phone'");
        $_SESSION['error_userbot'] = "Berhasil Terhubung!";
    } else {
        $_SESSION['error_userbot'] = "OTP Salah: " . $res['message'];
    }
    header("Location: userbot_setup.php");
}