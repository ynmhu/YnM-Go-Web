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

// inc/ynmbotcontrol.php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/lang.php';

// Védelem: csak owner lássa
if (($_SESSION['role'] ?? '') !== 'owner') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo t('bc2_access_denied');
    exit;
}

$username = $_SESSION['username'] ?? t('bc2_unknown_user');
?>
<!doctype html>
<div class="ynm-win-panel">
  <div class="ynm-win-titlebar">
    <div class="title">YnM <?= htmlspecialchars(t('bot_control'), ENT_QUOTES, 'UTF-8') ?></div>
    <div class="meta"><?= htmlspecialchars(t('bc_signed_in'), ENT_QUOTES, 'UTF-8') ?> <?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?> <?= htmlspecialchars(t('bc2_owner_suffix'), ENT_QUOTES, 'UTF-8') ?></div>
  </div>

  <div class="ynm-win-body">
    <div class="ynm-grid">
      <button type="button" class="ynm-btn" data-bot-action="bot_status">
        <div class="ico ico-status">i</div>
        <div class="txt">
          <div class="h"><?= htmlspecialchars(t('bc_status'), ENT_QUOTES, 'UTF-8') ?></div>
          <div class="d"><?= htmlspecialchars(t('bc_status_d'), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
      </button>

      <button type="button" class="ynm-btn" data-bot-action="bot_reload">
        <div class="ico ico-reload">R</div>
        <div class="txt">
          <div class="h"><?= htmlspecialchars(t('bc_reload'), ENT_QUOTES, 'UTF-8') ?></div>
          <div class="d"><?= htmlspecialchars(t('bc_reload_d'), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
      </button>

      <button type="button" class="ynm-btn" data-bot-action="bot_reconnect">
        <div class="ico ico-reconn">C</div>
        <div class="txt">
          <div class="h"><?= htmlspecialchars(t('bc_reconnect'), ENT_QUOTES, 'UTF-8') ?></div>
          <div class="d"><?= htmlspecialchars(t('bc_reconnect_d'), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
      </button>

      <button type="button" class="ynm-btn" data-bot-action="bot_start">
        <div class="ico ico-start">▶</div>
        <div class="txt">
          <div class="h"><?= htmlspecialchars(t('bc_start'), ENT_QUOTES, 'UTF-8') ?></div>
          <div class="d"><?= htmlspecialchars(t('bc_start_d'), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
      </button>

      <button type="button" class="ynm-btn" data-bot-action="bot_restart">
        <div class="ico ico-restart">!</div>
        <div class="txt">
          <div class="h"><?= htmlspecialchars(t('bc_restart'), ENT_QUOTES, 'UTF-8') ?></div>
          <div class="d"><?= htmlspecialchars(t('bc_restart_d'), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
      </button>
    </div>

    <div class="ynm-status">
      <div class="left">
        <div class="label"><?= htmlspecialchars(t('bc_action'), ENT_QUOTES, 'UTF-8') ?></div>
        <div id="botStatus" class="value"><?= htmlspecialchars(t('bc_ready'), ENT_QUOTES, 'UTF-8') ?></div>
      </div>

      <div class="right">
        <span class="ynm-pill ok" id="bot-status">—</span>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/ynmmainbot.php'; ?>
<?php include __DIR__ . '/ynmtelegram.php'; ?>
