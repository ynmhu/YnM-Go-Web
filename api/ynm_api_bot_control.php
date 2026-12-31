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

// api/ynm_api_bot_control.php
// Csak owner szerepkör használhatja
if ($_SESSION['role'] !== 'owner') {
    error_log("Access denied - not owner");
    jsonResponse(['success' => false, 'error' => t('api_bot_control_owner')], 403);
}

// Ellenőrizd van-e API token
if (!isset($_SESSION['api_token'])) {
    error_log("No API token in session");
    jsonResponse(['success' => false, 'error' => t('api_no_token_relogin')], 401);
}

$command = $_POST['command'] ?? '';

if (empty($command)) {
    jsonResponse(['success' => false, 'error' => t('api_command_required')], 400);
}

try {
    // Bot API hívás a config.php-ből
    $botApiUrl = BOT_API_URL . '/control';
    
    $ch = curl_init($botApiUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode(['command' => $command]),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $_SESSION['api_token'],
            'X-Username: ' . ($_SESSION['username'] ?? 'system'),
            'X-YnM-Service-Token: ' . (defined('YNM_PANEL_SERVICE_TOKEN') ? YNM_PANEL_SERVICE_TOKEN : '')
        ],
        CURLOPT_TIMEOUT => 5,
        CURLOPT_CONNECTTIMEOUT => 3,
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    error_log("Bot API response: HTTP $httpCode - $response");
    
    if ($httpCode === 200) {
        $result = json_decode($response, true);
        logActivity('🔄 BOT CONTROL', "Command: {$command}");
        
        jsonResponse([
            'success' => true,
            'message' => $result['message'] ?? 'Command executed',
            'command' => $command,
            'data' => $result['data'] ?? null
        ]);
    } else {
        if ($error) {
            logActivity('❌ BOT CONTROL FAILED', "Command: {$command}, Error: {$error}");
            jsonResponse(['success' => false, 'error' => t('api_bot_conn_failed_prefix') . $error], 503);
        }
        
        logActivity('❌ BOT CONTROL ERROR', "Command: {$command}, HTTP: {$httpCode}");
        jsonResponse(
	  ['success' => false, 'error' => t('api_bot_api_error_prefix') . $httpCode, 'response' => $response],
	  $httpCode ?: 500
	);
    }
    
} catch (Exception $e) {
    error_log("Bot control error: " . $e->getMessage());
    logActivity('❌ BOT CONTROL EXCEPTION', "Command: {$command}, Error: " . $e->getMessage());
    jsonResponse(['success' => false, 'error' => t('api_failed_prefix') . $e->getMessage()], 500);
}
