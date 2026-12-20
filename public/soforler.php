<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/baglanti.php';
require_once __DIR__ . '/../includes/kurallar.php';

$islem = metin($_GET['islem'] ?? '');
$id = 0;
$hatalar = [];
$kayit = ['ad_soyad' => '', 'telefon' => '', 'aktif' => '1'];

if ($islem === 'duzenle') {
    $id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    $kayit = $baglanti->execute_query('SELECT * FROM soforler WHERE id = ?', [$id])->fetch_assoc();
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
    $kayit['ad_soyad'] = metin($_POST['ad_soyad'] ?? '');
    if (mb_strlen($kayit['ad_soyad']) < 2 || mb_strlen($kayit['ad_soyad']) > 100) {
        $hatalar['ad_soyad'] = 'Ad soyad 2–100 karakter olmalıdır.';
    }
    $kayit['telefon'] = metin($_POST['telefon'] ?? '');
    $kayit['aktif'] = metin($_POST['aktif'] ?? '');
    if (!in_array($kayit['aktif'], ['0', '1'], true)) {
        $hatalar['aktif'] = 'Durum geçersiz.';
    }
    if (!preg_match('/\A0[2-5][0-9]{9}\z/', $kayit['telefon'])) {
        $hatalar['telefon'] = 'Telefon 0 ile başlayan 11 rakam olmalıdır.';
    }

    if (!$hatalar) {
        islem_baslat($baglanti);
        try {
            if ($kayit['aktif'] === '0' && $baglanti->execute_query('SELECT id
                FROM seferler WHERE sofor_id = ? AND aktif = 1 AND bitis >= CURDATE() LIMIT 1',
                [$id])->num_rows) {
                throw new DomainException('Devam eden veya gelecekteki seferi önce sonlandırın.');
            }
            if ($islem === 'duzenle') {
                $baglanti->execute_query('UPDATE soforler SET ad_soyad = ?, telefon = ?, aktif = ?
                    WHERE id = ?',
                    [$kayit['ad_soyad'], $kayit['telefon'], $kayit['aktif'], $id]);
            } else {
                $baglanti->execute_query('INSERT INTO soforler (ad_soyad, telefon, aktif)
                    VALUES (?, ?, ?)',
                    [$kayit['ad_soyad'], $kayit['telefon'], $kayit['aktif']]);
            }
            $baglanti->commit();
            $_SESSION['basari'] = 'İşlem başarıyla tamamlandı.';
            header('Location: soforler.php', true, 303);
            exit;
        } catch (DomainException $hata) {
            $baglanti->rollback();
            $hatalar['aktif'] = $hata->getMessage();
        } catch (mysqli_sql_exception $hata) {
            $baglanti->rollback();
            if ($hata->getCode() === 1062) {
                $hatalar[] = 'Bu bilgi zaten kayıtlı.';
            } else {
                throw $hata;
            }
        }
    }
}

$arama = mb_substr(metin($_GET['arama'] ?? ''), 0, 150);
$aranan = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $arama) . '%';
$kayitlar = $baglanti->execute_query("SELECT *
    FROM soforler WHERE ad_soyad LIKE ? ESCAPE '!' ORDER BY ad_soyad",
    [$aranan]);
$sayfa_basligi = 'Şoförler';
$aktif_sayfa = 'soforler';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/form_hatalari.php';
?>
<p class="aciklama">Şoförün aracını ve çalışma saatlerini <a href="seferler.php">seferler</a> üzerinden belirleyin.</p>
<?php if (in_array($islem, ['ekle', 'duzenle'], true)): ?>
    <section class="kutu kayit-formu">
        <h2><?= $islem === 'ekle' ? 'Şoför ekle' : 'Şoförü düzenle' ?></h2>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= guvenli($_SESSION['csrf']) ?>">
            <div class="form-satiri">
                <div class="alan">
                    <label for="ad_soyad">Ad soyad</label>
                    <input id="ad_soyad" <?= hata_bilgisi($hatalar, 'ad_soyad') ?> name="ad_soyad" type="text" maxlength="100" value="<?= guvenli($kayit['ad_soyad']) ?>" required>
                </div>
                <div class="alan">
                    <label for="telefon">Telefon</label>
                    <input id="telefon" <?= hata_bilgisi($hatalar, 'telefon') ?> name="telefon" type="tel" inputmode="numeric" pattern="0[2-5][0-9]{9}" maxlength="11" value="<?= guvenli($kayit['telefon']) ?>" required>
                    <small>Başında 0 olacak şekilde boşluksuz 11 rakam yazın.</small>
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
                <a class="buton ikincil" href="soforler.php">Vazgeç</a>
            </div>
        </form>
    </section>
<?php endif; ?>
<section class="kutu">
    <div class="bolum-basligi">
        <div class="liste-basligi">
            <h2>Şoför listesi</h2>
            <p class="liste-bilgisi"><?= (int) $kayitlar->num_rows ?> kayıt listeleniyor.</p>
        </div>
        <?php if ($islem !== 'ekle'): ?>
            <a class="buton" href="soforler.php?islem=ekle"><?= simge('ekle') ?> Şoför ekle</a>
        <?php endif; ?>
    </div>
    <form method="get" class="arama-formu" role="search">
        <div class="alan">
            <label for="arama">Şoför adı</label>
            <input name="arama" id="arama" type="search" value="<?= guvenli($arama) ?>">
        </div>
        <div class="filtre-islemleri">
            <button type="submit" class="buton ikincil"><?= simge('ara') ?> Ara</button>
            <a href="soforler.php">Temizle</a>
        </div>
    </form>
    <?php if (!$kayitlar->num_rows): ?>
        <p class="bos-liste">Kayıt bulunamadı.</p>
    <?php else: ?>
        <div class="tablo-alani" role="region" aria-label="Şoför listesi" tabindex="0">
            <table>
                <thead><tr><th scope="col">Ad soyad</th><th scope="col">Telefon</th><th scope="col">Durum</th><th scope="col">İşlem</th></tr></thead>
                <tbody>
                    <?php foreach ($kayitlar as $satir): ?>
                        <tr>
                            <td data-alan="Ad soyad"><?= guvenli($satir['ad_soyad']) ?></td>
                            <td data-alan="Telefon"><?= guvenli($satir['telefon']) ?></td>
                            <td data-alan="Durum"><span class="durum <?= $satir['aktif'] ? 'aktif' : '' ?>"><?= $satir['aktif'] ? 'Aktif' : 'Pasif' ?></span></td>
                            <td data-alan="İşlem">
                                <div class="satir-islemleri">
                                    <a class="duzenle" href="soforler.php?islem=duzenle&amp;id=<?= (int) $satir['id'] ?>"
                                        aria-label="Düzenle · <?= guvenli($satir['ad_soyad'] . ' / ' . $satir['telefon']) ?>">
                                        <?= simge('duzenle') ?> Düzenle
                                    </a>
                                    <a href="seferler.php?sofor=<?= (int) $satir['id'] ?>">Seferleri</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
