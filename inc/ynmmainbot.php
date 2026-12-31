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

// inc/ynmmainbot.php - Fő bot beállítások (CSAK owner).
// Név, nick, szerver, port, TLS, realname, console chan és a fő bot
// többi identitás/kapcsolat beállítása webről. Mentés a bot privát
// configjába (YnMConfig/ynm.yaml, 0600) kerül, titkok csak írásra,
// maszkolva. Érvényesítéshez bot RESTART kell (reconnect a régi
// configgal csatlakozna vissza, ezért nem elég).
declare(strict_types=1);
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/lang.php';

$role = strtolower((string)($_SESSION['role'] ?? ''));
if ($role !== 'owner' || empty($_SESSION['username'])) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    echo t('mainbot_access_denied');
    exit;
}
if (!headers_sent()) header('Cache-Control: no-store');

if (empty($_SESSION['mb_csrf'])) {
    $_SESSION['mb_csrf'] = bin2hex(random_bytes(16));
}

function mainBotAPI(string $method, ?array $data = null, string $endpoint = '/mainbot-settings'): ?array {
    return ynmBotProxyAPI($method, $endpoint, $data, 35);
}

$action = $_GET['action'] ?? '';
if ($action === 'token_entry') {
    // API token beírása (owner + CSRF): a bottól privátban kapott
    // (!apitoken) tokent ellenőrizzük a bot API ellen; csak jó token
    // kerül a panel secretbe, rossz token a régit nem írja felül.
    // A token értéke vissza sosem jelenik meg, logba nem kerül.
    header('Content-Type: application/json; charset=utf-8');
    $body = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($body) || !hash_equals((string)$_SESSION['mb_csrf'], (string)($body['csrf'] ?? ''))) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => t('mainbot_csrf_error')]);
        exit;
    }
    $entered = trim((string)($body['token'] ?? ''));
    if ($entered === '' || preg_match('/\s/', $entered)) {
        echo json_encode(['success' => false, 'error' => t('mainbot_token_format_error')]);
        exit;
    }
    $ch = curl_init(rtrim(BOT_API_URL, '/') . '/mainbot-settings');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'X-YnM-Service-Token: ' . $entered,
        'X-Username: ' . (string)$_SESSION['username'],
    ]);
    $response = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if ($response === false || $httpCode === 0) {
        echo json_encode(['success' => false, 'error' => t('mainbot_token_api_down')]);
        exit;
    }
    $decoded = json_decode((string)$response, true);
    if ($httpCode !== 200 || !is_array($decoded) || empty($decoded['success'])) {
        echo json_encode(['success' => false, 'error' => t('mainbot_token_rejected')]);
        exit;
    }
    $secretsPath = __DIR__ . '/../../panel-secrets.php';
    $raw = @file_get_contents($secretsPath);
    if ($raw === false || !preg_match("/(YNM_PANEL_SERVICE_TOKEN'\s*,\s*')[^']*(')/", $raw)) {
        echo json_encode(['success' => false, 'error' => t('mainbot_token_secret_unwritable')]);
        exit;
    }
    $updated = preg_replace_callback(
        "/(YNM_PANEL_SERVICE_TOKEN'\s*,\s*')[^']*(')/",
        static fn(array $m): string => $m[1] . $entered . $m[2],
        $raw,
        1
    );
    if ($updated === null || @file_put_contents($secretsPath, $updated, LOCK_EX) === false) {
        echo json_encode(['success' => false, 'error' => t('mainbot_token_save_failed')]);
        exit;
    }
    echo json_encode(['success' => true, 'message' => t('mainbot_token_saved')]);
    exit;
}
if ($action === 'privat_list' || $action === 'privat_call') {
    header('Content-Type: application/json; charset=utf-8');
    if ($action === 'privat_call') {
        $body = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($body) || !hash_equals((string)$_SESSION['mb_csrf'], (string)($body['csrf'] ?? ''))) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => t('mainbot_csrf_error')]);
            exit;
        }
        unset($body['csrf']);
        $result = mainBotAPI('POST', $body, '/privat-watch');
    } else {
        $result = mainBotAPI('GET', null, '/privat-watch');
    }
    echo json_encode($result ?? ['success' => false, 'error' => t('c_bot_api_down')]);
    exit;
}
if ($action === 'webhelp_list' || $action === 'webhelp_call') {
    header('Content-Type: application/json; charset=utf-8');
    if ($action === 'webhelp_call') {
        $body = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($body) || !hash_equals((string)$_SESSION['mb_csrf'], (string)($body['csrf'] ?? ''))) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => t('mainbot_csrf_error')]);
            exit;
        }
        unset($body['csrf']);
        $result = mainBotAPI('POST', $body, '/web-help/config');
    } else {
        $result = mainBotAPI('GET', null, '/web-help/config');
    }
    echo json_encode($result ?? ['success' => false, 'error' => t('c_bot_api_down')]);
    exit;
}
if ($action === 'list' || $action === 'call') {
    header('Content-Type: application/json; charset=utf-8');
    if ($action === 'call') {
        $body = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($body) || !hash_equals((string)$_SESSION['mb_csrf'], (string)($body['csrf'] ?? ''))) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => t('mainbot_csrf_error')]);
            exit;
        }
        unset($body['csrf']);
        $result = mainBotAPI('POST', $body);
    } else {
        $result = mainBotAPI('GET');
    }
    echo json_encode($result ?? ['success' => false, 'error' => t('c_bot_api_down')]);
    exit;
}
?>
<div class="page-header"><h2><?= htmlspecialchars(t('mainbot_title'), ENT_QUOTES, 'UTF-8') ?> <span class="badge bg-danger"><?= htmlspecialchars(t('mainbot_owner_badge'), ENT_QUOTES, 'UTF-8') ?></span></h2></div>
<p class="text-muted"><?= t('mainbot_intro') ?></p>

<div id="mbMsg"></div>

<div class="card mb-3"><div class="card-body">
  <h5><?= htmlspecialchars(t('mainbot_identity_h'), ENT_QUOTES, 'UTF-8') ?></h5>
  <div class="row g-2">
    <div class="col-md-4">
      <label class="form-label"><?= htmlspecialchars(t('mainbot_nick_req'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="mbNick" type="text" required autocomplete="off">
    </div>
    <div class="col-md-4">
      <label class="form-label"><?= htmlspecialchars(t('mainbot_username_req'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="mbUsername" type="text" required autocomplete="off">
    </div>
    <div class="col-md-4">
      <label class="form-label"><?= htmlspecialchars(t('mainbot_realname_req'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="mbRealname" type="text" required autocomplete="off">
    </div>
  </div>
</div></div>

<div class="card mb-3"><div class="card-body">
  <h5><?= htmlspecialchars(t('mainbot_server_h'), ENT_QUOTES, 'UTF-8') ?></h5>
  <div class="row g-2">
    <div class="col-md-5">
      <label class="form-label"><?= htmlspecialchars(t('mainbot_server_label'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="mbServer" type="text" required autocomplete="off">
    </div>
    <div class="col-md-2">
      <label class="form-label"><?= htmlspecialchars(t('mainbot_port_req'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="mbPort" type="number" min="1" max="65535" required>
    </div>
    <div class="col-md-2">
      <label class="form-label"><?= htmlspecialchars(t('mainbot_tls_port_req'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="mbTlsPort" type="number" min="1" max="65535" required>
    </div>
    <div class="col-md-3">
      <label class="form-label"><?= htmlspecialchars(t('mainbot_tls_server_name'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="mbTlsServerName" type="text" autocomplete="off">
    </div>
    <div class="col-md-4">
      <label class="form-check form-switch mt-2">
        <input class="form-check-input" id="mbTls" type="checkbox">
        <span class="form-check-label"><?= t('mainbot_tls_on') ?></span>
      </label>
    </div>
  </div>
</div></div>

<div class="card mb-3"><div class="card-body">
  <h5><?= htmlspecialchars(t('mainbot_console_h'), ENT_QUOTES, 'UTF-8') ?></h5>
  <div class="row g-2">
    <div class="col-md-4">
      <label class="form-label"><?= htmlspecialchars(t('mainbot_console_chan_req'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="mbConsole" type="text" required placeholder="#YnM" autocomplete="off">
    </div>
    <div class="col-md-4">
      <label class="form-label"><?= htmlspecialchars(t('mainbot_console_key'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="mbConsoleKey" type="password" autocomplete="off"
             placeholder="<?= htmlspecialchars(t('c_keep_empty'), ENT_QUOTES, 'UTF-8') ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label"><?= htmlspecialchars(t('mainbot_debug_chan'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="mbDebugChannel" type="text" placeholder="#YnM-Debug" autocomplete="off">
    </div>
    <div class="col-md-4">
      <label class="form-label"><?= htmlspecialchars(t('mainbot_language'), ENT_QUOTES, 'UTF-8') ?></label>
      <select class="form-select" id="mbLanguage">
        <option value="hu"><?= htmlspecialchars(t('mainbot_lang_hu'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="ro"><?= htmlspecialchars(t('mainbot_lang_ro'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="en"><?= htmlspecialchars(t('mainbot_lang_en'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="ru"><?= htmlspecialchars(t('mainbot_lang_ru'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="de"><?= htmlspecialchars(t('mainbot_lang_de'), ENT_QUOTES, 'UTF-8') ?></option>
      </select>
    </div>
    <div class="col-md-8">
      <label class="form-label"><?= htmlspecialchars(t('mainbot_web_url'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="mbWebUrl" type="url" placeholder="https://ynm-go.ynm.hu" autocomplete="off">
    </div>
  </div>
</div></div>

<div class="card mb-3"><div class="card-body">
  <h5><?= htmlspecialchars(t('mainbot_login_h'), ENT_QUOTES, 'UTF-8') ?></h5>
  <div class="row g-2">
    <div class="col-md-6">
      <label class="form-label"><?= htmlspecialchars(t('mainbot_login_mode'), ENT_QUOTES, 'UTF-8') ?></label>
      <select class="form-select" id="mbLoginMode">
        <option value="sasl"><?= htmlspecialchars(t('mainbot_login_sasl'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="nickserv"><?= htmlspecialchars(t('mainbot_login_nickserv'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="undernet"><?= htmlspecialchars(t('mainbot_login_undernet'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="none"><?= htmlspecialchars(t('mainbot_login_none'), ENT_QUOTES, 'UTF-8') ?></option>
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label"><?= htmlspecialchars(t('mainbot_autojoin_mode'), ENT_QUOTES, 'UTF-8') ?></label>
      <select class="form-select" id="mbAutojoinMode">
        <option value="login_first"><?= htmlspecialchars(t('mainbot_autojoin_login_first'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="join_anyway"><?= htmlspecialchars(t('mainbot_autojoin_join_anyway'), ENT_QUOTES, 'UTF-8') ?></option>
      </select>
      <div class="form-text"><?= htmlspecialchars(t('mainbot_autojoin_hint'), ENT_QUOTES, 'UTF-8') ?></div>
    </div>
    <div class="col-md-4">
      <label class="form-label"><?= htmlspecialchars(t('mainbot_undernet_user'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="mbUndernetUser" type="text" autocomplete="off">
    </div>
    <div class="col-md-4">
      <label class="form-label"><?= htmlspecialchars(t('mainbot_undernet_pass'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="mbUndernetPass" type="password" autocomplete="off" placeholder="<?= htmlspecialchars(t('c_keep_empty'), ENT_QUOTES, 'UTF-8') ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label"><?= htmlspecialchars(t('mainbot_undernet_modes'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="mbUndernetModes" type="text" autocomplete="off">
    </div>
  </div>
  <div class="row g-2 mt-1">
    <div class="col-md-4">
      <label class="form-label"><?= htmlspecialchars(t('mainbot_sasl_user'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="mbSaslUser" type="text" autocomplete="off">
    </div>
    <div class="col-md-4">
      <label class="form-label"><?= htmlspecialchars(t('mainbot_sasl_pass'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="mbSaslPass" type="password" autocomplete="off"
             placeholder="<?= htmlspecialchars(t('c_keep_empty'), ENT_QUOTES, 'UTF-8') ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label"><?= htmlspecialchars(t('mainbot_nickserv_botnick'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="mbNickservBotnick" type="text" autocomplete="off">
    </div>
    <div class="col-md-4">
      <label class="form-label"><?= htmlspecialchars(t('mainbot_nickserv_nick'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="mbNickservNick" type="text" autocomplete="off">
    </div>
    <div class="col-md-4">
      <label class="form-label"><?= htmlspecialchars(t('mainbot_nickserv_pass'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="mbNickservPass" type="password" autocomplete="off"
             placeholder="<?= htmlspecialchars(t('c_keep_empty'), ENT_QUOTES, 'UTF-8') ?>">
    </div>
  </div>
</div></div>

<div class="card mb-3"><div class="card-body">
  <h5><?= htmlspecialchars(t('mainbot_smtp_h'), ENT_QUOTES, 'UTF-8') ?></h5>
  <div class="row g-2">
    <div class="col-md-4"><label class="form-label"><?= htmlspecialchars(t('mainbot_smtp_host'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="mbSmtpHost" type="text" autocomplete="off"></div>
    <div class="col-md-2"><label class="form-label"><?= htmlspecialchars(t('mainbot_smtp_port'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="mbSmtpPort" type="number" min="1" max="65535"></div>
    <div class="col-md-3"><label class="form-label"><?= htmlspecialchars(t('mainbot_encryption'), ENT_QUOTES, 'UTF-8') ?></label>
      <select class="form-select" id="mbSmtpTls">
        <option value="tls"><?= htmlspecialchars(t('mainbot_smtp_tls_opt'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="starttls"><?= htmlspecialchars(t('mainbot_smtp_starttls_opt'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="none"><?= htmlspecialchars(t('mainbot_none'), ENT_QUOTES, 'UTF-8') ?></option>
      </select></div>
    <div class="col-md-3"><label class="form-label"><?= htmlspecialchars(t('mainbot_smtp_from'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="mbSmtpFrom" type="email" autocomplete="off"></div>
    <div class="col-md-6"><label class="form-label"><?= htmlspecialchars(t('mainbot_smtp_user'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="mbSmtpUser" type="text" autocomplete="off"></div>
    <div class="col-md-6"><label class="form-label"><?= htmlspecialchars(t('mainbot_smtp_pass'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="mbSmtpPass" type="password" autocomplete="off" placeholder="<?= htmlspecialchars(t('c_keep_empty'), ENT_QUOTES, 'UTF-8') ?>"></div>
  </div>
  <div class="d-flex flex-wrap gap-2 mt-3">
    <button type="button" class="btn btn-outline-primary" id="mbSmtpTestBtn"><?= htmlspecialchars(t('mainbot_smtp_test_btn'), ENT_QUOTES, 'UTF-8') ?></button>
  </div>
  <p class="small text-muted mt-2"><?= htmlspecialchars(t('mainbot_smtp_test_note'), ENT_QUOTES, 'UTF-8') ?></p>
</div></div>

<div class="card mb-3"><div class="card-body">
  <h5><?= htmlspecialchars(t('mainbot_api_h'), ENT_QUOTES, 'UTF-8') ?></h5>
  <div class="row g-2">
    <div class="col-md-4">
      <label class="form-check form-switch mt-2">
        <input class="form-check-input" id="mbApiEnabled" type="checkbox">
        <span class="form-check-label"><?= t('mainbot_api_enabled') ?></span>
      </label>
      <div class="form-text"><?= htmlspecialchars(t('mainbot_api_disabled_hint'), ENT_QUOTES, 'UTF-8') ?></div>
    </div>
    <div class="col-md-2"><label class="form-label"><?= htmlspecialchars(t('mainbot_api_port'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="mbApiPort" type="number" min="1" max="65535">
      <div class="form-text"><?= htmlspecialchars(t('mainbot_api_port_hint'), ENT_QUOTES, 'UTF-8') ?></div></div>
    <div class="col-md-6"><label class="form-label"><?= htmlspecialchars(t('mainbot_api_token_label'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="mbApiToken" type="password" autocomplete="off" placeholder="<?= htmlspecialchars(t('c_keep_empty'), ENT_QUOTES, 'UTF-8') ?>">
      <label class="form-check mt-1">
        <input class="form-check-input" id="mbApiTokenGenerate" type="checkbox">
        <span class="form-check-label"><?= htmlspecialchars(t('mainbot_api_token_generate'), ENT_QUOTES, 'UTF-8') ?></span>
      </label></div>
  </div>
  <div class="row g-2 mt-2">
    <div class="col-md-6"><label class="form-label"><?= t('mainbot_token_entry_label') ?></label>
      <input class="form-control" id="mbTokenEntry" type="password" autocomplete="off"
             placeholder="<?= htmlspecialchars(t('mainbot_token_entry_placeholder'), ENT_QUOTES, 'UTF-8') ?>">
      <div class="form-text"><?= t('mainbot_token_entry_hint') ?></div></div>
    <div class="col-md-3 d-flex align-items-end">
      <button type="button" class="btn btn-primary" id="mbTokenEntryBtn"><?= htmlspecialchars(t('mainbot_token_entry_btn'), ENT_QUOTES, 'UTF-8') ?></button>
    </div>
  </div>
  <div class="d-flex flex-wrap gap-2 mt-3">
    <button type="button" class="btn btn-success" id="mbSaveBtn">💾 <?= htmlspecialchars(t('c_save'), ENT_QUOTES, 'UTF-8') ?></button>
    <button type="button" class="btn btn-warning" id="mbRestartBtn"><?= htmlspecialchars(t('mainbot_save_restart_btn'), ENT_QUOTES, 'UTF-8') ?></button>
    <button type="button" class="btn btn-outline-secondary" id="mbRefreshBtn">↻ <?= htmlspecialchars(t('c_refresh'), ENT_QUOTES, 'UTF-8') ?></button>
  </div>
  <p class="small text-muted mt-2"><?= htmlspecialchars(t('mainbot_restart_note'), ENT_QUOTES, 'UTF-8') ?></p>
</div></div>

<div class="card mb-3"><div class="card-body">
  <h5><?= htmlspecialchars(t('privat_watch_h'), ENT_QUOTES, 'UTF-8') ?></h5>
  <div class="row g-2">
    <div class="col-md-3">
      <label class="form-check form-switch mt-2">
        <input class="form-check-input" id="pwEnabled" type="checkbox" checked>
        <span class="form-check-label"><?= htmlspecialchars(t('privat_watch_enabled'), ENT_QUOTES, 'UTF-8') ?></span>
      </label>
    </div>
    <div class="col-md-4">
      <label class="form-label"><?= htmlspecialchars(t('privat_watch_channel'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="pwChannel" type="text" placeholder="#YnM-Go-Privat" autocomplete="off">
    </div>
    <div class="col-md-3">
      <label class="form-label"><?= htmlspecialchars(t('privat_watch_owner'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="pwOwner" type="text" placeholder="Markus" autocomplete="off">
    </div>
    <div class="col-md-12">
      <label class="form-label"><?= htmlspecialchars(t('privat_watch_keywords'), ENT_QUOTES, 'UTF-8') ?></label>
      <textarea class="form-control" id="pwKeywords" rows="6" autocomplete="off"></textarea>
      <div class="form-text"><?= htmlspecialchars(t('privat_watch_hint'), ENT_QUOTES, 'UTF-8') ?></div>
    </div>
  </div>
  <div class="d-flex flex-wrap gap-2 mt-3">
    <button type="button" class="btn btn-success" id="pwSaveBtn">💾 <?= htmlspecialchars(t('privat_watch_save'), ENT_QUOTES, 'UTF-8') ?></button>
  </div>
</div></div>
<div class="card mb-3"><div class="card-body">
  <h5><?= htmlspecialchars(t('web_help_h'), ENT_QUOTES, 'UTF-8') ?></h5>
  <div class="row g-2">
    <div class="col-md-4">
      <label class="form-check form-switch mt-2">
        <input class="form-check-input" id="whEnabled" type="checkbox" checked>
        <span class="form-check-label"><?= htmlspecialchars(t('web_help_enabled'), ENT_QUOTES, 'UTF-8') ?></span>
      </label>
      <label class="form-check form-switch mt-2">
        <input class="form-check-input" id="whWhatsApp" type="checkbox" checked>
        <span class="form-check-label"><?= htmlspecialchars(t('web_help_whatsapp'), ENT_QUOTES, 'UTF-8') ?></span>
      </label>
    </div>
    <div class="col-md-4">
      <label class="form-label"><?= htmlspecialchars(t('web_help_channel'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" id="whChannel" type="text" placeholder="#YnM-Go-Privat" autocomplete="off">
    </div>
    <div class="col-md-12">
      <div class="form-text"><?= htmlspecialchars(t('web_help_hint'), ENT_QUOTES, 'UTF-8') ?></div>
    </div>
  </div>
  <div class="d-flex flex-wrap gap-2 mt-3">
    <button type="button" class="btn btn-success" id="whSaveBtn">💾 <?= htmlspecialchars(t('web_help_save'), ENT_QUOTES, 'UTF-8') ?></button>
  </div>
</div></div>
<input type="hidden" id="mbCsrf" value="<?= htmlspecialchars((string)$_SESSION['mb_csrf'], ENT_QUOTES, 'UTF-8') ?>">
