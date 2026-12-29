// js/ynmwhatsapp.js — WhatsApp owner console.
// QR csak kattintásra készül; párosítás alatt 3 mp-enként állapot
// frissítés, siker után megáll. QR kódot nem tárolunk.
(function () {
  let pollTimer = null;

  function csrf() {
    const el = document.getElementById('waCsrf');
    return el ? el.value : '';
  }

  function render(data) {
    const box = document.getElementById('waStatus');
    const qrBox = document.getElementById('waQrBox');
    const msg = document.getElementById('waMsg');
    if (!box) return;
    if (!data || !data.success) {
      box.innerHTML = '<span class="badge bg-danger">Hiba</span> ' +
        ((data && data.error) ? data.error : 'Bot API nem érhető el');
      return;
    }
    const s = data.status || {};
    const parts = [];
    parts.push(s.enabled
      ? '<span class="badge bg-success">Modul bekapcsolva</span>'
      : '<span class="badge bg-secondary">Modul kikapcsolva</span>');
    parts.push(s.logged_in
      ? '<span class="badge bg-success">✅ Párosítva</span>'
      : '<span class="badge bg-warning text-dark">⚠️ Nincs párosítva</span>');
    parts.push(s.connected
      ? '<span class="badge bg-success">🟢 Csatlakozva</span>'
      : '<span class="badge bg-secondary">⚪ Nincs csatlakozva</span>');
    if (s.manual_disconnected) parts.push('<span class="badge bg-dark">Kézi leválasztás</span>');
    if (s.pairing) parts.push('<span class="badge bg-info text-dark">📷 QR párosítás folyamatban</span>');
    if (s.channels && s.channels.length) {
      parts.push('<span class="text-muted">Csatornák: ' + s.channels.join(', ') + '</span>');
    }
    box.innerHTML = parts.join(' ');
    if (data.message) msg.innerHTML = '<div class="alert alert-info">' + data.message + '</div>';
    if (s.message) msg.innerHTML = '<div class="alert alert-info">' + s.message + '</div>';

    if (s.qr_png_base64) {
      document.getElementById('waQrImg').src = 'data:image/png;base64,' + s.qr_png_base64;
      document.getElementById('waQrExpiry').textContent =
        s.qr_expires_in_sec ? ('(új kód kb. ' + s.qr_expires_in_sec + ' mp múlva)') : '';
      qrBox.style.display = 'block';
    } else {
      qrBox.style.display = 'none';
      const img = document.getElementById('waQrImg');
      if (img) img.removeAttribute('src');
    }

    if (s.pairing && !s.logged_in) {
      if (!pollTimer) pollTimer = setInterval(refresh, 3000);
    } else if (pollTimer) {
      clearInterval(pollTimer);
      pollTimer = null;
      if (s.logged_in) {
        msg.innerHTML = '<div class="alert alert-success">✅ WhatsApp párosítás kész, a bot csatlakozva van.</div>';
      }
    }
  }

  async function refresh() {
    try {
      const res = await fetch('inc/ynmwhatsapp.php?action=status', { cache: 'no-store' });
      render(await res.json());
    } catch (e) {
      render(null);
    }
  }

  async function act(action) {
    const msg = document.getElementById('waMsg');
    if (msg) msg.innerHTML = '<div class="alert alert-secondary">Feldolgozás…</div>';
    try {
      const res = await fetch('inc/ynmwhatsapp.php?action=' + action, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf: csrf() }),
        cache: 'no-store'
      });
      render(await res.json());
    } catch (e) {
      render(null);
    }
  }

  window.initYnmwhatsapp = function () {
    const pair = document.getElementById('waPairBtn');
    if (!pair) return;
    pair.onclick = () => act('pair');
    document.getElementById('waConnectBtn').onclick = () => act('connect');
    document.getElementById('waDisconnectBtn').onclick = () => {
      if (confirm('WhatsApp leválasztása? A bot nem kap/küld WhatsApp üzenetet, amíg újra nem csatlakozol.')) act('disconnect');
    };
    document.getElementById('waRefreshBtn').onclick = refresh;
    refresh();
  };
})();
