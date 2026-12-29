<?php
// inc/ynmszamla.php - Izolált számla táblázat (saját + ACL megosztott)
declare(strict_types=1);
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

$role = strtolower($_SESSION['role'] ?? '');
$effectiveRole = strtolower($_SESSION['effective_role'] ?? $role);
if (!in_array($role, ['vip', 'mod', 'operator', 'admin', 'owner'], true)
    && !in_array($effectiveRole, ['vip', 'mod', 'operator', 'admin', 'owner'], true)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Access denied. Számlákhoz VIP/op/mod/admin/owner jog kell.";
    exit;
}
$month = $_GET['month'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', (string)$month)) $month = date('Y-m');
$result = callBotAPI('GET', '/bills?month=' . urlencode($month));
$bills = $result['bills'] ?? [];
$totals = $result['totals_cents'] ?? ['unpaid'=>0,'paid'=>0,'proposed'=>0];
$labels = ['viz'=>'💧 Víz','villany'=>'💡 Villany','gaz'=>'🔥 Gáz','internet'=>'🌐 Internet',
  'next'=>'🌐 NextGen','next2'=>'🌐 NextGen Erzsike','telefon'=>'📱 Telefon','futes'=>'♨️ Fűtés'];
$status = ['unpaid'=>'⏳ fizetendő','paid'=>'✅ fizetve','proposed'=>'📧 javaslat'];
$money = fn($c) => number_format(((int)$c)/100, 2, ',', ' ') . ' RON';
?>
<div class="page-header"><h2>🧾 Számlák</h2></div>
<p class="text-muted">IRC parancsok privátban: <code>!viz 500</code>, <code>!villany 123,45</code>, <code>!gaz 250</code>,
<code>!szamla havi</code>, fizetés után <code>!kesz viz</code> / <code>!kesz gaz</code> / <code>!kesz next</code> / <code>!kesz next2</code>.
ACL megosztás: <code>!szamla acl add Eszter view,pay</code>, megosztott tár: <code>!számlák @Joska</code>. Mindenki csak a saját és a vele megosztott számlákat látja.</p>
<div class="d-flex flex-wrap gap-2 align-items-center mb-3">
  <label>Hónap <input type="month" id="szamlaMonth" class="form-control d-inline-block w-auto" value="<?= htmlspecialchars($month, ENT_QUOTES, 'UTF-8') ?>"></label>
  <span class="badge bg-warning text-dark">⏳ Fizetendő: <?= $money($totals['unpaid'] ?? 0) ?></span>
  <span class="badge bg-success">✅ Fizetve: <?= $money($totals['paid'] ?? 0) ?></span>
  <span class="badge bg-info text-dark">📧 Javaslat: <?= $money($totals['proposed'] ?? 0) ?></span>
</div>
<div class="table-responsive">
<table class="table table-sm table-striped align-middle ynm-szamla-table">
<thead><tr><th>#</th><th>Tulajdonos</th><th>Kategória</th><th>Összeg</th><th>Határidő</th><th>Állapot</th><th>Szolgáltató / megjegyzés</th><th>Forrás</th></tr></thead>
<tbody>
<?php if (!$bills): ?><tr><td colspan="8" class="text-muted">Ebben a hónapban nincs rögzített számla.</td></tr><?php endif; ?>
<?php foreach ($bills as $b): ?>
<tr>
  <td><?= (int)$b['id'] ?></td>
  <td>@<?= htmlspecialchars($b['owner_account'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
  <td><?= htmlspecialchars($labels[$b['category']] ?? ('🧾 '.$b['category']), ENT_QUOTES, 'UTF-8') ?></td>
  <td class="text-nowrap"><?= $money($b['amount_cents']) ?></td>
  <td><?= htmlspecialchars($b['due_date'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
  <td><?= htmlspecialchars($status[$b['status']] ?? $b['status'], ENT_QUOTES, 'UTF-8') ?></td>
  <td><?= htmlspecialchars(trim(($b['provider'] ?? '').' '.($b['note'] ?? '')), ENT_QUOTES, 'UTF-8') ?></td>
  <td><?= htmlspecialchars($b['source'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
