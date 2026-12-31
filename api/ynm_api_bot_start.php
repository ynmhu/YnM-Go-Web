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

// api/ynm_api_bot_start.php
// Bot indítása panelről akkor is, ha a bot offline (pl. !die után).
// A panel/weboldal külön folyamat (nginx+PHP-FPM), bot nélkül is él.
// Csak owner, csak POST, csak saját origin. www-data sudoersben csak
// pontosan ezt az egy parancsot futtathatja:
//   /usr/bin/systemctl start ynm-go
declare(strict_types=1);

if (($_SESSION['role'] ?? '') !== 'owner') {
    jsonResponse(['success' => false, 'error' => t('api_bot_control_owner')], 403);
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    jsonResponse(['success' => false, 'error' => t('api_method_not_allowed')], 405);
}
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$allowedOrigins = ['https://ynm-go.ynm.hu', 'https://bot.ynm.hu', 'https://ynm.hu'];
if ($origin !== '' && !in_array($origin, $allowedOrigins, true)) {
    jsonResponse(['success' => false, 'error' => t('api_bad_origin')], 403);
}

$state = trim((string)@shell_exec('/usr/bin/systemctl is-active ynm-go 2>/dev/null'));
if ($state === 'active') {
    jsonResponse(['success' => true, 'message' => t('api_bot_already_running'), 'state' => $state]);
}

$out = [];
$rc = 1;
exec('/usr/bin/sudo -n /usr/bin/systemctl start ynm-go 2>&1', $out, $rc);
if ($rc !== 0) {
    logActivity('❌ BOT START FAILED', 'rc=' . $rc);
    jsonResponse(['success' => false, 'error' => tf('api_bot_start_failed', ['rc' => $rc])], 500);
}

// Rövid várakozás, hogy az állapot visszaolvasható legyen.
for ($i = 0; $i < 10; $i++) {
    $state = trim((string)@shell_exec('/usr/bin/systemctl is-active ynm-go 2>/dev/null'));
    if ($state === 'active') {
        break;
    }
    usleep(500000);
}
logActivity('▶️ BOT START', 'Panel start by ' . ($_SESSION['username'] ?? 'owner') . ', state=' . $state);
jsonResponse([
    'success' => $state === 'active',
    'message' => $state === 'active' ? 'Bot started' : 'Bot start requested, state: ' . $state,
    'state' => $state,
]);
