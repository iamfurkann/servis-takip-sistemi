<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/baglanti.php';

$islem = metin($_GET['islem'] ?? '');
$id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$hatalar = [];
$ogrenci = ['ad_soyad' => '', 'okul_id' => 0, 'ogrenci_no' => '', 'sinif' => '', 'veli_id' => 0];
$okullar = $baglanti->query('SELECT id, okul_adi FROM okullar ORDER BY okul_adi')->fetch_all(MYSQLI_ASSOC);
$veliler = $baglanti->query('SELECT id, ad_soyad, telefon FROM veliler ORDER BY ad_soyad, id')->fetch_all(MYSQLI_ASSOC);

$arama = mb_substr(metin($_GET['arama'] ?? ''), 0, 100);
$okul_filtresi = filter_var($_GET['okul'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$veli_filtresi = filter_var($_GET['veli'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$sayfa = sayfa_numarasi();
$filtreler = ['arama' => $arama, 'okul' => $okul_filtresi, 'veli' => $veli_filtresi];

if ($islem === 'duzenle') {
    $sorgu = $baglanti->prepare('SELECT * FROM ogrenciler WHERE id = ?');
    $sorgu->bind_param('i', $id);
    $sorgu->execute();
    $ogrenci = $sorgu->get_result()->fetch_assoc();
    if (!$ogrenci) {
        http_response_code(404);
        exit('Öğrenci kaydı bulunamadı.');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol();
    if (!in_array($islem, ['ekle', 'duzenle'], true)) {
        http_response_code(400);
        exit('Geçersiz işlem.');
    }
    $ogrenci['ad_soyad'] = metin($_POST['ad_soyad'] ?? '');
    $ogrenci['ogrenci_no'] = metin($_POST['ogrenci_no'] ?? '');
    $ogrenci['sinif'] = metin($_POST['sinif'] ?? '');
    $ogrenci['okul_id'] = filter_var($_POST['okul_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
    $ogrenci['veli_id'] = filter_var($_POST['veli_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;

    if (mb_strlen($ogrenci['ad_soyad']) < 2 || mb_strlen($ogrenci['ad_soyad']) > 100) {
        $hatalar['ad_soyad'] = 'Ad soyad 2 ile 100 karakter arasında olmalıdır.';
    }
    if (!preg_match('/\A[0-9]{1,20}\z/', $ogrenci['ogrenci_no'])) {
        $hatalar['ogrenci_no'] = 'Öğrenci numarası 1 ile 20 rakam arasında olmalıdır.';
    } else {
        $ogrenci['ogrenci_no'] = ltrim($ogrenci['ogrenci_no'], '0');
        if ($ogrenci['ogrenci_no'] === '') {
            $hatalar['ogrenci_no'] = 'Öğrenci numarası sıfırdan büyük olmalıdır.';
        }
    }
    if ($ogrenci['sinif'] === '' || mb_strlen($ogrenci['sinif']) > 20) {
        $hatalar['sinif'] = 'Sınıf zorunludur ve en fazla 20 karakter olabilir.';
    }
    if (!in_array($ogrenci['okul_id'], array_column($okullar, 'id'))) {
        $hatalar['okul_id'] = 'Kayıtlı okullardan birini seçin.';
    }
    if (!in_array($ogrenci['veli_id'], array_column($veliler, 'id'))) {
        $hatalar['veli_id'] = 'Kayıtlı velilerden birini seçin.';
    }

    if (!$hatalar) {
        try {
            if ($islem === 'duzenle') {
                $sorgu = $baglanti->prepare('UPDATE ogrenciler SET ad_soyad = ?, okul_id = ?, ogrenci_no = ?, sinif = ?, veli_id = ? WHERE id = ?');
                $sorgu->bind_param('sissii', $ogrenci['ad_soyad'], $ogrenci['okul_id'], $ogrenci['ogrenci_no'], $ogrenci['sinif'], $ogrenci['veli_id'], $id);
            } else {
                $sorgu = $baglanti->prepare('INSERT INTO ogrenciler (ad_soyad, okul_id, ogrenci_no, sinif, veli_id) VALUES (?, ?, ?, ?, ?)');
                $sorgu->bind_param('sissi', $ogrenci['ad_soyad'], $ogrenci['okul_id'], $ogrenci['ogrenci_no'], $ogrenci['sinif'], $ogrenci['veli_id']);
            }
            $sorgu->execute();
            $_SESSION['basari'] = $islem === 'duzenle' ? 'Öğrenci bilgileri güncellendi.' : 'Öğrenci kaydı eklendi.';
            header('Location: ogrenciler.php?' . http_build_query($filtreler + ['sayfa' => $sayfa]), true, 303);
            exit;
        } catch (mysqli_sql_exception $hata) {
            if ($hata->getCode() === 1062) {
                $hatalar['ogrenci_no'] = 'Bu okulda aynı öğrenci numarası zaten kayıtlı.';
            } elseif ($hata->getCode() === 1452) {
                $hatalar['kayit'] = 'Seçilen okul veya veli artık bulunamıyor. Sayfayı yenileyin.';
            } else {
                throw $hata;
            }
        }
    }
}

$aranan = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $arama) . '%';
// Sayı ve liste aynı filtreleri kullansın.
$kosul = " WHERE (ogrenciler.ad_soyad LIKE ? ESCAPE '!' OR ogrenci_no LIKE ? ESCAPE '!')
    AND (? = 0 OR okul_id = ?) AND (? = 0 OR veli_id = ?)";
$degerler = [$aranan, $aranan, $okul_filtresi, $okul_filtresi, $veli_filtresi, $veli_filtresi];
$toplam = (int) $baglanti->execute_query("SELECT COUNT(*) FROM ogrenciler" . $kosul, $degerler)->fetch_row()[0];
require __DIR__ . '/../includes/sayfalama.php';
$liste_adresi = 'ogrenciler.php?' . http_build_query($filtreler + ['sayfa' => $sayfa]);

$degerler[] = $atla;
$ogrenciler = $baglanti->execute_query("SELECT ogrenciler.*, okullar.okul_adi, veliler.ad_soyad AS veli_adi
    FROM ogrenciler
    INNER JOIN okullar ON ogrenciler.okul_id = okullar.id
    INNER JOIN veliler ON ogrenciler.veli_id = veliler.id"
    . $kosul . " ORDER BY ogrenciler.ad_soyad, ogrenciler.id LIMIT 20 OFFSET ?", $degerler);

$sayfa_basligi = 'Öğrenciler';
$aktif_sayfa = 'ogrenciler';
require __DIR__ . '/../includes/header.php';
?>
<p class="aciklama">Öğrenci kimlik, okul ve veli bilgilerini yönetin.</p>
<?php if (in_array($islem, ['ekle', 'duzenle'], true)): ?>
    <section class="kutu kayit-formu">
        <h2><?= $islem === 'duzenle' ? 'Öğrenci bilgilerini düzenle' : 'Öğrenci ekle' ?></h2>
        <p class="aciklama">Tüm alanlar zorunludur. Bu kayıt öğrencinin servis hizmetini başlatmaz.</p>
        <?php if (!$okullar): ?>
            <p class="mesaj bilgi">Önce <a href="okullar.php?islem=ekle">okul ekleyin</a>.</p>
        <?php endif; ?>
        <?php if (!$veliler): ?>
            <p class="mesaj bilgi">Öğrenci eklemeden önce <a href="veliler.php?islem=ekle">veli kaydı oluşturun</a>.</p>
        <?php endif; ?>
        <?php if ($hatalar): ?><p class="mesaj hata" role="alert"><?= guvenli($hatalar['kayit'] ?? 'Kayıt yapılamadı. İşaretli alanları kontrol edin.') ?></p><?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= guvenli($_SESSION['csrf']) ?>">
            <div class="form-satiri">
                <div class="alan">
                    <label for="ad_soyad">Ad soyad</label>
                    <input id="ad_soyad" name="ad_soyad" value="<?= guvenli($ogrenci['ad_soyad']) ?>" minlength="2" maxlength="100" required aria-describedby="ad_soyad_hata" <?= isset($hatalar['ad_soyad']) ? 'aria-invalid="true"' : '' ?>>
                    <small class="alan-hata" id="ad_soyad_hata"><?= guvenli($hatalar['ad_soyad'] ?? '') ?></small>
                </div>
                <div class="alan">
                    <label for="okul_id">Okul</label>
                    <select id="okul_id" name="okul_id" required aria-describedby="okul_hata" <?= isset($hatalar['okul_id']) ? 'aria-invalid="true"' : '' ?>>
                        <option value="">Okul seçin</option>
                        <?php foreach ($okullar as $okul): ?>
                            <option value="<?= guvenli($okul['id']) ?>" <?= $ogrenci['okul_id'] == $okul['id'] ? 'selected' : '' ?>><?= guvenli($okul['okul_adi']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="alan-hata" id="okul_hata"><?= guvenli($hatalar['okul_id'] ?? '') ?></small>
                </div>
                <div class="alan">
                    <label for="ogrenci_no">Öğrenci numarası</label>
                    <input id="ogrenci_no" name="ogrenci_no" value="<?= guvenli($ogrenci['ogrenci_no']) ?>" inputmode="numeric" pattern="[0-9]{1,20}" maxlength="20" required aria-describedby="numara_bilgi numara_hata" <?= isset($hatalar['ogrenci_no']) ? 'aria-invalid="true"' : '' ?>>
                    <small id="numara_bilgi">Yalnızca rakam yazın. Başlangıçtaki sıfırlar kaldırılır.</small>
                    <small class="alan-hata" id="numara_hata"><?= guvenli($hatalar['ogrenci_no'] ?? '') ?></small>
                </div>
                <div class="alan">
                    <label for="sinif">Sınıf</label>
                    <input id="sinif" name="sinif" value="<?= guvenli($ogrenci['sinif']) ?>" placeholder="Örn. 5/A" maxlength="20" required aria-describedby="sinif_hata" <?= isset($hatalar['sinif']) ? 'aria-invalid="true"' : '' ?>>
                    <small class="alan-hata" id="sinif_hata"><?= guvenli($hatalar['sinif'] ?? '') ?></small>
                </div>
            </div>
            <div class="alan">
                <label for="veli_id">Veli</label>
                <select id="veli_id" name="veli_id" required aria-describedby="veli_hata" <?= isset($hatalar['veli_id']) ? 'aria-invalid="true"' : '' ?>>
                    <option value="">Veli seçin</option>
                    <?php foreach ($veliler as $veli): ?>
                        <option value="<?= guvenli($veli['id']) ?>" <?= $ogrenci['veli_id'] == $veli['id'] ? 'selected' : '' ?>><?= guvenli($veli['ad_soyad'] . ' — ' . $veli['telefon']) ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="alan-hata" id="veli_hata"><?= guvenli($hatalar['veli_id'] ?? '') ?></small>
            </div>
            <div class="islemler">
                <button type="submit" class="buton" <?= !$okullar || !$veliler ? 'disabled' : '' ?>><?= simge('kaydet') ?> <?= $islem === 'duzenle' ? 'Değişiklikleri kaydet' : 'Öğrenciyi kaydet' ?></button>
                <a class="buton ikincil" href="<?= guvenli($liste_adresi) ?>">Vazgeç</a>
            </div>
        </form>
    </section>
<?php endif; ?>
<section class="kutu">
    <div class="bolum-basligi">
        <div class="liste-basligi">
            <h2>Öğrenci listesi</h2>
            <p class="liste-bilgisi"><?= $toplam ?> kayıt listeleniyor.</p>
        </div>
        <?php if ($islem !== 'ekle'): ?>
            <a class="buton" href="<?= guvenli($liste_adresi) ?>&amp;islem=ekle"><?= simge('ekle') ?> Öğrenci ekle</a>
        <?php endif; ?>
    </div>
    <form method="get" action="ogrenciler.php" class="arama-formu ogrenci-filtresi" role="search">
        <div class="alan">
            <label for="arama">Öğrenci ara</label>
            <input id="arama" name="arama" type="search" placeholder="Ad soyad veya numara" value="<?= guvenli($arama) ?>" maxlength="100">
        </div>
        <div class="alan">
            <label for="okul">Okul</label>
            <select id="okul" name="okul">
                <option value="">Tüm okullar</option>
                <?php foreach ($okullar as $okul): ?>
                    <option value="<?= guvenli($okul['id']) ?>" <?= $okul_filtresi == $okul['id'] ? 'selected' : '' ?>><?= guvenli($okul['okul_adi']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="alan">
            <label for="veli">Veli</label>
            <select name="veli" id="veli">
                <option value="">Tüm veliler</option>
                <?php foreach ($veliler as $secim): ?>
                    <option value="<?= (int) $secim['id'] ?>" <?= $veli_filtresi == $secim['id'] ? 'selected' : '' ?>><?= guvenli($secim['ad_soyad'] . ' / ' . $secim['telefon']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filtre-islemleri">
            <button type="submit" class="buton ikincil"><?= simge('ara') ?> Ara</button>
            <a href="ogrenciler.php">Temizle</a>
        </div>
    </form>
    <?php if ($ogrenciler->num_rows === 0): ?>
        <p class="bos-liste"><?= $arama !== '' || $okul_filtresi || $veli_filtresi ? 'Aramanıza uygun öğrenci bulunamadı.' : 'Henüz öğrenci kaydı yok. Öğrenci ekle düğmesiyle başlayabilirsiniz.' ?></p>
    <?php else: ?>
        <div class="tablo-alani" role="region" aria-label="Öğrenci listesi" tabindex="0">
            <table>
                <thead><tr><th scope="col">Ad soyad</th><th scope="col">Okul</th><th scope="col">Numara</th><th scope="col">Sınıf</th><th scope="col">Veli</th><th scope="col">İşlem</th></tr></thead>
                <tbody>
                <?php while ($kayit = $ogrenciler->fetch_assoc()): ?>
                    <tr>
                        <td data-alan="Ad soyad"><?= guvenli($kayit['ad_soyad']) ?></td>
                        <td data-alan="Okul"><?= guvenli($kayit['okul_adi']) ?></td>
                        <td data-alan="Numara"><?= guvenli($kayit['ogrenci_no']) ?></td>
                        <td data-alan="Sınıf"><?= guvenli($kayit['sinif']) ?></td>
                        <td data-alan="Veli"><?= guvenli($kayit['veli_adi']) ?></td>
                        <td data-alan="İşlem">
                            <a class="duzenle" href="<?= guvenli($liste_adresi) ?>&amp;islem=duzenle&amp;id=<?= guvenli($kayit['id']) ?>"
                                aria-label="Düzenle · <?= guvenli($kayit['ad_soyad'] . ' / ' . $kayit['okul_adi'] . ' / ' . $kayit['ogrenci_no']) ?>">
                                <?= simge('duzenle') ?> Düzenle
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php sayfa_baglantilari($sayfa, $son_sayfa, $filtreler); ?>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
