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
    $userRole = $_SESSION['role'] ?? 'user';
    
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
<div class="page-header">
    <h2><?= htmlspecialchars(t('users_global_access'), ENT_QUOTES, 'UTF-8') ?></h2>
    <button class="btn btn-primary" id="addUserBtn"><?= htmlspecialchars(t('users_add_user'), ENT_QUOTES, 'UTF-8') ?></button>
</div>

<!-- Keresés és szűrés -->
<div class="filters">
    <input type="text" id="userSearch" placeholder="<?= htmlspecialchars(t('users_search_ph'), ENT_QUOTES, 'UTF-8') ?>" class="search-input">
    
    <select id="roleFilter" class="filter-select">
        <option value=""><?= htmlspecialchars(t('users_all_roles'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="user"><?= htmlspecialchars(t('level_user'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="vip"><?= htmlspecialchars(t('level_vip'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="mod"><?= htmlspecialchars(t('users_moderator'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="admin"><?= htmlspecialchars(t('level_admin'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="owner"><?= htmlspecialchars(t('level_owner'), ENT_QUOTES, 'UTF-8') ?></option>
    </select>
    
    <button class="btn btn-secondary" onclick="refreshUsers()">🔄 <?= htmlspecialchars(t('c_refresh'), ENT_QUOTES, 'UTF-8') ?></button>
    <button class="btn btn-warning" onclick="exportUsers()"><?= htmlspecialchars(t('users_export_csv'), ENT_QUOTES, 'UTF-8') ?></button>
</div>

<!-- Felhasználók táblázat -->
<div class="table-container">
    <table id="usersTable" class="data-table">
<thead>
  <tr>
    <th>ID</th>
    <th><?= htmlspecialchars(t('nick'), ENT_QUOTES, 'UTF-8') ?></th>
    <th><?= htmlspecialchars(t('users_email'), ENT_QUOTES, 'UTF-8') ?></th>
    <th><?= htmlspecialchars(t('users_role'), ENT_QUOTES, 'UTF-8') ?></th>
    <th><?= htmlspecialchars(t('users_irc_hostmask'), ENT_QUOTES, 'UTF-8') ?></th>
    <th><?= htmlspecialchars(t('users_whatsapp'), ENT_QUOTES, 'UTF-8') ?></th>
    <th><?= htmlspecialchars(t('users_lang_short'), ENT_QUOTES, 'UTF-8') ?></th>
    <th>MyChar</th>
    <th><?= htmlspecialchars(t('users_actions'), ENT_QUOTES, 'UTF-8') ?></th>
  </tr>
</thead>

        <tbody id="usersTableBody">
            <tr>
                <td colspan="10" style="text-align: center; color: #666;"><?= htmlspecialchars(t('users_loading_users'), ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
        </tbody>
    </table>
</div>
<!-- Felhasználó adatai szerkesztő MODÁL -->
<div id="userEditModal" class="modal">
  <div class="modal-content modal-large">
    <span class="close" onclick="closeUserEditModal()">&times;</span>
    <h2 id="modalEditTitle"><?= htmlspecialchars(t('users_edit_title'), ENT_QUOTES, 'UTF-8') ?></h2>
    <form id="userEditForm">
      <input type="hidden" id="editUserIdModal" name="id">

      <div class="form-row">
        <div class="form-group">
          <label><?= htmlspecialchars(t('nick'), ENT_QUOTES, 'UTF-8') ?></label>
          <input type="text" id="editNick" name="nick" autocomplete="username">
        </div>
        <div class="form-group">
          <label><?= htmlspecialchars(t('users_email'), ENT_QUOTES, 'UTF-8') ?></label>
          <input type="email" id="editEmail" name="email" autocomplete="email">
        </div>
      </div>
      
      <div class="form-row">
        <div class="form-group">
          <label><?= htmlspecialchars(t('users_role'), ENT_QUOTES, 'UTF-8') ?></label>
          <select id="editRole" name="role">
            <option value="user"><?= htmlspecialchars(t('level_user'), ENT_QUOTES, 'UTF-8') ?></option>
            <option value="vip"><?= htmlspecialchars(t('level_vip'), ENT_QUOTES, 'UTF-8') ?></option>
            <option value="mod"><?= htmlspecialchars(t('level_mod'), ENT_QUOTES, 'UTF-8') ?></option>
            <option value="admin"><?= htmlspecialchars(t('level_admin'), ENT_QUOTES, 'UTF-8') ?></option>
            <option value="owner"><?= htmlspecialchars(t('level_owner'), ENT_QUOTES, 'UTF-8') ?></option>
          </select>
        </div>
        <div class="form-group">
          <label><?= htmlspecialchars(t('users_irc_hostmask'), ENT_QUOTES, 'UTF-8') ?></label>
          <input type="text" id="editHostmask" name="hostmask" autocomplete="off">
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label><?= htmlspecialchars(t('users_wa_phone_label'), ENT_QUOTES, 'UTF-8') ?></label>
          <input type="tel" id="editWhatsappPhone" name="whatsapp_phone"
                 placeholder="<?= htmlspecialchars(t('users_wa_phone_ph'), ENT_QUOTES, 'UTF-8') ?>" autocomplete="off">
        </div>
        <div class="form-group">
          <label><?= htmlspecialchars(t('users_wa_hostmask_label'), ENT_QUOTES, 'UTF-8') ?></label>
          <input type="text" id="editWhatsappHostmask" name="whatsapp_hostmask" autocomplete="off"
                 placeholder="<?= htmlspecialchars(t('users_wa_hostmask_ph'), ENT_QUOTES, 'UTF-8') ?>">
        </div>
      </div>

      <div class="form-group">
        <label><?= htmlspecialchars(t('users_channel_roles_label'), ENT_QUOTES, 'UTF-8') ?></label>
        <input type="text" id="editChannelRoles" name="channel_roles" autocomplete="off"
               placeholder="<?= htmlspecialchars(t('users_channel_roles_ph'), ENT_QUOTES, 'UTF-8') ?>">
      </div>
      
      <div class="form-row">
        <div class="form-group">
          <label><?= htmlspecialchars(t('users_added_by'), ENT_QUOTES, 'UTF-8') ?></label>
          <input type="text" id="editAddedBy" name="added_by" autocomplete="off">
        </div>
        <div class="form-group">
          <label><?= htmlspecialchars(t('language'), ENT_QUOTES, 'UTF-8') ?></label>
          <select id="editLang" name="lang" autocomplete="off">
            <option value="En"><?= htmlspecialchars(t('users_lang_en'), ENT_QUOTES, 'UTF-8') ?></option>
            <option value="Hu"><?= htmlspecialchars(t('users_lang_hu'), ENT_QUOTES, 'UTF-8') ?></option>
            <option value="Ro"><?= htmlspecialchars(t('users_lang_ro'), ENT_QUOTES, 'UTF-8') ?></option>
          </select>
        </div>
      </div>
      
      <div class="form-row">
        <div class="form-group">
          <label>MyChar</label>
          <select id="editMychar" name="mychar" autocomplete="off">
            <option value="!"><?= htmlspecialchars(t('users_mychar_excl'), ENT_QUOTES, 'UTF-8') ?></option>
            <option value="-"><?= htmlspecialchars(t('users_mychar_dash'), ENT_QUOTES, 'UTF-8') ?></option>
            <option value="."><?= htmlspecialchars(t('users_mychar_dot'), ENT_QUOTES, 'UTF-8') ?></option>
          </select>
        </div>
        <div class="form-group">
          <label><?= htmlspecialchars(t('users_invites'), ENT_QUOTES, 'UTF-8') ?></label>
          <input type="number" id="editInvites" name="invites" autocomplete="off">
        </div>
      </div>
      
      <div class="form-group">
        <label><?= htmlspecialchars(t('users_welcome_msg'), ENT_QUOTES, 'UTF-8') ?></label>
        <textarea id="editWelcome" name="welcome" rows="2" autocomplete="off"></textarea>
      </div>
      
      <div class="form-row">
	  
			         <div class="form-group">
					<label><?= htmlspecialchars(t('users_website'), ENT_QUOTES, 'UTF-8') ?></label>
				<input type="url" id="editWebsite" name="website" placeholder="https://example.com" autocomplete="off">
			</div>
        <div class="form-group">
          <label>Discord ID</label>
          <input type="text" id="editDiscord" name="discord_id" autocomplete="off">
        </div>
        <div class="form-group">
          <label>Telegram ID</label>
          <input type="text" id="editTelegram" name="telegram_id" autocomplete="off">
        </div>
        <div class="form-group">
          <label>Facebook</label>
          <input type="text" id="editFacebook" name="facebook" autocomplete="off">
        </div>
      </div>
      
      <div class="form-group">
        <label><?= htmlspecialchars(t('users_password_change_opt'), ENT_QUOTES, 'UTF-8') ?></label>
        <input type="password" id="editPass" name="pass" 
               placeholder="<?= htmlspecialchars(t('users_new_password_ph'), ENT_QUOTES, 'UTF-8') ?>"
               autocomplete="new-password">
      </div>
      
      <!-- Read-only information -->
      <div class="form-row">
        <div class="form-group">
          <label><?= htmlspecialchars(t('users_created_at'), ENT_QUOTES, 'UTF-8') ?></label>
          <input type="text" id="editCreatedAt" name="created_at" <?php echo hasRoleLocal('owner') ? '' : 'disabled'; ?> autocomplete="off">
        </div>
        <div class="form-group">
          <label><?= htmlspecialchars(t('users_last_login'), ENT_QUOTES, 'UTF-8') ?></label>
          <input type="text" id="editLastLogin" name="last_login" <?php echo hasRoleLocal('owner') ? '' : 'disabled'; ?> autocomplete="off">
        </div>
      </div>

      <button type="submit" class="btn btn-primary"><?= htmlspecialchars(t('c_save'), ENT_QUOTES, 'UTF-8') ?></button>
      <button type="button" class="btn btn-secondary" onclick="closeUserEditModal()"><?= htmlspecialchars(t('cancel'), ENT_QUOTES, 'UTF-8') ?></button>
    </form>
  </div>
</div>

<!-- Add/Edit User Modal -->
<div id="addUserModal" class="modal">
    <div class="modal-content modal-large">
        <span class="close" onclick="closeAddUserModal()">&times;</span>
        <h2 id="modalTitle"><?= htmlspecialchars(t('users_add_new_user'), ENT_QUOTES, 'UTF-8') ?></h2>
        
        <form id="addUserForm">
            <input type="hidden" id="editUserId" name="id">
            
            <div class="form-row">
                <div class="form-group">
                    <label for="newNick"><?= htmlspecialchars(t('nick'), ENT_QUOTES, 'UTF-8') ?>: *</label>
                    <input type="text" id="newNick" name="nick" required autocomplete="username">
                </div>
                
                <div class="form-group">
                    <label for="newEmail"><?= htmlspecialchars(t('users_email'), ENT_QUOTES, 'UTF-8') ?>:</label>
                    <input type="email" id="newEmail" name="email" 
                           placeholder="user@example.com" autocomplete="email">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="newHostmask"><?= htmlspecialchars(t('users_irc_hostmask'), ENT_QUOTES, 'UTF-8') ?>:</label>
                    <input type="text" id="newHostmask" name="hostmask"
                           placeholder="<?= htmlspecialchars(t('users_hostmask_ph'), ENT_QUOTES, 'UTF-8') ?>" autocomplete="off">
                </div>

                <div class="form-group">
                    <label for="newWhatsappPhone"><?= htmlspecialchars(t('users_wa_phone_label'), ENT_QUOTES, 'UTF-8') ?>:</label>
                    <input type="tel" id="newWhatsappPhone" name="whatsapp_phone"
                           placeholder="+407..." autocomplete="off">
                </div>
                
                <div class="form-group">
                    <label for="newRole"><?= htmlspecialchars(t('users_role'), ENT_QUOTES, 'UTF-8') ?>:</label>
                    <select id="newRole" name="role" required autocomplete="off">
                        <option value="user"><?= htmlspecialchars(t('level_user'), ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="vip"><?= htmlspecialchars(t('level_vip'), ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="mod"><?= htmlspecialchars(t('users_moderator'), ENT_QUOTES, 'UTF-8') ?></option>
                        <?php if (hasRoleLocal('admin')): ?>
                        <option value="admin"><?= htmlspecialchars(t('level_admin'), ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endif; ?>
                        <?php if (hasRoleLocal('owner')): ?>
                        <option value="owner"><?= htmlspecialchars(t('level_owner'), ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endif; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="newLang"><?= htmlspecialchars(t('language'), ENT_QUOTES, 'UTF-8') ?>:</label>
                    <select id="newLang" name="lang" autocomplete="off">
                        <option value="en">🇬🇧 <?= htmlspecialchars(t('users_lang_en'), ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="hu">🇭🇺 <?= htmlspecialchars(t('users_lang_hu'), ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="ro">🇷🇴 <?= htmlspecialchars(t('users_lang_ro'), ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="ru">🇷🇺 <?= htmlspecialchars(t('users_lang_ru'), ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="de">🇩🇪 <?= htmlspecialchars(t('users_lang_de'), ENT_QUOTES, 'UTF-8') ?></option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="newMyChar"><?= htmlspecialchars(t('users_command_char'), ENT_QUOTES, 'UTF-8') ?>:</label>
                    <select id="newMyChar" name="mychar" autocomplete="off">
                        <option value="!"><?= htmlspecialchars(t('users_exclamation'), ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="-"><?= htmlspecialchars(t('users_dash'), ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="."><?= htmlspecialchars(t('users_dot'), ENT_QUOTES, 'UTF-8') ?></option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="newPass"><?= htmlspecialchars(t('users_password_optional'), ENT_QUOTES, 'UTF-8') ?>:</label>
                    <input type="password" id="newPass" name="pass" 
                           placeholder="<?= htmlspecialchars(t('users_leave_empty_none'), ENT_QUOTES, 'UTF-8') ?>"
                           autocomplete="new-password">
                </div>
                
                <div class="form-group">
                    <label for="newInvites"><?= htmlspecialchars(t('users_invites'), ENT_QUOTES, 'UTF-8') ?>:</label>
                    <input type="number" id="newInvites" name="invites" value="0" min="0" autocomplete="off">
                </div>
            </div>
            
            <div class="form-group">
                <label for="newWelcome"><?= htmlspecialchars(t('users_welcome_msg'), ENT_QUOTES, 'UTF-8') ?>:</label>
                <textarea id="newWelcome" name="welcome" rows="2" 
                          placeholder="<?= htmlspecialchars(t('users_welcome_ph'), ENT_QUOTES, 'UTF-8') ?>" autocomplete="off"></textarea>
            </div>
   
<div class="form-row">
    <!-- ✅ JAVÍTVA: id="newWebsite" (nem editWebsite!) -->
    <div class="form-group">
        <label for="newWebsite"><?= htmlspecialchars(t('users_website'), ENT_QUOTES, 'UTF-8') ?>:</label>
        <input type="url" id="newWebsite" name="website" placeholder="https://example.com" autocomplete="off">
    </div>
    
    <div class="form-group">
        <label for="newDiscord">Discord ID:</label>
        <input type="text" id="newDiscord" name="discord_id" 
               placeholder="123456789012345678" autocomplete="off">
    </div>
    
    <div class="form-group">
        <label for="newTelegram">Telegram ID:</label>
        <input type="text" id="newTelegram" name="telegram_id" 
               placeholder="@username" autocomplete="off">
    </div>
</div>

<div class="form-group">
    <label for="newFacebook">Facebook:</label>
    <input type="text" id="newFacebook" name="facebook" 
           placeholder="facebook.com/username" autocomplete="off">
</div>
            
            <button type="submit" class="btn btn-primary" id="submitBtn"><?= htmlspecialchars(t('users_add_user'), ENT_QUOTES, 'UTF-8') ?></button>
            <button type="button" class="btn btn-secondary" onclick="closeAddUserModal()"><?= htmlspecialchars(t('cancel'), ENT_QUOTES, 'UTF-8') ?></button>
        </form>
    </div>
</div>

<!-- View User Details Modal -->
<div id="viewUserModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeViewUserModal()">&times;</span>
        <h2><?= htmlspecialchars(t('users_user_details'), ENT_QUOTES, 'UTF-8') ?></h2>
        <div id="userDetailsContent">
            <?= htmlspecialchars(t('loading'), ENT_QUOTES, 'UTF-8') ?>
        </div>
    </div>
</div>
