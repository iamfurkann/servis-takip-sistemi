<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/includes/baglanti.php';

$yonetici_sayisi = $baglanti->query('SELECT COUNT(*) AS toplam FROM yoneticiler')->fetch_assoc()['toplam'];
if ($yonetici_sayisi > 0) {
    exit("Yönetici hesabı zaten var. Mevcut hesap değiştirilmedi.\n");
}

if (!stream_isatty(STDIN)) {
    fwrite(STDERR, "Bu betiği doğrudan terminalde çalıştırın.\n");
    exit(1);
}

echo 'Ad soyad: ';
$ad_soyad = trim(fgets(STDIN));
echo 'Kullanıcı adı (3-50 karakter; harf, rakam, nokta, alt çizgi veya tire): ';
$kullanici_adi = trim(fgets(STDIN));

if (mb_strlen($ad_soyad) < 2 || mb_strlen($ad_soyad) > 100 || !preg_match('/\A[a-zA-Z0-9_.-]{3,50}\z/', $kullanici_adi)) {
    fwrite(STDERR, "Ad soyad veya kullanıcı adı geçersiz.\n");
    exit(1);
}

exec('stty -echo', $cikti, $durum);
if ($durum !== 0) {
    fwrite(STDERR, "Şifre girişi gizlenemedi. İşlem durduruldu.\n");
    exit(1);
}
try {
    echo 'Şifre (en az 12 karakter): ';
    $sifre = rtrim(fgets(STDIN), "\r\n");
    echo "\nŞifre tekrar: ";
    $sifre_tekrar = rtrim(fgets(STDIN), "\r\n");
} finally {
    exec('stty echo');
    echo "\n";
}

if (mb_strlen($sifre) < 12 || strlen($sifre) > 72 || str_contains($sifre, "\0")) {
    fwrite(STDERR, "Şifre en az 12 karakter, en fazla 72 bayt olmalıdır.\n");
    exit(1);
}
if ($sifre !== $sifre_tekrar) {
    fwrite(STDERR, "Şifreler eşleşmiyor.\n");
    exit(1);
}

$sifre_ozeti = password_hash($sifre, PASSWORD_DEFAULT);
$sorgu = $baglanti->prepare('INSERT INTO yoneticiler (kullanici_adi, ad_soyad, sifre) VALUES (?, ?, ?)');
$sorgu->bind_param('sss', $kullanici_adi, $ad_soyad, $sifre_ozeti);
$sorgu->execute();
echo "Yönetici hesabı oluşturuldu. Giriş ekranını kullanabilirsiniz.\n";
