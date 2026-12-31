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

// YnM-Go publikus főoldal (az admin panel: panel.php)
require __DIR__ . '/inc/site.php';
$s = bot_stats();
$channels = bot_channels($s);
// Bot Slave szekció: csak YnM-Go slave botok. A fő bot (YnM-Beta)
// fent a saját kártyáján látszik, az összes bot listája uptime.ynm.hu.
$uptimeBots = array_values(array_filter(uptime_bots(),
    fn($b) => stripos((string)($b['bot_type'] ?? ''), 'slave') !== false));
$uptimeOnline = count(array_filter($uptimeBots, fn($b) => !empty($b['online'])));
site_header(t('home_title'), 'home');
?>
<section class="hero">
  <h1><?= t('hero_title') ?></h1>
  <p class="lead"><?= e(t('hero_lead')) ?></p>
  <a class="btn btn-primary" href="https://irc.ynm.hu" target="_blank" rel="noopener"><?= e(t('join_irc')) ?></a>
  <a class="btn btn-ghost" href="<?= e(lang_url('/stats')) ?>"><?= e(t('stats_btn')) ?></a>
  <a class="btn btn-ghost" href="<?= e(lang_url('/topmedia')) ?>"><?= e(t('topmedia_stats')) ?></a>
  <a class="btn btn-ghost" href="#parancsok"><?= e(t('nav_commands')) ?></a>
  <a class="btn btn-ghost" href="https://uptime.ynm.hu" target="_blank" rel="noopener">🤖 <?= e(t('uptime_btn')) ?><?php if ($uptimeBots): ?> · <?= $uptimeOnline ?>/<?= count($uptimeBots) ?> <?= e(t('bots_online')) ?><?php endif; ?></a>
  <a class="btn btn-primary" href="https://demo.ynm.hu" target="_blank" rel="noopener">▶️ <?= e(t('demo_btn')) ?></a>
</section>

<section class="status-card" aria-label="<?= e(t('live_status')) ?>">
  <div class="status-head">
    <h2><?= e(t('live_status')) ?></h2>
    <?= status_pill($s) ?>
    <?php if ($s): ?><span class="muted"><?= e(t('updated')) ?>: <?= e(date('Y-m-d H:i:s')) ?></span><?php endif; ?>
  </div>
  <?php if ($s): ?>
  <div class="stats">
    <div class="stat"><div class="k"><?= e(t('nick')) ?></div><div class="v"><?= e($s['nick'] ?? '-') ?></div></div>
    <div class="stat"><div class="k"><?= e(t('uptime')) ?></div><div class="v"><?= e($s['bot_uptime'] ?? '-') ?></div></div>
    <div class="stat"><div class="k"><?= e(t('channels')) ?></div><div class="v"><?= count($channels) ?></div></div>
    <div class="stat"><div class="k"><?= e(t('users')) ?></div><div class="v"><?= e($s['total_users'] ?? '-') ?></div></div>
    <div class="stat"><div class="k"><?= e(t('cpu')) ?></div><div class="v"><?= isset($s['cpu_percent']) ? e(number_format((float)$s['cpu_percent'], 1)) . '%' : '-' ?></div></div>
    <div class="stat"><div class="k"><?= e(t('version')) ?></div><div class="v"><?= e($s['version'] ?? '-') ?></div></div>
  </div>
  <?php if ($channels): ?>
  <p class="muted" style="margin:18px 0 0"><?= e(t('present_in')) ?></p>
  <div class="channels">
    <?php foreach ($channels as $c): ?><span class="chan"><?= e($c) ?></span><?php endforeach; ?>
  </div>
  <?php endif; ?>
  <?php else: ?>
  <p class="muted"><?= sprintf(t('offline_msg'), e(lang_url('/monitor'))) ?></p>
  <?php endif; ?>
</section>


<section class="status-card uptime-card" aria-label="<?= e(t('uptime_h')) ?>">
  <div class="status-head">
    <h2>🤖 <?= e(t('uptime_h')) ?></h2>
    <?php if ($uptimeBots): ?><span class="pill pill-on"><span class="dot"></span><?= $uptimeOnline ?>/<?= count($uptimeBots) ?> <?= e(t('bots_online')) ?></span><?php endif; ?>
    <a class="btn btn-ghost" href="https://uptime.ynm.hu" target="_blank" rel="noopener"><?= e(t('uptime_open')) ?> ↗</a>
  </div>
  <p class="muted"><?= e(t('uptime_sub')) ?></p>
  <?php if ($uptimeBots): ?>
  <div class="uptime-list">
    <?php foreach (array_slice($uptimeBots, 0, 6) as $i => $b): ?>
    <div class="uptime-row">
      <span class="uptime-rank"><?= $i + 1 ?>.</span>
      <span class="dot <?= !empty($b['online']) ? 'dot-on' : 'dot-off' ?>"></span>
      <strong><?= e($b['nick']) ?></strong>
      <span class="muted"><?= e($b['bot_type'] ?? '') ?></span>
      <span class="uptime-time"><?= e(fmt_uptime_seconds($b['uptime_seconds'] ?? 0)) ?></span>
      <span class="muted uptime-server"><?= e($b['irc_server'] ?? '') ?></span>
    </div>
    <?php endforeach; ?>
  </div>
  <?php else: ?>
  <p class="muted"><?= e(t('uptime_none')) ?> <a href="https://uptime.ynm.hu" target="_blank" rel="noopener">uptime.ynm.hu</a></p>
  <?php endif; ?>
</section>

<h2 class="section"><?= e(t('what_can')) ?></h2>
<p class="section-sub"><?= e(t('what_can_sub')) ?></p>
<div class="grid">
  <div class="card"><span class="ico">🎬</span><h3><?= e(t('card_media_t')) ?></h3><p><?= e(t('card_media_d')) ?></p></div>
  <div class="card"><span class="ico">📰</span><h3><?= e(t('card_forum_t')) ?></h3><p><?= t('card_forum_d') ?></p></div>
  <div class="card"><span class="ico">🛡️</span><h3><?= e(t('card_smart_t')) ?></h3><p><?= e(t('card_smart_d')) ?></p></div>
  <div class="card"><span class="ico">🧠</span><h3><?= e(t('card_quiz_t')) ?></h3><p><?= sprintf(t('card_quiz_d'), e(lang_url('/stats')), e(lang_url('/topmedia'))) ?></p></div>
  <div class="card"><span class="ico">🤖</span><h3><?= e(t('card_ai_t')) ?></h3><p><?= e(t('card_ai_d')) ?></p></div>
  <div class="card"><span class="ico">🌉</span><h3><?= e(t('card_bridge_t')) ?></h3><p><?= e(t('card_bridge_d')) ?></p></div>
</div>

<h2 class="section" id="parancsok"><?= e(t('commands_h')) ?></h2>
<p class="section-sub"><?= t('commands_sub') ?></p>
<div class="table-wrap"><table>
  <thead><tr><th><?= e(t('cmd_col')) ?></th><th><?= e(t('what_col')) ?></th></tr></thead>
  <tbody>
    <tr><td><span class="cmd">!help</span></td><td><?= t('cmd_help') ?></td></tr>
    <tr><td><span class="cmd">!info &lt;<?= htmlspecialchars(t('cmd_arg_title'), ENT_QUOTES, 'UTF-8') ?>&gt;</span></td><td><?= t('cmd_info') ?></td></tr>
    <tr><td><span class="cmd">!film</span></td><td><?= t('cmd_film') ?></td></tr>
    <tr><td><span class="cmd">!kell &lt;<?= htmlspecialchars(t('cmd_arg_title'), ENT_QUOTES, 'UTF-8') ?>&gt; &lt;<?= htmlspecialchars(t('cmd_arg_year'), ENT_QUOTES, 'UTF-8') ?>&gt;</span></td><td><?= t('cmd_kell') ?></td></tr>
    <tr><td><span class="cmd">!hirek &lt;<?= htmlspecialchars(t('cmd_arg_topic'), ENT_QUOTES, 'UTF-8') ?>&gt;</span></td><td><?= t('cmd_hirek') ?></td></tr>
    <tr><td><span class="cmd">!seen &lt;nick&gt;</span></td><td><?= t('cmd_seen') ?></td></tr>
    <tr><td><span class="cmd">!xp</span> / <span class="cmd">!xptop</span></td><td><?= t('cmd_xp') ?></td></tr>
    <tr><td><span class="cmd">!nevnap</span></td><td><?= t('cmd_nevnap') ?></td></tr>
    <tr><td><span class="cmd">!ping</span> / <span class="cmd">!uptime</span></td><td><?= t('cmd_ping') ?></td></tr>
  </tbody>
</table></div>

<h2 class="section"><?= e(t('community_h')) ?></h2>
<p class="section-sub"><?= e(t('community_sub')) ?></p>
<div class="grid">
  <div class="card"><h3><a href="https://irc.ynm.hu" target="_blank" rel="noopener">IRC</a></h3><p><?= e(t('comm_irc_d')) ?></p></div>
  <div class="card"><h3><a href="https://forum.ynm.hu" target="_blank" rel="noopener"><?= e(t('nav_forum')) ?></a></h3><p><?= e(t('comm_forum_d')) ?></p></div>
  <div class="card"><h3><a href="https://git.ynm.hu" target="_blank" rel="noopener">Git</a></h3><p><?= e(t('comm_git_d')) ?></p></div>
  <div class="card"><h3><a href="<?= e(lang_url('/stats')) ?>"><?= e(t('nav_stats')) ?></a></h3><p><?= e(t('comm_stats_d')) ?></p></div>
  <div class="card"><h3><a href="<?= e(lang_url('/panel.php')) ?>"><?= e(t('admin_panel')) ?></a></h3><p><?= e(t('comm_panel_d')) ?></p></div>
  <div class="card"><h3><a href="https://uptime.ynm.hu" target="_blank" rel="noopener">⏱️ <?= e(t('nav_uptime')) ?></a></h3><p><?= e(t('comm_uptime_d')) ?></p></div>
  <div class="card"><h3><a href="https://demo.ynm.hu" target="_blank" rel="noopener">▶️ <?= e(t('nav_demo')) ?></a></h3><p><?= e(t('comm_demo_d')) ?></p></div>
</div>
<?php require __DIR__ . '/inc/webhelp-bubble.php'; site_footer(); ?>
