<?php
// inc/ynmwhatsapp.php - WhatsApp owner console (CSAK owner).
// QR párosítás a WhatsApp integrációhoz: a QR kód csak owner
// kattintásra készül, csak owner sessionnel érhető el, nem
// logolódik és nem cache-elődik.
declare(strict_types=1);
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

$role = strtolower((string)($_SESSION['role'] ?? ''));
if ($role !== 'owner' || empty($_SESSION['username'])) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    echo "Access denied. WhatsApp console csak owner joggal érhető el.";
    exit;
}
header('Cache-Control: no-store');

if (empty($_SESSION['wa_csrf'])) {
    $_SESSION['wa_csrf'] = bin2hex(random_bytes(16));
}

// API proxy: session tokennel, service-token fallback NÉLKÜL,
// válasz (QR) logolása nélkül.
function waConsoleAPI(string $method, ?array $data = null): ?array {
    $token = $_SESSION['api_token'] ?? null;
    if (empty($token)) return null;
    $ch = curl_init(rtrim(BOT_API_URL, '/') . '/whatsapp/console');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_TIMEOUT, 35);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    $headers = ['Content-Type: application/json', 'Authorization: Bearer ' . $token];
    if ($data !== null) {
        $json = json_encode($data);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
        $headers[] = 'Content-Length: ' . strlen($json);
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $response = curl_exec($ch);
    curl_close($ch);
    if ($response === false) return null;
    $decoded = json_decode($response, true);
    return is_array($decoded) ? $decoded : null;
}

$action = $_GET['action'] ?? '';
if ($action === 'status' || $action === 'pair' || $action === 'connect' || $action === 'disconnect') {
    header('Content-Type: application/json; charset=utf-8');
    if ($action !== 'status') {
        $body = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($body) || !hash_equals((string)$_SESSION['wa_csrf'], (string)($body['csrf'] ?? ''))) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'CSRF hiba']);
            exit;
        }
        $result = waConsoleAPI('POST', ['action' => $action]);
    } else {
        $result = waConsoleAPI('GET');
    }
    echo json_encode($result ?? ['success' => false, 'error' => 'Bot API nem érhető el']);
    exit;
}
?>
<div class="page-header"><h2>📱 WhatsApp Console <span class="badge bg-danger">OWNER</span></h2></div>
<p class="text-muted">WhatsApp integráció párosítása és session kezelése. Ez az oldal csak owner joggal látható.
A QR kód csak a <b>QR párosítás indítása</b> gombra kattintva készül el, telefonnal kell beolvasni
(WhatsApp → Beállítások → Kapcsolt eszközök → Eszköz kapcsolása). A config és a session privát, nem kerül ki.</p>
<div class="card mb-3"><div class="card-body">
  <div id="waStatus" class="mb-3">Állapot betöltése…</div>
  <div class="d-flex flex-wrap gap-2">
    <button type="button" class="btn btn-success" id="waPairBtn">📷 QR párosítás indítása</button>
    <button type="button" class="btn btn-primary" id="waConnectBtn">🔌 Csatlakozás</button>
    <button type="button" class="btn btn-outline-danger" id="waDisconnectBtn">⛔ Leválasztás</button>
    <button type="button" class="btn btn-outline-secondary" id="waRefreshBtn">↻ Állapot frissítése</button>
  </div>
  <div id="waQrBox" class="mt-3" style="display:none">
    <p><b>Olvasd be telefonnal:</b> <span id="waQrExpiry" class="text-muted"></span></p>
    <img id="waQrImg" alt="WhatsApp QR párosító kód" width="320" height="320"
         style="background:#fff;padding:12px;border-radius:12px;max-width:100%;height:auto">
  </div>
  <div id="waMsg" class="mt-3"></div>
</div></div>
<input type="hidden" id="waCsrf" value="<?= htmlspecialchars((string)$_SESSION['wa_csrf'], ENT_QUOTES, 'UTF-8') ?>">
