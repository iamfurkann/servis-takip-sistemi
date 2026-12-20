<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/baglanti.php';
require_once __DIR__ . '/../includes/kurallar.php';

$islem = metin($_GET['islem'] ?? '');
$id = 0;
$hatalar = [];
$filtre = filter_var($_GET['sofor'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$sayfa = sayfa_numarasi();
$filtreler = ['sofor' => $filtre];
$liste_adresi = 'seferler.php?' . http_build_query($filtreler + ['sayfa' => $sayfa]);
$kayit = ['arac_id' => '', 'sofor_id' => '', 'guzergah_id' => '', 'yon' => '', 'baslangic_saati' => '', 'bitis_saati' => '', 'baslangic' => '', 'bitis' => '', 'aktif' => '1'];

if ($islem === 'ekle' && $filtre) $kayit['sofor_id'] = $filtre;
if ($islem === 'duzenle') {
    $id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    $kayit = $baglanti->execute_query('SELECT * FROM seferler WHERE id = ?', [$id])->fetch_assoc();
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
    $kayit['arac_id'] = metin($_POST['arac_id'] ?? '');
    if (!filter_var($kayit['arac_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
        $hatalar['arac_id'] = 'Araç geçersiz.';
    }
    $kayit['sofor_id'] = metin($_POST['sofor_id'] ?? '');
    if (!filter_var($kayit['sofor_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
        $hatalar['sofor_id'] = 'Şoför geçersiz.';
    }
    $kayit['guzergah_id'] = metin($_POST['guzergah_id'] ?? '');
    if (!filter_var($kayit['guzergah_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
        $hatalar['guzergah_id'] = 'Güzergâh geçersiz.';
    }
    $kayit['yon'] = metin($_POST['yon'] ?? '');
    if (!in_array($kayit['yon'], ['gidis', 'donus'], true)) {
        $hatalar['yon'] = 'Yön geçersiz.';
    }
    $kayit['baslangic_saati'] = metin($_POST['baslangic_saati'] ?? '');
    if (!preg_match('/\A(?:[01][0-9]|2[0-3]):[0-5][0-9]\z/', $kayit['baslangic_saati'])) {
        $hatalar['baslangic_saati'] = 'Başlangıç saati geçersiz.';
    }
    $kayit['bitis_saati'] = metin($_POST['bitis_saati'] ?? '');
    if (!preg_match('/\A(?:[01][0-9]|2[0-3]):[0-5][0-9]\z/', $kayit['bitis_saati'])) {
        $hatalar['bitis_saati'] = 'Bitiş saati geçersiz.';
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
    if (!$hatalar && $kayit['bitis_saati'] <= $kayit['baslangic_saati']) {
        $hatalar['bitis_saati'] = 'Bitiş saati aynı gün içinde başlangıçtan sonra olmalıdır.';
    }

    if (!$hatalar) {
        $hata_alani = '';
        islem_baslat($baglanti);
        try {
            $eski = $baglanti->execute_query('SELECT * FROM seferler WHERE id = ?', [$id])->fetch_assoc();
            $arac = $baglanti->execute_query('SELECT * FROM araclar WHERE id = ?', [$kayit['arac_id']])->fetch_assoc();
            $sofor = $baglanti->execute_query('SELECT *
                FROM soforler WHERE id = ?',
                [$kayit['sofor_id']])->fetch_assoc();
            $guzergah = $baglanti->execute_query('SELECT *
                FROM guzergahlar WHERE id = ?',
                [$kayit['guzergah_id']])->fetch_assoc();
            if (!$arac || !$sofor || !$guzergah) {
                throw new DomainException('Araç, şoför ve güzergâh kayıtlı olmalıdır.');
            }
            if ($kayit['aktif'] === '1' && (!$arac['aktif'] || !$sofor['aktif'] || !$guzergah['aktif'])) {
                throw new DomainException('Aktif araç, şoför ve güzergâh seçin.');
            }
            if ($eski && $baglanti->execute_query('SELECT id
                FROM atamalar WHERE sefer_id = ? LIMIT 1',
                [$id])->num_rows) {
                foreach (['arac_id', 'sofor_id', 'guzergah_id', 'yon', 'baslangic'] as $alan) {
                    if ($eski[$alan] != $kayit[$alan]) {
                        $hata_alani = $alan;
                        throw new DomainException('Ataması bulunan seferin temel bilgileri değiştirilemez. Yeni dönem için yeni sefer açın.');
                    }
                }
                if (substr($eski['baslangic_saati'], 0, 5) !== $kayit['baslangic_saati'] || substr($eski['bitis_saati'], 0, 5) !== $kayit['bitis_saati']) {
                    $hata_alani = 'baslangic_saati';
                    throw new DomainException('Ataması olan seferin saatini değiştiremezsiniz.');
                }
                if ($baglanti->execute_query('SELECT id
                    FROM atamalar
                    WHERE sefer_id = ?
                    AND (bitis > ? OR (? = 0
                    AND bitis >= CURDATE())) LIMIT 1',
                    [$id, $kayit['bitis'], $kayit['aktif']])->num_rows) {
                    throw new DomainException('Önce seferin devam eden atamalarını bitirin.');
                }
            }
            if ($kayit['aktif'] === '1') {
                // Bir seferin bittiği saatte diğeri başlayabilir.
                $cakisma = $baglanti->execute_query('SELECT id
                    FROM seferler
                    WHERE id <> ?
                    AND aktif = 1
                    AND (arac_id = ? OR sofor_id = ?)
                    AND baslangic <= ?
                    AND bitis >= ?
                    AND baslangic_saati < ?
                    AND bitis_saati > ? LIMIT 1',
                    [$id, $kayit['arac_id'], $kayit['sofor_id'], $kayit['bitis'], $kayit['baslangic'], $kayit['bitis_saati'], $kayit['baslangic_saati']]);
                if ($cakisma->num_rows) {
                    $hata_alani = 'baslangic_saati';
                    throw new DomainException('Araç veya şoför aynı tarih ve saatlerde başka seferde.');
                }
            }

            if ($islem === 'duzenle') {
                $baglanti->execute_query('UPDATE seferler
                    SET arac_id = ?, sofor_id = ?, guzergah_id = ?, yon = ?, baslangic_saati = ?, bitis_saati = ?, baslangic = ?, bitis = ?, aktif = ?
                    WHERE id = ?',
                    [$kayit['arac_id'], $kayit['sofor_id'], $kayit['guzergah_id'], $kayit['yon'], $kayit['baslangic_saati'], $kayit['bitis_saati'], $kayit['baslangic'], $kayit['bitis'], $kayit['aktif'], $id]);
            } else {
                $baglanti->execute_query('INSERT INTO seferler (arac_id, sofor_id, guzergah_id, yon, baslangic_saati, bitis_saati, baslangic, bitis, aktif)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [$kayit['arac_id'], $kayit['sofor_id'], $kayit['guzergah_id'], $kayit['yon'], $kayit['baslangic_saati'], $kayit['bitis_saati'], $kayit['baslangic'], $kayit['bitis'], $kayit['aktif']]);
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

$soforler = $baglanti->query("SELECT id, ad_soyad AS ad
    FROM soforler ORDER BY ad_soyad")->fetch_all(MYSQLI_ASSOC);
$form_acik = in_array($islem, ['ekle', 'duzenle'], true);
if ($form_acik) {
    $araclar = $baglanti->query("SELECT id, CONCAT(plaka, ' / ' , kapasite, ' kişi') AS ad
        FROM araclar ORDER BY plaka")->fetch_all(MYSQLI_ASSOC);
    $guzergahlar = $baglanti->query("SELECT id, guzergah_adi AS ad
        FROM guzergahlar ORDER BY guzergah_adi")->fetch_all(MYSQLI_ASSOC);
    $kayitlar_hazir = $araclar && $soforler && $guzergahlar;
} else {
    $kayitlar_hazir = $soforler && $baglanti->query('SELECT EXISTS(SELECT 1 FROM araclar)
        AND EXISTS(SELECT 1 FROM guzergahlar)')->fetch_row()[0];
}

$toplam = (int) $baglanti->execute_query('SELECT COUNT(*) FROM seferler
    WHERE (? = 0 OR sofor_id = ?)', [$filtre, $filtre])->fetch_row()[0];
require __DIR__ . '/../includes/sayfalama.php';
$kayitlar = $baglanti->execute_query("SELECT s.*, a.plaka, f.ad_soyad, g.guzergah_adi, IF(s.aktif, 'Aktif', 'Pasif') AS durum
    FROM seferler s
    JOIN araclar a ON a.id = s.arac_id
    JOIN soforler f ON f.id = s.sofor_id
    JOIN guzergahlar g ON g.id = s.guzergah_id
    WHERE (? = 0 OR s.sofor_id = ?)
    ORDER BY s.baslangic DESC, s.baslangic_saati, s.id DESC
    LIMIT 20 OFFSET ?", [$filtre, $filtre, $atla]);
$sayfa_basligi = 'Seferler';
$aktif_sayfa = 'seferler';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/form_hatalari.php';
?>
<p class="aciklama">Seferler belirtilen tarih aralığında aynı günlük saat planını kullanır. Başlangıç ve bitiş saatlerini aynı gün içinde seçin.</p>
<?php if (!$kayitlar_hazir): ?>
    <p class="mesaj bilgi">Önce <a href="araclar.php">araç</a>, <a href="soforler.php">şoför</a> ve <a href="guzergahlar.php">güzergâh</a> kayıtlarını tamamlayın.</p>
<?php elseif ($form_acik): ?>
    <section class="kutu kayit-formu">
        <h2><?= $islem === 'ekle' ? 'Sefer ekle' : 'Seferi düzenle' ?></h2>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= guvenli($_SESSION['csrf']) ?>">
            <div class="form-satiri">
                <div class="alan">
                    <label for="arac_id">Araç</label>
                    <select name="arac_id" id="arac_id" <?= hata_bilgisi($hatalar, 'arac_id') ?> required>
                        <option value="">Seçin</option>
                        <?php foreach ($araclar as $secenek): ?>
                            <option value="<?= (int) $secenek['id'] ?>" <?= $kayit['arac_id'] == $secenek['id'] ? 'selected' : '' ?>><?= guvenli($secenek['ad']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="alan">
                    <label for="sofor_id">Şoför</label>
                    <select name="sofor_id" id="sofor_id" <?= hata_bilgisi($hatalar, 'sofor_id') ?> required>
                        <option value="">Seçin</option>
                        <?php foreach ($soforler as $secenek): ?>
                            <option value="<?= (int) $secenek['id'] ?>" <?= $kayit['sofor_id'] == $secenek['id'] ? 'selected' : '' ?>><?= guvenli($secenek['ad']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="alan">
                    <label for="guzergah_id">Güzergâh</label>
                    <select name="guzergah_id" id="guzergah_id" <?= hata_bilgisi($hatalar, 'guzergah_id') ?> required>
                        <option value="">Seçin</option>
                        <?php foreach ($guzergahlar as $secenek): ?>
                            <option value="<?= (int) $secenek['id'] ?>" <?= $kayit['guzergah_id'] == $secenek['id'] ? 'selected' : '' ?>><?= guvenli($secenek['ad']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="alan">
                    <label for="yon">Yön</label>
                    <select name="yon" id="yon" <?= hata_bilgisi($hatalar, 'yon') ?> required>
                        <option value="">Seçin</option>
                        <option value="gidis" <?= (string) $kayit['yon'] === 'gidis' ? 'selected' : '' ?>>Gidiş</option>
                        <option value="donus" <?= (string) $kayit['yon'] === 'donus' ? 'selected' : '' ?>>Dönüş</option>
                    </select>
                </div>
                <div class="alan">
                    <label for="baslangic_saati">Başlangıç saati</label>
                    <input id="baslangic_saati" <?= hata_bilgisi($hatalar, 'baslangic_saati') ?> name="baslangic_saati" type="time" value="<?= guvenli(substr($kayit['baslangic_saati'], 0, 5)) ?>" required>
                </div>
                <div class="alan">
                    <label for="bitis_saati">Bitiş saati</label>
                    <input id="bitis_saati" <?= hata_bilgisi($hatalar, 'bitis_saati') ?> name="bitis_saati" type="time" value="<?= guvenli(substr($kayit['bitis_saati'], 0, 5)) ?>" required>
                </div>
                <div class="alan">
                    <label for="baslangic">Başlangıç tarihi</label>
                    <input id="baslangic" <?= hata_bilgisi($hatalar, 'baslangic') ?> name="baslangic" type="date" value="<?= guvenli($kayit['baslangic']) ?>" required>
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
            <h2>Sefer listesi</h2>
            <p class="liste-bilgisi"><?= $toplam ?> kayıt listeleniyor.</p>
        </div>
        <?php if ($kayitlar_hazir && $islem !== 'ekle'): ?>
            <a class="buton" href="<?= guvenli($liste_adresi) ?>&amp;islem=ekle"><?= simge('ekle') ?> Sefer ekle</a>
        <?php endif; ?>
    </div>
    <form method="get" class="arama-formu">
        <div class="alan">
            <label for="filtre">Şoför</label>
            <select name="sofor" id="filtre">
                <option value="0">Tümü</option>
                <?php foreach ($soforler as $secenek): ?>
                    <option value="<?= (int) $secenek['id'] ?>" <?= $filtre == $secenek['id'] ? 'selected' : '' ?>><?= guvenli($secenek['ad']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="buton ikincil"><?= simge('filtre') ?> Filtrele</button>
    </form>
    <?php if (!$kayitlar->num_rows): ?>
        <p class="bos-liste">Henüz kayıt yok.</p>
    <?php else: ?>
        <div class="tablo-alani" role="region" aria-label="Sefer listesi" tabindex="0">
            <table>
                <thead><tr><th scope="col">Araç / şoför</th><th scope="col">Güzergâh</th><th scope="col">Yön</th><th scope="col">Saat aralığı</th><th scope="col">Tarih aralığı</th><th scope="col">Durum</th><th scope="col">İşlem</th></tr></thead>
                <tbody>
                    <?php foreach ($kayitlar as $satir): ?>
                        <tr>
                            <td data-alan="Araç / şoför">
                                <?= guvenli($satir['plaka']) ?>
                                <small><?= guvenli($satir['ad_soyad']) ?></small>
                            </td>
                            <td data-alan="Güzergâh"><?= guvenli($satir['guzergah_adi']) ?></td>
                            <td data-alan="Yön"><?= $satir['yon'] === 'gidis' ? 'Gidiş' : 'Dönüş' ?></td>
                            <td data-alan="Saat aralığı" class="saat"><?= guvenli(substr($satir['baslangic_saati'], 0, 5)) ?> – <?= guvenli(substr($satir['bitis_saati'], 0, 5)) ?></td>
                            <td data-alan="Tarih aralığı" class="tarihler">
                                <div>
                                    <span><?= date('d.m.Y', strtotime($satir['baslangic'])) ?> –</span>
                                    <span><?= date('d.m.Y', strtotime($satir['bitis'])) ?></span>
                                </div>
                            </td>
                            <td data-alan="Durum"><span class="durum <?= $satir['durum'] === 'Aktif' ? 'aktif' : '' ?>"><?= guvenli($satir['durum']) ?></span></td>
                            <td data-alan="İşlem">
                                <a class="duzenle" href="<?= guvenli($liste_adresi) ?>&amp;islem=duzenle&amp;id=<?= (int) $satir['id'] ?>"
                                    aria-label="Düzenle · <?= guvenli($satir['plaka'] . ' / ' . $satir['guzergah_adi'] . ' / ' . substr($satir['baslangic_saati'], 0, 5) . ' / ' . date('d.m.Y', strtotime($satir['baslangic']))) ?>">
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
