<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/baglanti.php';
require_once __DIR__ . '/../includes/borc.php';

$borc_id = filter_var($_GET['borc'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$turler = ['nakit' => 'Nakit', 'havale' => 'Havale / EFT', 'kart' => 'Kart'];
$hatalar = [];
$sayfa = sayfa_numarasi();
$filtreler = $borc_id ? ['borc' => $borc_id] : [];
$islem = '';
$hata_alani = '';
$odeme_id = filter_var($_POST['odeme_id'] ?? '', FILTER_VALIDATE_INT);
$yeni_tutar = metin($_POST['yeni_tutar'] ?? '');
$yonetici_id = $_SESSION['yonetici_id'];
$tarih = metin($_POST['tarih'] ?? date('Y-m-d'));
$tutar = str_replace(',', '.', metin($_POST['tutar'] ?? ''));
$tur = metin($_POST['odeme_turu'] ?? '');
$gerekce = metin($_POST['gerekce'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol();
    $islem = metin($_POST['islem'] ?? '');
    islem_baslat($baglanti);
    try {
        // Bakiyeyi işlem sırasında yeniden oku. Form açıldıktan sonra başka ödeme gelmiş olabilir.
        $borc = $baglanti->execute_query($borc_sorgusu . ' WHERE b.id = ?', [$borc_id])->fetch_assoc();
        if (!$borc) {
            throw new DomainException('Borç bulunamadı.');
        }
        if ($islem === 'odeme') {
            $islem_no = metin($_POST['islem_no'] ?? '');
            if (!preg_match('/\A[a-f0-9]{64}\z/', $islem_no)) {
                throw new DomainException('Ödeme formunu yenileyin.');
            }
            if ($baglanti->execute_query('SELECT id FROM odemeler WHERE islem_no = ?', [$islem_no])->num_rows) {
                throw new DomainException('Bu ödeme daha önce kaydedildi.');
            }
            if (kurus($tutar) <= 0 || kurus($tutar) > kurus($borc['kalan'])) {
                $hata_alani = 'tutar';
                throw new DomainException('Ödeme sıfırdan büyük olmalı ve kalan borcu aşmamalıdır.');
            }
            if (!tarih_gecerli($tarih) || $tarih > date('Y-m-d')) {
                $hata_alani = 'tarih';
                throw new DomainException('Bugünü veya daha önceki bir tarihi seçin.');
            }
            if (!isset($turler[$tur])) {
                $hata_alani = 'odeme_turu';
                throw new DomainException('Listeden bir ödeme türü seçin.');
            }
            $baglanti->execute_query('INSERT INTO odemeler
                (borc_id, tutar, tarih, odeme_turu, yonetici_id, islem_no)
                VALUES (?, ?, ?, ?, ?, ?)', [$borc_id, $tutar, $tarih, $tur, $yonetici_id, $islem_no]);
            $mesaj = 'Ödeme kaydedildi.';
        } elseif ($islem === 'iptal' || $islem === 'duzelt') {
            if (mb_strlen($gerekce) < 3 || mb_strlen($gerekce) > 500) {
                $hata_alani = $islem === 'duzelt' ? 'duzeltme-gerekce' : 'iptal-' . $odeme_id;
                $ad = $islem === 'iptal' ? 'İptal' : 'Düzeltme';
                throw new DomainException($ad . ' gerekçesini 3–500 karakterle yazın.');
            }
            if ($islem === 'iptal') {
                $baglanti->execute_query('UPDATE odemeler
                    SET iptal_tarihi = NOW(), iptal_yonetici_id = ?, iptal_gerekcesi = ?
                    WHERE id = ? AND borc_id = ? AND iptal_tarihi IS NULL',
                    [$yonetici_id, $gerekce, $odeme_id, $borc_id]);
                if ($baglanti->affected_rows !== 1) {
                    throw new DomainException('Ödeme bulunamadı veya zaten iptal edilmiş.');
                }
                $mesaj = 'Ödeme iptali geçmişe işlendi. Gerekiyorsa doğru ödemeyi kaydedin.';
            } else {
                $hata_alani = 'yeni_tutar';
                if (kurus($yeni_tutar) > 9999999999 || kurus($yeni_tutar) < kurus($borc['odenen'])) {
                    throw new DomainException('Tutar geçersiz veya tahsilattan düşük. Olası iadeyi ayrıca inceleyin.');
                }
                if (kurus($yeni_tutar) === kurus($borc['tutar'])) {
                    throw new DomainException('Borç tutarı değişmedi.');
                }
                $yeni_tutar = str_replace(',', '.', $yeni_tutar);
                $baglanti->execute_query('INSERT INTO borc_duzeltmeleri
                    (borc_id, eski_tutar, yeni_tutar, gerekce, yonetici_id) VALUES (?, ?, ?, ?, ?)',
                    [$borc_id, $borc['tutar'], $yeni_tutar, $gerekce, $yonetici_id]);
                $baglanti->execute_query('UPDATE borclar SET tutar = ? WHERE id = ?', [$yeni_tutar, $borc_id]);
                $mesaj = 'Borç tutarı düzeltildi.';
            }
        } else {
            throw new DomainException('Geçersiz işlem.');
        }
        $baglanti->commit();
        $_SESSION['basari'] = $mesaj;
        if ($islem === 'odeme') $sayfa = 1;
        header('Location: odemeler.php?borc=' . $borc_id . '&sayfa=' . $sayfa, true, 303);
        exit;
    } catch (DomainException $hata) {
        $baglanti->rollback();
        $hatalar[$hata_alani] = $hata->getMessage();
    }
}

if ($borc_id) {
    $borc = $baglanti->execute_query($borc_sorgusu . ' WHERE b.id = ?', [$borc_id])->fetch_assoc();
    if (!$borc) {
        http_response_code(404);
        exit('Borç bulunamadı.');
    }
    $duzeltmeler = $baglanti->execute_query('SELECT d.*, y.ad_soyad FROM borc_duzeltmeleri d
        JOIN yoneticiler y ON y.id = d.yonetici_id WHERE d.borc_id = ? ORDER BY d.id DESC', [$borc_id]);
} else {
    $arama = mb_substr(metin($_GET['arama'] ?? ''), 0, 100);
    $aranan = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $arama) . '%';
    $borc_sayfa = sayfa_numarasi('borc_sayfa');
    $kosul = " WHERE b.tutar > COALESCE(p.odenen, 0) AND o.ad_soyad LIKE ? ESCAPE '!'";
    $borc_sayisi = (int) $baglanti->execute_query("SELECT COUNT(*) FROM ($borc_sorgusu $kosul) AS acik",
        [$aranan])->fetch_row()[0];
    $son_borc_sayfa = max(1, (int) ceil($borc_sayisi / 20));
    $borc_sayfa = min($borc_sayfa, $son_borc_sayfa);
    $acik_borclar = $baglanti->execute_query($borc_sorgusu . $kosul . '
        ORDER BY o.ad_soyad, o.id, b.yil, b.ay LIMIT 20 OFFSET ?', [$aranan, ($borc_sayfa - 1) * 20]);

    // Ödeme geçmişinde sayfa değiştirirken borç araması kaybolmasın.
    $filtreler = ['arama' => $arama, 'borc_sayfa' => $borc_sayfa];
}

$toplam = (int) $baglanti->execute_query('SELECT COUNT(*) FROM odemeler
    WHERE (? = 0 OR borc_id = ?)', [$borc_id, $borc_id])->fetch_row()[0];
require __DIR__ . '/../includes/sayfalama.php';

$odemeler = $baglanti->execute_query('SELECT p.*, o.ad_soyad, b.yil, b.ay,
        y.ad_soyad AS kaydeden, i.ad_soyad AS iptal_eden
    FROM odemeler p JOIN borclar b ON b.id = p.borc_id
    JOIN ogrenciler o ON o.id = b.ogrenci_id
    JOIN yoneticiler y ON y.id = p.yonetici_id
    LEFT JOIN yoneticiler i ON i.id = p.iptal_yonetici_id
    WHERE (? = 0 OR p.borc_id = ?) ORDER BY p.tarih DESC, p.id DESC
    LIMIT 20 OFFSET ?', [$borc_id, $borc_id, $atla]);

$sayfa_basligi = 'Ödemeler';
$aktif_sayfa = 'odemeler';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/form_hatalari.php';
?>
<?php if (!$borc_id): ?>
<section class="kutu">
    <h2>Ödeme kaydet</h2>
    <form method="get" class="arama-formu" role="search" aria-label="Açık borçlar">
        <div class="alan">
            <label for="arama">Öğrenci adı</label>
            <input type="search" id="arama" name="arama" value="<?= guvenli($arama) ?>" maxlength="100" placeholder="Ad soyad">
        </div>
        <div class="filtre-islemleri">
            <button class="buton ikincil"><?= simge('ara') ?> Ara</button>
            <?php if ($arama !== ''): ?><a href="odemeler.php">Temizle</a><?php endif; ?>
        </div>
    </form>
    <?php if (!$borc_sayisi && $arama !== ''): ?>
        <p class="bos-liste">Bu öğrenci adıyla açık borç bulunamadı.</p>
    <?php elseif (!$borc_sayisi): ?>
        <p class="bos-liste">Açık borç bulunmuyor. <a href="borclar.php">Aylık borçlara git</a></p>
    <?php else: ?>
        <form method="get" class="arama-formu borc-secimi">
            <div class="alan">
                <label for="borc">Öğrenci ve açık borç</label>
                <select name="borc" id="borc" aria-describedby="borc-bilgisi" required>
                    <option value="">Borç seçin</option>
                    <?php foreach ($acik_borclar as $satir): ?>
                        <?php
                        $donem = sprintf('%02d.%d', $satir['ay'], $satir['yil']);
                        $kalan = para(kurus($satir['kalan']));
                        $okul = $satir['okul_adi'] . ' / ' . $satir['ogrenci_no'];
                        ?>
                        <option value="<?= (int) $satir['id'] ?>" data-ogrenci="<?= guvenli($satir['ad_soyad']) ?>"
                            data-okul="<?= guvenli($okul) ?>" data-donem="<?= $donem ?>" data-kalan="<?= $kalan ?>">
                            <?= guvenli($satir['ad_soyad']) ?> · <?= $donem ?> · <?= $kalan ?> · <?= guvenli($okul) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="buton">Borcu aç <?= simge('ok') ?></button>
        </form>
        <dl class="borc-bilgisi" id="borc-bilgisi" aria-live="polite" hidden>
            <dt>Öğrenci</dt><dd id="borc-ogrenci"></dd>
            <dt>Okul / No</dt><dd id="borc-okul"></dd>
            <dt>Borç dönemi</dt><dd id="borc-donem"></dd>
            <dt>Kalan borç</dt><dd><strong id="borc-kalan"></strong></dd>
        </dl>
        <?php sayfa_baglantilari($borc_sayfa, $son_borc_sayfa, ['arama' => $arama, 'sayfa' => $sayfa], 'borc_sayfa'); ?>
    <?php endif; ?>
</section>
<?php else: ?>
<p><a href="odemeler.php">← Tüm ödemeler</a></p>
<section class="kutu">
    <h2><?= guvenli($borc['ad_soyad'] . ' / ' . $borc['okul_adi'] . ' / ' . $borc['ogrenci_no']) ?></h2>
    <p><?= sprintf('%02d.%d', $borc['ay'], $borc['yil']) ?> dönemi · Son ödeme <?= date('d.m.Y', strtotime($borc['son_odeme'])) ?></p>
    <p class="liste-bilgisi"><?= guvenli($borc['hesaplama']) ?></p>
    <p class="odeme-ozeti">
        <span>Borç <?= para(kurus($borc['tutar'])) ?></span>
        <span>Ödenen <?= para(kurus($borc['odenen'])) ?></span>
        <strong>Kalan <?= para(kurus($borc['kalan'])) ?></strong></p>
    <?php if ($borc['kalan'] > 0): ?>
        <form class="arama-formu odeme-formu" method="post">
            <input type="hidden" name="csrf" value="<?= guvenli($_SESSION['csrf']) ?>">
            <input type="hidden" name="islem" value="odeme">
            <input type="hidden" name="islem_no" value="<?= bin2hex(random_bytes(32)) ?>">
            <div class="alan">
                <label for="tutar">Alınan tutar (TL)</label>
                <input id="tutar" <?= hata_bilgisi($hatalar, 'tutar') ?> name="tutar" value="<?= guvenli(str_replace('.', ',', $tutar)) ?>" inputmode="decimal" required>
            </div>
            <div class="alan">
                <label for="tarih">Ödeme tarihi</label>
                <input id="tarih" <?= hata_bilgisi($hatalar, 'tarih') ?> name="tarih" type="date" max="<?= date('Y-m-d') ?>" value="<?= guvenli($tarih) ?>" required>
            </div>
            <div class="alan">
                <label for="odeme_turu">Ödeme türü</label>
                <select id="odeme_turu" <?= hata_bilgisi($hatalar, 'odeme_turu') ?> name="odeme_turu" required>
                    <option value="">Seçin</option>
                    <?php foreach ($turler as $kod => $ad): ?>
                        <option value="<?= guvenli($kod) ?>" <?= $tur === $kod ? 'selected' : '' ?>><?= guvenli($ad) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="buton"><?= simge('kaydet') ?> Ödemeyi kaydet</button>
        </form>
    <?php endif; ?>
    <?php $duzeltme_acik = $islem === 'duzelt'; ?>
    <details <?= $duzeltme_acik ? 'open' : '' ?>>
        <summary>Borç tutarını düzelt</summary>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= guvenli($_SESSION['csrf']) ?>">
            <input type="hidden" name="islem" value="duzelt">
            <label>Yeni toplam borç (TL)<input id="yeni_tutar" <?= hata_bilgisi($hatalar, 'yeni_tutar') ?> name="yeni_tutar" inputmode="decimal" value="<?= $duzeltme_acik ? guvenli($yeni_tutar) : '' ?>" required></label>
            <label>Düzeltme gerekçesi<input id="duzeltme-gerekce" <?= hata_bilgisi($hatalar, 'duzeltme-gerekce') ?> name="gerekce" value="<?= $duzeltme_acik ? guvenli($gerekce) : '' ?>" minlength="3" maxlength="500" required></label>
            <button class="buton ikincil"><?= simge('kaydet') ?> Düzeltmeyi kaydet</button>
        </form>
    </details>
    <?php foreach ($duzeltmeler as $d): ?>
        <p class="liste-bilgisi"><?= date('d.m.Y H:i:s', strtotime($d['tarih'])) ?> · <?= guvenli($d['ad_soyad']) ?> · <?= para(kurus($d['eski_tutar'])) ?> → <?= para(kurus($d['yeni_tutar'])) ?> · <?= guvenli($d['gerekce']) ?></p>
    <?php endforeach; ?>
</section>
<?php endif; ?>
<section class="kutu">
    <h2>Ödeme geçmişi</h2>
    <?php if (!$odemeler->num_rows): ?>
        <p class="bos-liste">Henüz ödeme yapılmadı.</p>
    <?php else: ?>
        <div class="tablo-alani" role="region" aria-label="Ödeme geçmişi" tabindex="0">
            <table>
                <thead><tr><th scope="col">Öğrenci / dönem</th><th scope="col">Tarih</th><th scope="col" class="tutar">Tutar</th><th scope="col">Tür</th><th scope="col">Kaydeden</th><th scope="col">Durum ve düzeltme</th></tr></thead>
                <tbody>
                <?php foreach ($odemeler as $odeme): ?>
                    <tr>
                        <td data-alan="Öğrenci / dönem">
                            <a href="odemeler.php?borc=<?= (int) $odeme['borc_id'] ?>"><?= guvenli($odeme['ad_soyad']) ?></a>
                            <small><?= sprintf('%02d.%d', $odeme['ay'], $odeme['yil']) ?></small>
                        </td>
                        <td data-alan="Tarih"><?= date('d.m.Y', strtotime($odeme['tarih'])) ?></td>
                        <td data-alan="Tutar" class="tutar"><?= para(kurus($odeme['tutar'])) ?></td>
                        <td data-alan="Tür"><?= guvenli($turler[$odeme['odeme_turu']]) ?></td>
                        <td data-alan="Kaydeden"><?= guvenli($odeme['kaydeden']) ?><small><?= date('d.m.Y H:i:s', strtotime($odeme['kayit_tarihi'])) ?></small></td>
                        <td data-alan="Durum ve düzeltme">
                        <?php if ($odeme['iptal_tarihi']): ?>
                            <span class="durum iptal">İptal edildi</span>
                            <small><?= guvenli($odeme['iptal_eden']) ?> · <?= date('d.m.Y H:i:s', strtotime($odeme['iptal_tarihi'])) ?> · <?= guvenli($odeme['iptal_gerekcesi']) ?></small>
                        <?php elseif ($borc_id): ?>
                            <span class="durum aktif">Geçerli</span>
                            <?php $iptal_acik = $islem === 'iptal' && $odeme_id == $odeme['id']; ?>
                            <details class="iptal-formu" <?= $iptal_acik ? 'open' : '' ?>>
                                <summary>Ödemeyi iptal et<span class="ekran-okuyucu"> · <?= date('d.m.Y', strtotime($odeme['tarih'])) ?> · <?= para(kurus($odeme['tutar'])) ?> · Kayıt <?= (int) $odeme['id'] ?></span></summary>
                                <form method="post">
                                    <input type="hidden" name="csrf" value="<?= guvenli($_SESSION['csrf']) ?>">
                                    <input type="hidden" name="islem" value="iptal">
                                    <input type="hidden" name="odeme_id" value="<?= (int) $odeme['id'] ?>">
                                    <label>Gerekçe
                                        <input id="iptal-<?= (int) $odeme['id'] ?>" <?= hata_bilgisi($hatalar, 'iptal-' . $odeme['id']) ?> name="gerekce" minlength="3" maxlength="500"
                                            value="<?= $iptal_acik ? guvenli($gerekce) : '' ?>" required>
                                    </label>
                                    <button class="buton ikincil">İptali kaydet</button>
                                </form>
                            </details>
                        <?php else: ?>
                            <span class="durum aktif">Geçerli</span>
                            <a href="odemeler.php?borc=<?= (int) $odeme['borc_id'] ?>">İncele<span class="ekran-okuyucu"> · <?= guvenli($odeme['ad_soyad']) ?> · <?= sprintf('%02d.%d', $odeme['ay'], $odeme['yil']) ?></span></a>
                        <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php sayfa_baglantilari($sayfa, $son_sayfa, $filtreler); ?>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
