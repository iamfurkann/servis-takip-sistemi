<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/baglanti.php';
require_once __DIR__ . '/../includes/kurallar.php';

$islem = metin($_GET['islem'] ?? '');
$id = 0;
$hatalar = [];
$sayfa = sayfa_numarasi();
$filtreler = [];
$liste_adresi = 'atamalar.php?' . http_build_query($filtreler + ['sayfa' => $sayfa]);
$kayit = ['hizmet_id' => '', 'sefer_id' => '', 'guzergah_durak_id' => '', 'baslangic' => '', 'bitis' => ''];

if ($islem === 'ekle') {
    $kayit['hizmet_id'] = filter_var($_GET['hizmet'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
}
if ($islem === 'duzenle') {
    $id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    $kayit = $baglanti->execute_query('SELECT * FROM atamalar WHERE id = ?', [$id])->fetch_assoc();
    if (!$kayit) {
        http_response_code(404);
        exit('Kayıt bulunamadı.');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol();
    if (!in_array($islem, ['ekle', 'duzenle'], true)) {
        http_response_code(400);
        exit('Geçersiz işlem.');
    }
    $kayit['hizmet_id'] = metin($_POST['hizmet_id'] ?? '');
    if (!filter_var($kayit['hizmet_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
        $hatalar['hizmet_id'] = 'Öğrenci / hizmet geçersiz.';
    }
    $kayit['sefer_id'] = metin($_POST['sefer_id'] ?? '');
    if (!filter_var($kayit['sefer_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
        $hatalar['sefer_id'] = 'Sefer geçersiz.';
    }
    $kayit['guzergah_durak_id'] = metin($_POST['guzergah_durak_id'] ?? '');
    if (!filter_var($kayit['guzergah_durak_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
        $hatalar['guzergah_durak_id'] = 'Güzergâh / durak geçersiz.';
    }
    $kayit['baslangic'] = metin($_POST['baslangic'] ?? '');
    if (!tarih_gecerli($kayit['baslangic'])) {
        $hatalar['baslangic'] = 'Başlangıç tarihi geçersiz.';
    }
    $kayit['bitis'] = metin($_POST['bitis'] ?? '');
    if (!tarih_gecerli($kayit['bitis'])) {
        $hatalar['bitis'] = 'Bitiş tarihi geçersiz.';
    }
    if (!$hatalar && $kayit['bitis'] < $kayit['baslangic']) {
        $hatalar['bitis'] = 'Bitiş tarihi başlangıçtan önce olamaz.';
    }

    if (!$hatalar) {
        $hata_alani = '';
        islem_baslat($baglanti);
        try {
            $eski = $baglanti->execute_query('SELECT * FROM atamalar WHERE id = ?', [$id])->fetch_assoc();
            $hizmet = $baglanti->execute_query('SELECT h.*, t.guzergah_id, t.hizmet_turu
                FROM hizmetler h
                JOIN tarifeler t ON t.id = h.tarife_id WHERE h.id = ?',
                [$kayit['hizmet_id']])->fetch_assoc();
            $sefer = $baglanti->execute_query('SELECT s.*, a.kapasite, a.aktif AS arac_aktif, f.aktif AS sofor_aktif, g.aktif AS guzergah_aktif
                FROM seferler s
                JOIN araclar a ON a.id = s.arac_id
                JOIN soforler f ON f.id = s.sofor_id
                JOIN guzergahlar g ON g.id = s.guzergah_id
                WHERE s.id = ?',
                [$kayit['sefer_id']])->fetch_assoc();
            $durak = $baglanti->execute_query('SELECT *
                FROM guzergah_duraklari WHERE id = ?',
                [$kayit['guzergah_durak_id']])->fetch_assoc();
            if (!$hizmet || !$sefer || !$durak) {
                throw new DomainException('Hizmet, sefer ve durak kayıtlı olmalıdır.');
            }
            if (!$eski && (!$hizmet['aktif'] || !$sefer['aktif'] || !$sefer['arac_aktif'] || !$sefer['sofor_aktif'] || !$sefer['guzergah_aktif'])) {
                throw new DomainException('Aktif hizmet ve sefer seçin.');
            }
            if ($durak['guzergah_id'] != $sefer['guzergah_id'] || $hizmet['guzergah_id'] != $sefer['guzergah_id']) {
                $hata_alani = 'guzergah_durak_id';
                throw new DomainException('Durak, hizmet ve sefer aynı güzergâhta olmalıdır.');
            }
            if ($hizmet['hizmet_turu'] !== 'gidis_donus' && $hizmet['hizmet_turu'] !== $sefer['yon']) {
                $hata_alani = 'sefer_id';
                throw new DomainException('Sefer yönü hizmet türüne uymuyor.');
            }
            $ilk_gun = max($hizmet['baslangic'], $sefer['baslangic']);
            $son_gun = min($hizmet['bitis'], $sefer['bitis']);
            if ($kayit['baslangic'] < $ilk_gun || $kayit['bitis'] > $son_gun) {
                $hata_alani = $kayit['baslangic'] < $ilk_gun ? 'baslangic' : 'bitis';
                throw new DomainException('Atama tarihleri hizmet ve sefer tarihleri içinde olmalıdır.');
            }
            if ($eski) {
                foreach (['hizmet_id', 'sefer_id', 'guzergah_durak_id', 'baslangic'] as $alan) {
                    if ($eski[$alan] != $kayit[$alan]) {
                        throw new DomainException('Atama geçmişi korunur. Bitişi düzenleyip yeni atama oluşturun.');
                    }
                }
                if ((!$hizmet['aktif'] || !$sefer['aktif']) && $kayit['bitis'] > $eski['bitis']) {
                    $hata_alani = 'bitis';
                    throw new DomainException('Pasif kayıtların ataması uzatılamaz.');
                }
            }
            // Bir gün için bir gidiş ve bir dönüş ataması olabilir.
            $cakisma = $baglanti->execute_query('SELECT a.id
                FROM atamalar a
                JOIN hizmetler h ON h.id = a.hizmet_id
                JOIN seferler s ON s.id = a.sefer_id
                WHERE a.id <> ?
                AND h.ogrenci_id = ?
                AND s.yon = ?
                AND a.baslangic <= ?
                AND a.bitis >= ? LIMIT 1',
                [$id, $hizmet['ogrenci_id'], $sefer['yon'], $kayit['bitis'], $kayit['baslangic']]);
            if ($cakisma->num_rows) {
                $hata_alani = $id ? 'bitis' : 'baslangic';
                throw new DomainException('Öğrencinin aynı yönde çakışan ataması var.');
            }
            if (sefer_dolulugu($baglanti, $kayit['sefer_id'], $id, $kayit['baslangic'], $kayit['bitis']) > $sefer['kapasite']) {
                $hata_alani = $id ? 'bitis' : 'sefer_id';
                throw new DomainException('Seçilen tarih aralığında araç kapasitesi dolu.');
            }

            if ($islem === 'duzenle') {
                $baglanti->execute_query('UPDATE atamalar SET bitis = ? WHERE id = ?', [$kayit['bitis'], $id]);
            } else {
                $baglanti->execute_query('INSERT INTO atamalar (hizmet_id, sefer_id, guzergah_durak_id, baslangic, bitis)
                    VALUES (?, ?, ?, ?, ?)',
                    [$kayit['hizmet_id'], $kayit['sefer_id'], $kayit['guzergah_durak_id'], $kayit['baslangic'], $kayit['bitis']]);
            }
            $baglanti->commit();
            $_SESSION['basari'] = 'İşlem başarıyla tamamlandı.';
            header('Location: ' . $liste_adresi, true, 303);
            exit;
        } catch (DomainException $hata) {
            $baglanti->rollback();
            $hatalar[$hata_alani] = $hata->getMessage();
        } catch (mysqli_sql_exception $hata) {
            $baglanti->rollback();
            if (in_array($hata->getCode(), [1062, 1452, 3819])) {
                $hatalar[] = 'Tekrarlanan veya ilişkisi geçersiz kayıt. Seçimleri kontrol edin.';
            } else {
                throw $hata;
            }
        }
    }
}

$form_acik = in_array($islem, ['ekle', 'duzenle'], true);
if ($form_acik) {
    $hizmetler = $baglanti->execute_query("SELECT h.id, t.guzergah_id, t.hizmet_turu,
            CONCAT(IF(h.bitis < CURDATE(), 'Geçmiş · ', ''), o.ad_soyad, ' / ', k.okul_adi, ' / ',
            o.ogrenci_no, ' / ', g.guzergah_adi, ' / ',
            CASE t.hizmet_turu WHEN 'gidis' THEN 'Gidiş' WHEN 'donus' THEN 'Dönüş' ELSE 'Gidiş dönüş' END,
            ' / ', DATE_FORMAT(h.baslangic, '%d.%m.%Y'), ' – ', DATE_FORMAT(h.bitis, '%d.%m.%Y')) AS ad
        FROM hizmetler h
        JOIN ogrenciler o ON o.id = h.ogrenci_id
        JOIN okullar k ON k.id = o.okul_id
        JOIN tarifeler t ON t.id = h.tarife_id
        JOIN guzergahlar g ON g.id = t.guzergah_id
        WHERE (h.aktif = 1 AND ? = 0) OR h.id = ?
        ORDER BY h.bitis < CURDATE(), o.ad_soyad, h.baslangic DESC", [$id, $id ? $kayit['hizmet_id'] : 0]);
    $seferler = $baglanti->execute_query("SELECT s.id, s.guzergah_id, s.yon,
            CONCAT(g.guzergah_adi, ' / ', IF(s.yon='gidis','Gidiş','Dönüş'), ' / ',
            TIME_FORMAT(s.baslangic_saati, '%H:%i'), ' / ', a.plaka, ' / ',
            DATE_FORMAT(s.baslangic, '%d.%m.%Y'), ' – ', DATE_FORMAT(s.bitis, '%d.%m.%Y')) AS ad
        FROM seferler s
        JOIN guzergahlar g ON g.id = s.guzergah_id
        JOIN araclar a ON a.id = s.arac_id
        WHERE (s.aktif = 1 AND ? = 0) OR s.id = ?
        ORDER BY s.bitis < CURDATE(), g.guzergah_adi, s.baslangic_saati", [$id, $id ? $kayit['sefer_id'] : 0]);
    $duraklar = $baglanti->query("SELECT gd.id, gd.guzergah_id,
            CONCAT(g.guzergah_adi, ' / ', gd.sira, '. ', d.durak_adi) AS ad
        FROM guzergah_duraklari gd
        JOIN guzergahlar g ON g.id = gd.guzergah_id
        JOIN duraklar d ON d.id = gd.durak_id
        ORDER BY g.guzergah_adi, gd.sira");
    $kayitlar_hazir = $hizmetler->num_rows && $seferler->num_rows && $duraklar->num_rows;
} else {
    $kayitlar_hazir = $baglanti->query('SELECT EXISTS(SELECT 1 FROM hizmetler WHERE aktif = 1)
        AND EXISTS(SELECT 1 FROM seferler WHERE aktif = 1)
        AND EXISTS(SELECT 1 FROM guzergah_duraklari)')->fetch_row()[0];
}

$toplam = (int) $baglanti->query('SELECT COUNT(*) FROM atamalar')->fetch_row()[0];
require __DIR__ . '/../includes/sayfalama.php';
$kayitlar = $baglanti->execute_query("SELECT a.*, o.ad_soyad, g.guzergah_adi, s.yon, d.durak_adi, r.plaka
    FROM atamalar a
    JOIN hizmetler h ON h.id = a.hizmet_id
    JOIN ogrenciler o ON o.id = h.ogrenci_id
    JOIN seferler s ON s.id = a.sefer_id
    JOIN guzergahlar g ON g.id = s.guzergah_id
    JOIN araclar r ON r.id = s.arac_id
    JOIN guzergah_duraklari gd ON gd.id = a.guzergah_durak_id
    JOIN duraklar d ON d.id = gd.durak_id ORDER BY a.baslangic DESC, o.ad_soyad, a.id DESC
    LIMIT 20 OFFSET ?", [$atla]);
$sayfa_basligi = 'Öğrenci servis atamaları';
$aktif_sayfa = 'atamalar';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/form_hatalari.php';
?>
<p class="aciklama">Başlangıç ve bitiş günleri atamaya dâhildir. Gidiş ve dönüş için ayrı atama yapın. Kapasite seçilen tarihlerde birlikte yolculuk eden öğrencilerden hesaplanır.</p>
<?php if (!$kayitlar_hazir): ?>
    <p class="mesaj bilgi">Önce <a href="hizmetler.php">hizmet</a>, <a href="seferler.php">sefer</a> ve <a href="guzergah_duraklari.php">durak sırası</a> kayıtlarını tamamlayın.</p>
<?php elseif ($form_acik): ?>
    <section class="kutu kayit-formu">
        <h2><?= $islem === 'ekle' ? 'Atama ekle' : 'Atamanın bitiş tarihini düzenle' ?></h2>
        <?php if (!$id): ?>
            <p>Önce <a href="hizmetler.php">hizmeti</a> seçin. Aynı güzergâhtaki <a href="seferler.php">seferi</a> ve <a href="guzergah_duraklari.php">durağı</a> kullanın.</p>
        <?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= guvenli($_SESSION['csrf']) ?>">
            <div class="form-satiri">
                <div class="alan tam-satir">
                    <label for="hizmet_id">Öğrenci / hizmet</label>
                    <select name="hizmet_id" id="hizmet_id" <?= hata_bilgisi($hatalar, 'hizmet_id') ?> required>
                        <?php if (!$id): ?><option value="">Seçin</option><?php endif; ?>
                        <?php foreach ($hizmetler as $secenek): ?>
                            <option value="<?= (int) $secenek['id'] ?>" data-guzergah="<?= (int) $secenek['guzergah_id'] ?>"
                                data-tur="<?= guvenli($secenek['hizmet_turu']) ?>"
                                <?= $kayit['hizmet_id'] == $secenek['id'] ? 'selected' : '' ?>><?= guvenli($secenek['ad']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="alan">
                    <label for="sefer_id">Sefer</label>
                    <select name="sefer_id" id="sefer_id" <?= hata_bilgisi($hatalar, 'sefer_id') ?> required>
                        <?php if (!$id): ?><option value="">Seçin</option><?php endif; ?>
                        <?php foreach ($seferler as $secenek): ?>
                            <option value="<?= (int) $secenek['id'] ?>" data-guzergah="<?= (int) $secenek['guzergah_id'] ?>"
                                data-yon="<?= guvenli($secenek['yon']) ?>"
                                <?= $kayit['sefer_id'] == $secenek['id'] ? 'selected' : '' ?>><?= guvenli($secenek['ad']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="alan">
                    <label for="guzergah_durak_id">Güzergâh / durak</label>
                    <select name="guzergah_durak_id" id="guzergah_durak_id" <?= hata_bilgisi($hatalar, 'guzergah_durak_id') ?> required>
                        <?php if (!$id): ?><option value="">Seçin</option><?php endif; ?>
                        <?php foreach ($duraklar as $secenek): ?>
                            <?php if ($id && $kayit['guzergah_durak_id'] != $secenek['id']) continue; ?>
                            <option value="<?= (int) $secenek['id'] ?>" data-guzergah="<?= (int) $secenek['guzergah_id'] ?>"
                                <?= $kayit['guzergah_durak_id'] == $secenek['id'] ? 'selected' : '' ?>><?= guvenli($secenek['ad']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="alan">
                    <label for="baslangic">Başlangıç tarihi</label>
                    <input id="baslangic" <?= hata_bilgisi($hatalar, 'baslangic') ?> name="baslangic" type="date" value="<?= guvenli($kayit['baslangic']) ?>" <?= $id ? 'readonly' : 'required' ?>>
                </div>
                <div class="alan">
                    <label for="bitis">Bitiş tarihi</label>
                    <input id="bitis" <?= hata_bilgisi($hatalar, 'bitis') ?> name="bitis" type="date" value="<?= guvenli($kayit['bitis']) ?>" required>
                </div>
            </div>
            <div class="islemler">
                <button type="submit" class="buton"><?= simge('kaydet') ?> Kaydet</button>
                <a class="buton ikincil" href="<?= guvenli($liste_adresi) ?>">Vazgeç</a>
            </div>
        </form>
    </section>
<?php endif; ?>
<section class="kutu">
    <div class="bolum-basligi">
        <div class="liste-basligi">
            <h2>Atama listesi</h2>
            <p class="liste-bilgisi"><?= $toplam ?> kayıt listeleniyor.</p>
        </div>
        <?php if ($kayitlar_hazir && $islem !== 'ekle'): ?>
            <a class="buton" href="<?= guvenli($liste_adresi) ?>&amp;islem=ekle"><?= simge('ekle') ?> Atama ekle</a>
        <?php endif; ?>
    </div>
    <?php if (!$kayitlar->num_rows): ?>
        <p class="bos-liste">Henüz kayıt yok.</p>
    <?php else: ?>
        <div class="tablo-alani" role="region" aria-label="Atama listesi" tabindex="0">
            <table>
                <thead><tr><th scope="col">Öğrenci</th><th scope="col">Güzergâh</th><th scope="col">Yön</th><th scope="col">Araç</th><th scope="col">Durak</th><th scope="col">Tarih aralığı</th><th scope="col">İşlem</th></tr></thead>
                <tbody>
                    <?php foreach ($kayitlar as $satir): ?>
                        <tr>
                            <td data-alan="Öğrenci"><?= guvenli($satir['ad_soyad']) ?></td>
                            <td data-alan="Güzergâh"><?= guvenli($satir['guzergah_adi']) ?></td>
                            <td data-alan="Yön"><?= $satir['yon'] === 'gidis' ? 'Gidiş' : 'Dönüş' ?></td>
                            <td data-alan="Araç"><?= guvenli($satir['plaka']) ?></td>
                            <td data-alan="Durak"><?= guvenli($satir['durak_adi']) ?></td>
                            <td data-alan="Tarih aralığı" class="tarihler">
                                <div>
                                    <span><?= date('d.m.Y', strtotime($satir['baslangic'])) ?> –</span>
                                    <span><?= date('d.m.Y', strtotime($satir['bitis'])) ?></span>
                                </div>
                            </td>
                            <td data-alan="İşlem">
                                <a class="duzenle" href="<?= guvenli($liste_adresi) ?>&amp;islem=duzenle&amp;id=<?= (int) $satir['id'] ?>"
                                    aria-label="Düzenle · <?= guvenli($satir['ad_soyad'] . ' / ' . $satir['durak_adi'] . ' / ' . ($satir['yon'] === 'gidis' ? 'Gidiş' : 'Dönüş') . ' / ' . date('d.m.Y', strtotime($satir['baslangic']))) ?>">
                                    <?= simge('duzenle') ?> Düzenle
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php sayfa_baglantilari($sayfa, $son_sayfa, $filtreler); ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
