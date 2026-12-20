<?php
require_once __DIR__ . '/../includes/functions.php';

$hatalar = [];
$ad = metin($_POST['ad_soyad'] ?? '');
$telefon = metin($_POST['telefon'] ?? '');
$okul = metin($_POST['okul'] ?? '');
$mahalle = metin($_POST['mahalle'] ?? '');
$notu = metin($_POST['notu'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol();
    if (mb_strlen($ad) < 2 || mb_strlen($ad) > 100) {
        $hatalar['ad_soyad'] = 'Ad ve soyadınızı yazın.';
    }
    if (!preg_match('/\A0[2-5][0-9]{9}\z/', $telefon)) {
        $hatalar['telefon'] = 'Telefonu 0 ile başlayan 11 rakam olarak yazın.';
    }
    if (mb_strlen($okul) < 2 || mb_strlen($okul) > 150) {
        $hatalar['okul'] = 'Okul adını 2–150 karakterle yazın.';
    }
    if (mb_strlen($mahalle) < 2 || mb_strlen($mahalle) > 120) {
        $hatalar['mahalle'] = 'İlçe ve mahalle bilgisini 2–120 karakterle yazın.';
    }
    if (mb_strlen($notu) > 500) {
        $hatalar['notu'] = 'Mesaj en fazla 500 karakter olabilir.';
    }
    if (time() - ($_SESSION['son_basvuru'] ?? 0) < 60) {
        $hatalar[] = 'Yeni bir başvuru için lütfen bir dakika bekleyin.';
    }
    if (!$hatalar) {
        require __DIR__ . '/../includes/baglanti.php';
        $baglanti->execute_query('INSERT INTO basvurular (ad_soyad, telefon, okul, mahalle, notu)
            VALUES (?, ?, ?, ?, ?)', [$ad, $telefon, $okul, $mahalle, $notu === '' ? null : $notu]);
        $_SESSION['son_basvuru'] = time();
        $_SESSION['basvuru_alindi'] = true;
        header('Location: index.php#basvuru', true, 303);
        exit;
    }
}
$sayfa_basligi = 'Öğrenci servis hizmetleri';
require __DIR__ . '/../includes/site_ust.php';
?>
<main id="icerik" class="ana-site">
    <section class="tanitim">
        <div class="genislik tanitim-icerik">
            <div class="tanitim-metin">
                <p class="yer"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M19 10c0 5-7 12-7 12S5 15 5 10a7 7 0 0 1 14 0Z"/><circle cx="12" cy="10" r="2.4"/></svg>Kocaeli · Öğrenci servis hizmetleri</p>
                <h1>Okul servisi<br><span>bir bakışta.</span></h1>
                <p>Çocuğunuzun hangi duraktan bineceğini, servis saatlerini ve aylık ödemelerinizi kolayca takip edin.</p>
                <div class="islemler">
                    <a class="buton" href="veli_paneli.php">Veli paneline git <span aria-hidden="true">→</span></a>
                    <a class="buton ikincil" href="#basvuru">Servise başvur</a>
                </div>
            </div>
            <img class="okul-yolu" src="assets/okul-yolu.svg" width="640" height="430" alt="Okulun önündeki durakta sarı öğrenci servisi">
        </div>
    </section>
    <section class="genislik hizmetler" id="hizmetler" aria-label="Veli panelindeki hizmetler">
        <article>
            <svg aria-hidden="true" viewBox="0 0 32 32"><circle cx="7" cy="24" r="3"/><path d="M10 24h13a4 4 0 1 0 0-8H9a4 4 0 0 1 0-8h3m15 0c0 4-5 9-5 9s-5-5-5-9a5 5 0 1 1 10 0Z"/><circle cx="22" cy="8" r="1"/></svg>
            <div><h2>Sefer ve durak</h2><p>Gidiş ve dönüş saatlerini, durak adını ve araç plakasını görün.</p></div>
        </article>
        <article>
            <svg aria-hidden="true" viewBox="0 0 32 32"><rect x="4" y="6" width="24" height="22" rx="4"/><path d="M10 3v6m12-6v6M4 13h24M10 20l4 4 7-7"/></svg>
            <div><h2>Aylık ücretler</h2><p>Her ayın servis ücretini, kalan borcu ve son ödeme tarihini kontrol edin.</p></div>
        </article>
        <article>
            <svg aria-hidden="true" viewBox="0 0 32 32"><path d="M7 28V4l3 2 3-2 3 2 3-2 3 2 3-2v24l-3-2-3 2-3-2-3 2-3-2-3 2ZM12 12h8m-8 5h8m-8 5h4"/></svg>
            <div><h2>Ödeme geçmişi</h2><p>Ödediğiniz tutarları tarih ve ödeme türüyle birlikte inceleyin.</p></div>
        </article>
    </section>
    <section class="basvuru" id="basvuru">
        <div class="genislik basvuru-icerik">
            <div>
                <h2>Servis başvurusu<br>ve iletişim</h2>
                <p>Güzergâh bilgisi, servis başvurusu veya veli hesabı desteği için formu doldurun.</p>
                <p>Servis yöneticisi talebinizi inceler. Yeni veli hesabı, kaydınız doğrulandıktan sonra açılır.</p>
                <p>Hesabınıza giremiyorsanız sorunu mesaj alanına yazın. Şifrenizi paylaşmayın.</p>
            </div>
            <form method="post" action="index.php#basvuru" class="kutu">
                <?php if (isset($_SESSION['basvuru_alindi'])): ?>
                    <p class="mesaj basari" role="status">Başvurunuz alındı ve servis yöneticisine iletildi.</p>
                    <?php unset($_SESSION['basvuru_alindi']); ?>
                <?php endif; ?>
                <?php require __DIR__ . '/../includes/form_hatalari.php'; ?>
                <input type="hidden" name="csrf" value="<?= guvenli($_SESSION['csrf']) ?>">
                <div class="form-satiri">
                    <div class="alan">
                        <label for="ad_soyad">Veli adı ve soyadı</label>
                        <input id="ad_soyad" <?= hata_bilgisi($hatalar, 'ad_soyad') ?> name="ad_soyad" autocomplete="name" maxlength="100" value="<?= guvenli($ad) ?>" required>
                    </div>
                    <div class="alan">
                        <label for="telefon">Telefon</label>
                        <input id="telefon" <?= hata_bilgisi($hatalar, 'telefon') ?> name="telefon" type="tel" placeholder="05XXXXXXXXX" autocomplete="tel" pattern="0[2-5][0-9]{9}" maxlength="11" value="<?= guvenli($telefon) ?>" required>
                    </div>
                    <div class="alan">
                        <label for="okul">Okul adı</label>
                        <input id="okul" <?= hata_bilgisi($hatalar, 'okul') ?> name="okul" maxlength="150" value="<?= guvenli($okul) ?>" required>
                    </div>
                    <div class="alan">
                        <label for="mahalle">İlçe ve mahalle</label>
                        <input id="mahalle" <?= hata_bilgisi($hatalar, 'mahalle') ?> name="mahalle" maxlength="120" value="<?= guvenli($mahalle) ?>" required>
                    </div>
                </div>
                <div class="alan">
                    <label for="notu">Mesaj <span class="istege-bagli">(isteğe bağlı)</span></label>
                    <textarea name="notu" id="notu" <?= hata_bilgisi($hatalar, 'notu', 'gizlilik') ?> rows="3" maxlength="500"><?= guvenli($notu) ?></textarea>
                    <small id="gizlilik">Açık adres, öğrenci kimlik bilgisi veya şifre yazmayın.</small>
                </div>
                <button class="buton">Talebi gönder</button>
            </form>
        </div>
    </section>
</main>
<?php require __DIR__ . '/../includes/site_alt.php'; ?>
