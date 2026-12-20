<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/baglanti.php';
require_once __DIR__ . '/../includes/kurallar.php';

$islem = metin($_GET['islem'] ?? '');
$id = 0;
$hatalar = [];
$sayfa = sayfa_numarasi();
$filtreler = [];
$liste_adresi = 'hizmetler.php?' . http_build_query($filtreler + ['sayfa' => $sayfa]);
$kayit = ['ogrenci_id' => '', 'tarife_id' => '', 'baslangic' => '', 'bitis' => '', 'aktif' => '1'];

if ($islem === 'duzenle') {
    $id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    $kayit = $baglanti->execute_query('SELECT * FROM hizmetler WHERE id = ?', [$id])->fetch_assoc();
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
    $kayit['ogrenci_id'] = metin($_POST['ogrenci_id'] ?? '');
    if (!filter_var($kayit['ogrenci_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
        $hatalar['ogrenci_id'] = 'Öğrenci geçersiz.';
    }
    $kayit['tarife_id'] = metin($_POST['tarife_id'] ?? '');
    if (!filter_var($kayit['tarife_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
        $hatalar['tarife_id'] = 'Tarife / hizmet türü geçersiz.';
    }
    $kayit['baslangic'] = metin($_POST['baslangic'] ?? '');
    if (!tarih_gecerli($kayit['baslangic'])) {
        $hatalar['baslangic'] = 'Başlangıç tarihi geçersiz.';
    }
    $kayit['bitis'] = metin($_POST['bitis'] ?? '');
    if (!tarih_gecerli($kayit['bitis'])) {
        $hatalar['bitis'] = 'Bitiş tarihi geçersiz.';
    }
    $kayit['aktif'] = metin($_POST['aktif'] ?? '');
    if (!in_array($kayit['aktif'], ['1', '0'], true)) {
        $hatalar['aktif'] = 'Durum geçersiz.';
    }
    if (!$hatalar && $kayit['bitis'] < $kayit['baslangic']) {
        $hatalar['bitis'] = 'Bitiş tarihi başlangıçtan önce olamaz.';
    }

    if (!$hatalar) {
        $hata_alani = '';
        islem_baslat($baglanti);
        try {
            $eski = $baglanti->execute_query('SELECT * FROM hizmetler WHERE id = ?', [$id])->fetch_assoc();
            $tarife = $baglanti->execute_query('SELECT t.*, g.aktif
                FROM tarifeler t
                JOIN guzergahlar g ON g.id = t.guzergah_id WHERE t.id = ?',
                [$kayit['tarife_id']])->fetch_assoc();
            if (!$tarife || ($kayit['aktif'] === '1' && !$tarife['aktif'])) {
                $hata_alani = 'tarife_id';
                throw new DomainException('Aktif güzergâha ait bir tarife seçin.');
            }
            if ($kayit['baslangic'] < $tarife['baslangic'] || $kayit['bitis'] > $tarife['bitis']) {
                $hata_alani = $kayit['baslangic'] < $tarife['baslangic'] ? 'baslangic' : 'bitis';
                throw new DomainException('Hizmet tarihleri tarifenin geçerlilik aralığında olmalıdır.');
            }
            if ($kayit['aktif'] === '0' && $kayit['bitis'] > date('Y-m-d')) {
                $hata_alani = 'bitis';
                throw new DomainException('Pasif hizmetin bitişi gelecek tarih olamaz.');
            }
            if ($baglanti->execute_query('SELECT id
                FROM hizmetler
                WHERE id <> ?
                AND ogrenci_id = ?
                AND baslangic <= ?
                AND bitis >= ? LIMIT 1',
                [$id, $kayit['ogrenci_id'], $kayit['bitis'], $kayit['baslangic']])->num_rows) {
                $hata_alani = $id ? 'bitis' : 'baslangic';
                throw new DomainException('Öğrencinin hizmet tarihleri çakışamaz.');
            }
            if ($eski) {
                foreach (['ogrenci_id', 'tarife_id', 'baslangic'] as $alan) {
                    if ($eski[$alan] != $kayit[$alan]) {
                        throw new DomainException('Hizmetin öğrenci, tarife ve başlangıcı geçmişi korumak için değiştirilemez. Eski hizmeti bitirip yeni dönem açın.');
                    }
                }
                if ($baglanti->execute_query('SELECT id
                    FROM atamalar
                    WHERE hizmet_id = ?
                    AND bitis > ? LIMIT 1',
                    [$id, $kayit['bitis']])->num_rows) {
                    $hata_alani = 'bitis';
                    throw new DomainException('Önce hizmetin atamalarını aynı tarihte bitirin.');
                }
            }

            if ($islem === 'duzenle') {
                $baglanti->execute_query('UPDATE hizmetler SET bitis = ?, aktif = ? WHERE id = ?',
                    [$kayit['bitis'], $kayit['aktif'], $id]);
            } else {
                $baglanti->execute_query('INSERT INTO hizmetler (ogrenci_id, tarife_id, baslangic, bitis, aktif)
                    VALUES (?, ?, ?, ?, ?)',
                    [$kayit['ogrenci_id'], $kayit['tarife_id'], $kayit['baslangic'], $kayit['bitis'], $kayit['aktif']]);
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
    $ogrenciler = $baglanti->query("SELECT o.id, CONCAT(o.ad_soyad, ' / ', k.okul_adi, ' / ', o.ogrenci_no) AS ad
        FROM ogrenciler o
        JOIN okullar k ON k.id = o.okul_id
        ORDER BY o.ad_soyad")->fetch_all(MYSQLI_ASSOC);
    $tarifeler = $baglanti->query("SELECT t.id, g.guzergah_adi, t.hizmet_turu, t.ucret, t.baslangic, t.bitis
        FROM tarifeler t
        JOIN guzergahlar g ON g.id = t.guzergah_id
        ORDER BY t.baslangic DESC")->fetch_all(MYSQLI_ASSOC);
    $kayitlar_hazir = $ogrenciler && $tarifeler;
} else {
    $kayitlar_hazir = $baglanti->query('SELECT EXISTS(SELECT 1 FROM ogrenciler)
        AND EXISTS(SELECT 1 FROM tarifeler)')->fetch_row()[0];
}

$toplam = (int) $baglanti->query('SELECT COUNT(*) FROM hizmetler')->fetch_row()[0];
require __DIR__ . '/../includes/sayfalama.php';
$kayitlar = $baglanti->execute_query("SELECT h.*, o.ad_soyad, g.guzergah_adi, t.hizmet_turu, t.ucret, CASE WHEN NOT h.aktif THEN 'Pasif' WHEN h.bitis < CURDATE() THEN 'Bitti' WHEN h.baslangic > CURDATE() THEN 'Planlandı' ELSE 'Aktif' END AS durum
    FROM hizmetler h
    JOIN ogrenciler o ON o.id = h.ogrenci_id
    JOIN tarifeler t ON t.id = h.tarife_id
    JOIN guzergahlar g ON g.id = t.guzergah_id
    ORDER BY h.baslangic DESC, h.id DESC
    LIMIT 20 OFFSET ?", [$atla]);
$tur_adlari = ['gidis' => 'Gidiş', 'donus' => 'Dönüş', 'gidis_donus' => 'Gidiş dönüş'];
$sayfa_basligi = 'Servis hizmetleri';
$aktif_sayfa = 'hizmetler';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/form_hatalari.php';
?>
<p class="aciklama">Hizmeti bitirmek için önce atamaların bitişini düzenleyin. Mevcut borçlar korunur. Tutar değişecekse ödeme geçmişinden gerekçeli düzeltme yapın.</p>
<?php if (!$kayitlar_hazir): ?>
    <p class="mesaj bilgi">Hizmet açmak için önce <a href="ogrenciler.php">öğrenci</a> ve <a href="tarifeler.php">ücret tarifesi</a> kaydedin.</p>
<?php elseif ($form_acik): ?>
    <section class="kutu kayit-formu">
        <h2><?= $islem === 'ekle' ? 'Hizmet ekle' : 'Hizmet bitişini ve durumunu düzenle' ?></h2>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= guvenli($_SESSION['csrf']) ?>">
            <div class="form-satiri">
                <div class="alan">
                    <label for="ogrenci_id">Öğrenci</label>
                    <select name="ogrenci_id" id="ogrenci_id" <?= hata_bilgisi($hatalar, 'ogrenci_id') ?> required>
                        <?php if (!$id): ?><option value="">Seçin</option><?php endif; ?>
                        <?php foreach ($ogrenciler as $secenek): ?>
                            <?php if ($id && $kayit['ogrenci_id'] != $secenek['id']) continue; ?>
                            <option value="<?= (int) $secenek['id'] ?>" <?= $kayit['ogrenci_id'] == $secenek['id'] ? 'selected' : '' ?>><?= guvenli($secenek['ad']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="alan">
                    <label for="tarife_id">Tarife / hizmet türü</label>
                    <select name="tarife_id" id="tarife_id" <?= hata_bilgisi($hatalar, 'tarife_id') ?> required>
                        <?php if (!$id): ?><option value="">Seçin</option><?php endif; ?>
                        <?php foreach ($tarifeler as $secenek): ?>
                            <?php if ($id && $kayit['tarife_id'] != $secenek['id']) continue; ?>
                            <option value="<?= (int) $secenek['id'] ?>" <?= $kayit['tarife_id'] == $secenek['id'] ? 'selected' : '' ?>>
                                <?= guvenli($secenek['guzergah_adi']) ?> / <?= $tur_adlari[$secenek['hizmet_turu']] ?> /
                                <?= para(kurus($secenek['ucret'])) ?> /
                                <?= date('d.m.Y', strtotime($secenek['baslangic'])) ?> – <?= date('d.m.Y', strtotime($secenek['bitis'])) ?>
                            </option>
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
                <div class="alan">
                    <label for="aktif">Durum</label>
                    <select name="aktif" id="aktif" <?= hata_bilgisi($hatalar, 'aktif') ?> required>
                        <option value="">Seçin</option>
                        <option value="1" <?= (string) $kayit['aktif'] === '1' ? 'selected' : '' ?>>Aktif</option>
                        <option value="0" <?= (string) $kayit['aktif'] === '0' ? 'selected' : '' ?>>Pasif</option>
                    </select>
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
            <h2>Hizmet listesi</h2>
            <p class="liste-bilgisi"><?= $toplam ?> kayıt listeleniyor.</p>
        </div>
        <?php if ($kayitlar_hazir && $islem !== 'ekle'): ?>
            <a class="buton" href="<?= guvenli($liste_adresi) ?>&amp;islem=ekle"><?= simge('ekle') ?> Hizmet ekle</a>
        <?php endif; ?>
    </div>
    <?php if (!$kayitlar->num_rows): ?>
        <p class="bos-liste">Henüz kayıt yok.</p>
    <?php else: ?>
        <div class="tablo-alani" role="region" aria-label="Hizmet listesi" tabindex="0">
            <table>
                <thead><tr><th scope="col">Öğrenci</th><th scope="col">Güzergâh</th><th scope="col">Tür</th><th scope="col" class="tutar">Aylık ücret</th><th scope="col">Tarih aralığı</th><th scope="col">Durum</th><th scope="col">İşlem</th></tr></thead>
                <tbody>
                    <?php foreach ($kayitlar as $satir): ?>
                        <tr>
                            <td data-alan="Öğrenci"><?= guvenli($satir['ad_soyad']) ?></td>
                            <td data-alan="Güzergâh"><?= guvenli($satir['guzergah_adi']) ?></td>
                            <td data-alan="Tür"><?= guvenli($tur_adlari[$satir['hizmet_turu']]) ?></td>
                            <td data-alan="Aylık ücret" class="tutar"><?= para(kurus($satir['ucret'])) ?></td>
                            <td data-alan="Tarih aralığı" class="tarihler">
                                <div>
                                    <span><?= date('d.m.Y', strtotime($satir['baslangic'])) ?> –</span>
                                    <span><?= date('d.m.Y', strtotime($satir['bitis'])) ?></span>
                                </div>
                            </td>
                            <td data-alan="Durum"><span class="durum <?= $satir['durum'] === 'Aktif' ? 'aktif' : '' ?>"><?= guvenli($satir['durum']) ?></span></td>
                            <td data-alan="İşlem">
                                <div class="satir-islemleri">
                                    <a class="duzenle" href="<?= guvenli($liste_adresi) ?>&amp;islem=duzenle&amp;id=<?= (int) $satir['id'] ?>"
                                        aria-label="Düzenle · <?= guvenli($satir['ad_soyad'] . ' / ' . $satir['guzergah_adi'] . ' / ' . date('d.m.Y', strtotime($satir['baslangic']))) ?>">
                                        <?= simge('duzenle') ?> Düzenle
                                    </a>
                                    <?php if ($satir['aktif']): ?>
                                        <a href="atamalar.php?islem=ekle&amp;hizmet=<?= (int) $satir['id'] ?>">
                                            <?= $satir['durum'] === 'Bitti' ? 'Geçmiş atama' : 'Atama yap' ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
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
