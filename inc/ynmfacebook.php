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

// inc/ynmfacebook.php - Facebook oldal (CSAK owner).
// Ingyenes Meta app + Page API posztolás sablonokkal. Az App Secret
// és a Page token a bot privát configjába kerül
// (YnMConfig/facebook.yaml, 0600, gitignore), a panel csak
// maszkolva látja, sosem nyersen. Hirdetés/boost/fizetős
// szolgáltatás nincs beállítva és nem is kell.
declare(strict_types=1);
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/lang.php';

$role = strtolower((string)($_SESSION['role'] ?? ''));
if ($role !== 'owner' || empty($_SESSION['username'])) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    echo t('fb2_access_denied');
    exit;
}
header('Cache-Control: no-store');

if (empty($_SESSION['fb_csrf'])) {
    $_SESSION['fb_csrf'] = bin2hex(random_bytes(16));
}

// API proxy: csak session tokennel, service-token fallback NÉLKÜL,
// secret/token logolása nélkül.
function facebookAPI(string $method, ?array $data = null): ?array {
    return ynmBotProxyAPI($method, '/facebook', $data, 35);
}

$action = $_GET['action'] ?? '';
if ($action === 'list' || $action === 'call') {
    header('Content-Type: application/json; charset=utf-8');
    if ($action === 'call') {
        $body = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($body) || !hash_equals((string)$_SESSION['fb_csrf'], (string)($body['csrf'] ?? ''))) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => t('fb2_csrf_error')]);
            exit;
        }
        unset($body['csrf']);
        // OAuth indítás: state a sessionbe, callback ellenőrzi.
        if (($body['action'] ?? '') === 'oauth-url') {
            $state = bin2hex(random_bytes(16));
            $_SESSION['fb_oauth_state'] = $state;
            $body['state'] = $state;
        }
        $result = facebookAPI('POST', $body);
    } else {
        $result = facebookAPI('GET');
    }
    echo json_encode($result ?? ['success' => false, 'error' => t('c_bot_api_down')]);
    exit;
}
?>
<div class="page-header"><h2><?= htmlspecialchars(t('fb2_title'), ENT_QUOTES, 'UTF-8') ?> <span class="badge bg-danger"><?= htmlspecialchars(t('fb2_owner_badge'), ENT_QUOTES, 'UTF-8') ?></span></h2></div>
<p class="text-muted"><?= t('fb2_intro') ?></p>

<div id="fbMsg"></div>

<div class="card mb-3"><div class="card-body">
  <h5><?= htmlspecialchars(t('fb2_connect_h'), ENT_QUOTES, 'UTF-8') ?></h5>
  <div id="fbStatus"><?= htmlspecialchars(t('c_loading'), ENT_QUOTES, 'UTF-8') ?></div>
  <div class="row g-2 mt-2">
    <div class="col-md-4">
      <label class="form-label"><?= htmlspecialchars(t('fb2_page_name'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="fbPageName" type="text" autocomplete="off">
    </div>
    <div class="col-md-4">
      <label class="form-label"><?= htmlspecialchars(t('fb2_page_id'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="fbPageId" type="text" inputmode="numeric" autocomplete="off">
    </div>
    <div class="col-md-4">
      <label class="form-label"><?= htmlspecialchars(t('fb2_app_id_label'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="fbAppId" type="text" inputmode="numeric" autocomplete="off">
    </div>
    <div class="col-md-6">
      <label class="form-label"><?= htmlspecialchars(t('fb2_app_secret_label'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="fbAppSecret" type="password" autocomplete="off"
             placeholder="<?= htmlspecialchars(t('c_keep_empty'), ENT_QUOTES, 'UTF-8') ?>">
    </div>
    <div class="col-md-6">
      <label class="form-label"><?= htmlspecialchars(t('fb2_page_token_label'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="fbPageToken" type="password" autocomplete="off"
             placeholder="<?= htmlspecialchars(t('c_keep_empty'), ENT_QUOTES, 'UTF-8') ?>">
    </div>
  </div>
  <div class="row g-2 mt-2 align-items-end">
    <div class="col-md-3">
      <label class="form-check form-switch">
        <input class="form-check-input" id="fbEnabled" type="checkbox">
        <span class="form-check-label"><?= htmlspecialchars(t('fb2_posting_enabled'), ENT_QUOTES, 'UTF-8') ?></span>
      </label>
      <label class="form-check form-switch">
        <input class="form-check-input" id="fbDraftMode" type="checkbox">
        <span class="form-check-label"><?= htmlspecialchars(t('fb2_draft_mode_label'), ENT_QUOTES, 'UTF-8') ?></span>
      </label>
    </div>
    <div class="col-md-3">
      <label class="form-label"><?= htmlspecialchars(t('fb2_daily_limit'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="fbDailyLimit" type="number" min="1" max="50">
    </div>
    <div class="col-md-3">
      <label class="form-label"><?= htmlspecialchars(t('fb2_min_interval'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="fbMinInterval" type="number" min="0" max="1440">
    </div>
  </div>
  <p class="small text-muted mt-3 mb-1"><?= t('fb2_meta_setup') ?></p>
  <p><code id="fbRedirectUri">https://ynm-go.ynm.hu/facebook_oauth_callback.php</code>
  <button type="button" class="btn btn-sm btn-outline-secondary" id="fbCopyRedirect"><?= htmlspecialchars(t('fb2_copy'), ENT_QUOTES, 'UTF-8') ?></button></p>
  <p class="small text-muted"><?= htmlspecialchars(t('fb2_setup_after'), ENT_QUOTES, 'UTF-8') ?></p>
  <div class="d-flex flex-wrap gap-2 mt-2">
    <button type="button" class="btn btn-success" id="fbSaveBtn">💾 <?= htmlspecialchars(t('c_save'), ENT_QUOTES, 'UTF-8') ?></button>
    <button type="button" class="btn btn-primary" id="fbConnectBtn"><?= htmlspecialchars(t('fb2_connect_btn'), ENT_QUOTES, 'UTF-8') ?></button>
    <button type="button" class="btn btn-outline-danger" id="fbDisconnectBtn"><?= htmlspecialchars(t('fb2_disconnect_btn'), ENT_QUOTES, 'UTF-8') ?></button>
    <button type="button" class="btn btn-outline-secondary" id="fbRefreshBtn">↻ <?= htmlspecialchars(t('c_refresh'), ENT_QUOTES, 'UTF-8') ?></button>
  </div>
</div></div>

<div class="card mb-3"><div class="card-body">
  <h5><?= htmlspecialchars(t('fb2_new_post_h'), ENT_QUOTES, 'UTF-8') ?></h5>
  <div class="row g-2">
    <div class="col-md-4">
      <label class="form-label"><?= htmlspecialchars(t('fb2_template'), ENT_QUOTES, 'UTF-8') ?></label>
      <select class="form-select" id="fbTemplate">
        <option value="sima"><?= htmlspecialchars(t('fb2_tpl_plain'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="frissites"><?= htmlspecialchars(t('fb2_tpl_update'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="uj-szolgaltatas"><?= htmlspecialchars(t('fb2_tpl_new_service'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="karbantartas"><?= htmlspecialchars(t('fb2_tpl_maintenance'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="forum"><?= htmlspecialchars(t('fb2_tpl_forum'), ENT_QUOTES, 'UTF-8') ?></option>
      </select>
    </div>
    <div class="col-md-8">
      <label class="form-label"><?= htmlspecialchars(t('fb2_title_label'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="fbTitle" type="text" autocomplete="off">
    </div>
    <div class="col-12">
      <label class="form-label"><?= htmlspecialchars(t('fb2_body_label'), ENT_QUOTES, 'UTF-8') ?></label>
      <textarea class="form-control" id="fbBody" rows="5"></textarea>
    </div>
    <div class="col-md-6">
      <label class="form-label"><?= htmlspecialchars(t('fb2_link_label'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="fbLink" type="url" placeholder="https://..." autocomplete="off">
    </div>
    <div class="col-md-6">
      <label class="form-label"><?= htmlspecialchars(t('fb2_image_label'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="fbImage" type="url" placeholder="https://..." autocomplete="off">
    </div>
  </div>
  <p class="small text-muted mt-2"><?= htmlspecialchars(t('fb2_examples_label'), ENT_QUOTES, 'UTF-8') ?>
  <code><?= htmlspecialchars(t('fb2_ex_update'), ENT_QUOTES, 'UTF-8') ?></code> ·
  <code><?= htmlspecialchars(t('fb2_ex_new_service'), ENT_QUOTES, 'UTF-8') ?></code> ·
  <code><?= htmlspecialchars(t('fb2_ex_maintenance'), ENT_QUOTES, 'UTF-8') ?></code> ·
  <code><?= htmlspecialchars(t('fb2_ex_forum'), ENT_QUOTES, 'UTF-8') ?></code> ·
  <code><?= htmlspecialchars(t('fb2_ex_plain'), ENT_QUOTES, 'UTF-8') ?></code></p>
  <div class="d-flex flex-wrap gap-2">
    <button type="button" class="btn btn-outline-primary" id="fbPreviewBtn"><?= htmlspecialchars(t('fb2_preview_btn'), ENT_QUOTES, 'UTF-8') ?></button>
    <button type="button" class="btn btn-success" id="fbDraftSaveBtn"><?= htmlspecialchars(t('fb2_draft_save_btn'), ENT_QUOTES, 'UTF-8') ?></button>
    <button type="button" class="btn btn-primary" id="fbDraftPublishBtn"><?= htmlspecialchars(t('fb2_draft_publish_btn'), ENT_QUOTES, 'UTF-8') ?></button>
    <button type="button" class="btn btn-outline-danger" id="fbDraftClearBtn"><?= htmlspecialchars(t('fb2_draft_clear_btn'), ENT_QUOTES, 'UTF-8') ?></button>
  </div>
  <div id="fbPreview" class="mt-3"></div>
</div></div>
<input type="hidden" id="fbCsrf" value="<?= htmlspecialchars((string)$_SESSION['fb_csrf'], ENT_QUOTES, 'UTF-8') ?>">
