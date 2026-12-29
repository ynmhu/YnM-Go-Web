<?php
// inc/ynmmultibots.php - Multi-bot (több IRC szerver) kezelés, admin/owner.
// A Go fő bot loopback API-ját hívja (127.0.0.1:4467), ami slaves.yaml-ba ment.
// Titkok soha nem jönnek vissza a panelre; üres titokmező = régi érték marad.
declare(strict_types=1);
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

$role = strtolower((string)($_SESSION['role'] ?? ''));
if (!in_array($role, ['admin', 'owner'], true)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Access denied. Multi-bot kezeléshez admin vagy owner jog kell.';
    exit;
}
if (empty($_SESSION['ynm_csrf'])) {
    $_SESSION['ynm_csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['ynm_csrf'];

function mb_api(string $method, string $path, ?array $body = null): array {
    $ch = curl_init('http://127.0.0.1:4467' . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    $data = json_decode((string)$raw, true);
    if (!is_array($data)) {
        return ['success' => false, 'error' => 'Multi-bot API nem elérhető (fő bot fut? enable_botmanager: true?)'];
    }
    $data['_http'] = $code;
    return $data;
}

function mb_parse_switches(string $text): array {
    $out = [];
    foreach (preg_split('/[,\s]+/', trim($text)) ?: [] as $part) {
        if ($part === '') continue;
        $kv = explode('=', $part, 2);
        if (count($kv) === 2) {
            $out[strtolower(trim($kv[0]))] = in_array(strtolower(trim($kv[1])), ['on', 'true', '1', 'igen'], true);
        }
    }
    return $out;
}

// Csatorna sor: #Magyar
//               #YnM | off | key=titok | plugins: xp=off, media=on | commands: kell=off
function mb_parse_channels(string $text): array {
    $channels = [];
    foreach (preg_split('/\R/', $text) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === ';') continue;
        $parts = array_map('trim', explode('|', $line));
        $ch = ['name' => $parts[0], 'enabled' => true, 'plugins' => new stdClass(), 'commands' => new stdClass()];
        foreach (array_slice($parts, 1) as $part) {
            $low = strtolower($part);
            if ($low === 'off' || $low === 'disabled') {
                $ch['enabled'] = false;
            } elseif (str_starts_with($low, 'key=')) {
                $ch['key'] = trim(substr($part, 4));
            } elseif (str_starts_with($low, 'plugins:')) {
                $ch['plugins'] = (object)mb_parse_switches(substr($part, 8));
            } elseif (str_starts_with($low, 'commands:')) {
                $ch['commands'] = (object)mb_parse_switches(substr($part, 9));
            }
        }
        $channels[] = $ch;
    }
    return $channels;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode((string)file_get_contents('php://input'), true) ?: [];
    if (!hash_equals($csrf, (string)($input['csrf'] ?? ''))) {
        jsonResponse(['success' => false, 'error' => 'CSRF token hiba, töltsd újra az oldalt.']);
    }
    $action = (string)($input['action'] ?? '');
    $name = trim((string)($input['name'] ?? ''));
    switch ($action) {
        case 'save_bot':
            $b = is_array($input['bot'] ?? null) ? $input['bot'] : [];
            $plugins = [];
            foreach ((array)($b['plugins'] ?? []) as $k => $v) {
                if ($v === 'on') $plugins[$k] = true;
                if ($v === 'off') $plugins[$k] = false;
            }
            $bot = [
                'enabled' => !empty($b['enabled']),
                'auto_start' => !empty($b['auto_start']),
                'network' => trim((string)($b['network'] ?? '')),
                'server' => trim((string)($b['server'] ?? '')),
                'port' => (int)($b['port'] ?? 6667),
                'ssl' => !empty($b['ssl']),
                'nickname' => trim((string)($b['nickname'] ?? '')),
                'username' => trim((string)($b['username'] ?? '')),
                'realname' => trim((string)($b['realname'] ?? '')),
                'language' => trim((string)($b['language'] ?? '')),
                'console_channel' => trim((string)($b['console_channel'] ?? '')),
                'topic_channel' => trim((string)($b['console_channel'] ?? '')),
                'remember_host' => !empty($b['remember_host']),
                'channels' => mb_parse_channels((string)($b['channels'] ?? '')),
                'plugins' => (object)$plugins,
                'commands' => (object)mb_parse_switches((string)($b['commands'] ?? '')),
                'server_password' => (string)($b['server_password'] ?? ''),
                'sasl_user' => trim((string)($b['sasl_user'] ?? '')),
                'sasl_pass' => (string)($b['sasl_pass'] ?? ''),
                'nickserv_bot' => trim((string)($b['nickserv_bot'] ?? '')),
                'nickserv_nick' => trim((string)($b['nickserv_nick'] ?? '')),
                'nickserv_pass' => (string)($b['nickserv_pass'] ?? ''),
                'undernet_user' => trim((string)($b['undernet_user'] ?? '')),
                'undernet_pass' => (string)($b['undernet_pass'] ?? ''),
                'undernet_modes' => trim((string)($b['undernet_modes'] ?? '')),
                'daily_quote_channels' => array_values(array_filter(array_map('trim', preg_split('/[,\s]+/', (string)($b['daily_quote_channels'] ?? '')) ?: []))),
            ];
            if (!empty($input['is_new'])) {
                jsonResponse(mb_api('POST', '/multibots', ['name' => $name, 'bot' => $bot]));
            }
            jsonResponse(mb_api('PUT', '/multibots/' . rawurlencode($name), ['name' => $name, 'bot' => $bot]));
            break;
        case 'delete_bot':
            jsonResponse(mb_api('DELETE', '/multibots/' . rawurlencode($name)));
            break;
        case 'start': case 'stop': case 'restart':
            jsonResponse(mb_api('POST', '/multibots/' . rawurlencode($name) . '/' . $action, []));
            break;
        case 'save_role':
            $r = is_array($input['role'] ?? null) ? $input['role'] : [];
            $r['added_by'] = (string)($_SESSION['username'] ?? '');
            jsonResponse(mb_api('POST', '/multibot-roles', $r));
            break;
        case 'delete_role':
            jsonResponse(mb_api('DELETE', '/multibot-roles/' . (int)($input['id'] ?? 0)));
            break;
        default:
            jsonResponse(['success' => false, 'error' => 'Ismeretlen művelet']);
    }
}

$botsRes = mb_api('GET', '/multibots');
$bots = $botsRes['bots'] ?? [];
$plugins = $botsRes['plugins'] ?? ['admin', 'help', 'xp', 'media', 'weather'];
$rolesRes = mb_api('GET', '/multibot-roles');
$roles = $rolesRes['roles'] ?? [];
$h = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<div class="page-header"><h2>🤖 Multi-bot — több IRC szerver</h2></div>
<p class="text-muted">
  Egy fő YnM-Go bot kezeli a child botokat (akár 10–20 szervert). A child továbbítja az üzenetet,
  a fő bot ellenőrzi a jogot és a plugin-kapcsolókat, majd a child válaszol/op-ol.
  Beállítás: <code>YnMConfig/slaves.yaml</code> + ez a panel. Titokmezőt üresen hagyva a régi érték marad.
</p>
<div class="alert alert-info">
  <b>Jogok:</b> <b>Global</b> (Users oldal, <code>users.role</code>) = minden szerveren, minden szobában — Markus owner mindenhol.
  <b>Server-global</b> = csak azon az egy bot/szerveren, annak minden szobájában.
  <b>Channel</b> = csak azon a szerveren, csak abban a szobában.
  Így pl. Undernet <code>#Magyar</code> op jog nem érvényes Dalneten/Liberán, és YnM IRC jog sem szivárog át azonos nevű szobába.
  Bejelentkezés privátban a child botnak: <code>login &lt;felhasználónév&gt; &lt;jelszó&gt;</code>, utána host menthető a fiókhoz.
  <code>!o</code> = MOD+, <code>!v</code> = VIP+.
</div>
<?php if (empty($botsRes['success'])): ?>
  <div class="alert alert-warning">⛔ <?= $h($botsRes['error'] ?? 'API hiba') ?></div>
<?php endif; ?>
<div id="mbMsg"></div>

<h3>Botok</h3>
<div class="table-responsive mb-4">
<table class="table table-sm align-middle">
  <thead><tr><th>Név</th><th>Hálózat / szerver</th><th>Nick</th><th>Console chan</th><th>Csatornák</th><th>Állapot</th><th>Adatbázis</th><th>Művelet</th></tr></thead>
  <tbody>
  <?php foreach ($bots as $bot): ?>
    <tr>
      <td><b><?= $h($bot['name']) ?></b><?= empty($bot['enabled']) ? ' <span class="badge bg-secondary">ki</span>' : '' ?></td>
      <td><?= $h($bot['network']) ?><br><small><?= $h($bot['server']) ?>:<?= (int)$bot['port'] ?><?= !empty($bot['ssl']) ? ' TLS' : '' ?></small></td>
      <td><?= $h($bot['nickname']) ?></td>
      <td><?= !empty($bot['console_channel']) ? '📟 <b>' . $h($bot['console_channel']) . '</b>' : '<span class="badge bg-danger">nincs! nem indul</span>' ?></td>
      <td><small><?= $h(implode(', ', array_map(static fn($c) => $c['name'] . (empty($c['enabled']) ? ' (ki)' : ''), $bot['channels'] ?? []))) ?></small></td>
      <td><?= ($bot['status'] ?? '') === 'running' ? '🟢 fut' : '⚪ ' . $h($bot['status'] ?? 'stopped') ?></td>
      <td><small><?= !empty($bot['db_size']) ? '🗄️ ' . number_format((int)$bot['db_size'] / 1024, 1) . ' KB · ' . (int)($bot['db_channels'] ?? 0) . ' szoba · ' . (int)($bot['db_rights'] ?? 0) . ' jog' : '—' ?></small></td>
      <td class="text-nowrap">
        <button class="btn btn-sm btn-outline-primary mb-edit" data-bot="<?= $h(json_encode($bot)) ?>">Szerkeszt</button>
        <button class="btn btn-sm btn-outline-success mb-action" data-action="start" data-name="<?= $h($bot['name']) ?>">Start</button>
        <button class="btn btn-sm btn-outline-warning mb-action" data-action="restart" data-name="<?= $h($bot['name']) ?>">Restart</button>
        <button class="btn btn-sm btn-outline-secondary mb-action" data-action="stop" data-name="<?= $h($bot['name']) ?>">Stop</button>
        <button class="btn btn-sm btn-outline-danger mb-action" data-action="delete_bot" data-name="<?= $h($bot['name']) ?>">Töröl</button>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$bots): ?><tr><td colspan="8">Még nincs child bot a slaves.yaml-ban.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>

<h3 id="mbFormTitle">Új bot</h3>
<form id="mbBotForm" class="mb-5" data-csrf="<?= $h($csrf) ?>">
  <input type="hidden" name="is_new" value="1">
  <div class="row g-2">
    <div class="col-md-3"><label class="form-label">Bot neve (ID)</label><input class="form-control" name="name" required placeholder="undernet"></div>
    <div class="col-md-3"><label class="form-label">Hálózat</label><input class="form-control" name="network" placeholder="Undernet"></div>
    <div class="col-md-4"><label class="form-label">Szerver</label><input class="form-control" name="server" required placeholder="eu.undernet.org"></div>
    <div class="col-md-2"><label class="form-label">Port</label><input class="form-control" type="number" name="port" value="6667"></div>
    <div class="col-md-3"><label class="form-label">Nick</label><input class="form-control" name="nickname" required placeholder="YnM-Go"></div>
    <div class="col-md-3"><label class="form-label">Username (ident)</label><input class="form-control" name="username" placeholder="YnM"></div>
    <div class="col-md-4"><label class="form-label">Realname</label><input class="form-control" name="realname" placeholder="YnM-Go multi-bot"></div>
    <div class="col-md-2"><label class="form-label">Nyelv</label>
      <select class="form-select" name="language"><option value="">alap</option><option>hu</option><option>ro</option><option>en</option></select></div>
    <div class="col-md-4"><label class="form-label">📟 Console chan (kötelező)</label>
      <input class="form-control" name="console_channel" required placeholder="#YnM">
      <small class="text-muted">Console csatorna nélkül a slave nem menthető és nem indul el. Ide lép be login előtt is, itt állítja az Uptime/Version topicot. Futó slave mentéskor online átveszi, újraindítás nélkül.</small></div>
    <div class="col-12 d-flex flex-wrap gap-3">
      <label class="form-check"><input class="form-check-input" type="checkbox" name="enabled"> Enabled</label>
      <label class="form-check"><input class="form-check-input" type="checkbox" name="auto_start"> Auto-start fő bot induláskor</label>
      <label class="form-check"><input class="form-check-input" type="checkbox" name="ssl"> TLS/SSL</label>
      <label class="form-check"><input class="form-check-input" type="checkbox" name="remember_host" checked> Login után host mentése fiókhoz</label>
    </div>
    <div class="col-12"><label class="form-label">Csatornák (soronként)</label>
      <textarea class="form-control" name="channels" rows="4" placeholder="#Magyar&#10;#YnM | plugins: xp=off, media=off&#10;#titkos | key=csatornakulcs | commands: kell=off&#10;#kikapcsolt | off"></textarea>
      <small class="text-muted">Formátum: <code>#szoba | off | key=... | plugins: xp=off | commands: kell=off</code></small></div>
    <div class="col-12"><label class="form-label">📜 Napi idézet csatornák (07:30)</label>
      <input class="form-control" name="daily_quote_channels" placeholder="#pestiek">
      <small class="text-muted">Vesszővel elválasztva. Üres = erre a botra nem megy napi idézet. A csatornának a fenti csatornalistában is szerepelnie kell, hogy a bot bent legyen.</small></div>
    <div class="col-12"><label class="form-label">Bot szintű plugin kapcsolók</label>
      <div class="row g-2">
      <?php foreach ($plugins as $plugin): ?>
        <div class="col-md-3 col-sm-4"><label class="form-label small"><?= $h($plugin) ?></label>
          <select class="form-select form-select-sm mb-plugin" data-plugin="<?= $h($plugin) ?>">
            <option value="">alap (be)</option><option value="on">be</option><option value="off">ki</option>
          </select></div>
      <?php endforeach; ?>
      </div></div>
    <div class="col-12"><label class="form-label">Bot szintű parancs kapcsolók</label>
      <input class="form-control" name="commands" placeholder="kell=off, gpt=off"></div>
    <div class="col-md-4"><label class="form-label">Server password</label><input class="form-control" type="password" name="server_password" autocomplete="new-password" placeholder="üres = marad"></div>
    <div class="col-md-4"><label class="form-label">SASL user</label><input class="form-control" name="sasl_user"></div>
    <div class="col-md-4"><label class="form-label">SASL pass</label><input class="form-control" type="password" name="sasl_pass" autocomplete="new-password" placeholder="üres = marad"></div>
    <div class="col-md-3"><label class="form-label">NickServ bot</label><input class="form-control" name="nickserv_bot" placeholder="NickServ"></div>
    <div class="col-md-3"><label class="form-label">NickServ nick</label><input class="form-control" name="nickserv_nick"></div>
    <div class="col-md-3"><label class="form-label">NickServ pass</label><input class="form-control" type="password" name="nickserv_pass" autocomplete="new-password" placeholder="üres = marad"></div>
    <div class="col-md-3"><label class="form-label">Undernet modes</label><input class="form-control" name="undernet_modes" placeholder="+x"></div>
    <div class="col-md-4"><label class="form-label">Undernet X user</label><input class="form-control" name="undernet_user"></div>
    <div class="col-md-4"><label class="form-label">Undernet X pass</label><input class="form-control" type="password" name="undernet_pass" autocomplete="new-password" placeholder="üres = marad"></div>
    <div class="col-12">
      <button class="btn btn-primary" type="submit">💾 Mentés slaves.yaml-ba</button>
      <button class="btn btn-outline-secondary" type="button" id="mbReset">Új bot űrlap</button>
      <small class="text-muted">Futó bot kapcsolat-beállítása Restart után érvényes; a Console chan mentéskor online átmegy a futó slave-re.</small>
    </div>
  </div>
</form>

<h3>Scoped jogok (server-global / channel)</h3>
<p class="text-muted">Global jogot a Users oldalon adj. Itt: csatorna üres = az adott szerver minden szobája; csatornával = csak az a szoba azon a szerveren.</p>
<div class="table-responsive mb-3">
<table class="table table-sm align-middle">
  <thead><tr><th>User / hostmask</th><th>Bot (szerver)</th><th>Scope</th><th>Jog</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($roles as $r): ?>
    <tr>
      <td><?= $h($r['username'] ?: $r['hostmask']) ?></td>
      <td><?= $h($r['bot_name']) ?> <small>(<?= $h($r['network']) ?>)</small></td>
      <td><?= empty($r['channel']) ? '🌐 server-global' : '# ' . $h($r['channel']) ?></td>
      <td><span class="badge bg-primary"><?= $h($r['role']) ?></span></td>
      <td><button class="btn btn-sm btn-outline-danger mb-role-delete" data-id="<?= (int)$r['id'] ?>">Töröl</button></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$roles): ?><tr><td colspan="5">Nincs scoped jog.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>
<form id="mbRoleForm" class="row g-2 mb-5" data-csrf="<?= $h($csrf) ?>">
  <div class="col-md-3"><label class="form-label">YnM felhasználónév</label><input class="form-control" name="username" placeholder="Markus"></div>
  <div class="col-md-3"><label class="form-label">vagy hostmask</label><input class="form-control" name="hostmask" placeholder="*!*@host.example"></div>
  <div class="col-md-2"><label class="form-label">Bot (szerver)</label>
    <select class="form-select" name="bot_name" required>
      <?php foreach ($bots as $bot): ?><option value="<?= $h($bot['name']) ?>"><?= $h($bot['name']) ?> (<?= $h($bot['network']) ?>)</option><?php endforeach; ?>
    </select></div>
  <div class="col-md-2"><label class="form-label">Csatorna (üres=server-global)</label><input class="form-control" name="channel" placeholder="#Magyar"></div>
  <div class="col-md-2"><label class="form-label">Jog</label>
    <select class="form-select" name="role"><option>vip</option><option selected>mod</option><option>admin</option><option>owner</option></select></div>
  <div class="col-12"><button class="btn btn-primary" type="submit">Jog mentése</button></div>
</form>
