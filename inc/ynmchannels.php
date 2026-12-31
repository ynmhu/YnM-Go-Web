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

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/pluginmeta.php';

function hasRoleLocal($requiredRole) {
    // Ellenőrizd, hogy be van-e jelentkezve
    if (!isset($_SESSION['username']) || $_SESSION['username'] === 'Guest') {
        return false;
    }
    
    // Az aktuális user role-ja
    $userRole = $_SESSION['role'] ?? 'user';
    
    // Role hierarchy
    $roleHierarchy = [
        'user' => 0,
        'vip' => 1,
        'mod' => 2,
        'admin' => 3,
        'owner' => 4
    ];
    
    // Ellenőrzés
    $requiredLevel = $roleHierarchy[$requiredRole] ?? 0;
    $userLevel = $roleHierarchy[$userRole] ?? 0;
    
    return $userLevel >= $requiredLevel;
}
if (!isset($_SESSION['username']) || $_SESSION['username'] === 'Guest') {
    exit;
}
?>
<div class="dashboard-section" id="channels-section">
    <h3>🔗 <?= htmlspecialchars(t('chan_list_title'), ENT_QUOTES, 'UTF-8') ?></h3>
    <span><?= htmlspecialchars(t('chan_total'), ENT_QUOTES, 'UTF-8') ?> <span id="activeChannelCount">0</span></span>
    <button id="refreshChannelsBtn" class="btn btn-secondary"><?= htmlspecialchars(t('c_refresh'), ENT_QUOTES, 'UTF-8') ?></button>
<div class="channels-table-wrap">
<table id="channelsTable" class="channels-table">
  <thead>
    <tr>
      <th>ID</th>
      <th><?= htmlspecialchars(t('c_name'), ENT_QUOTES, 'UTF-8') ?></th>
      <th><?= htmlspecialchars(t('level_owner'), ENT_QUOTES, 'UTF-8') ?></th>
      <th><?= htmlspecialchars(t('chan_hostmask'), ENT_QUOTES, 'UTF-8') ?></th>
      <th><?= htmlspecialchars(t('chan_auto_modes'), ENT_QUOTES, 'UTF-8') ?></th>
      <th><?= htmlspecialchars(t('chan_created_at'), ENT_QUOTES, 'UTF-8') ?></th>
      <th><?= htmlspecialchars(t('chan_actions'), ENT_QUOTES, 'UTF-8') ?></th>
    </tr>
  </thead>
  <tbody id="channelsTableBody"></tbody>
</table>
</div>
</div>
<?php if (hasRoleLocal('admin')): ?>
  <button id="showAddChannelBtn" class="btn btn-info">➕ <?= htmlspecialchars(t('chan_add'), ENT_QUOTES, 'UTF-8') ?></button>
<?php endif; ?>

<!-- Modal (can be <div class="modal" ...> as usual) -->
<?php if (hasRoleLocal('admin')): ?>
<div id="addChannelModal" class="modal">
  <div class="modal-content">
    <span class="close" title="<?= htmlspecialchars(t('close'), ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars(t('close'), ENT_QUOTES, 'UTF-8') ?>" onclick="closeModal('addChannelModal')">&times;</span>
    <h3><?= htmlspecialchars(t('chan_add_title'), ENT_QUOTES, 'UTF-8') ?></h3>
    <form id="addChannelForm">
      <label><?= htmlspecialchars(t('c_name'), ENT_QUOTES, 'UTF-8') ?>: <input type="text" name="name" id="newChannelName" required></label>
      <label><?= htmlspecialchars(t('level_owner'), ENT_QUOTES, 'UTF-8') ?>: <input type="text" name="owner" id="newChannelOwner"></label>
      <label><?= htmlspecialchars(t('chan_hostmask'), ENT_QUOTES, 'UTF-8') ?>: <input type="text" name="owner_hostmask" id="newChannelHostmask"></label>
      <label><input type="checkbox" id="newAutoOp"> AutoOp</label>
      <label><input type="checkbox" id="newAutoVoice"> AutoVoice</label>
      <label><input type="checkbox" id="newAutoHalfOp"> AutoHalfOp</label>
      <button type="submit" class="btn btn-success"><?= htmlspecialchars(t('chan_add_submit'), ENT_QUOTES, 'UTF-8') ?></button>
    </form>
  </div>
</div>
<?php endif; ?>

<!-- Szobánkénti pluginaktiválás (Edit) - csak admin/owner -->
<?php if (hasRoleLocal('admin')): ?>
<?php
// Plugin parancsok + leírás a modal listához: elsődlegesen parancs chip-ek
// (!seen, !xp), belső név csak kicsiben (Márkus, 2026-12-30).
$chPluginMeta = [];
$chPluginsRes = callBotAPI('GET', '/plugins');
foreach (($chPluginsRes['plugins'] ?? []) as $cp) {
    $chPluginMeta[strtolower((string)$cp['name'])] = [
        'commands' => array_values($cp['commands'] ?? []),
        'desc' => ynm_plugin_desc((string)$cp['name']),
    ];
}
?>
<?= ynm_plugin_meta_css() ?>
<script>window.YNM_PLUGIN_META = <?= json_encode($chPluginMeta, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
window.YNM_PLUGIN_NO_COMMANDS = <?= json_encode(t('plugins_no_commands'), JSON_UNESCAPED_UNICODE) ?>;</script>
<div id="channelPluginsModal" class="modal fade" tabindex="-1" aria-labelledby="channelPluginsTitle" aria-hidden="true"
     data-i18n-edit="<?= htmlspecialchars(t('ch_plugins_edit'), ENT_QUOTES, 'UTF-8') ?>"
     data-i18n-title="<?= htmlspecialchars(t('ch_plugins_title'), ENT_QUOTES, 'UTF-8') ?>"
     data-i18n-loading="<?= htmlspecialchars(t('ch_plugins_loading'), ENT_QUOTES, 'UTF-8') ?>"
     data-i18n-saved="<?= htmlspecialchars(t('ch_plugins_saved'), ENT_QUOTES, 'UTF-8') ?>"
     data-i18n-save-error="<?= htmlspecialchars(t('ch_plugins_save_error'), ENT_QUOTES, 'UTF-8') ?>"
     data-i18n-load-error="<?= htmlspecialchars(t('ch_plugins_load_error'), ENT_QUOTES, 'UTF-8') ?>"
     data-i18n-on="<?= htmlspecialchars(t('plugins_on'), ENT_QUOTES, 'UTF-8') ?>"
     data-i18n-off="<?= htmlspecialchars(t('plugins_off'), ENT_QUOTES, 'UTF-8') ?>"
     data-i18n-global-off="<?= htmlspecialchars(t('ch_plugins_global_off'), ENT_QUOTES, 'UTF-8') ?>"
     data-i18n-global-off-hint="<?= htmlspecialchars(t('ch_plugins_global_off_hint'), ENT_QUOTES, 'UTF-8') ?>"
     data-i18n-protected="<?= htmlspecialchars(t('ch_plugins_protected'), ENT_QUOTES, 'UTF-8') ?>"
     data-i18n-no-results="<?= htmlspecialchars(t('ch_plugins_no_results'), ENT_QUOTES, 'UTF-8') ?>"
     data-i18n-empty="<?= htmlspecialchars(t('ch_plugins_empty'), ENT_QUOTES, 'UTF-8') ?>">
  <div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
    <div class="modal-content">
      <div class="modal-header">
        <h3 class="modal-title fs-5" id="channelPluginsTitle">🔌 <?= htmlspecialchars(t('ch_plugins_title'), ENT_QUOTES, 'UTF-8') ?></h3>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= htmlspecialchars(t('ch_plugins_close'), ENT_QUOTES, 'UTF-8') ?>"></button>
      </div>
      <div class="modal-body">
        <p class="text-muted small mb-2"><?= htmlspecialchars(t('ch_plugins_intro'), ENT_QUOTES, 'UTF-8') ?></p>
        <input type="search" id="channelPluginsSearch" class="form-control mb-2"
               placeholder="<?= htmlspecialchars(t('ch_plugins_search'), ENT_QUOTES, 'UTF-8') ?>"
               aria-label="<?= htmlspecialchars(t('ch_plugins_search'), ENT_QUOTES, 'UTF-8') ?>" autocomplete="off">
        <div class="card p-3 mb-3" id="channelHostmaskBox">
          <label class="form-label fw-bold" for="channelHostmaskInput">🎭 <?= htmlspecialchars(t('chan_hostmask'), ENT_QUOTES, 'UTF-8') ?></label>
          <textarea id="channelHostmaskInput" class="form-control" rows="3" autocomplete="off" spellcheck="false"></textarea>
          <div class="mt-2 d-flex align-items-center gap-2">
            <button type="button" id="channelHostmaskSave" class="btn btn-primary btn-sm">💾 <?= htmlspecialchars(t('c_save'), ENT_QUOTES, 'UTF-8') ?></button>
            <span id="channelHostmaskMsg" class="small" aria-live="polite"></span>
          </div>
        </div>
                <div class="card p-3 mb-3" id="tamaConfigBox">
          <strong>🐣 Tamagotchi (owner/admin)</strong>
          <div class="row g-2 mt-1">
            <div class="col-sm-6"><input id="tamaName" class="form-control" maxlength="40" placeholder="Name"></div>
            <div class="col-sm-4"><select id="tamaSpecies" class="form-select">
              <option value="robot">🤖 Robot</option><option value="cat">🐱 Cat</option>
              <option value="dragon">🐲 Dragon</option><option value="imp">🧙 YnM imp</option>
            </select></div>
            <div class="col-sm-2"><button type="button" id="tamaSave" class="btn btn-primary w-100">Save</button></div>
          </div><div class="mt-2 d-flex gap-2"><button type="button" id="tamaReset" class="btn btn-warning btn-sm">↻ New (after 1 year / creator / owner)</button><button type="button" id="tamaDelete" class="btn btn-danger btn-sm">🗑 Delete</button></div>
          <div id="tamaMsg" class="small mt-2"></div>
        </div>
        <div id="channelPluginsMsg" aria-live="polite"></div>
        <div id="channelPluginsList" class="ynm-ch-plugins-list"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= htmlspecialchars(t('ch_plugins_close'), ENT_QUOTES, 'UTF-8') ?></button>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>
