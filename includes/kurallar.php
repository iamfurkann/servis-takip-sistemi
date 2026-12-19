<?php

function tarih_gecerli($tarih)
{
    $parcalar = explode('-', $tarih);
    return preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $tarih)
        && $parcalar[0] >= 2000 && $parcalar[0] <= 2100
        && checkdate((int) $parcalar[1], (int) $parcalar[2], (int) $parcalar[0]);
}

function kurus($metin)
{
    $metin = str_replace(',', '.', $metin);
    if (!preg_match('/\A[0-9]{1,15}(\.[0-9]{1,2})?\z/', $metin)) {
        return -1;
    }
    $parcalar = explode('.', $metin);
    return (int) $parcalar[0] * 100 + (int) str_pad($parcalar[1] ?? '', 2, '0');
}

function para($kurus)
{
    return number_format($kurus / 100, 2, ',', '.') . ' TL';
}

function islem_baslat($baglanti)
{
    $baglanti->begin_transaction();
    // İki yönetici son koltuğu veya aynı borcu aynı anda değiştirmesin.
    if (!$baglanti->query('SELECT id FROM islem_kilidi WHERE id = 1 FOR UPDATE')->num_rows) {
        $baglanti->rollback();
        throw new RuntimeException('İşlem kilidi eksik.');
    }
}

function sefer_dolulugu($baglanti, $sefer_id, $haric = 0, $baslangic = '', $bitis = '')
{
    $kayitlar = $baglanti->execute_query('SELECT baslangic, bitis FROM atamalar WHERE sefer_id = ? AND id <> ?', [$sefer_id, $haric]);
    // Aynı gün birlikte yolculuk edenleri say. Bitiş günü de koltuk doludur.
    $olaylar = [];
    foreach ($kayitlar as $kayit) {
        $olaylar[$kayit['baslangic']] = ($olaylar[$kayit['baslangic']] ?? 0) + 1;
        $sonraki = date('Y-m-d', strtotime($kayit['bitis'] . ' +1 day'));
        $olaylar[$sonraki] = ($olaylar[$sonraki] ?? 0) - 1;
    }
    if ($baslangic !== '') {
        $olaylar[$baslangic] = ($olaylar[$baslangic] ?? 0) + 1;
        $sonraki = date('Y-m-d', strtotime($bitis . ' +1 day'));
        $olaylar[$sonraki] = ($olaylar[$sonraki] ?? 0) - 1;
    }
    ksort($olaylar);
    $sayi = 0;
    $en_yuksek = 0;
    foreach ($olaylar as $degisim) {
        $sayi += $degisim;
        $en_yuksek = max($en_yuksek, $sayi);
    }
    return $en_yuksek;
}
