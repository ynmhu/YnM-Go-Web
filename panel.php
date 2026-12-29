<?php
// panel.php (korábbi index.php, admin panel)
// session_start az auth.php-ban történik (YNM_ADMIN_SESSION), itt nem indítjuk el előbb
require_once 'config.php';
require_once 'auth.php';
require_once __DIR__ . '/inc/lang.php';
ynm_lang(); // ?lang= feldolgozása + cookie mentése


// DEBUG - session tartalom
error_log('SESSION CONTENTS: ' . print_r($_SESSION, true));

// alapértelmezések
date_default_timezone_set('Europe/Bucharest');
$page = $_GET['page'] ?? 'ynm';
$username = $_SESSION['username'] ?? 'Guest';
$globalRole = $_SESSION['role'] ?? 'user';
$effectiveRole = $_SESSION['effective_role'] ?? $globalRole;
$isLoggedIn = isset($_SESSION['username']) && $_SESSION['username'] !== 'Guest';
// Panel nyelvváltás szinkron botra: csak bejelentkezett admin/owner explicit
// ?lang=hu|ro|en választása állítja a közös bot-alapnyelvet API-n keresztül.
// Vendég/látogató nyelvváltása csak az oldalt érinti, a botot nem.
if ($isLoggedIn && in_array(strtolower((string)$globalRole), ['admin', 'owner'], true)) {
    $reqLang = strtolower((string)($_GET['lang'] ?? ''));
    if (in_array($reqLang, ['hu', 'ro', 'en'], true) && function_exists('callBotAPI')) {
        callBotAPI('POST', '/language', ['language' => $reqLang]);
    }
}

// DEBUG
error_log('isLoggedIn: ' . ($isLoggedIn ? 'TRUE' : 'FALSE'));
error_log('username: ' . $username);
error_log('SESSION at page load: ' . print_r($_SESSION, true));







$page = $_GET['page'] ?? 'ynm';
   $allowed_pages = ['ynm', 'users', 'channels', 'channel_users', 'database', 'logs', 'plugins', 'profile', 'ynmmultibots'];
   
   if (!in_array($page, $allowed_pages)) {
       $page = 'ynm';
   }
   

// Jogosultság ellenőrzés
if (!canAccessPage($page)) {
    $page = 'ynm';
}

?>
<!DOCTYPE html>
<html lang="<?= ynm_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
	<meta name="description" content="YnM-Go Admin Panel – kezelje a felhasználókat, csatornákat és beállításokat gyorsan és egyszerűen.">
    <meta name="author" content="Markus">
	<meta name="keywords" content="YnM-Go, Docker, Irc, Mirc, Ircd, GoLang, Markus, YnM, BoT, MircBot, IrcBot" />
    <title>YnM-Go Admin Panel - <?= ucfirst($page) ?></title>
	<meta name="title" content="YnM-Go Admin Panel" />
	 <meta name="supported-color-schemes" content="light dark" />
    <link rel="icon" type="image/png" sizes="16x16" href="dist/img/favicon-16x16.png">
    <link rel="icon" type="image/png" sizes="32x32" href="dist/img/favicon-32x32.png">
    <link rel="apple-touch-icon" sizes="180x180" href="dist/img/apple-touch-icon.png">
    <link rel="manifest" href="dist/img/site.webmanifest">
    <link rel="icon" sizes="192x192" href="dist/img/android-chrome-192x192.png">
    <link rel="icon" sizes="512x512" href="dist/img/android-chrome-512x512.png">
  <link href="dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="dist/css/all.min.css">
  <link rel="stylesheet" href="dist/css/ynm-footer.css">
    <link rel="stylesheet" href="dist/css/ynm-bal.css">
	<link rel="stylesheet" href="dist/css/ynm-index.css">
	<link rel="stylesheet" href="css/<?= $page ?>.css?v=<?= @filemtime(__DIR__ . '/css/' . $page . '.css') ?: 1 ?>">
	<link rel="stylesheet" href="css/panel-theme.css?v=2">

<style>
/* Vissza gomb + nyelvváltó */
.back-home-btn{font-weight:700;white-space:nowrap}
.lang-switch{display:inline-flex;gap:2px;border:1px solid rgba(128,140,170,.45);border-radius:9px;padding:2px}
.lang-switch a{padding:3px 9px;border-radius:7px;font-size:.82rem;font-weight:700;color:inherit;opacity:.65;text-decoration:none}
.lang-switch a:hover{opacity:1;text-decoration:none}
.lang-switch a.active{background:linear-gradient(135deg,#4da3ff,#7c5cff);color:#fff;opacity:1}
.sidebar-back{display:block;margin:0 12px 12px;padding:10px 14px;border-radius:10px;background:linear-gradient(135deg,#4da3ff,#7c5cff);color:#fff!important;font-weight:800;text-align:center;text-decoration:none}
.sidebar-back:hover{filter:brightness(1.12);text-decoration:none;color:#fff!important}
@media(max-width:640px){.back-home-btn .back-label{display:none}}
/* Login modal mindig a backdrop felett legyen */
.modal { z-index: 1060 !important; }
.modal-backdrop { z-index: 1050 !important; }
.modal-backdrop.show { opacity: .5 !important; }
</style>
</head>

<body >
<script id="ynm-theme-early">(function(){try{var t=localStorage.getItem('ynm-theme');if(t!=='light'&&t!=='dark'){t=window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';}if(t==='dark')document.body.classList.add('theme-dark');document.documentElement.setAttribute('data-theme',t);document.documentElement.setAttribute('data-bs-theme',t);}catch(e){}})();</script>
<?= lang_sync_script() ?>
  <!-- Sidebar -->
  <nav id="layoutSidenav_nav" aria-label="sidebar">
    <div class="sb-sidenav">
      <div class="px-3 mb-3">
    <a href="/panel.php" class="d-flex align-items-center text-decoration-none">
      <img src="dist/img/favicon-32x32.png" alt="YnM-Go Logo" class="brand-image img-circle elevation-3" style="opacity: .8">
      <span class="nav-link-text fs-5 fw-semibold">YnM-Go</span>
    </a>
  </div>
      <a class="sidebar-back" href="<?= htmlspecialchars(lang_url('/'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(t('back_home'), ENT_QUOTES, 'UTF-8') ?></a>
      <div class="sb-sidenav-menu">
        <ul class="nav flex-column">
          <li class="nav-item">
            <a href="<?= htmlspecialchars(lang_url('/stats'), ENT_QUOTES, 'UTF-8') ?>" class="nav-link">
              <span class="sb-nav-link-icon">📊</span>
              <span class="nav-link-text"><?= htmlspecialchars(t('nav_stats'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
          </li>
          <li class="nav-item">
            <a href="#ynm" class="nav-link" data-page="ynm" data-title="YnM-Go Status">
              <span class="sb-nav-link-icon"><i class="fa-solid fa-house"></i></span>
              <span class="nav-link-text"><?= htmlspecialchars(t('panel_status'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
          </li>
		  
		  
<li class="nav-item">
    <div class="small text-muted px-3 sb-sidenav-menu-heading"><?= htmlspecialchars(t('users_channels'), ENT_QUOTES, 'UTF-8') ?></div>
    
    <?php if ($isLoggedIn): ?>
		<a href="#ynmusers" class="nav-link" data-page="ynmusers" data-title="YnM Users">
			<span class="sb-nav-link-icon">👥</span><span class="nav-link-text"><?= htmlspecialchars(t('p_users'), ENT_QUOTES, 'UTF-8') ?></span></a>
        
		<a href="#ynmuserschannels" class="nav-link" data-page="ynmuserschannels" data-title="User Channels">
            <span class="sb-nav-link-icon">👨‍💻</span><span class="nav-link-text"><?= htmlspecialchars(t('p_users_access'), ENT_QUOTES, 'UTF-8') ?></span></a>
        
		<a href="#ynmchannels" class="nav-link" data-page="ynmchannels" data-title="Channels">
			<span class="sb-nav-link-icon">#️⃣</span><span class="nav-link-text"><?= htmlspecialchars(t('p_channels'), ENT_QUOTES, 'UTF-8') ?></span></a>
		<a href="#ynmchannelstopic" class="nav-link" data-page="ynmchannelstopic" data-title="Channels Topic">
			<span class="sb-nav-link-icon">#️⃣</span><span class="nav-link-text"><?= htmlspecialchars(t('p_channels_topic'), ENT_QUOTES, 'UTF-8') ?></span></a>
		<a href="#ynmchannelsmode" class="nav-link" data-page="ynmchannelsmode" data-title="Channels Mode">
			<span class="sb-nav-link-icon">#️⃣</span><span class="nav-link-text"><?= htmlspecialchars(t('p_channels_mods'), ENT_QUOTES, 'UTF-8') ?></span></a>
		<a href="#ynmchannelsban" class="nav-link" data-page="ynmchannelsban" data-title="Channels Bans">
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
        <a href="#ynmprofile" class="nav-link" data-page="ynmprofile" data-title="Profile">
            <span class="sb-nav-link-icon">🪪</span>
            <span class="nav-link-text"><?= htmlspecialchars(t('profile'), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
		
		<a href="#ynmbotcontrol" class="nav-link" data-page="ynmbotcontrol" data-title="Bot Control">
            <span class="sb-nav-link-icon">🤖</span>
            <span class="nav-link-text"><?= htmlspecialchars(t('bot_control'), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
			
        <a href="#ynmplugins" class="nav-link" data-page="ynmplugins" data-title="Plugins">
            <span class="sb-nav-link-icon">🔌</span>
            <span class="nav-link-text">Pluginok</span>
        </a>
        <?php if (in_array(strtolower((string)$globalRole), ['vip', 'mod', 'operator', 'admin', 'owner'], true) || in_array(strtolower((string)$effectiveRole), ['vip', 'mod', 'operator', 'admin', 'owner'], true)): ?>
        <a href="#ynmszamla" class="nav-link" data-page="ynmszamla" data-title="Számlák">
            <span class="sb-nav-link-icon">🧾</span>
            <span class="nav-link-text">Számlák</span>
        </a>
        <?php endif; ?>
        <?php if (strtolower((string)$globalRole) === 'owner'): ?>
        <a href="#ynmwhatsapp" class="nav-link" data-page="ynmwhatsapp" data-title="WhatsApp Console">
            <span class="sb-nav-link-icon">📱</span>
            <span class="nav-link-text">WhatsApp Console</span>
        </a>
        <?php endif; ?>
        <a href="#ynmmultibots" class="nav-link" data-page="ynmmultibots" data-title="Multi-bot">
            <span class="sb-nav-link-icon">🤖</span>
            <span class="nav-link-text">Multi-bot</span>
        </a>
		
        <a href="#ynmdatabase" class="nav-link" data-page="ynmdatabase" data-title="YnM-Go Database">
            <span class="sb-nav-link-icon">🗃️</span>
            <span class="nav-link-text"><?= htmlspecialchars(t('database'), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
		
        <a href="#ynmlogs" class="nav-link" data-page="ynmlogs" data-title="YnM-Go Logs">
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

<!-- Sticky Topbar -->
  <div class="topbar ">
    <button id="sidebarToggle" class="btn btn-outline-secondary btn-sm" title="<?= htmlspecialchars(t('toggle_sidebar'), ENT_QUOTES, 'UTF-8') ?>">
      <i class="fa-solid fa-bars"></i>
    </button>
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
    <div class="container-fluid d-flex justify-content-between">

        <div class="footer-left">

            <p class="footer-small"><?= htmlspecialchars(t('made_with'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div class="footer-center">
            <p>&copy; 2012 - <?= date('Y') ?> YnM-Go - Admin Panel v2.3</p>
        </div>
        <div class="footer-right">
            <span class="footer-status"><a href="https://ynm.hu" data-title="YnM" target="_blank" rel="noopener noreferrer">YnM</a></span>
        </div>
    </div>
  </footer>

	<!-- Modal -->
  <div class="modal fade" id="staticBackdrop" data-bs-backdrop="true" data-bs-keyboard="true" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h1 class="modal-title fs-5" id="staticBackdropLabel"><?= htmlspecialchars(t('secure_auth'), ENT_QUOTES, 'UTF-8') ?></h1>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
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

<script src="dist/js/popper.min.js"></script>
<script src="dist/js/bootstrap.bundle.min.js"></script>
<script src="dist/js/ynm-full-b-w.js"></script>
<script src="dist/js/ynm-login.js"></script>

<script src="dist/js/ynm-loader.js?v=2"></script>
<script src="dist/js/ynm-oldal.js"></script>
<script src="js/main.js"></script>
<script src="dist/js/chart.js"></script>
<script src="js/<?= $page ?>.js"></script>
<script src="dist/js/ynm-mob-link-log.js"></script>


<?php if (!empty($_GET['oauth_error'])): ?>
<script>document.addEventListener('DOMContentLoaded',function(){var m=document.getElementById('staticBackdrop');if(m&&window.bootstrap){new bootstrap.Modal(m).show();}});</script>
<?php endif; ?>
</body>
</html>