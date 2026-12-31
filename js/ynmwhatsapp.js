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

// js/ynmwhatsapp.js — WhatsApp owner console.
// QR csak kattintásra készül; párosítás alatt 3 mp-enként állapot
// frissítés, siker után megáll. QR kódot nem tárolunk.
// Csoport-JID csak memóriában (index alapján), DOM-ba/logba nem kerül.
(function () {
  let pollTimer = null;
  let groupsData = [];

  function csrf() {
    const el = document.getElementById('waCsrf');
    return el ? el.value : '';
  }
  let i18n = {};
  try {
    const el = document.getElementById('waI18n');
    if (el) i18n = JSON.parse(el.textContent || '{}');
  } catch (e) { i18n = {}; }
  function t(key, fallback) { return i18n[key] || fallback || key; }
  function esc(v) {
    return String(v == null ? '' : v)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  function render(data) {
    const box = document.getElementById('waStatus');
    const qrBox = document.getElementById('waQrBox');
    const msg = document.getElementById('waMsg');
    if (!box) return;
    if (!data || !data.success) {
      box.innerHTML = '<span class="badge bg-danger">' + esc(t('wa_error', 'Hiba')) + '</span> ' +
        esc((data && data.error) ? data.error : t('wa_api_unavailable', 'Bot API nem érhető el'));
      return;
    }
    const s = data.status || {};
    const parts = [];
    parts.push(s.enabled ? '<span class="badge bg-success">' + esc(t('wa_module_on')) + '</span>'
      : '<span class="badge bg-secondary">' + esc(t('wa_module_off')) + '</span>');
    parts.push(s.logged_in ? '<span class="badge bg-success">' + esc(t('wa_paired')) + '</span>'
      : '<span class="badge bg-warning text-dark">' + esc(t('wa_not_paired')) + '</span>');
    parts.push(s.connected ? '<span class="badge bg-success">' + esc(t('wa_connected')) + '</span>'
      : '<span class="badge bg-secondary">' + esc(t('wa_not_connected')) + '</span>');
    if (s.manual_disconnected) parts.push('<span class="badge bg-dark">' + esc(t('wa_manual_disconnected')) + '</span>');
    if (s.pairing) parts.push('<span class="badge bg-info text-dark">' + esc(t('wa_pairing')) + '</span>');
    if (s.channels && s.channels.length) {
      parts.push('<span class="text-muted">' + esc(t('wa_channels', 'Csatornák')) + ': ' + esc(s.channels.join(', ')) + '</span>');
    }
    box.innerHTML = parts.join(' ');
    const ynmAcct = renderYnm(s);
    if (data.message) msg.innerHTML = '<div class="alert alert-info">' + esc(data.message) + '</div>';
    if (s.message) msg.innerHTML = '<div class="alert alert-info">' + esc(s.message) + '</div>';
    if (s.qr_png_base64) {
      document.getElementById('waQrImg').src = 'data:image/png;base64,' + s.qr_png_base64;
      document.getElementById('waQrExpiry').textContent =
        s.qr_expires_in_sec ? t('wa_qr_expiry', '(új kód kb. {sec} mp múlva)').replace('{sec}', s.qr_expires_in_sec) : '';
      qrBox.style.display = 'block';
    } else {
      qrBox.style.display = 'none';
      const img = document.getElementById('waQrImg');
      if (img) img.removeAttribute('src');
    }
    if ((s.pairing && !s.logged_in) || (ynmAcct && ynmAcct.pairing && !ynmAcct.logged_in)) {
      if (!pollTimer) pollTimer = setInterval(refresh, 3000);
    } else if (pollTimer) {
      clearInterval(pollTimer); pollTimer = null;
      if (s.logged_in) {
        msg.innerHTML = '<div class="alert alert-success">' + esc(t('wa_pairing_done')) + '</div>';
        loadGroups();
      }
    }
  }


  function renderYnm(s) {
    const box = document.getElementById('waYnmStatus');
    if (!box) return;
    const y = (s && s.ynm_account) || {};
    const parts = [];
    parts.push(y.logged_in ? '<span class="badge bg-success">párosítva</span>'
      : '<span class="badge bg-warning text-dark">nincs párosítva</span>');
    parts.push(y.connected ? '<span class="badge bg-success">csatlakozva</span>'
      : '<span class="badge bg-secondary">nincs csatlakozva</span>');
    if (y.logged_in) parts.push(y.in_group
      ? '<span class="badge bg-success">csoportban van ✅</span>'
      : '<span class="badge bg-warning text-dark">még nincs a csoportban — add hozzá a www.ynm.hu csoporthoz</span>');
    if (y.manual_disconnected) parts.push('<span class="badge bg-dark">kézzel leválasztva</span>');
    if (y.pairing) parts.push('<span class="badge bg-info text-dark">párosítás…</span>');
    box.innerHTML = parts.join(' ');
    const qrBox = document.getElementById('waYnmQrBox');
    if (y.qr_png_base64) {
      document.getElementById('waYnmQrImg').src = 'data:image/png;base64,' + y.qr_png_base64;
      document.getElementById('waYnmQrExpiry').textContent =
        y.qr_expires_in_sec ? '(új kód kb. ' + y.qr_expires_in_sec + ' mp múlva)' : '';
      qrBox.style.display = 'block';
    } else {
      qrBox.style.display = 'none';
      const img = document.getElementById('waYnmQrImg');
      if (img) img.removeAttribute('src');
    }
    const msg = document.getElementById('waYnmMsg');
    if (msg && y.message) msg.innerHTML = '<div class="alert alert-info">' + esc(y.message) + '</div>';
    return y;
  }

  async function refresh() {
    try {
      const res = await fetch('inc/ynmwhatsapp.php?action=status', { cache: 'no-store' });
      render(await res.json());
    } catch (e) { render(null); }
  }
  async function act(action) {
    const msg = document.getElementById('waMsg');
    if (msg) msg.innerHTML = '<div class="alert alert-secondary">' + esc(t('wa_processing', 'Feldolgozás…')) + '</div>';
    try {
      const res = await fetch('inc/ynmwhatsapp.php?action=' + action, {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf: csrf() }), cache: 'no-store'
      });
      render(await res.json());
    } catch (e) { render(null); }
  }

  function groupsMsg(html, cls) {
    const el = document.getElementById('waGroupsMsg');
    if (el) el.innerHTML = html ? '<div class="alert ' + (cls || 'alert-info') + '">' + html + '</div>' : '';
  }
  function stateBadge(state) {
    const st = String(state || '').toLowerCase();
    if (st === 'online') return '<span class="badge bg-success">🟢 ' + esc(t('wa_state_online', 'online')) + '</span>';
    if (st === 'fallback') return '<span class="badge bg-warning text-dark">🟡 ' + esc(t('wa_state_fallback', 'fallback')) + '</span>';
    if (st === 'offline') return '<span class="badge bg-secondary">⚪ ' + esc(t('wa_state_offline', 'offline')) + '</span>';
    return '<span class="badge bg-secondary">' + esc(st || t('wa_state_unknown', 'ismeretlen')) + '</span>';
  }

  function renderGroups(data) {
    const list = document.getElementById('waGroupsList');
    const puppetsBox = document.getElementById('waPuppetsList');
    if (!list) return;
    if (!data || !data.success) {
      groupsData = [];
      list.innerHTML = '<div class="alert alert-warning">' +
        esc((data && data.error) ? data.error : t('wa_groups_load_error')) + '</div>';
      if (puppetsBox) puppetsBox.innerHTML = '';
      return;
    }
    groupsData = Array.isArray(data.groups) ? data.groups : [];
    const puppets = Array.isArray(data.puppets) ? data.puppets : [];
    const channels = Array.isArray(data.channels) ? data.channels : [];
    const dl = document.getElementById('waChannelList');
    if (dl) dl.innerHTML = channels.map(function (c) { return '<option value="' + esc(c) + '">'; }).join('');

    if (!groupsData.length) {
      list.innerHTML = '<div class="alert alert-secondary">' + esc(t('wa_groups_empty')) + '</div>';
    } else {
      list.innerHTML = groupsData.map(function (g, i) {
        const name = g.name ? esc(g.name) : esc(t('wa_unnamed_group'));
        const channel = g.channel ? String(g.channel) : '';
        const mapped = !!g.mapped && channel !== '';
        const badge = mapped
          ? '<span class="badge bg-success">' + esc(channel) + '</span>'
          : '<span class="badge bg-secondary">' + esc(t('wa_not_mapped', 'nincs leképezve')) + '</span>';
        const puppetOn = !!g.puppet_enabled;
        const direction = ['both','whatsapp_to_irc','irc_to_whatsapp','none'].includes(g.relay_direction) ? g.relay_direction : 'both';
        return '<div class="wa-group-row">' +
          '<div class="wa-group-name"><span class="wa-group-title">' + name + '</span>' +
            '<span class="wa-group-mapped"><span class="text-muted small">' + esc(t('wa_mapped_room')) + ':</span> ' + badge + '</span></div>' +
          '<div class="wa-group-edit">' +
            '<input type="text" class="form-control wa-room-input" id="waRoom' + i + '" list="waChannelList" ' +
              'value="' + esc(channel) + '" placeholder="' + esc(t('wa_room_placeholder', '#csatorna')) + '" ' +
              'aria-label="' + esc(t('wa_mapped_room')) + '" autocomplete="off" spellcheck="false">' +
            '<button type="button" class="btn btn-success wa-save-btn" data-idx="' + i + '">💾 ' + esc(t('wa_save', 'Mentés')) + '</button>' +
          '</div>' +
          '<div class="wa-group-relay">' +
            '<label class="form-label small mb-1" for="waRelay' + i + '">' + esc(t('wa_relay_direction')) + '</label>' +
            '<select class="form-select wa-relay-select" id="waRelay' + i + '" data-idx="' + i + '"' + (mapped ? '' : ' disabled') + '>' +
              '<option value="both"' + (direction === 'both' ? ' selected' : '') + '>' + esc(t('wa_relay_both')) + '</option>' +
              '<option value="whatsapp_to_irc"' + (direction === 'whatsapp_to_irc' ? ' selected' : '') + '>' + esc(t('wa_relay_wa_irc')) + '</option>' +
              '<option value="irc_to_whatsapp"' + (direction === 'irc_to_whatsapp' ? ' selected' : '') + '>' + esc(t('wa_relay_irc_wa')) + '</option>' +
              '<option value="none"' + (direction === 'none' ? ' selected' : '') + '>' + esc(t('wa_relay_none')) + '</option>' +
            '</select><div class="text-muted small">' + esc(t('wa_relay_intro')) + '</div></div>' +
          '<div class="wa-group-puppet">' +
            '<div class="form-check form-switch m-0">' +
              '<input class="form-check-input wa-puppet-switch" type="checkbox" id="waPuppet' + i + '" data-idx="' + i + '"' +
                (puppetOn ? ' checked' : '') + (mapped ? '' : ' disabled') + '>' +
              '<label class="form-check-label" for="waPuppet' + i + '">' + esc(t('wa_puppet_enabled')) + '</label>' +
            '</div>' +
            '<span class="badge ' + (mapped && puppetOn ? 'bg-success' : 'bg-secondary') + '">' +
              esc(mapped ? (puppetOn ? t('wa_puppet_on') : t('wa_puppet_off')) : t('wa_puppet_map_first')) + '</span>' +
          '</div></div>';
      }).join('');
      list.querySelectorAll('.wa-save-btn').forEach(function (btn) {
        btn.onclick = function () { saveGroup(parseInt(btn.getAttribute('data-idx'), 10), btn); };
      });
      list.querySelectorAll('.wa-room-input').forEach(function (input, i) {
        input.addEventListener('keydown', function (ev) {
          if (ev.key === 'Enter') { ev.preventDefault(); saveGroup(i, null); }
        });
      });
      list.querySelectorAll('.wa-puppet-switch').forEach(function (sw) {
        sw.onchange = function () { savePuppet(parseInt(sw.getAttribute('data-idx'), 10), sw); };
      });
      list.querySelectorAll('.wa-relay-select').forEach(function (sel) {
        sel.onchange = function () { saveRelayDirection(parseInt(sel.getAttribute('data-idx'), 10), sel); };
      });
    }

    if (puppetsBox) {
      const autoOn = data.puppet_auto !== false;
      const autoHtml = '<div class="form-check form-switch mb-2">' +
        '<input class="form-check-input" type="checkbox" id="waPuppetAuto"' + (autoOn ? ' checked' : '') + '>' +
        '<label class="form-check-label" for="waPuppetAuto">' + esc(t('wa_puppet_auto')) + '</label>' +
        '<div class="text-muted small">' + esc(t('wa_puppet_auto_intro')) + '</div></div>';
      if (!puppets.length) {
        puppetsBox.innerHTML = autoHtml + '<div class="text-muted small">' + esc(t('wa_puppet_empty')) + '</div>';
      } else {
        puppetsBox.innerHTML = autoHtml + '<div class="table-responsive"><table class="table table-sm align-middle wa-puppet-table">' +
          '<thead><tr><th>' + esc(t('wa_puppet_nick')) + '</th><th>' + esc(t('wa_puppet_room')) + '</th>' +
          '<th>' + esc(t('wa_puppet_state')) + '</th><th>' + esc(t('wa_puppet_detail')) + '</th></tr></thead><tbody>' +
          puppets.map(function (pp) {
            const shown = (pp.actual_nick && pp.actual_nick !== pp.nick) ? pp.actual_nick : (pp.nick || '');
            const host = pp.host ? '<div class="text-muted small">' + esc(pp.host) + '</div>' : '';
            return '<tr><td class="wa-puppet-nick">' + esc(shown) + host + '</td><td>' + esc(pp.channel || '') +
              '</td><td>' + stateBadge(pp.state) + '</td><td class="text-muted small">' + esc(pp.detail || '') + '</td></tr>';
          }).join('') + '</tbody></table></div>';
      }
    }
    const autoSw = document.getElementById('waPuppetAuto');
    if (autoSw) autoSw.onchange = function () { savePuppetAuto(autoSw); };
  }

  async function savePuppetAuto(sw) {
    const enabled = !!sw.checked;
    sw.disabled = true;
    groupsMsg(esc(t('wa_saving', 'Mentés…')), 'alert-secondary');
    try {
      const res = await fetch('inc/ynmwhatsapp.php?action=puppet_auto_save', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf: csrf(), enabled: enabled }), cache: 'no-store'
      });
      const data = await res.json();
      if (!data || !data.success) throw new Error((data && data.error) || '');
      const back = await fetchGroups();
      renderGroups(back);
      const ok = back && back.success && (!!back.puppet_auto === enabled);
      groupsMsg(esc(ok ? t('wa_saved_verified') : t('wa_saved_readback_error')), ok ? 'alert-success' : 'alert-warning');
    } catch (e) {
      groupsMsg(esc(t('wa_save_error')) + ' ' + esc(t('wa_api_unavailable')), 'alert-danger');
      await loadGroups();
    }
  }

  async function saveRelayDirection(idx, sel) {
    const g = groupsData[idx];
    if (!g || !g.mapped) return;
    const direction = sel.value;
    sel.disabled = true;
    groupsMsg(esc(t('wa_saving', 'Mentés…')), 'alert-secondary');
    try {
      const res = await fetch('inc/ynmwhatsapp.php?action=relay_direction_save', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf: csrf(), jid: g.jid, direction: direction }), cache: 'no-store'
      });
      const data = await res.json();
      if (!data || !data.success) {
        groupsMsg(esc(t('wa_save_error')) + ' ' + esc((data && data.error) || ''), 'alert-danger');
        await loadGroups(); return;
      }
      const back = await fetchGroups();
      renderGroups(back);
      const found = back && back.success && Array.isArray(back.groups) && back.groups.some(function (x) {
        return x.jid === g.jid && x.relay_direction === direction;
      });
      groupsMsg(esc(found ? t('wa_saved_verified') : t('wa_saved_readback_error')),
        found ? 'alert-success' : 'alert-warning');
    } catch (e) {
      groupsMsg(esc(t('wa_save_error')) + ' ' + esc(t('wa_api_unavailable')), 'alert-danger');
      await loadGroups();
    }
  }

  async function fetchGroups() {
    const res = await fetch('inc/ynmwhatsapp.php?action=groups', { cache: 'no-store' });
    return res.json();
  }
  async function loadGroups() {
    if (!document.getElementById('waGroupsList')) return;
    try { renderGroups(await fetchGroups()); } catch (e) { renderGroups(null); }
  }
  function validChannel(v) { return v === '' || /^#[^\s,]{1,64}$/.test(v); }

  async function saveGroup(idx, btn) {
    const g = groupsData[idx];
    const input = document.getElementById('waRoom' + idx);
    if (!g || !input) return;
    const channel = input.value.trim();
    if (!validChannel(channel)) { groupsMsg(esc(t('wa_invalid_channel')), 'alert-danger'); input.focus(); return; }
    if (btn) { btn.disabled = true; btn.textContent = t('wa_saving', 'Mentés…'); }
    groupsMsg(esc(t('wa_saving', 'Mentés…')), 'alert-secondary');
    try {
      const res = await fetch('inc/ynmwhatsapp.php?action=group_save', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf: csrf(), jid: g.jid, channel: channel }), cache: 'no-store'
      });
      const data = await res.json();
      if (!data || !data.success) {
        groupsMsg(esc(t('wa_save_error')) + ' ' + esc((data && data.error) || ''), 'alert-danger');
        await loadGroups(); return;
      }
      try {
        const back = await fetchGroups();
        renderGroups(back);
        const found = back && back.success && Array.isArray(back.groups) && back.groups.some(function (x) {
          return x.jid === g.jid && String(x.channel || '').toLowerCase() === channel.toLowerCase() &&
            (channel === '' ? !x.mapped : !!x.mapped);
        });
        groupsMsg(esc(found ? t('wa_saved_verified') : t('wa_saved_readback_error')),
          found ? 'alert-success' : 'alert-warning');
      } catch (e) { groupsMsg(esc(t('wa_saved_readback_error')), 'alert-warning'); }
    } catch (e) {
      groupsMsg(esc(t('wa_save_error')) + ' ' + esc(t('wa_api_unavailable')), 'alert-danger');
      await loadGroups();
    }
  }

  async function savePuppet(idx, sw) {
    const g = groupsData[idx];
    if (!g || !g.channel) return;
    const channel = String(g.channel);
    const enabled = !!sw.checked;
    sw.disabled = true;
    groupsMsg(esc(t('wa_saving', 'Mentés…')), 'alert-secondary');
    try {
      const res = await fetch('inc/ynmwhatsapp.php?action=puppet_save', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf: csrf(), channel: channel, enabled: enabled }), cache: 'no-store'
      });
      const data = await res.json();
      if (!data || !data.success) {
        groupsMsg(esc(t('wa_save_error')) + ' ' + esc((data && data.error) || ''), 'alert-danger');
        await loadGroups(); return;
      }
      try {
        const back = await fetchGroups();
        renderGroups(back);
        const found = back && back.success && Array.isArray(back.groups) && back.groups.some(function (x) {
          return String(x.channel || '').toLowerCase() === channel.toLowerCase() && !!x.puppet_enabled === enabled;
        });
        groupsMsg(esc(found ? t('wa_saved_verified') : t('wa_saved_readback_error')),
          found ? 'alert-success' : 'alert-warning');
      } catch (e) { groupsMsg(esc(t('wa_saved_readback_error')), 'alert-warning'); }
    } catch (e) {
      groupsMsg(esc(t('wa_save_error')) + ' ' + esc(t('wa_api_unavailable')), 'alert-danger');
      await loadGroups();
    }
  }

  window.initYnmwhatsapp = function () {
    const pair = document.getElementById('waPairBtn');
    if (!pair) return;
    pair.onclick = () => act('pair');
    document.getElementById('waConnectBtn').onclick = () => act('connect');
    document.getElementById('waDisconnectBtn').onclick = () => {
      if (confirm(t('wa_disconnect_confirm'))) act('disconnect');
    };
    document.getElementById('waRefreshBtn').onclick = refresh;
    const yp = document.getElementById('waYnmPairBtn');
    if (yp) yp.onclick = () => act('pair_ynm');
    const yc = document.getElementById('waYnmConnectBtn');
    if (yc) yc.onclick = () => act('connect_ynm');
    const yd = document.getElementById('waYnmDisconnectBtn');
    if (yd) yd.onclick = () => { if (confirm(t('wa_disconnect_confirm'))) act('disconnect_ynm'); };
    const gr = document.getElementById('waGroupsRefreshBtn');
    if (gr) gr.onclick = loadGroups;
    // i18n script a HTML végén van; init-kor újraolvassuk
    try {
      const el = document.getElementById('waI18n');
      if (el) i18n = JSON.parse(el.textContent || '{}');
    } catch (e) {}
    refresh();
    loadGroups();
  };
})();
