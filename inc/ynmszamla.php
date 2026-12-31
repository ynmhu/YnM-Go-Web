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

// inc/ynmszamla.php - Izolált számla táblázat (saját + ACL megosztott)
declare(strict_types=1);
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/lang.php';

$role = strtolower($_SESSION['role'] ?? '');
$effectiveRole = strtolower($_SESSION['effective_role'] ?? $role);
if (!in_array($role, ['vip', 'mod', 'operator', 'admin', 'owner'], true)
    && !in_array($effectiveRole, ['vip', 'mod', 'operator', 'admin', 'owner'], true)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo t('api_bills_access_denied');
    exit;
}
$month = $_GET['month'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', (string)$month)) $month = date('Y-m');
$result = callBotAPI('GET', '/bills?month=' . urlencode($month));
$bills = $result['bills'] ?? [];
$totals = $result['totals_cents'] ?? ['unpaid'=>0,'paid'=>0,'proposed'=>0];
$labels = ['viz'=>t('bill_cat_water'),'villany'=>t('bill_cat_electricity'),'gaz'=>t('bill_cat_gas'),'internet'=>t('bill_cat_internet'),
  'next'=>'🌐 NextGen','next2'=>'🌐 NextGen Erzsike','telefon'=>t('bill_cat_phone'),'futes'=>t('bill_cat_heating')];
$status = ['unpaid'=>t('bill_status_unpaid'),'paid'=>t('bill_status_paid'),'proposed'=>t('bill_status_proposed')];
$money = fn($c) => number_format(((int)$c)/100, 2, ',', ' ') . ' RON';
?>
<div class="page-header"><h2>🧾 <?= htmlspecialchars(t('p_bills'), ENT_QUOTES, 'UTF-8') ?></h2></div>
<p class="text-muted"><?= t('bills_intro') ?></p>
<div class="d-flex flex-wrap gap-2 align-items-center mb-3">
  <label><?= htmlspecialchars(t('bills_month'), ENT_QUOTES, 'UTF-8') ?> <input type="month" id="szamlaMonth" class="form-control d-inline-block w-auto" value="<?= htmlspecialchars($month, ENT_QUOTES, 'UTF-8') ?>"></label>
  <span class="badge bg-warning text-dark">⏳ <?= htmlspecialchars(t('bills_unpaid'), ENT_QUOTES, 'UTF-8') ?>: <?= $money($totals['unpaid'] ?? 0) ?></span>
  <span class="badge bg-success">✅ <?= htmlspecialchars(t('bills_paid'), ENT_QUOTES, 'UTF-8') ?>: <?= $money($totals['paid'] ?? 0) ?></span>
  <span class="badge bg-info text-dark">📧 <?= htmlspecialchars(t('bills_proposed'), ENT_QUOTES, 'UTF-8') ?>: <?= $money($totals['proposed'] ?? 0) ?></span>
</div>
<div class="table-responsive">
<table class="table table-sm table-striped align-middle ynm-szamla-table">
<thead><tr><th>#</th><th><?= htmlspecialchars(t('bills_col_owner'), ENT_QUOTES, 'UTF-8') ?></th><th><?= htmlspecialchars(t('bills_col_category'), ENT_QUOTES, 'UTF-8') ?></th><th><?= htmlspecialchars(t('bills_col_amount'), ENT_QUOTES, 'UTF-8') ?></th><th><?= htmlspecialchars(t('bills_col_due'), ENT_QUOTES, 'UTF-8') ?></th><th><?= htmlspecialchars(t('req_col_status'), ENT_QUOTES, 'UTF-8') ?></th><th><?= htmlspecialchars(t('bills_col_provider'), ENT_QUOTES, 'UTF-8') ?></th><th><?= htmlspecialchars(t('bills_col_source'), ENT_QUOTES, 'UTF-8') ?></th></tr></thead>
<tbody>
<?php if (!$bills): ?><tr><td colspan="8" class="text-muted"><?= htmlspecialchars(t('bills_none'), ENT_QUOTES, 'UTF-8') ?></td></tr><?php endif; ?>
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
