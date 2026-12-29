<?php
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
    $dbError = 'A statisztika adatbázisa jelenleg nem érhető el.';
}
$maxTop = $topUsers ? max(1, (int)$topUsers[0]['total_logins']) : 1;
$months = array_slice($monthlyStats, -12, 12, true);
$maxMonth = 1;
foreach ($months as $m) $maxMonth = max($maxMonth, (int)($m['online'] ?? 0) + (int)($m['offline'] ?? 0));

site_header('TopMedia', 'topmedia');
?>
<section class="hero">
  <h1>Top<span class="grad">Media</span></h1>
  <p class="lead">Aktivitási statisztika: kik a legaktívabbak, és hogyan alakul a forgalom hónapról hónapra. Frissítve: <?= e(date('Y-m-d H:i:s')) ?></p>
</section>

<?php if ($dbError): ?>
  <div class="card"><h3>Nem elérhető</h3><p><?= e($dbError) ?> Próbáld újra kicsit később.</p></div>
<?php else: ?>
<h2 class="section">Top 10 felhasználó</h2>
<p class="section-sub">Összesített aktivitás alapján.</p>
<div class="card">
  <?php foreach ($topUsers as $u): ?>
  <div class="bar-row">
    <span><?= e($u['original_username']) ?></span>
    <span class="bar-track"><span class="bar-fill" style="display:block;width:<?= max(2, round(100 * (int)$u['total_logins'] / $maxTop)) ?>%"></span></span>
    <span class="muted"><?= e(number_format((int)$u['total_logins'], 0, ',', ' ')) ?></span>
  </div>
  <?php endforeach; ?>
  <?php if (!$topUsers): ?><p class="muted">Még nincs adat.</p><?php endif; ?>
</div>

<h2 class="section">Havi aktivitás</h2>
<p class="section-sub">Az utolsó 12 hónap összesített aktivitása.</p>
<div class="card">
  <?php foreach ($months as $month => $m): $total = (int)($m['online'] ?? 0) + (int)($m['offline'] ?? 0); ?>
  <div class="bar-row">
    <span><?= e($month) ?></span>
    <span class="bar-track"><span class="bar-fill" style="display:block;width:<?= max(2, round(100 * $total / $maxMonth)) ?>%"></span></span>
    <span class="muted"><?= e(number_format($total, 0, ',', ' ')) ?></span>
  </div>
  <?php endforeach; ?>
  <?php if (!$months): ?><p class="muted">Még nincs adat.</p><?php endif; ?>
</div>

<h2 class="section">Összes felhasználó</h2>
<p class="section-sub"><?= count($allStats) ?> felhasználó aktivitása.</p>
<div class="table-wrap"><table>
  <thead><tr><th>#</th><th>Felhasználó</th><th>Utolsó aktivitás</th><th>Utolsó online</th><th>Utolsó offline</th><th>Aktív napok</th><th>Összes aktivitás</th></tr></thead>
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
  <?php if (!$allStats): ?><tr><td colspan="7" class="muted">Még nincs adat.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php endif; ?>
<?php site_footer(); ?>
