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

// channels.js - Bot integrációval
window.YT=window.YT||function(k){return k;};window.YTF=window.YTF||function(k){return k;};

let channelsData = [];

function getGlobalRole() {
  return (localStorage.getItem('userRole') || 'user').toLowerCase();
}

function canEditChannelsGlobally() {
  const r = getGlobalRole();
  return r === 'owner' || r === 'admin';
}

window.initYnmchannels = function initYnmchannels() {
  console.log('initYnmchannels()');

  // biztosíték: csak akkor induljon, ha a page HTML bent van
  const tbody = document.getElementById('channelsTableBody');
  if (!tbody) {
    console.warn('channelsTableBody not found - page HTML not loaded?');
    return;
  }

  loadChannels();
  setupEventListeners();
};

function setupEventListeners() {
    const refreshBtn = document.getElementById('refreshChannelsBtn');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', loadChannels);
    }
    // Szoba pluginok (Edit): delegálás, egyszer kötve elemenként
    const tbody = document.getElementById('channelsTableBody');
    if (tbody && !tbody.dataset.chPluginsBound) {
        tbody.dataset.chPluginsBound = '1';
        tbody.addEventListener('click', function (e) {
            const btn = e.target.closest('.ynm-channel-edit-btn');
            if (btn) openChannelPlugins(btn.getAttribute('data-channel') || '', btn.getAttribute('data-channel-id') || '');
        });
    }
    const search = document.getElementById('channelPluginsSearch');
    if (search && !search.dataset.chPluginsBound) {
        search.dataset.chPluginsBound = '1';
        search.addEventListener('input', function () { renderChannelPlugins(); });
    }
    const hmSave = document.getElementById('channelHostmaskSave');
    if (hmSave && !hmSave.dataset.chPluginsBound) {
        hmSave.dataset.chPluginsBound = '1';
        hmSave.addEventListener('click', saveChannelHostmask);
    }
    const list = document.getElementById('channelPluginsList');
    if (list && !list.dataset.chPluginsBound) {
        list.dataset.chPluginsBound = '1';
        list.addEventListener('change', function (e) {
            const sel = e.target.closest('.ynm-ch-plugin-scope');
            if (sel) saveChannelPluginScope(sel);
        });
    }
}

async function loadChannels() {
    const tbody = document.getElementById('channelsTableBody');
    if (!tbody) return;
    tbody.innerHTML = '<tr><td colspan="7">' + YT('loading') + '</td></tr>';
    try {
        const result = await apiCall('channels_list', {}, 'GET');
        if (result.success) {
            channelsData = result.channels;
            renderChannels(channelsData);
            document.getElementById('activeChannelCount').textContent = result.stats.total || 0;
        } else {
            tbody.innerHTML = '<tr><td colspan="7" class="error">' + YT('chan_load_failed') + '</td></tr>';
        }
    } catch (error) {
        tbody.innerHTML = '<tr><td colspan="7" class="error">' + YT('chan_load_error') + '</td></tr>';
    }
}

// Hostmask a listában csak rövidítve: max 2 darab + darabszám jelvény.
// A teljes lista csak az Edit modalban látszik/szerkeszthető (Márkus,
// 2026-12-31) — így a táblázat nem tolódik ki jobbra, és a rövidített
// szöveg véletlen mentéssel sem írhatja felül a teljes listát.
function hostmaskSummaryHtml(value) {
    const masks = String(value || '').split(',').map(m => m.trim()).filter(Boolean);
    if (!masks.length) return '-';
    let html = masks.slice(0, 2).map(m =>
        '<span class="ynm-hostmask-chip">' + escapeAttrChannel(m) + '</span>').join('');
    if (masks.length > 2) {
        html += '<span class="ynm-hostmask-more">+' + (masks.length - 2) + '</span>';
    }
    return html;
}

function renderChannels(channels) {
	const canEdit = canEditChannelsGlobally();
	const disabledAttr = canEdit ? '' : 'disabled';
	const titleAttr = canEdit ? '' : YT('chan_only_owner_admin');
	const editableAttr = canEdit ? 'true' : 'false';
    const tbody = document.getElementById('channelsTableBody');
    if (!tbody) return;
    if (channels.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7">' + YT('chan_none') + '</td></tr>';
        return;
    }
    tbody.innerHTML = '';
    channels.forEach(channel => {
        const prot = channel.protected_kind || '';
        const protBadge = prot ? ' <span class="badge bg-info text-dark" title="' +
            escapeAttrChannel(YT('chan_protected_note')) + '">' +
            sanitizeInput(YT('chan_protected_' + prot)) + '</span>' : '';
        const row = document.createElement('tr');
        row.setAttribute('data-id', channel.id);
        row.innerHTML = `
            <td data-label="ID">${channel.id}</td>
            <td class="${prot ? '' : 'editable'}" data-label="${escapeAttrChannel(YT('c_name'))}"
                data-field="name"
                ${prot ? 'title="' + escapeAttrChannel(YT('chan_protected_note')) + '"' :
                  'contenteditable="true" onblur="updateChannelField(' + channel.id + ', \'name\', this)"'}>
                ${sanitizeInput(channel.name || '-')}${protBadge}
            </td>
            <td class="editable" data-label="${escapeAttrChannel(YT('level_owner'))}"
                data-field="owner"
                contenteditable="true"
                onblur="updateChannelField(${channel.id}, 'owner', this)">
                ${sanitizeInput(channel.owner || '-')}
            </td>
            <td class="ynm-hostmask-cell" data-label="${escapeAttrChannel(YT('chan_hostmask'))}">${hostmaskSummaryHtml(channel.owner_hostmask)}</td>
            <td data-label="${escapeAttrChannel(YT('chan_auto_modes'))}">
                <div class="auto-modes">
                    <label>
                        <input type="checkbox" ${channel.auto_op ? 'checked' : ''} 
                            onchange="updateAutoMode(${channel.id}, 'auto_op', this.checked)"> Op
                    </label>
                    <label>
                        <input type="checkbox" ${channel.auto_voice ? 'checked' : ''} 
                            onchange="updateAutoMode(${channel.id}, 'auto_voice', this.checked)"> Voice
                    </label>
                    <label>
                        <input type="checkbox" ${channel.auto_halfop ? 'checked' : ''} 
                            onchange="updateAutoMode(${channel.id}, 'auto_halfop', this.checked)"> HalfOp
                    </label>
                </div>
            </td>
            <td data-label="${escapeAttrChannel(YT('chan_created_at'))}">${formatDate(channel.created_at)}</td>
            <td class="ynm-channel-actions" data-label="${escapeAttrChannel(YT('chan_actions'))}">
                ${canEdit ? `<button type="button" class="btn-sm btn-info ynm-channel-edit-btn" data-channel="${escapeAttrChannel(channel.name || '')}" data-channel-id="${channel.id}">✏️ ${sanitizeInput(chPluginsI18n().edit)}</button>` : ''}
                ${prot ? '<span class="small text-muted" title="' + escapeAttrChannel(YT('chan_protected_note')) + '">🛡️</span>' :
                  '<button class="btn-sm btn-danger" onclick="deleteChannel(' + channel.id + ')">🗑️ ' + YT('c_delete_btn') + '</button>'}
            </td>
        `;
        tbody.appendChild(row);
    });
}

async function updateChannelField(channelId, field, element) {
    const value = (element.innerText || element.textContent).trim();
    if (!value && field !== 'owner') {
        showNotification(YT('chan_value_empty'), 'error');
        loadChannels();
        return;
    }
    try {
        const result = await apiCall('channels_update', {
            id: channelId,
            field: field,
            value: value
        });
        if (result.success) {
            showNotification(YT('chan_updated'), 'success');
            element.style.backgroundColor = '#d4edda';
            setTimeout(() => { element.style.backgroundColor = ''; }, 1000);
        } else {
            showNotification(result.error || YT('chan_update_failed'), 'error');
            loadChannels();
        }
    } catch (error) {
        showNotification(YT('chan_update_error'), 'error');
        loadChannels();
    }
}

async function updateAutoMode(channelId, field, value) {
  try {
    const result = await apiCall('channels_update', {
      id: channelId,
      field: field,
      value: value ? 1 : 0
    });

    if (result.success) {
      showNotification('✅ ' + YT('chan_auto_updated'), 'success');
      return;
    }

    // ha a backend visszaad success:false-ot (ritkább)
    showNotification('❌ ' + (result.error || YT('chan_update_failed')), 'error');
    loadChannels();

  } catch (error) {
    const msg = String(error.message || error);

    // ✅ 403: jogosultság hiba -> szép üzenet
    if (msg.includes('403')) {
      showNotification('⚠️ ' + YT('chan_only_owner_admin'), 'warning');
      loadChannels(); // visszaállítja a checkboxot a helyes állapotra
      return;
    }

    // egyéb hiba
    showNotification('❌ ' + YT('c_error') + ': ' + msg, 'error');
    loadChannels();
  }
}

async function deleteChannel(channelId) {
    if (!confirm(YT('chan_delete_confirm') + '\n\n⚠️ ' + YT('chan_delete_bot_leaves'))) return;
    
    try {
        const result = await apiCall('channels_delete', { id: channelId });
        if (result.success) {
            // 🤖 Bot visszajelzés megjelenítése
            let message = YT('chan_deleted');
            if (result.bot_action) {
                message += '\n🤖 ' + result.bot_action;
            }
            showNotification(message, 'success');
            loadChannels();
        } else {
            showNotification(result.error || YT('chan_delete_failed'), 'error');
        }
    } catch (error) {
        showNotification(YT('chan_delete_error'), 'error');
    }
}

// Add Channel Modal
// Add Channel Modal (null-safe)
const showAddChannelBtn = document.getElementById('showAddChannelBtn');
if (showAddChannelBtn) {
  showAddChannelBtn.onclick = function () {
    openModal('addChannelModal');
  };
}

const addChannelForm = document.getElementById('addChannelForm');
if (addChannelForm) {
  addChannelForm.onsubmit = async function (e) {
    e.preventDefault();

    const formData = {
      name: document.getElementById('newChannelName')?.value.trim(),
      owner: document.getElementById('newChannelOwner')?.value.trim(),
      owner_hostmask: document.getElementById('newChannelHostmask')?.value.trim(),
      auto_op: document.getElementById('newAutoOp')?.checked || false,
      auto_voice: document.getElementById('newAutoVoice')?.checked || false,
      auto_halfop: document.getElementById('newAutoHalfOp')?.checked || false,
    };

    if (!formData.name) {
      showNotification(YT('chan_name_required'), 'error');
      return;
    }

    try {
      const result = await apiCall('channels_add', formData);
      if (result.success) {
        let message = YT('chan_added');
        if (result.bot_action) {
          message += '\n🤖 ' + result.bot_action;
        }
        showNotification(message, 'success');
        closeModal('addChannelModal');
        addChannelForm.reset();
        loadChannels();
      } else {
        if (result.bot_success === false) {
          showNotification(YTF('chan_added_bot_failed', {error: result.bot_action}), 'warning');
          closeModal('addChannelModal');
          addChannelForm.reset();
          loadChannels();
        } else {
          showNotification(result.error || YT('chan_add_failed'), 'error');
        }
      }
    } catch (err) {
      showNotification(YT('c_error') + ': ' + err.message, 'error');
      console.error('Add channel error:', err);
    }
  };
}

// =====================
// SZOBÁNKÉNTI PLUGINAKTIVÁLÁS (Edit gomb -> modal)
// Bot API proxy: channel_plugins_list (GET) / channel_plugins_update (POST)
// =====================
let channelPluginsState = { channel: '', channelId: '', plugins: [] };

function chPluginsI18n() {
  const m = document.getElementById('channelPluginsModal');
  const d = (m && m.dataset) || {};
  return {
    edit: d.i18nEdit || YT('ch_plugins_edit'),
    title: d.i18nTitle || YT('ch_plugins_title'),
    loading: d.i18nLoading || YT('ch_plugins_loading'),
    saved: d.i18nSaved || YT('ch_plugins_saved'),
    saveError: d.i18nSaveError || YT('ch_plugins_save_error'),
    loadError: d.i18nLoadError || YT('ch_plugins_load_error'),
    on: d.i18nOn || YT('plugins_on'),
    off: d.i18nOff || YT('plugins_off'),
    globalOff: d.i18nGlobalOff || YT('ch_plugins_global_off'),
    globalOffHint: d.i18nGlobalOffHint || YT('ch_plugins_global_off_hint'),
    protectedLabel: d.i18nProtected || YT('ch_plugins_protected'),
    noResults: d.i18nNoResults || YT('ch_plugins_no_results'),
    empty: d.i18nEmpty || YT('ch_plugins_empty')
  };
}

function escapeAttrChannel(value) {
  return String(value).replace(/&/g, '&amp;').replace(/"/g, '&quot;')
    .replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

function chPluginsMsg(html, cls) {
  const msg = document.getElementById('channelPluginsMsg');
  if (msg) msg.innerHTML = html ? '<div class="alert alert-' + cls + ' py-2">' + html + '</div>' : '';
}

async function saveChannelHostmask() {
  const input = document.getElementById('channelHostmaskInput');
  const msg = document.getElementById('channelHostmaskMsg');
  const id = channelPluginsState.channelId;
  if (!input || !id) return;
  const value = input.value.trim();
  try {
    const result = await apiCall('channels_update',
      { id: id, field: 'owner_hostmask', value: value });
    if (!result || !result.success) {
      throw new Error((result && result.error) || YT('chan_update_failed'));
    }
    const row = (channelsData || []).find(c => String(c.id) === String(id));
    if (row) row.owner_hostmask = value;
    renderChannels(channelsData);
    if (msg) msg.textContent = '✅ ' + YT('chan_updated');
    showNotification('✅ ' + YT('chan_updated'), 'success');
  } catch (e) {
    if (msg) msg.textContent = '⛔ ' + YT('chan_update_failed') + ': ' + String(e.message || e);
    showNotification('⛔ ' + YT('chan_update_failed'), 'error');
  }
}

async function fetchChannelPlugins(channel) {
  const result = await apiCall('channel_plugins_list', { channel: channel }, 'GET');
  if (!result || !result.success) {
    throw new Error((result && result.error) || chPluginsI18n().loadError);
  }
  channelPluginsState = {
    channel: result.channel || channel,
    channelId: channelPluginsState.channelId || '',
    plugins: Array.isArray(result.plugins) ? result.plugins : []
  };
  return channelPluginsState;
}

async function openChannelPlugins(channel, channelId) {
  if (!channel) return;
  // Teljes hostmask lista csak itt, az Edit modalban (Márkus).
  const chRow = (channelsData || []).find(c =>
    String(c.id) === String(channelId || '') || c.name === channel) || {};
  channelPluginsState.channelId = chRow.id || channelId || '';
  const hmInput = document.getElementById('channelHostmaskInput');
  if (hmInput) hmInput.value = chRow.owner_hostmask || '';
  const hmMsg = document.getElementById('channelHostmaskMsg');
  if (hmMsg) hmMsg.textContent = '';
  const t = chPluginsI18n();
  const title = document.getElementById('channelPluginsTitle');
  if (title) title.textContent = '🔌 ' + t.title + ' — ' + channel;
  const search = document.getElementById('channelPluginsSearch');
  if (search) search.value = '';
  const list = document.getElementById('channelPluginsList');
  if (list) list.innerHTML = '<div class="text-muted py-3">' + sanitizeInput(t.loading) + '</div>';
  chPluginsMsg('', 'info');
  openModal('channelPluginsModal');
  try {
    await fetchChannelPlugins(channel);
    renderChannelPlugins();
    loadTamaConfig(channel);
  } catch (e) {
    if (list) list.innerHTML = '';
    chPluginsMsg('⛔ ' + sanitizeInput(t.loadError) + ' ' + sanitizeInput(String(e.message || e)), 'danger');
  }
}

function renderChannelPlugins() {
  const list = document.getElementById('channelPluginsList');
  if (!list) return;
  const t = chPluginsI18n();
  const q = (document.getElementById('channelPluginsSearch')?.value || '').trim().toLowerCase();
  const all = channelPluginsState.plugins || [];
  const metaOf = p => (window.YNM_PLUGIN_META || {})[String(p.name || '').toLowerCase()] || {};
  const shown = q ? all.filter(p => {
    const m = metaOf(p);
    const hay = (String(p.name || '') + ' ' + (m.desc || '') + ' ' +
      (m.commands || []).map(c => '!' + c).join(' ')).toLowerCase();
    return hay.includes(q);
  }) : all;
  list.innerHTML = '<div class="small text-muted mb-2">' + sanitizeInput(YT('ch_scope_hint')) + '</div>';
  if (!all.length) {
    list.innerHTML = '<div class="alert alert-warning">' + sanitizeInput(t.empty) + '</div>';
    return;
  }
  if (!shown.length) {
    list.innerHTML = '<div class="text-muted py-2">' + sanitizeInput(t.noResults) + '</div>';
    return;
  }
  shown.forEach(function (p) {
    const globalOn = p.global_enabled !== false;
    const enabled = !!p.enabled;
    const effectiveOn = enabled && globalOn;
    const card = document.createElement('div');
    card.className = 'ynm-ch-plugin-card ' + (effectiveOn ? 'ynm-ch-plugin-on' : 'ynm-ch-plugin-off')
      + (globalOn ? '' : ' ynm-ch-plugin-global-off');

    const left = document.createElement('span');
    left.className = 'ynm-ch-plugin-main';
    // Elsődlegesen a parancsok chip formában (!seen, !xp), alatta rövid
    // leírás, a belső név csak kicsiben (Márkus, 2026-12-30).
    const meta = metaOf(p);
    const chips = document.createElement('div');
    chips.className = 'ynm-cmd-chips';
    if (meta.commands && meta.commands.length) {
      meta.commands.forEach(function (c) {
        const chip = document.createElement('span');
        chip.className = 'ynm-cmd-chip';
        chip.textContent = '!' + c;
        chips.appendChild(chip);
      });
    } else {
      const nc = document.createElement('span');
      nc.className = 'text-muted small';
      nc.textContent = window.YNM_PLUGIN_NO_COMMANDS || YT('plugins_no_commands');
      chips.appendChild(nc);
    }
    if (p.protected) {
      const prot = document.createElement('small');
      prot.className = 'text-muted';
      prot.textContent = ' 🔒 (' + t.protectedLabel + ')';
      chips.appendChild(prot);
    }
    left.appendChild(chips);
    if (meta.desc) {
      const desc = document.createElement('div');
      desc.className = 'ynm-plugin-desc';
      desc.textContent = meta.desc;
      left.appendChild(desc);
    }
    const nameEl = document.createElement('div');
    nameEl.className = 'ynm-plugin-internal';
    nameEl.textContent = p.name || '';
    left.appendChild(nameEl);
    const badge = document.createElement('span');
    badge.className = 'badge ' + (effectiveOn ? 'bg-success' : 'bg-danger');
    badge.textContent = !globalOn ? ('🔴 ' + t.globalOff)
      : (enabled ? ('🟢 ' + t.on) : ('🔴 ' + t.off));
    left.appendChild(badge);
    if (!globalOn) {
      const hint = document.createElement('div');
      hint.className = 'small text-muted mt-1';
      hint.textContent = t.globalOffHint;
      left.appendChild(hint);
    }
    card.appendChild(left);

    // Szerver + szoba scope: BE/KI/örökölt és minimum jog
    // (Márkus, 2026-12-31). Szoba erősebb a szervernél.
    const wrap = document.createElement('div');
    wrap.className = 'ynm-ch-plugin-scopes';
    const mkSelect = function (scope, field, value, options, label) {
      const box = document.createElement('label');
      box.className = 'small d-flex flex-column gap-1';
      const cap = document.createElement('span');
      cap.className = 'text-muted';
      cap.textContent = label;
      box.appendChild(cap);
      const sel = document.createElement('select');
      sel.className = 'form-select form-select-sm ynm-ch-plugin-scope';
      sel.setAttribute('data-plugin', p.name || '');
      sel.setAttribute('data-scope', scope);
      sel.setAttribute('data-field', field);
      options.forEach(function (o) {
        const opt = document.createElement('option');
        opt.value = o[0];
        opt.textContent = o[1];
        if (String(value === null || value === undefined ? '' : value) === o[0]) opt.selected = true;
        sel.appendChild(opt);
      });
      if (!globalOn) { sel.disabled = true; sel.title = t.globalOffHint; }
      box.appendChild(sel);
      return box;
    };
    const actOpts = [['', YT('ch_scope_inherit')], ['1', '🟢 ' + t.on], ['0', '🔴 ' + t.off]];
    const minOpts = [['', YT('ch_scope_inherit')], ['0', 'User'], ['1', 'VIP'], ['2', 'Mod'], ['3', 'Admin'], ['4', 'Owner']];
    const boolVal = v => v === null || v === undefined ? '' : (v ? '1' : '0');
    wrap.appendChild(mkSelect('server', 'enabled', boolVal(p.server_active), actOpts, YT('ch_scope_server')));
    wrap.appendChild(mkSelect('server', 'min_level', p.server_min, minOpts, YT('ch_scope_min')));
    wrap.appendChild(mkSelect('room', 'enabled', boolVal(p.room_active), actOpts, YT('ch_scope_room')));
    wrap.appendChild(mkSelect('room', 'min_level', p.room_min, minOpts, YT('ch_scope_min')));
    card.appendChild(wrap);
    list.appendChild(card);
  });
}

async function saveChannelPluginScope(sel) {
  const t = chPluginsI18n();
  const channel = channelPluginsState.channel;
  const name = sel.getAttribute('data-plugin') || '';
  const scope = sel.getAttribute('data-scope') || 'room';
  const field = sel.getAttribute('data-field') || 'enabled';
  const raw = sel.value;
  const payload = { channel: channel, name: name, scope: scope, server: 'main' };
  payload[field] = raw === '' ? null : (field === 'enabled' ? raw === '1' : parseInt(raw, 10));
  sel.disabled = true;
  chPluginsMsg('⏳ ' + sanitizeInput(name) + '…', 'info');
  try {
    const result = await apiCall('channel_plugins_update', payload, 'POST');
    if (!result || !result.success) {
      throw new Error((result && result.error) || t.saveError);
    }
    // Mentésenként visszaolvasás: a lista a bot valós állapotát mutassa.
    await fetchChannelPlugins(channel);
    renderChannelPlugins();
    const okText = '✅ ' + t.saved + ': ' + name + ' (' + scope + ')';
    chPluginsMsg(sanitizeInput(okText), 'success');
    showNotification(okText, 'success');
  } catch (e) {
    try { await fetchChannelPlugins(channel); renderChannelPlugins(); }
    catch (e2) { sel.disabled = false; }
    const errText = '⛔ ' + t.saveError + ': ' + name + ' — ' + String(e.message || e);
    chPluginsMsg(sanitizeInput(errText), 'danger');
    showNotification(errText, 'error');
  }
}

async function loadTamaConfig(channel){
  try{const r=await apiCall('tamagotchi_config_get',{channel:channel},'GET');
    if(r&&r.success){document.getElementById('tamaName').value=r.name||'';document.getElementById('tamaSpecies').value=r.species||'robot';}
  }catch(e){}
}
document.addEventListener('click',async function(e){
  if(e.target.id!=='tamaSave')return;
  const channel=channelPluginsState.channel;
  const r=await apiCall('tamagotchi_config_update',{channel:channel,name:document.getElementById('tamaName').value,species:document.getElementById('tamaSpecies').value,action:''},'POST');
  document.getElementById('tamaMsg').textContent=(r&&r.success)?('✅ Saved: '+r.name+' / '+r.species):'⛔ Save failed';
});

document.addEventListener('click',async function(e){
  const act=e.target.id==='tamaReset'?'reset':(e.target.id==='tamaDelete'?'delete':'');
  if(!act||!confirm(act==='delete'?'Delete Tamagotchi?':'Start a new Tamagotchi?'))return;
  const r=await apiCall('tamagotchi_config_update',{channel:channelPluginsState.channel,name:'',species:'robot',action:act},'POST');
  document.getElementById('tamaMsg').textContent=(r&&r.success)?'✅ '+act+' done':'⛔ Only creator admin or owner (new after 1 real year)';
});
