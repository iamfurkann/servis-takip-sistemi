<?php
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Çıkış yapmak için paneldeki Çıkış yap düğmesini kullanın.');
}
csrf_kontrol();
$hedef = isset($_SESSION['veli_id']) ? 'veli_giris.php' : 'login.php';
$_SESSION = [];
$cerez = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires' => time() - 3600,
    'path' => $cerez['path'],
    'secure' => $cerez['secure'],
    'httponly' => $cerez['httponly'],
    'samesite' => $cerez['samesite'],
]);
session_destroy();
header('Location: ' . $hedef);
exit;
