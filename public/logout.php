<?php
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Çıkış yapmak için paneldeki Çıkış yap düğmesini kullanın.');
}
csrf_kontrol();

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
header('Location: login.php');
exit;
