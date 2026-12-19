<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/includes/baglanti.php';
require __DIR__ . '/includes/borc.php';

$donem = $argv[1] ?? date('Y-m');
if (!donem_gecerli($donem)) {
    fwrite(STDERR, "Yıl ve ayı YYYY-AA biçiminde yazın.\n");
    exit(1);
}
echo aylik_borc_olustur($baglanti, $donem) . PHP_EOL;
