<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/baglanti.php';
require_once __DIR__ . '/../includes/borc.php';

$hatalar = [];
$onay_id = 0;
$hata_alani = '';
$donem = metin($_GET['donem'] ?? date('Y-m'));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol();
    $islem_donemi = metin($_POST['donem'] ?? '');
    $islem = metin($_POST['islem'] ?? '');
    try {
        if (!donem_gecerli($donem) || !donem_gecerli($islem_donemi)) {
            throw new DomainException('Geçerli bir dönem seçin.');
        }
        // Formun gönderildiği ay, listede gösterilen ayla aynı olmalı.
        if (!isset($_GET['donem']) || $islem_donemi !== $donem || isset($_GET['ay_sec'])) {
            throw new DomainException('İşlem dönemi açık olan ayla uyuşmuyor. Dönemi yeniden görüntüleyin.');
        }
        if ($islem === 'olustur') {
            $_SESSION['basari'] = aylik_borc_olustur($baglanti, $donem);
        } elseif ($islem === 'onayla') {
            $ogrenci_id = filter_var($_POST['ogrenci_id'] ?? '', FILTER_VALIDATE_INT);
            $tutar = metin($_POST['tutar'] ?? '');
            $vade = metin($_POST['vade'] ?? '');
            $gerekce = metin($_POST['gerekce'] ?? '');
            $onay_id = $ogrenci_id;
            if (kurus($tutar) < 0 || kurus($tutar) > 9999999999) {
                $hata_alani = 'tutar';
                throw new DomainException('Tutarı 0 ile 99.999.999,99 TL arasında, en fazla iki ondalık basamakla yazın.');
            }
            if (!tarih_gecerli($vade) || substr($vade, 0, 7) !== $donem) {
                $hata_alani = 'vade';
                throw new DomainException('Son ödeme tarihini seçili ayın içinden seçin.');
            }
            if (mb_strlen($gerekce) < 3 || mb_strlen($gerekce) > 500) {
                $hata_alani = 'gerekce';
                throw new DomainException('Ücretin nasıl belirlendiğini 3–500 karakterle açıklayın.');
            }
            islem_baslat($baglanti);
            $hizmetler = donem_hizmetleri($baglanti, $donem)[$ogrenci_id] ?? [];
            if (!$hizmetler || tam_ay($hizmetler, $donem)) {
                throw new DomainException('Bu öğrenci için inceleme bekleyen kayıt bulunamadı.');
            }
            $aciklama = 'Yönetici #' . $_SESSION['yonetici_id'] . ', hizmetler '
                . implode(', ', array_column($hizmetler, 'id')) . '. ' . $gerekce;
            $baglanti->execute_query('INSERT INTO borclar (ogrenci_id, yil, ay, tutar, son_odeme, hesaplama)
                VALUES (?, ?, ?, ?, ?, ?)', [$ogrenci_id, substr($donem, 0, 4), substr($donem, 5),
                str_replace(',', '.', $tutar), $vade, $aciklama]);
            $baglanti->commit();
            $_SESSION['basari'] = 'İncelenen dönem kaydedildi.';
        } else {
            throw new DomainException('Geçersiz işlem.');
        }
        header('Location: borclar.php?donem=' . $donem, true, 303);
        exit;
    } catch (DomainException $hata) {
        $baglanti->rollback();
        if ($hata_alani !== '') {
            $hatalar[$hata_alani . '-' . $onay_id] = $hata->getMessage();
        } else {
            $hatalar[] = $hata->getMessage();
        }
    }
}
if (!donem_gecerli($donem)) {
    $donem = date('Y-m');
    $hatalar[] = 'Geçersiz dönem yerine bu ay gösteriliyor.';
}
$ay_sec = isset($_GET['ay_sec']);
$bekleyenler = [];
if (!$ay_sec) {
    $borclar = $baglanti->execute_query($borc_sorgusu . ' WHERE b.yil = ? AND b.ay = ?
        ORDER BY b.son_odeme, o.ad_soyad', [substr($donem, 0, 4), substr($donem, 5)]);
    $bekleyenler = donem_hizmetleri($baglanti, $donem);
}

$sayfa_basligi = 'Aylık borçlar';
$aktif_sayfa = 'borclar';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/form_hatalari.php';
?>
<p class="aciklama">Tam ay hizmet alan öğrenciler için seçtiğiniz dönemin borcunu oluşturun. Mevcut borçlar korunur.</p>
<section class="kutu">
    <div class="bolum-basligi donem-secimi">
        <form method="get" class="arama-formu">
            <div class="alan">
                <label for="donem">Borç dönemi</label>
                <input type="month" name="donem" id="donem" value="<?= guvenli($donem) ?>" <?= $ay_sec ? 'required' : 'readonly' ?>>
            </div>
            <button class="buton ikincil" id="donem-goster" <?= $ay_sec ? '' : 'hidden' ?>><?= simge('filtre') ?> Göster</button>
            <?php if (!$ay_sec): ?>
                <a class="buton ikincil" id="ay-sec" href="?ay_sec=1&amp;donem=<?= guvenli($donem) ?>">Ay değiştir</a>
            <?php endif; ?>
        </form>
        <?php if ($ay_sec): ?>
            <a href="?donem=<?= guvenli($donem) ?>">Vazgeç</a>
        <?php else: ?>
            <form method="post" action="?donem=<?= guvenli($donem) ?>">
                <input type="hidden" name="csrf" value="<?= guvenli($_SESSION['csrf']) ?>">
                <input type="hidden" name="islem" value="olustur">
                <input type="hidden" name="donem" value="<?= guvenli($donem) ?>">
                <button class="buton" id="borc-olustur"><?= simge('ekle') ?> <?= date('m.Y', strtotime($donem . '-01')) ?> borçlarını oluştur</button>
            </form>
        <?php endif; ?>
    </div>
    <?php if (!$ay_sec): ?>
        <p class="mesaj bilgi" id="donem-uyarisi" role="status" hidden>Önce seçtiğiniz dönemi “Göster” düğmesiyle açın.</p>
        <?php if (!$borclar->num_rows): ?>
            <p class="bos-liste">Bu dönemde henüz borç kaydı yok.</p>
        <?php else: ?>
            <div class="tablo-alani" role="region" aria-label="Aylık borçlar" tabindex="0">
                <table>
                    <thead><tr><th scope="col">Öğrenci</th><th scope="col" class="tutar">Borç</th><th scope="col" class="tutar">Ödenen</th><th scope="col" class="tutar">Kalan</th><th scope="col">Son ödeme</th><th scope="col">Durum</th><th scope="col">İşlem</th></tr></thead>
                    <tbody>
                    <?php foreach ($borclar as $borc): ?>
                        <tr>
                            <td data-alan="Öğrenci"><?= guvenli($borc['ad_soyad']) ?><small><?= guvenli($borc['okul_adi'] . ' / ' . $borc['ogrenci_no']) ?></small></td>
                            <td data-alan="Borç" class="tutar"><?= para(kurus($borc['tutar'])) ?></td>
                            <td data-alan="Ödenen" class="tutar"><?= para(kurus($borc['odenen'])) ?></td>
                            <td data-alan="Kalan" class="tutar"><strong><?= para(kurus($borc['kalan'])) ?></strong></td>
                            <td data-alan="Son ödeme"><?= date('d.m.Y', strtotime($borc['son_odeme'])) ?></td>
                            <td data-alan="Durum">
                                <?php if ($borc['kalan'] == 0): ?>
                                    <span class="durum aktif">Kapandı</span>
                                <?php else: ?>
                                    <span class="durum bekliyor"><?= $borc['odenen'] > 0 ? 'Kısmen ödendi' : 'Ödenmedi' ?></span>
                                <?php endif; ?>
                                <?php if ($borc['kalan'] > 0 && $borc['son_odeme'] < date('Y-m-d')): ?>
                                    <small class="gecikmis">Gecikmiş</small>
                                <?php endif; ?>
                            </td>
                            <td data-alan="İşlem">
                                <a href="odemeler.php?borc=<?= (int) $borc['id'] ?>">Ödemeler<span class="ekran-okuyucu"> · <?= guvenli($borc['ad_soyad']) ?> için ödeme kaydı ve geçmişi</span></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php if ($bekleyenler): ?>
<section class="kutu bekleyenler">
    <h2>Borç oluşturulmamış hizmetler</h2>
    <?php foreach ($bekleyenler as $ogrenci_id => $hizmetler): ?>
        <h3><?= guvenli($hizmetler[0]['ad_soyad'] . ' / ' . $hizmetler[0]['okul_adi'] . ' / ' . $hizmetler[0]['ogrenci_no']) ?></h3>
        <?php foreach ($hizmetler as $hizmet): ?>
            <p><?= guvenli($hizmet['guzergah_adi']) ?> ·
                <?= date('d.m.Y', strtotime($hizmet['baslangic'])) ?> – <?= date('d.m.Y', strtotime($hizmet['bitis'])) ?>
                · Aylık <?= para(kurus($hizmet['ucret'])) ?> <?= $hizmet['aktif'] ? '' : '(Pasif)' ?></p>
        <?php endforeach; ?>
        <?php if (tam_ay($hizmetler, $donem)): ?>
            <p class="liste-bilgisi">Toplu işlemle oluşturulabilir.</p>
        <?php else: ?>
            <?php $acik = $onay_id == $ogrenci_id; ?>
            <details <?= $acik ? 'open' : '' ?>>
                <summary>Kısmi ay, pasif hizmet veya tarife değişikliği için tutarı incele<span class="ekran-okuyucu"> · <?= guvenli($hizmetler[0]['ad_soyad']) ?></span></summary>
                <form method="post" action="?donem=<?= guvenli($donem) ?>">
                    <input type="hidden" name="csrf" value="<?= guvenli($_SESSION['csrf']) ?>">
                    <input type="hidden" name="islem" value="onayla">
                    <input type="hidden" name="donem" value="<?= guvenli($donem) ?>">
                    <input type="hidden" name="ogrenci_id" value="<?= (int) $ogrenci_id ?>">
                    <div class="form-satiri">
                        <div class="alan">
                            <label for="tutar-<?= (int) $ogrenci_id ?>">Onaylanan tutar (TL)</label>
                            <input id="tutar-<?= (int) $ogrenci_id ?>" <?= hata_bilgisi($hatalar, 'tutar-' . $ogrenci_id) ?> name="tutar" inputmode="decimal" value="<?= $acik ? guvenli($tutar) : '' ?>" required>
                        </div>
                        <div class="alan">
                            <label for="vade-<?= (int) $ogrenci_id ?>">Son ödeme tarihi</label>
                            <input type="date" id="vade-<?= (int) $ogrenci_id ?>" <?= hata_bilgisi($hatalar, 'vade-' . $ogrenci_id) ?> name="vade" value="<?= $acik ? guvenli($vade) : '' ?>" required>
                        </div>
                    </div>
                    <label>Hesaplama gerekçesi
                        <input id="gerekce-<?= (int) $ogrenci_id ?>" <?= hata_bilgisi($hatalar, 'gerekce-' . $ogrenci_id) ?> name="gerekce" minlength="3" maxlength="500" value="<?= $acik ? guvenli($gerekce) : '' ?>" required>
                    </label>
                    <button class="buton"><?= simge('kaydet') ?> Tutarı onayla</button>
                </form>
            </details>
        <?php endif; ?>
    <?php endforeach; ?>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
