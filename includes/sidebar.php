<?php
$menu = [
    '' => ['yonetim' => 'Genel bakış', 'raporlar' => 'Raporlar'],
    'Kayıtlar' => [
        'basvurular' => 'Başvurular',
        'ogrenciler' => 'Öğrenciler',
        'veliler' => 'Veliler',
        'okullar' => 'Okullar',
    ],
    'Servis planı' => [
        'filo' => 'Araç ve şoförler',
        'hatlar' => 'Güzergâh ve duraklar',
        'seferler' => 'Seferler',
        'hizmetler' => 'Hizmetler',
        'atamalar' => 'Atamalar',
    ],
    'Ücret ve ödeme' => [
        'tarifeler' => 'Ücret tarifeleri',
        'borclar' => 'Aylık borçlar',
        'odemeler' => 'Ödemeler',
    ],
];
$alt_menuler = [
    'filo' => ['araclar' => 'Araçlar', 'soforler' => 'Şoförler'],
    'hatlar' => ['guzergahlar' => 'Güzergâhlar', 'duraklar' => 'Duraklar', 'guzergah_duraklari' => 'Durak sırası'],
];
?>
<aside class="yan-menu">
    <div class="menu-ust">
        <a class="uygulama-adi" href="<?= $veli_paneli ? 'veli_paneli.php' : 'yonetim.php' ?>">
            <img src="assets/servis.svg" width="36" height="36" alt="">
            Servis Takip
        </a>
        <button type="button" id="menu-dugmesi" aria-controls="ana-menu" aria-expanded="false" hidden>
            <svg class="simge" aria-hidden="true">
                <use class="ac-simgesi" href="assets/menu.svg#menu"/>
                <use class="kapat-simgesi" href="assets/menu.svg#kapat"/>
            </svg>
            <span>Menü</span>
        </button>
    </div>
    <?php if ($veli_paneli): ?>
    <nav id="ana-menu" aria-label="Veli menüsü">
        <?php if ($cocuklar): ?>
            <h2>Öğrencilerim</h2>
            <?php foreach ($cocuklar as $id => $cocuk): ?>
                <a href="veli_paneli.php?ogrenci=<?= (int) $id ?>" <?= $id == $ogrenci_id ? 'aria-current="page"' : '' ?>>
                    <?= simge('ogrenciler') ?> <?= guvenli($cocuk['ad_soyad']) ?>
                </a>
            <?php endforeach; ?>
            <h2>Servis ve ödeme</h2>
            <a href="#servis"><?= simge('filo') ?> Servis bilgileri</a>
            <a href="#borclar"><?= simge('borclar') ?> Aylık borçlar</a>
            <a href="#odemeler"><?= simge('odemeler') ?> Ödeme geçmişi</a>
        <?php else: ?>
            <a href="veli_paneli.php" aria-current="page"><?= simge('yonetim') ?> Veli paneli</a>
        <?php endif; ?>
        <a href="index.php#basvuru"><?= simge('basvurular') ?> Başvuru ve iletişim</a>
    </nav>
    <?php else: ?>
    <nav id="ana-menu" aria-label="Yönetici menüsü">
        <?php foreach ($menu as $grup => $sayfalar): ?>
            <?php if ($grup !== ''): ?>
                <h2><?= guvenli($grup) ?></h2>
            <?php endif; ?>
            <?php foreach ($sayfalar as $dosya => $baslik): ?>
                <?php if (isset($alt_menuler[$dosya])): ?>
                    <?php $alt_sayfalar = $alt_menuler[$dosya]; ?>
                    <details <?= isset($alt_sayfalar[$aktif_sayfa]) ? 'open' : '' ?>>
                        <summary>
                            <svg class="simge" aria-hidden="true"><use href="assets/menu.svg#<?= guvenli($dosya) ?>"/></svg>
                            <?= guvenli($baslik) ?>
                            <svg class="simge menu-ok" aria-hidden="true"><use href="assets/menu.svg#ok"/></svg>
                        </summary>
                        <?php foreach ($alt_sayfalar as $alt_dosya => $alt_baslik): ?>
                            <a href="<?= guvenli($alt_dosya) ?>.php" <?= $aktif_sayfa === $alt_dosya ? 'aria-current="page"' : '' ?>>
                                <?= guvenli($alt_baslik) ?>
                            </a>
                        <?php endforeach; ?>
                    </details>
                <?php else: ?>
                    <a href="<?= guvenli($dosya) ?>.php" <?= $aktif_sayfa === $dosya ? 'aria-current="page"' : '' ?>>
                        <svg class="simge" aria-hidden="true"><use href="assets/menu.svg#<?= guvenli($dosya) ?>"/></svg>
                        <?= guvenli($baslik) ?>
                        <?php if ($dosya === 'basvurular' && $yeni_basvuru > 0): ?>
                            <span class="basvuru-sayisi"><?= (int) $yeni_basvuru ?><span class="ekran-okuyucu"> yeni başvuru</span></span>
                        <?php endif; ?>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>
    <?php endif; ?>
</aside>
