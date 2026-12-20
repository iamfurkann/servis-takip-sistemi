<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/baglanti.php';

$islem = metin($_GET['islem'] ?? '');
$id = 0;
$hatalar = [];
$kayit = ['okul_adi' => ''];

if ($islem === 'duzenle') {
    $id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    $kayit = $baglanti->execute_query('SELECT * FROM okullar WHERE id = ?', [$id])->fetch_assoc();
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
    $kayit['okul_adi'] = metin($_POST['okul_adi'] ?? '');
    if (mb_strlen($kayit['okul_adi']) < 2 || mb_strlen($kayit['okul_adi']) > 150) {
        $hatalar['okul_adi'] = 'Okul adı 2–150 karakter olmalıdır.';
    }

    if (!$hatalar) {
        try {
            if ($islem === 'duzenle') {
                $baglanti->execute_query('UPDATE okullar SET okul_adi = ? WHERE id = ?', [$kayit['okul_adi'], $id]);
            } else {
                $baglanti->execute_query('INSERT INTO okullar (okul_adi) VALUES (?)', [$kayit['okul_adi']]);
            }
            $_SESSION['basari'] = 'İşlem başarıyla tamamlandı.';
            header('Location: okullar.php', true, 303);
            exit;
        } catch (mysqli_sql_exception $hata) {
            if ($hata->getCode() === 1062) {
                $hatalar['okul_adi'] = 'Bu okul adı zaten kayıtlı.';
            } else {
                throw $hata;
            }
        }
    }
}

$arama = mb_substr(metin($_GET['arama'] ?? ''), 0, 150);
$aranan = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $arama) . '%';
$kayitlar = $baglanti->execute_query("SELECT *
    FROM okullar WHERE okul_adi LIKE ? ESCAPE '!' ORDER BY okul_adi",
    [$aranan]);
$sayfa_basligi = 'Okullar';
$aktif_sayfa = 'okullar';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/form_hatalari.php';
?>
<p class="aciklama">Okul adını bir defa kaydedin. Öğrenci eklerken listeden seçebilirsiniz.</p>
<?php if (in_array($islem, ['ekle', 'duzenle'], true)): ?>
    <section class="kutu kayit-formu">
        <h2><?= $islem === 'ekle' ? 'Okul ekle' : 'Okulu düzenle' ?></h2>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= guvenli($_SESSION['csrf']) ?>">
            <div class="form-satiri">
                <div class="alan tam-satir">
                    <label for="okul_adi">Okul adı</label>
                    <input id="okul_adi" <?= hata_bilgisi($hatalar, 'okul_adi') ?> name="okul_adi" type="text" maxlength="150" value="<?= guvenli($kayit['okul_adi']) ?>" required>
                </div>
            </div>
            <div class="islemler">
                <button type="submit" class="buton"><?= simge('kaydet') ?> Kaydet</button>
                <a class="buton ikincil" href="okullar.php">Vazgeç</a>
            </div>
        </form>
    </section>
<?php endif; ?>
<section class="kutu">
    <div class="bolum-basligi">
        <div class="liste-basligi">
            <h2>Okul listesi</h2>
            <p class="liste-bilgisi"><?= (int) $kayitlar->num_rows ?> kayıt listeleniyor.</p>
        </div>
        <?php if ($islem !== 'ekle'): ?>
            <a class="buton" href="okullar.php?islem=ekle"><?= simge('ekle') ?> Okul ekle</a>
        <?php endif; ?>
    </div>
    <form method="get" class="arama-formu" role="search">
        <div class="alan">
            <label for="arama">Okul adı</label>
            <input name="arama" id="arama" type="search" value="<?= guvenli($arama) ?>">
        </div>
        <div class="filtre-islemleri">
            <button type="submit" class="buton ikincil"><?= simge('ara') ?> Ara</button>
            <a href="okullar.php">Temizle</a>
        </div>
    </form>
    <?php if (!$kayitlar->num_rows): ?>
        <p class="bos-liste">Kayıt bulunamadı.</p>
    <?php else: ?>
        <div class="tablo-alani" role="region" aria-label="Okul listesi" tabindex="0">
            <table>
                <thead><tr><th scope="col">Okul adı</th><th scope="col">İşlem</th></tr></thead>
                <tbody>
                    <?php foreach ($kayitlar as $satir): ?>
                        <tr>
                            <td data-alan="Okul adı"><?= guvenli($satir['okul_adi']) ?></td>
                            <td data-alan="İşlem">
                                <a class="duzenle" href="okullar.php?islem=duzenle&amp;id=<?= (int) $satir['id'] ?>"
                                    aria-label="Düzenle · <?= guvenli($satir['okul_adi']) ?>">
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
