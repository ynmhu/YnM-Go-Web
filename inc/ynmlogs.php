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
    <h2><?= htmlspecialchars(t('logs2_title'), ENT_QUOTES, 'UTF-8') ?></h2>
    <div>
        <button class="btn btn-warning" onclick="exportLogs()">📤 <?= htmlspecialchars(t('logs2_export_btn'), ENT_QUOTES, 'UTF-8') ?></button>
        <button class="btn btn-danger" onclick="showCleanupModal()">🧹 <?= htmlspecialchars(t('logs2_cleanup_old'), ENT_QUOTES, 'UTF-8') ?></button>
    </div>
</div>

<!-- Statisztikák -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">📊</div>
        <div class="stat-content">
            <h3><?= htmlspecialchars(t('logs2_total_logs'), ENT_QUOTES, 'UTF-8') ?></h3>
            <div id="totalLogs" class="stat-value">-</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">✅</div>
        <div class="stat-content">
            <h3><?= htmlspecialchars(t('logs2_successful_logins'), ENT_QUOTES, 'UTF-8') ?></h3>
            <div id="successfulLogins" class="stat-value">-</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">❌</div>
        <div class="stat-content">
            <h3><?= htmlspecialchars(t('logs2_failed_logins'), ENT_QUOTES, 'UTF-8') ?></h3>
            <div id="failedLogins" class="stat-value">-</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">📅</div>
        <div class="stat-content">
            <h3><?= htmlspecialchars(t('logs2_today_activity'), ENT_QUOTES, 'UTF-8') ?></h3>
            <div id="todayLogs" class="stat-value">-</div>
        </div>
    </div>
</div>

<!-- Szűrők -->
<div class="filters">
    <input type="text" id="userFilter" name="user_filter" placeholder="🔍 <?= htmlspecialchars(t('logs2_search_username_ph'), ENT_QUOTES, 'UTF-8') ?>" class="search-input">
    
    <select id="actionFilter" name="action_filter" class="filter-select">
        <option value=""><?= htmlspecialchars(t('logs2_all_actions'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="✅">✅ <?= htmlspecialchars(t('logs2_act_successful'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="❌">❌ <?= htmlspecialchars(t('logs2_act_failed'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="🔑">🔑 <?= htmlspecialchars(t('logs2_act_password_generated'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="➕">➕ <?= htmlspecialchars(t('logs2_act_created'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="🔄">🔄 <?= htmlspecialchars(t('logs2_act_updated'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="🗑️">🗑️ <?= htmlspecialchars(t('logs2_act_deleted'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="🧹">🧹 <?= htmlspecialchars(t('logs2_act_cleanup'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="📤">📤 <?= htmlspecialchars(t('logs2_act_export'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="⛔">⛔ <?= htmlspecialchars(t('logs2_act_unauthorized'), ENT_QUOTES, 'UTF-8') ?></option>
    </select>
    
    <select id="logLimit" name="log_limit" class="filter-select">
        <option value="50"><?= htmlspecialchars(tf('logs2_last_logs', ['count' => 50]), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="100" selected><?= htmlspecialchars(tf('logs2_last_logs', ['count' => 100]), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="200"><?= htmlspecialchars(tf('logs2_last_logs', ['count' => 200]), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="500"><?= htmlspecialchars(tf('logs2_last_logs', ['count' => 500]), ENT_QUOTES, 'UTF-8') ?></option>
    </select>
    
      <button class="btn btn-secondary" onclick="refreshLogs()">🔄 <?= htmlspecialchars(t('c_refresh'), ENT_QUOTES, 'UTF-8') ?></button>
</div>

<!-- Logok konténer -->
<div id="logsContainer" class="logs-container">
    <p style="text-align: center; color: #666; padding: 40px;"><?= htmlspecialchars(t('logs2_loading_logs'), ENT_QUOTES, 'UTF-8') ?></p>
</div>

<!-- Additional Stats -->
<div class="dashboard-section">
    <h3>📈 <?= htmlspecialchars(t('logs2_activity_breakdown'), ENT_QUOTES, 'UTF-8') ?></h3>
    <div id="activityBreakdown" class="activity-breakdown">
        <p style="color: #666;"><?= htmlspecialchars(t('logs2_loading_breakdown'), ENT_QUOTES, 'UTF-8') ?></p>
    </div>
</div>

<div class="dashboard-section">
    <h3>👥 <?= htmlspecialchars(t('logs2_most_active_user'), ENT_QUOTES, 'UTF-8') ?></h3>
    <p id="mostActiveUser" style="font-size: 1.2rem; font-weight: 600; color: #333;"><?= htmlspecialchars(t('loading'), ENT_QUOTES, 'UTF-8') ?></p>
</div>
<button class="btn btn-danger" onclick="console.log('Cleanup clicked'); showCleanupModal();">
    🧹 <?= htmlspecialchars(t('logs2_cleanup_old'), ENT_QUOTES, 'UTF-8') ?>
</button>
