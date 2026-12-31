<?php
// ╔══════════════════════════════════════════════════════════
// ║                      YnM-Go IRC Bot
// ║        Modern, többhálózatos IRC-bot Go nyelven
// ╠══════════════════════════════════════════════════════════
// ║  Szerzői jog © 2025–2026 Márkus (markus@ynm.hu)
// ║
// ║  🌐 https://ynm.hu        – YnM főoldal
// ║  🤖 https://ynm-go.ynm.hu – Bot oldala és dokumentáció
// ║  🐳 https://bot.ynm.hu    – Docker verzió panelje
// ║  🧪 https://demo.ynm.hu   – Online demo
// ║  📊 https://uptime.ynm.hu – Bot uptime rangsor
// ║  💬 https://forum.ynm.hu  – Hivatalos fórum
// ║  🗂️ https://git.ynm.hu/markus/YnM-Go – Forráskód
// ║
// ║  Az YnM-Go rendszert Márkus építette és irányítja,
// ║  AI-asszisztens segítségével. Ember áll a rendszer mögött.
// ║
// ║  Minden jog fenntartva. A kód Márkus tulajdona;
// ║  terjesztése vagy módosítása csak a szerző írásos
// ║  engedélyével engedélyezett.
// ╚══════════════════════════════════════════════════════════

// facebook_oauth_callback.php - Facebook Login OAuth callback.
// Redirect URI a Meta appban: https://ynm-go.ynm.hu/facebook_oauth_callback.php
// Csak bejelentkezett owner sessionnel működik; a state értéket a
// panel session ellenőrzi (CSRF), a kód->Page token cserét a bot
// végzi szerveroldalon. Token itt sosem jelenik meg és nem logolódik.
declare(strict_types=1);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/inc/lang.php';
ynm_lang();

header('Cache-Control: no-store');
header('Content-Type: text/html; charset=utf-8');

function fbCallbackPage(string $title, string $body): void {
    echo '<!DOCTYPE html><html lang="' . ynm_lang() . '"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</title></head><body>'
        . '<h2>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h2>'
        . '<p>' . htmlspecialchars($body, ENT_QUOTES, 'UTF-8') . '</p>'
        . '<p><a href="https://ynm-go.ynm.hu/panel.php#ynmfacebook">' . htmlspecialchars(t('fb_cb_back'), ENT_QUOTES, 'UTF-8') . '</a></p>'
        . '</body></html>';
    exit;
}

$role = strtolower((string)($_SESSION['role'] ?? ''));
if ($role !== 'owner' || empty($_SESSION['username'])) {
    http_response_code(403);
    fbCallbackPage(t('fb_cb_title'), t('fb_cb_owner_only'));
}

if (!empty($_GET['error'])) {
    fbCallbackPage(t('fb_cb_cancelled_title'), t('fb_cb_cancelled'));
}

$code = (string)($_GET['code'] ?? '');
$state = (string)($_GET['state'] ?? '');
$expected = (string)($_SESSION['fb_oauth_state'] ?? '');
unset($_SESSION['fb_oauth_state']);
if ($code === '' || $expected === '' || !hash_equals($expected, $state)) {
    http_response_code(400);
    fbCallbackPage(t('fb_cb_error_title'), t('fb_cb_invalid'));
}

$token = $_SESSION['api_token'] ?? null;
if (empty($token)) {
    http_response_code(403);
    fbCallbackPage(t('fb_cb_error_title'), t('fb_cb_no_session'));
}

$ch = curl_init(rtrim(BOT_API_URL, '/') . '/facebook');
$json = json_encode(['action' => 'oauth-exchange', 'code' => $code]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
curl_setopt($ch, CURLOPT_TIMEOUT, 35);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $token,
    'Content-Length: ' . strlen($json),
]);
$response = curl_exec($ch);
curl_close($ch);
$decoded = is_string($response) ? json_decode($response, true) : null;

if (!is_array($decoded) || empty($decoded['success'])) {
    $err = is_array($decoded) ? (string)($decoded['error'] ?? t('fb_cb_unknown')) : t('fb_cb_api_down');
    http_response_code(400);
    fbCallbackPage(t('fb_cb_error_title'), $err);
}

fbCallbackPage(t('fb_cb_ok_title'),
    t('fb_cb_ok'));
