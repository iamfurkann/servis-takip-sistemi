<?php
if (!empty($_SERVER['PATH_INFO'])) {
    http_response_code(404);
    exit('Sayfa bulunamadı.');
}

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
    'path' => '/',
]);
session_start();

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function guvenli($deger)
{
    return htmlspecialchars((string) ($deger ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function metin($deger)
{
    return is_string($deger) ? trim($deger) : '';
}

// Alana ait hata ve varsa yardım yazısı, JavaScript kapalıyken de okunur.
function hata_bilgisi($hatalar, $alan, $ipucu = '')
{
    if (isset($hatalar[$alan])) {
        $aciklama = trim($ipucu . ' ' . $alan . '-hata');
        return 'aria-invalid="true" aria-describedby="' . guvenli($aciklama) . '"';
    }
    return $ipucu === '' ? '' : 'aria-describedby="' . guvenli($ipucu) . '"';
}

function sayfa_numarasi($alan = 'sayfa')
{
    $sayi = filter_var($_GET[$alan] ?? 1, FILTER_VALIDATE_INT);
    return max(1, (int) $sayi);
}

function csrf_kontrol()
{
    $gelen_token = $_POST['csrf'] ?? '';
    if (!is_string($gelen_token) || !hash_equals($_SESSION['csrf'], $gelen_token)) {
        http_response_code(403);
        exit('Form doğrulanamadı. Sayfayı yenileyip tekrar deneyin.');
    }
}
