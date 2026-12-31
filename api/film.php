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

// YnM film kérések JSON — api.ynm.hu/film/requests
// PIN csak függőben lévő kérésnél látszik (Márkus szabálya).
require_once __DIR__ . '/../inc/lang.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') { http_response_code(204); exit; }
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => t('api_get_only')]);
    exit;
}
try {
    $pdo = new PDO('sqlite:/home/ynm/YnM-Go/data/movies.db', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $limit = max(1, min(100, (int)($_GET['limit'] ?? 50)));
    $offset = max(0, (int)($_GET['offset'] ?? 0));
    $pending = $pdo->query("SELECT title, year, requested_by, upload_date, pin
        FROM movies WHERE status != 'Igen' ORDER BY id DESC")->fetchAll();
    $doneTotal = (int)$pdo->query("SELECT COUNT(*) FROM movies WHERE status = 'Igen'")->fetchColumn();
    $stmt = $pdo->prepare("SELECT title, year, requested_by, upload_date, completed_date
        FROM movies WHERE status = 'Igen' ORDER BY id DESC LIMIT :lim OFFSET :off");
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
    $stmt->execute();
    echo json_encode([
        'success' => true,
        'pending_count' => count($pending),
        'completed_count' => $doneTotal,
        'pending' => $pending,
        'completed' => $stmt->fetchAll(),
        'limit' => $limit,
        'offset' => $offset,
        'page' => 'https://ynm-go.ynm.hu/keresek',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode(['success' => false, 'error' => t('api_film_unavailable')]);
}
