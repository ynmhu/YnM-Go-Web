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

// api/api.php - API Router és központi endpoint
ini_set('display_errors', 0); // API-n NE!
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

// session_start az auth.php-ban történik (YNM_ADMIN_SESSION), itt nem indítjuk el előbb

require_once '../config.php';
require_once '../auth.php';
require_once __DIR__ . '/../inc/lang.php';
ynm_lang();

header('Content-Type: application/json');
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$allowed = [
  'https://ynm.hu',
  'https://ynm-go.ynm.hu',
  'https://bot.ynm.hu',
];

if ($origin && in_array($origin, $allowed, true)) {
  header("Access-Control-Allow-Origin: $origin");
  header('Access-Control-Allow-Credentials: true');
}
header('Vary: Origin');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');


// OPTIONS request kezelése (CORS preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Action paraméter
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// JSON input kezelése
$input = json_decode(file_get_contents('php://input'), true);
if ($input && is_array($input)) {
    $_POST = array_merge($_POST, $input);
    if (isset($input['action'])) {
        $action = $input['action'];
    }
}

// Router
switch ($action) {
    
    // ===== AUTH MŰVELETEK =====
    // ===== API TOKEN HELYREÁLLÍTÁS =====
    // Ha panel és bot szétválik (port/token elcsúszik), a bot által
    // generált API tokennel helyreállítható a kapcsolat. A token
    // önmagában NEM ad sessiont: csak a panel secret szinkronizálódik,
    // utána normál owner login / OAuth kell. Token nem logolódik.
    case 'token_recovery': {
        $token = trim((string)($_POST['api_token'] ?? ''));
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $rlFile = sys_get_temp_dir() . '/ynm_token_recovery_' . hash('sha256', $ip) . '.json';
        $now = time();
        $attempts = [];
        if (is_file($rlFile)) {
            $attempts = json_decode((string)@file_get_contents($rlFile), true) ?: [];
        }
        $attempts = array_values(array_filter($attempts, fn($t) => $now - (int)$t < 600));
        if (count($attempts) >= 5) {
            jsonResponse(['success' => false, 'message' => t('token_recovery_rate_limit')], 429);
        }
        $attempts[] = $now;
        @file_put_contents($rlFile, json_encode($attempts), LOCK_EX);
        if ($token === '' || strlen($token) < 16 || strlen($token) > 256) {
            jsonResponse(['success' => false, 'message' => t('token_recovery_invalid')], 400);
        }
        // Token ellenőrzése a bot ellen (multibot API, loopback).
        $ch = curl_init('http://127.0.0.1:4467/multibots');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_HTTPHEADER => ['X-YnM-Service-Token: ' . $token],
        ]);
        curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($code !== 200) {
            error_log('Token recovery failed from ' . $ip);
            jsonResponse(['success' => false, 'message' => t('token_recovery_rejected')], 401);
        }
        // Panel secret szinkron: token + bot API URL (4466) a config.php-ba.
        $cfgPath = __DIR__ . '/../config.php';
        $cfg = (string)@file_get_contents($cfgPath);
        $cfg2 = preg_replace("/(define\('BOT_API_SERVICE_TOKEN'\s*,\s*')[^']*(')/", '${1}' . $token . '${2}', $cfg, 1);
        $cfg2 = preg_replace("/(define\('BOT_API_URL'\s*,\s*')http:\/\/127\.0\.0\.1:\d+\/api(')/", '${1}http://127.0.0.1:4466/api${2}', $cfg2, 1);
        if ($cfg2 === null || $cfg2 === $cfg && strpos($cfg, $token) === false) {
            jsonResponse(['success' => false, 'message' => t('token_recovery_config_error')], 500);
        }
        if (@file_put_contents($cfgPath, $cfg2, LOCK_EX) === false) {
            jsonResponse(['success' => false, 'message' => t('token_recovery_config_error')], 500);
        }
        error_log('Token recovery OK from ' . $ip . ' (panel secret szinkronizálva, session nem készült)');
        jsonResponse(['success' => true, 'message' => t('token_recovery_success')]);
        break;
    }

    case 'login':
        $input = json_decode(file_get_contents('php://input'), true);
        $username = $input['username'] ?? '';
        $password = $input['password'] ?? '';
        
        if (empty($username) || empty($password)) {
            jsonResponse(['success' => false, 'message' => t('api_username_pw_required')], 400);
        }
        
        $result = login($username, $password);
        jsonResponse($result);
        break;
        
    case 'logout':
        $result = logout();
        jsonResponse($result);
        break;
        
    case 'check_session':
        jsonResponse([
            'success' => true,
            'logged_in' => isLoggedIn(),
            'username' => $_SESSION['username'] ?? null,
            'role' => $_SESSION['role'] ?? null,
            'email' => $_SESSION['email'] ?? null
        ]);
        break;
    
    // ===== RENDSZER IRÁNYÍTÓPULT =====
    // Márkus (2026-12-31): belépés előtt is látszik a panel nyitóoldalán.
    // Admin/owner teljes adatot kap; vendég szűrtet (nincs gépnév,
    // lemezútvonal, interfésznév), rövid cache-sel a bot védelmére.
    case 'system_stats': {
        $sysRole = strtolower((string)($_SESSION['role'] ?? ''));
        $sysIsAdmin = in_array($sysRole, ['admin', 'owner'], true)
            && !empty($_SESSION['username']) && $_SESSION['username'] !== 'Guest';
        $sysCacheFile = sys_get_temp_dir() . '/ynm_system_public.json';
        if (!$sysIsAdmin && is_file($sysCacheFile)) {
            $sysCached = json_decode((string)@file_get_contents($sysCacheFile), true);
            if (is_array($sysCached) && time() - (int)($sysCached['_cached_at'] ?? 0) < 4) {
                unset($sysCached['_cached_at']);
                jsonResponse($sysCached);
            }
        }
        $sysResult = callBotAPI('GET', '/system-stats');
        if (!is_array($sysResult) || !($sysResult['success'] ?? false)) {
            // Bot-restart alatti pillanatnyi kiesés: egy rövid újrapróba
            usleep(700000);
            $sysResult = callBotAPI('GET', '/system-stats');
        }
        if (!is_array($sysResult) || !($sysResult['success'] ?? false)) {
            if (!$sysIsAdmin && is_file($sysCacheFile)) {
                $sysCached = json_decode((string)@file_get_contents($sysCacheFile), true);
                if (is_array($sysCached) && time() - (int)($sysCached['_cached_at'] ?? 0) < 30) {
                    unset($sysCached['_cached_at']);
                    jsonResponse($sysCached);
                }
            }
            jsonResponse(['success' => false, 'error' => t('sys_error')], 502);
        }
        if (!$sysIsAdmin) {
            $sysResult['hostname'] = 'YnM-Go';
            if (!empty($sysResult['disks']) && is_array($sysResult['disks'])) {
                foreach ($sysResult['disks'] as $i => $d) {
                    $sysResult['disks'][$i]['path'] = 'Disk ' . ($i + 1);
                }
            }
            if (!empty($sysResult['interfaces']) && is_array($sysResult['interfaces'])) {
                foreach ($sysResult['interfaces'] as $i => $iface) {
                    $sysResult['interfaces'][$i]['name'] = 'Network ' . ($i + 1);
                }
            }
            $sysToCache = $sysResult;
            $sysToCache['_cached_at'] = time();
            @file_put_contents($sysCacheFile, json_encode($sysToCache), LOCK_EX);
        }
        jsonResponse($sysResult);
        break;
    }

    // ===== DASHBOARD =====
    case 'dashboard':
        requireAuth();
        include 'ynm_api_dashboard.php';
        break;
    
    // ===== USERS =====
    case 'users_list':
    case 'users_get':
    case 'users_add':
    case 'users_update':
    case 'users_delete':
        requirePageAccess('users');
        include 'ynm_api_users.php';
        break;
    
    // ===== CHANNELS =====
    case 'channels_list':
    case 'channels_list_full':
    case 'channels_detail':
    case 'channels_add':
    case 'channels_update':
    case 'channels_delete':
    case 'channels_stats':
    case 'channel_plugins_list':
    case 'channel_plugins_update':
        requirePageAccess('channels');
        include 'ynm_api_channels.php';
        break;

	// ===== CHANNELS MODE =====
	case 'channels_mode':
	case 'channels_mode_update':
	case 'channels_mode_reset':
	case 'channels_mode_stats':
		requirePageAccess('channels');
		include 'ynm_api_channels_mode.php';
		break;	
		
	// ===== CHANNELS BANS =====
	case 'channels_bans':
	case 'channels_ban_remove':
	case 'protection_get':
	case 'protection_save':
		requirePageAccess('channels');
		include 'ynm_api_channels_ban.php';
		break;
		
	// ===== CHANNELS TOPIC =====
	case 'channels_topic':
	case 'channels_topic_update':
		requirePageAccess('channels');
		include 'ynm_api_channels_topic.php';
		break;
    
    // ===== CHANNEL USERS =====
    case 'my_channels':
    case 'all_channels':
    case 'channel_users_list':
    case 'channel_users_add':
    case 'channel_users_update':
    case 'channel_users_delete':
    case 'channel_users_stats':
        requirePageAccess('channel_users');
        include 'ynm_api_users_channels.php';
        break;
    
    // ===== BOT CONTROL =====
    case 'bot_start':
        requireAuth();
        if (strtolower($_SESSION['role'] ?? '') !== 'owner') {
            jsonResponse(['success' => false, 'error' => t('api_bot_control_owner')], 403);
        }
        include 'ynm_api_bot_start.php';
        break;
    case 'bot_restart':
    case 'bot_status':
    case 'bot_reconnect':
    case 'bot_reload':
        requireAuth();
        if (strtolower($_SESSION['role'] ?? '') !== 'owner') {
            jsonResponse(['success' => false, 'error' => t('api_bot_control_owner')], 403);
        }
        $_POST['command'] = str_replace('bot_', '', $action);
        include 'ynm_api_bot_control.php';
        break;
    
    // ===== DATABASE (PASSWORDS) =====
    case 'database_list':
    case 'database_stats':
    case 'database_generate':
    case 'database_delete':
    case 'database_cleanup':
    case 'database_auto_cleanup':
    case 'database_check_expired':
    case 'database_increment_use':
    case 'database_delete_old_expired':
    case 'database_export':
    case 'database_info':
        requirePageAccess('database');
        include 'ynm_api_database.php';
        break;
    
		// ===== LOGS =====
		case 'logs_list':
		case 'logs_export':
		case 'logs_delete':
		case 'logs_stats':
		case 'logs_cleanup':  
		case 'logs_detail': 
		case 'logs_today':   
			requirePageAccess('logs');
			include 'ynm_api_logs.php';
			break;
    
		// ===== PROFILE =====
		case 'profile_get':
		case 'profile_update':
		case 'profile_upload_avatar':
		case 'profile_change_password':
		case 'profile_generate_password':
		case 'profile_activity':
		case 'profile_channels':
		case 'profile_stats':
			requireAuth();
			include 'ynm_api_profile.php';
			break;
    
    // ===== SYSTEM STATUS =====
    case 'status':
        jsonResponse([
            'success' => true,
            'status' => 'online',
            'timestamp' => date('Y-m-d H:i:s'),
            'version' => '3.1.0',
            'api_mode' => 'bot_api',
            'bot_api_url' => defined('BOT_API_URL') ? BOT_API_URL : 'not configured'
        ]);
        break;
    // ===== BOT STATS =====
	case 'bot_stats':
    include 'ynm_api_bot.php';
    break;
    // ===== HEALTH CHECK =====
    case 'health':
        requireAuth();
        
        // Bot API elérhetőség ellenőrzése
        $botApiStatus = 'unknown';
        $botApiUrl = defined('BOT_API_URL') ? BOT_API_URL : null;
        
        if ($botApiUrl) {
            try {
                $healthCheck = callBotAPI('GET', 'health');
                $botApiStatus = ($healthCheck && ($healthCheck['success'] ?? false)) ? 'online' : 'offline';
            } catch (Exception $e) {
                $botApiStatus = 'offline';
            }
        } else {
            $botApiStatus = 'not configured';
        }
        
        // DATABASE health: only check if DB_PATH is defined
        $dbHealth = 'unknown';
        if (defined('DB_PATH')) {
            $dbHealth = file_exists(DB_PATH) ? 'online' : 'offline';
        } else {
            $dbHealth = 'not configured';
        }
        
        jsonResponse([
            'success' => true,
            'timestamp' => date('Y-m-d H:i:s'),
            'services' => [
                'web_api' => 'online',
                'bot_api' => $botApiStatus,
                'database' => $dbHealth,
                'session' => session_status() === PHP_SESSION_ACTIVE ? 'online' : 'offline'
            ],
            'bot_api_url' => $botApiUrl
        ]);
        break;
    
    // ===== API INFO =====
    case 'info':
        jsonResponse([
            'success' => true,
            'api_version' => '3.2.0',
            'endpoints' => [
                'auth' => ['login', 'logout', 'check_session'],
                'users' => ['users_list', 'users_get', 'users_add', 'users_update', 'users_delete'],
                'channels' => ['channels_list', 'channels_list_full', 'channels_detail', 'channels_add', 'channels_update', 'channels_delete', 'channels_stats', 'channel_plugins_list', 'channel_plugins_update', 'tamagotchi_config_get', 'tamagotchi_config_update'],
                'channel_users' => ['my_channels', 'all_channels', 'channel_users_list', 'channel_users_add', 'channel_users_update', 'channel_users_delete', 'channel_users_stats'],
                'bot_control' => ['bot_restart', 'bot_status', 'bot_reconnect', 'bot_reload'],
                'database' => ['database_list', 'database_stats', 'database_generate', 'database_delete', 'database_cleanup', 'database_export'],
                'logs' => ['logs_list', 'logs_export'],
                'profile' => ['profile_get', 'profile_update', 'profile_change_password', 'profile_activity', 'profile_channels', 'profile_stats'],
                'system' => ['status', 'health', 'info']
            ],
            'authentication' => 'session-based',
            'bot_api_integration' => true
        ]);
        break;
    
    // ===== ISMERETLEN ACTION =====
    default:
        jsonResponse([
            'success' => false,
            'error' => t('api_unknown_action_prefix') . $action,
            'hint' => t('api_hint_info')
        ], 400);
}
