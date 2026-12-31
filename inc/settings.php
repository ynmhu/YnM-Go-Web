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

// inc/settings.php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/lang.php';

if (!isset($_SESSION['username']) || $_SESSION['username'] === 'Guest') {
    exit;
}

$settingsUser = htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8');
$settingsRole = htmlspecialchars($_SESSION['role'] ?? 'user', ENT_QUOTES, 'UTF-8');
?>

<div class="dashboard-section" id="settings-section">
    <h3>⚙️ <?= htmlspecialchars(t('settings'), ENT_QUOTES, 'UTF-8') ?></h3>
    <div class="section-header">
        <span><?= htmlspecialchars(t('set_signed_in'), ENT_QUOTES, 'UTF-8') ?> <strong><?php echo $settingsUser; ?></strong> (<?php echo $settingsRole; ?>)</span>
    </div>

    <p class="settings-note">
        <?= htmlspecialchars(t('set_note'), ENT_QUOTES, 'UTF-8') ?>
    </p>

    <div class="settings-links">
        <button class="btn btn-secondary settings-link" data-page="ynmprofile"><?= htmlspecialchars(t('set_profile_pw'), ENT_QUOTES, 'UTF-8') ?></button>
        <button class="btn btn-secondary settings-link" data-page="ynmbotcontrol">🤖 <?= htmlspecialchars(t('bot_control'), ENT_QUOTES, 'UTF-8') ?></button>
        <button class="btn btn-secondary settings-link" data-page="ynmchannels">📺 <?= htmlspecialchars(t('p_channels'), ENT_QUOTES, 'UTF-8') ?></button>
        <button class="btn btn-secondary settings-link" data-page="ynmusers">👥 <?= htmlspecialchars(t('p_users'), ENT_QUOTES, 'UTF-8') ?></button>
    </div>
</div>
