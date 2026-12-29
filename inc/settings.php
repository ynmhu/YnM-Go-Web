<?php
// inc/settings.php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

if (!isset($_SESSION['username']) || $_SESSION['username'] === 'Guest') {
    exit;
}

$settingsUser = htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8');
$settingsRole = htmlspecialchars($_SESSION['role'] ?? 'user', ENT_QUOTES, 'UTF-8');
?>

<div class="dashboard-section" id="settings-section">
    <h3>⚙️ Settings</h3>
    <div class="section-header">
        <span>Signed in as <strong><?php echo $settingsUser; ?></strong> (<?php echo $settingsRole; ?>)</span>
    </div>

    <p class="settings-note">
        There is no separate settings page yet — the available settings live on the pages below.
    </p>

    <div class="settings-links">
        <button class="btn btn-secondary settings-link" data-page="ynmprofile">👤 Profile &amp; password</button>
        <button class="btn btn-secondary settings-link" data-page="ynmbotcontrol">🤖 Bot Control</button>
        <button class="btn btn-secondary settings-link" data-page="ynmchannels">📺 Channels</button>
        <button class="btn btn-secondary settings-link" data-page="ynmusers">👥 Users</button>
    </div>
</div>
