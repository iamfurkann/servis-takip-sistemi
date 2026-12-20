<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/baglanti.php';
require_once __DIR__ . '/../includes/kurallar.php';

$islem = metin($_GET['islem'] ?? '');
$id = 0;
$hatalar = [];
$filtre = filter_var($_GET['guzergah'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$kayit = ['guzergah_id' => '', 'durak_id' => '', 'sira' => ''];

if ($islem === 'ekle' && $filtre) $kayit['guzergah_id'] = $filtre;
if ($islem === 'duzenle') {
    $id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    $kayit = $baglanti->execute_query('SELECT * FROM guzergah_duraklari WHERE id = ?', [$id])->fetch_assoc();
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
    $kayit['durak_id'] = metin($_POST['durak_id'] ?? '');
    if (!filter_var($kayit['durak_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
        $hatalar['durak_id'] = 'Durak geçersiz.';
    }
    $kayit['sira'] = metin($_POST['sira'] ?? '');
    if (!filter_var($kayit['sira'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 999]])) {
        $hatalar['sira'] = 'Sıra geçersiz.';
    }

    if (!$hatalar) {
        islem_baslat($baglanti);
        try {
            $eski = $baglanti->execute_query('SELECT * FROM guzergah_duraklari WHERE id = ?', [$id])->fetch_assoc();
            if ($eski && $baglanti->execute_query('SELECT id
                FROM atamalar
                WHERE guzergah_durak_id = ? LIMIT 1',
                [$id])->num_rows) {
                throw new DomainException('Atamada kullanılmış güzergâh durağı değiştirilemez. Yeni bağlantı oluşturun.');
            }
            if ($islem === 'duzenle') {
                $baglanti->execute_query('UPDATE guzergah_duraklari SET guzergah_id = ?, durak_id = ?, sira = ?
                    WHERE id = ?',
                    [$kayit['guzergah_id'], $kayit['durak_id'], $kayit['sira'], $id]);
            } else {
                $baglanti->execute_query('INSERT INTO guzergah_duraklari (guzergah_id, durak_id, sira)
                    VALUES (?, ?, ?)',
                    [$kayit['guzergah_id'], $kayit['durak_id'], $kayit['sira']]);
            }
            $baglanti->commit();
            $_SESSION['basari'] = 'İşlem başarıyla tamamlandı.';
            header('Location: guzergah_duraklari.php', true, 303);
            exit;
        } catch (DomainException $hata) {
            $baglanti->rollback();
            $hatalar[] = $hata->getMessage();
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

$guzergahlar = $baglanti->query("SELECT id, guzergah_adi AS ad
    FROM guzergahlar ORDER BY guzergah_adi")->fetch_all(MYSQLI_ASSOC);
$form_acik = in_array($islem, ['ekle', 'duzenle'], true);
if ($form_acik) {
    $duraklar = $baglanti->query("SELECT id, durak_adi AS ad
        FROM duraklar ORDER BY durak_adi")->fetch_all(MYSQLI_ASSOC);
    $kayitlar_hazir = $guzergahlar && $duraklar;
} else {
    $kayitlar_hazir = $guzergahlar && $baglanti->query('SELECT 1 FROM duraklar LIMIT 1')->num_rows;
}

$kayitlar = $baglanti->execute_query("SELECT gd.*, g.guzergah_adi, d.durak_adi,
        (SELECT COUNT(*) FROM atamalar WHERE guzergah_durak_id = gd.id) AS atama_sayisi
    FROM guzergah_duraklari gd
    JOIN guzergahlar g ON g.id = gd.guzergah_id
    JOIN duraklar d ON d.id = gd.durak_id
    WHERE (? = 0 OR gd.guzergah_id = ?) ORDER BY g.guzergah_adi, gd.sira",
    [$filtre, $filtre]);
$sayfa_basligi = 'Güzergâh durak sırası';
$aktif_sayfa = 'guzergah_duraklari';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/form_hatalari.php';
?>
<p class="aciklama">Bir durak farklı güzergâhlarda farklı sıralarda bulunabilir. Her güzergâhta sıra ve durak tek olmalıdır.</p>
<?php if (!$kayitlar_hazir): ?>
    <p class="mesaj bilgi">Sıra vermek için önce bir <a href="guzergahlar.php?islem=ekle">güzergâh</a> ve bir <a href="duraklar.php?islem=ekle">durak</a> kaydedin.</p>
<?php elseif ($form_acik): ?>
    <section class="kutu kayit-formu">
        <h2><?= $islem === 'ekle' ? 'Durak bağlantısı ekle' : 'Durak sırasını düzenle' ?></h2>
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
                    <label for="durak_id">Durak</label>
                    <select name="durak_id" id="durak_id" <?= hata_bilgisi($hatalar, 'durak_id') ?> required>
                        <option value="">Seçin</option>
                        <?php foreach ($duraklar as $secenek): ?>
                            <option value="<?= (int) $secenek['id'] ?>" <?= $kayit['durak_id'] == $secenek['id'] ? 'selected' : '' ?>><?= guvenli($secenek['ad']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="alan">
                    <label for="sira">Sıra</label>
                    <input id="sira" <?= hata_bilgisi($hatalar, 'sira') ?> name="sira" type="number" min="1" max="999" value="<?= guvenli($kayit['sira']) ?>" required>
                </div>
            </div>
            <div class="islemler">
                <button type="submit" class="buton"><?= simge('kaydet') ?> Kaydet</button>
                <a class="buton ikincil" href="guzergah_duraklari.php">Vazgeç</a>
            </div>
        </form>
    </section>
<?php endif; ?>
<section class="kutu">
    <div class="bolum-basligi">
        <div class="liste-basligi">
            <h2>Durak sırası</h2>
            <p class="liste-bilgisi"><?= (int) $kayitlar->num_rows ?> kayıt listeleniyor.</p>
        </div>
        <?php if ($kayitlar_hazir && $islem !== 'ekle'): ?>
            <a class="buton" href="guzergah_duraklari.php?islem=ekle&amp;guzergah=<?= (int) $filtre ?>"><?= simge('ekle') ?> Durak bağlantısı ekle</a>
        <?php endif; ?>
    </div>
    <form method="get" class="arama-formu">
        <div class="alan">
            <label for="filtre">Güzergâh</label>
            <select name="guzergah" id="filtre">
                <option value="0">Tümü</option>
                <?php foreach ($guzergahlar as $secenek): ?>
                    <option value="<?= (int) $secenek['id'] ?>" <?= $filtre == $secenek['id'] ? 'selected' : '' ?>><?= guvenli($secenek['ad']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="buton ikincil"><?= simge('filtre') ?> Filtrele</button>
    </form>
    <?php if (!$kayitlar->num_rows): ?>
        <p class="bos-liste">Henüz kayıt yok.</p>
    <?php else: ?>
        <div class="tablo-alani" role="region" aria-label="Durak sırası" tabindex="0">
            <table>
                <thead><tr><th scope="col">Güzergâh</th><th scope="col">Durak</th><th scope="col">Sıra</th><th scope="col">İşlem</th></tr></thead>
                <tbody>
                    <?php foreach ($kayitlar as $satir): ?>
                        <tr>
                            <td data-alan="Güzergâh"><?= guvenli($satir['guzergah_adi']) ?></td>
                            <td data-alan="Durak"><?= guvenli($satir['durak_adi']) ?></td>
                            <td data-alan="Sıra"><?= guvenli($satir['sira']) ?></td>
                            <td data-alan="İşlem">
                                <?php if ($satir['atama_sayisi'] > 0): ?>
                                    Atamada kullanıldı
                                <?php else: ?>
                                    <a class="duzenle" href="guzergah_duraklari.php?islem=duzenle&amp;id=<?= (int) $satir['id'] ?>"
                                        aria-label="Düzenle · <?= guvenli($satir['guzergah_adi'] . ' / ' . $satir['durak_adi']) ?>">
                                        <?= simge('duzenle') ?> Düzenle
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
