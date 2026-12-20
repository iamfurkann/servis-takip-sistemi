<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/baglanti.php';
require_once __DIR__ . '/../includes/kurallar.php';

$islem = metin($_GET['islem'] ?? '');
$id = 0;
$hatalar = [];
$kayit = ['guzergah_id' => '', 'hizmet_turu' => '', 'ucret' => '', 'baslangic' => '', 'bitis' => '', 'son_odeme_gunu' => ''];

if ($islem === 'duzenle') {
    $id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    $kayit = $baglanti->execute_query('SELECT * FROM tarifeler WHERE id = ?', [$id])->fetch_assoc();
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
    $kayit['guzergah_id'] = metin($_POST['guzergah_id'] ?? '');
    if (!filter_var($kayit['guzergah_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
        $hatalar['guzergah_id'] = 'Güzergâh geçersiz.';
    }
    $kayit['hizmet_turu'] = metin($_POST['hizmet_turu'] ?? '');
    if (!in_array($kayit['hizmet_turu'], ['gidis', 'donus', 'gidis_donus'], true)) {
        $hatalar['hizmet_turu'] = 'Hizmet türü geçersiz.';
    }
    $kayit['ucret'] = metin($_POST['ucret'] ?? '');
    if (kurus($kayit['ucret']) <= 0 || kurus($kayit['ucret']) > 9999999999) {
        $hatalar['ucret'] = 'Aylık ücret geçersiz. Sıfırdan büyük bir tutarı en fazla iki ondalık basamakla yazın.';
    }
    $kayit['baslangic'] = metin($_POST['baslangic'] ?? '');
    if (!tarih_gecerli($kayit['baslangic'])) {
        $hatalar['baslangic'] = 'Başlangıç tarihi geçersiz.';
    }
    $kayit['bitis'] = metin($_POST['bitis'] ?? '');
    if (!tarih_gecerli($kayit['bitis'])) {
        $hatalar['bitis'] = 'Bitiş tarihi geçersiz.';
    }
    $kayit['son_odeme_gunu'] = metin($_POST['son_odeme_gunu'] ?? '');
    if (!filter_var($kayit['son_odeme_gunu'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 31]])) {
        $hatalar['son_odeme_gunu'] = 'Son ödeme günü için 1 ile 31 arasında bir sayı yazın.';
    }
    if (!$hatalar && $kayit['bitis'] < $kayit['baslangic']) {
        $hatalar['bitis'] = 'Bitiş tarihi başlangıçtan önce olamaz.';
    }
    $kayit['ucret'] = str_replace(',', '.', $kayit['ucret']);

    if (!$hatalar) {
        $hata_alani = '';
        islem_baslat($baglanti);
        try {
            $eski = $baglanti->execute_query('SELECT * FROM tarifeler WHERE id = ?', [$id])->fetch_assoc();
            if ($eski) {
                $son = $baglanti->execute_query('SELECT MAX(bitis) AS tarih FROM hizmetler
                    WHERE tarife_id = ?', [$id])->fetch_assoc()['tarih'];
                if ($son) {
                    if ($kayit['bitis'] < $son) {
                        $hata_alani = 'bitis';
                        throw new DomainException('Önce bu tarifeyi kullanan hizmetlerin bitişini düzenleyin.');
                    }
                    foreach (['guzergah_id', 'hizmet_turu', 'baslangic', 'ucret', 'son_odeme_gunu'] as $alan) {
                        if ($eski[$alan] != $kayit[$alan]) {
                            $hata_alani = $alan;
                            throw new DomainException('Kullanılmış tarifenin yalnızca bitişi değişebilir. Yeni fiyat için yeni tarife ekleyin.');
                        }
                    }
                }
            }
            if ($baglanti->execute_query('SELECT id
                FROM tarifeler
                WHERE id <> ?
                AND guzergah_id = ?
                AND hizmet_turu = ?
                AND baslangic <= ?
                AND bitis >= ? LIMIT 1',
                [$id, $kayit['guzergah_id'], $kayit['hizmet_turu'], $kayit['bitis'], $kayit['baslangic']])->num_rows) {
                $hata_alani = 'baslangic';
                throw new DomainException('Aynı güzergâh ve hizmet türünün tarife tarihleri çakışıyor.');
            }

            if ($islem === 'duzenle') {
                $baglanti->execute_query('UPDATE tarifeler
                    SET guzergah_id = ?, hizmet_turu = ?, ucret = ?, baslangic = ?, bitis = ?, son_odeme_gunu = ?
                    WHERE id = ?',
                    [$kayit['guzergah_id'], $kayit['hizmet_turu'], $kayit['ucret'], $kayit['baslangic'], $kayit['bitis'], $kayit['son_odeme_gunu'], $id]);
            } else {
                $baglanti->execute_query('INSERT INTO tarifeler (guzergah_id, hizmet_turu, ucret, baslangic, bitis, son_odeme_gunu)
                    VALUES (?, ?, ?, ?, ?, ?)',
                    [$kayit['guzergah_id'], $kayit['hizmet_turu'], $kayit['ucret'], $kayit['baslangic'], $kayit['bitis'], $kayit['son_odeme_gunu']]);
            }
            $baglanti->commit();
            $_SESSION['basari'] = 'İşlem başarıyla tamamlandı.';
            header('Location: tarifeler.php', true, 303);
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
    $guzergahlar = $baglanti->query("SELECT id, guzergah_adi AS ad
        FROM guzergahlar ORDER BY guzergah_adi")->fetch_all(MYSQLI_ASSOC);
    $kayitlar_hazir = count($guzergahlar) > 0;
} else {
    $kayitlar_hazir = $baglanti->query('SELECT 1 FROM guzergahlar LIMIT 1')->num_rows;
}

$kayitlar = $baglanti->query("SELECT t.*, g.guzergah_adi
    FROM tarifeler t JOIN guzergahlar g ON g.id = t.guzergah_id ORDER BY t.baslangic DESC, t.id DESC");
$tur_adlari = ['gidis' => 'Gidiş', 'donus' => 'Dönüş', 'gidis_donus' => 'Gidiş dönüş'];
$sayfa_basligi = 'Ücret tarifeleri';
$aktif_sayfa = 'tarifeler';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/form_hatalari.php';
?>
<p class="aciklama">Geçmişte kullanılmış tarifenin tutarı değiştirilmez. Ayda bulunmayan son ödeme günü, o ayın son günü kabul edilir.</p>
<?php if (!$kayitlar_hazir): ?>
    <p class="mesaj bilgi">Tarife tanımlamak için önce <a href="guzergahlar.php?islem=ekle">güzergâh ekleyin</a>.</p>
<?php elseif ($form_acik): ?>
    <section class="kutu kayit-formu">
        <h2><?= $islem === 'ekle' ? 'Tarife ekle' : 'Tarifeyi düzenle' ?></h2>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= guvenli($_SESSION['csrf']) ?>">
            <div class="form-satiri">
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
                    <label for="hizmet_turu">Hizmet türü</label>
                    <select name="hizmet_turu" id="hizmet_turu" <?= hata_bilgisi($hatalar, 'hizmet_turu') ?> required>
                        <option value="">Seçin</option>
                        <option value="gidis" <?= (string) $kayit['hizmet_turu'] === 'gidis' ? 'selected' : '' ?>>Yalnız gidiş</option>
                        <option value="donus" <?= (string) $kayit['hizmet_turu'] === 'donus' ? 'selected' : '' ?>>Yalnız dönüş</option>
                        <option value="gidis_donus" <?= (string) $kayit['hizmet_turu'] === 'gidis_donus' ? 'selected' : '' ?>>Gidiş dönüş</option>
                    </select>
                </div>
                <div class="alan">
                    <label for="ucret">Aylık ücret (TL)</label>
                    <input id="ucret" <?= hata_bilgisi($hatalar, 'ucret') ?> name="ucret" inputmode="decimal" value="<?= guvenli(str_replace('.', ',', $kayit['ucret'])) ?>" required>
                </div>
                <div class="alan">
                    <label for="son_odeme_gunu">Son ödeme günü</label>
                    <input id="son_odeme_gunu" <?= hata_bilgisi($hatalar, 'son_odeme_gunu') ?> name="son_odeme_gunu" type="number" min="1" max="31" value="<?= guvenli($kayit['son_odeme_gunu']) ?>" required>
                </div>
                <div class="alan">
                    <label for="baslangic">Başlangıç tarihi</label>
                    <input id="baslangic" <?= hata_bilgisi($hatalar, 'baslangic') ?> name="baslangic" type="date" value="<?= guvenli($kayit['baslangic']) ?>" required>
                </div>
                <div class="alan">
                    <label for="bitis">Bitiş tarihi</label>
                    <input id="bitis" <?= hata_bilgisi($hatalar, 'bitis') ?> name="bitis" type="date" value="<?= guvenli($kayit['bitis']) ?>" required>
                </div>
            </div>
            <div class="islemler">
                <button type="submit" class="buton"><?= simge('kaydet') ?> Kaydet</button>
                <a class="buton ikincil" href="tarifeler.php">Vazgeç</a>
            </div>
        </form>
    </section>
<?php endif; ?>
<section class="kutu">
    <div class="bolum-basligi">
        <div class="liste-basligi">
            <h2>Tarife listesi</h2>
            <p class="liste-bilgisi"><?= (int) $kayitlar->num_rows ?> kayıt listeleniyor.</p>
        </div>
        <?php if ($kayitlar_hazir && $islem !== 'ekle'): ?>
            <a class="buton" href="tarifeler.php?islem=ekle"><?= simge('ekle') ?> Tarife ekle</a>
        <?php endif; ?>
    </div>
    <?php if (!$kayitlar->num_rows): ?>
        <p class="bos-liste">Henüz kayıt yok.</p>
    <?php else: ?>
        <div class="tablo-alani" role="region" aria-label="Tarife listesi" tabindex="0">
            <table>
                <thead><tr><th scope="col">Güzergâh</th><th scope="col">Tür</th><th scope="col" class="tutar">Aylık ücret</th><th scope="col">Tarih aralığı</th><th scope="col">Son ödeme günü</th><th scope="col">İşlem</th></tr></thead>
                <tbody>
                    <?php foreach ($kayitlar as $satir): ?>
                        <tr>
                            <td data-alan="Güzergâh"><?= guvenli($satir['guzergah_adi']) ?></td>
                            <td data-alan="Tür"><?= guvenli($tur_adlari[$satir['hizmet_turu']]) ?></td>
                            <td data-alan="Aylık ücret" class="tutar"><?= para(kurus($satir['ucret'])) ?></td>
                            <td data-alan="Tarih aralığı" class="tarihler">
                                <div>
                                    <span><?= date('d.m.Y', strtotime($satir['baslangic'])) ?> –</span>
                                    <span><?= date('d.m.Y', strtotime($satir['bitis'])) ?></span>
                                </div>
                            </td>
                            <td data-alan="Son ödeme günü"><?= guvenli($satir['son_odeme_gunu']) ?></td>
                            <td data-alan="İşlem">
                                <a class="duzenle" href="tarifeler.php?islem=duzenle&amp;id=<?= (int) $satir['id'] ?>"
                                    aria-label="Düzenle · <?= guvenli($satir['guzergah_adi'] . ' / ' . $tur_adlari[$satir['hizmet_turu']] . ' / ' . date('d.m.Y', strtotime($satir['baslangic']))) ?>">
                                    <?= simge('duzenle') ?> Düzenle
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
