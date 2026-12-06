<aside class="yan-menu">
    <a class="uygulama-adi" href="index.php">Servis Takip</a>
    <p>Yönetim paneli</p>
    <nav aria-label="Ana menü">
        <a href="index.php" <?= $aktif_sayfa === 'panel' ? 'aria-current="page"' : '' ?>>Ana sayfa</a>
        <a href="ogrenciler.php" <?= $aktif_sayfa === 'ogrenciler' ? 'aria-current="page"' : '' ?>>Öğrenciler</a>
        <a href="veliler.php" <?= $aktif_sayfa === 'veliler' ? 'aria-current="page"' : '' ?>>Veliler</a>
    </nav>
</aside>
