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

if (!function_exists('t')) { require_once __DIR__ . '/inc/lang.php'; }
if (session_status() === PHP_SESSION_NONE) {

    $isHttps = (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off')
      || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');

    // Cookie policy
    ini_set('session.gc_maxlifetime', (string)SESSION_LIFETIME);
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_secure', $isHttps ? '1' : '0');

    session_name(SESSION_NAME);

    session_set_cookie_params([
      'lifetime' => SESSION_LIFETIME,
      'path' => '/',
      'domain' => '.ynm.hu',
      'secure' => $isHttps,
      'httponly' => true,
      'samesite' => 'Lax'
    ]);

    session_start();

    if (!isset($_SESSION['ip_address'])) {
        $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'] ?? '';
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
    }
}


// Bejelentkezés ellenőrzés
function isLoggedIn() {
    return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

// Bejelentkezés - Bot API használattal (hagyományos felhasználónév/jelszó)
function login($username, $password) {
    try {
        $result = callBotAPI('POST', '/auth', [
            'username' => $username,
            'password' => $password
        ]);
        if ($result && isset($result['success']) && $result['success'] === true) {
            establishSessionFromBotResult($result);
            return ['success' => true, 'message' => t('api_login_success')];
        }
        return [
            'success' => false,
            'message' => $result['message'] ?? 'Invalid username or password'
        ];
    } catch (Exception $e) {
        error_log("Login error: " . $e->getMessage());
        return ['success' => false, 'message' => t('api_login_error_prefix') . $e->getMessage()];
    }
}

// OAuth belépés (YnM Auth / Authentik): a panel szerveroldalon, userinfo
// ellenőrzése után hívja a loopback-only /auth/oauth endpointot.
// Ha nincs ilyen bot user, success=false és a hagyományos login marad.
function loginOAuth($username) {
    try {
        $result = callBotAPI('POST', '/auth/oauth', ['username' => $username]);
        if ($result && isset($result['success']) && $result['success'] === true) {
            establishSessionFromBotResult($result);
            return ['success' => true, 'message' => t('api_oauth_login_success')];
        }
        return [
            'success' => false,
            'message' => $result['message'] ?? 'OAuth login failed'
        ];
    } catch (Exception $e) {
        error_log("OAuth login error: " . $e->getMessage());
        return ['success' => false, 'message' => t('api_oauth_login_error')];
    }
}

// Közös session-felépítés sikeres Bot API auth válaszból (login + OAuth).
function establishSessionFromBotResult($result) {
    $_SESSION['logged_in'] = true;
    $_SESSION['username'] = $result['username'];
    $_SESSION['role'] = $result['role'];
    $_SESSION['user_id'] = $result['user_id'];
    $_SESSION['login_time'] = time();
    if (isset($result['token'])) {
        $_SESSION['api_token'] = $result['token'];
    }
    // Effective role kiszámítása LOGIN-nál
    try {
        $channelUsersData = callBotAPI('GET', '/channel-users');
        $effectiveRole = $result['role'];
        $userChannels = [];
        $hasChannelAdmin = false;
        $roleHierarchy = ['owner' => 5, 'admin' => 4, 'mod' => 3, 'vip' => 2, 'user' => 1];
        if ($channelUsersData && isset($channelUsersData['channel_users'])) {
            foreach ($channelUsersData['channel_users'] as $cu) {
                // Kanonikus nick, case-insensitive (OAuth-nál a bevitt név kisbetűs is lehet)
                if (strcasecmp((string)($cu['nick'] ?? ''), (string)$result['username']) === 0) {
                    $channel = $cu['channel'] ?? '';
                    $channelRole = $cu['role'] ?? 'user';
                    $userChannels[] = ['channel' => $channel, 'role' => $channelRole];
                    if (($roleHierarchy[$channelRole] ?? 0) > ($roleHierarchy[$effectiveRole] ?? 0)) {
                        $effectiveRole = $channelRole;
                    }
                    if ($channelRole === 'admin' || $channelRole === 'owner') {
                        $hasChannelAdmin = true;
                    }
                }
            }
        }
        $_SESSION['effective_role'] = $effectiveRole;
        $_SESSION['channel_roles'] = $userChannels;
        $_SESSION['has_channel_admin'] = $hasChannelAdmin;
        error_log("Login - User: {$result['username']}, Global: {$result['role']}, Effective: $effectiveRole");
    } catch (Exception $e) {
        error_log("Effective role calculation failed: " . $e->getMessage());
        $_SESSION['effective_role'] = $result['role'];
    }
}

// Kijelentkezés
function logout() {
    if (isLoggedIn()) {
        // ✅ Audit log Bot API-n keresztül
        logActivity('🚪', "User logged out");
    }

    session_unset();
    session_destroy();

    return ['success' => true, 'message' => t('api_logged_out')];
}

// Jogosultság ellenőrzés oldal eléréséhez
function canAccessPage($page) {
    if ($page === 'ynm') {
        return true;
    }
    
    if (!isLoggedIn()) {
        return false;
    }
    
    // ✅ Special case: profile mindenki láthatja
    if ($page === 'ynmprofile') {
        return true;
    }
    
    $globalOnlyPages = ['bot_control', 'system_settings'];
    if (in_array($page, $globalOnlyPages)) {
        $globalRole = $_SESSION['role'] ?? 'user';
        return in_array($globalRole, ['owner', 'admin']);
    }

    // Minden más effective role alapján
    return canAccessPageEffective($page);
}

// Role ellenőrzés
function hasRole($requiredRole, $useEffective = true) {
    if (!isLoggedIn()) {
        return false;
    }

    // Döntsük el melyik role-t nézzük
    if ($useEffective) {
        $currentRole = getEffectiveRole();
    } else {
        $currentRole = strtolower($_SESSION['role'] ?? '');
    }

    $requiredRole = strtolower($requiredRole);

    // Role hierarchia
    $hierarchy = ['user' => 1,'vip' => 2, 'mod' => 3, 'admin' => 4, 'owner' => 5];

    $currentLevel = $hierarchy[$currentRole] ?? 0;
    $requiredLevel = $hierarchy[$requiredRole] ?? 0;

    return $currentLevel >= $requiredLevel;
}
function requireEffectiveAccess($page) {
    requireAuth();

    if (!canAccessPageEffective($page)) {
        jsonResponse([
            'success' => false,
            'error' => t('api_access_denied_role')
        ], 403);
    }
}

// Új: Globális role alapú middleware
function requireGlobalAccess($page) {
    requireAuth();

    if (!canAccessPageGlobal($page)) {
        jsonResponse([
            'success' => false,
            'error' => t('api_access_denied_global')
        ], 403);
    }
}
// Auth middleware API-hoz
function requireAuth() {
    if (!isLoggedIn()) {
        jsonResponse(['success' => false, 'error' => t('api_auth_required')], 401);
    }
}

// Oldal hozzáférés ellenőrzés middleware
function requirePageAccess($page) {
    requireAuth();

    if (!canAccessPage($page)) {
        jsonResponse(['success' => false, 'error' => t('api_access_denied')], 403);
    }
}
// Új: Effective role lekérése
function getEffectiveRole() {
    // Ha már kiszámoltuk, használjuk
    if (isset($_SESSION['effective_role'])) {
        return $_SESSION['effective_role'];
    }

    // Alapértelmezetten globális role
    $globalRole = $_SESSION['role'] ?? 'user';
    $effectiveRole = $globalRole;

    // Megpróbáljuk kiszámolni ha van channel users adat
    if (isset($_SESSION['channel_roles']) && is_array($_SESSION['channel_roles'])) {
        $roleHierarchy = ['owner' => 5, 'admin' => 4, 'mod' => 3, 'vip' => 2, 'user' => 1];

        foreach ($_SESSION['channel_roles'] as $cr) {
            $channelRole = $cr['role'] ?? 'user';
            if (($roleHierarchy[$channelRole] ?? 0) > ($roleHierarchy[$effectiveRole] ?? 0)) {
                $effectiveRole = $channelRole;
            }
        }

        $_SESSION['effective_role'] = $effectiveRole;
    }

    return $effectiveRole;
}

// Új: Effective role alapú ellenőrzés
function canAccessPageEffective($page) {
    if (!isLoggedIn()) {
        return false;
    }

    // SPECIALIS ESET: profil oldal - mindenki láthatja
    if ($page === 'ynmprofile') {
        return true; // ✅ Minden bejelentkezett user láthatja a saját profilját
    }

    $effectiveRole = getEffectiveRole();

    // Permission matrix effective role alapján
    $effectivePermissions = [
        'owner' => [
            'users' => true, 'dashboard' =>  true, 'channels' => true, 
            'channel_users' => true, 'logs' => true, 'bot_control' => true, 
            'database' => true, 'settings' => true, 'profile' => true,
            'ynmprofile' => true, // ✅ Hozzáadva
            'plugins' => true
        ],
        'admin' => [
            'users' => true, 'dashboard' =>  true, 'channels' => true, 
            'channel_users' => true, 'logs' => true, 'bot_control' => true, 
            'database' => true, 'settings' => true, 'profile' => true,
            'ynmprofile' => true, // ✅ Hozzáadva
            'plugins' => true
        ],
        'mod' => [
            'users' => true, 'dashboard' =>  true, 'channels' => true, 
            'channel_users' => true, 'logs' => true, 'bot_control' => false, 
            'database' => true, 'settings' => false, 'profile' => true,
            'ynmprofile' => true, // ✅ Hozzáadva
            'plugins' => false
        ],
        'vip' => [
            'users' => false, 'dashboard' =>  true, 'channels' => true, 
            'channel_users' => true, 'logs' => true, 'bot_control' => false, 
            'database' => true, 'settings' => false, 'profile' => true,
            'ynmprofile' => true, // ✅ Hozzáadva
            'plugins' => false
        ],
        'user' => [
            'users' => false, 'dashboard' =>  true, 'channels' => false, 
            'channel_users' => false, 'logs' => false, 'bot_control' => false, 
            'database' => true, 'settings' => false, 'profile' => true,
            'ynmprofile' => true, // ✅ Hozzáadva
            'plugins' => false
        ]
    ];
    
    return $effectivePermissions[$effectiveRole][$page] ?? false;
}

// Új: Globális role csak (bot control, system settings)
function canAccessPageGlobal($page) {
    if (!isLoggedIn()) {
        return false;
    }

    $globalRole = $_SESSION['role'] ?? 'user';

    // CSAK globális role-okhoz
    $globalOnlyPages = ['bot_control', 'system_settings'];

    if (in_array($page, $globalOnlyPages)) {
        $globalPermissions = [
            'owner' => ['bot_control' => true, 'system_settings' => true],
            'admin' => ['bot_control' => true, 'system_settings' => true],
            'mod' => ['bot_control' => true, 'system_settings' => true],
            'vip' => ['bot_control' => false, 'system_settings' => false],
            'user' => ['bot_control' => false, 'system_settings' => false]
        ];

        return $globalPermissions[$globalRole][$page] ?? true;
    }

    // Más oldalak effective role alapján
    return canAccessPageEffective($page);
}

// Session timeout ellenőrzés
function checkSessionTimeout() {
    if (isLoggedIn()) {
        $loginTime = $_SESSION['login_time'] ?? 0;
        $currentTime = time();

        // Ha lejárt a session
        if (($currentTime - $loginTime) > SESSION_LIFETIME) {
            error_log("Session timeout for user: " . ($_SESSION['username'] ?? 'unknown'));

            // Csak logout-oljunk, de ne dobjunk hibát az API-nak
            if (defined('API_CALL') && API_CALL === true) {
                return false;
            }

            // Web oldalon logout
            logout();
            header('Location: /panel.php');
            exit;
        }

        // Session refresh (ha a felénél járunk, vagy régi 1 órás cookie migrálása)
        $shouldRefresh = ($currentTime - $loginTime) > (SESSION_LIFETIME / 2)
            || empty($_SESSION['cookie_refreshed'])
            || ($currentTime - (int)$_SESSION['cookie_refreshed']) > 3600;

        if ($shouldRefresh) {
            if (($currentTime - $loginTime) > (SESSION_LIFETIME / 2)) {
                $_SESSION['login_time'] = $currentTime;
            }
            $_SESSION['cookie_refreshed'] = $currentTime;
            // Cookie élettartam is csússzon aktivitással (24h idle)
            if (!headers_sent()) {
                $isHttps = (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off')
                  || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
                setcookie(session_name(), session_id(), [
                  'expires' => $currentTime + SESSION_LIFETIME,
                  'path' => '/', 'domain' => '.ynm.hu',
                  'secure' => $isHttps, 'httponly' => true, 'samesite' => 'Lax'
                ]);
            }
            error_log("Session refreshed for user: " . ($_SESSION['username'] ?? 'unknown'));
        }

        return true;
    }

    return false;
}

// Auto session timeout check - de ne logout-oljon minden kérésnél
if (isLoggedIn() && !defined('API_CALL')) {
    checkSessionTimeout();
}
?>
