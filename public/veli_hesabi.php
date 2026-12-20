<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/baglanti.php';

$veli_id = filter_var($_GET['veli'] ?? '', FILTER_VALIDATE_INT);
$veli = $baglanti->execute_query('SELECT v.ad_soyad, v.telefon, h.kullanici_adi, h.aktif
    FROM veliler v LEFT JOIN veli_hesaplari h ON h.veli_id = v.id
    WHERE v.id = ?', [$veli_id])->fetch_assoc();
if (!$veli) {
    http_response_code(404);
    exit('Veli bulunamadı.');
}
$hesap_var = $veli['kullanici_adi'] !== null;
$kullanici = $veli['kullanici_adi'] ?? '';
$hatalar = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol();
    $islem = metin($_POST['islem'] ?? '');
    if ($hesap_var && in_array($islem, ['kapat', 'ac'], true)) {
        $aktif = $islem === 'ac' ? 1 : 0;
        // Eski oturum, hesap yeniden açılsa bile geçerli kalmasın.
        $baglanti->execute_query('UPDATE veli_hesaplari SET aktif = ?, oturum_surumu = oturum_surumu + 1
            WHERE veli_id = ?', [$aktif, $veli_id]);
        $_SESSION['basari'] = $aktif ? 'Veli erişimi açıldı.' : 'Veli erişimi kapatıldı.';
    } elseif ((!$hesap_var && $islem === 'olustur') || ($hesap_var && $islem === 'sifre')) {
        if (!$hesap_var) {
            $kullanici = metin($_POST['kullanici_adi'] ?? '');
            if (!preg_match('/\A[a-zA-Z0-9._-]{3,50}\z/', $kullanici)) {
                $hatalar['kullanici_adi'] = 'Kullanıcı adı için 3–50 karakter kullanın. İngilizce harf, rakam, nokta, alt çizgi ve tire geçerlidir.';
            }
        }
        $sifre = $_POST['sifre'] ?? '';
        if (!is_string($sifre) || mb_strlen(trim($sifre)) < 12 || strlen($sifre) > 72 || str_contains($sifre, "\0")) {
            $hatalar['sifre'] = 'Şifre en az 12 karakter, en fazla 72 bayt olmalıdır.';
        } elseif ($sifre !== ($_POST['tekrar'] ?? '')) {
            $hatalar['tekrar'] = 'Şifreler aynı olmalıdır.';
        }
        if (!$hatalar) {
            $ozet = password_hash($sifre, PASSWORD_DEFAULT);
            try {
                if ($hesap_var) {
                    $baglanti->execute_query('UPDATE veli_hesaplari SET sifre = ?, oturum_surumu = oturum_surumu + 1
                        WHERE veli_id = ?', [$ozet, $veli_id]);
                    $_SESSION['basari'] = 'Şifre yenilendi. Önceki veli oturumları kapatıldı.';
                } else {
                    $baglanti->execute_query('INSERT INTO veli_hesaplari (veli_id, kullanici_adi, sifre)
                        VALUES (?, ?, ?)', [$veli_id, $kullanici, $ozet]);
                    $_SESSION['basari'] = 'Veli hesabı açıldı. Giriş bilgilerini yalnızca ilgili veliyle paylaşın.';
                }
            } catch (mysqli_sql_exception $hata) {
                if ($hata->getCode() !== 1062) {
                    throw $hata;
                }
                $hatalar['kullanici_adi'] = 'Bu kullanıcı adı veya veli için zaten bir hesap var.';
            }
        }
    } else {
        $hatalar[] = 'İşlem geçersiz. Sayfayı yenileyin.';
    }
    if (!$hatalar) {
        header('Location: veli_hesabi.php?veli=' . $veli_id, true, 303);
        exit;
    }
}

$sayfa_basligi = 'Veli hesabı';
$aktif_sayfa = 'veliler';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/form_hatalari.php';
?>
<p><a href="veliler.php">← Veli listesi</a></p>
<section class="kutu">
    <h2><?= guvenli($veli['ad_soyad']) ?> · <?= guvenli($veli['telefon']) ?></h2>
    <p>Hesap açmadan önce <a href="ogrenciler.php?veli=<?= (int) $veli_id ?>">bağlı öğrencileri kontrol edin</a>. Veli yalnızca bu öğrencilerin bilgilerini görebilir.</p>
    <?php if ($hesap_var): ?>
        <p>Kullanıcı adı <strong><?= guvenli($kullanici) ?></strong> <span class="durum <?= $veli['aktif'] ? 'aktif' : '' ?>">Erişim <?= $veli['aktif'] ? 'açık' : 'kapalı' ?></span></p>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= guvenli($_SESSION['csrf']) ?>">
            <button class="buton ikincil" name="islem" value="<?= $veli['aktif'] ? 'kapat' : 'ac' ?>">
                <?= $veli['aktif'] ? 'Veli erişimini kapat' : 'Veli erişimini aç' ?>
            </button>
        </form>
    <?php endif; ?>
</section>
<section class="kutu kayit-formu">
    <h2><?= $hesap_var ? 'Şifreyi yenile' : 'Veli girişi oluştur' ?></h2>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= guvenli($_SESSION['csrf']) ?>">
        <input type="hidden" name="islem" value="<?= $hesap_var ? 'sifre' : 'olustur' ?>">
        <?php if (!$hesap_var): ?>
            <div class="alan">
                <label for="kullanici_adi">Kullanıcı adı</label>
                <input id="kullanici_adi" <?= hata_bilgisi($hatalar, 'kullanici_adi') ?> name="kullanici_adi" maxlength="50" minlength="3" value="<?= guvenli($kullanici) ?>" autocomplete="off" required>
            </div>
        <?php endif; ?>
        <div class="form-satiri">
            <div class="alan">
                <label for="sifre">Yeni şifre</label>
                <input type="password" id="sifre" <?= hata_bilgisi($hatalar, 'sifre') ?> name="sifre" autocomplete="new-password" minlength="12" required>
                <small>En az 12 karakter, en çok 72 bayt. Şifre kaydedildikten sonra görüntülenemez.</small>
            </div>
            <div class="alan">
                <label for="tekrar">Yeni şifre tekrar</label>
                <input type="password" id="tekrar" <?= hata_bilgisi($hatalar, 'tekrar') ?> name="tekrar" autocomplete="new-password" minlength="12" required>
            </div>
        </div>
        <div class="islemler">
            <button class="buton"><?= simge('kaydet') ?> <?= $hesap_var ? 'Şifreyi yenile' : 'Hesabı oluştur' ?></button>
            <a class="buton ikincil" href="veliler.php">Vazgeç</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
