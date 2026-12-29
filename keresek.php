<?php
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
    $error = "A kéréslista jelenleg nem elérhető.";
}

function fmt_date($d): string {
    if (!$d) return "-";
    $t = strtotime((string)$d);
    return $t ? date("Y-m-d H:i", $t) : (string)$d;
}
function fmt_year($y): string { return ((int)$y > 0) ? (string)(int)$y : "-"; }

site_header("Film kérések", "keresek");
?>
<section class="hero">
  <h1>Film <span class="grad">kérések</span></h1>
  <p class="lead">Az IRC-n <code>!kell &lt;cím&gt; &lt;év&gt;</code> paranccsal kért filmek listája. Összesen <?= $total ?> kérés, ebből <?= count($pending) ?> függőben.</p>
</section>

<?php if ($error): ?>
<div class="card"><p><?= e($error) ?></p></div>
<?php else: ?>

<h2>Függőben lévő kérések</h2>
<?php if (!$pending): ?>
<div class="card"><p>🎉 Nincs függő kérés, minden teljesítve. Új filmet IRC-n a <code>!kell &lt;cím&gt; &lt;év&gt;</code> paranccsal kérhetsz.</p></div>
<?php else: ?>
<div class="table-wrap"><table>
  <thead><tr><th>Filmcím</th><th>Év</th><th>Kérte</th><th>Kérés dátuma</th><th>PIN</th><th>Állapot</th></tr></thead>
  <tbody>
  <?php foreach ($pending as $m): ?>
    <tr>
      <td><?= e($m["title"]) ?></td>
      <td><?= e(fmt_year($m["year"])) ?></td>
      <td><?= e($m["requested_by"]) ?></td>
      <td><?= e(fmt_date($m["upload_date"])) ?></td>
      <td><code><?= e($m["pin"]) ?></code></td>
      <td><span class="pill pill-off">Függőben</span></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>

<h2>Teljesített kérések</h2>
<?php if (!$done): ?>
<div class="card"><p>Még nincs teljesített kérés.</p></div>
<?php else: ?>
<div class="table-wrap"><table>
  <thead><tr><th>Filmcím</th><th>Év</th><th>Kérte</th><th>Kérés dátuma</th><th>Teljesítve</th></tr></thead>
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
  <?php if ($page > 1): ?><a class="btn" href="/keresek?oldal=<?= $page - 1 ?>">← Vissza</a><?php endif; ?>
  <span><?= $page ?> / <?= $pages ?> oldal (összesen <?= $doneTotal ?> teljesített kérés)</span>
  <?php if ($page < $pages): ?><a class="btn" href="/keresek?oldal=<?= $page + 1 ?>">Tovább →</a><?php endif; ?>
</nav>
<?php endif; ?>

<?php endif; ?>
<?php site_footer(); ?>
