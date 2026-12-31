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

// inc/ynmtelegram.php - Telegram beállítások Bot Control alatt
// (CSAK owner, Márkus 2026-12-31). A BotFather token write-only:
// üresen hagyva megmarad, "-" törli, értéke sosem jelenik meg.
declare(strict_types=1);
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/lang.php';

$tgRole = strtolower((string)($_SESSION['role'] ?? ''));
if ($tgRole !== 'owner' || empty($_SESSION['username'])) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    echo t('tg_access_denied');
    exit;
}
if (!headers_sent()) header('Cache-Control: no-store');

if (empty($_SESSION['tg_csrf'])) {
    $_SESSION['tg_csrf'] = bin2hex(random_bytes(16));
}

function tgConsoleAPI(string $method, ?array $data = null): ?array {
    return ynmBotProxyAPI($method, '/telegram/console', $data, 20);
}

$tgAction = $_GET['action'] ?? '';
if ($tgAction === 'status' || $tgAction === 'save') {
    header('Content-Type: application/json; charset=utf-8');
    if ($tgAction === 'status') {
        $result = tgConsoleAPI('GET');
        echo json_encode($result ?? ['success' => false, 'error' => t('tg_api_unavailable')]);
        exit;
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Method not allowed']);
        exit;
    }
    $body = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($body) || !hash_equals((string)$_SESSION['tg_csrf'], (string)($body['csrf'] ?? ''))) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'CSRF hiba']);
        exit;
    }
    unset($body['csrf']);
    $result = tgConsoleAPI('POST', $body);
    echo json_encode($result ?? ['success' => false, 'error' => t('tg_api_unavailable')]);
    exit;
}

$tgI18nKeys = ['tg_status_loading','tg_online','tg_offline','tg_not_configured','tg_bot',
  'tg_saving','tg_saved','tg_save_error','tg_api_unavailable','tg_token_set','tg_token_missing'];
$tgI18n = [];
foreach ($tgI18nKeys as $k) $tgI18n[$k] = t($k);
?>
<div class="page-header"><h2>📱 <?= htmlspecialchars(t('tg_title'), ENT_QUOTES, 'UTF-8') ?> <span class="badge bg-danger">OWNER</span></h2></div>
<p class="text-muted"><?= t('tg_intro') ?></p>
<div id="tgMsg"></div>
<div class="card mb-3"><div class="card-body">
  <div id="tgStatus" class="mb-3"><?= htmlspecialchars(t('tg_status_loading'), ENT_QUOTES, 'UTF-8') ?></div>
  <div class="row g-2">
    <div class="col-md-3">
      <label class="form-check form-switch mt-2">
        <input class="form-check-input" id="tgEnabled" type="checkbox">
        <span class="form-check-label"><?= htmlspecialchars(t('tg_enabled'), ENT_QUOTES, 'UTF-8') ?></span>
      </label>
    </div>
    <div class="col-md-5">
      <label class="form-label"><?= htmlspecialchars(t('tg_token'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="tgToken" type="password" autocomplete="off" placeholder="">
      <div class="form-text"><?= htmlspecialchars(t('tg_token_hint'), ENT_QUOTES, 'UTF-8') ?></div>
    </div>
    <div class="col-md-2">
      <label class="form-label"><?= htmlspecialchars(t('tg_owner_id'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="tgOwnerId" type="number" autocomplete="off" placeholder="123456789">
    </div>
    <div class="col-md-2">
      <label class="form-label"><?= htmlspecialchars(t('tg_owner_nick'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="tgOwnerNick" type="text" autocomplete="off" placeholder="Markus">
    </div>
    <div class="col-md-6">
      <label class="form-label"><?= htmlspecialchars(t('tg_relay'), ENT_QUOTES, 'UTF-8') ?></label>
      <textarea class="form-control" id="tgRelay" rows="4" autocomplete="off" placeholder="@ynm_go #Magyar both channel"></textarea>
      <div class="form-text"><?= htmlspecialchars(t('tg_relay_hint'), ENT_QUOTES, 'UTF-8') ?></div>
    </div>
    <div class="col-md-6">
      <label class="form-label"><?= htmlspecialchars(t('tg_users'), ENT_QUOTES, 'UTF-8') ?></label>
      <textarea class="form-control" id="tgUsers" rows="4" autocomplete="off" placeholder="123456789 Betti"></textarea>
      <div class="form-text"><?= htmlspecialchars(t('tg_users_hint'), ENT_QUOTES, 'UTF-8') ?></div>
    </div>
  </div>
  <div class="d-flex flex-wrap gap-2 mt-3">
    <button type="button" class="btn btn-success" id="tgSaveBtn">💾 <?= htmlspecialchars(t('tg_save'), ENT_QUOTES, 'UTF-8') ?></button>
    <button type="button" class="btn btn-outline-secondary" id="tgRefreshBtn"><?= htmlspecialchars(t('tg_refresh'), ENT_QUOTES, 'UTF-8') ?></button>
  </div>
</div></div>
<input type="hidden" id="tgCsrf" value="<?= htmlspecialchars((string)$_SESSION['tg_csrf'], ENT_QUOTES, 'UTF-8') ?>">
<script type="application/json" id="tgI18n"><?= json_encode($tgI18n, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<!-- Telegram JS: js/ynmbotcontrol.js (panel innerHTML inline scriptot nem futtat) -->
