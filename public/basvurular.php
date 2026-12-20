<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/baglanti.php';

$sayfa = sayfa_numarasi();
$filtreler = [];
$durumlar = ['Yeni', 'Görüşüldü', 'Tamamlandı'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol();
    $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
    $durum = metin($_POST['durum'] ?? '');
    if (!$id || !in_array($durum, $durumlar, true)) {
        http_response_code(400);
        exit('Başvuru veya durum geçersiz.');
    }
    $baglanti->execute_query('UPDATE basvurular SET durum = ? WHERE id = ?', [$durum, $id]);
    $_SESSION['basari'] = 'Başvuru durumu kaydedildi.';
    header('Location: basvurular.php?sayfa=' . $sayfa, true, 303);
    exit;
}

$toplam = (int) $baglanti->query('SELECT COUNT(*) FROM basvurular')->fetch_row()[0];
require __DIR__ . '/../includes/sayfalama.php';
$basvurular = $baglanti->execute_query('SELECT * FROM basvurular
    ORDER BY durum, id DESC LIMIT 20 OFFSET ?', [$atla]);
$sayfa_basligi = 'Başvurular';
$aktif_sayfa = 'basvurular';
require __DIR__ . '/../includes/header.php';
?>
<p class="aciklama">Ana siteden gelen talepleri telefonla doğrulayın. Başvurular otomatik olarak öğrenci veya veli hesabı oluşturmaz.</p>
<section class="kutu">
    <div class="bolum-basligi">
        <div class="liste-basligi">
            <h2>Başvuru ve iletişim talepleri</h2>
            <p class="liste-bilgisi"><?= $toplam ?> kayıt listeleniyor.</p>
        </div>
        <a class="buton ikincil" href="veliler.php"><?= simge('veliler') ?> Veli kayıtları</a>
    </div>
    <?php if (!$basvurular->num_rows): ?>
        <p class="bos-liste">Henüz başvuru gelmedi.</p>
    <?php else: ?>
    <div class="tablo-alani" role="region" aria-label="Başvurular" tabindex="0">
        <table>
            <thead><tr><th scope="col">Ad soyad</th><th scope="col">Tarih</th><th scope="col">Okul / mahalle</th><th scope="col">Mesaj</th><th scope="col">Durum</th></tr></thead>
            <tbody>
            <?php foreach ($basvurular as $b): ?>
                <tr>
                    <td data-alan="Ad soyad"><?= guvenli($b['ad_soyad']) ?><small><?= guvenli($b['telefon']) ?></small></td>
                    <td data-alan="Tarih"><?= date('d.m.Y H:i', strtotime($b['kayit_tarihi'])) ?></td>
                    <td data-alan="Okul / mahalle"><?= guvenli($b['okul']) ?><small><?= guvenli($b['mahalle']) ?></small></td>
                    <td data-alan="Mesaj"><?= guvenli($b['notu'] ?? '—') ?></td>
                    <td data-alan="Durum">
                        <form class="durum-formu" method="post">
                            <input type="hidden" name="csrf" value="<?= guvenli($_SESSION['csrf']) ?>">
                            <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                            <select name="durum" aria-label="Başvuru durumu · <?= guvenli($b['ad_soyad']) ?>" class="basvuru-durum">
                                <?php foreach ($durumlar as $durum): ?>
                                    <option <?= $b['durum'] === $durum ? 'selected' : '' ?>><?= guvenli($durum) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="buton ikincil" aria-label="Kaydet · <?= guvenli($b['ad_soyad']) ?> başvurusunun durumu"><?= simge('kaydet') ?> Kaydet</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
    <?php sayfa_baglantilari($sayfa, $son_sayfa, $filtreler); ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
