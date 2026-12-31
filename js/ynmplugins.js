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

// js/ynmplugins.js — Plugin kapcsolók mentése.
// FONTOS: ez külön fájl, mert a panel AJAX-szal tölti be az oldalakat,
// és az innerHTML-be tett inline <script> nem fut le (ez volt a hiba:
// a kapcsoló nem küldött semmit, nem volt visszajelzés).
window.YT=window.YT||function(k){return k;};window.YTF=window.YTF||function(k){return k;};
(function () {
  function paint(card, enabled) {
    if (!card) return;
    card.classList.toggle('ynm-plugin-on', enabled);
    card.classList.toggle('ynm-plugin-off', !enabled);
    const badge = card.querySelector('.ynm-plugin-badge');
    if (badge) {
      badge.textContent = enabled ? ('🟢 ' + YT('plugins_on')) : ('🔴 ' + YT('plugins_off'));
      badge.className = 'ynm-plugin-badge badge ' + (enabled ? 'bg-success' : 'bg-danger');
    }
  }

  window.ynmTogglePlugin = async function (name, el) {
    const msg = document.getElementById('pluginMsg');
    const card = el.closest('.ynm-plugin-card');
    const wanted = el.checked;
    el.disabled = true;
    if (msg) msg.innerHTML = '<div class="alert alert-info">⏳ ' + YTF('plug_saving', {name: name}) + '</div>';
    try {
      const r = await fetch('inc/ynmplugins.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ name: name, enabled: wanted })
      });
      const d = await r.json();
      if (d.success) {
        // Csak sikeres YAML-mentés után mutatjuk az új állapotot.
        el.checked = !!d.enabled;
        paint(card, !!d.enabled);
        if (msg) {
          msg.innerHTML = '<div class="alert alert-success">✅ ' +
            YTF('plug_saved_state', {name: name, state: YT(d.enabled ? 'plug_state_on' : 'plug_state_off')}) + ' ' +
            (d.message || (d.applied ? YT('plug_applied_now') : '')) +
            (d.restart_required ? ' <button type="button" class="btn btn-sm btn-warning ms-2" id="ynmPluginRestart">🔄 ' + YT('plug_restart_now') + '</button>' : '') + '</div>';
          const btn = document.getElementById('ynmPluginRestart');
          if (btn) btn.addEventListener('click', async function () {
            if (!confirm(YT('plug_restart_confirm'))) return;
            btn.disabled = true;
            try {
              const res = await apiCall('bot_restart', {}, 'POST');
              msg.innerHTML = '<div class="alert alert-success">🔄 ' + (res.message || YT('plug_restart_sent')) + '</div>';
            } catch (e) {
              msg.innerHTML = '<div class="alert alert-danger">⛔ ' + YT('plug_restart_error') + ' ' + e.message + '</div>';
            }
          });
        }
      } else {
        el.checked = !wanted;
        paint(card, el.checked);
        if (msg) msg.innerHTML = '<div class="alert alert-danger">⛔ ' + YT('plug_not_saved') + ' ' + (d.error || YT('c_unknown_error')) + '</div>';
      }
    } catch (e) {
      el.checked = !wanted;
      paint(card, el.checked);
      if (msg) msg.innerHTML = '<div class="alert alert-danger">⛔ ' + YTF('plug_network_not_saved', {name: name}) + '</div>';
    } finally {
      el.disabled = false;
    }
  };
  window.ynmSetPluginLevel = async function (name, el) {
    const msg = document.getElementById('pluginMsg');
    const level = parseInt(el.value, 10);
    el.disabled = true;
    try {
      const r = await fetch('inc/ynmplugins.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ name: name, enabled: true, min_level: level })
      });
      const d = await r.json();
      if (msg) msg.innerHTML = d.success
        ? '<div class="alert alert-success">✅ ' + name + ' — ' + (d.message || YT('plug_saved')) + '</div>'
        : '<div class="alert alert-danger">⛔ ' + (d.error || YT('c_error')) + '</div>';
    } catch (e) {
      if (msg) msg.innerHTML = '<div class="alert alert-danger">⛔ ' + e.message + '</div>';
    } finally { el.disabled = false; }
  };
})();
