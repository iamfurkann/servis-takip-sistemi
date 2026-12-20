<?php
require_once __DIR__ . '/../includes/functions.php';

if (!empty($_SESSION['yonetici_id'])) {
    header('Location: yonetim.php');
    exit;
}

$hatalar = [];
$kullanici_adi = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol();
    $kullanici_adi = metin($_POST['kullanici_adi'] ?? '');
    $sifre = is_string($_POST['sifre'] ?? null) ? $_POST['sifre'] : '';

    if ($kullanici_adi === '' || $sifre === '') {
        $hatalar[] = 'Kullanıcı adı ve şifre zorunludur.';
    } elseif (mb_strlen($kullanici_adi) > 50 || strlen($sifre) > 72 || str_contains($sifre, "\0")) {
        $hatalar[] = 'Kullanıcı adı veya şifre hatalı.';
    } else {
        require __DIR__ . '/../includes/baglanti.php';
        $sorgu = $baglanti->prepare('SELECT id, ad_soyad, sifre FROM yoneticiler WHERE kullanici_adi = ?');
        $sorgu->bind_param('s', $kullanici_adi);
        $sorgu->execute();
        $yonetici = $sorgu->get_result()->fetch_assoc();

        if ($yonetici && password_verify($sifre, $yonetici['sifre'])) {
            $_SESSION = [];
            session_regenerate_id(true);
            $_SESSION['yonetici_id'] = $yonetici['id'];
            $_SESSION['yonetici_adi'] = $yonetici['ad_soyad'];
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            header('Location: yonetim.php');
            exit;
        }
        $hatalar[] = 'Kullanıcı adı veya şifre hatalı.';
    }
}

$giris_turu = 'yonetici';
$sayfa_basligi = 'Yönetici girişi';
$aciklama = 'Öğrenci kayıtlarını, seferleri ve ödemeleri yönetin.';
require __DIR__ . '/../includes/giris_formu.php';
