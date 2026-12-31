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

// inc/ynmplugins.php - Plugin ki/be kapcsolás (admin/owner)
declare(strict_types=1);
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/pluginmeta.php';

$role = strtolower($_SESSION['role'] ?? '');
if (!in_array($role, ['admin', 'owner'], true)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo t('plug_access_denied');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $name = $input['name'] ?? '';
    $payload = ['name' => $name, 'enabled' => !empty($input['enabled'])];
    if (isset($input['min_level'])) $payload['min_level'] = (int)$input['min_level'];
    $result = callBotAPI('POST', '/plugins', $payload);
    jsonResponse($result ?: ['success' => false, 'error' => t('c_bot_api_down')]);
}

$result = callBotAPI('GET', '/plugins');
$plugins = $result['plugins'] ?? [];
?>
<div class="page-header"><h2>🔌 <?= htmlspecialchars(t('plugins_title')) ?></h2></div>
<p class="text-muted"><?= t('plugins_intro') ?></p>
<div id="pluginMsg"></div>
<style>
.ynm-plugin-card{border:2px solid #6c757d;border-radius:.5rem;padding:.6rem .8rem}
.ynm-plugin-on{border-color:#198754;background:rgba(25,135,84,.14)}
.ynm-plugin-off{border-color:#dc3545;background:rgba(220,53,69,.12)}
.ynm-plugin-card .form-check-input{width:3em;height:1.6em;cursor:pointer}
.ynm-plugin-on .form-check-input{background-color:#198754;border-color:#198754}
.ynm-plugin-off .form-check-input{background-color:#dc3545;border-color:#dc3545}
.ynm-plugin-name{font-weight:600;word-break:break-all}
.ynm-plugin-commands{flex-basis:100%;font-size:.82rem;line-height:1.9}
.ynm-plugin-main{flex:1 1 100%}
.ynm-plugin-commands .cmd{display:inline-block;background:rgba(13,110,253,.15);border:1px solid rgba(13,110,253,.45);border-radius:1rem;padding:0 .45rem;margin:0 .15rem .15rem 0;font-family:monospace;white-space:nowrap}
.ynm-plugin-card{flex-wrap:wrap}
@media (max-width:576px){.ynm-plugin-card{padding:.8rem}.ynm-plugin-badge{font-size:.95rem}}
</style>
<div class="row">
<?= ynm_plugin_meta_css() ?>
<?php foreach ($plugins as $p): $n = htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8'); $cmds = $p['commands'] ?? []; ?>
  <div class="col-md-4 col-sm-6 mb-2">
    <div class="ynm-plugin-card <?= !empty($p['enabled']) ? 'ynm-plugin-on' : 'ynm-plugin-off' ?> d-flex justify-content-between align-items-center gap-2">
      <div class="ynm-plugin-main">
        <div class="ynm-cmd-chips"><?= ynm_plugin_chips_html($cmds) ?><?= !empty($p['protected']) ? ' 🔒 <small class="text-muted">(' . htmlspecialchars(t('plugins_protected')) . ')</small>' : '' ?></div>
        <div class="ynm-plugin-desc"><?= htmlspecialchars(ynm_plugin_desc($p['name']), ENT_QUOTES, 'UTF-8') ?></div>
        <div class="ynm-plugin-internal"><?= $n ?></div>
        <span class="ynm-plugin-badge badge <?= !empty($p['enabled']) ? 'bg-success' : 'bg-danger' ?>"><?= !empty($p['enabled']) ? '🟢 ' . htmlspecialchars(t('plugins_on')) : '🔴 ' . htmlspecialchars(t('plugins_off')) ?></span>
      </div>
      <label class="small text-muted"><?= htmlspecialchars(t('plugins_level')) ?>
        <select class="form-select form-select-sm ynm-plugin-level" onchange="ynmSetPluginLevel('<?= $n ?>', this)">
          <?php foreach ([0=>'level_user',1=>'level_vip',2=>'level_mod',3=>'level_admin',4=>'level_owner'] as $lvl=>$lk): ?>
          <option value="<?= $lvl ?>" <?= ((int)($p['min_level'] ?? 0) === $lvl) ? 'selected' : '' ?>><?= htmlspecialchars(t($lk)) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <div class="form-check form-switch m-0">
        <input class="form-check-input" type="checkbox" <?= !empty($p['enabled']) ? 'checked' : '' ?>
          <?= (!empty($p['protected']) && !empty($p['enabled'])) ? 'disabled title="' . htmlspecialchars(t('ch_plugins_protected'), ENT_QUOTES, 'UTF-8') . '"' : '' ?>
          onchange="ynmTogglePlugin('<?= $n ?>', this)">
      </div>
    </div>
  </div>
<?php endforeach; ?>
<?php if (!$plugins): ?><div class="alert alert-warning"><?= htmlspecialchars(t('plugins_unavailable')) ?></div><?php endif; ?>
</div>
