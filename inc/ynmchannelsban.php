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

// inc/ynmchannelsban.php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/lang.php';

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
    <h3>🚫 <?= htmlspecialchars(t('p_channels_bans'), ENT_QUOTES, 'UTF-8') ?></h3>
    <div class="section-header">
        <span><?= htmlspecialchars(t('ban_mgmt'), ENT_QUOTES, 'UTF-8') ?></span>
        <button id="refreshBansBtn" class="btn btn-secondary">🔄 <?= htmlspecialchars(t('c_refresh'), ENT_QUOTES, 'UTF-8') ?></button>
    </div>

    <div id="channelsBanContainer">
        <div class="loading-state"><?= htmlspecialchars(t('ban_loading'), ENT_QUOTES, 'UTF-8') ?></div>
    </div>
</div>

<div class="dashboard-section" id="channel-protection-section">
    <h3>🛡️ <?= htmlspecialchars(t('prot_title'), ENT_QUOTES, 'UTF-8') ?></h3>
    <p><?= htmlspecialchars(t('prot_hint'), ENT_QUOTES, 'UTF-8') ?></p>
    <div class="section-header">
        <label><?= htmlspecialchars(t('prot_channel'), ENT_QUOTES, 'UTF-8') ?>
            <input type="text" id="protChannel" value="#YnM" size="18">
        </label>
        <button id="protLoadBtn" class="btn btn-secondary"><?= htmlspecialchars(t('prot_load'), ENT_QUOTES, 'UTF-8') ?></button>
        <button id="protSaveBtn" class="btn btn-primary"><?= htmlspecialchars(t('prot_save'), ENT_QUOTES, 'UTF-8') ?></button>
    </div>
    <div id="protForm">
        <div><label><input type="checkbox" id="prot_flood_enabled"> <?= htmlspecialchars(t('prot_flood'), ENT_QUOTES, 'UTF-8') ?></label>
            <input type="number" id="prot_flood_count" min="3" max="50" style="width:4em"> <?= htmlspecialchars(t('prot_count'), ENT_QUOTES, 'UTF-8') ?> /
            <input type="number" id="prot_flood_seconds" min="3" max="300" style="width:4em"> <?= htmlspecialchars(t('prot_seconds'), ENT_QUOTES, 'UTF-8') ?></div>
        <div><label><input type="checkbox" id="prot_repeat_enabled"> <?= htmlspecialchars(t('prot_repeat'), ENT_QUOTES, 'UTF-8') ?></label>
            <input type="number" id="prot_repeat_count" min="2" max="20" style="width:4em"> <?= htmlspecialchars(t('prot_count'), ENT_QUOTES, 'UTF-8') ?></div>
        <div><label><input type="checkbox" id="prot_joinflood_enabled"> <?= htmlspecialchars(t('prot_joinflood'), ENT_QUOTES, 'UTF-8') ?></label>
            <input type="number" id="prot_joinflood_count" min="3" max="50" style="width:4em"> <?= htmlspecialchars(t('prot_count'), ENT_QUOTES, 'UTF-8') ?> /
            <input type="number" id="prot_joinflood_seconds" min="5" max="600" style="width:4em"> <?= htmlspecialchars(t('prot_seconds'), ENT_QUOTES, 'UTF-8') ?></div>
        <div><label><input type="checkbox" id="prot_nickflood_enabled"> <?= htmlspecialchars(t('prot_nickflood'), ENT_QUOTES, 'UTF-8') ?></label>
            <input type="number" id="prot_nickflood_count" min="2" max="20" style="width:4em"> <?= htmlspecialchars(t('prot_count'), ENT_QUOTES, 'UTF-8') ?> / 60 <?= htmlspecialchars(t('prot_seconds'), ENT_QUOTES, 'UTF-8') ?></div>
        <div><label><input type="checkbox" id="prot_badword_enabled"> <?= htmlspecialchars(t('prot_badword'), ENT_QUOTES, 'UTF-8') ?></label>
            <input type="text" id="prot_badwords" size="50" placeholder="<?= htmlspecialchars(t('prot_badwords_ph'), ENT_QUOTES, 'UTF-8') ?>"></div>
        <div><label><input type="checkbox" id="prot_antipub_enabled"> <?= htmlspecialchars(t('prot_antipub'), ENT_QUOTES, 'UTF-8') ?></label></div>
        <div><label><input type="checkbox" id="prot_caps_enabled"> <?= htmlspecialchars(t('prot_caps'), ENT_QUOTES, 'UTF-8') ?></label>
            <input type="number" id="prot_caps_percent" min="50" max="100" style="width:4em"> <?= htmlspecialchars(t('prot_percent'), ENT_QUOTES, 'UTF-8') ?></div>
        <div><label><input type="checkbox" id="prot_clone_enabled"> <?= htmlspecialchars(t('prot_clone'), ENT_QUOTES, 'UTF-8') ?></label>
            <input type="number" id="prot_clone_count" min="2" max="20" style="width:4em"> <?= htmlspecialchars(t('prot_count'), ENT_QUOTES, 'UTF-8') ?></div>
        <div><label><input type="checkbox" id="prot_badnick_enabled"> <?= htmlspecialchars(t('prot_badnick'), ENT_QUOTES, 'UTF-8') ?></label>
            <input type="text" id="prot_badnick_patterns" size="32" placeholder="<?= htmlspecialchars(t('prot_badnick_ph'), ENT_QUOTES, 'UTF-8') ?>">
            <input type="text" id="prot_badhost_patterns" size="32" placeholder="<?= htmlspecialchars(t('prot_badhost_ph'), ENT_QUOTES, 'UTF-8') ?>"></div>
        <div><label><?= htmlspecialchars(t('prot_ban_minutes'), ENT_QUOTES, 'UTF-8') ?>
            <input type="number" id="prot_ban_minutes" min="5" max="10080" style="width:6em"></label></div>
    </div>
    <h4><?= htmlspecialchars(t('prot_lists'), ENT_QUOTES, 'UTF-8') ?></h4>
    <div id="protLists"></div>
</div>
