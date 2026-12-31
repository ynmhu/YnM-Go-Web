<?php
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


// Panel Rendszer oldal (Márkus, 2026-12-31): futurisztikus cián HUD
// irányítópult valós gépadatokkal, középen YnM logó/glóbusz.
// Márkus (2026-12-31): belépés előtt is ez a panel nyitóoldala
// (?page=ynm), bent Rendszer menüpontként is megmarad. Vendégnek az
// API szűrt adatot ad (nincs gépnév, lemezútvonal, interfésznév).
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/asset.php';
$role = strtolower((string)($_SESSION['role'] ?? ''));
$isSysAdmin = in_array($role, ['admin', 'owner'], true)
    && !empty($_SESSION['username']) && $_SESSION['username'] !== 'Guest';
?>
<div class="ynm-sys" id="ynmSystem" data-refresh-ms="<?= $isSysAdmin ? 2000 : 5000 ?>">
  <div class="ynm-sys-head">
    <h3>🛰️ <?= htmlspecialchars(t('sys_title'), ENT_QUOTES, 'UTF-8') ?></h3>
    <span class="ynm-sys-live" id="sysLive" hidden><span class="ynm-sys-dot"></span><?= htmlspecialchars(t('sys_live'), ENT_QUOTES, 'UTF-8') ?>
      · <span id="sysHost">—</span> · <span id="sysClock">—</span></span>
    <button type="button" class="btn btn-sm btn-outline-info" id="sysRefresh">↻ <?= htmlspecialchars(t('sys_refresh'), ENT_QUOTES, 'UTF-8') ?></button>
  </div>
  <div id="sysError" class="alert alert-danger d-none"></div>

  <div class="ynm-sys-grid">
    <div class="ynm-sys-col ynm-sys-col-left">
      <section class="ynm-sys-card ynm-sys-gauge-card">
        <h6><?= htmlspecialchars(t('sys_cpu'), ENT_QUOTES, 'UTF-8') ?></h6>
        <div class="ynm-sys-gauge" id="sysCpuGauge"><span id="sysCpuVal">—</span></div>
        <div class="ynm-sys-sub" id="sysCpuSub">—</div>
        <canvas id="sysCpuChart" height="56"></canvas>
      </section>
      <section class="ynm-sys-card ynm-sys-gauge-card">
        <h6><?= htmlspecialchars(t('sys_ram'), ENT_QUOTES, 'UTF-8') ?></h6>
        <div class="ynm-sys-gauge" id="sysRamGauge"><span id="sysRamVal">—</span></div>
        <div class="ynm-sys-sub" id="sysRamSub">—</div>
        <div class="ynm-sys-sub" id="sysSwapSub">—</div>
        <canvas id="sysRamChart" height="56"></canvas>
      </section>
    </div>

    <section class="ynm-sys-card ynm-sys-center">
      <div class="ynm-sys-globe" aria-hidden="true">
        <span class="ynm-sys-ring r1"></span><span class="ynm-sys-ring r2"></span><span class="ynm-sys-ring r3"></span>
        <span class="ynm-sys-sweep"></span>
        <picture><source type="image/avif" srcset="<?= htmlspecialchars(ynm_asset_url('dist/img/ynm-go-logo-192.avif'), ENT_QUOTES, 'UTF-8') ?> 192w,<?= htmlspecialchars(ynm_asset_url('dist/img/ynm-go-logo-256.avif'), ENT_QUOTES, 'UTF-8') ?> 256w" sizes="104px"><source type="image/webp" srcset="<?= htmlspecialchars(ynm_asset_url('dist/img/ynm-go-logo-192.webp'), ENT_QUOTES, 'UTF-8') ?> 192w,<?= htmlspecialchars(ynm_asset_url('dist/img/ynm-go-logo-256.webp'), ENT_QUOTES, 'UTF-8') ?> 256w" sizes="104px"><img src="<?= htmlspecialchars(ynm_asset_url('dist/img/ynm-go-logo-192.png'), ENT_QUOTES, 'UTF-8') ?>" srcset="<?= htmlspecialchars(ynm_asset_url('dist/img/ynm-go-logo-192.png'), ENT_QUOTES, 'UTF-8') ?> 192w,<?= htmlspecialchars(ynm_asset_url('dist/img/ynm-go-logo-256.png'), ENT_QUOTES, 'UTF-8') ?> 256w" sizes="104px" alt="YnM-Go" width="104" height="104" decoding="async"></picture>
      </div>
      <div class="ynm-sys-center-name">YnM-Go</div>
      <div class="ynm-sys-sub" id="sysBotSub">—</div>
      <div class="ynm-sys-minirow">
        <div><b id="sysBotUptime">—</b><small>🤖 <?= htmlspecialchars(t('sys_bot_uptime'), ENT_QUOTES, 'UTF-8') ?></small></div>
        <div><b id="sysBotMaxUptime">—</b><small>🏆 <?= htmlspecialchars(t('sys_max_uptime'), ENT_QUOTES, 'UTF-8') ?></small></div>
        <div><b id="sysBotMaxConnect">—</b><small>🔌 <?= htmlspecialchars(t('sys_max_connect'), ENT_QUOTES, 'UTF-8') ?></small></div>
      </div>
      <div class="ynm-sys-minirow">
        <div><b id="sysUptime">—</b><small>🖥️ <?= htmlspecialchars(t('sys_server_uptime'), ENT_QUOTES, 'UTF-8') ?></small></div>
        <div><b id="sysLoad">—</b><small><?= htmlspecialchars(t('sys_load'), ENT_QUOTES, 'UTF-8') ?></small></div>
        <div><b id="sysProcs">—</b><small><?= htmlspecialchars(t('sys_processes'), ENT_QUOTES, 'UTF-8') ?></small></div>
      </div>
      <div class="ynm-sys-botnet-inline">
        <div class="ynm-sys-botnet-title">🤖🌐 <?= htmlspecialchars(t('sys_bot_net'), ENT_QUOTES, 'UTF-8') ?></div>
        <div class="ynm-sys-botnet-row">
          <div><span class="ynm-sys-botnet-dir">⬇</span><b id="sysBotRx">—</b><small><?= htmlspecialchars(t('sys_download'), ENT_QUOTES, 'UTF-8') ?> · <span id="sysBotRxTotal">—</span> <?= htmlspecialchars(t('sys_bot_net_since'), ENT_QUOTES, 'UTF-8') ?></small></div>
          <div><span class="ynm-sys-botnet-dir">⬆</span><b id="sysBotTx">—</b><small><?= htmlspecialchars(t('sys_upload'), ENT_QUOTES, 'UTF-8') ?> · <span id="sysBotTxTotal">—</span> <?= htmlspecialchars(t('sys_bot_net_since'), ENT_QUOTES, 'UTF-8') ?></small></div>
        </div>
        <div class="ynm-sys-sub" id="sysBotLocal">—</div>
      </div>
    </section>

    <div class="ynm-sys-col ynm-sys-col-right">
      <section class="ynm-sys-card">
        <h6>📡 <?= htmlspecialchars(t('sys_ping'), ENT_QUOTES, 'UTF-8') ?></h6>
        <div class="ynm-sys-ping"><span id="sysPingVal">—</span></div>
        <div id="sysPingHosts" class="ynm-sys-sub">—</div>
        <canvas id="sysPingChart" height="56"></canvas>
      </section>
      <section class="ynm-sys-card ynm-sys-wide">
        <h6>🌐 <?= htmlspecialchars(t('sys_net'), ENT_QUOTES, 'UTF-8') ?></h6>
        <div class="ynm-sys-netrow">
          <div>⬇ <b id="sysRx">—</b><small><?= htmlspecialchars(t('sys_download'), ENT_QUOTES, 'UTF-8') ?> · <span id="sysRxTotal">—</span> <?= htmlspecialchars(t('sys_total'), ENT_QUOTES, 'UTF-8') ?></small></div>
          <div>⬆ <b id="sysTx">—</b><small><?= htmlspecialchars(t('sys_upload'), ENT_QUOTES, 'UTF-8') ?> · <span id="sysTxTotal">—</span> <?= htmlspecialchars(t('sys_total'), ENT_QUOTES, 'UTF-8') ?></small></div>
        </div>
        <canvas id="sysNetChart" height="90"></canvas>
        <div class="ynm-sys-sub" id="sysIfaces">—</div>
      </section>
      <section class="ynm-sys-card">
        <h6>💾 <?= htmlspecialchars(t('sys_disk'), ENT_QUOTES, 'UTF-8') ?></h6>
        <div id="sysDisks">—</div>
      </section>
    </div>
  </div>
</div>
