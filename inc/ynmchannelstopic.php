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

//inc/ynmchannelstopic.php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/lang.php';

function hasRoleLocal($requiredRole) {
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

if (!isset($_SESSION['username']) || $_SESSION['username'] === 'Guest') {
    exit;
}
?>

<div class="dashboard-section" id="channels-topic-section">
    <h3>📝 <?= htmlspecialchars(t('topic_title'), ENT_QUOTES, 'UTF-8') ?></h3>
    <div class="section-header">
        <span><?= htmlspecialchars(t('topic_with_count'), ENT_QUOTES, 'UTF-8') ?> <span id="channelsWithTopicCount">0 / 0</span></span>
        <button id="refreshTopicsBtn" class="btn btn-secondary">🔄 <?= htmlspecialchars(t('c_refresh'), ENT_QUOTES, 'UTF-8') ?></button>
    </div>

    <table id="channelsTopicTable" class="channels-table">
        <thead>
            <tr>
                <th>ID</th>
                <th><?= htmlspecialchars(t('channel'), ENT_QUOTES, 'UTF-8') ?></th>
                <th><?= htmlspecialchars(t('topic_current'), ENT_QUOTES, 'UTF-8') ?></th>
                <th><?= htmlspecialchars(t('topic_set_by'), ENT_QUOTES, 'UTF-8') ?></th>
                <th><?= htmlspecialchars(t('topic_set_at'), ENT_QUOTES, 'UTF-8') ?></th>
                <th><?= htmlspecialchars(t('c_action'), ENT_QUOTES, 'UTF-8') ?></th>
            </tr>
        </thead>
        <tbody id="channelsTopicTableBody">
            <tr><td colspan="6"><?= htmlspecialchars(t('loading'), ENT_QUOTES, 'UTF-8') ?></td></tr>
        </tbody>
    </table>
</div>

<?php if (hasRoleLocal('vip')): ?>
  <button id="showClearTopicBtn" class="btn btn-warning">🗑️ <?= htmlspecialchars(t('topic_clear'), ENT_QUOTES, 'UTF-8') ?></button>
<?php endif; ?>

<!-- Clear Topic Modal -->
<?php if (hasRoleLocal('vip')): ?>
<div id="clearTopicModal" class="modal">
    <div class="modal-content modal-content-wide">
        <span class="close" title="<?= htmlspecialchars(t('close'), ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars(t('close'), ENT_QUOTES, 'UTF-8') ?>" onclick="closeModal('clearTopicModal')">&times;</span>
        <h3><?= htmlspecialchars(t('topic_clear_title'), ENT_QUOTES, 'UTF-8') ?></h3>
        <form id="clearTopicForm">
            <label><?= htmlspecialchars(t('topic_select_label'), ENT_QUOTES, 'UTF-8') ?>
                <select id="clearTopicChannelSelect" name="channel_id" required>
                    <option value=""><?= htmlspecialchars(t('topic_select_option'), ENT_QUOTES, 'UTF-8') ?></option>
                </select>
            </label>
            <p style="color: #ff6b6b; margin-top: 10px;">
                ⚠️ <?= htmlspecialchars(t('topic_clear_warning'), ENT_QUOTES, 'UTF-8') ?>
            </p>
            <button type="submit" class="btn btn-danger"><?= htmlspecialchars(t('topic_clear'), ENT_QUOTES, 'UTF-8') ?></button>
            <button type="button" class="btn btn-secondary" onclick="closeModal('clearTopicModal')"><?= htmlspecialchars(t('cancel'), ENT_QUOTES, 'UTF-8') ?></button>
        </form>
    </div>
</div>
<?php endif; ?>


<?php if (hasRoleLocal('vip')): ?>
<div id="editTopicModal" class="modal" aria-hidden="true">
  <div class="modal-content">
    <span class="close" title="<?= htmlspecialchars(t('close'), ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars(t('close'), ENT_QUOTES, 'UTF-8') ?>" onclick="closeModal('editTopicModal')">&times;</span>
    <h3><?= htmlspecialchars(t('topic_edit_title'), ENT_QUOTES, 'UTF-8') ?></h3>

    <form id="editTopicForm">
      <input type="hidden" id="editTopicChannelId" name="id" value="">

      <div style="margin-bottom:10px;">
        <label><?= htmlspecialchars(t('channel'), ENT_QUOTES, 'UTF-8') ?>:</label>
        <div id="editTopicChannelName" style="font-weight:600;"></div>
      </div>

      <label for="editTopicTextarea"><?= htmlspecialchars(t('topic_new'), ENT_QUOTES, 'UTF-8') ?></label>
      <textarea id="editTopicTextarea" name="topic" rows="4" maxlength="500"
                placeholder="<?= htmlspecialchars(t('topic_placeholder'), ENT_QUOTES, 'UTF-8') ?>"></textarea>

      <div style="display:flex; gap:10px; margin-top:12px;">
        <button type="submit" class="btn btn-primary">💾 <?= htmlspecialchars(t('c_save'), ENT_QUOTES, 'UTF-8') ?></button>
        <button type="button" class="btn btn-secondary" onclick="closeModal('editTopicModal')"><?= htmlspecialchars(t('cancel'), ENT_QUOTES, 'UTF-8') ?></button>
        <button type="button" id="clearTopicInlineBtn" class="btn btn-danger">🗑️ <?= htmlspecialchars(t('topic_delete'), ENT_QUOTES, 'UTF-8') ?></button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>
