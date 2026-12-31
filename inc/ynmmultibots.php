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

// inc/ynmmultibots.php - Multi-bot (több IRC szerver) kezelés, admin/owner.
// A Go fő bot loopback API-ját hívja (127.0.0.1:4467), ami slaves.yaml-ba ment.
// Titkok soha nem jönnek vissza a panelre; üres titokmező = régi érték marad.
declare(strict_types=1);
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/pluginmeta.php';

$role = strtolower((string)($_SESSION['role'] ?? ''));
if (!in_array($role, ['admin', 'owner'], true)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo t('multibot_access_denied');
    exit;
}
if (empty($_SESSION['ynm_csrf'])) {
    $_SESSION['ynm_csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['ynm_csrf'];

function mb_api(string $method, string $path, ?array $body = null): array {
    $ch = curl_init('http://127.0.0.1:4467' . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json',
            'X-YnM-Service-Token: ' . (defined('YNM_PANEL_SERVICE_TOKEN') ? YNM_PANEL_SERVICE_TOKEN : '')],
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    $data = json_decode((string)$raw, true);
    if (!is_array($data)) {
        return ['success' => false, 'error' => t('multibot_api_unavailable')];
    }
    $data['_http'] = $code;
    return $data;
}

function mb_parse_switches(string $text): array {
    $out = [];
    foreach (preg_split('/[,\s]+/', trim($text)) ?: [] as $part) {
        if ($part === '') continue;
        $kv = explode('=', $part, 2);
        if (count($kv) === 2) {
            $out[strtolower(trim($kv[0]))] = in_array(strtolower(trim($kv[1])), ['on', 'true', '1', 'igen'], true);
        }
    }
    return $out;
}

// Csatorna sor: #Magyar
//               #YnM | off | key=titok | plugins: xp=off, media=on | commands: kell=off
function mb_parse_channels(string $text): array {
    $channels = [];
    foreach (preg_split('/\R/', $text) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === ';') continue;
        $parts = array_map('trim', explode('|', $line));
        $ch = ['name' => $parts[0], 'enabled' => true, 'plugins' => new stdClass(), 'commands' => new stdClass()];
        foreach (array_slice($parts, 1) as $part) {
            $low = strtolower($part);
            if ($low === 'off' || $low === 'disabled') {
                $ch['enabled'] = false;
            } elseif (str_starts_with($low, 'key=')) {
                $ch['key'] = trim(substr($part, 4));
            } elseif (str_starts_with($low, 'plugins:')) {
                $ch['plugins'] = (object)mb_parse_switches(substr($part, 8));
            } elseif (str_starts_with($low, 'commands:')) {
                $ch['commands'] = (object)mb_parse_switches(substr($part, 9));
            }
        }
        $channels[] = $ch;
    }
    return $channels;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode((string)file_get_contents('php://input'), true) ?: [];
    if (!hash_equals($csrf, (string)($input['csrf'] ?? ''))) {
        jsonResponse(['success' => false, 'error' => t('multibot_csrf_error')]);
    }
    $action = (string)($input['action'] ?? '');
    $name = trim((string)($input['name'] ?? ''));
    switch ($action) {
        case 'save_bot':
            $b = is_array($input['bot'] ?? null) ? $input['bot'] : [];
            $plugins = [];
            foreach ((array)($b['plugins'] ?? []) as $k => $v) {
                if ($v === 'on') $plugins[$k] = true;
                if ($v === 'off') $plugins[$k] = false;
                // Új slave: alapértelmezés = minden plugin KI, explicit
                // mentve. Meglévő bot szerkesztésekor üres = régi
                // beállítás marad, nem némítunk el szobát váratlanul.
                if ($v === '' && !empty($input['is_new'])) $plugins[$k] = false;
            }
            $bot = [
                'enabled' => !empty($b['enabled']),
                'auto_start' => !empty($b['auto_start']),
                'network' => trim((string)($b['network'] ?? '')),
                'server' => trim((string)($b['server'] ?? '')),
                'port' => (int)($b['port'] ?? 6667),
                'ssl' => !empty($b['ssl']),
                'nickname' => trim((string)($b['nickname'] ?? '')),
                'username' => trim((string)($b['username'] ?? '')),
                'realname' => trim((string)($b['realname'] ?? '')),
                'language' => trim((string)($b['language'] ?? '')),
                'console_channel' => trim((string)($b['console_channel'] ?? '')),
                'topic_channel' => trim((string)($b['console_channel'] ?? '')),
                'remember_host' => !empty($b['remember_host']),
                'login_before_join' => !empty($b['login_before_join']),
                'channels' => mb_parse_channels((string)($b['channels'] ?? '')),
                'plugins' => (object)$plugins,
                'commands' => (object)mb_parse_switches((string)($b['commands'] ?? '')),
                'server_password' => (string)($b['server_password'] ?? ''),
                'sasl_user' => trim((string)($b['sasl_user'] ?? '')),
                'sasl_pass' => (string)($b['sasl_pass'] ?? ''),
                'nickserv_bot' => trim((string)($b['nickserv_bot'] ?? '')),
                'nickserv_nick' => trim((string)($b['nickserv_nick'] ?? '')),
                'nickserv_pass' => (string)($b['nickserv_pass'] ?? ''),
                'undernet_user' => trim((string)($b['undernet_user'] ?? '')),
                'undernet_pass' => (string)($b['undernet_pass'] ?? ''),
                'undernet_modes' => trim((string)($b['undernet_modes'] ?? '')),
                'daily_quote_channels' => array_values(array_filter(array_map('trim', preg_split('/[,\s]+/', (string)($b['daily_quote_channels'] ?? '')) ?: []))),
            ];
            if (!empty($input['is_new'])) {
                jsonResponse(mb_api('POST', '/multibots', ['name' => $name, 'bot' => $bot]));
            }
            jsonResponse(mb_api('PUT', '/multibots/' . rawurlencode($name), ['name' => $name, 'bot' => $bot]));
            break;
        case 'delete_bot':
            jsonResponse(mb_api('DELETE', '/multibots/' . rawurlencode($name)));
            break;
        case 'start': case 'stop': case 'restart':
            jsonResponse(mb_api('POST', '/multibots/' . rawurlencode($name) . '/' . $action, []));
            break;
        case 'save_role':
            $r = is_array($input['role'] ?? null) ? $input['role'] : [];
            $r['added_by'] = (string)($_SESSION['username'] ?? '');
            jsonResponse(mb_api('POST', '/multibot-roles', $r));
            break;
        case 'delete_role':
            jsonResponse(mb_api('DELETE', '/multibot-roles/' . (int)($input['id'] ?? 0)));
            break;
        default:
            jsonResponse(['success' => false, 'error' => t('multibot_unknown_action')]);
    }
}

$botsRes = mb_api('GET', '/multibots');
$bots = $botsRes['bots'] ?? [];
$plugins = $botsRes['plugins'] ?? ['admin', 'help', 'xp', 'media', 'weather'];
$rolesRes = mb_api('GET', '/multibot-roles');
$roles = $rolesRes['roles'] ?? [];
$h = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<style>
.mb-page{max-width:1400px;margin:0 auto;padding-bottom:110px}
.mb-page .form-label{font-weight:600;margin-bottom:.25rem}
.mb-page small.text-muted{display:block;margin-top:.3rem;line-height:1.45;white-space:normal;word-break:break-word}
.mb-page .mb-card{border:1px solid rgba(128,128,128,.35);border-radius:.75rem;padding:1rem;margin-bottom:1.25rem}
.mb-page .mb-actions{display:flex;flex-wrap:wrap;gap:.35rem}
.mb-page table td,.mb-page table th{vertical-align:middle;word-break:break-word}
.mb-plugin-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:.5rem}
.mb-plugin-item{border:1px solid rgba(128,128,128,.3);border-radius:.5rem;padding:.5rem .6rem;display:flex;flex-direction:column;gap:.3rem}
.mb-plugin-item .ynm-cmd-chips{line-height:1.5;max-height:3.2em;overflow:hidden}
.mb-plugin-item .ynm-plugin-desc{font-size:.82rem;line-height:1.35}
.mb-plugin-item select{margin-top:auto}
@media (max-width:768px){
 .mb-page{padding-bottom:40px}
 .mb-page table thead{display:none}
 .mb-page table,.mb-page tbody,.mb-page tr,.mb-page td{display:block;width:100%}
 .mb-page tr{border:1px solid rgba(128,128,128,.35);border-radius:.6rem;margin-bottom:.7rem;padding:.5rem}
 .mb-page td{border:0;padding:.3rem .4rem}
 .mb-page td::before{content:attr(data-label);display:block;font-size:.72rem;font-weight:700;text-transform:uppercase;opacity:.65}
 .mb-plugin-grid{grid-template-columns:1fr}
 .mb-page .btn{min-height:40px}
}
</style>
<div class="mb-page">
<div class="page-header"><h2><?= htmlspecialchars(t('multibot_title'), ENT_QUOTES, 'UTF-8') ?></h2></div>
<p class="text-muted"><?= t('multibot_intro') ?></p>
<div class="alert alert-info"><?= t('multibot_rights_info') ?></div>
<?php if (empty($botsRes['success'])): ?>
  <div class="alert alert-warning">⛔ <?= $h($botsRes['error'] ?? t('multibot_api_error')) ?></div>
<?php endif; ?>
<div id="mbMsg"></div>

<h3><?= htmlspecialchars(t('multibot_bots_h'), ENT_QUOTES, 'UTF-8') ?></h3>
<div class="table-responsive mb-4">
<table class="table table-sm align-middle">
  <thead><tr><th><?= htmlspecialchars(t('c_name'), ENT_QUOTES, 'UTF-8') ?></th><th><?= htmlspecialchars(t('multibot_col_network'), ENT_QUOTES, 'UTF-8') ?></th><th><?= htmlspecialchars(t('nick'), ENT_QUOTES, 'UTF-8') ?></th><th><?= htmlspecialchars(t('multibot_col_console'), ENT_QUOTES, 'UTF-8') ?></th><th><?= htmlspecialchars(t('channels'), ENT_QUOTES, 'UTF-8') ?></th><th><?= htmlspecialchars(t('c_status'), ENT_QUOTES, 'UTF-8') ?></th><th><?= htmlspecialchars(t('multibot_col_db'), ENT_QUOTES, 'UTF-8') ?></th><th><?= htmlspecialchars(t('c_action'), ENT_QUOTES, 'UTF-8') ?></th></tr></thead>
  <tbody>
  <?php foreach ($bots as $bot): ?>
    <tr>
      <td data-label="<?= $h(t('c_name')) ?>"><b><?= $h($bot['name']) ?></b><?= empty($bot['enabled']) ? ' <span class="badge bg-secondary">' . $h(t('multibot_off_badge')) . '</span>' : '' ?></td>
      <td data-label="<?= $h(t('multibot_col_network')) ?>"><?= $h($bot['network']) ?><br><small><?= $h($bot['server']) ?>:<?= (int)$bot['port'] ?><?= !empty($bot['ssl']) ? ' TLS' : '' ?></small></td>
      <td data-label="<?= $h(t('nick')) ?>"><?= $h($bot['nickname']) ?></td>
      <td data-label="<?= $h(t('multibot_col_console')) ?>"><?= !empty($bot['console_channel']) ? '📟 <b>' . $h($bot['console_channel']) . '</b>' : '<span class="badge bg-danger">' . $h(t('multibot_no_console')) . '</span>' ?></td>
      <td data-label="<?= $h(t('channels')) ?>"><small><?= $h(implode(', ', array_map(static fn($c) => $c['name'] . (empty($c['enabled']) ? t('multibot_off_suffix') : ''), $bot['channels'] ?? []))) ?></small></td>
      <td data-label="<?= $h(t('c_status')) ?>"><?= ($bot['status'] ?? '') === 'running' ? $h(t('multibot_running')) : (($bot['status'] ?? '') === 'irc_offline' ? $h(t('multibot_irc_offline')) : '⚪ ' . $h($bot['status'] ?? 'stopped')) ?></td>
      <td data-label="<?= $h(t('multibot_col_db')) ?>"><small><?= !empty($bot['db_size']) ? $h(tf('multibot_db_info', ['size' => number_format((int)$bot['db_size'] / 1024, 1), 'channels' => (int)($bot['db_channels'] ?? 0), 'rights' => (int)($bot['db_rights'] ?? 0)])) : '—' ?></small></td>
      <td data-label="<?= $h(t('c_action')) ?>"><div class="mb-actions">
        <button class="btn btn-sm btn-outline-primary mb-edit" data-bot="<?= $h(json_encode($bot)) ?>"><?= htmlspecialchars(t('multibot_edit_btn'), ENT_QUOTES, 'UTF-8') ?></button>
        <button class="btn btn-sm btn-outline-success mb-action" data-action="start" data-name="<?= $h($bot['name']) ?>"><?= htmlspecialchars(t('multibot_start'), ENT_QUOTES, 'UTF-8') ?></button>
        <button class="btn btn-sm btn-outline-warning mb-action" data-action="restart" data-name="<?= $h($bot['name']) ?>"><?= htmlspecialchars(t('multibot_restart'), ENT_QUOTES, 'UTF-8') ?></button>
        <button class="btn btn-sm btn-outline-secondary mb-action" data-action="stop" data-name="<?= $h($bot['name']) ?>"><?= htmlspecialchars(t('multibot_stop'), ENT_QUOTES, 'UTF-8') ?></button>
        <button class="btn btn-sm btn-outline-danger mb-action" data-action="delete_bot" data-name="<?= $h($bot['name']) ?>"><?= htmlspecialchars(t('c_delete_btn'), ENT_QUOTES, 'UTF-8') ?></button></div></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$bots): ?><tr><td colspan="8"><?= htmlspecialchars(t('multibot_none'), ENT_QUOTES, 'UTF-8') ?></td></tr><?php endif; ?>
  </tbody>
</table>
</div>

<h3 id="mbFormTitle"><?= htmlspecialchars(t('multibot_new_bot'), ENT_QUOTES, 'UTF-8') ?></h3>
<form id="mbBotForm" class="mb-5" data-csrf="<?= $h($csrf) ?>">
  <input type="hidden" name="is_new" value="1">
  <div class="row g-2">
    <div class="col-md-3"><label class="form-label"><?= htmlspecialchars(t('multibot_bot_name'), ENT_QUOTES, 'UTF-8') ?></label><input class="form-control" name="name" required placeholder="undernet"></div>
    <div class="col-md-3"><label class="form-label"><?= htmlspecialchars(t('multibot_network'), ENT_QUOTES, 'UTF-8') ?></label><input class="form-control" name="network" placeholder="Undernet"></div>
    <div class="col-md-4"><label class="form-label"><?= htmlspecialchars(t('multibot_server'), ENT_QUOTES, 'UTF-8') ?></label><input class="form-control" name="server" required placeholder="eu.undernet.org"></div>
    <div class="col-md-2"><label class="form-label"><?= htmlspecialchars(t('multibot_port'), ENT_QUOTES, 'UTF-8') ?></label><input class="form-control" type="number" name="port" value="6667"></div>
    <div class="col-md-3"><label class="form-label"><?= htmlspecialchars(t('nick'), ENT_QUOTES, 'UTF-8') ?></label><input class="form-control" name="nickname" required placeholder="YnM-Go"></div>
    <div class="col-md-3"><label class="form-label"><?= htmlspecialchars(t('multibot_username_ident'), ENT_QUOTES, 'UTF-8') ?></label><input class="form-control" name="username" placeholder="YnM"></div>
    <div class="col-md-4"><label class="form-label"><?= htmlspecialchars(t('multibot_realname'), ENT_QUOTES, 'UTF-8') ?></label><input class="form-control" name="realname" placeholder="YnM-Go multi-bot"></div>
    <div class="col-md-2"><label class="form-label"><?= htmlspecialchars(t('language'), ENT_QUOTES, 'UTF-8') ?></label>
      <select class="form-select" name="language"><option value=""><?= htmlspecialchars(t('multibot_lang_default'), ENT_QUOTES, 'UTF-8') ?></option><option>hu</option><option>ro</option><option>en</option><option>ru</option><option>de</option></select></div>
    <div class="col-md-4"><label class="form-label"><?= htmlspecialchars(t('multibot_console_label'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" name="console_channel" required placeholder="#YnM">
      <small class="text-muted"><?= htmlspecialchars(t('multibot_console_hint'), ENT_QUOTES, 'UTF-8') ?></small></div>
    <div class="col-12 d-flex flex-wrap gap-3">
      <label class="form-check"><input class="form-check-input" type="checkbox" name="enabled"> <?= htmlspecialchars(t('multibot_enabled'), ENT_QUOTES, 'UTF-8') ?></label>
      <label class="form-check"><input class="form-check-input" type="checkbox" name="auto_start"> <?= htmlspecialchars(t('multibot_auto_start'), ENT_QUOTES, 'UTF-8') ?></label>
      <label class="form-check"><input class="form-check-input" type="checkbox" name="ssl"> TLS/SSL</label>
      <label class="form-check"><input class="form-check-input" type="checkbox" name="remember_host" checked> <?= htmlspecialchars(t('multibot_remember_host'), ENT_QUOTES, 'UTF-8') ?></label>
      <label class="form-check"><input class="form-check-input" type="checkbox" name="login_before_join" checked> <?= htmlspecialchars(t('multibot_login_before_join'), ENT_QUOTES, 'UTF-8') ?></label>
    </div>
    <div class="col-12"><label class="form-label"><?= htmlspecialchars(t('multibot_channels_per_line'), ENT_QUOTES, 'UTF-8') ?></label>
      <textarea class="form-control" name="channels" rows="4" placeholder="<?= str_replace("\n", '&#10;', htmlspecialchars(t('multibot_channels_placeholder'), ENT_QUOTES, 'UTF-8')) ?>"></textarea>
      <small class="text-muted"><?= t('multibot_channels_format') ?></small></div>
    <div class="col-12"><label class="form-label"><?= htmlspecialchars(t('multibot_daily_quote_label'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" name="daily_quote_channels" placeholder="#pestiek">
      <small class="text-muted"><?= htmlspecialchars(t('multibot_daily_quote_hint'), ENT_QUOTES, 'UTF-8') ?></small></div>
    <div class="col-12"><label class="form-label"><?= htmlspecialchars(t('multibot_plugin_switches'), ENT_QUOTES, 'UTF-8') ?></label>
      <div><small class="text-muted"><?= htmlspecialchars(t('multibot_plugin_switches_hint'), ENT_QUOTES, 'UTF-8') ?></small></div>
      <?= ynm_plugin_meta_css() ?>
      <?php $mbGroupCmds = ynm_plugin_group_commands(); ?>
      <div class="mb-plugin-grid">
      <?php foreach ($plugins as $plugin): ?>
        <div class="mb-plugin-item">
          <div class="ynm-cmd-chips"><?= ynm_plugin_chips_html($mbGroupCmds[strtolower((string)$plugin)] ?? []) ?></div>
          <div class="ynm-plugin-desc"><?= $h(ynm_plugin_desc((string)$plugin)) ?></div>
          <label class="form-label small ynm-plugin-internal"><?= $h($plugin) ?></label>
          <select class="form-select form-select-sm mb-plugin" data-plugin="<?= $h($plugin) ?>">
            <option value=""><?= htmlspecialchars(t('multibot_plugin_default'), ENT_QUOTES, 'UTF-8') ?></option><option value="on"><?= htmlspecialchars(t('multibot_on'), ENT_QUOTES, 'UTF-8') ?></option><option value="off"><?= htmlspecialchars(t('multibot_off'), ENT_QUOTES, 'UTF-8') ?></option>
          </select></div>
      <?php endforeach; ?>
      </div></div>
    <div class="col-12"><label class="form-label"><?= htmlspecialchars(t('multibot_command_switches'), ENT_QUOTES, 'UTF-8') ?></label>
      <input class="form-control" name="commands" placeholder="kell=off, gpt=off"></div>
    <div class="col-md-4"><label class="form-label"><?= htmlspecialchars(t('multibot_server_password'), ENT_QUOTES, 'UTF-8') ?></label><input class="form-control" type="password" name="server_password" autocomplete="new-password" placeholder="<?= htmlspecialchars(t('multibot_keep_empty_ph'), ENT_QUOTES, 'UTF-8') ?>"></div>
    <div class="col-md-4"><label class="form-label"><?= htmlspecialchars(t('multibot_sasl_user'), ENT_QUOTES, 'UTF-8') ?></label><input class="form-control" name="sasl_user"></div>
    <div class="col-md-4"><label class="form-label"><?= htmlspecialchars(t('multibot_sasl_pass'), ENT_QUOTES, 'UTF-8') ?></label><input class="form-control" type="password" name="sasl_pass" autocomplete="new-password" placeholder="<?= htmlspecialchars(t('multibot_keep_empty_ph'), ENT_QUOTES, 'UTF-8') ?>"></div>
    <div class="col-md-3"><label class="form-label"><?= htmlspecialchars(t('multibot_nickserv_bot'), ENT_QUOTES, 'UTF-8') ?></label><input class="form-control" name="nickserv_bot" placeholder="NickServ"></div>
    <div class="col-md-3"><label class="form-label"><?= htmlspecialchars(t('multibot_nickserv_nick'), ENT_QUOTES, 'UTF-8') ?></label><input class="form-control" name="nickserv_nick"></div>
    <div class="col-md-3"><label class="form-label"><?= htmlspecialchars(t('multibot_nickserv_pass'), ENT_QUOTES, 'UTF-8') ?></label><input class="form-control" type="password" name="nickserv_pass" autocomplete="new-password" placeholder="<?= htmlspecialchars(t('multibot_keep_empty_ph'), ENT_QUOTES, 'UTF-8') ?>"></div>
    <div class="col-md-3"><label class="form-label"><?= htmlspecialchars(t('multibot_undernet_modes'), ENT_QUOTES, 'UTF-8') ?></label><input class="form-control" name="undernet_modes" placeholder="+x"></div>
    <div class="col-md-4"><label class="form-label"><?= htmlspecialchars(t('multibot_undernet_user'), ENT_QUOTES, 'UTF-8') ?></label><input class="form-control" name="undernet_user"></div>
    <div class="col-md-4"><label class="form-label"><?= htmlspecialchars(t('multibot_undernet_pass'), ENT_QUOTES, 'UTF-8') ?></label><input class="form-control" type="password" name="undernet_pass" autocomplete="new-password" placeholder="<?= htmlspecialchars(t('multibot_keep_empty_ph'), ENT_QUOTES, 'UTF-8') ?>"></div>
    <div class="col-12">
      <button class="btn btn-primary" type="submit"><?= htmlspecialchars(t('multibot_save_yaml'), ENT_QUOTES, 'UTF-8') ?></button>
      <button class="btn btn-outline-secondary" type="button" id="mbReset"><?= htmlspecialchars(t('multibot_new_bot_form'), ENT_QUOTES, 'UTF-8') ?></button>
      <small class="text-muted"><?= htmlspecialchars(t('multibot_save_hint'), ENT_QUOTES, 'UTF-8') ?></small>
    </div>
  </div>
</form>

<h3>🔌 <?= htmlspecialchars(t('ch_scope_server'), ENT_QUOTES, 'UTF-8') ?> / <?= htmlspecialchars(t('ch_scope_room'), ENT_QUOTES, 'UTF-8') ?></h3>
<p class="text-muted"><?= htmlspecialchars(t('ch_scope_hint'), ENT_QUOTES, 'UTF-8') ?></p>
<div class="row g-2 mb-3">
  <div class="col-md-3"><label class="form-label"><?= htmlspecialchars(t('multibot_col_bot_server'), ENT_QUOTES, 'UTF-8') ?></label>
    <select class="form-select" id="mbScopeBot">
      <?php foreach ($bots as $bot): ?><option value="<?= $h($bot['name']) ?>"><?= $h($bot['name']) ?> (<?= $h($bot['network']) ?>)</option><?php endforeach; ?>
    </select></div>
  <div class="col-md-3"><label class="form-label"><?= htmlspecialchars(t('ch_scope_room'), ENT_QUOTES, 'UTF-8') ?></label>
    <input class="form-control" id="mbScopeChannel" placeholder="#YnM-Go"></div>
  <div class="col-md-2 d-flex align-items-end"><button class="btn btn-outline-primary" type="button" id="mbScopeLoad">🔌 Edit</button></div>
  <div class="col-12" id="mbScopeMsg"></div>
  <div class="col-12" id="mbScopeList"></div>
</div>

<h3><?= htmlspecialchars(t('multibot_roles_h'), ENT_QUOTES, 'UTF-8') ?></h3>
<p class="text-muted"><?= htmlspecialchars(t('multibot_roles_intro'), ENT_QUOTES, 'UTF-8') ?></p>
<div class="table-responsive mb-3">
<table class="table table-sm align-middle">
  <thead><tr><th><?= htmlspecialchars(t('multibot_col_user_hostmask'), ENT_QUOTES, 'UTF-8') ?></th><th><?= htmlspecialchars(t('multibot_col_bot_server'), ENT_QUOTES, 'UTF-8') ?></th><th><?= htmlspecialchars(t('multibot_col_scope'), ENT_QUOTES, 'UTF-8') ?></th><th><?= htmlspecialchars(t('multibot_col_role'), ENT_QUOTES, 'UTF-8') ?></th><th></th></tr></thead>
  <tbody>
  <?php foreach ($roles as $r): ?>
    <tr>
      <td><?= $h($r['username'] ?: $r['hostmask']) ?></td>
      <td><?= $h($r['bot_name']) ?> <small>(<?= $h($r['network']) ?>)</small></td>
      <td><?= empty($r['channel']) ? $h(t('multibot_server_global')) : '# ' . $h($r['channel']) ?></td>
      <td><span class="badge bg-primary"><?= $h($r['role']) ?></span></td>
      <td><button class="btn btn-sm btn-outline-danger mb-role-delete" data-id="<?= (int)$r['id'] ?>"><?= htmlspecialchars(t('c_delete_btn'), ENT_QUOTES, 'UTF-8') ?></button></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$roles): ?><tr><td colspan="5"><?= htmlspecialchars(t('multibot_no_roles'), ENT_QUOTES, 'UTF-8') ?></td></tr><?php endif; ?>
  </tbody>
</table>
</div>
<form id="mbRoleForm" class="row g-2 mb-5" data-csrf="<?= $h($csrf) ?>">
  <div class="col-md-3"><label class="form-label"><?= htmlspecialchars(t('multibot_ynm_username'), ENT_QUOTES, 'UTF-8') ?></label><input class="form-control" name="username" placeholder="Markus"></div>
  <div class="col-md-3"><label class="form-label"><?= htmlspecialchars(t('multibot_or_hostmask'), ENT_QUOTES, 'UTF-8') ?></label><input class="form-control" name="hostmask" placeholder="*!*@host.example"></div>
  <div class="col-md-2"><label class="form-label"><?= htmlspecialchars(t('multibot_col_bot_server'), ENT_QUOTES, 'UTF-8') ?></label>
    <select class="form-select" name="bot_name" required>
      <?php foreach ($bots as $bot): ?><option value="<?= $h($bot['name']) ?>"><?= $h($bot['name']) ?> (<?= $h($bot['network']) ?>)</option><?php endforeach; ?>
    </select></div>
  <div class="col-md-2"><label class="form-label"><?= htmlspecialchars(t('multibot_channel_empty_global'), ENT_QUOTES, 'UTF-8') ?></label><input class="form-control" name="channel" placeholder="#Magyar"></div>
  <div class="col-md-2"><label class="form-label"><?= htmlspecialchars(t('multibot_col_role'), ENT_QUOTES, 'UTF-8') ?></label>
    <select class="form-select" name="role"><option>vip</option><option selected>mod</option><option>admin</option><option>owner</option></select></div>
  <div class="col-12"><button class="btn btn-primary" type="submit"><?= htmlspecialchars(t('multibot_save_role'), ENT_QUOTES, 'UTF-8') ?></button></div>
</form>
</div>
