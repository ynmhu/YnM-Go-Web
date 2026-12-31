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

// YnM-Go IRC statisztika (ircSTATS stílusban, csak olvasás)
// Adatforrás: data/xp_stats.json (bot írja, előnyben), különben data/xp.db
// xp.db formátum soronként: channel nick xp last_xp_gain msgcount level last_seen
require __DIR__ . '/inc/site.php';

const XP_JSON = '/home/ynm/YnM-Go/data/xp_stats.json';
const XP_DB   = '/home/ynm/YnM-Go/data/xp.db';

/** Egy sor normalizálása egységes alakra. */
function xp_excluded_nick(string $nick): bool {
    $n = strtolower(trim($nick));
    if ($n === '' || str_contains($n, '.') || str_contains($n, '*')) return true;
    if (in_array($n, ['priv','privat','x','w','mod','admin','undernet','services',
        'chanserv','nickserv','operserv','hostserv','memoserv','botserv',
        'global','irc','server','system','root','webirc'], true)) return true;
    if (str_starts_with($n, 'ynm-') || str_starts_with($n, 'ynm_')
        || str_starts_with($n, 'flooder') || str_contains($n, 'bot')) return true;
    return ctype_digit($n);
}

function xp_row($channel, $nick, $xp, $lastGain, $msgs, $level, $lastSeen, $server = '', $hours = null): ?array {
    $channel = trim((string)$channel);
    $nick = trim((string)$nick);
    if ($channel === '' || $nick === '') return null;
    // Szerver/szolgáltatás/bot bejegyzések és nem csatorna sorok kiszűrése
    if (!str_starts_with($channel, '#') || xp_excluded_nick($nick)) return null;
    return [
        'server' => strtolower(trim((string)$server)),
        'channel' => $channel,
        'hours' => is_array($hours) ? array_map('intval', array_pad(array_slice($hours, 0, 24), 24, 0)) : array_fill(0, 24, 0),
        'nick' => $nick,
        'xp' => (int)$xp,
        'last_xp_gain' => (int)$lastGain,
        'msgcount' => (int)$msgs,
        'level' => (int)$level,
        'last_seen' => (int)$lastSeen,
    ];
}

/** Rugalmas JSON parse: több lehetséges séma támogatása. Vissza: [rows, hourly|null, generatedAt|null] */
function xp_load_json(string $path): ?array {
    $raw = @file_get_contents($path);
    if ($raw === false || trim($raw) === '') return null;
    $data = json_decode($raw, true);
    if (!is_array($data)) return null;

    $hourly = null;
    foreach (['hourly', 'hours', 'hourly_activity', 'activity_by_hour'] as $k) {
        if (isset($data[$k]) && is_array($data[$k])) {
            $hourly = array_fill(0, 24, 0);
            foreach ($data[$k] as $h => $v) {
                $h = (int)$h;
                if ($h >= 0 && $h < 24) $hourly[$h] = is_array($v) ? (int)($v['count'] ?? $v['messages'] ?? 0) : (int)$v;
            }
            break;
        }
    }
    $generated = null;
    foreach (['generated_at', 'updated_at', 'timestamp', 'time'] as $k) {
        if (!empty($data[$k])) { $generated = is_numeric($data[$k]) ? (int)$data[$k] : strtotime((string)$data[$k]); break; }
    }

    $rows = [];
    $addRow = function ($r, $channel = '') use (&$rows) {
        if (!is_array($r)) return;
        $row = xp_row(
            $r['channel'] ?? $channel,
            $r['nick'] ?? $r['username'] ?? $r['user'] ?? $r['name'] ?? '',
            $r['xp'] ?? 0,
            $r['last_xp_gain'] ?? $r['last_gain'] ?? 0,
            $r['msgcount'] ?? $r['messages'] ?? $r['message_count'] ?? $r['count'] ?? 0,
            $r['level'] ?? 0,
            $r['last_seen'] ?? $r['lastseen'] ?? $r['last_active'] ?? 0,
            $r['server'] ?? '',
            $r['hourly_activity'] ?? null
        );
        if ($row) $rows[] = $row;
    };

    // 1) Sima lista vagy {users|entries|rows|stats|top: [...]}
    $list = null;
    if (array_is_list($data)) $list = $data;
    else {
        foreach (['users', 'entries', 'rows', 'stats', 'top', 'data'] as $k) {
            if (isset($data[$k]) && is_array($data[$k]) && array_is_list($data[$k])) { $list = $data[$k]; break; }
        }
    }
    if ($list !== null) {
        foreach ($list as $r) $addRow($r);
    }
    // 2) {channels: [{name|channel, users:[...]}]} vagy {channels: {"#chan": {nick: {...}}}}
    if (!$rows && isset($data['channels']) && is_array($data['channels'])) {
        foreach ($data['channels'] as $key => $ch) {
            if (!is_array($ch)) continue;
            if (isset($ch['users']) && is_array($ch['users'])) {
                $name = $ch['name'] ?? $ch['channel'] ?? (is_string($key) ? $key : '');
                foreach ($ch['users'] as $nick => $r) {
                    if (is_array($r) && empty($r['nick'])) $r['nick'] = is_string($nick) ? $nick : '';
                    $addRow($r, (string)$name);
                }
            } else {
                foreach ($ch as $nick => $r) {
                    if (is_array($r) && empty($r['nick'])) $r['nick'] = is_string($nick) ? $nick : '';
                    $addRow($r, is_string($key) ? $key : '');
                }
            }
        }
    }
    if (!$rows) return null;
    $social = (isset($data['social']) && is_array($data['social'])) ? $data['social'] : null;
    return [$rows, $hourly, $generated ?: null, $social];
}

function xp_load_db(string $path): ?array {
    $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) return null;
    $rows = [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '# XP Database')) continue;
        $p = preg_split('/\s+/', $line);
        if (!$p || count($p) < 7) continue;
        // [server|]channel nick xp last_xp_gain msgcount level last_seen
        $scope = explode('|', $p[0], 2);
        if (count($scope) === 2) { [$srv, $chan] = $scope; }
        else { $chan = $p[0]; $srv = strtolower($chan) === '#ynm-go' ? 'ruschat.net' : 'irc.ynm.hu'; }
        $hours = isset($p[7]) ? explode(',', $p[7]) : null;
        $row = xp_row($chan, $p[1], $p[2], $p[3], $p[4], $p[5], $p[6], $srv, $hours);
        if ($row) $rows[] = $row;
    }
    return $rows ? [$rows, null, null] : null;
}

$loaded = null;
$source = null;
$sourceMtime = null;
if (is_readable(XP_JSON)) {
    $loaded = xp_load_json(XP_JSON);
    if ($loaded) { $source = 'xp_stats.json'; $sourceMtime = @filemtime(XP_JSON) ?: null; }
}
if (!$loaded && is_readable(XP_DB)) {
    $loaded = xp_load_db(XP_DB);
    if ($loaded) { $source = 'xp.db'; $sourceMtime = @filemtime(XP_DB) ?: null; }
}

$rows = $loaded[0] ?? [];
$hourly = $loaded[1] ?? null;
$generatedAt = $loaded[2] ?? $sourceMtime;
$social = $loaded[3] ?? null;
$socialNodes = [];
$socialLinks = [];
if (is_array($social)) {
    foreach (($social['nodes'] ?? []) as $n) {
        if (is_array($n) && !empty($n['nick']) && !xp_excluded_nick((string)$n['nick'])) $socialNodes[] = $n;
    }
    $nodeSet = array_flip(array_map(fn($n) => strtolower((string)$n['nick']), $socialNodes));
    foreach (($social['links'] ?? []) as $l) {
        if (!is_array($l) || empty($l['from']) || empty($l['to'])) continue;
        if (!isset($nodeSet[strtolower((string)$l['from'])]) || !isset($nodeSet[strtolower((string)$l['to'])])) continue;
        $socialLinks[] = $l;
    }
}

// Szerver+csatorna szűrő: minden szervernek külön stat oldala van.
// Régi ?channel= link szerver nélkül továbbra is működik (minden szerver).
$filterChannel = strtolower(trim((string)($_GET['channel'] ?? '')));
$filterServer = strtolower(trim((string)($_GET['server'] ?? '')));
$scopeExists = false; $channelExists = false; $serverExists = false;
foreach ($rows as $r) {
    if ($r['channel'] === $filterChannel) $channelExists = true;
    if ($r['server'] === $filterServer) $serverExists = true;
    if ($r['channel'] === $filterChannel && $r['server'] === $filterServer) $scopeExists = true;
}
if ($filterChannel !== '' && !$channelExists) $filterChannel = '';
if ($filterServer !== '' && !$serverExists) $filterServer = '';
if ($filterChannel !== '' && $filterServer !== '' && !$scopeExists) { $filterChannel = ''; $filterServer = ''; }
$isScoped = $filterChannel !== '' || $filterServer !== '';
$viewRows = array_values(array_filter($rows, fn($r) =>
    ($filterChannel === '' || $r['channel'] === $filterChannel) &&
    ($filterServer === '' || $r['server'] === $filterServer)));
$navRows = $filterServer === '' ? $rows
    : array_values(array_filter($rows, fn($r) => $r['server'] === $filterServer));
function stats_url(string $server, string $channel): string {
    return lang_url('/stats?server=' . urlencode($server) . '&channel=' . urlencode($channel));
}

// Összesítések
$totalMsgs = $totalXp = $maxLevel = 0;
$byNick = [];    // lower nick => összesített
$byChannel = []; // channel => összesített
$derivedHourly = array_fill(0, 24, 0);
foreach ($viewRows as $r) {
    $totalMsgs += $r['msgcount'];
    $totalXp += $r['xp'];
    $maxLevel = max($maxLevel, $r['level']);

    $key = strtolower($r['nick']);
    if (!isset($byNick[$key])) {
        $byNick[$key] = ['nick' => $r['nick'], 'msgcount' => 0, 'xp' => 0, 'level' => 0, 'last_seen' => 0, 'channels' => []];
    }
    $byNick[$key]['msgcount'] += $r['msgcount'];
    $byNick[$key]['xp'] += $r['xp'];
    $byNick[$key]['level'] = max($byNick[$key]['level'], $r['level']);
    $byNick[$key]['last_seen'] = max($byNick[$key]['last_seen'], $r['last_seen']);
    $byNick[$key]['channels'][$r['channel']] = true;

    $byNick[$key]['channels'][$r['server'] . '|' . $r['channel']] = true;
    $ts = max($r['last_seen'], $r['last_xp_gain']);
    if ($ts > 0) $derivedHourly[(int)date('G', $ts)]++;
}
foreach ($navRows as $r) {
    $ck = $r['server'] . '|' . $r['channel'];
    if (!isset($byChannel[$ck])) {
        $byChannel[$ck] = ['server' => $r['server'], 'channel' => $r['channel'], 'msgcount' => 0, 'xp' => 0, 'users' => [], 'max_level' => 0];
    }
    $byChannel[$ck]['msgcount'] += $r['msgcount'];
    $byChannel[$ck]['xp'] += $r['xp'];
    $byChannel[$ck]['users'][strtolower($r['nick'])] = true;
    $byChannel[$ck]['max_level'] = max($byChannel[$ck]['max_level'], $r['level']);
}
if ($isScoped) {
    $scopedHourly = array_fill(0, 24, 0);
    foreach ($viewRows as $r) foreach ($r['hours'] as $h => $v) $scopedHourly[$h] += $v;
    $hourly = array_sum($scopedHourly) > 0 ? $scopedHourly : $derivedHourly;
}
$hourlyFromData = $hourly !== null && array_sum($hourly) > 0;
if (!$hourlyFromData) $hourly = $derivedHourly;
$maxHour = max(1, max($hourly));

// Top írók (szűrve vagy összesítve)
if ($isScoped) {
    $topWriters = [];
    foreach ($viewRows as $r) {
        $topWriters[] = ['nick' => $r['nick'], 'msgcount' => $r['msgcount'], 'xp' => $r['xp'],
            'level' => $r['level'], 'last_seen' => $r['last_seen'], 'channels' => [$r['server'] . '|' . $r['channel'] => true]];
    }
    // ugyanaz a nick egy scope-ban egy sor legyen
    $merged = [];
    foreach ($topWriters as $u) {
        $k = strtolower($u['nick']);
        if (!isset($merged[$k])) { $merged[$k] = $u; continue; }
        $merged[$k]['msgcount'] += $u['msgcount'];
        $merged[$k]['xp'] += $u['xp'];
        $merged[$k]['level'] = max($merged[$k]['level'], $u['level']);
        $merged[$k]['last_seen'] = max($merged[$k]['last_seen'], $u['last_seen']);
    }
    $topWriters = array_values($merged);
} else {
    $topWriters = array_values($byNick);
}
usort($topWriters, fn($a, $b) => [$b['msgcount'], $b['xp']] <=> [$a['msgcount'], $a['xp']]);
$topWriters = array_slice($topWriters, 0, 20);
$maxWriterMsgs = $topWriters ? max(1, $topWriters[0]['msgcount']) : 1;

$channels = array_values($byChannel);
usort($channels, fn($a, $b) => $b['msgcount'] <=> $a['msgcount']);
$maxChanMsgs = $channels ? max(1, $channels[0]['msgcount']) : 1;

// Szintek eloszlása (felhasználónként max szint)
$levelDist = [];
foreach ($byNick as $u) $levelDist[$u['level']] = ($levelDist[$u['level']] ?? 0) + 1;
ksort($levelDist);
$maxLevelCount = $levelDist ? max($levelDist) : 1;

$fmt = fn($n) => number_format((int)$n, 0, ',', ' ');
$medals = ['🥇', '🥈', '🥉'];

site_header(t('stats_title'), 'stats');
?>
<style>
.hour-chart{display:grid;grid-template-columns:repeat(24,1fr);gap:3px;align-items:end;height:170px;margin-top:10px}
.hour-col{display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%;min-width:0}
.hour-val{font-size:.68rem;color:var(--muted);margin-bottom:3px}
.hour-bar{width:100%;max-width:26px;background:linear-gradient(180deg,var(--accent),var(--accent2));border-radius:5px 5px 0 0;min-height:2px}
.hour-lab{font-size:.65rem;color:var(--muted);margin-top:5px}
.chan-filter{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 16px}
.chan-filter a{border:1px solid var(--border);background:var(--card);color:var(--muted);padding:5px 13px;border-radius:999px;font-size:.9rem;font-family:ui-monospace,Menlo,Consolas,monospace}
.chan-filter a:hover{color:var(--text);text-decoration:none}
.chan-filter a.active{background:linear-gradient(135deg,var(--accent),var(--accent2));color:#fff;border-color:transparent;font-weight:700}
.rank-cell{font-weight:800;color:var(--muted)}
tr.top1 td{background:rgba(255,193,7,.08)}
@media(max-width:640px){.hour-chart{height:130px;gap:2px}.hour-val{display:none}.hour-lab{font-size:.55rem}}
.social-wrap{position:relative}
#socialGraph{width:100%;height:520px;display:block;touch-action:none;cursor:grab}
@media(max-width:640px){#socialGraph{height:420px}}
.social-tip{position:absolute;pointer-events:none;background:var(--card);color:var(--text);border:1px solid var(--border);border-radius:10px;padding:8px 11px;font-size:.85rem;box-shadow:0 6px 24px rgba(0,0,0,.25);opacity:0;transition:opacity .12s;z-index:5;max-width:260px}
.social-legend{display:flex;flex-wrap:wrap;gap:6px 14px;margin-top:10px;font-size:.88rem;color:var(--muted)}
</style>

<section class="hero">
  <h1><?= t('stats_hero') ?></h1>
  <p class="lead"><?= e(t('stats_lead')) ?></p>
  <?php if ($isScoped): ?>
  <p class="lead"><strong><?= e($filterServer) ?> <?= e($filterChannel) ?></strong></p>
  <?php endif; ?>
  <?php if ($rows): ?>
  <p class="muted"><?= e(t('data_updated')) ?>: <?= e($generatedAt ? date('Y-m-d H:i:s', $generatedAt) : date('Y-m-d H:i:s')) ?>
    (<?= e(t('source')) ?>: <code><?= e($source) ?></code>)</p>
  <?php endif; ?>
</section>

<?php if (!$rows): ?>
  <div class="card"><h3><?= e(t('stats_title')) ?></h3><p><?= e(t('no_data')) ?></p></div>
<?php else: ?>

<div class="stats" style="margin-top:10px">
  <div class="stat"><div class="k"><?= e(t('total_messages')) ?></div><div class="v"><?= $fmt($totalMsgs) ?></div></div>
  <div class="stat"><div class="k"><?= e(t('total_xp')) ?></div><div class="v"><?= $fmt($totalXp) ?></div></div>
  <div class="stat"><div class="k"><?= e(t('active_users')) ?></div><div class="v"><?= $fmt(count($byNick)) ?></div></div>
  <div class="stat"><div class="k"><?= e(t('channels')) ?></div><div class="v"><?= $fmt(count($byChannel)) ?></div></div>
  <div class="stat"><div class="k"><?= e(t('max_level')) ?></div><div class="v"><?= $fmt($maxLevel) ?></div></div>
</div>


<?php if (!$isScoped): ?>
<h2 class="section">🕸️ <?= e(t('social_h')) ?></h2>
<p class="section-sub"><?= e(t('social_sub')) ?></p>
<div class="card social-wrap">
  <canvas id="socialGraph" role="img" aria-label="<?= e(t('social_h')) ?>"></canvas>
  <div class="social-tip" id="socialTip"></div>
  <?php if (!$socialLinks): ?>
  <p class="muted" style="margin:8px 0 0"><?= e(t('social_empty')) ?></p>
  <?php endif; ?>
  <?php if ($socialLinks): ?>
  <div class="social-legend">
    <?php foreach (array_slice($socialLinks, 0, 8) as $l): ?>
    <span>💬 <strong><?= e($l['from']) ?></strong> → <strong><?= e($l['to']) ?></strong> (<?= $fmt($l['count'] ?? 0) ?>)</span>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
<script>
(function(){
  var nodes = <?= json_encode(array_map(fn($n) => [
      'nick' => (string)$n['nick'], 'messages' => (int)($n['messages'] ?? 0),
      'emoji' => (int)($n['emoji_total'] ?? 0), 'topEmoji' => (string)($n['top_emoji'] ?? ''),
  ], $socialNodes), JSON_UNESCAPED_UNICODE) ?>;
  var links = <?= json_encode(array_map(fn($l) => [
      'from' => (string)$l['from'], 'to' => (string)$l['to'], 'count' => (int)($l['count'] ?? 0),
  ], $socialLinks), JSON_UNESCAPED_UNICODE) ?>;
  var labels = {messages: <?= json_encode(t('messages')) ?>, emoji: <?= json_encode(t('emoji_used')) ?>};
  var canvas = document.getElementById('socialGraph');
  if (!canvas || !nodes.length) return;
  var tip = document.getElementById('socialTip');
  var ctx = canvas.getContext('2d');
  var byNick = {};
  nodes.forEach(function(n, i){ byNick[n.nick.toLowerCase()] = n; n.i = i; });
  links = links.filter(function(l){ return byNick[l.from.toLowerCase()] && byNick[l.to.toLowerCase()]; });
  var maxMsg = Math.max.apply(null, nodes.map(function(n){ return n.messages; }).concat([1]));
  var maxLink = Math.max.apply(null, links.map(function(l){ return l.count; }).concat([1]));
  var W = 0, H = 0, hover = null, selected = null, drag = null;

  function theme(){
    var cs = getComputedStyle(document.documentElement);
    return {
      text: cs.getPropertyValue('--text').trim() || '#eee',
      muted: cs.getPropertyValue('--muted').trim() || '#999',
      accent: cs.getPropertyValue('--accent').trim() || '#7c5cff',
      accent2: cs.getPropertyValue('--accent2').trim() || '#00c2ff',
      border: cs.getPropertyValue('--border').trim() || '#444'
    };
  }
  function resize(){
    var r = canvas.getBoundingClientRect(), dpr = window.devicePixelRatio || 1;
    W = r.width; H = r.height;
    canvas.width = W * dpr; canvas.height = H * dpr;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    nodes.forEach(function(n, i){
      if (n.x === undefined) {
        var a = (i / nodes.length) * Math.PI * 2;
        var rad = Math.min(W, H) * (0.18 + 0.24 * ((i * 37) % 10) / 10);
        n.x = W/2 + Math.cos(a) * rad * 1.35;
        n.y = H/2 + Math.sin(a) * rad;
        n.vx = 0; n.vy = 0;
      }
      n.r = 7 + 17 * Math.sqrt(n.messages / maxMsg);
    });
  }
  function step(){
    var i, j, a, b, dx, dy, d, f;
    for (i = 0; i < nodes.length; i++) for (j = i + 1; j < nodes.length; j++) {
      a = nodes[i]; b = nodes[j];
      dx = a.x - b.x; dy = a.y - b.y; d = Math.max(24, Math.hypot(dx, dy));
      f = 2600 / (d * d);
      a.vx += dx / d * f; a.vy += dy / d * f;
      b.vx -= dx / d * f; b.vy -= dy / d * f;
    }
    links.forEach(function(l){
      a = byNick[l.from.toLowerCase()]; b = byNick[l.to.toLowerCase()];
      dx = b.x - a.x; dy = b.y - a.y; d = Math.max(1, Math.hypot(dx, dy));
      f = (d - 130) * 0.004 * (1 + l.count / maxLink);
      a.vx += dx / d * f; a.vy += dy / d * f;
      b.vx -= dx / d * f; b.vy -= dy / d * f;
    });
    nodes.forEach(function(n){
      n.vx += (W/2 - n.x) * 0.0016; n.vy += (H/2 - n.y) * 0.0016;
      if (drag !== n) { n.x += n.vx; n.y += n.vy; }
      n.vx *= 0.86; n.vy *= 0.86;
      n.x = Math.max(n.r + 4, Math.min(W - n.r - 4, n.x));
      n.y = Math.max(n.r + 4, Math.min(H - n.r - 4, n.y));
    });
  }
  function draw(){
    var th = theme();
    ctx.clearRect(0, 0, W, H);
    var focus = hover || selected;
    links.forEach(function(l){
      var a = byNick[l.from.toLowerCase()], b = byNick[l.to.toLowerCase()];
      var active = !focus || focus === a || focus === b;
      ctx.strokeStyle = th.accent;
      ctx.globalAlpha = active ? 0.25 + 0.6 * (l.count / maxLink) : 0.05;
      ctx.lineWidth = 1 + 5 * (l.count / maxLink);
      ctx.beginPath(); ctx.moveTo(a.x, a.y); ctx.lineTo(b.x, b.y); ctx.stroke();
      if (active && l.count > 0) {
        ctx.globalAlpha = 0.9; ctx.fillStyle = th.muted;
        ctx.font = '11px system-ui, sans-serif'; ctx.textAlign = 'center';
        ctx.fillText(String(l.count), (a.x + b.x) / 2, (a.y + b.y) / 2 - 4);
      }
    });
    ctx.globalAlpha = 1;
    nodes.forEach(function(n){
      var active = !focus || focus === n || links.some(function(l){
        return (l.from.toLowerCase() === focus.nick.toLowerCase() && l.to.toLowerCase() === n.nick.toLowerCase())
            || (l.to.toLowerCase() === focus.nick.toLowerCase() && l.from.toLowerCase() === n.nick.toLowerCase());
      });
      var g = ctx.createRadialGradient(n.x - n.r/3, n.y - n.r/3, 2, n.x, n.y, n.r);
      g.addColorStop(0, th.accent2); g.addColorStop(1, th.accent);
      ctx.globalAlpha = active ? 1 : 0.25;
      ctx.fillStyle = g;
      ctx.beginPath(); ctx.arc(n.x, n.y, n.r, 0, Math.PI * 2); ctx.fill();
      if (focus === n) { ctx.strokeStyle = th.text; ctx.lineWidth = 2; ctx.stroke(); }
      ctx.fillStyle = th.text;
      ctx.font = (n.r > 15 ? 'bold 13px' : '12px') + ' system-ui, sans-serif';
      ctx.textAlign = 'center';
      ctx.fillText(n.nick + (n.topEmoji ? ' ' + n.topEmoji : ''), n.x, n.y + n.r + 15);
    });
    ctx.globalAlpha = 1;
  }
  function loop(){ step(); draw(); requestAnimationFrame(loop); }
  function pick(ev){
    var r = canvas.getBoundingClientRect();
    var x = ev.clientX - r.left, y = ev.clientY - r.top, best = null, bd = 1e9;
    nodes.forEach(function(n){
      var d = Math.hypot(n.x - x, n.y - y);
      if (d < Math.max(n.r + 8, 22) && d < bd) { bd = d; best = n; }
    });
    return {node: best, x: x, y: y};
  }
  function showTip(n, x, y){
    if (!n) { tip.style.opacity = 0; return; }
    var rel = links.filter(function(l){
      return l.from.toLowerCase() === n.nick.toLowerCase() || l.to.toLowerCase() === n.nick.toLowerCase();
    }).sort(function(a, b){ return b.count - a.count; }).slice(0, 5)
      .map(function(l){ return l.from + ' → ' + l.to + ' (' + l.count + ')'; }).join('<br>');
    tip.innerHTML = '<strong></strong><br>' + labels.messages + ': ' + n.messages
      + '<br>' + labels.emoji + ': ' + n.emoji + (n.topEmoji ? ' ' + n.topEmoji : '')
      + (rel ? '<br>' + rel : '');
    tip.querySelector('strong').textContent = n.nick;
    tip.style.left = Math.min(x + 14, W - 200) + 'px';
    tip.style.top = (y + 14) + 'px';
    tip.style.opacity = 1;
  }
  canvas.addEventListener('pointermove', function(ev){
    var p = pick(ev);
    if (drag) { drag.x = p.x; drag.y = p.y; drag.vx = 0; drag.vy = 0; }
    hover = p.node;
    canvas.style.cursor = hover ? 'pointer' : 'grab';
    showTip(hover, p.x, p.y);
  });
  canvas.addEventListener('pointerdown', function(ev){
    var p = pick(ev);
    drag = p.node; selected = p.node;
    if (drag) canvas.setPointerCapture(ev.pointerId);
    showTip(selected, p.x, p.y);
  });
  canvas.addEventListener('pointerup', function(){ drag = null; });
  canvas.addEventListener('pointerleave', function(){ hover = null; tip.style.opacity = 0; });
  window.addEventListener('resize', resize);
  resize(); loop();
})();
</script>
<?php endif; ?>

<h2 class="section">🏆 <?= e(t('top_writers')) ?></h2>
<p class="section-sub"><?= $isScoped
    ? e(sprintf(t('top_writers_chan_sub'), trim($filterServer . ' ' . $filterChannel)))
    : e(t('top_writers_sub')) ?></p>

<div class="chan-filter">
  <a href="<?= e(lang_url('/stats')) ?>"<?= !$isScoped ? ' class="active"' : '' ?>><?= e(t('all_channels')) ?></a>
  <?php foreach (array_slice($channels, 0, 12) as $c): ?>
  <a href="<?= e(stats_url($c['server'], $c['channel'])) ?>"<?= ($filterChannel === $c['channel'] && $filterServer === $c['server']) ? ' class="active"' : '' ?>><?= e($c['server']) ?> <?= e($c['channel']) ?></a>
  <?php endforeach; ?>
</div>

<div class="card">
  <?php foreach (array_slice($topWriters, 0, 10) as $i => $u): ?>
  <div class="bar-row">
    <span><?= $medals[$i] ?? ($i + 1) . '.' ?> <?= e($u['nick']) ?></span>
    <span class="bar-track"><span class="bar-fill" style="display:block;width:<?= max(2, round(100 * $u['msgcount'] / $maxWriterMsgs)) ?>%"></span></span>
    <span class="muted"><?= $fmt($u['msgcount']) ?></span>
  </div>
  <?php endforeach; ?>
</div>

<div class="table-wrap" style="margin-top:16px"><table>
  <thead><tr>
    <th><?= e(t('rank')) ?></th><th><?= e(t('nick')) ?></th><th><?= e(t('messages')) ?></th>
    <th><?= e(t('xp')) ?></th><th><?= e(t('level')) ?></th><th><?= e(t('chan_count')) ?></th><th><?= e(t('last_seen')) ?></th>
  </tr></thead>
  <tbody>
  <?php foreach ($topWriters as $i => $u): ?>
    <tr<?= $i === 0 ? ' class="top1"' : '' ?>>
      <td class="rank-cell"><?= $medals[$i] ?? ($i + 1) ?></td>
      <td><strong><?= e($u['nick']) ?></strong></td>
      <td><?= $fmt($u['msgcount']) ?></td>
      <td><?= $fmt($u['xp']) ?></td>
      <td><?= $fmt($u['level']) ?></td>
      <td><?= $fmt(count($u['channels'])) ?></td>
      <td class="muted"><?= $u['last_seen'] > 0 ? e(date('Y-m-d H:i', $u['last_seen'])) : e(t('never')) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>

<h2 class="section">#️⃣ <?= e(t('channels_h')) ?></h2>
<p class="section-sub"><?= e(t('channels_sub')) ?></p>
<div class="card">
  <?php foreach (array_slice($channels, 0, 12) as $c): ?>
  <div class="bar-row">
    <span><a href="<?= e(stats_url($c['server'], $c['channel'])) ?>"><?= e($c['server']) ?> <?= e($c['channel']) ?></a></span>
    <span class="bar-track"><span class="bar-fill" style="display:block;width:<?= max(2, round(100 * $c['msgcount'] / $maxChanMsgs)) ?>%"></span></span>
    <span class="muted"><?= $fmt($c['msgcount']) ?></span>
  </div>
  <?php endforeach; ?>
</div>
<div class="table-wrap" style="margin-top:16px"><table>
  <thead><tr>
    <th><?= e(t('channel')) ?></th><th><?= e(t('messages')) ?></th><th><?= e(t('xp')) ?></th>
    <th><?= e(t('users')) ?></th><th><?= e(t('max_level')) ?></th>
  </tr></thead>
  <tbody>
  <?php foreach ($channels as $c): ?>
    <tr>
      <td><a href="<?= e(stats_url($c['server'], $c['channel'])) ?>"><strong><?= e($c['server']) ?> <?= e($c['channel']) ?></strong></a></td>
      <td><?= $fmt($c['msgcount']) ?></td>
      <td><?= $fmt($c['xp']) ?></td>
      <td><?= $fmt(count($c['users'])) ?></td>
      <td><?= $fmt($c['max_level']) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>

<h2 class="section">🕐 <?= e(t('hourly_h')) ?></h2>
<p class="section-sub"><?= e(t('hourly_sub')) ?><?php if (!$hourlyFromData): ?> <?= e(t('hourly_note')) ?><?php endif; ?></p>
<div class="card">
  <div class="hour-chart" role="img" aria-label="<?= e(t('hourly_h')) ?>">
    <?php for ($h = 0; $h < 24; $h++): ?>
    <div class="hour-col" title="<?= sprintf('%02d:00', $h) ?> — <?= $fmt($hourly[$h]) ?>">
      <span class="hour-val"><?= $hourly[$h] > 0 ? $fmt($hourly[$h]) : '' ?></span>
      <span class="hour-bar" style="height:<?= max(2, round(100 * $hourly[$h] / $maxHour)) ?>%"></span>
      <span class="hour-lab"><?= $h ?></span>
    </div>
    <?php endfor; ?>
  </div>
</div>

<h2 class="section">⭐ <?= e(t('levels_h')) ?></h2>
<p class="section-sub"><?= e(t('levels_sub')) ?></p>
<div class="card">
  <?php foreach ($levelDist as $lvl => $cnt): ?>
  <div class="bar-row">
    <span><?= e(sprintf(t('level_n'), $lvl)) ?></span>
    <span class="bar-track"><span class="bar-fill" style="display:block;width:<?= max(2, round(100 * $cnt / $maxLevelCount)) ?>%"></span></span>
    <span class="muted"><?= $fmt($cnt) ?> <?= e(t('users_count')) ?></span>
  </div>
  <?php endforeach; ?>
</div>

<?php endif; ?>
<?php site_footer(); ?>
