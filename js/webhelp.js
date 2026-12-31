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

// Web Help buborék kliens (Márkus, 2026-12-31). Saját asset,
// CDN nélkül. Üzenet mindig textContent-tel kerül ki (XSS nincs).
// Session token localStorage-ban; válasz pollinggal jön.
(function () {
  var root = document.getElementById('ynmWebHelp');
  if (!root) return;
  // Panel belső oldalain (hash navigáció) a buborék eltűnik:
  // csak nyitóoldalon (#ynmsystem / hash nélkül) látszik.
  function hashGuard() {
    var h = (location.hash || '').replace('#', '');
    var onPanel = location.pathname.indexOf('panel.php') !== -1;
    root.style.display = (!onPanel || h === '' || h === 'ynmsystem' || h === 'ynm') ? '' : 'none';
  }
  hashGuard();
  window.addEventListener('hashchange', hashGuard);

  var btn = document.getElementById('ynmWebHelpBtn');
  var panel = document.getElementById('ynmWebHelpPanel');
  var closeBtn = document.getElementById('ynmWebHelpClose');
  var msgs = document.getElementById('ynmWebHelpMsgs');
  var nameEl = document.getElementById('ynmWebHelpName');
  var textEl = document.getElementById('ynmWebHelpText');
  var sendBtn = document.getElementById('ynmWebHelpSend');
  var badge = document.getElementById('ynmWebHelpBadge');
  var codeEl = document.getElementById('ynmWebHelpCode');
  var lang = root.dataset.lang || 'en';
  var token = '';
  var lastId = 0;
  var seen = {};
  var pollTimer = null;
  var greeted = false;
  try {
    token = localStorage.getItem('ynm-webhelp-token') || '';
    nameEl.value = localStorage.getItem('ynm-webhelp-name') || '';
  } catch (e) {}

  function addMsg(from, text) {
    var div = document.createElement('div');
    div.className = 'ynm-wh-msg ynm-wh-' + (from === 'visitor' ? 'visitor' : from === 'owner' ? 'owner' : 'bot');
    div.textContent = text;
    msgs.appendChild(div);
    msgs.scrollTop = msgs.scrollHeight;
  }
  function addServerMsgs(list) {
    var fresh = 0;
    (list || []).forEach(function (m) {
      if (!m || seen[m.id]) return;
      seen[m.id] = true;
      if (m.id > lastId) lastId = m.id;
      addMsg(m.from, m.text);
      if (m.from === 'owner') fresh++;
    });
    if (fresh > 0 && panel.hidden) {
      badge.hidden = false;
      badge.textContent = String(fresh);
    }
  }
  function setCode(code) {
    if (!code) return;
    codeEl.hidden = false;
    codeEl.textContent = (root.dataset.codeLabel || 'Code') + ': #' + code;
  }
  function poll() {
    if (!token) return;
    fetch('/help-api.php?token=' + encodeURIComponent(token) + '&after=' + lastId,
      { cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d || !d.success) return;
        if (d.code) setCode(d.code);
        addServerMsgs(d.messages);
        if (d.closed) {
          // Owner lezárta (!close): lezárás üzenet e-mail címmel
          // már megjött a messages-ben, új üzenet új beszélgetés.
          token = '';
          lastId = 0;
          seen = {};
          try { localStorage.removeItem('ynm-webhelp-token'); } catch (e) {}
        } else if (d.expired || !d.found) {
          if (lastId > 0) addMsg('bot', root.dataset.expired || '');
          token = '';
          lastId = 0;
          seen = {};
          try { localStorage.removeItem('ynm-webhelp-token'); } catch (e) {}
        }
      })
      .catch(function () {});
  }
  function startPoll() {
    stopPoll();
    pollTimer = setInterval(poll, panel.hidden ? 15000 : 4000);
  }
  function stopPoll() {
    if (pollTimer) clearInterval(pollTimer);
    pollTimer = null;
  }
  function openPanel() {
    panel.hidden = false;
    btn.setAttribute('aria-expanded', 'true');
    badge.hidden = true;
    if (!greeted && msgs.children.length === 0) {
      greeted = true;
      addMsg('bot', root.dataset.greet || '');
    }
    poll();
    startPoll();
    textEl.focus();
  }
  function closePanel() {
    panel.hidden = true;
    btn.setAttribute('aria-expanded', 'false');
    startPoll();
  }
  btn.addEventListener('click', function () {
    if (panel.hidden) openPanel(); else closePanel();
  });
  closeBtn.addEventListener('click', closePanel);
  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape' && !panel.hidden) closePanel();
  });

  function send() {
    var text = textEl.value.trim();
    if (!text) return;
    sendBtn.disabled = true;
    try { localStorage.setItem('ynm-webhelp-name', nameEl.value.trim()); } catch (e) {}
    fetch('/help-api.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        token: token,
        name: nameEl.value.trim(),
        lang: lang,
        message: text,
        website: document.getElementById('ynmWebHelpWebsite').value
      }),
      cache: 'no-store'
    })
      .then(function (r) { return r.json().then(function (d) { return { status: r.status, d: d }; }); })
      .then(function (res) {
        var d = res.d || {};
        if (!d.success) {
          addMsg('bot', d.error === 'rate_limit' ? (root.dataset.rate || '') : (root.dataset.error || ''));
          return;
        }
        if (d.token) {
          token = d.token;
          try { localStorage.setItem('ynm-webhelp-token', token); } catch (e) {}
        }
        setCode(d.code);
        textEl.value = '';
        addServerMsgs(d.messages);
        startPoll();
      })
      .catch(function () { addMsg('bot', root.dataset.error || ''); })
      .then(function () { sendBtn.disabled = false; textEl.focus(); });
  }
  sendBtn.addEventListener('click', send);
  textEl.addEventListener('keydown', function (ev) {
    if (ev.key === 'Enter' && !ev.shiftKey) {
      ev.preventDefault();
      send();
    }
  });
  if (token) startPoll();
})();
