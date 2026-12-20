<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/baglanti.php';

$islem = metin($_GET['islem'] ?? '');
$id = 0;
$hatalar = [];
$kayit = ['durak_adi' => ''];

if ($islem === 'duzenle') {
    $id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    $kayit = $baglanti->execute_query('SELECT * FROM duraklar WHERE id = ?', [$id])->fetch_assoc();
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
    $kayit['durak_adi'] = metin($_POST['durak_adi'] ?? '');
    if (mb_strlen($kayit['durak_adi']) < 2 || mb_strlen($kayit['durak_adi']) > 150) {
        $hatalar['durak_adi'] = 'Durak adı 2–150 karakter olmalıdır.';
    }

    if (!$hatalar) {
        try {
            if ($islem === 'duzenle') {
                $baglanti->execute_query('UPDATE duraklar SET durak_adi = ? WHERE id = ?', [$kayit['durak_adi'], $id]);
            } else {
                $baglanti->execute_query('INSERT INTO duraklar (durak_adi) VALUES (?)', [$kayit['durak_adi']]);
            }
            $_SESSION['basari'] = 'İşlem başarıyla tamamlandı.';
            header('Location: duraklar.php', true, 303);
            exit;
        } catch (mysqli_sql_exception $hata) {
            if ($hata->getCode() === 1062) {
                $hatalar['durak_adi'] = 'Bu durak adı zaten kayıtlı.';
            } else {
                throw $hata;
            }
        }
    }
}

$arama = mb_substr(metin($_GET['arama'] ?? ''), 0, 150);
$aranan = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $arama) . '%';
$kayitlar = $baglanti->execute_query("SELECT *
    FROM duraklar WHERE durak_adi LIKE ? ESCAPE '!' ORDER BY durak_adi",
    [$aranan]);
$sayfa_basligi = 'Duraklar';
$aktif_sayfa = 'duraklar';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/form_hatalari.php';
?>
<p class="aciklama">Bir durağı birden fazla güzergâha bağlayabilirsiniz.</p>
<?php if (in_array($islem, ['ekle', 'duzenle'], true)): ?>
    <section class="kutu kayit-formu">
        <h2><?= $islem === 'ekle' ? 'Durak ekle' : 'Durağı düzenle' ?></h2>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= guvenli($_SESSION['csrf']) ?>">
            <div class="form-satiri">
                <div class="alan tam-satir">
                    <label for="durak_adi">Durak adı</label>
                    <input id="durak_adi" <?= hata_bilgisi($hatalar, 'durak_adi') ?> name="durak_adi" type="text" maxlength="150" value="<?= guvenli($kayit['durak_adi']) ?>" required>
                </div>
            </div>
            <div class="islemler">
                <button type="submit" class="buton"><?= simge('kaydet') ?> Kaydet</button>
                <a class="buton ikincil" href="duraklar.php">Vazgeç</a>
            </div>
        </form>
    </section>
<?php endif; ?>
<section class="kutu">
    <div class="bolum-basligi">
        <div class="liste-basligi">
            <h2>Durak listesi</h2>
            <p class="liste-bilgisi"><?= (int) $kayitlar->num_rows ?> kayıt listeleniyor.</p>
        </div>
        <?php if ($islem !== 'ekle'): ?>
            <a class="buton" href="duraklar.php?islem=ekle"><?= simge('ekle') ?> Durak ekle</a>
        <?php endif; ?>
    </div>
    <form method="get" class="arama-formu" role="search">
        <div class="alan">
            <label for="arama">Durak adı</label>
            <input name="arama" id="arama" type="search" value="<?= guvenli($arama) ?>">
        </div>
        <div class="filtre-islemleri">
            <button type="submit" class="buton ikincil"><?= simge('ara') ?> Ara</button>
            <a href="duraklar.php">Temizle</a>
        </div>
    </form>
    <?php if (!$kayitlar->num_rows): ?>
        <p class="bos-liste">Kayıt bulunamadı.</p>
    <?php else: ?>
        <div class="tablo-alani" role="region" aria-label="Durak listesi" tabindex="0">
            <table>
                <thead><tr><th scope="col">Durak adı</th><th scope="col">İşlem</th></tr></thead>
                <tbody>
                    <?php foreach ($kayitlar as $satir): ?>
                        <tr>
                            <td data-alan="Durak adı"><?= guvenli($satir['durak_adi']) ?></td>
                            <td data-alan="İşlem">
                                <a class="duzenle" href="duraklar.php?islem=duzenle&amp;id=<?= (int) $satir['id'] ?>"
                                    aria-label="Düzenle · <?= guvenli($satir['durak_adi']) ?>">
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
