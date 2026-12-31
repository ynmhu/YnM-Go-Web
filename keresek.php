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

// YnM-Go film kérések lista - csak olvasás, PIN a függő kéréseknél (!ok PIN jóváhagyáshoz)
require __DIR__ . "/inc/site.php";

$pending = [];
$done = [];
$total = 0;
$perPage = 20;
$page = max(1, (int)($_GET["oldal"] ?? 1));
$doneTotal = 0;
$pages = 1;
$error = null;
try {
    $pdo = new PDO("sqlite:/home/ynm/YnM-Go/data/movies.db", null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec("PRAGMA query_only = ON");
    $total = (int)$pdo->query("SELECT COUNT(*) FROM movies")->fetchColumn();
    $pending = $pdo->query("SELECT title, year, requested_by, upload_date, pin FROM movies WHERE status != 'Igen' ORDER BY id DESC")->fetchAll();
    $doneTotal = (int)$pdo->query("SELECT COUNT(*) FROM movies WHERE status = 'Igen'")->fetchColumn();
    $pages = max(1, (int)ceil($doneTotal / $perPage));
    $page = min($page, $pages);
    $offset = ($page - 1) * $perPage;
    $stmt = $pdo->prepare("SELECT title, year, requested_by, upload_date, completed_date FROM movies WHERE status = 'Igen' ORDER BY id DESC LIMIT :lim OFFSET :off");
    $stmt->bindValue(":lim", $perPage, PDO::PARAM_INT);
    $stmt->bindValue(":off", $offset, PDO::PARAM_INT);
    $stmt->execute();
    $done = $stmt->fetchAll();
} catch (Throwable $ex) {
    $error = t('req_error');
}

function fmt_date($d): string {
    if (!$d) return "-";
    $t = strtotime((string)$d);
    return $t ? date("Y-m-d H:i", $t) : (string)$d;
}
function fmt_year($y): string { return ((int)$y > 0) ? (string)(int)$y : "-"; }

site_header(t('nav_requests'), "keresek");
?>
<section class="hero">
  <h1><?= t('req_hero') ?></h1>
  <p class="lead"><?= sprintf(t('req_lead'), $total, count($pending)) ?></p>
</section>

<?php if ($error): ?>
<div class="card"><p><?= e($error) ?></p></div>
<?php else: ?>

<h2><?= e(t('req_pending_h')) ?></h2>
<?php if (!$pending): ?>
<div class="card"><p><?= t('req_none_pending') ?></p></div>
<?php else: ?>
<div class="table-wrap"><table>
  <thead><tr><th><?= e(t('req_col_title')) ?></th><th><?= e(t('req_col_year')) ?></th><th><?= e(t('req_col_by')) ?></th><th><?= e(t('req_col_date')) ?></th><th>PIN</th><th><?= e(t('req_col_status')) ?></th></tr></thead>
  <tbody>
  <?php foreach ($pending as $m): ?>
    <tr>
      <td><?= e($m["title"]) ?></td>
      <td><?= e(fmt_year($m["year"])) ?></td>
      <td><?= e($m["requested_by"]) ?></td>
      <td><?= e(fmt_date($m["upload_date"])) ?></td>
      <td><code><?= e($m["pin"]) ?></code></td>
      <td><span class="pill pill-off"><?= e(t('req_pending')) ?></span></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>

<h2><?= e(t('req_done_h')) ?></h2>
<?php if (!$done): ?>
<div class="card"><p><?= e(t('req_none_done')) ?></p></div>
<?php else: ?>
<div class="table-wrap"><table>
  <thead><tr><th><?= e(t('req_col_title')) ?></th><th><?= e(t('req_col_year')) ?></th><th><?= e(t('req_col_by')) ?></th><th><?= e(t('req_col_date')) ?></th><th><?= e(t('req_col_done')) ?></th></tr></thead>
  <tbody>
  <?php foreach ($done as $m): ?>
    <tr>
      <td><?= e($m["title"]) ?></td>
      <td><?= e(fmt_year($m["year"])) ?></td>
      <td><?= e($m["requested_by"]) ?></td>
      <td><?= e(fmt_date($m["upload_date"])) ?></td>
      <td><span class="pill pill-on">✓</span> <?= e(fmt_date($m["completed_date"])) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<nav class="pager" style="display:flex;gap:.75rem;align-items:center;justify-content:center;margin:1rem 0;flex-wrap:wrap">
  <?php if ($page > 1): ?><a class="btn" href="<?= e(lang_url('/keresek?oldal=' . ($page - 1))) ?>"><?= e(t('req_prev')) ?></a><?php endif; ?>
  <span><?= e(sprintf(t('req_pager'), $page, $pages, $doneTotal)) ?></span>
  <?php if ($page < $pages): ?><a class="btn" href="<?= e(lang_url('/keresek?oldal=' . ($page + 1))) ?>"><?= e(t('req_next')) ?></a><?php endif; ?>
</nav>
<?php endif; ?>

<?php endif; ?>
<?php site_footer(); ?>
