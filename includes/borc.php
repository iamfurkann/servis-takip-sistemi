<?php
require_once __DIR__ . '/kurallar.php';

// Ödemeleri önce borç başına toplarız. Birden fazla ödeme borç tutarını çoğaltmaz.
$borc_sorgusu = "SELECT b.*, o.ad_soyad, o.ogrenci_no, k.okul_adi,
    COALESCE(p.odenen, 0) AS odenen, b.tutar - COALESCE(p.odenen, 0) AS kalan
    FROM borclar b
    JOIN ogrenciler o ON o.id = b.ogrenci_id
    JOIN okullar k ON k.id = o.okul_id
    LEFT JOIN (
        SELECT borc_id, SUM(tutar) AS odenen
        FROM odemeler WHERE iptal_tarihi IS NULL GROUP BY borc_id
    ) p ON p.borc_id = b.id";

function donem_gecerli($donem)
{
    return tarih_gecerli($donem . '-01');
}

// Henüz borcu olmayan öğrencileri, o aya denk gelen hizmetleriyle getirir.
function donem_hizmetleri($baglanti, $donem)
{
    $ilk = $donem . '-01';
    $son = date('Y-m-t', strtotime($ilk));
    $sonuc = $baglanti->execute_query("SELECT h.*, o.ad_soyad, o.ogrenci_no, k.okul_adi,
            t.ucret, t.son_odeme_gunu, t.hizmet_turu, g.guzergah_adi
        FROM hizmetler h
        JOIN ogrenciler o ON o.id = h.ogrenci_id
        JOIN okullar k ON k.id = o.okul_id
        JOIN tarifeler t ON t.id = h.tarife_id
        JOIN guzergahlar g ON g.id = t.guzergah_id
        LEFT JOIN borclar b ON b.ogrenci_id = h.ogrenci_id AND b.yil = YEAR(?) AND b.ay = MONTH(?)
        WHERE h.baslangic <= ? AND h.bitis >= ? AND b.id IS NULL
        ORDER BY o.ad_soyad, h.baslangic", [$ilk, $ilk, $son, $ilk]);

    $ogrenciler = [];
    foreach ($sonuc as $hizmet) {
        $ogrenciler[$hizmet['ogrenci_id']][] = $hizmet;
    }
    return $ogrenciler;
}

function tam_ay($hizmetler, $donem)
{
    $ilk = $donem . '-01';
    $son = date('Y-m-t', strtotime($ilk));
    return count($hizmetler) === 1 && $hizmetler[0]['aktif']
        && $hizmetler[0]['baslangic'] <= $ilk && $hizmetler[0]['bitis'] >= $son;
}

function aylik_borc_olustur($baglanti, $donem)
{
    if (!donem_gecerli($donem)) {
        throw new DomainException('Geçerli bir yıl ve ay seçin.');
    }
    islem_baslat($baglanti);
    $eklenen = 0;
    $inceleme = 0;
    try {
        $ogrenciler = donem_hizmetleri($baglanti, $donem);
        foreach ($ogrenciler as $ogrenci_id => $hizmetler) {
            // Kısmi ay veya ay içi değişiklik için yönetici tutarı kendisi onaylar.
            if (!tam_ay($hizmetler, $donem)) {
                $inceleme++;
                continue;
            }
            $hizmet = $hizmetler[0];
            $gun = min($hizmet['son_odeme_gunu'], date('t', strtotime($donem . '-01')));
            $vade = sprintf('%s-%02d', $donem, $gun);
            $aciklama = 'Tam ay, hizmet #' . $hizmet['id'] . ', tarife #' . $hizmet['tarife_id']
                . ', ' . $hizmet['guzergah_adi'] . ', ' . $hizmet['ucret'] . ' TL';
            $baglanti->execute_query('INSERT INTO borclar (ogrenci_id, yil, ay, tutar, son_odeme, hesaplama)
                VALUES (?, ?, ?, ?, ?, ?)', [$ogrenci_id, substr($donem, 0, 4), substr($donem, 5),
                $hizmet['ucret'], $vade, $aciklama]);
            $eklenen++;
        }
        $baglanti->commit();
    } catch (Throwable $hata) {
        $baglanti->rollback();
        throw $hata;
    }
    return "$donem dönemi için $eklenen yeni borç oluşturuldu. İnceleme bekleyen öğrenci sayısı $inceleme.";
}
