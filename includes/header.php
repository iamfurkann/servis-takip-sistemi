<?php
function simge($ad)
{
    return '<svg class="simge" aria-hidden="true"><use href="assets/menu.svg#' . guvenli($ad) . '"/></svg>';
}

$veli_paneli = isset($_SESSION['veli_id']);
if ($veli_paneli) {
    $panel_kullanicisi = $veli['ad_soyad'];
} else {
    $panel_kullanicisi = $_SESSION['yonetici_adi'];
    $yeni_basvuru = $baglanti->query("SELECT COUNT(*) FROM basvurular WHERE durum = 'Yeni'")->fetch_row()[0];
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= guvenli($sayfa_basligi) ?> | Servis Takip</title>
    <link rel="icon" href="assets/servis.svg">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/script.js" defer></script>
</head>
<body class="yonetim<?= $veli_paneli ? ' veli-alani' : '' ?>">
<a class="atlama" href="#icerik">İçeriğe geç</a>
<?php require __DIR__ . '/sidebar.php'; ?>
<div class="sayfa">
    <header class="ust-bolum">
        <a href="index.php" class="site-baglantisi">
            <?= simge('anasite') ?>
            Ana site
        </a>
        <div class="kullanici">
            <span title="<?= guvenli($panel_kullanicisi) ?>"><?= guvenli($panel_kullanicisi) ?></span>
            <form method="post" action="logout.php">
                <input type="hidden" name="csrf" value="<?= guvenli($_SESSION['csrf']) ?>">
                <button class="cikis-dugmesi" type="submit">
                    <?= simge('cikis') ?>
                    Çıkış yap
                </button>
            </form>
        </div>
    </header>
    <main id="icerik">
        <h1><?= guvenli($sayfa_basligi) ?></h1>
        <?php if (isset($_SESSION['basari'])): ?>
            <p class="mesaj basari" role="status"><?= guvenli($_SESSION['basari']) ?></p>
            <?php unset($_SESSION['basari']); ?>
        <?php endif; ?>
