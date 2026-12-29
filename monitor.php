<?php
// YnM-Go Monitor - élő bot állapot részletesen (a régi monitor oldal utódja, bot API-ból)
require __DIR__ . '/inc/site.php';
$s = bot_stats();
$channels = bot_channels($s);
site_header('Monitor', 'monitor');
?>
<section class="hero">
  <h1>Bot <span class="grad">monitor</span></h1>
  <p class="lead">Az YnM-Go élő állapota, közvetlenül a bot API-jából. Frissítve: <?= e(date('Y-m-d H:i:s')) ?> - az oldal újratöltésével frissül.</p>
</section>

<section class="status-card">
  <div class="status-head"><h2>Állapot</h2><?= status_pill($s) ?></div>
  <?php if ($s): ?>
  <div class="stats">
    <div class="stat"><div class="k">Nick</div><div class="v"><?= e($s['nick'] ?? '-') ?></div></div>
    <div class="stat"><div class="k">Uptime</div><div class="v"><?= e($s['bot_uptime'] ?? '-') ?></div></div>
    <div class="stat"><div class="k">Leghosszabb uptime</div><div class="v"><?= e($s['bot_max_uptime'] ?? '-') ?></div></div>
    <div class="stat"><div class="k">Csatornák</div><div class="v"><?= count($channels) ?></div></div>
    <div class="stat"><div class="k">Felhasználók</div><div class="v"><?= e($s['total_users'] ?? '-') ?></div></div>
    <div class="stat"><div class="k">CPU</div><div class="v"><?= isset($s['cpu_percent']) ? e(number_format((float)$s['cpu_percent'], 1)) . '%' : '-' ?></div></div>
    <div class="stat"><div class="k">Memória</div><div class="v"><?= isset($s['process_memory_mb']) ? e(number_format((float)$s['process_memory_mb'], 1)) . ' MB' : '-' ?></div></div>
    <div class="stat"><div class="k">Hálózati forgalom</div><div class="v" style="font-size:1rem"><?= e($s['network_traffic'] ?? '-') ?></div></div>
    <div class="stat"><div class="k">Verzió</div><div class="v"><?= e($s['version'] ?? '-') ?></div></div>
    <div class="stat"><div class="k">Go verzió</div><div class="v"><?= e($s['go_version'] ?? '-') ?></div></div>
  </div>
  <?php if ($channels): ?>
  <p class="muted" style="margin:18px 0 0">Jelen van ezekben a szobákban:</p>
  <div class="channels"><?php foreach ($channels as $c): ?><span class="chan"><?= e($c) ?></span><?php endforeach; ?></div>
  <?php endif; ?>
  <?php else: ?>
  <p class="muted">A bot állapota jelenleg nem érhető el (offline vagy újraindulás alatt). Próbáld újra kicsit később.</p>
  <?php endif; ?>
</section>
<p style="margin-top:22px"><a class="btn btn-ghost" href="/monitor">Frissítés</a><a class="btn btn-ghost" href="/topmedia">TopMedia statisztika</a></p>
<?php site_footer(); ?>
