<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/baglanti.php';
require_once __DIR__ . '/../includes/kurallar.php';

$islem = metin($_GET['islem'] ?? '');
$id = 0;
$hatalar = [];
$kayit = ['plaka' => '', 'kapasite' => '', 'marka_model' => '', 'aktif' => '1'];

if ($islem === 'duzenle') {
    $id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    $kayit = $baglanti->execute_query('SELECT * FROM araclar WHERE id = ?', [$id])->fetch_assoc();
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
    $kayit['plaka'] = metin($_POST['plaka'] ?? '');
    $kayit['kapasite'] = metin($_POST['kapasite'] ?? '');
    if (!filter_var($kayit['kapasite'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]])) {
        $hatalar['kapasite'] = 'Kapasite 1–100 arasında olmalıdır.';
    }
    $kayit['marka_model'] = metin($_POST['marka_model'] ?? '');
    if (mb_strlen($kayit['marka_model']) < 2 || mb_strlen($kayit['marka_model']) > 100) {
        $hatalar['marka_model'] = 'Marka / model 2–100 karakter olmalıdır.';
    }
    $kayit['aktif'] = metin($_POST['aktif'] ?? '');
    if (!in_array($kayit['aktif'], ['0', '1'], true)) {
        $hatalar['aktif'] = 'Durum geçersiz.';
    }
    $kayit['plaka'] = strtoupper(str_replace(' ', '', $kayit['plaka']));
    if (!preg_match('/\A(?:0[1-9]|[1-7][0-9]|8[01])[A-Z]{1,3}[0-9]{2,4}\z/', $kayit['plaka'])) {
        $hatalar['plaka'] = 'Geçerli bir Türkiye plakası yazın (ör. 41 ABC 123).';
    }

    if (!$hatalar) {
        $hata_alani = '';
        islem_baslat($baglanti);
        try {
            if ($kayit['aktif'] === '0' && $baglanti->execute_query('SELECT id
                FROM seferler WHERE arac_id = ? AND aktif = 1 AND bitis >= CURDATE() LIMIT 1',
                [$id])->num_rows) {
                $hata_alani = 'aktif';
                throw new DomainException('Devam eden veya gelecekteki seferi önce sonlandırın.');
            }
            $seferler = $baglanti->execute_query('SELECT id FROM seferler WHERE arac_id = ?', [$id]);
            foreach ($seferler as $sefer) {
                if (sefer_dolulugu($baglanti, $sefer['id']) > (int) $kayit['kapasite']) {
                    $hata_alani = 'kapasite';
                    throw new DomainException('Yeni kapasite mevcut atamaları karşılamıyor.');
                }
            }
            if ($islem === 'duzenle') {
                $baglanti->execute_query('UPDATE araclar
                    SET plaka = ?, kapasite = ?, marka_model = ?, aktif = ?
                    WHERE id = ?',
                    [$kayit['plaka'], $kayit['kapasite'], $kayit['marka_model'], $kayit['aktif'], $id]);
            } else {
                $baglanti->execute_query('INSERT INTO araclar (plaka, kapasite, marka_model, aktif)
                    VALUES (?, ?, ?, ?)',
                    [$kayit['plaka'], $kayit['kapasite'], $kayit['marka_model'], $kayit['aktif']]);
            }
            $baglanti->commit();
            $_SESSION['basari'] = 'İşlem başarıyla tamamlandı.';
            header('Location: araclar.php', true, 303);
            exit;
        } catch (DomainException $hata) {
            $baglanti->rollback();
            $hatalar[$hata_alani] = $hata->getMessage();
        } catch (mysqli_sql_exception $hata) {
            $baglanti->rollback();
            if ($hata->getCode() === 1062) {
                $hatalar['plaka'] = 'Bu plaka zaten kayıtlı.';
            } else {
                throw $hata;
            }
        }
    }
}

$arama = mb_substr(metin($_GET['arama'] ?? ''), 0, 150);
$arama = strtoupper(str_replace(' ', '', $arama));
$aranan = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $arama) . '%';
$kayitlar = $baglanti->execute_query("SELECT * FROM araclar WHERE plaka LIKE ? ESCAPE '!' ORDER BY plaka", [$aranan]);
$sayfa_basligi = 'Araçlar';
$aktif_sayfa = 'araclar';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/form_hatalari.php';
?>
<p class="aciklama">Plaka, öğrenci kapasitesi ve araç bilgilerini kaydedin. Kullanılmayan araçları pasife alın.</p>
<?php if (in_array($islem, ['ekle', 'duzenle'], true)): ?>
    <section class="kutu kayit-formu">
        <h2><?= $islem === 'ekle' ? 'Araç ekle' : 'Aracı düzenle' ?></h2>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= guvenli($_SESSION['csrf']) ?>">
            <div class="form-satiri">
                <div class="alan">
                    <label for="plaka">Plaka</label>
                    <input id="plaka" <?= hata_bilgisi($hatalar, 'plaka') ?> name="plaka" type="text" maxlength="15" value="<?= guvenli($kayit['plaka']) ?>" required>
                </div>
                <div class="alan">
                    <label for="kapasite">Kapasite</label>
                    <input id="kapasite" <?= hata_bilgisi($hatalar, 'kapasite') ?> name="kapasite" type="number" min="1" max="100" value="<?= guvenli($kayit['kapasite']) ?>" required>
                </div>
                <div class="alan">
                    <label for="marka_model">Marka / model</label>
                    <input id="marka_model" <?= hata_bilgisi($hatalar, 'marka_model') ?> name="marka_model" type="text" maxlength="100" value="<?= guvenli($kayit['marka_model']) ?>" required>
                </div>
                <div class="alan">
                    <label for="aktif">Durum</label>
                    <select id="aktif" <?= hata_bilgisi($hatalar, 'aktif') ?> name="aktif">
                        <option value="1" <?= $kayit['aktif'] == 1 ? 'selected' : '' ?>>Aktif</option>
                        <option value="0" <?= $kayit['aktif'] == 0 ? 'selected' : '' ?>>Pasif</option>
                    </select>
                </div>
            </div>
            <div class="islemler">
                <button type="submit" class="buton"><?= simge('kaydet') ?> Kaydet</button>
                <a class="buton ikincil" href="araclar.php">Vazgeç</a>
            </div>
        </form>
    </section>
<?php endif; ?>
<section class="kutu">
    <div class="bolum-basligi">
        <div class="liste-basligi">
            <h2>Araç listesi</h2>
            <p class="liste-bilgisi"><?= (int) $kayitlar->num_rows ?> kayıt listeleniyor.</p>
        </div>
        <?php if ($islem !== 'ekle'): ?>
            <a class="buton" href="araclar.php?islem=ekle"><?= simge('ekle') ?> Araç ekle</a>
        <?php endif; ?>
    </div>
    <form method="get" class="arama-formu" role="search">
        <div class="alan">
            <label for="arama">Plaka</label>
            <input name="arama" id="arama" type="search" value="<?= guvenli($arama) ?>">
        </div>
        <div class="filtre-islemleri">
            <button type="submit" class="buton ikincil"><?= simge('ara') ?> Ara</button>
            <a href="araclar.php">Temizle</a>
        </div>
    </form>
    <?php if (!$kayitlar->num_rows): ?>
        <p class="bos-liste">Kayıt bulunamadı.</p>
    <?php else: ?>
        <div class="tablo-alani" role="region" aria-label="Araç listesi" tabindex="0">
            <table>
                <thead><tr><th scope="col">Plaka</th><th scope="col">Kapasite</th><th scope="col">Marka / model</th><th scope="col">Durum</th><th scope="col">İşlem</th></tr></thead>
                <tbody>
                    <?php foreach ($kayitlar as $satir): ?>
                        <tr>
                            <td data-alan="Plaka"><?= guvenli($satir['plaka']) ?></td>
                            <td data-alan="Kapasite"><?= guvenli($satir['kapasite']) ?></td>
                            <td data-alan="Marka / model"><?= guvenli($satir['marka_model']) ?></td>
                            <td data-alan="Durum"><span class="durum <?= $satir['aktif'] ? 'aktif' : '' ?>"><?= $satir['aktif'] ? 'Aktif' : 'Pasif' ?></span></td>
                            <td data-alan="İşlem">
                                <a class="duzenle" href="araclar.php?islem=duzenle&amp;id=<?= (int) $satir['id'] ?>"
                                    aria-label="Düzenle · <?= guvenli($satir['plaka']) ?>">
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
