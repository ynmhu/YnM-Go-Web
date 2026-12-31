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
if (!isset($_SESSION['username']) || $_SESSION['username'] === 'Guest') {
    // ÜRES VÁLASZ - SEMMIT SEM KÜLDÜNK VISSZA
    echo '';
    exit;
}
?>

<div class="page-header">
    <div>
        <h2>📊 <?= htmlspecialchars(t('dash2_title'), ENT_QUOTES, 'UTF-8') ?></h2>
        <p class="subtitle">
            <?= htmlspecialchars(tf('dash2_welcome_back', ['name' => $_SESSION['username']]), ENT_QUOTES, 'UTF-8') ?>
            
            <?php 
            $effectiveRole = $_SESSION['effective_role'] ?? $_SESSION['role'] ?? 'user';
            $globalRole = $_SESSION['role'] ?? 'user';
            $hasChannelAdmin = $_SESSION['has_channel_admin'] ?? false;
            $channelRoles = $_SESSION['channel_roles'] ?? [];
            ?>
            
            <span class="role-badge role-<?= strtolower($effectiveRole) ?>">
                <?= strtoupper($effectiveRole) ?>
            </span>
            
            <?php if ($effectiveRole !== $globalRole): ?>
                <small style="margin-left: 10px; color: #6c757d;">
                    <?= htmlspecialchars(tf('dash2_global', ['role' => $globalRole]), ENT_QUOTES, 'UTF-8') ?>
                </small>
            <?php endif; ?>
            
            <?php if ($hasChannelAdmin && !empty($channelRoles)): ?>
                <span class="channel-admin-badge">
                    👑 <?= htmlspecialchars(t('dash2_channel_admin'), ENT_QUOTES, 'UTF-8') ?>
                </span>
            <?php endif; ?>
        </p>
        
        <?php if (!empty($channelRoles)): ?>
        <div style="margin-top: 10px; font-size: 0.9rem; color: #666;">
            <strong><?= htmlspecialchars(t('dash2_channel_roles'), ENT_QUOTES, 'UTF-8') ?></strong>
            <?php foreach ($channelRoles as $cr): ?>
                <span style="display: inline-block; margin: 0 5px; padding: 2px 8px; background: #e9ecef; border-radius: 10px;">
                    <?= htmlspecialchars($cr['channel']) ?>: <strong><?= $cr['role'] ?></strong>
                </span>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
    
    <?php 
    // Bot control CSAK GLOBÁLIS owner/admin számára
    $showBotControls = in_array($globalRole, ['owner', 'admin']);
    
    if ($showBotControls): 
    ?>
    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
        <button class="btn btn-danger" onclick="restartBot()" title="<?= htmlspecialchars(t('dash2_restart_bot_title'), ENT_QUOTES, 'UTF-8') ?>">
            🔄 <?= htmlspecialchars(t('dash2_restart_bot'), ENT_QUOTES, 'UTF-8') ?>
        </button>
        <button class="btn btn-warning" onclick="reconnectIRC()" title="<?= htmlspecialchars(t('dash2_reconnect_irc_title'), ENT_QUOTES, 'UTF-8') ?>">
            🔌<?= htmlspecialchars(t('dash2_reconnect_irc'), ENT_QUOTES, 'UTF-8') ?>
        </button>
        <button class="btn btn-info" onclick="checkBotStatus()" title="<?= htmlspecialchars(t('dash2_check_status_title'), ENT_QUOTES, 'UTF-8') ?>">
            🔍<?= htmlspecialchars(t('dash2_check_status'), ENT_QUOTES, 'UTF-8') ?>
        </button>
        <button class="btn btn-success" onclick="reloadBot()" title="<?= htmlspecialchars(t('dash2_reload_config_title'), ENT_QUOTES, 'UTF-8') ?>">
            ♻️<?= htmlspecialchars(t('dash2_reload_config'), ENT_QUOTES, 'UTF-8') ?>
        </button>
    </div>
    <?php endif; ?>
</div>

<!-- Statistics Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">👥</div>
        <div class="stat-content">
            <h3 id="total-users">-</h3>
            <p><?= htmlspecialchars(t('dash2_total_users'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">💬</div>
        <div class="stat-content">
            <h3 id="total-channels">-</h3>
            <p><?= htmlspecialchars(t('dash2_total_channels'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">📝</div>
        <div class="stat-content">
            <h3 id="total-logs">-</h3>
            <p><?= htmlspecialchars(t('dash2_audit_logs'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </div>
    
    <?php if (isset($bot) && $bot): ?>
    <div class="stat-card">
        <div class="stat-icon">🤖</div>
        <div class="stat-content">
            <h3><?= htmlspecialchars($bot['nick']) ?></h3>
            <p><?= htmlspecialchars(t('dash2_bot_nick'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon">📡</div>
        <div class="stat-content">
            <h3 id="bot-status" style="color: <?= $bot['connected'] ? '#4caf50' : '#f44336' ?>">
            <?= htmlspecialchars($bot['connected'] ? t('dash2_online') : t('dash2_offline'), ENT_QUOTES, 'UTF-8') ?>
            </h3>
            <p><?= htmlspecialchars(t('dash2_bot_status'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon">⏱️</div>
        <div class="stat-content">
            <h3><?= htmlspecialchars($bot['bot_uptime'] ?? 'N/A') ?></h3>
            <p><?= htmlspecialchars(t('dash2_bot_uptime'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon">🧠</div>
        <div class="stat-content">
            <h3><?= isset($bot['cpu_percent']) ? round($bot['cpu_percent'], 1) . '%' : 'N/A' ?></h3>
            <p><?= htmlspecialchars(t('dash2_cpu_usage'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon">📦</div>
        <div class="stat-content">
            <h3><?= isset($bot['process_memory_mb']) ? round($bot['process_memory_mb'], 1) . ' MB' : 'N/A' ?></h3>
            <p><?= htmlspecialchars(t('dash2_bot_ram'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </div>
    <?php endif; ?>
    
    <?php 
    // CHANNEL ROLE STATS (csak ha van channel role)
    $channelRoles = $_SESSION['channel_roles'] ?? [];
    if (!empty($channelRoles)): 
    ?>
    <div class="stat-card" style="grid-column: span 2; background: linear-gradient(135deg, #f8f9fa, #e9ecef);">
        <div class="stat-icon">🏷️</div>
        <div class="stat-content">
            <h3 style="font-size: 1.2rem; color: #6f42c1;">
                <?= htmlspecialchars(tf('dash2_channel_roles_count', ['count' => count($channelRoles)]), ENT_QUOTES, 'UTF-8') ?>
            </h3>
            <p style="font-size: 0.9rem; color: #666;">
                <?php 
                $roleCounts = [];
                foreach ($channelRoles as $cr) {
                    $role = $cr['role'] ?? 'user';
                    $roleCounts[$role] = ($roleCounts[$role] ?? 0) + 1;
                }
                
                $roleStrings = [];
                foreach ($roleCounts as $role => $count) {
                    $roleStrings[] = tf('dash2_role_count', ['count' => $count, 'role' => $role]);
                }
                echo implode(', ', $roleStrings);
                ?>
            </p>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Recent Activity -->
<div class="table-container">
    <h3>📋 <?= htmlspecialchars(t('dash2_recent_activity'), ENT_QUOTES, 'UTF-8') ?></h3>
    <table class="data-table" id="recent-activity">
        <thead>
            <tr>
                <th><?= htmlspecialchars(t('dash2_col_time'), ENT_QUOTES, 'UTF-8') ?></th>
                <th><?= htmlspecialchars(t('dash2_col_user'), ENT_QUOTES, 'UTF-8') ?></th>
                <th><?= htmlspecialchars(t('c_action'), ENT_QUOTES, 'UTF-8') ?></th>
                <th><?= htmlspecialchars(t('dash2_col_details'), ENT_QUOTES, 'UTF-8') ?></th>
            </tr>
        </thead>
        <tbody>
            <tr><td colspan="4" class="loading"><?= htmlspecialchars(t('loading'), ENT_QUOTES, 'UTF-8') ?></td></tr>
        </tbody>
    </table>
</div>


