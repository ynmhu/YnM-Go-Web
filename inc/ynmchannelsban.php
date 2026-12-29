<?php
// inc/ynmchannelsban.php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

if (!function_exists('hasRole')) {
    function hasRole($requiredRole) {
        if (!isset($_SESSION['username']) || $_SESSION['username'] === 'Guest') {
            return false;
        }

        $userRole = $_SESSION['role'] ?? 'user';

        $roleHierarchy = [
            'user' => 0,
            'vip' => 1,
            'mod' => 2,
            'admin' => 3,
            'owner' => 4
        ];

        $requiredLevel = $roleHierarchy[$requiredRole] ?? 0;
        $userLevel = $roleHierarchy[$userRole] ?? 0;

        return $userLevel >= $requiredLevel;
    }
}

if (!isset($_SESSION['username']) || $_SESSION['username'] === 'Guest') {
    exit;
}
?>

<div class="dashboard-section" id="channels-ban-section">
    <h3>🚫 Channels Bans</h3>
    <div class="section-header">
        <span>Channel Bans Management</span>
        <button id="refreshBansBtn" class="btn btn-secondary">🔄 Refresh</button>
    </div>

    <div id="channelsBanContainer">
        <div class="loading-state">Loading bans...</div>
    </div>
</div>
