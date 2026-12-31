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

// Saját asset verziózás: ?v=<mtime>-<méret>. Módosításkor új URL,
// ezért az asset hosszú cache-t kaphat, sosem ragad be régi változat.
declare(strict_types=1);

function ynm_asset_version(string $rel): string {
    $path = dirname(__DIR__) . '/' . ltrim($rel, '/');
    $mtime = @filemtime($path);
    $size = @filesize($path);
    if ($mtime === false) return '1';
    return $mtime . '-' . ($size === false ? 0 : $size);
}

function ynm_asset_url(string $rel): string {
    $sep = str_contains($rel, '?') ? '&' : '?';
    return $rel . $sep . 'v=' . ynm_asset_version($rel);
}

// Rövid HTML cache: a friss HTML mindig az új asset URL-eket hozza.
function ynm_html_cache_headers(): void {
    if (headers_sent()) return;
    header('Cache-Control: private, max-age=60, must-revalidate');
}
