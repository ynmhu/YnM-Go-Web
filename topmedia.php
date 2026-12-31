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

// YnM-Go TopMedia - publikus aktivitási statisztika (csak olvasás)
// A régi oldal (botregi/oldalak/topmedia.php) lekérdezései, javított DB útvonallal.
require __DIR__ . '/inc/site.php';

$dbPath = '/home/ynm/YnM-Go/data/user_stats.db';
$allStats = $topUsers = $monthlyStats = [];
$dbError = null;
try {
    $pdo = new PDO('sqlite:file:' . $dbPath . '?mode=ro', null, null, [
        PDO::ATTR_TIMEOUT => 5,
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $allStats = $pdo->query("
        SELECT LOWER(username) AS username_lower, MAX(username) AS original_username,
               MAX(activity_date || ' ' || login_time) AS last_login,
               COUNT(DISTINCT activity_date) AS total_days, SUM(counter) AS total_logins,
               MAX(CASE WHEN status = 'online' THEN activity_date || ' ' || login_time END) AS last_online,
               MAX(CASE WHEN status = 'offline' THEN activity_date || ' ' || login_time END) AS last_offline
        FROM user_activity GROUP BY username_lower ORDER BY total_logins DESC
    ")->fetchAll();
    $topUsers = $pdo->query("
        SELECT MAX(username) AS original_username, SUM(counter) AS total_logins
        FROM user_activity GROUP BY LOWER(username) ORDER BY total_logins DESC LIMIT 10
    ")->fetchAll();
    foreach ($pdo->query("
        SELECT strftime('%Y-%m', activity_date) AS month, status, SUM(counter) AS count
        FROM user_activity GROUP BY month, status ORDER BY month ASC
    ")->fetchAll() as $row) {
        $monthlyStats[$row['month']][$row['status']] = (int)$row['count'];
    }
} catch (Throwable $ex) {
    $dbError = t('top_db_error');
}
$maxTop = $topUsers ? max(1, (int)$topUsers[0]['total_logins']) : 1;
$months = array_slice($monthlyStats, -12, 12, true);
$maxMonth = 1;
foreach ($months as $m) $maxMonth = max($maxMonth, (int)($m['online'] ?? 0) + (int)($m['offline'] ?? 0));

site_header(t('nav_topmedia'), 'topmedia');
?>
<section class="hero">
  <h1>Top<span class="grad">Media</span></h1>
  <p class="lead"><?= e(sprintf(t('top_lead'), date('Y-m-d H:i:s'))) ?></p>
</section>

<?php if ($dbError): ?>
  <div class="card"><h3><?= e(t('top_unavailable')) ?></h3><p><?= e($dbError) ?> <?= e(t('top_try_later')) ?></p></div>
<?php else: ?>
<h2 class="section"><?= e(t('top10_h')) ?></h2>
<p class="section-sub"><?= e(t('top10_sub')) ?></p>
<div class="card">
  <?php foreach ($topUsers as $u): ?>
  <div class="bar-row">
    <span><?= e($u['original_username']) ?></span>
    <span class="bar-track"><span class="bar-fill" style="display:block;width:<?= max(2, round(100 * (int)$u['total_logins'] / $maxTop)) ?>%"></span></span>
    <span class="muted"><?= e(number_format((int)$u['total_logins'], 0, ',', ' ')) ?></span>
  </div>
  <?php endforeach; ?>
  <?php if (!$topUsers): ?><p class="muted"><?= e(t('top_no_data')) ?></p><?php endif; ?>
</div>

<h2 class="section"><?= e(t('top_monthly_h')) ?></h2>
<p class="section-sub"><?= e(t('top_monthly_sub')) ?></p>
<div class="card">
  <?php foreach ($months as $month => $m): $total = (int)($m['online'] ?? 0) + (int)($m['offline'] ?? 0); ?>
  <div class="bar-row">
    <span><?= e($month) ?></span>
    <span class="bar-track"><span class="bar-fill" style="display:block;width:<?= max(2, round(100 * $total / $maxMonth)) ?>%"></span></span>
    <span class="muted"><?= e(number_format($total, 0, ',', ' ')) ?></span>
  </div>
  <?php endforeach; ?>
  <?php if (!$months): ?><p class="muted"><?= e(t('top_no_data')) ?></p><?php endif; ?>
</div>

<h2 class="section"><?= e(t('top_all_h')) ?></h2>
<p class="section-sub"><?= e(sprintf(t('top_all_sub'), count($allStats))) ?></p>
<div class="table-wrap"><table>
  <thead><tr><th>#</th><th><?= e(t('top_col_user')) ?></th><th><?= e(t('top_col_last_activity')) ?></th><th><?= e(t('top_col_last_online')) ?></th><th><?= e(t('top_col_last_offline')) ?></th><th><?= e(t('top_col_active_days')) ?></th><th><?= e(t('top_col_total')) ?></th></tr></thead>
  <tbody>
  <?php foreach ($allStats as $i => $a): ?>
    <tr>
      <td class="muted"><?= $i + 1 ?></td>
      <td><strong><?= e($a['original_username']) ?></strong></td>
      <td><?= e($a['last_login'] ?? '-') ?></td>
      <td><?= e($a['last_online'] ?? '-') ?></td>
      <td><?= e($a['last_offline'] ?? '-') ?></td>
      <td><?= e($a['total_days']) ?></td>
      <td><?= e(number_format((int)$a['total_logins'], 0, ',', ' ')) ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$allStats): ?><tr><td colspan="7" class="muted"><?= e(t('top_no_data')) ?></td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php endif; ?>
<?php site_footer(); ?>
