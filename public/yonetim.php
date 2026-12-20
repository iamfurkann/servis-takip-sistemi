<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/baglanti.php';
require_once __DIR__ . '/../includes/borc.php';

$bu_ay = date('Y-m');
$ogrenci_sayisi = $baglanti->query('SELECT COUNT(*) AS toplam FROM ogrenciler')->fetch_assoc()['toplam'];
$veli_sayisi = $baglanti->query('SELECT COUNT(*) AS toplam FROM veliler')->fetch_assoc()['toplam'];
$arac_sayisi = $baglanti->query('SELECT COUNT(*) AS toplam FROM araclar')->fetch_assoc()['toplam'];
$sofor_sayisi = $baglanti->query('SELECT COUNT(*) AS toplam FROM soforler')->fetch_assoc()['toplam'];
$hesap = $baglanti->query("SELECT COALESCE(SUM(kalan), 0) AS bakiye,
    COALESCE(SUM(IF(son_odeme < CURDATE(), kalan, 0)), 0) AS geciken
    FROM ($borc_sorgusu) AS hesaplar")->fetch_assoc();
$tahsilat = $baglanti->query("SELECT COALESCE(SUM(tutar), 0) AS toplam FROM odemeler
    WHERE iptal_tarihi IS NULL AND MONTH(tarih) = MONTH(CURDATE()) AND YEAR(tarih) = YEAR(CURDATE())")
    ->fetch_assoc()['toplam'];
$eksikler = $baglanti->query("SELECT h.id, o.ad_soyad, t.hizmet_turu, g.guzergah_adi,
        COUNT(DISTINCT s.yon) AS yon_sayisi
    FROM hizmetler h
    JOIN ogrenciler o ON o.id = h.ogrenci_id
    JOIN tarifeler t ON t.id = h.tarife_id
    JOIN guzergahlar g ON g.id = t.guzergah_id
    LEFT JOIN atamalar a ON a.hizmet_id = h.id AND CURDATE() BETWEEN a.baslangic AND a.bitis
    LEFT JOIN seferler s ON s.id = a.sefer_id AND s.aktif = 1
    WHERE h.aktif = 1 AND CURDATE() BETWEEN h.baslangic AND h.bitis
    GROUP BY h.id, o.ad_soyad, t.hizmet_turu, g.guzergah_adi
    HAVING yon_sayisi < IF(t.hizmet_turu = 'gidis_donus', 2, 1)
    ORDER BY o.ad_soyad");
$son_ogrenciler = $baglanti->query('SELECT ogrenciler.id, ogrenciler.ad_soyad, ogrenciler.ogrenci_no,
    ogrenciler.sinif, okullar.okul_adi, veliler.ad_soyad AS veli_adi
    FROM ogrenciler
    INNER JOIN okullar ON ogrenciler.okul_id = okullar.id
    INNER JOIN veliler ON ogrenciler.veli_id = veliler.id
    ORDER BY ogrenciler.kayit_tarihi DESC, ogrenciler.id DESC LIMIT 5');

$ozet = [
    'ogrenciler' => ['Öğrenciler', $ogrenci_sayisi],
    'veliler' => ['Veliler', $veli_sayisi],
    'araclar' => ['Araçlar', $arac_sayisi],
    'soforler' => ['Şoförler', $sofor_sayisi],
];
$sayfa_basligi = 'Yönetici paneli';
$aktif_sayfa = 'yonetim';
require __DIR__ . '/../includes/header.php';
?>
<p class="aciklama">Servis kayıtları ve hesap özeti · <?= date('d.m.Y') ?></p>
<?php if ($yeni_basvuru): ?>
    <p class="mesaj bilgi"><a href="basvurular.php"><?= (int) $yeni_basvuru ?> yeni servis başvurusunu incele</a></p>
<?php endif; ?>
<nav class="sayilar" aria-label="Kayıt sayıları ve listeler">
    <?php foreach ($ozet as $liste => $bilgi): ?>
        <a class="kutu sayi-kutusu" href="<?= guvenli($liste) ?>.php">
            <span><?= guvenli($bilgi[0]) ?></span>
            <strong><?= (int) $bilgi[1] ?></strong>
            <svg class="simge" aria-hidden="true"><use href="assets/menu.svg#ok"/></svg>
        </a>
    <?php endforeach; ?>
</nav>
<section class="kutu">
    <div class="bolum-basligi">
        <h2>Borç ve tahsilat</h2>
        <form method="post" action="borclar.php?donem=<?= $bu_ay ?>">
            <input type="hidden" name="csrf" value="<?= guvenli($_SESSION['csrf']) ?>">
            <input type="hidden" name="islem" value="olustur">
            <input type="hidden" name="donem" value="<?= $bu_ay ?>">
            <button class="buton"><?= simge('ekle') ?> Bu ayın borçlarını oluştur</button>
        </form>
    </div>
    <div class="hesap-ozeti">
        <a href="raporlar.php?rapor=borclu">Kalan toplam borç<strong><?= para(kurus($hesap['bakiye'])) ?></strong></a>
        <a href="raporlar.php?rapor=borclu&amp;gecikmis=1">Vadesi geçen<strong><?= para(kurus($hesap['geciken'])) ?></strong></a>
        <a href="raporlar.php?rapor=tahsilat">Bu ayın tahsilatı<strong><?= para(kurus($tahsilat)) ?></strong></a>
    </div>
    <a href="borclar.php">Dönemleri ve inceleme bekleyen hizmetleri gör</a>
</section>
<?php if ($eksikler->num_rows): ?>
<section class="kutu">
    <h2>Bugün ataması eksik olanlar (<?= $eksikler->num_rows ?>)</h2>
    <?php foreach ($eksikler as $eksik): ?>
        <p><?= guvenli($eksik['ad_soyad'] . ' / ' . $eksik['guzergah_adi']) ?> ·
            <a href="atamalar.php?islem=ekle&amp;hizmet=<?= (int) $eksik['id'] ?>">Atama yap</a></p>
    <?php endforeach; ?>
</section>
<?php endif; ?>
<section class="kutu">
    <div class="bolum-basligi">
        <h2>Son eklenen öğrenciler</h2>
        <a class="buton" href="ogrenciler.php?islem=ekle"><?= simge('ekle') ?> Öğrenci ekle</a>
    </div>
    <?php if ($son_ogrenciler->num_rows === 0): ?>
        <p class="bos-liste">Henüz öğrenci kaydı yok. Önce <a href="veliler.php?islem=ekle">veli ekleyin</a>, ardından öğrenci kaydını oluşturun.</p>
    <?php else: ?>
        <div class="tablo-alani" role="region" aria-label="Son eklenen öğrenciler" tabindex="0">
            <table>
                <thead><tr><th scope="col">Öğrenci</th><th scope="col">Okul</th><th scope="col">Numara</th><th scope="col">Sınıf</th><th scope="col">Veli</th></tr></thead>
                <tbody>
                <?php while ($ogrenci = $son_ogrenciler->fetch_assoc()): ?>
                    <tr>
                        <td data-alan="Öğrenci"><a href="ogrenciler.php?islem=duzenle&amp;id=<?= guvenli($ogrenci['id']) ?>"><?= guvenli($ogrenci['ad_soyad']) ?></a></td>
                        <td data-alan="Okul"><?= guvenli($ogrenci['okul_adi']) ?></td>
                        <td data-alan="Numara"><?= guvenli($ogrenci['ogrenci_no']) ?></td>
                        <td data-alan="Sınıf"><?= guvenli($ogrenci['sinif']) ?></td>
                        <td data-alan="Veli"><?= guvenli($ogrenci['veli_adi']) ?></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
