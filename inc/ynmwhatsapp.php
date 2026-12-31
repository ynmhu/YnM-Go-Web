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

// inc/ynmwhatsapp.php - WhatsApp owner console (CSAK owner).
// QR párosítás a WhatsApp integrációhoz: a QR kód csak owner
// kattintásra készül, csak owner sessionnel érhető el, nem
// logolódik és nem cache-elődik.
declare(strict_types=1);
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/lang.php';

$role = strtolower((string)($_SESSION['role'] ?? ''));
if ($role !== 'owner' || empty($_SESSION['username'])) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    echo t('api_whatsapp_access_denied');
    exit;
}
header('Cache-Control: no-store');

if (empty($_SESSION['wa_csrf'])) {
    $_SESSION['wa_csrf'] = bin2hex(random_bytes(16));
}

// API proxy: session tokennel, service-token fallback NÉLKÜL,
// válasz (QR) logolása nélkül.
function waConsoleAPI(string $method, ?array $data = null, string $path = '/whatsapp/console'): ?array {
    return ynmBotProxyAPI($method, $path, $data, 35);
}

$action = $_GET['action'] ?? '';
if (in_array($action, ['status', 'pair', 'connect', 'disconnect', 'pair_ynm', 'connect_ynm', 'disconnect_ynm', 'groups', 'group_save', 'puppet_save', 'puppet_auto_save', 'relay_direction_save'], true)) {
    header('Content-Type: application/json; charset=utf-8');
    if ($action === 'status') {
        $result = waConsoleAPI('GET');
        echo json_encode($result ?? ['success' => false, 'error' => t('wa_api_unavailable')]);
        exit;
    }
    if ($action === 'groups') {
        // GET /whatsapp/groups (+ meglévő csatornanevek a választóhoz, ha elérhetők)
        $result = waConsoleAPI('GET', null, '/whatsapp/groups');
        if (is_array($result) && !empty($result['success'])) {
            $names = [];
            $chData = waConsoleAPI('GET', null, '/channels');
            if (is_array($chData) && !empty($chData['success']) && is_array($chData['channels'] ?? null)) {
                foreach ($chData['channels'] as $ch) {
                    $name = is_array($ch) ? (string)($ch['name'] ?? '') : (string)$ch;
                    if ($name !== '') $names[] = $name;
                }
            }
            $result['channels'] = array_values(array_unique($names));
        }
        echo json_encode($result ?? ['success' => false, 'error' => t('wa_api_unavailable')]);
        exit;
    }
    // Író műveletek: csak POST + CSRF (owner ellenőrzés fent már megtörtént).
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Method not allowed']);
        exit;
    }
    $body = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($body) || !hash_equals((string)$_SESSION['wa_csrf'], (string)($body['csrf'] ?? ''))) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'CSRF hiba']);
        exit;
    }
    if ($action === 'group_save') {
        // Csoport-JID csak owner felületen, logba nem kerül.
        $jid = trim((string)($body['jid'] ?? ''));
        $channel = trim((string)($body['channel'] ?? ''));
        if (!preg_match('/^[0-9A-Za-z._-]+@g\.us$/', $jid)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => t('wa_invalid_group')]);
            exit;
        }
        if ($channel !== '' && !preg_match('/^#[^\s,]{1,64}$/u', $channel)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => t('wa_invalid_channel')]);
            exit;
        }
        $result = waConsoleAPI('POST', ['jid' => $jid, 'channel' => $channel], '/whatsapp/groups');
        echo json_encode($result ?? ['success' => false, 'error' => t('wa_api_unavailable')]);
        exit;
    }
    if ($action === 'puppet_save') {
        $channel = trim((string)($body['channel'] ?? ''));
        if (!preg_match('/^#[^\s,]{1,64}$/u', $channel)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => t('wa_invalid_channel')]);
            exit;
        }
        $result = waConsoleAPI('POST', ['channel' => $channel, 'enabled' => !empty($body['enabled'])], '/whatsapp/groups/puppet');
        echo json_encode($result ?? ['success' => false, 'error' => t('wa_api_unavailable')]);
        exit;
    }
    if ($action === 'relay_direction_save') {
        $jid = trim((string)($body['jid'] ?? ''));
        $direction = trim((string)($body['direction'] ?? ''));
        if (!preg_match('/^[0-9A-Za-z._-]+@g\.us$/', $jid)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => t('wa_invalid_group')]);
            exit;
        }
        if (!in_array($direction, ['both', 'whatsapp_to_irc', 'irc_to_whatsapp', 'none'], true)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => t('wa_invalid_direction')]);
            exit;
        }
        $result = waConsoleAPI('POST', ['jid' => $jid, 'direction' => $direction], '/whatsapp/groups/relay-direction');
        echo json_encode($result ?? ['success' => false, 'error' => t('wa_api_unavailable')]);
        exit;
    }
    if ($action === 'puppet_auto_save') {
        $result = waConsoleAPI('POST', ['enabled' => !empty($body['enabled'])], '/whatsapp/groups/puppet-auto');
        echo json_encode($result ?? ['success' => false, 'error' => t('wa_api_unavailable')]);
        exit;
    }
    $result = waConsoleAPI('POST', ['action' => $action]);
    echo json_encode($result ?? ['success' => false, 'error' => t('wa_api_unavailable')]);
    exit;
}
?>
<?php
$waI18nKeys = ['wa_loading_status','wa_module_on','wa_module_off','wa_paired','wa_not_paired',
  'wa_connected','wa_not_connected','wa_manual_disconnected','wa_pairing','wa_channels','wa_error',
  'wa_processing','wa_disconnect_confirm','wa_pairing_done','wa_qr_expiry','wa_api_unavailable',
  'wa_groups_loading','wa_group','wa_mapped_room','wa_not_mapped','wa_room_placeholder','wa_save',
  'wa_saving','wa_saved_verified','wa_save_error','wa_saved_readback_error','wa_groups_empty',
  'wa_groups_load_error','wa_unnamed_group','wa_invalid_channel','wa_puppet_nick','wa_puppet_room',
  'wa_puppet_state','wa_puppet_detail','wa_puppet_enabled','wa_puppet_on','wa_puppet_off',
  'wa_puppet_map_first','wa_puppet_empty','wa_puppet_auto','wa_puppet_auto_intro','wa_relay_direction','wa_relay_both','wa_relay_wa_irc','wa_relay_irc_wa','wa_relay_none','wa_relay_intro','wa_state_online','wa_state_fallback','wa_state_offline','wa_state_unknown'];
$waI18n = [];
foreach ($waI18nKeys as $k) $waI18n[$k] = t($k);
?>
<div class="page-header"><h2>📱 WhatsApp Console <span class="badge bg-danger">OWNER</span></h2></div>
<p class="text-muted"><?= t('wa_intro') ?></p>
<div class="card mb-3"><div class="card-body">
  <h3 class="h5">🤖 YnM-Go <span class="badge bg-danger">OWNER</span></h3>
  <p class="text-muted small">Relay bot: a csoportok relay iránya, puppetek és riasztások ehhez tartoznak (lent, a csoportoknál állítható).</p>
  <div id="waStatus" class="mb-3"><?= htmlspecialchars(t('wa_loading_status'), ENT_QUOTES, 'UTF-8') ?></div>
  <div class="d-flex flex-wrap gap-2">
    <button type="button" class="btn btn-success" id="waPairBtn"><?= htmlspecialchars(t('wa_pair'), ENT_QUOTES, 'UTF-8') ?></button>
    <button type="button" class="btn btn-primary" id="waConnectBtn"><?= htmlspecialchars(t('wa_connect'), ENT_QUOTES, 'UTF-8') ?></button>
    <button type="button" class="btn btn-outline-danger" id="waDisconnectBtn"><?= htmlspecialchars(t('wa_disconnect'), ENT_QUOTES, 'UTF-8') ?></button>
    <button type="button" class="btn btn-outline-secondary" id="waRefreshBtn"><?= htmlspecialchars(t('wa_refresh_status'), ENT_QUOTES, 'UTF-8') ?></button>
  </div>
  <div id="waQrBox" class="mt-3" style="display:none">
    <p><b><?= htmlspecialchars(t('wa_scan'), ENT_QUOTES, 'UTF-8') ?></b> <span id="waQrExpiry" class="text-muted"></span></p>
    <img id="waQrImg" alt="WhatsApp QR" width="320" height="320"
         style="background:#fff;padding:12px;border-radius:12px;max-width:100%;height:auto">
  </div>
  <div id="waMsg" class="mt-3" aria-live="polite"></div>
</div></div>

<div class="card mb-3"><div class="card-body">
  <h3 class="h5">🫂 YnM-Muse (kliens, relay nélkül) <span class="badge bg-danger">OWNER</span></h3>
  <p class="text-muted small">Külön WhatsApp kliens a csoportba: Muse válaszai erről mennek, [Muse] előtag nélkül. Relay sehova: üzenetei nem relayelődnek IRC-re, parancsot nem futtat. A lenti relay beállítások csak az YnM-Go botra vonatkoznak, YnM-Muse-ra nem.</p>
  <div id="waYnmStatus" class="mb-3">…</div>
  <div class="d-flex flex-wrap gap-2">
    <button type="button" class="btn btn-success" id="waYnmPairBtn">📷 QR párosítás (YnM-Muse)</button>
    <button type="button" class="btn btn-primary" id="waYnmConnectBtn">Csatlakozás (YnM-Muse)</button>
    <button type="button" class="btn btn-outline-danger" id="waYnmDisconnectBtn">Leválasztás (YnM-Muse)</button>
  </div>
  <div id="waYnmQrBox" class="mt-3" style="display:none">
    <p><b>Olvasd be az YnM-Muse szám telefonjával:</b> WhatsApp → Beállítások → Kapcsolt eszközök → Eszköz kapcsolása <span id="waYnmQrExpiry" class="text-muted"></span></p>
    <img id="waYnmQrImg" alt="YnM WhatsApp QR" width="320" height="320"
         style="background:#fff;padding:12px;border-radius:12px;max-width:100%;height:auto">
  </div>
  <div id="waYnmMsg" class="mt-3" aria-live="polite"></div>
</div></div>

<div class="card mb-3" id="waGroupsCard"><div class="card-body">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
    <h3 class="h5 mb-0">👥 <?= htmlspecialchars(t('wa_groups_title'), ENT_QUOTES, 'UTF-8') ?></h3>
    <button type="button" class="btn btn-outline-secondary btn-sm" id="waGroupsRefreshBtn"><?= htmlspecialchars(t('wa_groups_refresh'), ENT_QUOTES, 'UTF-8') ?></button>
  </div>
  <p class="text-muted small mt-2"><?= htmlspecialchars(t('wa_groups_intro'), ENT_QUOTES, 'UTF-8') ?></p>
  <div id="waGroupsMsg" aria-live="polite"></div>
  <div id="waGroupsList"><?= htmlspecialchars(t('wa_groups_loading'), ENT_QUOTES, 'UTF-8') ?></div>
  <datalist id="waChannelList"></datalist>
  <h4 class="h6 mt-4 mb-1">🎭 <?= htmlspecialchars(t('wa_puppet_title'), ENT_QUOTES, 'UTF-8') ?></h4>
  <p class="text-muted small"><?= htmlspecialchars(t('wa_puppet_intro'), ENT_QUOTES, 'UTF-8') ?></p>
  <div id="waPuppetsList"></div>
</div></div>
<input type="hidden" id="waCsrf" value="<?= htmlspecialchars((string)$_SESSION['wa_csrf'], ENT_QUOTES, 'UTF-8') ?>">
<script type="application/json" id="waI18n"><?= json_encode($waI18n, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
