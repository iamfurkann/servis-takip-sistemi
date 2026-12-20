<?php
require_once __DIR__ . '/functions.php';

if (empty($_SESSION['veli_id']) || isset($_SESSION['yonetici_id'])) {
    header('Location: veli_giris.php');
    exit;
}
require_once __DIR__ . '/baglanti.php';

// Veli kimliği adres çubuğundan alınmaz. Her istekte hesabın erişimini kontrol ederiz.
$veli_id = $_SESSION['veli_id'];
$veli = $baglanti->execute_query('SELECT v.ad_soyad
    FROM veli_hesaplari h JOIN veliler v ON v.id = h.veli_id
    WHERE h.veli_id = ? AND h.aktif = 1 AND h.oturum_surumu = ?',
    [$veli_id, $_SESSION['oturum_surumu']])->fetch_assoc();
if (!$veli) {
    $_SESSION = [];
    session_destroy();
    header('Location: veli_giris.php');
    exit;
}
