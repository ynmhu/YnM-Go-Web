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
    exit;
}
?>
<div class="page-header">
    <h2>🗄️ <?= htmlspecialchars(t('db_title'), ENT_QUOTES, 'UTF-8') ?></h2>
    <div class="info-box">
        ℹ️ <?= htmlspecialchars(t('db_info_manage'), ENT_QUOTES, 'UTF-8') ?>
    </div>
</div>
 
<!-- Statisztikák -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">✅</div>
        <div class="stat-content">
            <h3><?= htmlspecialchars(t('db_active_passwords'), ENT_QUOTES, 'UTF-8') ?></h3>
            <div id="activePasswords" class="stat-value">-</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">❌</div>
        <div class="stat-content">
            <h3><?= htmlspecialchars(t('db_expired_passwords'), ENT_QUOTES, 'UTF-8') ?></h3>
            <div id="expiredPasswords" class="stat-value">-</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">📊</div>
        <div class="stat-content">
            <h3><?= htmlspecialchars(t('db_total_uses'), ENT_QUOTES, 'UTF-8') ?></h3>
            <div id="totalUses" class="stat-value">-</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">📈</div>
        <div class="stat-content">
            <h3><?= htmlspecialchars(t('db_avg_uses'), ENT_QUOTES, 'UTF-8') ?></h3>
            <div id="avgUses" class="stat-value">-</div>
        </div>
    </div>
</div>

<!-- Vezérlők -->
<div class="filters">
    <input type="text" id="passwordSearch" placeholder="🔍 <?= htmlspecialchars(t('db_search_users_ph'), ENT_QUOTES, 'UTF-8') ?>" class="search-input">
    
    <select id="statusFilter" class="filter-select">
        <option value=""><?= htmlspecialchars(t('db_all_status'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="active"><?= htmlspecialchars(t('db_status_active'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="expired"><?= htmlspecialchars(t('db_status_expired'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="expired_24h"><?= htmlspecialchars(t('db_expired_24h'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="expired_old"><?= htmlspecialchars(t('db_expired_old_opt'), ENT_QUOTES, 'UTF-8') ?></option>
    </select>
    
    <button class="btn btn-secondary" onclick="refreshDatabase()">🔄 <?= htmlspecialchars(t('c_refresh'), ENT_QUOTES, 'UTF-8') ?></button>
    <button class="btn btn-primary" onclick="showGeneratePasswordModal()">🔑 <?= htmlspecialchars(t('db_generate_password'), ENT_QUOTES, 'UTF-8') ?></button>
    <button class="btn btn-warning" onclick="exportDatabase()">📤 <?= htmlspecialchars(t('db_export_csv'), ENT_QUOTES, 'UTF-8') ?></button>
    <button class="btn btn-danger" onclick="cleanupExpired()">🧹 <?= htmlspecialchars(t('db_cleanup_expired'), ENT_QUOTES, 'UTF-8') ?></button>
    <button class="btn btn-danger" onclick="deleteOldExpired()" style="display: none;" id="deleteOldBtn">⚠️ <?= htmlspecialchars(t('db_delete_old_label'), ENT_QUOTES, 'UTF-8') ?></button>
</div>

<!-- Jelszavak táblázat -->
<div class="table-container">
    <table id="passwordsTable" class="data-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>👤 <?= htmlspecialchars(t('db_col_username'), ENT_QUOTES, 'UTF-8') ?></th>
                <th>🔑 <?= htmlspecialchars(t('db_col_password'), ENT_QUOTES, 'UTF-8') ?></th>
                <th>⏰ <?= htmlspecialchars(t('db_col_expires_at'), ENT_QUOTES, 'UTF-8') ?></th>
                <th>⏱️ <?= htmlspecialchars(t('db_col_time_left'), ENT_QUOTES, 'UTF-8') ?></th>
                <th>📊 <?= htmlspecialchars(t('db_col_uses'), ENT_QUOTES, 'UTF-8') ?></th>
                <th>👨‍💻 <?= htmlspecialchars(t('db_col_generated_by'), ENT_QUOTES, 'UTF-8') ?></th>
                <th>🕒 <?= htmlspecialchars(t('db_col_created_at'), ENT_QUOTES, 'UTF-8') ?></th>
                <th>📊 <?= htmlspecialchars(t('c_status'), ENT_QUOTES, 'UTF-8') ?></th>
                <th>⚡ <?= htmlspecialchars(t('c_action'), ENT_QUOTES, 'UTF-8') ?></th>
            </tr>
        </thead>
        <tbody id="passwordsTableBody">
            <tr>
                <td colspan="10" style="text-align: center; color: #666;"><?= htmlspecialchars(t('db_loading_passwords'), ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
        </tbody>
    </table>
</div>

<!-- Információs doboz -->
<div class="dashboard-section">
    <h3>ℹ️ <?= htmlspecialchars(t('db_info_title'), ENT_QUOTES, 'UTF-8') ?></h3>
    <div class="database-info">
        <p><?= t('db_info_active_html') ?></p>
        
        <div class="info-grid">
            <div class="info-item">
                <strong>⚡ <?= htmlspecialchars(t('db_quick_actions'), ENT_QUOTES, 'UTF-8') ?></strong>
                <ul class="features-list">
                    <li><button class="btn-sm btn-primary" onclick="showGeneratePasswordModal()"><?= htmlspecialchars(t('db_generate_new'), ENT_QUOTES, 'UTF-8') ?></button></li>
                    <li><button class="btn-sm btn-warning" onclick="cleanupExpired()"><?= htmlspecialchars(t('db_cleanup_expired'), ENT_QUOTES, 'UTF-8') ?></button></li>
                    <li><button class="btn-sm btn-info" onclick="refreshDatabase()"><?= htmlspecialchars(t('db_refresh_list'), ENT_QUOTES, 'UTF-8') ?></button></li>
                </ul>
            </div>
            
            <div class="info-item">
                <strong>📊 <?= htmlspecialchars(t('db_statistics'), ENT_QUOTES, 'UTF-8') ?></strong>
                <ul class="features-list">
                    <li><?= htmlspecialchars(t('db_stat_valid60'), ENT_QUOTES, 'UTF-8') ?></li>
                    <li><?= htmlspecialchars(t('db_stat_uses10'), ENT_QUOTES, 'UTF-8') ?></li>
                    <li><?= htmlspecialchars(t('db_stat_auto_cleanup'), ENT_QUOTES, 'UTF-8') ?></li>
                    <li><?= htmlspecialchars(t('db_stat_realtime'), ENT_QUOTES, 'UTF-8') ?></li>
                </ul>
            </div>
        </div>
        
        <p><?= t('db_tip_html') ?></p>
    </div>
</div>

<!-- Generate Password Modal -->
<div id="generatePasswordModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeGeneratePasswordModal()">&times;</span>
        <h2>🔑 <?= htmlspecialchars(t('db_modal_title'), ENT_QUOTES, 'UTF-8') ?></h2>
        
        <form id="generatePasswordForm">
            <div class="form-group">
                <label for="genUsername"><?= htmlspecialchars(t('db_username_label'), ENT_QUOTES, 'UTF-8') ?></label>
                <input type="text" id="genUsername" name="username" required placeholder="<?= htmlspecialchars(t('db_enter_username_ph'), ENT_QUOTES, 'UTF-8') ?>">
                <small class="form-text"><?= htmlspecialchars(t('db_username_hint'), ENT_QUOTES, 'UTF-8') ?></small>
            </div>
            
<div class="form-group">
    <label for="genExpiresIn"><?= htmlspecialchars(t('db_expires_in_label'), ENT_QUOTES, 'UTF-8') ?></label>
    <select id="genExpiresIn" name="expires_in" required>
        <!-- ✅ Rövid időszakok -->
        <option value="10"><?= htmlspecialchars(tf('db_minutes', ['count' => 10]), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="30" selected><?= htmlspecialchars(tf('db_minutes', ['count' => 30]), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="60"><?= htmlspecialchars(t('db_hour1'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="120"><?= htmlspecialchars(tf('db_hours', ['count' => 2]), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="180"><?= htmlspecialchars(tf('db_hours', ['count' => 3]), ENT_QUOTES, 'UTF-8') ?></option>
        
        <!-- ✅ Közepes időszakok -->
        <option value="360"><?= htmlspecialchars(tf('db_hours', ['count' => 6]), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="720"><?= htmlspecialchars(tf('db_hours', ['count' => 12]), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="1440"><?= htmlspecialchars(t('db_day24'), ENT_QUOTES, 'UTF-8') ?></option>
        
        <!-- ✅ Hosszú időszakok -->
        <option value="2880"><?= htmlspecialchars(tf('db_days', ['count' => 2]), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="4320"><?= htmlspecialchars(tf('db_days', ['count' => 3]), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="10080"><?= htmlspecialchars(t('db_week1'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="20160"><?= htmlspecialchars(tf('db_weeks', ['count' => 2]), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="30240"><?= htmlspecialchars(tf('db_weeks', ['count' => 3]), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="43200"><?= htmlspecialchars(t('db_month1'), ENT_QUOTES, 'UTF-8') ?></option>
        
        <!-- ✅ Nagyon hosszú időszakok -->
        <option value="86400"><?= htmlspecialchars(tf('db_months', ['count' => 2]), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="129600"><?= htmlspecialchars(tf('db_months', ['count' => 3]), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="259200"><?= htmlspecialchars(tf('db_months', ['count' => 6]), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="525600"><?= htmlspecialchars(t('db_year1'), ENT_QUOTES, 'UTF-8') ?></option>
        
        <!-- ✅ Speciális -->
        <option value="0"><?= htmlspecialchars(t('db_never_expires'), ENT_QUOTES, 'UTF-8') ?></option>
    </select>
    <small class="form-text"><?= htmlspecialchars(t('db_validity_hint'), ENT_QUOTES, 'UTF-8') ?></small>
</div>
            
			<div class="form-group">
				<label for="genMaxUses"><?= htmlspecialchars(t('db_max_uses_label'), ENT_QUOTES, 'UTF-8') ?></label>
				<select id="genMaxUses" name="max_uses">
					<option value="10"><?= htmlspecialchars(tf('db_uses', ['count' => 10]), ENT_QUOTES, 'UTF-8') ?></option>
					<option value="50"><?= htmlspecialchars(tf('db_uses', ['count' => 50]), ENT_QUOTES, 'UTF-8') ?></option>
					<option value="100"><?= htmlspecialchars(tf('db_uses', ['count' => 100]), ENT_QUOTES, 'UTF-8') ?></option>
					<!-- ✅ Unlimited hozzáadva -->
					<option value="0"><?= htmlspecialchars(t('db_unlimited0'), ENT_QUOTES, 'UTF-8') ?></option>
				</select>
				<small class="form-text"><?= htmlspecialchars(t('db_max_uses_hint'), ENT_QUOTES, 'UTF-8') ?></small>
			</div>					
            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><?= htmlspecialchars(t('db_generate_password'), ENT_QUOTES, 'UTF-8') ?></button>
                <button type="button" class="btn btn-secondary" onclick="closeGeneratePasswordModal()"><?= htmlspecialchars(t('cancel'), ENT_QUOTES, 'UTF-8') ?></button>
            </div>
        </form>
        
        <div id="generatedPasswordResult" style="display: none; margin-top: 20px; padding: 15px; background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 8px;">
            <h3 style="color: #155724; margin-bottom: 10px;">✅ <?= htmlspecialchars(t('db_generated_title'), ENT_QUOTES, 'UTF-8') ?></h3>
            <div class="result-grid">
                <div class="result-item">
                    <strong><?= htmlspecialchars(t('db_username_label'), ENT_QUOTES, 'UTF-8') ?></strong> <span id="resultUsername"></span>
                </div>
                <div class="result-item">
                    <strong><?= htmlspecialchars(t('db_password_label'), ENT_QUOTES, 'UTF-8') ?></strong> <code id="resultPassword" style="font-size: 1.2rem; font-weight: bold; color: #155724; padding: 5px 10px; background: #fff; border: 1px dashed #28a745; border-radius: 4px;"></code>
                </div>
                <div class="result-item">
                    <strong><?= htmlspecialchars(t('db_expires_in_result'), ENT_QUOTES, 'UTF-8') ?></strong> <span id="resultExpires"></span> <?= htmlspecialchars(t('db_minutes_suffix'), ENT_QUOTES, 'UTF-8') ?>
                </div>
                <div class="result-item">
                    <strong><?= htmlspecialchars(t('db_max_uses_result'), ENT_QUOTES, 'UTF-8') ?></strong> <span id="resultMaxUses"></span> <?= htmlspecialchars(t('db_times_suffix'), ENT_QUOTES, 'UTF-8') ?>
                </div>
                <div class="result-item">
                    <strong><?= htmlspecialchars(t('db_expires_at_label'), ENT_QUOTES, 'UTF-8') ?></strong> <span id="resultExpiresAt"></span>
                </div>
            </div>
            
            <div style="margin-top: 15px; display: flex; gap: 10px;">
                <button class="btn btn-success" onclick="copyPassword()">📋 <?= htmlspecialchars(t('db_copy_password'), ENT_QUOTES, 'UTF-8') ?></button>
                <button class="btn btn-info" onclick="copyAllInfo()">📋 <?= htmlspecialchars(t('db_copy_all_info'), ENT_QUOTES, 'UTF-8') ?></button>
                <button class="btn btn-secondary" onclick="closeGeneratePasswordModal()"><?= htmlspecialchars(t('close'), ENT_QUOTES, 'UTF-8') ?></button>
            </div>
        </div>
    </div>
</div>
