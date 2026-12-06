<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/baglanti.php';

$islem = metin($_GET['islem'] ?? '');
$id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$hatalar = [];
$veli = ['ad_soyad' => '', 'telefon' => '', 'eposta' => '', 'adres' => ''];

if ($islem === 'duzenle') {
    $sorgu = $baglanti->prepare('SELECT * FROM veliler WHERE id = ?');
    $sorgu->bind_param('i', $id);
    $sorgu->execute();
    $veli = $sorgu->get_result()->fetch_assoc();
    if (!$veli) {
        http_response_code(404);
        exit('Veli kaydı bulunamadı.');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol();
    if (!in_array($islem, ['ekle', 'duzenle'], true)) {
        http_response_code(400);
        exit('Geçersiz işlem.');
    }
    $veli['ad_soyad'] = metin($_POST['ad_soyad'] ?? '');
    $veli['telefon'] = metin($_POST['telefon'] ?? '');
    $veli['eposta'] = metin($_POST['eposta'] ?? '');
    $veli['adres'] = metin($_POST['adres'] ?? '');

    if (mb_strlen($veli['ad_soyad']) < 2 || mb_strlen($veli['ad_soyad']) > 100) {
        $hatalar['ad_soyad'] = 'Ad soyad 2 ile 100 karakter arasında olmalıdır.';
    }
    if (!preg_match('/\A0[2-5][0-9]{9}\z/', $veli['telefon'])) {
        $hatalar['telefon'] = 'Telefon, 0 ile başlayan 11 rakam olmalıdır (cep veya sabit hat).';
    }
    if ($veli['eposta'] !== '' && (mb_strlen($veli['eposta']) > 150 || !filter_var($veli['eposta'], FILTER_VALIDATE_EMAIL))) {
        $hatalar['eposta'] = 'En fazla 150 karakterlik geçerli bir e-posta adresi yazın.';
    }
    if (mb_strlen($veli['adres']) > 500) {
        $hatalar['adres'] = 'Adres en fazla 500 karakter olabilir.';
    }

    if (!$hatalar) {
        $eposta = $veli['eposta'] === '' ? null : $veli['eposta'];
        $adres = $veli['adres'] === '' ? null : $veli['adres'];
        if ($islem === 'duzenle') {
            $sorgu = $baglanti->prepare('UPDATE veliler SET ad_soyad = ?, telefon = ?, eposta = ?, adres = ? WHERE id = ?');
            $sorgu->bind_param('ssssi', $veli['ad_soyad'], $veli['telefon'], $eposta, $adres, $id);
        } else {
            $sorgu = $baglanti->prepare('INSERT INTO veliler (ad_soyad, telefon, eposta, adres) VALUES (?, ?, ?, ?)');
            $sorgu->bind_param('ssss', $veli['ad_soyad'], $veli['telefon'], $eposta, $adres);
        }
        $sorgu->execute();
        $_SESSION['basari'] = $islem === 'duzenle' ? 'Veli bilgileri güncellendi.' : 'Veli kaydı eklendi.';
        // Yenileme, başarılı formu tekrar göndermesin.
        header('Location: veliler.php', true, 303);
        exit;
    }
}

$arama = mb_substr(metin($_GET['arama'] ?? ''), 0, 100);
$aranan = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $arama) . '%';
$sorgu = $baglanti->prepare("SELECT veliler.*, (SELECT COUNT(*) FROM ogrenciler WHERE veli_id = veliler.id) AS ogrenci_sayisi
    FROM veliler WHERE ad_soyad LIKE ? ESCAPE '!' ORDER BY ad_soyad, id");
$sorgu->bind_param('s', $aranan);
$sorgu->execute();
$veliler = $sorgu->get_result();

$sayfa_basligi = 'Veliler';
$aktif_sayfa = 'veliler';
require __DIR__ . '/../includes/header.php';
?>
<p class="aciklama">Veli iletişim bilgilerini kaydedin ve güncelleyin. Aynı veliye birden fazla öğrenci bağlayabilirsiniz.</p>
<?php if (in_array($islem, ['ekle', 'duzenle'], true)): ?>
    <section class="kutu">
        <h2><?= $islem === 'duzenle' ? 'Veli bilgilerini düzenle' : 'Veli ekle' ?></h2>
        <p class="aciklama">Ad soyad ve telefon zorunludur.</p>
        <?php if ($hatalar): ?><p class="mesaj hata" role="alert">Kayıt yapılamadı. İşaretli alanları kontrol edin.</p><?php endif; ?>
        <form method="post" action="veliler.php?islem=<?= guvenli($islem) ?><?= $islem === 'duzenle' ? '&amp;id=' . $id : '' ?>">
            <input type="hidden" name="csrf" value="<?= guvenli($_SESSION['csrf']) ?>">
            <div class="form-satiri">
                <div class="alan">
                    <label for="ad_soyad">Ad soyad</label>
                    <input id="ad_soyad" name="ad_soyad" value="<?= guvenli($veli['ad_soyad']) ?>" minlength="2" maxlength="100" required aria-describedby="ad_soyad_hata" <?= isset($hatalar['ad_soyad']) ? 'aria-invalid="true"' : '' ?>>
                    <small class="alan-hata" id="ad_soyad_hata"><?= guvenli($hatalar['ad_soyad'] ?? '') ?></small>
                </div>
                <div class="alan">
                    <label for="telefon">Telefon</label>
                    <input id="telefon" name="telefon" type="tel" value="<?= guvenli($veli['telefon']) ?>" inputmode="numeric" maxlength="11" pattern="0[2-5][0-9]{9}" required aria-describedby="telefon_bilgi telefon_hata" <?= isset($hatalar['telefon']) ? 'aria-invalid="true"' : '' ?>>
                    <small id="telefon_bilgi">Başında 0 olacak şekilde, boşluksuz 11 rakam yazın.</small>
                    <small class="alan-hata" id="telefon_hata"><?= guvenli($hatalar['telefon'] ?? '') ?></small>
                </div>
            </div>
            <div class="alan">
                <label for="eposta">E-posta <span class="istege-bagli">(isteğe bağlı)</span></label>
                <input id="eposta" name="eposta" type="email" value="<?= guvenli($veli['eposta']) ?>" maxlength="150" aria-describedby="eposta_hata" <?= isset($hatalar['eposta']) ? 'aria-invalid="true"' : '' ?>>
                <small class="alan-hata" id="eposta_hata"><?= guvenli($hatalar['eposta'] ?? '') ?></small>
            </div>
            <div class="alan">
                <label for="adres">Adres <span class="istege-bagli">(isteğe bağlı)</span></label>
                <textarea id="adres" name="adres" rows="3" maxlength="500" aria-describedby="adres_hata" <?= isset($hatalar['adres']) ? 'aria-invalid="true"' : '' ?>><?= guvenli($veli['adres']) ?></textarea>
                <small class="alan-hata" id="adres_hata"><?= guvenli($hatalar['adres'] ?? '') ?></small>
            </div>
            <div class="islemler">
                <button type="submit" class="buton"><?= $islem === 'duzenle' ? 'Değişiklikleri kaydet' : 'Veliyi kaydet' ?></button>
                <a class="buton ikincil" href="veliler.php">Vazgeç</a>
            </div>
        </form>
    </section>
<?php endif; ?>
<section class="kutu">
    <div class="bolum-basligi">
        <h2>Veli listesi</h2>
        <a class="buton" href="veliler.php?islem=ekle">Veli ekle</a>
    </div>
    <form method="get" action="veliler.php" class="arama-formu" role="search">
        <div class="alan">
            <label for="arama">Veli adıyla ara</label>
            <input id="arama" name="arama" type="search" value="<?= guvenli($arama) ?>" maxlength="100">
        </div>
        <button type="submit" class="buton ikincil">Ara</button>
        <a href="veliler.php">Temizle</a>
    </form>
    <p class="liste-bilgisi"><?= guvenli($veliler->num_rows) ?> kayıt listeleniyor.</p>
    <?php if ($veliler->num_rows === 0): ?>
        <p class="bos-liste"><?= $arama !== '' ? 'Aramanıza uygun veli bulunamadı.' : 'Henüz veli kaydı yok. Veli ekle düğmesiyle başlayabilirsiniz.' ?></p>
    <?php else: ?>
        <div class="tablo-alani" role="region" aria-label="Veli listesi" tabindex="0">
            <table>
                <thead><tr><th scope="col">Ad soyad</th><th scope="col">Telefon</th><th scope="col">E-posta</th><th scope="col">Öğrenci sayısı</th><th scope="col">İşlem</th></tr></thead>
                <tbody>
                <?php while ($kayit = $veliler->fetch_assoc()): ?>
                    <tr>
                        <td><?= guvenli($kayit['ad_soyad']) ?></td>
                        <td><?= guvenli($kayit['telefon']) ?></td>
                        <td><?= guvenli($kayit['eposta'] ?? '—') ?></td>
                        <td><?= guvenli($kayit['ogrenci_sayisi']) ?></td>
                        <td><a href="veliler.php?islem=duzenle&amp;id=<?= guvenli($kayit['id']) ?>" aria-label="<?= guvenli($kayit['ad_soyad']) ?> bilgilerini düzenle">Düzenle</a></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
