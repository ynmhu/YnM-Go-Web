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

// Web Help buborék publikus végpont (Márkus, 2026-12-31).
// Csak proxy a bot localhost API-jához: honeypot + IP-hash alapú
// rate limit itt van, IP/telefonszám a bot felé nem megy tovább,
// IRC-n/WhatsAppon/logban nem jelenik meg.
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function wh_out(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function wh_bot(string $method, string $path, ?array $body = null): array {
    $ctx = stream_context_create(['http' => [
        'method' => $method,
        'timeout' => 5,
        'ignore_errors' => true,
        'header' => "Content-Type: application/json\r\nAccept: application/json\r\n",
        'content' => $body === null ? '' : json_encode($body, JSON_UNESCAPED_UNICODE),
    ]]);
    $raw = @file_get_contents('http://127.0.0.1:4466/api/web-help' . $path, false, $ctx);
    $status = 0;
    foreach ($http_response_header ?? [] as $h) {
        if (preg_match('#^HTTP/\S+\s+(\d+)#', $h, $m)) $status = (int)$m[1];
    }
    $data = $raw === false ? null : json_decode($raw, true);
    return [$status, is_array($data) ? $data : null];
}

// IP-hash rate limit: 10 üzenet/perc, 100/nap egy IP-hashről.
// Csak hash + időpontok tárolódnak ideiglenes fájlban.
function wh_rate_ok(): bool {
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    if ($ip === '') return true;
    $hash = hash('sha256', 'ynm-webhelp|' . $ip);
    $file = sys_get_temp_dir() . '/ynm-webhelp-rate.json';
    $fh = @fopen($file, 'c+');
    if ($fh === false) return true;
    flock($fh, LOCK_EX);
    $raw = stream_get_contents($fh);
    $all = json_decode((string)$raw, true);
    if (!is_array($all)) $all = [];
    $now = time();
    foreach ($all as $k => $times) {
        $times = array_values(array_filter((array)$times, fn($t) => $now - (int)$t < 86400));
        if ($times) $all[$k] = $times; else unset($all[$k]);
    }
    $mine = $all[$hash] ?? [];
    $lastMin = count(array_filter($mine, fn($t) => $now - (int)$t < 60));
    $ok = $lastMin < 10 && count($mine) < 100;
    if ($ok) {
        $mine[] = $now;
        $all[$hash] = $mine;
    }
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($all));
    flock($fh, LOCK_UN);
    fclose($fh);
    return $ok;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $token = (string)($_GET['token'] ?? '');
    $after = (int)($_GET['after'] ?? 0);
    if ($token === '' || strlen($token) > 128) {
        wh_out(['success' => true, 'found' => false, 'expired' => false, 'code' => '', 'messages' => []]);
    }
    [$status, $data] = wh_bot('GET', '/messages?token=' . urlencode($token) . '&after=' . $after);
    if ($data === null) wh_out(['success' => false, 'error' => 'bot_down'], 502);
    wh_out($data, $status > 0 ? $status : 200);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    wh_out(['success' => false, 'error' => 'method'], 405);
}

$in = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($in)) wh_out(['success' => false, 'error' => 'bad_request'], 400);

// Honeypot: ember nem tölti ki a rejtett mezőt. Spamnek csendes
// sikert adunk vissza, üzenet nem megy tovább.
if (trim((string)($in['website'] ?? '')) !== '') {
    wh_out(['success' => true, 'code' => '', 'token' => '', 'messages' => []]);
}

$message = trim((string)($in['message'] ?? ''));
$name = trim((string)($in['name'] ?? ''));
$lang = strtolower(trim((string)($in['lang'] ?? 'en')));
if (!in_array($lang, ['hu', 'ro', 'en', 'ru', 'de'], true)) $lang = 'en';
$wh_len = fn(string $v): int => (int)preg_match_all('/./us', $v);
if ($message === '' || $wh_len($message) > 500 || $wh_len($name) > 40) {
    wh_out(['success' => false, 'error' => 'invalid'], 400);
}
if (!wh_rate_ok()) {
    wh_out(['success' => false, 'error' => 'rate_limit'], 429);
}

[$status, $data] = wh_bot('POST', '/message', [
    'token' => substr((string)($in['token'] ?? ''), 0, 128),
    'name' => $name,
    'lang' => $lang,
    'message' => $message,
]);
if ($data === null) wh_out(['success' => false, 'error' => 'bot_down'], 502);
wh_out($data, $status > 0 ? $status : 200);
