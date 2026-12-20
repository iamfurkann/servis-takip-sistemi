<?php
require_once __DIR__ . '/../includes/veli_kontrol.php';
require_once __DIR__ . '/../includes/borc.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit;
}
$cocuklar = [];
$sonuc = $baglanti->execute_query('SELECT o.id, o.ad_soyad, o.sinif, o.ogrenci_no, k.okul_adi
    FROM ogrenciler o JOIN okullar k ON k.id = o.okul_id
    WHERE o.veli_id = ? ORDER BY o.ad_soyad, o.id', [$veli_id]);
foreach ($sonuc as $satir) {
    $cocuklar[$satir['id']] = $satir;
}

$ogrenci_id = array_key_first($cocuklar);
if (isset($_GET['ogrenci'])) {
    $ogrenci_id = filter_var($_GET['ogrenci'], FILTER_VALIDATE_INT);
    if (!isset($cocuklar[$ogrenci_id])) {
        http_response_code(404);
        exit('Öğrenci bulunamadı. <a href="veli_paneli.php">Veli paneline dön</a>');
    }
}

if ($ogrenci_id) {
    $ogrenci = $cocuklar[$ogrenci_id];
    // Adresteki öğrenci seçimi tek başına yeterli değildir. Her sorguda veli de eşleşir.
    $bilgiler = [$ogrenci_id, $veli_id];
    $hizmetler = $baglanti->execute_query('SELECT h.id, h.baslangic, h.bitis, h.aktif,
            t.hizmet_turu, t.ucret, g.guzergah_adi
        FROM hizmetler h JOIN ogrenciler o ON o.id = h.ogrenci_id
        JOIN tarifeler t ON t.id = h.tarife_id
        JOIN guzergahlar g ON g.id = t.guzergah_id
        WHERE o.id = ? AND o.veli_id = ? ORDER BY h.baslangic DESC', $bilgiler);
    $seferler = $baglanti->execute_query('SELECT a.hizmet_id, a.baslangic, a.bitis, s.yon, s.baslangic_saati, s.bitis_saati,
            d.durak_adi, r.plaka, f.ad_soyad AS sofor
        FROM atamalar a
        JOIN hizmetler h ON h.id = a.hizmet_id
        JOIN ogrenciler o ON o.id = h.ogrenci_id
        JOIN seferler s ON s.id = a.sefer_id
        JOIN araclar r ON r.id = s.arac_id
        JOIN soforler f ON f.id = s.sofor_id
        JOIN guzergah_duraklari gd ON gd.id = a.guzergah_durak_id
        JOIN duraklar d ON d.id = gd.durak_id
        WHERE o.id = ? AND o.veli_id = ? AND h.aktif = 1 AND s.aktif = 1
        AND a.bitis >= CURDATE() ORDER BY a.baslangic, s.baslangic_saati', $bilgiler);
    $plan = [];
    foreach ($seferler as $sefer) {
        $plan[$sefer['hizmet_id']][$sefer['yon']][] = $sefer;
    }

    $borclar = $baglanti->execute_query($borc_sorgusu . ' WHERE o.id = ? AND o.veli_id = ?
        ORDER BY b.yil DESC, b.ay DESC', $bilgiler)->fetch_all(MYSQLI_ASSOC);
    $kalan = 0;
    foreach ($borclar as $borc) {
        $kalan += kurus($borc['kalan']);
    }
    $odemeler = $baglanti->execute_query('SELECT p.tarih, p.tutar, p.odeme_turu, p.iptal_tarihi, b.ay, b.yil
        FROM odemeler p JOIN borclar b ON b.id = p.borc_id
        JOIN ogrenciler o ON o.id = b.ogrenci_id
        WHERE o.id = ? AND o.veli_id = ? ORDER BY p.tarih DESC, p.id DESC', $bilgiler);
}
$bugun = date('Y-m-d');
$turler = ['gidis' => 'Gidiş', 'donus' => 'Dönüş', 'gidis_donus' => 'Gidiş ve dönüş'];
$odeme_turleri = ['nakit' => 'Nakit', 'havale' => 'Havale / EFT', 'kart' => 'Kart'];
$sayfa_basligi = 'Veli paneli';
require __DIR__ . '/../includes/header.php';
?>
<?php if (!$cocuklar): ?>
    <p class="mesaj bilgi">Hesabınıza bağlı öğrenci yok. Servis yöneticinizle iletişime geçin.</p>
<?php else: ?>
    <?php if (count($cocuklar) > 1): ?>
        <nav class="rapor-menu cocuk-sec" aria-label="Öğrenci seçimi">
            <?php foreach ($cocuklar as $id => $cocuk): ?>
                <a href="?ogrenci=<?= (int) $id ?>" <?= $id == $ogrenci_id ? 'aria-current="page"' : '' ?>>
                    <?= guvenli($cocuk['ad_soyad']) ?>
                </a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
    <div class="ogrenci-ozet">
        <div>
            <h2><?= guvenli($ogrenci['ad_soyad']) ?></h2>
            <p><?= guvenli($ogrenci['okul_adi'] . ' · ' . $ogrenci['sinif'] . ' · No ' . $ogrenci['ogrenci_no']) ?></p>
        </div>
        <a href="#borclar" class="kutu sayi-kutusu">
            <span>Kalan toplam borç</span>
            <strong><?= para($kalan) ?></strong>
            <?= simge('ok') ?>
        </a>
    </div>
    <section class="kutu" id="servis" tabindex="-1">
        <h2><?= simge('filo') ?> Servis bilgileri</h2>
        <?php if (!$hizmetler->num_rows): ?>
            <p class="bos-liste">Henüz servis hizmeti tanımlanmamış.</p>
        <?php endif; ?>
        <?php $gecmis = []; ?>
        <?php foreach ($hizmetler as $h): ?>
            <?php
            if (!$h['aktif'] || $h['bitis'] < $bugun) {
                $gecmis[] = $h;
                continue;
            }
            $planlandi = $h['baslangic'] > $bugun;
            ?>
            <div class="hizmet-ozet">
                <strong><?= guvenli($h['guzergah_adi']) ?> · <?= $turler[$h['hizmet_turu']] ?></strong>
                <span class="durum <?= $planlandi ? 'bekliyor' : 'aktif' ?>"><?= $planlandi ? 'Planlandı' : 'Aktif' ?></span>
                <span class="liste-bilgisi"><?= date('d.m.Y', strtotime($h['baslangic'])) ?> – <?= date('d.m.Y', strtotime($h['bitis'])) ?> · Aylık <?= para(kurus($h['ucret'])) ?></span>
            </div>
            <div class="yol-plani">
                <?php foreach (['gidis', 'donus'] as $yon): ?>
                    <?php
                    if ($h['hizmet_turu'] !== 'gidis_donus' && $h['hizmet_turu'] !== $yon) {
                        continue;
                    }
                    $atamalar = $plan[$h['id']][$yon] ?? [];
                    ?>
                    <div>
                        <h3><?= simge('seferler') ?> <?= $turler[$yon] ?></h3>
                        <?php if (!$atamalar): ?>
                            <p class="liste-bilgisi">Henüz geçerli bir sefer ataması yok.</p>
                        <?php endif; ?>
                        <?php foreach ($atamalar as $s): ?>
                            <div class="sefer-bilgisi">
                                <strong><?= guvenli(substr($s['baslangic_saati'], 0, 5) . ' – ' . substr($s['bitis_saati'], 0, 5)) ?></strong>
                                <small><?= date('d.m.Y', strtotime($s['baslangic'])) ?> – <?= date('d.m.Y', strtotime($s['bitis'])) ?></small>
                                <dl>
                                    <dt>Durak</dt><dd><?= guvenli($s['durak_adi']) ?></dd>
                                    <dt>Araç</dt><dd><?= guvenli($s['plaka']) ?></dd>
                                    <dt>Şoför</dt><dd><?= guvenli($s['sofor']) ?></dd>
                                </dl>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <small>Saatler seferin başlangıç ve bitişini gösterir. Durağa varış saati değişebilir.</small>
        <?php endforeach; ?>
        <?php if ($gecmis): ?>
            <details class="eski-hizmetler">
                <summary>Sona eren hizmetler (<?= count($gecmis) ?>)</summary>
                <?php foreach ($gecmis as $h): ?>
                    <div class="hizmet-ozet">
                        <strong><?= guvenli($h['guzergah_adi']) ?> · <?= $turler[$h['hizmet_turu']] ?></strong>
                        <span class="liste-bilgisi"><?= date('d.m.Y', strtotime($h['baslangic'])) ?> – <?= date('d.m.Y', strtotime($h['bitis'])) ?> · Aylık <?= para(kurus($h['ucret'])) ?></span>
                    </div>
                <?php endforeach; ?>
            </details>
        <?php endif; ?>
    </section>
    <section class="kutu" id="borclar" tabindex="-1">
        <h2><?= simge('borclar') ?> Aylık borçlar</h2>
        <?php if (!$borclar): ?>
            <p class="bos-liste">Henüz aylık borç oluşturulmamış.</p>
        <?php else: ?>
        <div class="tablo-alani" role="region" aria-label="Aylık borçlar" tabindex="0">
            <table>
                <thead><tr><th scope="col">Dönem</th><th scope="col" class="tutar">Borç</th><th scope="col" class="tutar">Ödenen</th><th scope="col" class="tutar">Kalan</th><th scope="col">Son ödeme</th><th scope="col">Durum</th></tr></thead>
                <tbody>
                <?php foreach ($borclar as $b): ?>
                    <tr>
                        <td data-alan="Dönem"><?= sprintf('%02d.%d', $b['ay'], $b['yil']) ?></td>
                        <td data-alan="Borç" class="tutar"><?= para(kurus($b['tutar'])) ?></td>
                        <td data-alan="Ödenen" class="tutar"><?= para(kurus($b['odenen'])) ?></td>
                        <td data-alan="Kalan" class="tutar"><strong><?= para(kurus($b['kalan'])) ?></strong></td>
                        <td data-alan="Son ödeme"><?= date('d.m.Y', strtotime($b['son_odeme'])) ?></td>
                        <td data-alan="Durum">
                            <?php if ($b['kalan'] == 0): ?>
                                <span class="durum aktif">Kapandı</span>
                            <?php else: ?>
                                <span class="durum bekliyor"><?= $b['odenen'] > 0 ? 'Kısmen ödendi' : 'Ödenmedi' ?></span>
                            <?php endif; ?>
                            <?php if ($b['kalan'] > 0 && $b['son_odeme'] < $bugun): ?>
                                <small class="gecikmis">Vadesi geçti</small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </section>
    <section class="kutu" id="odemeler" tabindex="-1">
        <h2><?= simge('odemeler') ?> Ödeme geçmişi</h2>
        <?php if (!$odemeler->num_rows): ?>
            <p class="bos-liste">Henüz ödeme kaydı yok.</p>
        <?php else: ?>
        <div class="tablo-alani" role="region" aria-label="Ödeme geçmişi" tabindex="0">
            <table>
                <thead><tr><th scope="col">Ödeme tarihi</th><th scope="col" class="tutar">Tutar</th><th scope="col">Durum</th><th scope="col">Tür</th><th scope="col">Borç dönemi</th></tr></thead>
                <tbody>
                <?php foreach ($odemeler as $p): ?>
                    <tr>
                        <td data-alan="Ödeme tarihi"><?= date('d.m.Y', strtotime($p['tarih'])) ?></td>
                        <td data-alan="Tutar" class="tutar"><?= para(kurus($p['tutar'])) ?></td>
                        <td data-alan="Durum">
                            <span class="durum <?= $p['iptal_tarihi'] ? 'iptal' : 'aktif' ?>"><?= $p['iptal_tarihi'] ? 'İptal edildi' : 'Geçerli' ?></span>
                        </td>
                        <td data-alan="Tür"><?= $odeme_turleri[$p['odeme_turu']] ?></td>
                        <td data-alan="Borç dönemi"><?= sprintf('%02d.%d', $p['ay'], $p['yil']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
