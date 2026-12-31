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

// js/ynmbotcontrol.js
window.YT=window.YT||function(k){return k;};window.YTF=window.YTF||function(k){return k;};
(function () {
  if (window.__ynmBotControlLoaded) return;
  window.__ynmBotControlLoaded = true;

  function setStatus(text, isError = false) {
    const el = document.getElementById('botStatus');
    if (!el) return;
    el.textContent = text;
    el.style.color = isError ? 'crimson' : 'green';
  }

  let botBusy = false;
  async function botAction(action) {
    if (botBusy) throw new Error(YT('bc2_busy'));
    botBusy = true;
    document.querySelectorAll('[data-bot-action]').forEach(b => b.disabled = true);
    try {
      return await apiCall(action, {}, 'POST');
    } finally {
      botBusy = false;
      document.querySelectorAll('[data-bot-action]').forEach(b => b.disabled = false);
    }
  }


  async function checkBotStatus(silent = false) {
    try {
      const result = await apiCall('bot_status', {}, 'POST');

      const statusEl = document.getElementById('bot-status');
      const data = result.data || null;

      if (result.success) {
        if (!silent) setStatus(YT('bc2_status_ok'));
        if (statusEl) {
          const irc = data?.irc_connected;
          statusEl.textContent = irc ? YT('bc2_online') : YT('bc2_running_irc_off');
        }
      } else {
        if (!silent) setStatus(result.error || YT('bc2_status_error'), true);
        if (statusEl) statusEl.textContent = YT('bc2_offline_start');
      }
    } catch (e) {
      if (!silent) setStatus(e.message || YT('bc2_status_error'), true);
      const statusEl = document.getElementById('bot-status');
      if (statusEl) statusEl.textContent = YT('bc2_offline_start');
      console.error('checkBotStatus error:', e);
    }
  }

  async function doStart() {
    try {
      showNotification(YT('bc2_starting_notif'), 'info');
      setStatus(YT('bc2_starting_status'));
      const result = await botAction('bot_start');
      showNotification(result.message || YT('bc2_started_notif'), 'success');
      setStatus(result.message || YT('bc2_started_status'));
      setTimeout(() => checkBotStatus(true), 5000);
    } catch (e) {
      showNotification('❌ ' + e.message, 'error');
      setStatus(e.message, true);
    }
  }

  async function doRestart() {
    try {
      showNotification(YT('bc2_restarting_notif'), 'info');
      setStatus(YT('bc2_restarting_status'));
      const result = await botAction('bot_restart');
      showNotification(result.message || YT('bc2_restarting_notif_ok'), 'success');
      setStatus(result.message || YT('bc2_restart_sent'));
      setTimeout(() => checkBotStatus(true), 10000);
    } catch (e) {
      showNotification('❌ ' + e.message, 'error');
      setStatus(e.message, true);
    }
  }

  async function doReload() {
    try {
      showNotification(YT('bc2_reloading_notif'), 'info');
      setStatus(YT('bc2_reloading_status'));
      const result = await botAction('bot_reload');
      showNotification(result.message || YT('bc2_reloaded_notif'), 'success');
      setStatus(result.message || YT('bc2_reload_ok'));
      setTimeout(() => checkBotStatus(true), 1500);
    } catch (e) {
      showNotification('❌ ' + e.message, 'error');
      setStatus(e.message, true);
    }
  }

  async function doReconnect() {
    try {
      showNotification(YT('bc2_reconnecting_notif'), 'info');
      setStatus(YT('bc2_reconnecting_status'));
      const result = await botAction('bot_reconnect');
      showNotification(result.message || YT('bc2_reconnecting_notif_ok'), 'success');
      setStatus(result.message || YT('bc2_reconnect_ok'));
      setTimeout(() => checkBotStatus(true), 5000);
    } catch (e) {
      showNotification('❌ ' + e.message, 'error');
      setStatus(e.message, true);
    }
  }

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-bot-action]');
    if (!btn) return;

    const action = btn.getAttribute('data-bot-action');

    if (action === 'bot_start') return void doStart();
    if (action === 'bot_restart') return void doRestart();
    if (action === 'bot_reload') return void doReload();
    if (action === 'bot_reconnect') return void doReconnect();
    if (action === 'bot_status') return void checkBotStatus(false);
  });

  console.log('🔄 ynmbotcontrol.js loading...');

  function tryInit() {
    const box = document.getElementById('botStatus');
    if (!box) return false;
    checkBotStatus(true);
    return true;
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', tryInit);
  } else {
    setTimeout(tryInit, 100);
  }
})();

// js/ynmmainbot.js — Fő bot beállítások (owner only, titkok maszkolva).
(function () {
  function csrf() {
    var el = document.getElementById('mbCsrf');
    return el ? el.value : '';
  }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c];
    });
  }
  function msg(html) {
    var el = document.getElementById('mbMsg');
    if (el) el.innerHTML = html;
  }
  function ok(text) { msg('<div class="alert alert-success">' + esc(text) + '</div>'); }
  function err(text) { msg('<div class="alert alert-danger">' + esc(text) + '</div>'); }
  function val(id) {
    var el = document.getElementById(id);
    return el ? el.value.trim() : '';
  }
  function setVal(id, v) {
    var el = document.getElementById(id);
    if (el) el.value = v == null ? '' : v;
  }
  function setCheck(id, v) {
    var el = document.getElementById(id);
    if (el) el.checked = !!v;
  }
  function check(id) {
    var el = document.getElementById(id);
    return !!(el && el.checked);
  }
  async function call(payload) {
    var res = await fetch('inc/ynmmainbot.php?action=call', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(Object.assign({ csrf: csrf() }, payload)),
      cache: 'no-store'
    });
    var data = await res.json();
    if (!data.success) throw new Error(data.error || YT('c_error'));
    return data;
  }
  function render(data) {
    var s = data.settings || {};
    setVal('mbNick', s.nick);
    setVal('mbUsername', s.username);
    setVal('mbRealname', s.realname);
    setVal('mbServer', s.server);
    setVal('mbPort', s.port);
    setVal('mbTlsPort', s.tls_port);
    setVal('mbTlsServerName', s.tls_server_name);
    setCheck('mbTls', s.tls);
    setVal('mbConsole', s.console);
    setVal('mbDebugChannel', s.debug_channel);
    setVal('mbLanguage', s.language || 'hu');
    setVal('mbWebUrl', s.web_url);
    setVal('mbLoginMode', s.login_mode || 'none');
    setVal('mbAutojoinMode', s.autojoin_mode || 'login_first');
    setVal('mbUndernetUser', s.undernet_user);
    setVal('mbUndernetModes', s.undernet_modes);
    setVal('mbSaslUser', s.sasl_user);
    setVal('mbNickservBotnick', s.nickserv_botnick);
    setVal('mbNickservNick', s.nickserv_nick);
    setVal('mbSmtpHost', s.smtp_host);
    setVal('mbSmtpPort', s.smtp_port);
    setVal('mbSmtpTls', s.smtp_tls || 'tls');
    setVal('mbSmtpFrom', s.smtp_from);
    setVal('mbSmtpUser', s.smtp_user);
    setCheck('mbApiEnabled', s.api_enabled);
    setVal('mbApiPort', s.api_port);
    setCheck('mbApiTokenGenerate', false);
    [['mbConsoleKey', s.console_key_set], ['mbSaslPass', s.sasl_pass_set],
     ['mbNickservPass', s.nickserv_pass_set], ['mbUndernetPass', s.undernet_pass_set],
     ['mbSmtpPass', s.smtp_pass_set], ['mbApiToken', s.api_token_set]].forEach(function (pair) {
      var el = document.getElementById(pair[0]);
      if (el) {
        el.value = '';
        el.placeholder = pair[1] ? YT('c_keep_empty_masked') : YT('c_not_set');
      }
    });
  }
  async function load() {
    try {
      var res = await fetch('inc/ynmmainbot.php?action=list', { cache: 'no-store' });
      var data = await res.json();
      if (!data.success) throw new Error(data.error || YT('c_error'));
      render(data);
    } catch (e) { err(e.message); }
  }
  function collect() {
    return {
      action: 'save',
      nick: val('mbNick'), username: val('mbUsername'), realname: val('mbRealname'),
      server: val('mbServer'), port: val('mbPort'), tls_port: val('mbTlsPort'),
      tls: check('mbTls'), tls_server_name: val('mbTlsServerName'),
      console: val('mbConsole'), console_key: val('mbConsoleKey'),
      debug_channel: val('mbDebugChannel'), language: val('mbLanguage'),
      web_url: val('mbWebUrl'), login_mode: val('mbLoginMode'), autojoin_mode: val('mbAutojoinMode'),
      undernet_user: val('mbUndernetUser'), undernet_pass: val('mbUndernetPass'), undernet_modes: val('mbUndernetModes'),
      sasl_user: val('mbSaslUser'), sasl_pass: val('mbSaslPass'),
      smtp_host: val('mbSmtpHost'), smtp_port: val('mbSmtpPort'), smtp_tls: val('mbSmtpTls'),
      smtp_from: val('mbSmtpFrom'), smtp_user: val('mbSmtpUser'), smtp_pass: val('mbSmtpPass'),
      api_enabled: check('mbApiEnabled'), api_port: val('mbApiPort'),
      api_token: val('mbApiToken'), api_token_generate: check('mbApiTokenGenerate'),
      nickserv_botnick: val('mbNickservBotnick'), nickserv_nick: val('mbNickservNick'),
      nickserv_pass: val('mbNickservPass')
    };
  }
  function validateRequired() {
    var req = [['mbNick', YT('mainbot_field_nick')], ['mbUsername', YT('mainbot_field_username')], ['mbRealname', YT('mainbot_field_realname')],
      ['mbServer', YT('mainbot_field_server')], ['mbPort', YT('mainbot_field_port')], ['mbTlsPort', YT('mainbot_field_tls_port')],
      ['mbConsole', YT('mainbot_field_console')]];
    for (var i = 0; i < req.length; i++) {
      if (!val(req[i][0])) { err(YTF('mainbot_required_field', {field: req[i][1]})); return false; }
    }
    if (val('mbConsole').charAt(0) !== '#') { err(YT('mainbot_console_hash')); return false; }
    return true;
  }
  async function save() {
    if (!validateRequired()) return null;
    var data = await call(collect());
    render(data);
    return data;
  }
  function bind() {
    var saveBtn = document.getElementById('mbSaveBtn');
    if (!saveBtn) return;
    saveBtn.addEventListener('click', async function () {
      try {
        var data = await save();
        if (data) ok(data.message || YT('mainbot_saved_restart'));
      } catch (e) { err(e.message); }
    });
    document.getElementById('mbRestartBtn').addEventListener('click', async function () {
      if (!confirm(YT('mainbot_save_restart_confirm'))) return;
      try {
        var data = await save();
        if (!data) return;
        var r = await call({ action: 'restart' });
        ok(r.message || YT('mainbot_restarting'));
      } catch (e) { err(e.message); }
    });
    document.getElementById('mbRefreshBtn').addEventListener('click', load);
    var tokenEntryBtn = document.getElementById('mbTokenEntryBtn');
    if (tokenEntryBtn) tokenEntryBtn.addEventListener('click', async function () {
      var tokenEl = document.getElementById('mbTokenEntry');
      var entered = tokenEl ? tokenEl.value.trim() : '';
      if (!entered) { err(YT('mainbot_token_enter_prompt')); return; }
      tokenEntryBtn.disabled = true;
      try {
        var res = await fetch('inc/ynmmainbot.php?action=token_entry', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ csrf: csrf(), token: entered }),
          cache: 'no-store'
        });
        var data = await res.json();
        if (!data.success) throw new Error(data.error || YT('c_error'));
        if (tokenEl) tokenEl.value = '';
        ok(data.message || YT('mainbot_token_saved_short'));
        load();
      } catch (e) { err(e.message); }
      tokenEntryBtn.disabled = false;
    });
    load();
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bind);
  } else {
    bind();
  }
  async function privatLoad() {
    try {
      var res = await fetch('inc/ynmmainbot.php?action=privat_list', { cache: 'no-store' });
      var data = await res.json();
      if (!data.success) return;
      var s = data.settings || {};
      setCheck('pwEnabled', s.enabled);
      setVal('pwChannel', s.channel);
      pwGate();
      setVal('pwOwner', s.owner_name);
      setVal('pwKeywords', (s.keywords || []).join('\n'));
    } catch (e) {}
  }
  async function privatSave() {
    try {
      var res = await fetch('inc/ynmmainbot.php?action=privat_call', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf: csrf(), enabled: check('pwEnabled'),
          channel: val('pwChannel'), owner_name: val('pwOwner'),
          keywords_text: document.getElementById('pwKeywords').value }),
        cache: 'no-store'
      });
      var data = await res.json();
      if (!data.success) throw new Error(data.error || YT('c_error'));
      ok(data.message || 'OK');
      privatLoad();
    } catch (e) { err(e.message); }
  }
  function privatBind() {
    var pwBtn = document.getElementById('pwSaveBtn');
    if (pwBtn) pwBtn.addEventListener('click', privatSave);
    privatLoad();
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', privatBind);
  } else {
    privatBind();
  }
  async function webhelpLoad() {
    try {
      var res = await fetch('inc/ynmmainbot.php?action=webhelp_list', { cache: 'no-store' });
      var data = await res.json();
      if (!data.success) return;
      var s = data.settings || {};
      setCheck('whEnabled', s.enabled);
      setCheck('whWhatsApp', s.whatsapp);
      setVal('whChannel', s.channel);
    } catch (e) {}
  }
  async function webhelpSave() {
    try {
      var res = await fetch('inc/ynmmainbot.php?action=webhelp_call', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf: csrf(), enabled: check('whEnabled'),
          channel: val('whChannel'), whatsapp: check('whWhatsApp') }),
        cache: 'no-store'
      });
      var data = await res.json();
      if (!data.success) throw new Error(data.error || YT('c_error'));
      ok(data.message || 'OK');
      webhelpLoad();
    } catch (e) { err(e.message); }
  }
  function webhelpBind() {
    var whBtn = document.getElementById('whSaveBtn');
    if (whBtn) whBtn.addEventListener('click', webhelpSave);
    webhelpLoad();
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', webhelpBind);
  } else {
    webhelpBind();
  }
})();

// Privat figyelés csak kiválasztott szobával aktiválható (Márkus).
function pwGate(){
  var ch=document.getElementById('pwChannel'), en=document.getElementById('pwEnabled');
  if(!ch||!en) return;
  var has=ch.value.trim()!=='';
  en.disabled=!has;
  if(!has) en.checked=false;
  if(!ch.dataset.pwGate){ch.dataset.pwGate='1';ch.addEventListener('input',pwGate);}
}


// js/ynmtelegram.js rész — Telegram owner konzol (Márkus, 2026-12-31).
// A panel innerHTML-lel tölt, inline <script> nem futna; ezért itt él,
// és a loader initYnmbotcontrol() hívással újra köti minden belépéskor.
(function () {
  function I18n() {
    try { return JSON.parse(document.getElementById('tgI18n').textContent || '{}'); } catch (e) { return {}; }
  }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>\"]/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '\"': '&quot;' })[c];
    });
  }
  function msg(html) { var el = document.getElementById('tgMsg'); if (el) el.innerHTML = html; }
  function ok(t) { msg('<div class="alert alert-success">' + esc(t) + '</div>'); }
  function err(t) {
    msg('<div class="alert alert-danger">' + esc(t) + '</div>');
    var st = document.getElementById('tgStatus');
    if (st) st.innerHTML = '<span class="badge bg-danger">' + esc(t) + '</span>';
  }
  function fill(st) {
    if (!st) return;
    var I = I18n();
    document.getElementById('tgEnabled').checked = !!st.enabled;
    document.getElementById('tgOwnerId').value = st.owner_user_id || '';
    document.getElementById('tgOwnerNick').value = st.owner_nick || 'Markus';
    document.getElementById('tgToken').placeholder = st.configured ? (I.tg_token_set || '••••••••') : (I.tg_token_missing || '');
    document.getElementById('tgRelay').value = (st.relay || []).map(function (m) {
      var who = (m.kind === 'channel' && m.telegram_chat) ? m.telegram_chat : (m.telegram_chat_id || m.telegram_chat);
      return who + ' ' + m.irc_channel + ' ' + (m.direction || 'both') + ' ' + (m.kind || 'group');
    }).join('\n');
    document.getElementById('tgUsers').value = (st.users || []).map(function (u) {
      return u.telegram_id + ' ' + u.nick;
    }).join('\n');
    var status = document.getElementById('tgStatus');
    if (!st.configured) {
      status.innerHTML = '<span class="badge bg-secondary">' + esc(I.tg_not_configured || '') + '</span>';
    } else if (st.connected) {
      status.innerHTML = '<span class="badge bg-success">' + esc(I.tg_online || '') + '</span> ' +
        esc(I.tg_bot || '') + ' <b>@' + esc(st.bot_username || '') + '</b>';
    } else {
      status.innerHTML = '<span class="badge bg-warning text-dark">' + esc(I.tg_offline || '') + '</span>' +
        (st.last_error ? ' ' + esc(st.last_error) : '');
    }
  }
  async function load() {
    if (!document.getElementById('tgStatus')) return;
    var I = I18n();
    try {
      var res = await fetch('inc/ynmtelegram.php?action=status', { cache: 'no-store' });
      var data = await res.json();
      if (!res.ok || !data.success) throw new Error(data.error || I.tg_api_unavailable || ('HTTP ' + res.status));
      fill(data.status);
    } catch (e) { err(e.message); }
  }
  function parseRelay(text) {
    return text.split('\n').map(function (l) { return l.trim(); }).filter(Boolean).map(function (l) {
      var f = l.split(/\s+/);
      var isUser = f[0].charAt(0) === '@';
      return { telegram_chat_id: isUser ? 0 : (parseInt(f[0], 10) || 0),
        telegram_chat: isUser ? f[0] : '', irc_channel: f[1] || '',
        direction: f[2] || 'both', kind: f[3] || (isUser ? 'channel' : 'group') };
    });
  }
  function parseUsers(text) {
    return text.split('\n').map(function (l) { return l.trim(); }).filter(Boolean).map(function (l) {
      var f = l.split(/\s+/);
      return { telegram_id: parseInt(f[0], 10) || 0, nick: f[1] || '', account: f[1] || '' };
    });
  }
  async function save() {
    var btn = document.getElementById('tgSaveBtn');
    var I = I18n();
    btn.disabled = true;
    try {
      var body = {
        csrf: document.getElementById('tgCsrf').value,
        enabled: document.getElementById('tgEnabled').checked,
        bot_token: document.getElementById('tgToken').value.trim(),
        owner_user_id: parseInt(document.getElementById('tgOwnerId').value, 10) || 0,
        owner_nick: document.getElementById('tgOwnerNick').value.trim(),
        relay: parseRelay(document.getElementById('tgRelay').value),
        users: parseUsers(document.getElementById('tgUsers').value)
      };
      var res = await fetch('inc/ynmtelegram.php?action=save', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body), cache: 'no-store'
      });
      var data = await res.json();
      if (!res.ok || !data.success) throw new Error(data.error || I.tg_save_error || ('HTTP ' + res.status));
      document.getElementById('tgToken').value = '';
      fill(data.status);
      ok((data.status && data.status.message) || I.tg_saved);
      setTimeout(load, 2500);
    } catch (e) { err(e.message); }
    btn.disabled = false;
  }
  function bind() {
    var saveBtn = document.getElementById('tgSaveBtn');
    if (!saveBtn) return;
    if (!saveBtn.dataset.tgBound) {
      saveBtn.dataset.tgBound = '1';
      saveBtn.addEventListener('click', save);
      var refreshBtn = document.getElementById('tgRefreshBtn');
      if (refreshBtn) refreshBtn.addEventListener('click', load);
    }
    load();
  }
  window.initYnmbotcontrol = bind;
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bind);
  } else { bind(); }
})();
