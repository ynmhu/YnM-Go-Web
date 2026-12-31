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

// oauth_login.php - YnM Auth (Authentik) OAuth belépés indítása.
// A hagyományos felhasználónév/jelszó login (panel.php #loginForm) változatlanul megmarad.
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/inc/lang.php';

if (isLoggedIn()) {
    header('Location: /panel.php?lang=' . ynm_lang());
    exit;
}

$configFile = dirname(__DIR__) . '/panel-oauth-config.php';
$oauth = is_readable($configFile) ? require $configFile : null;
if (!is_array($oauth) || empty($oauth['client_id']) || empty($oauth['authorize_url'])) {
    header('Location: /panel.php?lang=' . ynm_lang() . '&oauth_error=config');
    exit;
}

function oauth_b64url(string $bin): string {
    return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
}

$state = oauth_b64url(random_bytes(32));
$nonce = oauth_b64url(random_bytes(32));
$verifier = oauth_b64url(random_bytes(48)); // PKCE code_verifier
$challenge = oauth_b64url(hash('sha256', $verifier, true));

$_SESSION['oauth'] = [
    'state' => $state,
    'nonce' => $nonce,
    'verifier' => $verifier,
    'created' => time(),
];

$params = [
    'response_type' => 'code',
    'client_id' => $oauth['client_id'],
    'redirect_uri' => $oauth['redirect_uri'],
    'scope' => $oauth['scope'] ?? 'openid email profile preferred_username',
    'state' => $state,
    'nonce' => $nonce,
    'code_challenge' => $challenge,
    'code_challenge_method' => 'S256',
    'ui_locales' => ynm_lang(),
];

header('Location: ' . $oauth['authorize_url'] . '?' . http_build_query($params));
exit;
