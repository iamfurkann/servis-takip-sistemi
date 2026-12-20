<?php
require_once __DIR__ . '/../includes/functions.php';

if (!empty($_SESSION['veli_id'])) {
    header('Location: veli_paneli.php');
    exit;
}
$hatalar = [];
$kullanici_adi = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol();
    $kullanici_adi = metin($_POST['kullanici_adi'] ?? '');
    $sifre = $_POST['sifre'] ?? '';
    if (preg_match('/\A[a-zA-Z0-9._-]{3,50}\z/', $kullanici_adi) && is_string($sifre)
        && strlen($sifre) <= 72 && !str_contains($sifre, "\0")) {
        require __DIR__ . '/../includes/baglanti.php';
        $hesap = $baglanti->execute_query('SELECT veli_id, sifre, oturum_surumu
            FROM veli_hesaplari WHERE kullanici_adi = ? AND aktif = 1', [$kullanici_adi])->fetch_assoc();
        if ($hesap && password_verify($sifre, $hesap['sifre'])) {
            // Aynı tarayıcıda önceki yönetici oturumu yetki taşımamalı.
            $_SESSION = [];
            session_regenerate_id(true);
            $_SESSION['veli_id'] = $hesap['veli_id'];
            $_SESSION['oturum_surumu'] = $hesap['oturum_surumu'];
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            header('Location: veli_paneli.php', true, 303);
            exit;
        }
    }
    $hatalar[] = 'Giriş yapılamadı. Kullanıcı adınızı ve şifrenizi kontrol edin.';
}

$giris_turu = 'veli';
$sayfa_basligi = 'Veli girişi';
$aciklama = 'Çocuğunuzun servis ve ödeme bilgilerini görüntüleyin.';
require __DIR__ . '/../includes/giris_formu.php';
