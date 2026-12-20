<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= guvenli($sayfa_basligi) ?> | Servis Takip</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/site.css">
    <script src="assets/js/script.js" defer></script>
    <link rel="icon" href="assets/servis.svg">
</head>
<body class="site">
<a class="atlama" href="#icerik">İçeriğe geç</a>
<header class="site-ust">
    <div class="genislik site-satir">
        <a class="marka" href="index.php"><img src="assets/servis.svg" width="40" height="40" alt="">Servis Takip</a>
        <nav class="site-menu" aria-label="Site menüsü">
            <a href="index.php">Ana sayfa</a>
            <a href="index.php#hizmetler">Hizmetler</a>
            <a href="index.php#basvuru">Başvuru<span class="iletisim-yazisi"> ve iletişim</span></a>
        </nav>
        <div class="girisler">
            <?php if (!empty($_SESSION['veli_id'])): ?>
                <a class="panel-bag" href="veli_paneli.php">Veli paneli</a>
                <form method="post" action="logout.php">
                    <input type="hidden" name="csrf" value="<?= guvenli($_SESSION['csrf']) ?>">
                    <button class="buton ikincil">Çıkış yap</button>
                </form>
            <?php else: ?>
                <a class="yonetici-bag" href="login.php" <?= ($giris_turu ?? '') === 'yonetici' ? 'aria-current="page"' : '' ?>>
                    <?= !empty($_SESSION['yonetici_id']) ? 'Yönetici paneli' : 'Yönetici girişi' ?>
                </a>
                <a class="buton" href="veli_giris.php" <?= ($giris_turu ?? '') === 'veli' ? 'aria-current="page"' : '' ?>>Veli girişi</a>
            <?php endif; ?>
        </div>
    </div>
</header>
