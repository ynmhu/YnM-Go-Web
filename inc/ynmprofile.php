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
    <h2>👤 <label for="profileNick"></label></h2>
    <button class="btn btn-primary" onclick="generateOwnPassword()"><?= htmlspecialchars(t('prof_generate_web_password'), ENT_QUOTES, 'UTF-8') ?></button>
</div>

<!-- Profil információk -->
<div class="profile-container">
    <div class="profile-card">
        <div class="profile-avatar" id="profileAvatarContainer">
            <div class="avatar-circle" id="profileAvatar">
                MA
            </div>
            <button class="avatar-upload-btn" onclick="openAvatarModal()" title="<?= htmlspecialchars(t('prof_change_avatar'), ENT_QUOTES, 'UTF-8') ?>">
                📷
            </button>
        </div>
        
        <div class="profile-info">
            <h2 id="profileUsername"><?= htmlspecialchars(t('loading'), ENT_QUOTES, 'UTF-8') ?></h2>
            <p class="profile-role" id="profileRole"><?= htmlspecialchars(t('prof_role_loading'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </div>
    
    <!-- Profil szerkesztő form -->
    <div class="profile-edit">
        <h3><?= htmlspecialchars(t('prof_edit_profile'), ENT_QUOTES, 'UTF-8') ?></h3>
        
 <form id="profileForm">
    <div class="form-group">
        <label for="profileNick"><?= htmlspecialchars(t('prof_nick_readonly'), ENT_QUOTES, 'UTF-8') ?></label>
        <input type="text" id="profileNick" readonly disabled>
    </div>
    
    <div class="form-group">
        <label for="profileEmail"><?= htmlspecialchars(t('prof_email'), ENT_QUOTES, 'UTF-8') ?></label>
        <input type="email" id="profileEmail" name="email" placeholder="your@email.com">
    </div>
    
    <div class="form-group">
        <label for="profileLang"><?= htmlspecialchars(t('language'), ENT_QUOTES, 'UTF-8') ?>:</label>
        <select id="profileLang" name="lang">
            <option value="En"><?= htmlspecialchars(t('prof_lang_en'), ENT_QUOTES, 'UTF-8') ?></option>
            <option value="Hu"><?= htmlspecialchars(t('prof_lang_hu'), ENT_QUOTES, 'UTF-8') ?></option>
            <option value="Ro"><?= htmlspecialchars(t('prof_lang_ro'), ENT_QUOTES, 'UTF-8') ?></option>
            <option value="Ru"><?= htmlspecialchars(t('prof_lang_ru'), ENT_QUOTES, 'UTF-8') ?></option>
            <option value="De"><?= htmlspecialchars(t('prof_lang_de'), ENT_QUOTES, 'UTF-8') ?></option>
        </select>
    </div>
    
		<div class="form-group">
			<label for="profileMyChar"><?= htmlspecialchars(t('prof_command_character'), ENT_QUOTES, 'UTF-8') ?></label>
			<select id="profileMyChar" name="mychar">
				<option value="!"><?= htmlspecialchars(t('prof_mychar_excl'), ENT_QUOTES, 'UTF-8') ?></option>
				<option value="."><?= htmlspecialchars(t('prof_mychar_dot'), ENT_QUOTES, 'UTF-8') ?></option>
				<option value="-"><?= htmlspecialchars(t('prof_mychar_dash'), ENT_QUOTES, 'UTF-8') ?></option>
			</select>
			<small class="form-text"><?= htmlspecialchars(t('prof_mychar_hint'), ENT_QUOTES, 'UTF-8') ?></small>
		</div>

    <div class="form-group">
        <label for="profileReplyMode"><?= htmlspecialchars(t('prof_reply_mode'), ENT_QUOTES, 'UTF-8') ?></label>
        <select id="profileReplyMode" name="reply_mode">
            <option value="private"><?= htmlspecialchars(t('prof_reply_private'), ENT_QUOTES, 'UTF-8') ?></option>
            <option value="notice"><?= htmlspecialchars(t('prof_reply_notice'), ENT_QUOTES, 'UTF-8') ?></option>
            <option value="channel"><?= htmlspecialchars(t('prof_reply_channel'), ENT_QUOTES, 'UTF-8') ?></option>
        </select>
        <small class="form-text"><?= htmlspecialchars(t('prof_reply_hint'), ENT_QUOTES, 'UTF-8') ?></small>
    </div>
    
    <!-- ✅ ÚJ MEZŐK -->
    <div class="form-group">
        <label for="profileWelcome"><?= htmlspecialchars(t('prof_welcome_msg'), ENT_QUOTES, 'UTF-8') ?></label>
        <textarea id="profileWelcome" name="welcome" rows="3" 
                  placeholder="<?= htmlspecialchars(t('prof_welcome_ph_opt'), ENT_QUOTES, 'UTF-8') ?>"></textarea>
        <small class="form-text"><?= htmlspecialchars(t('prof_welcome_hint'), ENT_QUOTES, 'UTF-8') ?></small>
    </div>
    <div class="form-group">
    <label for="profileWebsite"><?= htmlspecialchars(t('prof_website_homepage'), ENT_QUOTES, 'UTF-8') ?></label>
    <input type="url" id="profileWebsite" name="website" 
           placeholder="https://ynm.hu (<?= htmlspecialchars(t('c_optional'), ENT_QUOTES, 'UTF-8') ?>)">
    <small class="form-text"><?= htmlspecialchars(t('prof_website_hint'), ENT_QUOTES, 'UTF-8') ?></small>
</div>
    <div class="form-group">
        <label for="profileDiscordID">Discord ID:</label>
        <input type="text" id="profileDiscordID" name="discord_id" 
               placeholder="<?= htmlspecialchars(t('prof_discord_id_ph'), ENT_QUOTES, 'UTF-8') ?>">
    </div>
    
    <div class="form-group">
        <label for="profileTelegramID">Telegram ID:</label>
        <input type="text" id="profileTelegramID" name="telegram_id" 
               placeholder="<?= htmlspecialchars(t('prof_telegram_id_ph'), ENT_QUOTES, 'UTF-8') ?>">
    </div>
    
    <div class="form-group">
        <label for="profileFacebook">Facebook:</label>
        <input type="text" id="profileFacebook" name="facebook" 
               placeholder="<?= htmlspecialchars(t('prof_facebook_ph'), ENT_QUOTES, 'UTF-8') ?>">
    </div>
    
    <button type="submit" class="btn btn-primary"><?= htmlspecialchars(t('prof_save_changes'), ENT_QUOTES, 'UTF-8') ?></button>
</form>
    </div>
</div>

<!-- CHANGE PASSWORD SECTION -->
<div class="dashboard-section">
    <h3><?= htmlspecialchars(t('prof_change_password'), ENT_QUOTES, 'UTF-8') ?></h3>
    <div style="max-width: 600px;">
        <form id="changePasswordForm">
            <div class="form-group">
                <label for="currentPassword"><?= htmlspecialchars(t('prof_current_password'), ENT_QUOTES, 'UTF-8') ?></label>
                <input type="password" id="currentPassword" name="current_password" required 
                       placeholder="<?= htmlspecialchars(t('prof_current_password_ph'), ENT_QUOTES, 'UTF-8') ?>" autocomplete="current-password">
            </div>
            
            <div class="form-group">
                <label for="newPassword"><?= htmlspecialchars(t('prof_new_password'), ENT_QUOTES, 'UTF-8') ?></label>
                <input type="password" id="newPassword" name="new_password" required 
                       placeholder="<?= htmlspecialchars(t('prof_new_password_ph'), ENT_QUOTES, 'UTF-8') ?>" autocomplete="new-password">
                <small class="form-text"><?= htmlspecialchars(t('prof_password_min_hint'), ENT_QUOTES, 'UTF-8') ?></small>
            </div>
            
            <div class="form-group">
                <label for="confirmPassword"><?= htmlspecialchars(t('prof_confirm_password'), ENT_QUOTES, 'UTF-8') ?></label>
                <input type="password" id="confirmPassword" name="confirm_password" required 
                       placeholder="<?= htmlspecialchars(t('prof_confirm_password_ph'), ENT_QUOTES, 'UTF-8') ?>" autocomplete="new-password">
            </div>
            
            <div class="password-strength" id="passwordStrength">
                <div class="strength-bar"></div>
                <span class="strength-text"><?= htmlspecialchars(t('prof_password_strength_weak'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-warning"><?= htmlspecialchars(t('prof_change_password_btn'), ENT_QUOTES, 'UTF-8') ?></button>
                <button type="button" class="btn btn-secondary" onclick="resetPasswordForm()"><?= htmlspecialchars(t('prof_reset'), ENT_QUOTES, 'UTF-8') ?></button>
            </div>
            
            <p style="margin-top: 15px; color: #666; font-size: 0.9rem;">
                <?= t('prof_pw_important_note') ?>
            </p>
        </form>
    </div>
</div>

<!-- Statisztikák -->
<div class="stats-grid" style="margin-top: 30px;">
    <div class="stat-card">
        <div class="stat-icon">📊</div>
        <div class="stat-content">
            <h3><?= htmlspecialchars(t('prof_total_activities'), ENT_QUOTES, 'UTF-8') ?></h3>
            <div id="totalActivities" class="stat-value">-</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">🕒</div>
        <div class="stat-content">
            <h3><?= htmlspecialchars(t('prof_session_duration'), ENT_QUOTES, 'UTF-8') ?></h3>
            <div id="sessionDuration" class="stat-value">-</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">📅</div>
        <div class="stat-content">
            <h3><?= htmlspecialchars(t('prof_login_time'), ENT_QUOTES, 'UTF-8') ?></h3>
            <div id="loginTime" class="stat-value">-</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">🔑</div>
        <div class="stat-content">
            <h3><?= htmlspecialchars(t('prof_access_level'), ENT_QUOTES, 'UTF-8') ?></h3>
            <div id="accessLevel" class="stat-value">-</div>
        </div>
    </div>
</div>

<!-- Legutóbbi aktivitások -->
<div class="dashboard-section">
    <h3><?= htmlspecialchars(t('prof_recent_activity'), ENT_QUOTES, 'UTF-8') ?></h3>
    <div id="recentActivity" class="activity-list">
        <p style="color: #666;"><?= htmlspecialchars(t('prof_loading_recent'), ENT_QUOTES, 'UTF-8') ?></p>
    </div>
</div>

<!-- Adatvédelem -->
<div class="dashboard-section">
    <h3><?= htmlspecialchars(t('prof_privacy_security'), ENT_QUOTES, 'UTF-8') ?></h3>
    <div class="info-grid">
        <div class="info-item">
            <span class="info-label"><?= htmlspecialchars(t('prof_hostmask'), ENT_QUOTES, 'UTF-8') ?></span>
            <span class="info-value" id="profileHostmask">-</span>
        </div>
        
        <div class="info-item">
            <span class="info-label"><?= htmlspecialchars(t('prof_added_by'), ENT_QUOTES, 'UTF-8') ?></span>
            <span class="info-value" id="profileAddedBy">-</span>
        </div>
        
        <div class="info-item">
            <span class="info-label"><?= htmlspecialchars(t('prof_created_at'), ENT_QUOTES, 'UTF-8') ?></span>
            <span class="info-value" id="profileCreatedAt">-</span>
        </div>
    </div>
</div>

<!-- Avatar Upload Modal -->
<div id="avatarModal" class="modal">
    <div class="modal-content" style="max-width: 500px;">
        <span class="close" onclick="closeAvatarModal()">&times;</span>
        <h2>🖼️ <?= htmlspecialchars(t('prof_change_avatar'), ENT_QUOTES, 'UTF-8') ?></h2>
        
        <div class="avatar-options">
            <div class="avatar-option">
                <input type="radio" name="avatarType" value="initials" id="avatarInitials" checked>
                <label for="avatarInitials">
                    <strong><?= htmlspecialchars(t('prof_initials'), ENT_QUOTES, 'UTF-8') ?></strong><br>
                    <small><?= htmlspecialchars(t('prof_initials_hint'), ENT_QUOTES, 'UTF-8') ?></small>
                </label>
            </div>
            
            <div class="avatar-option">
                <input type="radio" name="avatarType" value="gravatar" id="avatarGravatar">
                <label for="avatarGravatar">
                    <strong>Gravatar</strong><br>
                    <small><?= htmlspecialchars(t('prof_gravatar_hint'), ENT_QUOTES, 'UTF-8') ?></small>
                </label>
            </div>
            
            <div class="avatar-option">
                <input type="radio" name="avatarType" value="upload" id="avatarUpload">
                <label for="avatarUpload">
                    <strong><?= htmlspecialchars(t('prof_upload_image'), ENT_QUOTES, 'UTF-8') ?></strong><br>
                    <small><?= htmlspecialchars(t('prof_upload_hint'), ENT_QUOTES, 'UTF-8') ?></small>
                </label>
            </div>
        </div>
        
        <div id="uploadSection" style="display: none; margin-top: 20px;">
            <form id="avatarUploadForm" enctype="multipart/form-data">
                <input type="file" id="avatarFile" name="avatar" accept="image/jpeg,image/png,image/gif,image/webp">
                <div id="imagePreview" style="margin-top: 10px;"></div>
            </form>
        </div>
        
        <div class="modal-actions" style="margin-top: 20px;">
            <button class="btn btn-primary" onclick="saveAvatar()"><?= htmlspecialchars(t('prof_save_avatar'), ENT_QUOTES, 'UTF-8') ?></button>
            <button class="btn btn-secondary" onclick="closeAvatarModal()"><?= htmlspecialchars(t('cancel'), ENT_QUOTES, 'UTF-8') ?></button>
        </div>
    </div>
</div>

<!-- Generated Password Modal -->
<div id="generatedPasswordModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeGeneratedPasswordModal()">&times;</span>
        <h2><?= htmlspecialchars(t('prof_your_web_password'), ENT_QUOTES, 'UTF-8') ?></h2>
        
        <div style="padding: 20px; background: #d4edda; border-radius: 8px; text-align: center;">
            <p><strong><?= htmlspecialchars(t('prof_generated_password'), ENT_QUOTES, 'UTF-8') ?></strong></p>
            <div id="generatedPassword" style="font-size: 2.5rem; font-weight: bold; color: #155724; margin: 20px 0; font-family: 'Courier New', monospace;">
                ------
            </div>
            <p><strong><?= htmlspecialchars(t('prof_valid_for'), ENT_QUOTES, 'UTF-8') ?></strong> <span id="generatedPasswordExpiry">30</span> <?= htmlspecialchars(t('prof_minutes'), ENT_QUOTES, 'UTF-8') ?></p>
            <button class="btn btn-secondary" onclick="copyGeneratedPassword()"><?= htmlspecialchars(t('prof_copy_password'), ENT_QUOTES, 'UTF-8') ?></button>
        </div>
        
        <p style="margin-top: 20px; color: #666; font-size: 0.9rem;">
            <?= htmlspecialchars(t('prof_generated_pw_note'), ENT_QUOTES, 'UTF-8') ?>
        </p>
    </div>
</div>

<!-- Confirmation Modal for Password Change -->
<div id="confirmPasswordChangeModal" class="modal">
    <div class="modal-content" style="max-width: 500px;">
        <span class="close" onclick="closeConfirmPasswordModal()">&times;</span>
        <h2><?= htmlspecialchars(t('prof_confirm_pw_change'), ENT_QUOTES, 'UTF-8') ?></h2>
        
        <div style="padding: 20px; background: #fff3cd; border-radius: 8px; margin: 20px 0;">
            <p><strong><?= htmlspecialchars(t('prof_confirm_pw_sure'), ENT_QUOTES, 'UTF-8') ?></strong></p>
            <p><?= htmlspecialchars(t('prof_confirm_pw_relogin'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        
        <div class="modal-actions">
            <button class="btn btn-warning" onclick="confirmPasswordChange()"><?= htmlspecialchars(t('prof_yes_change_password'), ENT_QUOTES, 'UTF-8') ?></button>
            <button class="btn btn-secondary" onclick="closeConfirmPasswordModal()"><?= htmlspecialchars(t('cancel'), ENT_QUOTES, 'UTF-8') ?></button>
        </div>
    </div>
</div>

