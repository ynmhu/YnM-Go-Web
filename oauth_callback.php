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

// oauth_callback.php - Authentik OAuth visszahívás.
// Code -> token csere és userinfo szerveroldalon; a bot user létezését a
// loopback-only POST /auth/oauth endpoint ellenőrzi. Hiba esetén vissza a
// panelre érthető üzenettel, a hagyományos login továbbra is használható.
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/inc/lang.php';

function oauth_fail(string $code): void {
    unset($_SESSION['oauth']);
    header('Location: /panel.php?lang=' . ynm_lang() . '&oauth_error=' . urlencode($code));
    exit;
}

if (!empty($_GET['error'])) {
    oauth_fail(($_GET['error'] === 'access_denied') ? 'cancelled' : 'generic');
}

$saved = $_SESSION['oauth'] ?? null;
$state = (string)($_GET['state'] ?? '');
$code = (string)($_GET['code'] ?? '');
if (!is_array($saved) || $state === '' || !hash_equals((string)($saved['state'] ?? ''), $state)
    || time() - (int)($saved['created'] ?? 0) > 600) {
    oauth_fail('state');
}
$verifier = (string)($saved['verifier'] ?? '');
$nonce = (string)($saved['nonce'] ?? '');
unset($_SESSION['oauth']); // egyszer használható

if ($code === '') {
    oauth_fail('generic');
}

$configFile = dirname(__DIR__) . '/panel-oauth-config.php';
$oauth = is_readable($configFile) ? require $configFile : null;
if (!is_array($oauth) || empty($oauth['client_id']) || empty($oauth['client_secret'])) {
    oauth_fail('config');
}

// --- Code -> token (szerveroldal, PKCE + client secret) ---
$ch = curl_init($oauth['token_url']);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query([
        'grant_type' => 'authorization_code',
        'code' => $code,
        'redirect_uri' => $oauth['redirect_uri'],
        'client_id' => $oauth['client_id'],
        'client_secret' => $oauth['client_secret'],
        'code_verifier' => $verifier,
    ]),
    CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded', 'Accept: application/json'],
    CURLOPT_TIMEOUT => 15,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_SSL_VERIFYHOST => 2,
]);
$tokenResp = curl_exec($ch);
$tokenHttp = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
$token = is_string($tokenResp) ? json_decode($tokenResp, true) : null;
if ($tokenHttp !== 200 || !is_array($token) || empty($token['access_token'])) {
    error_log('OAuth token exchange failed, HTTP ' . $tokenHttp);
    oauth_fail('token');
}

// Nonce ellenőrzés az id_tokenben (az identitást a userinfo adja, nem ez).
if (!empty($token['id_token'])) {
    $parts = explode('.', (string)$token['id_token']);
    if (count($parts) === 3) {
        $payload = json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true);
        if (is_array($payload) && isset($payload['nonce']) && !hash_equals($nonce, (string)$payload['nonce'])) {
            oauth_fail('state');
        }
    }
}

// --- Userinfo ---
$ch = curl_init($oauth['userinfo_url']);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token['access_token'], 'Accept: application/json'],
    CURLOPT_TIMEOUT => 15,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_SSL_VERIFYHOST => 2,
]);
$uiResp = curl_exec($ch);
$uiHttp = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
$userinfo = is_string($uiResp) ? json_decode($uiResp, true) : null;
if ($uiHttp !== 200 || !is_array($userinfo)) {
    error_log('OAuth userinfo failed, HTTP ' . $uiHttp);
    oauth_fail('userinfo');
}

// Leképezés: preferred_username, majd email local part -> bot nick (case-insensitive a bot oldalon).
$candidates = [];
foreach ([($userinfo['preferred_username'] ?? ''), ($userinfo['email'] ?? '')] as $raw) {
    $raw = trim((string)$raw);
    if ($raw === '') continue;
    $local = str_contains($raw, '@') ? substr($raw, 0, strpos($raw, '@')) : $raw;
    $local = trim($local);
    if ($local !== '' && !in_array(strtolower($local), array_map('strtolower', $candidates), true)) {
        $candidates[] = $local;
    }
}
if (!$candidates) {
    oauth_fail('userinfo');
}

// Új session id a belépés előtt (fixation ellen), a session adatok megmaradnak.
session_regenerate_id(true);

$lastMessage = '';
foreach ($candidates as $candidate) {
    $result = loginOAuth($candidate);
    if (!empty($result['success'])) {
        header('Location: /panel.php?lang=' . ynm_lang());
        exit;
    }
    $lastMessage = (string)($result['message'] ?? '');
}
error_log('OAuth login rejected for candidates: ' . implode(',', $candidates) . ' (' . $lastMessage . ')');
oauth_fail('no_bot_user');
