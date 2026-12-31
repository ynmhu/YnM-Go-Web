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

// inc/ynmaiproviders.php - AI providerek (CSAK owner).
// Minden telepítő a SAJÁT API kulcsát állítja be itt; a kulcs a bot
// privát configjába kerül (YnMConfig/ai-providers.yaml, 0600,
// gitignore), a panel csak maszkolva látja, sosem nyersen.
declare(strict_types=1);
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/lang.php';

$role = strtolower((string)($_SESSION['role'] ?? ''));
if ($role !== 'owner' || empty($_SESSION['username'])) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    echo t('ai_access_denied');
    exit;
}
header('Cache-Control: no-store');

if (empty($_SESSION['ai_csrf'])) {
    $_SESSION['ai_csrf'] = bin2hex(random_bytes(16));
}

// API proxy: session tokennel, service-token fallback NÉLKÜL,
// kulcs logolása nélkül.
function aiProvidersAPI(string $method, ?array $data = null): ?array {
    return ynmBotProxyAPI($method, '/ai-providers', $data, 35);
}

$action = $_GET['action'] ?? '';
if ($action === 'list' || $action === 'save') {
    header('Content-Type: application/json; charset=utf-8');
    if ($action === 'save') {
        $body = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($body) || !hash_equals((string)$_SESSION['ai_csrf'], (string)($body['csrf'] ?? ''))) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => t('ai_csrf_error')]);
            exit;
        }
        $result = aiProvidersAPI('POST', ['providers' => $body['providers'] ?? []]);
    } else {
        $result = aiProvidersAPI('GET');
    }
    echo json_encode($result ?? ['success' => false, 'error' => t('c_bot_api_down')]);
    exit;
}
?>
<div class="page-header"><h2><?= htmlspecialchars(t('ai_title'), ENT_QUOTES, 'UTF-8') ?> <span class="badge bg-danger"><?= htmlspecialchars(t('ai_owner_badge'), ENT_QUOTES, 'UTF-8') ?></span></h2></div>
<p class="text-muted"><?= t('ai_intro') ?></p>
<div id="aiProvidersBox"><?= htmlspecialchars(t('c_loading'), ENT_QUOTES, 'UTF-8') ?></div>
<div class="d-flex flex-wrap gap-2 mt-3">
  <button type="button" class="btn btn-success" id="aiSaveBtn">💾 <?= htmlspecialchars(t('c_save'), ENT_QUOTES, 'UTF-8') ?></button>
  <button type="button" class="btn btn-outline-secondary" id="aiRefreshBtn">↻ <?= htmlspecialchars(t('c_refresh'), ENT_QUOTES, 'UTF-8') ?></button>
</div>
<div id="aiMsg" class="mt-3"></div>
<input type="hidden" id="aiCsrf" value="<?= htmlspecialchars((string)$_SESSION['ai_csrf'], ENT_QUOTES, 'UTF-8') ?>">
