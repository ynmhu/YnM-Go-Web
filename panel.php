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

// panel.php (korábbi index.php, admin panel)
// session_start az auth.php-ban történik (YNM_ADMIN_SESSION), itt nem indítjuk el előbb
require_once 'config.php';
require_once 'auth.php';
require_once __DIR__ . '/inc/lang.php';
require_once __DIR__ . '/inc/asset.php';
require_once __DIR__ . '/inc/og.php';
ynm_lang(); // ?lang= feldolgozása + cookie mentése
// Admin Panel verzió (inc/panel-version.php, bump: ~/bin/ynm-panel-bump.sh)
$panelVersion = '2.3';
$panelVersionFile = __DIR__ . '/inc/panel-version.php';
if (is_file($panelVersionFile)) {
    $v = require $panelVersionFile;
    if (is_string($v) && preg_match('/^[0-9]+(\.[0-9]+){1,2}$/', $v)) {
        $panelVersion = $v;
    }
}


// DEBUG - session tartalom

// alapértelmezések
date_default_timezone_set('Europe/Bucharest');
$page = $_GET['page'] ?? 'ynm';
$username = $_SESSION['username'] ?? 'Guest';
$globalRole = $_SESSION['role'] ?? 'user';
$effectiveRole = $_SESSION['effective_role'] ?? $globalRole;
$isLoggedIn = isset($_SESSION['username']) && $_SESSION['username'] !== 'Guest';
// Panel nyelvváltás szinkron botra: csak bejelentkezett admin/owner explicit
// ?lang=hu|ro|en|ru|de választása állítja a közös bot-alapnyelvet API-n keresztül.
// A bot maga hu/ro/en nyelvet tud: RU felületnél angol (en) fallback megy a botnak.
// Vendég/látogató nyelvváltása csak az oldalt érinti, a botot nem.
if ($isLoggedIn && in_array(strtolower((string)$globalRole), ['admin', 'owner'], true)) {
    $reqLang = strtolower((string)($_GET['lang'] ?? ''));
    if (in_array($reqLang, ['hu', 'ro', 'en', 'ru', 'de'], true) && function_exists('callBotAPI')) {
        callBotAPI('POST', '/language', ['language' => $reqLang]);
    }
}

// DEBUG







$page = $_GET['page'] ?? 'ynm';
   $allowed_pages = ['ynm', 'ynmsystem', 'ynmstatus', 'users', 'channels', 'channel_users', 'database', 'logs', 'plugins', 'profile', 'ynmmultibots'];
   
   if (!in_array($page, $allowed_pages)) {
       $page = 'ynm';
   }
   

// Jogosultság ellenőrzés
if (!canAccessPage($page)) {
    $page = 'ynm';
}
// Márkus (2026-12-31): a futurisztikus Rendszer oldal a panel nyitóoldala
// belépés előtt is: ?page=ynm (és az alapértelmezett panel) ezt mutatja,
// bent a Rendszer menüpont is megmarad, a régi státusz ynmstatus alatt él.
$assetPage = in_array($page, ['ynm', 'ynmsystem'], true) ? 'ynmsystem' : $page;
$pageTitle = $assetPage === 'ynmsystem' ? t('nav_system') : ucfirst($page);

?>
<!DOCTYPE html>
<html lang="<?= ynm_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
	<meta name="description" content="<?= htmlspecialchars(t('panel_meta_description'), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="author" content="Markus">
	<meta name="keywords" content="YnM-Go, Docker, Irc, Mirc, Ircd, GoLang, Markus, YnM, BoT, MircBot, IrcBot" />
    <title>YnM-Go Admin Panel - <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
	<meta name="title" content="YnM-Go Admin Panel" />
	<?= ynm_og_tags('YnM-Go Admin Panel - ' . $pageTitle, t('panel_meta_description'), ynm_og_image('panel'), 'https://ynm-go.ynm.hu/panel.php') ?>
	 <meta name="supported-color-schemes" content="light dark" />
    <link rel="icon" type="image/png" sizes="16x16" href="<?= htmlspecialchars(ynm_asset_url('dist/img/favicon-16x16.png'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= htmlspecialchars(ynm_asset_url('dist/img/favicon-32x32.png'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="icon" type="image/png" sizes="48x48" href="<?= htmlspecialchars(ynm_asset_url('dist/img/favicon-48x48.png'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= htmlspecialchars(ynm_asset_url('dist/img/apple-touch-icon.png'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="manifest" href="<?= htmlspecialchars(ynm_asset_url('dist/img/site.webmanifest'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="icon" sizes="192x192" href="<?= htmlspecialchars(ynm_asset_url('dist/img/android-chrome-192x192.png'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="icon" sizes="512x512" href="<?= htmlspecialchars(ynm_asset_url('dist/img/android-chrome-512x512.png'), ENT_QUOTES, 'UTF-8') ?>">
  <link href="<?= htmlspecialchars(ynm_asset_url('dist/css/bootstrap.min.css'), ENT_QUOTES, 'UTF-8') ?>" rel="stylesheet">
  <link rel="stylesheet" href="<?= htmlspecialchars(ynm_asset_url('dist/css/all.min.css'), ENT_QUOTES, 'UTF-8') ?>">
  <link rel="stylesheet" href="<?= htmlspecialchars(ynm_asset_url('dist/css/ynm-footer.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(ynm_asset_url('dist/css/ynm-bal.css'), ENT_QUOTES, 'UTF-8') ?>">
	<link rel="stylesheet" href="<?= htmlspecialchars(ynm_asset_url('dist/css/ynm-index.css'), ENT_QUOTES, 'UTF-8') ?>">
	<link rel="stylesheet" href="<?= htmlspecialchars(ynm_asset_url('css/' . $assetPage . '.css'), ENT_QUOTES, 'UTF-8') ?>">
	<link rel="stylesheet" href="<?= htmlspecialchars(ynm_asset_url('css/panel-theme.css'), ENT_QUOTES, 'UTF-8') ?>">

<style>
/* Vissza gomb + nyelvváltó */
.back-home-btn{font-weight:700;white-space:nowrap}
.lang-switch{flex:0 0 auto;max-width:132px;padding:4px 6px;border:1px solid rgba(128,140,170,.45);border-radius:9px;background:transparent;color:inherit;font-size:.85rem;font-weight:700;cursor:pointer}@media(max-width:640px){.lang-switch{max-width:104px;font-size:.8rem}}
.sidebar-back{display:block;margin:0 12px 12px;padding:10px 14px;border-radius:10px;background:linear-gradient(135deg,#4da3ff,#7c5cff);color:#fff!important;font-weight:800;text-align:center;text-decoration:none}
.sidebar-back:hover{filter:brightness(1.12);text-decoration:none;color:#fff!important}
@media(max-width:640px){.back-home-btn .back-label{display:none}}
/* Login modal mindig a backdrop felett legyen */
.modal { z-index: 1060 !important; }
.modal-backdrop { z-index: 1050 !important; }
.modal-backdrop.show { opacity: .5 !important; }
</style>
</head>

<body class="<?= $isLoggedIn ? 'ynm-logged-in' : 'ynm-guest' ?>">
<script id="ynm-theme-early">(function(){try{var t=localStorage.getItem('ynm-theme');if(t!=='light'&&t!=='dark'){t=window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';}if(t==='dark')document.body.classList.add('theme-dark');document.documentElement.setAttribute('data-theme',t);document.documentElement.setAttribute('data-bs-theme',t);}catch(e){}})();</script>
<?= lang_sync_script() ?>
<?= ynm_i18n_script() ?>
  <?php if ($isLoggedIn): ?>
  <!-- Sidebar: csak bejelentkezve létezik a DOM-ban (Márkus) -->
  <nav id="layoutSidenav_nav" aria-label="<?= htmlspecialchars(t('c_sidebar'), ENT_QUOTES, 'UTF-8') ?>">
    <div class="sb-sidenav">
      <div class="px-3 mb-3">
    <a href="/panel.php" class="d-flex align-items-center text-decoration-none">
      <picture><source type="image/avif" srcset="<?= htmlspecialchars(ynm_asset_url('dist/img/ynm-go-logo-96.avif'), ENT_QUOTES, 'UTF-8') ?> 96w,<?= htmlspecialchars(ynm_asset_url('dist/img/ynm-go-logo-192.avif'), ENT_QUOTES, 'UTF-8') ?> 192w" sizes="40px"><source type="image/webp" srcset="<?= htmlspecialchars(ynm_asset_url('dist/img/ynm-go-logo-96.webp'), ENT_QUOTES, 'UTF-8') ?> 96w,<?= htmlspecialchars(ynm_asset_url('dist/img/ynm-go-logo-192.webp'), ENT_QUOTES, 'UTF-8') ?> 192w" sizes="40px"><img src="<?= htmlspecialchars(ynm_asset_url('dist/img/ynm-go-logo-96.png'), ENT_QUOTES, 'UTF-8') ?>" srcset="<?= htmlspecialchars(ynm_asset_url('dist/img/ynm-go-logo-96.png'), ENT_QUOTES, 'UTF-8') ?> 96w,<?= htmlspecialchars(ynm_asset_url('dist/img/ynm-go-logo-192.png'), ENT_QUOTES, 'UTF-8') ?> 192w" sizes="40px" alt="YnM-Go Logo" class="brand-image" width="40" height="40" decoding="async" style="background:transparent;object-fit:contain"></picture>
      <span class="nav-link-text fs-5 fw-semibold">YnM-Go</span>
    </a>
  </div>
      <a class="sidebar-back" href="<?= htmlspecialchars(lang_url('/'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(t('back_home'), ENT_QUOTES, 'UTF-8') ?></a>
      <div class="sb-sidenav-menu">
        <ul class="nav flex-column">
          <li class="nav-item">
            <a href="#ynmsystem" class="nav-link" data-page="ynmsystem" data-title="<?= htmlspecialchars(t('nav_system'), ENT_QUOTES, 'UTF-8') ?>">
              <span class="sb-nav-link-icon">🛰️</span>
              <span class="nav-link-text"><?= htmlspecialchars(t('nav_system'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
          </li>
          <li class="nav-item">
            <a href="#ynmstatus" class="nav-link" data-page="ynmstatus" data-title="<?= htmlspecialchars(t('panel_status'), ENT_QUOTES, 'UTF-8') ?>">
              <span class="sb-nav-link-icon"><i class="fa-solid fa-house"></i></span>
              <span class="nav-link-text"><?= htmlspecialchars(t('panel_status'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
          </li>
		  
		  
<li class="nav-item">
    <div class="small text-muted px-3 sb-sidenav-menu-heading"><?= htmlspecialchars(t('users_channels'), ENT_QUOTES, 'UTF-8') ?></div>
    
    <?php if ($isLoggedIn): ?>
		<a href="#ynmusers" class="nav-link" data-page="ynmusers" data-title="<?= htmlspecialchars(t('p_users'), ENT_QUOTES, 'UTF-8') ?>">
			<span class="sb-nav-link-icon">👥</span><span class="nav-link-text"><?= htmlspecialchars(t('p_users'), ENT_QUOTES, 'UTF-8') ?></span></a>
        
		<a href="#ynmuserschannels" class="nav-link" data-page="ynmuserschannels" data-title="<?= htmlspecialchars(t('p_users_access'), ENT_QUOTES, 'UTF-8') ?>">
            <span class="sb-nav-link-icon">👨‍💻</span><span class="nav-link-text"><?= htmlspecialchars(t('p_users_access'), ENT_QUOTES, 'UTF-8') ?></span></a>
        
		<a href="#ynmchannels" class="nav-link" data-page="ynmchannels" data-title="<?= htmlspecialchars(t('p_channels'), ENT_QUOTES, 'UTF-8') ?>">
			<span class="sb-nav-link-icon">#️⃣</span><span class="nav-link-text"><?= htmlspecialchars(t('p_channels'), ENT_QUOTES, 'UTF-8') ?></span></a>
		<a href="#ynmchannelstopic" class="nav-link" data-page="ynmchannelstopic" data-title="<?= htmlspecialchars(t('p_channels_topic'), ENT_QUOTES, 'UTF-8') ?>">
			<span class="sb-nav-link-icon">#️⃣</span><span class="nav-link-text"><?= htmlspecialchars(t('p_channels_topic'), ENT_QUOTES, 'UTF-8') ?></span></a>
		<a href="#ynmchannelsmode" class="nav-link" data-page="ynmchannelsmode" data-title="<?= htmlspecialchars(t('p_channels_mods'), ENT_QUOTES, 'UTF-8') ?>">
			<span class="sb-nav-link-icon">#️⃣</span><span class="nav-link-text"><?= htmlspecialchars(t('p_channels_mods'), ENT_QUOTES, 'UTF-8') ?></span></a>
		<a href="#ynmchannelsban" class="nav-link" data-page="ynmchannelsban" data-title="<?= htmlspecialchars(t('p_channels_bans'), ENT_QUOTES, 'UTF-8') ?>">
			<span class="sb-nav-link-icon">#️⃣</span><span class="nav-link-text"><?= htmlspecialchars(t('p_channels_bans'), ENT_QUOTES, 'UTF-8') ?></span></a>
    
    <?php else: ?>
		<a href="#" class="nav-link disabled" title="<?= htmlspecialchars(t('login_required'), ENT_QUOTES, 'UTF-8') ?> 🔐" data-bs-title="<?= htmlspecialchars(t('login_required'), ENT_QUOTES, 'UTF-8') ?> 🔐" data-bs-toggle="tooltip" >
			<span class="sb-nav-link-icon">👥</span><span class="nav-link-text"><?= htmlspecialchars(t('p_users'), ENT_QUOTES, 'UTF-8') ?> (🔐)</span></a>
       
		<a href="#" class="nav-link disabled tooltip-wrapper" title="<?= htmlspecialchars(t('login_required'), ENT_QUOTES, 'UTF-8') ?> 🔐" data-bs-title="<?= htmlspecialchars(t('login_required'), ENT_QUOTES, 'UTF-8') ?> 🔐" data-bs-toggle="tooltip" >
			<span class="sb-nav-link-icon">👨‍💻</span><span class="nav-link-text"><?= htmlspecialchars(t('p_users_access'), ENT_QUOTES, 'UTF-8') ?> (🔐)</span></a>
		<a href="#" class="nav-link disabled" title="<?= htmlspecialchars(t('login_required'), ENT_QUOTES, 'UTF-8') ?> 🔐" data-bs-title="<?= htmlspecialchars(t('login_required'), ENT_QUOTES, 'UTF-8') ?> 🔐" data-bs-toggle="tooltip" >
			<span class="sb-nav-link-icon">#️⃣</span><span class="nav-link-text"><?= htmlspecialchars(t('p_channels'), ENT_QUOTES, 'UTF-8') ?> (🔐)</span></a>
		<a href="#" class="nav-link disabled" title="<?= htmlspecialchars(t('login_required'), ENT_QUOTES, 'UTF-8') ?> 🔐" data-bs-title="<?= htmlspecialchars(t('login_required'), ENT_QUOTES, 'UTF-8') ?> 🔐" data-bs-toggle="tooltip" >
			<span class="sb-nav-link-icon">#️⃣</span><span class="nav-link-text"><?= htmlspecialchars(t('p_channels_topic'), ENT_QUOTES, 'UTF-8') ?> (🔐)</span></a>
		<a href="#" class="nav-link disabled" title="<?= htmlspecialchars(t('login_required'), ENT_QUOTES, 'UTF-8') ?> 🔐" data-bs-title="<?= htmlspecialchars(t('login_required'), ENT_QUOTES, 'UTF-8') ?> 🔐" data-bs-toggle="tooltip" >
			<span class="sb-nav-link-icon">#️⃣</span><span class="nav-link-text"><?= htmlspecialchars(t('p_channels_mods'), ENT_QUOTES, 'UTF-8') ?> (🔐)</span></a>
		<a href="#" class="nav-link disabled" title="<?= htmlspecialchars(t('login_required'), ENT_QUOTES, 'UTF-8') ?> 🔐" data-bs-title="<?= htmlspecialchars(t('login_required'), ENT_QUOTES, 'UTF-8') ?> 🔐" data-bs-toggle="tooltip" >
			<span class="sb-nav-link-icon">#️⃣</span><span class="nav-link-text"><?= htmlspecialchars(t('p_channels_bans'), ENT_QUOTES, 'UTF-8') ?> (🔐)</span></a>
    <?php endif; ?>
</li>

		  
<li class="nav-item">
    <div class="small text-muted px-3 sb-sidenav-menu-heading"><?= htmlspecialchars(t('settings'), ENT_QUOTES, 'UTF-8') ?></div>
    <?php if ($isLoggedIn): ?>
        <a href="#ynmprofile" class="nav-link" data-page="ynmprofile" data-title="<?= htmlspecialchars(t('profile'), ENT_QUOTES, 'UTF-8') ?>">
            <span class="sb-nav-link-icon">🪪</span>
            <span class="nav-link-text"><?= htmlspecialchars(t('profile'), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
		
		<a href="#ynmbotcontrol" class="nav-link" data-page="ynmbotcontrol" data-title="<?= htmlspecialchars(t('bot_control'), ENT_QUOTES, 'UTF-8') ?>">
            <span class="sb-nav-link-icon">🤖</span>
            <span class="nav-link-text"><?= htmlspecialchars(t('bot_control'), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
			
        <a href="#ynmplugins" class="nav-link" data-page="ynmplugins" data-title="<?= htmlspecialchars(t('p_plugins'), ENT_QUOTES, 'UTF-8') ?>">
            <span class="sb-nav-link-icon">🔌</span>
            <span class="nav-link-text"><?= htmlspecialchars(t('p_plugins'), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
        <?php if (in_array(strtolower((string)$globalRole), ['vip', 'mod', 'operator', 'admin', 'owner'], true) || in_array(strtolower((string)$effectiveRole), ['vip', 'mod', 'operator', 'admin', 'owner'], true)): ?>
        <a href="#ynmszamla" class="nav-link" data-page="ynmszamla" data-title="<?= htmlspecialchars(t('p_bills'), ENT_QUOTES, 'UTF-8') ?>">
            <span class="sb-nav-link-icon">🧾</span>
            <span class="nav-link-text"><?= htmlspecialchars(t('p_bills'), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
        <?php endif; ?>
        <?php if (strtolower((string)$globalRole) === 'owner'): ?>
        <a href="#ynmaiproviders" class="nav-link" data-page="ynmaiproviders" data-title="<?= htmlspecialchars(t('p_ai_providers'), ENT_QUOTES, 'UTF-8') ?>">
            <span class="sb-nav-link-icon">🧠</span>
            <span class="nav-link-text"><?= htmlspecialchars(t('p_ai_providers'), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
        <a href="#ynmwhatsapp" class="nav-link" data-page="ynmwhatsapp" data-title="<?= htmlspecialchars(t('p_whatsapp_console'), ENT_QUOTES, 'UTF-8') ?>">
            <span class="sb-nav-link-icon">📱</span>
            <span class="nav-link-text"><?= htmlspecialchars(t('p_whatsapp_console'), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
        <a href="#ynmfacebook" class="nav-link" data-page="ynmfacebook" data-title="<?= htmlspecialchars(t('p_facebook'), ENT_QUOTES, 'UTF-8') ?>">
            <span class="sb-nav-link-icon">📘</span>
            <span class="nav-link-text"><?= htmlspecialchars(t('p_facebook'), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
        <?php endif; ?>
        <a href="#ynmmultibots" class="nav-link" data-page="ynmmultibots" data-title="<?= htmlspecialchars(t('p_multibot'), ENT_QUOTES, 'UTF-8') ?>">
            <span class="sb-nav-link-icon">🤖</span>
            <span class="nav-link-text"><?= htmlspecialchars(t('p_multibot'), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
		
        <a href="#ynmdatabase" class="nav-link" data-page="ynmdatabase" data-title="<?= htmlspecialchars(t('database'), ENT_QUOTES, 'UTF-8') ?>">
            <span class="sb-nav-link-icon">🗃️</span>
            <span class="nav-link-text"><?= htmlspecialchars(t('database'), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
		
        <a href="#ynmlogs" class="nav-link" data-page="ynmlogs" data-title="<?= htmlspecialchars(t('logs'), ENT_QUOTES, 'UTF-8') ?>">
            <span class="sb-nav-link-icon">📝</span>
            <span class="nav-link-text"><?= htmlspecialchars(t('logs'), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
    <?php else: ?>
		<a href="#" class="nav-link disabled"  title="<?= htmlspecialchars(t('login_required'), ENT_QUOTES, 'UTF-8') ?> 🔐" data-bs-title="<?= htmlspecialchars(t('login_required'), ENT_QUOTES, 'UTF-8') ?> 🔐" data-bs-toggle="tooltip" >
			<span class="sb-nav-link-icon">🪪</span><span class="nav-link-text"><?= htmlspecialchars(t('profile'), ENT_QUOTES, 'UTF-8') ?> (🔐)</span></a>

		<a href="#" class="nav-link disabled"  title="<?= htmlspecialchars(t('login_required'), ENT_QUOTES, 'UTF-8') ?> 🔐" data-bs-title="<?= htmlspecialchars(t('login_required'), ENT_QUOTES, 'UTF-8') ?> 🔐" data-bs-toggle="tooltip" >
			<span class="sb-nav-link-icon">🪪</span><span class="nav-link-text"><?= htmlspecialchars(t('bot_control'), ENT_QUOTES, 'UTF-8') ?> (🔐)</span></a>		
		
		<a href="#" class="nav-link disabled"  title="<?= htmlspecialchars(t('login_required'), ENT_QUOTES, 'UTF-8') ?> 🔐" data-bs-title="<?= htmlspecialchars(t('login_required'), ENT_QUOTES, 'UTF-8') ?> 🔐" data-bs-toggle="tooltip" >
			<span class="sb-nav-link-icon">🗃️</span><span class="nav-link-text"><?= htmlspecialchars(t('database'), ENT_QUOTES, 'UTF-8') ?> (🔐)</span></a>
			
		<a href="#" class="nav-link disabled"  title="<?= htmlspecialchars(t('login_required'), ENT_QUOTES, 'UTF-8') ?> 🔐" data-bs-title="<?= htmlspecialchars(t('login_required'), ENT_QUOTES, 'UTF-8') ?> 🔐" data-bs-toggle="tooltip" >
			<span class="sb-nav-link-icon">📝</span> <span class="nav-link-text"><?= htmlspecialchars(t('logs'), ENT_QUOTES, 'UTF-8') ?> (🔐)</span></a>
    
	<?php endif; ?>
</li>


        </ul>
      </div>
    </div>
  </nav>

  <?php endif; ?>
<!-- Sticky Topbar -->
  <div class="topbar ">
    <?php if ($isLoggedIn): ?>
    <button id="sidebarToggle" class="btn btn-outline-secondary btn-sm" title="<?= htmlspecialchars(t('toggle_sidebar'), ENT_QUOTES, 'UTF-8') ?>">
      <i class="fa-solid fa-bars"></i>
    </button>
    <?php endif; ?>
    <a class="btn btn-primary btn-sm back-home-btn" href="<?= htmlspecialchars(lang_url('/'), ENT_QUOTES, 'UTF-8') ?>" title="<?= htmlspecialchars(t('back_home'), ENT_QUOTES, 'UTF-8') ?>">← <span class="back-label"><?= htmlspecialchars(t('nav_home'), ENT_QUOTES, 'UTF-8') ?></span></a>
    <div class="ms-auto d-flex align-items-center gap-2">
      <?= lang_switcher_html() ?>

      <button id="fullscreenBtn" class="btn btn-outline-secondary btn-sm" title="<?= htmlspecialchars(t('fullscreen'), ENT_QUOTES, 'UTF-8') ?>">
        <i id="fullscreenIcon" class="fa-solid fa-expand"></i>
      </button>
      
      <div class="dropdown">
        <button class="btn btn-outline-secondary btn-sm dropdown-toggle" id="themeDropdown" data-bs-toggle="dropdown" aria-expanded="false" title="<?= htmlspecialchars(t('theme'), ENT_QUOTES, 'UTF-8') ?>">
          <i id="themeIcon" class="fa-regular fa-circle-half-stroke"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="themeDropdown">
          <li><button class="dropdown-item" data-theme="auto"><i class="fa-solid fa-circle-half-stroke me-2"></i><?= htmlspecialchars(t('auto'), ENT_QUOTES, 'UTF-8') ?></button></li>
          <li><button class="dropdown-item" data-theme="light"><i class="fa-solid fa-sun me-2"></i><?= htmlspecialchars(t('light'), ENT_QUOTES, 'UTF-8') ?></button></li>
          <li><button class="dropdown-item" data-theme="dark"><i class="fa-solid fa-moon me-2"></i><?= htmlspecialchars(t('dark'), ENT_QUOTES, 'UTF-8') ?></button></li>
        </ul>
      </div>

      <?php if ($isLoggedIn): ?>
          <!-- Ha be vagy jelentkezve: User dropdown -->
          <div class="dropdown user-dropdown" id="userDropdownMenu" style="display: block;">
              <button class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown" id="userDropdownBtn">
                  <?= htmlspecialchars($username) ?>
                  <span class="badge badge-<?= strtolower($effectiveRole) ?> ms-1"><?= strtoupper($effectiveRole) ?></span>
              </button>
              <ul class="dropdown-menu dropdown-menu-end">
                  <li><a class="dropdown-item" href="#settings" data-page="settings"><i class="fas fa-cog me-2"></i><?= htmlspecialchars(t('settings'), ENT_QUOTES, 'UTF-8') ?></a></li>
                  <li><hr class="dropdown-divider"></li>
                  <li><a class="dropdown-item" href="#" onclick="logout(); return false;"><i class="fas fa-sign-out-alt me-2"></i><?= htmlspecialchars(t('logout'), ENT_QUOTES, 'UTF-8') ?></a></li>
              </ul>
          </div>
      <?php else: ?>
          <!-- Ha Guest vagy: Login gomb -->
          <button class="btn btn-primary login-btn" id="loginButton" data-bs-toggle="modal" data-bs-target="#staticBackdrop" style="display: inline-block;">
              <i class="fas fa-sign-in-alt me-1"></i><?= htmlspecialchars(t('login'), ENT_QUOTES, 'UTF-8') ?>
          </button>
      <?php endif; ?>
      
    </div>
  </div>
  
  
  <!-- Main content -->
  <div id="layoutSidenav_content">
    <main class="page-content container-fluid" id="mainContent">
      <div class="spinner-border text-primary" role="status" id="initialSpinner">
        <span class="visually-hidden"><?= htmlspecialchars(t('loading'), ENT_QUOTES, 'UTF-8') ?></span>
      </div>
    </main>
  </div>



      <!-- Footer -->


  <footer id="ynmFooter">
    <div class="ynm-footer-strip">
      <span><?= htmlspecialchars(t('made_with'), ENT_QUOTES, 'UTF-8') ?></span>
      <span class="ynm-footer-sep" aria-hidden="true">·</span>
      <span>&copy; 2012 - <?= date('Y') ?> YnM-Go</span>
      <span class="ynm-footer-sep" aria-hidden="true">·</span>
      <span>Admin Panel v<?= htmlspecialchars($panelVersion, ENT_QUOTES, 'UTF-8') ?></span>
      <span class="ynm-footer-sep" aria-hidden="true">·</span>
      <span><a href="https://ynm.hu" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars(t('powered_by'), ENT_QUOTES, 'UTF-8') ?></a></span>
    </div>
  </footer>

	<!-- Modal -->
  <div class="modal fade" id="staticBackdrop" data-bs-backdrop="true" data-bs-keyboard="true" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h1 class="modal-title fs-5" id="staticBackdropLabel"><?= htmlspecialchars(t('secure_auth'), ENT_QUOTES, 'UTF-8') ?></h1>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= htmlspecialchars(t('close'), ENT_QUOTES, 'UTF-8') ?>"></button>
      </div>
      
      <div class="modal-body">
        <div class="login-container">
          <?php if (!empty($_GET['oauth_error'])):
              $oauthErrKey = in_array($_GET['oauth_error'], ['no_bot_user', 'cancelled'], true)
                  ? 'oauth_error_' . $_GET['oauth_error']
                  : 'oauth_error_generic';
          ?>
            <div class="alert alert-warning" role="alert"><?= htmlspecialchars(t($oauthErrKey), ENT_QUOTES, 'UTF-8') ?></div>
          <?php endif; ?>
          <a href="/oauth_login.php?lang=<?= ynm_lang() ?>" class="btn btn-success w-100 mb-3">
            <i class="fas fa-shield-alt me-1"></i><?= htmlspecialchars(t('oauth_login'), ENT_QUOTES, 'UTF-8') ?>
          </a>
          <div class="text-center text-muted small mb-3">— <?= htmlspecialchars(t('oauth_or'), ENT_QUOTES, 'UTF-8') ?> —</div>
          <form id="loginForm">
            <div class="mb-3">
              <label for="username" class="form-label">
                <i class="fas fa-user me-2"></i><?= htmlspecialchars(t('username'), ENT_QUOTES, 'UTF-8') ?>
              </label>
              <input type="text" class="form-control" id="username" name="username" required autocomplete="username" placeholder="<?= htmlspecialchars(t('enter_username'), ENT_QUOTES, 'UTF-8') ?>">
            </div>
            
            <div class="mb-4">
              <label for="password" class="form-label">
                <i class="fas fa-key me-2"></i><?= htmlspecialchars(t('password'), ENT_QUOTES, 'UTF-8') ?>
              </label>
              <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password" placeholder="<?= htmlspecialchars(t('enter_password'), ENT_QUOTES, 'UTF-8') ?>">
            </div>
            
            <div id="loginResult" class="alert alert-dismissible fade" style="display: none;"></div>
          </form>

          <details class="mt-3">
            <summary class="text-muted small"><?= htmlspecialchars(t('token_recovery_title'), ENT_QUOTES, 'UTF-8') ?></summary>
            <form id="tokenRecoveryForm" class="mt-2">
              <div class="mb-2">
                <input type="password" class="form-control" id="apiToken" autocomplete="off" placeholder="<?= htmlspecialchars(t('token_recovery_placeholder'), ENT_QUOTES, 'UTF-8') ?>">
              </div>
              <button type="submit" class="btn btn-outline-warning btn-sm w-100"><?= htmlspecialchars(t('token_recovery_button'), ENT_QUOTES, 'UTF-8') ?></button>
              <div id="tokenRecoveryResult" class="alert mt-2" style="display:none"></div>
              <div class="text-muted small mt-1"><?= htmlspecialchars(t('token_recovery_note'), ENT_QUOTES, 'UTF-8') ?></div>
            </form>
          </details>
          <script>
          document.getElementById('tokenRecoveryForm')?.addEventListener('submit', async function(e){
            e.preventDefault();
            const box=document.getElementById('tokenRecoveryResult');
            const token=document.getElementById('apiToken').value.trim();
            box.style.display='block'; box.className='alert alert-info mt-2'; box.textContent=<?= json_encode(t('token_recovery_checking'), JSON_UNESCAPED_UNICODE) ?>;
            try{
              const r=await fetch('/api/api.php?action=token_recovery&lang=<?= ynm_lang() ?>',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({api_token:token})});
              const d=await r.json();
              document.getElementById('apiToken').value='';
              box.className='alert mt-2 '+(d.success?'alert-success':'alert-danger');
              box.textContent=d.message||(d.success?<?= json_encode(t('token_recovery_done'), JSON_UNESCAPED_UNICODE) ?>:<?= json_encode(t('token_recovery_error'), JSON_UNESCAPED_UNICODE) ?>);
            }catch(err){ box.className='alert alert-danger mt-2'; box.textContent=<?= json_encode(t('token_recovery_network_error'), JSON_UNESCAPED_UNICODE) ?>; }
          });
          </script>
          <div class="alert alert-info mt-4">
            <div class="d-flex align-items-start">
              <i class="fas fa-mobile-alt me-3 mt-1"></i>
              <div>
                <h6 class="alert-heading mb-2"><i class="fas fa-info-circle me-1"></i> <?= htmlspecialchars(t('how_password'), ENT_QUOTES, 'UTF-8') ?></h6>
                <ol class="mb-0 ps-3" style="font-size: 0.9rem;">
                  <li class="mb-1"><?= t('pw_step1') ?></li>
                  <li class="mb-1"><?= htmlspecialchars(t('pw_step2'), ENT_QUOTES, 'UTF-8') ?></li>
                  <li><?= htmlspecialchars(t('pw_step3'), ENT_QUOTES, 'UTF-8') ?></li>
                </ol>
              </div>
            </div>
          </div>
        </div>
      </div>
      
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
          <i class="fas fa-times me-1"></i><?= htmlspecialchars(t('cancel'), ENT_QUOTES, 'UTF-8') ?>
        </button>
        <button type="submit" form="loginForm" class="btn btn-primary">
          <i class="fas fa-sign-in-alt me-1"></i><?= htmlspecialchars(t('login'), ENT_QUOTES, 'UTF-8') ?>
        </button>
      </div>
    </div>
  </div>
</div>

<script src="<?= htmlspecialchars(ynm_asset_url('dist/js/popper.min.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
<script src="<?= htmlspecialchars(ynm_asset_url('dist/js/bootstrap.bundle.min.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
<script src="<?= htmlspecialchars(ynm_asset_url('dist/js/ynm-full-b-w.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
<script src="<?= htmlspecialchars(ynm_asset_url('dist/js/ynm-login.js'), ENT_QUOTES, 'UTF-8') ?>"></script>

<script>window.YNM_ASSET_VERSIONS=<?php
$__av=[];
foreach (glob(__DIR__.'/css/*.css') ?: [] as $__f) $__av['css/'.basename($__f)]=ynm_asset_version('css/'.basename($__f));
foreach (glob(__DIR__.'/js/*.js') ?: [] as $__f) $__av['js/'.basename($__f)]=ynm_asset_version('js/'.basename($__f));
$__av['dist/js/chart.js']=ynm_asset_version('dist/js/chart.js');
echo json_encode($__av, JSON_UNESCAPED_SLASHES);
?>;</script>
<script src="<?= htmlspecialchars(ynm_asset_url('dist/js/ynm-loader.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
<script src="<?= htmlspecialchars(ynm_asset_url('dist/js/ynm-oldal.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
<script src="<?= htmlspecialchars(ynm_asset_url('js/main.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
<script src="<?= htmlspecialchars(ynm_asset_url('dist/js/chart.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
<script src="<?= htmlspecialchars(ynm_asset_url('js/' . $assetPage . '.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
<script src="<?= htmlspecialchars(ynm_asset_url('dist/js/ynm-mob-link-log.js'), ENT_QUOTES, 'UTF-8') ?>"></script>


<?php if (!empty($_GET['oauth_error'])): ?>
<script>document.addEventListener('DOMContentLoaded',function(){var m=document.getElementById('staticBackdrop');if(m&&window.bootstrap){new bootstrap.Modal(m).show();}});</script>
<?php endif; ?>
<?php if (!$isLoggedIn && ($_GET['page'] ?? 'ynm') === 'ynm'): require __DIR__ . '/inc/webhelp-bubble.php'; endif; ?>
</body>
</html>
