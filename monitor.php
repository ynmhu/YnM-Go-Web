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

// YnM-Go Monitor - élő bot állapot részletesen (a régi monitor oldal utódja, bot API-ból)
require __DIR__ . '/inc/site.php';
$s = bot_stats();
$channels = bot_channels($s);
site_header(t('nav_monitor'), 'monitor');
?>
<section class="hero">
  <h1><?= t('mon_hero') ?></h1>
  <p class="lead"><?= e(sprintf(t('mon_lead'), date('Y-m-d H:i:s'))) ?></p>
</section>

<section class="status-card">
  <div class="status-head"><h2><?= e(t('panel_status_card')) ?></h2><?= status_pill($s) ?></div>
  <?php if ($s): ?>
  <div class="stats">
    <div class="stat"><div class="k"><?= e(t('nick')) ?></div><div class="v"><?= e($s['nick'] ?? '-') ?></div></div>
    <div class="stat"><div class="k"><?= e(t('uptime')) ?></div><div class="v"><?= e($s['bot_uptime'] ?? '-') ?></div></div>
    <div class="stat"><div class="k"><?= e(t('mon_max_uptime')) ?></div><div class="v"><?= e($s['bot_max_uptime'] ?? '-') ?></div></div>
    <div class="stat"><div class="k"><?= e(t('channels')) ?></div><div class="v"><?= count($channels) ?></div></div>
    <div class="stat"><div class="k"><?= e(t('users')) ?></div><div class="v"><?= e($s['total_users'] ?? '-') ?></div></div>
    <div class="stat"><div class="k">CPU</div><div class="v"><?= isset($s['cpu_percent']) ? e(number_format((float)$s['cpu_percent'], 1)) . '%' : '-' ?></div></div>
    <div class="stat"><div class="k"><?= e(t('mon_memory')) ?></div><div class="v"><?= isset($s['process_memory_mb']) ? e(number_format((float)$s['process_memory_mb'], 1)) . ' MB' : '-' ?></div></div>
    <div class="stat"><div class="k"><?= e(t('mon_network')) ?></div><div class="v" style="font-size:1rem"><?= e($s['network_traffic'] ?? '-') ?></div></div>
    <div class="stat"><div class="k"><?= e(t('version')) ?></div><div class="v"><?= e($s['version'] ?? '-') ?></div></div>
    <div class="stat"><div class="k"><?= e(t('mon_go_version')) ?></div><div class="v"><?= e($s['go_version'] ?? '-') ?></div></div>
  </div>
  <?php if ($channels): ?>
  <p class="muted" style="margin:18px 0 0"><?= e(t('present_in')) ?></p>
  <div class="channels"><?php foreach ($channels as $c): ?><span class="chan"><?= e($c) ?></span><?php endforeach; ?></div>
  <?php endif; ?>
  <?php else: ?>
  <p class="muted"><?= e(t('mon_offline')) ?></p>
  <?php endif; ?>
</section>
<p style="margin-top:22px"><a class="btn btn-ghost" href="<?= e(lang_url('/monitor')) ?>"><?= e(t('panel_refresh')) ?></a><a class="btn btn-ghost" href="<?= e(lang_url('/topmedia')) ?>"><?= e(t('topmedia_stats')) ?></a></p>
<?php site_footer(); ?>
