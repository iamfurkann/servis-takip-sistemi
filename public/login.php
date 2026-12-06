<?php
require_once __DIR__ . '/../includes/functions.php';

if (!empty($_SESSION['yonetici_id'])) {
    header('Location: index.php');
    exit;
}

$hata = '';
$kullanici_adi = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol();
    $kullanici_adi = metin($_POST['kullanici_adi'] ?? '');
    $sifre = is_string($_POST['sifre'] ?? null) ? $_POST['sifre'] : '';

    if ($kullanici_adi === '' || $sifre === '') {
        $hata = 'Kullanıcı adı ve şifre zorunludur.';
    } elseif (mb_strlen($kullanici_adi) > 50 || strlen($sifre) > 72 || str_contains($sifre, "\0")) {
        $hata = 'Kullanıcı adı veya şifre hatalı.';
    } else {
        require __DIR__ . '/../includes/baglanti.php';
        $sorgu = $baglanti->prepare('SELECT id, ad_soyad, sifre FROM yoneticiler WHERE kullanici_adi = ?');
        $sorgu->bind_param('s', $kullanici_adi);
        $sorgu->execute();
        $yonetici = $sorgu->get_result()->fetch_assoc();

        if ($yonetici && password_verify($sifre, $yonetici['sifre'])) {
            session_regenerate_id(true);
            $_SESSION['yonetici_id'] = $yonetici['id'];
            $_SESSION['yonetici_adi'] = $yonetici['ad_soyad'];
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            header('Location: index.php');
            exit;
        }
        $hata = 'Kullanıcı adı veya şifre hatalı.';
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yönetici girişi | Servis Takip</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="giris-sayfasi">
<main class="giris-kutusu">
    <p class="giris-baslik">Servis Takip</p>
    <h1>Yönetici girişi</h1>
    <p class="aciklama">Öğrenci ve veli kayıtlarını yönetmek için giriş yapın.</p>
    <?php if ($hata !== ''): ?>
        <p class="mesaj hata" role="alert"><?= guvenli($hata) ?></p>
    <?php endif; ?>
    <form method="post" action="login.php">
        <input type="hidden" name="csrf" value="<?= guvenli($_SESSION['csrf']) ?>">
        <div class="alan">
            <label for="kullanici_adi">Kullanıcı adı</label>
            <input id="kullanici_adi" name="kullanici_adi" value="<?= guvenli($kullanici_adi) ?>" maxlength="50" autocomplete="username" required autofocus>
        </div>
        <div class="alan">
            <label for="sifre">Şifre</label>
            <input id="sifre" name="sifre" type="password" autocomplete="current-password" required>
        </div>
        <button type="submit" class="buton">Giriş yap</button>
    </form>
</main>
</body>
</html>
