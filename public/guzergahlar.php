<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/baglanti.php';
require_once __DIR__ . '/../includes/kurallar.php';

$islem = metin($_GET['islem'] ?? '');
$id = 0;
$hatalar = [];
$kayit = ['guzergah_adi' => '', 'baslangic_noktasi' => '', 'bitis_noktasi' => '', 'aktif' => '1'];

if ($islem === 'duzenle') {
    $id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    $kayit = $baglanti->execute_query('SELECT * FROM guzergahlar WHERE id = ?', [$id])->fetch_assoc();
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
    $kayit['guzergah_adi'] = metin($_POST['guzergah_adi'] ?? '');
    if (mb_strlen($kayit['guzergah_adi']) < 2 || mb_strlen($kayit['guzergah_adi']) > 150) {
        $hatalar['guzergah_adi'] = 'Güzergâh adı 2–150 karakter olmalıdır.';
    }
    $kayit['baslangic_noktasi'] = metin($_POST['baslangic_noktasi'] ?? '');
    if (mb_strlen($kayit['baslangic_noktasi']) < 2 || mb_strlen($kayit['baslangic_noktasi']) > 150) {
        $hatalar['baslangic_noktasi'] = 'Başlangıç noktası 2–150 karakter olmalıdır.';
    }
    $kayit['bitis_noktasi'] = metin($_POST['bitis_noktasi'] ?? '');
    if (mb_strlen($kayit['bitis_noktasi']) < 2 || mb_strlen($kayit['bitis_noktasi']) > 150) {
        $hatalar['bitis_noktasi'] = 'Bitiş noktası 2–150 karakter olmalıdır.';
    }
    $kayit['aktif'] = metin($_POST['aktif'] ?? '');
    if (!in_array($kayit['aktif'], ['0', '1'], true)) {
        $hatalar['aktif'] = 'Durum geçersiz.';
    }

    if (!$hatalar) {
        islem_baslat($baglanti);
        try {
            if ($kayit['aktif'] === '0' && $baglanti->execute_query('SELECT id
                FROM seferler
                WHERE guzergah_id = ? AND aktif = 1 AND bitis >= CURDATE() LIMIT 1',
                [$id])->num_rows) {
                throw new DomainException('Devam eden veya gelecekteki seferi önce sonlandırın.');
            }
            if ($kayit['aktif'] === '0' && $baglanti->execute_query('SELECT h.id
                FROM hizmetler h
                JOIN tarifeler t ON t.id = h.tarife_id
                WHERE t.guzergah_id = ?
                AND h.aktif = 1
                AND h.bitis >= CURDATE() LIMIT 1',
                [$id])->num_rows) {
                throw new DomainException('Bu güzergâhta devam eden hizmet var.');
            }
            if ($islem === 'duzenle') {
                $baglanti->execute_query('UPDATE guzergahlar
                    SET guzergah_adi = ?, baslangic_noktasi = ?, bitis_noktasi = ?, aktif = ?
                    WHERE id = ?',
                    [$kayit['guzergah_adi'], $kayit['baslangic_noktasi'], $kayit['bitis_noktasi'], $kayit['aktif'], $id]);
            } else {
                $baglanti->execute_query('INSERT INTO guzergahlar (guzergah_adi, baslangic_noktasi, bitis_noktasi, aktif)
                    VALUES (?, ?, ?, ?)',
                    [$kayit['guzergah_adi'], $kayit['baslangic_noktasi'], $kayit['bitis_noktasi'], $kayit['aktif']]);
            }
            $baglanti->commit();
            $_SESSION['basari'] = 'İşlem başarıyla tamamlandı.';
            header('Location: guzergahlar.php', true, 303);
            exit;
        } catch (DomainException $hata) {
            $baglanti->rollback();
            $hatalar['aktif'] = $hata->getMessage();
        } catch (mysqli_sql_exception $hata) {
            $baglanti->rollback();
            if ($hata->getCode() === 1062) {
                $hatalar['guzergah_adi'] = 'Bu güzergâh adı zaten kayıtlı.';
            } else {
                throw $hata;
            }
        }
    }
}

$arama = mb_substr(metin($_GET['arama'] ?? ''), 0, 150);
$aranan = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $arama) . '%';
$kayitlar = $baglanti->execute_query("SELECT *
    FROM guzergahlar WHERE guzergah_adi LIKE ? ESCAPE '!' ORDER BY guzergah_adi",
    [$aranan]);
$sayfa_basligi = 'Güzergâhlar';
$aktif_sayfa = 'guzergahlar';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/form_hatalari.php';
?>
<p class="aciklama">İlk ve son noktayı kaydedin. Her güzergâhın duraklarını sıra numarasıyla bağlayın.</p>
<?php if (in_array($islem, ['ekle', 'duzenle'], true)): ?>
    <section class="kutu kayit-formu">
        <h2><?= $islem === 'ekle' ? 'Güzergâh ekle' : 'Güzergâhı düzenle' ?></h2>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= guvenli($_SESSION['csrf']) ?>">
            <div class="form-satiri">
                <div class="alan">
                    <label for="guzergah_adi">Güzergâh adı</label>
                    <input id="guzergah_adi" <?= hata_bilgisi($hatalar, 'guzergah_adi') ?> name="guzergah_adi" type="text" maxlength="150" value="<?= guvenli($kayit['guzergah_adi']) ?>" required>
                </div>
                <div class="alan">
                    <label for="baslangic_noktasi">Başlangıç noktası</label>
                    <input id="baslangic_noktasi" <?= hata_bilgisi($hatalar, 'baslangic_noktasi') ?> name="baslangic_noktasi" type="text" maxlength="150" value="<?= guvenli($kayit['baslangic_noktasi']) ?>" required>
                </div>
                <div class="alan">
                    <label for="bitis_noktasi">Bitiş noktası</label>
                    <input id="bitis_noktasi" <?= hata_bilgisi($hatalar, 'bitis_noktasi') ?> name="bitis_noktasi" type="text" maxlength="150" value="<?= guvenli($kayit['bitis_noktasi']) ?>" required>
                </div>
                <div class="alan">
                    <label for="aktif">Durum</label>
                    <select id="aktif" <?= hata_bilgisi($hatalar, 'aktif') ?> name="aktif">
                        <option value="1" <?= $kayit['aktif'] == 1 ? 'selected' : '' ?>>Aktif</option>
                        <option value="0" <?= $kayit['aktif'] == 0 ? 'selected' : '' ?>>Pasif</option>
                    </select>
                </div>
            </div>
            <div class="islemler">
                <button type="submit" class="buton"><?= simge('kaydet') ?> Kaydet</button>
                <a class="buton ikincil" href="guzergahlar.php">Vazgeç</a>
            </div>
        </form>
    </section>
<?php endif; ?>
<section class="kutu">
    <div class="bolum-basligi">
        <div class="liste-basligi">
            <h2>Güzergâh listesi</h2>
            <p class="liste-bilgisi"><?= (int) $kayitlar->num_rows ?> kayıt listeleniyor.</p>
        </div>
        <?php if ($islem !== 'ekle'): ?>
            <a class="buton" href="guzergahlar.php?islem=ekle"><?= simge('ekle') ?> Güzergâh ekle</a>
        <?php endif; ?>
    </div>
    <form method="get" class="arama-formu" role="search">
        <div class="alan">
            <label for="arama">Güzergâh adı</label>
            <input name="arama" id="arama" type="search" value="<?= guvenli($arama) ?>">
        </div>
        <div class="filtre-islemleri">
            <button type="submit" class="buton ikincil"><?= simge('ara') ?> Ara</button>
            <a href="guzergahlar.php">Temizle</a>
        </div>
    </form>
    <?php if (!$kayitlar->num_rows): ?>
        <p class="bos-liste">Kayıt bulunamadı.</p>
    <?php else: ?>
        <div class="tablo-alani" role="region" aria-label="Güzergâh listesi" tabindex="0">
            <table>
                <thead><tr><th scope="col">Güzergâh adı</th><th scope="col">Başlangıç noktası</th><th scope="col">Bitiş noktası</th><th scope="col">Durum</th><th scope="col">İşlem</th></tr></thead>
                <tbody>
                    <?php foreach ($kayitlar as $satir): ?>
                        <tr>
                            <td data-alan="Güzergâh adı"><?= guvenli($satir['guzergah_adi']) ?></td>
                            <td data-alan="Başlangıç noktası"><?= guvenli($satir['baslangic_noktasi']) ?></td>
                            <td data-alan="Bitiş noktası"><?= guvenli($satir['bitis_noktasi']) ?></td>
                            <td data-alan="Durum"><span class="durum <?= $satir['aktif'] ? 'aktif' : '' ?>"><?= $satir['aktif'] ? 'Aktif' : 'Pasif' ?></span></td>
                            <td data-alan="İşlem">
                                <div class="satir-islemleri">
                                    <a class="duzenle" href="guzergahlar.php?islem=duzenle&amp;id=<?= (int) $satir['id'] ?>"
                                        aria-label="Düzenle · <?= guvenli($satir['guzergah_adi']) ?>">
                                        <?= simge('duzenle') ?> Düzenle
                                    </a>
                                    <a href="guzergah_duraklari.php?guzergah=<?= (int) $satir['id'] ?>">Durak sırası</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
