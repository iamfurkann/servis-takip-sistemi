<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/baglanti.php';

$ogrenci_sayisi = $baglanti->query('SELECT COUNT(*) AS toplam FROM ogrenciler')->fetch_assoc()['toplam'];
$veli_sayisi = $baglanti->query('SELECT COUNT(*) AS toplam FROM veliler')->fetch_assoc()['toplam'];
$son_ogrenciler = $baglanti->query('SELECT ogrenciler.id, ogrenciler.ad_soyad, ogrenciler.ogrenci_no,
    ogrenciler.sinif, okullar.okul_adi, veliler.ad_soyad AS veli_adi
    FROM ogrenciler
    INNER JOIN okullar ON ogrenciler.okul_id = okullar.id
    INNER JOIN veliler ON ogrenciler.veli_id = veliler.id
    ORDER BY ogrenciler.kayit_tarihi DESC, ogrenciler.id DESC LIMIT 5');

$sayfa_basligi = 'Ana sayfa';
$aktif_sayfa = 'panel';
require __DIR__ . '/../includes/header.php';
?>
<p class="aciklama">Öğrenci ve veli kayıtlarının genel durumu.</p>
<div class="sayilar">
    <section class="kutu sayi-kutusu">
        <h2>Toplam öğrenci</h2>
        <p class="sayi"><?= guvenli($ogrenci_sayisi) ?></p>
        <a href="ogrenciler.php">Öğrenci kayıtlarına git</a>
    </section>
    <section class="kutu sayi-kutusu">
        <h2>Toplam veli</h2>
        <p class="sayi"><?= guvenli($veli_sayisi) ?></p>
        <a href="veliler.php">Veli kayıtlarına git</a>
    </section>
</div>
<section class="kutu">
    <div class="bolum-basligi">
        <h2>Son eklenen öğrenciler</h2>
        <a class="buton" href="ogrenciler.php?islem=ekle">Öğrenci ekle</a>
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
                        <td><a href="ogrenciler.php?islem=duzenle&amp;id=<?= guvenli($ogrenci['id']) ?>"><?= guvenli($ogrenci['ad_soyad']) ?></a></td>
                        <td><?= guvenli($ogrenci['okul_adi']) ?></td>
                        <td><?= guvenli($ogrenci['ogrenci_no']) ?></td>
                        <td><?= guvenli($ogrenci['sinif']) ?></td>
                        <td><?= guvenli($ogrenci['veli_adi']) ?></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
