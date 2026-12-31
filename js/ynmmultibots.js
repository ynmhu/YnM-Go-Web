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
window.YT=window.YT||function(k){return k;};window.YTF=window.YTF||function(k){return k;};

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
    if (f.elements.login_before_join) f.elements.login_before_join.checked = bot.login_before_join !== false;
    f.elements.channels.value = channelLines(bot.channels);
    if (f.elements.daily_quote_channels) f.elements.daily_quote_channels.value = (bot.daily_quote_channels || []).join(', ');
    f.elements.commands.value = Object.entries(bot.commands || {})
      .map(function (e) { return e[0] + '=' + (e[1] ? 'on' : 'off'); }).join(', ');
    document.querySelectorAll('.mb-plugin').forEach(function (sel) {
      var v = (bot.plugins || {})[sel.dataset.plugin];
      sel.value = v === undefined ? '' : (v ? 'on' : 'off');
    });
    document.getElementById('mbFormTitle').textContent = YTF('multibot_edit_title', {name: bot.name});
    f.scrollIntoView({ behavior: 'smooth' });
    if ((bot.channels || []).some(function (c) { return c.has_key; })) {
      msg(YT('multibot_saved_key_warning'), true);
    }
  }

  document.addEventListener('click', async function (e) {
    var edit = e.target.closest('.mb-edit');
    if (edit) { fillBot(JSON.parse(edit.dataset.bot)); return; }
    if (e.target.id === 'mbReset') {
      var f = document.getElementById('mbBotForm');
      f.reset(); f.elements.is_new.value = '1'; f.elements.name.readOnly = false;
      f.elements.remember_host.checked = true;
      if (f.elements.login_before_join) f.elements.login_before_join.checked = true;
      document.getElementById('mbFormTitle').textContent = YT('multibot_new_bot');
      return;
    }
    var act = e.target.closest('.mb-action');
    if (act) {
      if (act.dataset.action === 'delete_bot' && !confirm(YT('multibot_delete_confirm'))) return;
      var d = await post({ action: act.dataset.action, name: act.dataset.name });
      if (d.success) location.reload(); else msg('⛔ ' + (d.error || YT('c_error')), false);
      return;
    }
    var del = e.target.closest('.mb-role-delete');
    if (del) {
      var d2 = await post({ action: 'delete_role', id: Number(del.dataset.id) });
      if (d2.success) location.reload(); else msg('⛔ ' + (d2.error || YT('c_error')), false);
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
      bot.login_before_join = !!fd.get('login_before_join');
      bot.plugins = {};
      document.querySelectorAll('.mb-plugin').forEach(function (sel) { bot.plugins[sel.dataset.plugin] = sel.value; });
      if (!bot.console_channel || bot.console_channel[0] !== '#') {
        msg(YT('multibot_console_required'), false);
        return;
      }
      var d = await post({ action: 'save_bot', name: fd.get('name'), is_new: fd.get('is_new') === '1', bot: bot });
      if (d.success) {
        var lines = [YTF('multibot_saved', {name: fd.get('name'), channel: bot.console_channel})];
        var edit = d.edit || {};
        if ((edit.changes || []).length) lines.push(YTF('multibot_edit_changes', {changes: edit.changes.join('; ')}));
        if ((edit.joined || []).length) lines.push(YTF('multibot_edit_join', {channels: edit.joined.join(', ')}));
        if ((edit.parted || []).length) lines.push(YTF('multibot_edit_part', {channels: edit.parted.join(', ')}));
        if (edit.restart_required) lines.push(YTF('multibot_edit_restart', {reasons: (edit.restart_reasons || []).join(', ')}));
        if (edit.warning) lines.push(YTF('multibot_edit_warning', {warning: edit.warning}));
        msg(lines.join('<br>'), !edit.restart_required && !edit.warning);
        setTimeout(function(){ location.reload(); }, edit.restart_required || edit.warning ? 6000 : 2500);
      }
      else msg('⛔ ' + (d.error || YT('c_error')), false);
    }
    if (e.target.id === 'mbRoleForm') {
      e.preventDefault();
      var fd2 = new FormData(e.target);
      var d3 = await post({ action: 'save_role', role: {
        username: fd2.get('username') || '', hostmask: fd2.get('hostmask') || '',
        bot_name: fd2.get('bot_name') || '', channel: fd2.get('channel') || '',
        role: fd2.get('role') || 'mod'
      }});
      if (d3.success) location.reload(); else msg('⛔ ' + (d3.error || YT('c_error')), false);
    }
  });

  window.initYnmmultibots = function () {};

  // Szerver+szoba plugin scope slave-re (Márkus, 2026-12-31):
  // alapból minden ki, szerver BE = minden szoba, szoba erősebb.
  var mbScopeState = { server: '', channel: '', plugins: [] };
  function mbScopeRender() {
    var list = document.getElementById('mbScopeList');
    if (!list) return;
    list.innerHTML = '';
    var actOpts = [['', YT('ch_scope_inherit')], ['1', '🟢 ON'], ['0', '🔴 OFF']];
    var minOpts = [['', YT('ch_scope_inherit')], ['0', 'User'], ['1', 'VIP'], ['2', 'Mod'], ['3', 'Admin'], ['4', 'Owner']];
    mbScopeState.plugins.forEach(function (p) {
      var card = document.createElement('div');
      card.className = 'mb-plugin-item mb-2';
      var title = document.createElement('div');
      title.innerHTML = '<strong></strong> <span class="badge ' + (p.enabled && p.global_enabled !== false ? 'bg-success' : 'bg-danger') + '">' +
        (p.global_enabled === false ? '🔴 global OFF' : (p.enabled ? '🟢 ON' : '🔴 OFF')) + '</span>';
      title.querySelector('strong').textContent = p.name;
      card.appendChild(title);
      var grid = document.createElement('div');
      grid.style.display = 'grid';
      grid.style.gridTemplateColumns = 'repeat(auto-fit,minmax(130px,1fr))';
      grid.style.gap = '.5rem';
      function mk(scope, field, value, options, label) {
        var box = document.createElement('label');
        box.className = 'small d-flex flex-column gap-1';
        var cap = document.createElement('span'); cap.className = 'text-muted'; cap.textContent = label;
        box.appendChild(cap);
        var sel = document.createElement('select');
        sel.className = 'form-select form-select-sm mb-scope-sel';
        sel.dataset.plugin = p.name; sel.dataset.scope = scope; sel.dataset.field = field;
        options.forEach(function (o) {
          var opt = document.createElement('option');
          opt.value = o[0]; opt.textContent = o[1];
          if (String(value === null || value === undefined ? '' : value) === o[0]) opt.selected = true;
          sel.appendChild(opt);
        });
        if (p.global_enabled === false) sel.disabled = true;
        box.appendChild(sel);
        return box;
      }
      var bv = function (v) { return v === null || v === undefined ? '' : (v ? '1' : '0'); };
      grid.appendChild(mk('server', 'enabled', bv(p.server_active), actOpts, YT('ch_scope_server')));
      grid.appendChild(mk('server', 'min_level', p.server_min, minOpts, YT('ch_scope_min')));
      grid.appendChild(mk('room', 'enabled', bv(p.room_active), actOpts, YT('ch_scope_room')));
      grid.appendChild(mk('room', 'min_level', p.room_min, minOpts, YT('ch_scope_min')));
      card.appendChild(grid);
      list.appendChild(card);
    });
  }
  async function mbScopeLoad() {
    var bot = document.getElementById('mbScopeBot');
    var ch = document.getElementById('mbScopeChannel');
    var msgEl = document.getElementById('mbScopeMsg');
    if (!bot || !ch) return;
    mbScopeState.server = bot.value;
    mbScopeState.channel = ch.value.trim();
    try {
      var r = await apiCall('channel_plugins_list',
        { server: mbScopeState.server, channel: mbScopeState.channel }, 'GET');
      if (!r || !r.success) throw new Error((r && r.error) || 'load failed');
      mbScopeState.plugins = r.plugins || [];
      mbScopeRender();
      if (msgEl) msgEl.innerHTML = '';
    } catch (e) {
      if (msgEl) msgEl.innerHTML = '<div class="alert alert-danger">⛔ ' + String(e.message || e) + '</div>';
    }
  }
  document.addEventListener('click', function (e) {
    if (e.target.id === 'mbScopeLoad') mbScopeLoad();
  });
  document.addEventListener('change', async function (e) {
    var sel = e.target.closest ? e.target.closest('.mb-scope-sel') : null;
    if (!sel) return;
    var payload = {
      server: mbScopeState.server, channel: mbScopeState.channel,
      name: sel.dataset.plugin, scope: sel.dataset.scope
    };
    payload[sel.dataset.field] = sel.value === '' ? null :
      (sel.dataset.field === 'enabled' ? sel.value === '1' : parseInt(sel.value, 10));
    sel.disabled = true;
    try {
      var r = await apiCall('channel_plugins_update', payload, 'POST');
      if (!r || !r.success) throw new Error((r && r.error) || 'save failed');
      await mbScopeLoad();
      msg('✅ ' + payload.name + ' (' + payload.scope + ')', true);
    } catch (err) {
      msg('⛔ ' + String(err.message || err), false);
      await mbScopeLoad();
    }
  });
})();
