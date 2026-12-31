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


// api/bot_stats_api.php

switch ($action) {
    case 'bot_stats':
        try {
            $result = callBotAPI('GET', '/bot-stats');
            
            if ($result && isset($result['success']) && $result['success']) {
                jsonResponse([
                    'success' => true,
                    'stats' => $result['stats'],
                    'server_uptime' => $result['stats']['server_uptime'] ?? '0d 0h 0m',
                    'network_traffic' => $result['stats']['network_traffic'] ?? '↑ 0.0 MB ↓ 0.0 MB'
                ]);
				} else {
					jsonResponse([
						'success' => true,
						'stats' => [
							'connected' => 0,
							'nick' => '',
							'server' => '',
							'server_uptime' => '0d 0h 0m',
							'network_traffic' => '↑ 0.0 MB ↓ 0.0 MB',
							'last_updated' => date('Y-m-d H:i:s'),
						],
						'warning' => $result['error'] ?? 'Failed to fetch bot stats'
					], 200);
				}
		} catch (Exception $e) {
			jsonResponse([
				'success' => true,
				'stats' => [
					'connected' => 0,
					'nick' => '',
					'server' => '',
					'server_uptime' => '0d 0h 0m',
					'network_traffic' => '↑ 0.0 MB ↓ 0.0 MB',
					'last_updated' => date('Y-m-d H:i:s'),
				],
				'warning' => t('api_bot_api_error_prefix') . $e->getMessage()
			], 200);
		}
        break;
        
    default:
        jsonResponse([
            'success' => false,
            'error' => t('api_unknown_bot_stats')
        ], 400);
}
?>
