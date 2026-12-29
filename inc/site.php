<?php
// YnM-Go publikus oldal - közös fejléc/lábléc és élő bot állapot
declare(strict_types=1);
date_default_timezone_set('Europe/Bucharest');
require_once __DIR__ . '/lang.php';

function e($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }

function bot_stats(): ?array {
    $ctx = stream_context_create(['http' => ['timeout' => 2.5, 'ignore_errors' => true, 'header' => "Accept: application/json\r\n"]]);
    $raw = @file_get_contents('http://127.0.0.1:4466/api/bot-stats', false, $ctx);
    if ($raw === false) return null;
    $data = json_decode($raw, true);
    if (!is_array($data) || empty($data['success']) || !isset($data['stats']) || !is_array($data['stats'])) return null;
    return $data['stats'];
}

function bot_channels(?array $s): array {
    if (!$s || empty($s['channels'])) return [];
    $ch = is_array($s['channels']) ? $s['channels'] : explode(',', (string)$s['channels']);
    return array_values(array_filter(array_map(fn($c) => trim((string)$c), $ch)));
}

function site_header(string $title, string $active = ''): void {
    $nav = [
        ['/', t('nav_home'), 'home'],
        ['/#parancsok', t('nav_commands'), 'commands'],
        ['/stats', t('nav_stats'), 'stats'],
        ['/topmedia', t('nav_topmedia'), 'topmedia'],
        ['/keresek', t('nav_requests'), 'keresek'],
        ['/monitor', t('nav_monitor'), 'monitor'],
        ['https://uptime.ynm.hu', t('nav_uptime'), ''],
    ];
    $more = [
        ['/faq', t('nav_faq'), 'faq'],
        ['https://forum.ynm.hu', t('nav_forum'), ''],
        ['https://git.ynm.hu', t('nav_git'), ''],
        ['https://ynm.hu', 'YnM.hu', ''],
    ];
    echo "<!DOCTYPE html>\n<html lang=\"" . ynm_lang() . "\">\n<head>\n<meta charset=\"UTF-8\">\n";
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">' . "\n";
    echo '<title>' . e($title) . " | YnM-Go</title>\n";
    echo '<meta name="description" content="' . e(t('meta_desc')) . '">' . "\n";
    echo '<link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">' . "\n";
    echo '<link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">' . "\n";
    echo '<link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">' . "\n";
    echo '<link rel="manifest" href="/site.webmanifest">' . "\n";
    echo '<link rel="shortcut icon" href="/favicon.ico">' . "\n";
    echo "<script>(function(){try{var t=localStorage.getItem('ynm-theme');if(t!=='light'&&t!=='dark'){t=window.matchMedia&&window.matchMedia('(prefers-color-scheme: light)').matches?'light':'dark';}document.documentElement.setAttribute('data-theme',t);}catch(e){document.documentElement.setAttribute('data-theme','dark');}})();</script>\n";
    echo '<link rel="stylesheet" href="/css/site.css?v=5">' . "\n</head>\n<body>\n";
    echo lang_sync_script();
    echo '<header class="topbar"><div class="wrap topbar-in">';
    echo '<a class="brand" href="' . e(lang_url('/')) . '"><img class="brand-logo" src="/apple-touch-icon.png" alt="YnM-Go logo" width="44" height="44"><span class="brand-name">YnM-Go</span><span class="brand-sub">IRC bot</span></a>';
    echo '<nav class="nav" aria-label="' . e(t('main_nav')) . '">';
    foreach ($nav as [$href, $label, $key]) {
        $cls = ($key !== '' && $key === $active) ? ' class="active"' : '';
        $ext = str_starts_with($href, 'https://') ? ' target="_blank" rel="noopener"' : '';
        echo '<a' . $cls . ' href="' . e(lang_url($href)) . '"' . $ext . '>' . e($label) . '</a>';
    }
    $moreActive = ($active === 'faq') ? ' active' : '';
    echo '<details class="nav-more"><summary class="nav-more-btn' . $moreActive . '" aria-haspopup="true">' . e(t('nav_more')) . ' <span aria-hidden="true">▾</span></summary><div class="nav-more-menu">';
    foreach ($more as [$href, $label, $key]) {
        $cls = ($key !== '' && $key === $active) ? ' class="active"' : '';
        $ext = str_starts_with($href, 'https://') ? ' target="_blank" rel="noopener"' : '';
        echo '<a' . $cls . ' href="' . e(lang_url($href)) . '"' . $ext . '>' . e($label) . '</a>';
    }
    echo '</div></details>';
    echo '<a class="nav-cta" href="' . e(lang_url('/panel.php')) . '">' . e(t('login')) . '</a>';
    echo lang_switcher_html();
    echo '<button type="button" class="theme-toggle" id="themeToggle" aria-label="' . e(t('theme_toggle')) . '" title="' . e(t('theme_title')) . '">🌙</button>';
    echo "</nav></div></header>\n<main class=\"wrap\">\n";
}

function site_footer(): void {
    echo "</main>\n<footer class=\"footer\"><div class=\"wrap footer-in\">";
    echo '<div><strong>YnM-Go</strong> - <a href="https://ynm.hu" target="_blank" rel="noopener">YnM</a> ' . e(t('footer_text')) . '</div>';
    echo '<nav class="footer-links" aria-label="' . e(t('footer_nav')) . '">'
        . '<a href="https://forum.ynm.hu" target="_blank" rel="noopener">' . e(t('nav_forum')) . '</a>'
        . '<a href="https://git.ynm.hu" target="_blank" rel="noopener">' . e(t('nav_git')) . '</a>'
        . '<a href="https://ynm.hu" target="_blank" rel="noopener">YnM.hu</a>'
        . '<a href="https://irc.ynm.hu" target="_blank" rel="noopener">IRC</a>'
        . '<a href="https://uptime.ynm.hu" target="_blank" rel="noopener">' . e(t('nav_uptime')) . '</a>'
        . '<a href="' . e(lang_url('/stats')) . '">' . e(t('nav_stats')) . '</a>'
        . '<a href="' . e(lang_url('/topmedia')) . '">' . e(t('nav_topmedia')) . '</a>'
        . '<a href="' . e(lang_url('/panel.php')) . '">' . e(t('panel')) . '</a></nav>';
    echo "</div></footer>\n";
    echo "<script>(function(){var b=document.getElementById('themeToggle');function icon(){b.textContent=document.documentElement.getAttribute('data-theme')==='light'?'☀️':'🌙';}icon();b.addEventListener('click',function(){var n=document.documentElement.getAttribute('data-theme')==='light'?'dark':'light';document.documentElement.setAttribute('data-theme',n);try{localStorage.setItem('ynm-theme',n);}catch(e){}icon();});var d=document.querySelector('.nav-more');if(d){document.addEventListener('click',function(ev){if(!d.contains(ev.target))d.removeAttribute('open');});document.addEventListener('keydown',function(ev){if(ev.key==='Escape')d.removeAttribute('open');});}})();</script>\n</body>\n</html>\n";
}

function status_pill(?array $s): string {
    $online = $s && !empty($s['connected']);
    return $online
        ? '<span class="pill pill-on"><span class="dot"></span>Online</span>'
        : '<span class="pill pill-off"><span class="dot"></span>Offline</span>';
}


function uptime_bots(): array {
    $ctx = stream_context_create(['http' => ['timeout' => 2.5, 'ignore_errors' => true, 'header' => "Accept: application/json\r\n"]]);
    $raw = @file_get_contents('https://uptime.ynm.hu/api/bots', false, $ctx);
    if ($raw === false) return [];
    $data = json_decode($raw, true);
    if (!is_array($data) || empty($data['bots']) || !is_array($data['bots'])) return [];
    $bots = array_values(array_filter($data['bots'], fn($b) => is_array($b) && !empty($b['nick'])));
    usort($bots, fn($a,$b) => ((int)($b['uptime_seconds'] ?? 0)) <=> ((int)($a['uptime_seconds'] ?? 0)));
    return $bots;
}

function fmt_uptime_seconds($sec): string {
    $sec = max(0, (int)$sec);
    $d = intdiv($sec, 86400); $h = intdiv($sec % 86400, 3600); $m = intdiv($sec % 3600, 60); $s = $sec % 60;
    $parts = [];
    if ($d) $parts[] = $d . 'd';
    if ($h || $d) $parts[] = $h . 'h';
    $parts[] = $m . 'm';
    if (!$d && !$h) $parts[] = $s . 's';
    return implode(' ', $parts);
}
