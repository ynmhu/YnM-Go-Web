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

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/lang.php';

function hasRoleLocal($requiredRole) {
    // Ellenőrizd, hogy be van-e jelentkezve
    if (!isset($_SESSION['username']) || $_SESSION['username'] === 'Guest') {
        return false;
    }
    
    // Az aktuális user role-ja
    $userRole = $_SESSION['role'] ?? 'vip';
    
    // Role hierarchy
    $roleHierarchy = [
        'user' => 0,
        'vip' => 1,
        'mod' => 2,
        'admin' => 3,
        'owner' => 4
    ];
    
    // Ellenőrzés
    $requiredLevel = $roleHierarchy[$requiredRole] ?? 0;
    $userLevel = $roleHierarchy[$userRole] ?? 0;
    
    return $userLevel >= $requiredLevel;
}
if (!isset($_SESSION['username']) || $_SESSION['username'] === 'Guest') {
    exit;
}
?>
<div class="dashboard-section" id="channel-users-section">
    <h3><?= htmlspecialchars(t('uch_title'), ENT_QUOTES, 'UTF-8') ?></h3>
    <div class="filters-row">
        <div>
            <label><?= htmlspecialchars(t('channel'), ENT_QUOTES, 'UTF-8') ?>: 
                <select id="filterChannel" class="filter-select">
                    <option value=""><?= htmlspecialchars(t('all_channels'), ENT_QUOTES, 'UTF-8') ?></option>
                </select>
            </label>
            <label><?= htmlspecialchars(t('uch_user'), ENT_QUOTES, 'UTF-8') ?>: 
                <select id="filterUser" class="filter-select">
                    <option value=""><?= htmlspecialchars(t('uch_all_users'), ENT_QUOTES, 'UTF-8') ?></option>
                </select>
            </label>
        </div>
        <span><?= htmlspecialchars(t('uch_total_entries'), ENT_QUOTES, 'UTF-8') ?> <span id="channelUserCount">0</span></span>
        <button id="refreshChannelUsersBtn" class="btn btn-secondary"><?= htmlspecialchars(t('c_refresh'), ENT_QUOTES, 'UTF-8') ?></button>
    </div>
    
    <table id="channelUsersTable" class="channel-users-table">
        <thead>
            <tr>
                <th>ID</th>
                <th><?= htmlspecialchars(t('channel'), ENT_QUOTES, 'UTF-8') ?></th>
                <th><?= htmlspecialchars(t('uch_user'), ENT_QUOTES, 'UTF-8') ?></th>
                <th><?= htmlspecialchars(t('uch_hostmask'), ENT_QUOTES, 'UTF-8') ?></th>
                <th><?= htmlspecialchars(t('uch_auto_voice'), ENT_QUOTES, 'UTF-8') ?></th>
                <th><?= htmlspecialchars(t('uch_auto_halfop'), ENT_QUOTES, 'UTF-8') ?></th>
                <th><?= htmlspecialchars(t('uch_auto_op'), ENT_QUOTES, 'UTF-8') ?></th>
                <th><?= htmlspecialchars(t('uch_added_at'), ENT_QUOTES, 'UTF-8') ?></th>
                <th><?= htmlspecialchars(t('uch_actions'), ENT_QUOTES, 'UTF-8') ?></th>
            </tr>
        </thead>
        <tbody id="channelUsersTableBody"></tbody>
    </table>
</div>

<button id="showAddChannelUserBtn" class="btn btn-info"><?= htmlspecialchars(t('uch_add_channel_user'), ENT_QUOTES, 'UTF-8') ?></button>

<!-- Add Channel User Modal -->
<div id="addChannelUserModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('addChannelUserModal')">&times;</span>
        <h3><?= htmlspecialchars(t('uch_add_user_to_channel'), ENT_QUOTES, 'UTF-8') ?></h3>
        <form id="addChannelUserForm">
            <label><?= htmlspecialchars(t('channel'), ENT_QUOTES, 'UTF-8') ?>: 
                <select name="channel" id="newChannel" required>  
                    <option value=""><?= htmlspecialchars(t('uch_select_channel'), ENT_QUOTES, 'UTF-8') ?></option>
                </select>
            </label>
            <label><?= htmlspecialchars(t('uch_user'), ENT_QUOTES, 'UTF-8') ?>: 
                <select name="nick" id="newUserNick" required>  
                    <option value=""><?= htmlspecialchars(t('uch_select_user'), ENT_QUOTES, 'UTF-8') ?></option>
                </select>
            </label>
            <label><?= htmlspecialchars(t('uch_hostmask'), ENT_QUOTES, 'UTF-8') ?>: <input type="text" name="hostmask" id="newUserHostmask"></label>
            <label><input type="checkbox" id="newUserAutoVoice"> AutoVoice</label>
            <label><input type="checkbox" id="newUserAutoHalfOp"> AutoHalfOp</label>
            <label><input type="checkbox" id="newUserAutoOp"> AutoOp</label>
            <button type="submit" class="btn btn-success"><?= htmlspecialchars(t('uch_add'), ENT_QUOTES, 'UTF-8') ?></button>
			<label><?= htmlspecialchars(t('uch_role'), ENT_QUOTES, 'UTF-8') ?>:
  <select name="role" id="newUserRole">
    <option value="user"><?= htmlspecialchars(t('level_user'), ENT_QUOTES, 'UTF-8') ?></option>
    <option value="vip" selected><?= htmlspecialchars(t('level_vip'), ENT_QUOTES, 'UTF-8') ?></option>
    <option value="mod"><?= htmlspecialchars(t('level_mod'), ENT_QUOTES, 'UTF-8') ?></option>
    <option value="admin"><?= htmlspecialchars(t('level_admin'), ENT_QUOTES, 'UTF-8') ?></option>
    <option value="owner"><?= htmlspecialchars(t('level_owner'), ENT_QUOTES, 'UTF-8') ?></option>
  </select>
</label>
        </form>
    </div>
</div>
