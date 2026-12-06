<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= guvenli($sayfa_basligi) ?> | Servis Takip</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/script.js" defer></script>
</head>
<body>
<a class="atlama" href="#icerik">İçeriğe geç</a>
<?php require __DIR__ . '/sidebar.php'; ?>
<div class="sayfa">
    <header class="ust-bolum">
        <span>Öğrenci Servis Taşıma Takip Sistemi</span>
        <div class="kullanici">
            <span><?= guvenli($_SESSION['yonetici_adi']) ?></span>
            <form method="post" action="logout.php">
                <input type="hidden" name="csrf" value="<?= guvenli($_SESSION['csrf']) ?>">
                <button class="buton ikincil" type="submit">Çıkış yap</button>
            </form>
        </div>
    </header>
    <main id="icerik">
        <h1><?= guvenli($sayfa_basligi) ?></h1>
        <?php if (isset($_SESSION['basari'])): ?>
            <p class="mesaj basari" role="status"><?= guvenli($_SESSION['basari']) ?></p>
            <?php unset($_SESSION['basari']); ?>
        <?php endif; ?>
