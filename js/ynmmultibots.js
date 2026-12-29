// Multi-bot panel actions. Loaded by ynm-loader as js/ynmmultibots.js.
(function () {
  if (window.__ynmMultiBotsBound) return;
  window.__ynmMultiBotsBound = true;

  function csrf() {
    var f = document.getElementById('mbBotForm');
    return f ? f.dataset.csrf : '';
  }
  function msg(text, ok) {
    var el = document.getElementById('mbMsg');
    if (el) el.innerHTML = '<div class="alert alert-' + (ok ? 'success' : 'danger') + '">' + text + '</div>';
  }
  async function post(payload) {
    payload.csrf = csrf();
    var r = await fetch('inc/ynmmultibots.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    return r.json();
  }
  function channelLines(channels) {
    return (channels || []).map(function (c) {
      var parts = [c.name];
      if (!c.enabled) parts.push('off');
      if (c.has_key) parts.push('key=');
      var p = Object.entries(c.plugins || {}).map(function (e) { return e[0] + '=' + (e[1] ? 'on' : 'off'); });
      if (p.length) parts.push('plugins: ' + p.join(', '));
      var cm = Object.entries(c.commands || {}).map(function (e) { return e[0] + '=' + (e[1] ? 'on' : 'off'); });
      if (cm.length) parts.push('commands: ' + cm.join(', '));
      return parts.join(' | ');
    }).join('\n');
  }
  function fillBot(bot) {
    var f = document.getElementById('mbBotForm');
    if (!f) return;
    f.reset();
    f.elements.is_new.value = '0';
    ['name','network','server','port','nickname','username','realname','language','console_channel',
     'sasl_user','nickserv_bot','nickserv_nick','undernet_user','undernet_modes'].forEach(function (k) {
      if (f.elements[k]) f.elements[k].value = bot[k] || '';
    });
    f.elements.name.readOnly = true;
    f.elements.enabled.checked = !!bot.enabled;
    f.elements.auto_start.checked = !!bot.auto_start;
    f.elements.ssl.checked = !!bot.ssl;
    f.elements.remember_host.checked = bot.remember_host !== false;
    f.elements.channels.value = channelLines(bot.channels);
    if (f.elements.daily_quote_channels) f.elements.daily_quote_channels.value = (bot.daily_quote_channels || []).join(', ');
    f.elements.commands.value = Object.entries(bot.commands || {})
      .map(function (e) { return e[0] + '=' + (e[1] ? 'on' : 'off'); }).join(', ');
    document.querySelectorAll('.mb-plugin').forEach(function (sel) {
      var v = (bot.plugins || {})[sel.dataset.plugin];
      sel.value = v === undefined ? '' : (v ? 'on' : 'off');
    });
    document.getElementById('mbFormTitle').textContent = 'Bot szerkesztése: ' + bot.name;
    f.scrollIntoView({ behavior: 'smooth' });
    if ((bot.channels || []).some(function (c) { return c.has_key; })) {
      msg('⚠️ Mentett csatornakulcs van: a key= mező üresen hagyva a régi kulcsot tartja meg.', true);
    }
  }

  document.addEventListener('click', async function (e) {
    var edit = e.target.closest('.mb-edit');
    if (edit) { fillBot(JSON.parse(edit.dataset.bot)); return; }
    if (e.target.id === 'mbReset') {
      var f = document.getElementById('mbBotForm');
      f.reset(); f.elements.is_new.value = '1'; f.elements.name.readOnly = false;
      f.elements.remember_host.checked = true;
      document.getElementById('mbFormTitle').textContent = 'Új bot';
      return;
    }
    var act = e.target.closest('.mb-action');
    if (act) {
      if (act.dataset.action === 'delete_bot' && !confirm('Törlöd a botot? A futó slave leáll, és a saját adatbázisa is törlődik minden szoba beállítással és joggal együtt. Ez nem vonható vissza!')) return;
      var d = await post({ action: act.dataset.action, name: act.dataset.name });
      if (d.success) location.reload(); else msg('⛔ ' + (d.error || 'Hiba'), false);
      return;
    }
    var del = e.target.closest('.mb-role-delete');
    if (del) {
      var d2 = await post({ action: 'delete_role', id: Number(del.dataset.id) });
      if (d2.success) location.reload(); else msg('⛔ ' + (d2.error || 'Hiba'), false);
    }
  });

  document.addEventListener('submit', async function (e) {
    if (e.target.id === 'mbBotForm') {
      e.preventDefault();
      var f = e.target, fd = new FormData(f), bot = {};
      ['network','server','nickname','username','realname','language','console_channel','channels','commands',
       'server_password','sasl_user','sasl_pass','nickserv_bot','nickserv_nick','nickserv_pass',
       'undernet_user','undernet_pass','undernet_modes','daily_quote_channels'].forEach(function (k) { bot[k] = fd.get(k) || ''; });
      bot.port = Number(fd.get('port') || 6667);
      bot.enabled = !!fd.get('enabled');
      bot.auto_start = !!fd.get('auto_start');
      bot.ssl = !!fd.get('ssl');
      bot.remember_host = !!fd.get('remember_host');
      bot.plugins = {};
      document.querySelectorAll('.mb-plugin').forEach(function (sel) { bot.plugins[sel.dataset.plugin] = sel.value; });
      if (!bot.console_channel || bot.console_channel[0] !== '#') {
        msg('⛔ Console chan kötelező (# jellel, pl. #YnM) — enélkül a slave nem menthető és nem indul el.', false);
        return;
      }
      var d = await post({ action: 'save_bot', name: fd.get('name'), is_new: fd.get('is_new') === '1', bot: bot });
      if (d.success) { msg('✅ Elmentve: ' + fd.get('name') + ' console chan = ' + bot.console_channel + ' (slaves.yaml + DB, futó slave online átvette)', true); setTimeout(function(){ location.reload(); }, 1200); }
      else msg('⛔ ' + (d.error || 'Hiba'), false);
    }
    if (e.target.id === 'mbRoleForm') {
      e.preventDefault();
      var fd2 = new FormData(e.target);
      var d3 = await post({ action: 'save_role', role: {
        username: fd2.get('username') || '', hostmask: fd2.get('hostmask') || '',
        bot_name: fd2.get('bot_name') || '', channel: fd2.get('channel') || '',
        role: fd2.get('role') || 'mod'
      }});
      if (d3.success) location.reload(); else msg('⛔ ' + (d3.error || 'Hiba'), false);
    }
  });

  window.initYnmmultibots = function () {};
})();
