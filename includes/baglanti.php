<?php
date_default_timezone_set('Europe/Istanbul');

set_exception_handler(function ($hata) {
    error_log('Uygulama hatası: ' . get_class($hata) . ' / ' . $hata->getCode());
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "İşlem tamamlanamadı. Veritabanı ayarlarını ve tabloları kontrol edin.\n");
        exit(1);
    }
    http_response_code(500);
    exit('İşlem tamamlanamadı. Veritabanı ayarlarını ve tabloları kontrol edin.');
});

$ayar_dosyasi = __DIR__ . '/../config/database.php';
if (!is_file($ayar_dosyasi)) {
    http_response_code(503);
    exit('Veritabanı ayarları eksik. README dosyasındaki kurulum adımlarını tamamlayın.');
}

$ayarlar = require $ayar_dosyasi;
if (!is_array($ayarlar) || empty($ayarlar['parola']) || ($ayarlar['kullanici'] ?? '') === 'root') {
    http_response_code(503);
    exit('Veritabanı için özel kullanıcı ve parola tanımlayın. README dosyasındaki kurulum adımlarını izleyin.');
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$baglanti = new mysqli($ayarlar['sunucu'], $ayarlar['kullanici'], $ayarlar['parola'], $ayarlar['veritabani'], $ayarlar['port']);
$baglanti->set_charset('utf8mb4');
$baglanti->query("SET time_zone = '+03:00'");
