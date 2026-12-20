<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/baglanti.php';
require_once __DIR__ . '/../includes/borc.php';

$raporlar = [
    'guzergah' => 'Güzergâh öğrenci listesi', 'doluluk' => 'Araç doluluğu',
    'borclu' => 'Borçlu öğrenciler', 'tahsilat' => 'Aylık tahsilat',
];
$rapor = metin($_GET['rapor'] ?? 'guzergah');
$tarih = metin($_GET['tarih'] ?? date('Y-m-d'));
$donem = metin($_GET['donem'] ?? date('Y-m'));
$guzergah = filter_var($_GET['guzergah'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$gecikmis = ($_GET['gecikmis'] ?? '') === '1';
if (!isset($raporlar[$rapor]) || !tarih_gecerli($tarih) || !donem_gecerli($donem)) {
    http_response_code(400);
    exit('Rapor veya tarih geçersiz.');
}

$toplam = 0;
if ($rapor === 'guzergah' || $rapor === 'doluluk') {
    $guzergahlar = $baglanti->query('SELECT id, guzergah_adi FROM guzergahlar ORDER BY guzergah_adi');
    $sefer_sql = " FROM seferler s
        JOIN guzergahlar g ON g.id = s.guzergah_id
        JOIN araclar r ON r.id = s.arac_id
        JOIN soforler f ON f.id = s.sofor_id
        LEFT JOIN atamalar a ON a.sefer_id = s.id AND ? BETWEEN a.baslangic AND a.bitis";
    $kosul = " WHERE (? = 0 OR s.guzergah_id = ?) AND ? BETWEEN s.baslangic AND s.bitis
        AND (s.aktif = 1 OR ? < CURDATE())";
    $degerler = [$tarih, $guzergah, $guzergah, $tarih, $tarih];
    if ($rapor === 'guzergah') {
        $basliklar = ['Güzergâh', 'Plaka', 'Şoför', 'Yön', 'Saat', 'Sıra', 'Durak', 'Öğrenci', 'Okul', 'Sınıf'];
        $sonuc = $baglanti->execute_query("SELECT g.guzergah_adi, r.plaka, f.ad_soyad AS sofor,
            IF(s.yon = 'gidis', 'Gidiş', 'Dönüş') AS yon, TIME_FORMAT(s.baslangic_saati, '%H:%i') AS saat,
            gd.sira, d.durak_adi, o.ad_soyad, k.okul_adi, o.sinif" . $sefer_sql . "
            JOIN hizmetler h ON h.id = a.hizmet_id
            JOIN ogrenciler o ON o.id = h.ogrenci_id
            JOIN okullar k ON k.id = o.okul_id
            JOIN guzergah_duraklari gd ON gd.id = a.guzergah_durak_id
            JOIN duraklar d ON d.id = gd.durak_id" . $kosul . "
            ORDER BY g.guzergah_adi, s.baslangic_saati, s.id, gd.sira, o.ad_soyad", $degerler);
    } else {
        $basliklar = ['Plaka', 'Güzergâh', 'Şoför', 'Yön', 'Saat', 'Kapasite', 'Dolu', 'Boş'];
        $sonuc = $baglanti->execute_query("SELECT r.plaka, g.guzergah_adi, f.ad_soyad,
            IF(s.yon = 'gidis', 'Gidiş', 'Dönüş') AS yon, TIME_FORMAT(s.baslangic_saati, '%H:%i') AS saat,
            r.kapasite, COUNT(a.id) AS dolu, r.kapasite - COUNT(a.id) AS bos"
            . $sefer_sql . $kosul . "
            GROUP BY s.id, r.plaka, g.guzergah_adi, f.ad_soyad, s.yon, s.baslangic_saati, r.kapasite
            ORDER BY r.plaka, s.baslangic_saati", $degerler);
    }
} elseif ($rapor === 'borclu') {
    $basliklar = ['Öğrenci', 'Okul', 'Numara', 'Dönem', 'Son ödeme', 'Kalan', 'İşlem'];
    $sonuc = $baglanti->execute_query($borc_sorgusu . '
        WHERE b.tutar > COALESCE(p.odenen, 0) AND (? = 0 OR b.son_odeme < CURDATE())
        ORDER BY b.son_odeme, o.ad_soyad', [(int) $gecikmis]);
} else {
    $basliklar = ['Ödeme günü', 'Ödeme türü', 'İşlem sayısı', 'Toplam'];
    $sonuc = $baglanti->execute_query("SELECT tarih, odeme_turu, COUNT(*) AS adet, SUM(tutar) AS toplam
        FROM odemeler WHERE iptal_tarihi IS NULL AND tarih BETWEEN ? AND LAST_DAY(?)
        GROUP BY tarih, odeme_turu ORDER BY tarih, odeme_turu", [$donem . '-01', $donem . '-01']);
}
$sayfa_basligi = 'Raporlar';
$aktif_sayfa = 'raporlar';
require __DIR__ . '/../includes/header.php';
?>
<nav class="rapor-menu" aria-label="Rapor seçimi">
    <?php foreach ($raporlar as $kod => $ad): ?>
        <a href="?rapor=<?= guvenli($kod) ?>" <?= $kod === $rapor ? 'aria-current="page"' : '' ?>><?= guvenli($ad) ?></a>
    <?php endforeach; ?>
</nav>
<section class="kutu">
    <h2><?= guvenli($raporlar[$rapor]) ?>
        <?php if ($rapor === 'guzergah' || $rapor === 'doluluk'): ?>
            · <?= date('d.m.Y', strtotime($tarih)) ?>
        <?php elseif ($rapor === 'tahsilat'): ?>
            · <?= date('m.Y', strtotime($donem . '-01')) ?>
        <?php elseif ($gecikmis): ?>
            · Yalnızca gecikenler
        <?php endif; ?>
    </h2>
    <form class="arama-formu" method="get">
        <input type="hidden" name="rapor" value="<?= guvenli($rapor) ?>">
        <?php if ($rapor === 'guzergah' || $rapor === 'doluluk'): ?>
            <div class="alan">
                <label for="tarih">Sefer tarihi</label>
                <input type="date" id="tarih" name="tarih" value="<?= guvenli($tarih) ?>" required>
            </div>
            <div class="alan">
                <label for="guzergah">Güzergâh</label>
                <select id="guzergah" name="guzergah">
                    <option value="0">Tümü</option>
                    <?php foreach ($guzergahlar as $g): ?>
                        <option value="<?= (int) $g['id'] ?>" <?= $guzergah == $g['id'] ? 'selected' : '' ?>><?= guvenli($g['guzergah_adi']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php elseif ($rapor === 'tahsilat'): ?>
            <div class="alan">
                <label for="donem">Ödemenin alındığı ay</label>
                <input type="month" id="donem" name="donem" value="<?= guvenli($donem) ?>" required>
            </div>
        <?php else: ?>
            <div class="alan">
                <label for="gecikmis">Vade</label>
                <select id="gecikmis" name="gecikmis">
                    <option value="0">Tüm açık borçlar</option>
                    <option value="1" <?= $gecikmis ? 'selected' : '' ?>>Vadesi geçenler</option>
                </select>
            </div>
        <?php endif; ?>
        <button class="buton"><?= simge('filtre') ?> Listele</button>
    </form>
    <?php if (!$sonuc->num_rows): ?>
        <p class="bos-liste">Seçilen koşullara uygun kayıt yok.</p>
    <?php else: ?>
        <div class="tablo-alani" role="region" aria-label="<?= guvenli($raporlar[$rapor]) ?>" tabindex="0">
            <table>
                <thead>
                    <tr>
                        <?php foreach ($basliklar as $baslik): ?>
                            <th scope="col" <?= in_array($baslik, ['Kalan', 'Toplam']) ? 'class="tutar"' : '' ?>><?= guvenli($baslik) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($sonuc as $satir): ?>
                    <tr>
                    <?php if ($rapor === 'borclu'): ?>
                        <?php $toplam += kurus($satir['kalan']); ?>
                        <td data-alan="Öğrenci"><?= guvenli($satir['ad_soyad']) ?></td>
                        <td data-alan="Okul"><?= guvenli($satir['okul_adi']) ?></td>
                        <td data-alan="Numara"><?= guvenli($satir['ogrenci_no']) ?></td>
                        <td data-alan="Dönem"><?= sprintf('%02d.%d', $satir['ay'], $satir['yil']) ?></td>
                        <td data-alan="Son ödeme"><?= date('d.m.Y', strtotime($satir['son_odeme'])) ?></td>
                        <td data-alan="Kalan" class="tutar"><?= para(kurus($satir['kalan'])) ?></td>
                        <td data-alan="İşlem"><a href="odemeler.php?borc=<?= (int) $satir['id'] ?>">Ödeme</a></td>
                    <?php elseif ($rapor === 'tahsilat'): ?>
                        <?php $toplam += kurus($satir['toplam']); ?>
                        <td data-alan="Ödeme günü"><?= date('d.m.Y', strtotime($satir['tarih'])) ?></td>
                        <td data-alan="Ödeme türü"><?= guvenli(ucfirst($satir['odeme_turu'])) ?></td>
                        <td data-alan="İşlem sayısı"><?= (int) $satir['adet'] ?></td>
                        <td data-alan="Toplam" class="tutar"><?= para(kurus($satir['toplam'])) ?></td>
                    <?php else: ?>
                        <?php foreach (array_values($satir) as $sira => $deger): ?>
                            <td data-alan="<?= guvenli($basliklar[$sira]) ?>"><?= guvenli($deger) ?></td>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php if ($rapor === 'borclu' || $rapor === 'tahsilat'): ?>
        <p class="rapor-toplami"><?= $rapor === 'borclu' ? 'Kalan borç' : 'Geçerli tahsilat' ?> <strong><?= para($toplam) ?></strong></p>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
