// js/ynmplugins.js — Plugin kapcsolók mentése.
// FONTOS: ez külön fájl, mert a panel AJAX-szal tölti be az oldalakat,
// és az innerHTML-be tett inline <script> nem fut le (ez volt a hiba:
// a kapcsoló nem küldött semmit, nem volt visszajelzés).
(function () {
  function paint(card, enabled) {
    if (!card) return;
    card.classList.toggle('ynm-plugin-on', enabled);
    card.classList.toggle('ynm-plugin-off', !enabled);
    const badge = card.querySelector('.ynm-plugin-badge');
    if (badge) {
      badge.textContent = enabled ? '🟢 Bekapcsolva' : '🔴 Kikapcsolva';
      badge.className = 'ynm-plugin-badge badge ' + (enabled ? 'bg-success' : 'bg-danger');
    }
  }

  window.ynmTogglePlugin = async function (name, el) {
    const msg = document.getElementById('pluginMsg');
    const card = el.closest('.ynm-plugin-card');
    const wanted = el.checked;
    el.disabled = true;
    if (msg) msg.innerHTML = '<div class="alert alert-info">⏳ Mentés: ' + name + '…</div>';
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
          msg.innerHTML = '<div class="alert alert-success">✅ Elmentve: ' + name + ' = ' +
            (d.enabled ? 'bekapcsolva' : 'kikapcsolva') +
            ' (a YAML-ba beírva, bot újraindítás után lép életbe). ' +
            '<button type="button" class="btn btn-sm btn-warning ms-2" id="ynmPluginRestart">🔄 Bot újraindítása most</button></div>';
          const btn = document.getElementById('ynmPluginRestart');
          if (btn) btn.addEventListener('click', async function () {
            if (!confirm('Biztosan újraindítod a botot? A plugin kapcsolás ekkor lép életbe.')) return;
            btn.disabled = true;
            try {
              const res = await apiCall('bot_restart', {}, 'POST');
              msg.innerHTML = '<div class="alert alert-success">🔄 ' + (res.message || 'Bot újraindítás elküldve.') + '</div>';
            } catch (e) {
              msg.innerHTML = '<div class="alert alert-danger">⛔ Újraindítás hiba: ' + e.message + '</div>';
            }
          });
        }
      } else {
        el.checked = !wanted;
        paint(card, el.checked);
        if (msg) msg.innerHTML = '<div class="alert alert-danger">⛔ Nem mentődött el: ' + (d.error || 'ismeretlen hiba') + '</div>';
      }
    } catch (e) {
      el.checked = !wanted;
      paint(card, el.checked);
      if (msg) msg.innerHTML = '<div class="alert alert-danger">⛔ Hálózati hiba, nem mentődött el: ' + name + '</div>';
    } finally {
      el.disabled = false;
    }
  };
})();
