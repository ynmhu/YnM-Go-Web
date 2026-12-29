<?php
// inc/ynmplugins.php - Plugin ki/be kapcsolás (admin/owner)
declare(strict_types=1);
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

$role = strtolower($_SESSION['role'] ?? '');
if (!in_array($role, ['admin', 'owner'], true)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Access denied. Plugin kapcsoláshoz admin vagy owner jog kell.";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $name = $input['name'] ?? '';
    $enabled = !empty($input['enabled']);
    $result = callBotAPI('POST', '/plugins', ['name' => $name, 'enabled' => $enabled]);
    jsonResponse($result ?: ['success' => false, 'error' => 'Bot API nem elérhető']);
}

$result = callBotAPI('GET', '/plugins');
$plugins = $result['plugins'] ?? [];
?>
<div class="page-header"><h2>🔌 Pluginok ki/be kapcsolása</h2></div>
<p class="text-muted">Kapcsolás a configba mentődik, érvénybe <b>bot újraindítás</b> után lép (!restart vagy Bot Control). Védett plugin webről nem kapcsolható ki.</p>
<div id="pluginMsg"></div>
<style>
.ynm-plugin-card{border:2px solid #6c757d;border-radius:.5rem;padding:.6rem .8rem}
.ynm-plugin-on{border-color:#198754;background:rgba(25,135,84,.14)}
.ynm-plugin-off{border-color:#dc3545;background:rgba(220,53,69,.12)}
.ynm-plugin-card .form-check-input{width:3em;height:1.6em;cursor:pointer}
.ynm-plugin-on .form-check-input{background-color:#198754;border-color:#198754}
.ynm-plugin-off .form-check-input{background-color:#dc3545;border-color:#dc3545}
.ynm-plugin-name{font-weight:600;word-break:break-all}
@media (max-width:576px){.ynm-plugin-card{padding:.8rem}.ynm-plugin-badge{font-size:.95rem}}
</style>
<div class="row">
<?php foreach ($plugins as $p): $n = htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8'); ?>
  <div class="col-md-4 col-sm-6 mb-2">
    <div class="ynm-plugin-card <?= !empty($p['enabled']) ? 'ynm-plugin-on' : 'ynm-plugin-off' ?> d-flex justify-content-between align-items-center gap-2">
      <span><span class="ynm-plugin-name"><?= $n ?></span><?= !empty($p['protected']) ? ' 🔒 <small class="text-muted">(védett, webről nem kapcsolható ki)</small>' : '' ?><br>
      <span class="ynm-plugin-badge badge <?= !empty($p['enabled']) ? 'bg-success' : 'bg-danger' ?>"><?= !empty($p['enabled']) ? '🟢 Bekapcsolva' : '🔴 Kikapcsolva' ?></span></span>
      <div class="form-check form-switch m-0">
        <input class="form-check-input" type="checkbox" <?= !empty($p['enabled']) ? 'checked' : '' ?>
          <?= (!empty($p['protected']) && !empty($p['enabled'])) ? 'disabled title="Védett plugin"' : '' ?>
          onchange="ynmTogglePlugin('<?= $n ?>', this)">
      </div>
    </div>
  </div>
<?php endforeach; ?>
<?php if (!$plugins): ?><div class="alert alert-warning">Bot API nem elérhető vagy nincs plugin lista.</div><?php endif; ?>
</div>
