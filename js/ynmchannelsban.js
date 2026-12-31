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

// js/ynmchannelsban.js
window.YT=window.YT||function(k){return k;};window.YTF=window.YTF||function(k){return k;};
(function() {
    let bansData = [];
    let canEditBans = false;
    let initialized = false;

    function esc(value) {
        if (typeof sanitizeInput === 'function') return sanitizeInput(value == null ? '' : String(value));
        const div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    }

    function fmtDate(value) {
        if (!value) return '—';
        if (typeof formatDate === 'function') return formatDate(value);
        const d = new Date(value);
        return isNaN(d) ? String(value) : d.toLocaleString(({hu:'hu-HU',ro:'ro-RO',en:'en-GB',ru:'ru-RU'}[document.documentElement.lang]||'en-GB'));
    }

    function notify(message, type) {
        if (typeof showNotification === 'function') showNotification(message, type || 'info');
        else console.log(message);
    }

    function getGlobalRole() {
        return (localStorage.getItem('userRole') || 'user').toLowerCase();
    }

    function canEditGlobally() {
        const r = getGlobalRole();
        return r === 'owner' || r === 'admin' || r === 'mod';
    }

    // Loader init név: init + Page (ynmchannelsban -> initYnmchannelsban)
    window.initYnmchannelsban = function initYnmchannelsban() {
        const container = document.getElementById('channelsBanContainer');
        if (!container) {
            console.warn('channelsBanContainer not found');
            return;
        }
        if (!initialized) {
            initialized = true;
            const refreshBtn = document.getElementById('refreshBansBtn');
            if (refreshBtn) refreshBtn.addEventListener('click', loadChannelBans);
        }
        loadChannelBans();
        initProtection();
    };
    window.initYnmChannelsBan = window.initYnmchannelsban;

    async function loadChannelBans() {
        const container = document.getElementById('channelsBanContainer');
        if (!container) return;

        container.innerHTML = '<div class="loading-state">' + YT('ban_loading') + '</div>';

        try {
            const result = await apiCall('channels_bans', {}, 'GET');
            if (result.success) {
                bansData = result.bans || [];
                canEditBans = (typeof result.can_edit === 'boolean') ? result.can_edit : canEditGlobally();
                renderBanCards(bansData);
            } else {
                container.innerHTML = '<div class="loading-state error">' + YT('ban_load_failed') + ': ' + esc(result.error || '') + '</div>';
            }
        } catch (error) {
            container.innerHTML = '<div class="loading-state error">' + YT('ban_load_error') + '</div>';
            console.error('Error loading bans:', error);
        }
    }

    function renderBanCards(bans) {
        const container = document.getElementById('channelsBanContainer');
        if (!container) return;

        if (!bans || bans.length === 0) {
            container.innerHTML = '<div class="loading-state">✅ ' + YT('ban_none') + '</div>';
            return;
        }

        // Csoportosítás csatornánként
        const byChannel = {};
        bans.forEach(function(ban) {
            const ch = ban.channel || '?';
            if (!byChannel[ch]) byChannel[ch] = [];
            byChannel[ch].push(ban);
        });

        container.innerHTML = '';

        Object.keys(byChannel).sort().forEach(function(channel) {
            container.appendChild(createChannelBanCard(channel, byChannel[channel]));
        });
    }

    function createChannelBanCard(channel, bans) {
        const card = document.createElement('div');
        card.className = 'channel-ban-card';

        const header = document.createElement('div');
        header.className = 'channel-header';
        header.innerHTML =
            '<div class="channel-name">' + esc(channel) + '</div>' +
            '<div class="channel-info"><span>🚫 ' + esc(YTF(bans.length > 1 ? 'ban_count_many' : 'ban_count_one', {count: bans.length})) + '</span></div>';
        card.appendChild(header);

        if (!canEditBans) {
            const msg = document.createElement('div');
            msg.className = 'no-permission-message';
            msg.textContent = '⚠️ ' + YT('ban_only_mod');
            card.appendChild(msg);
        }

        const list = document.createElement('div');
        list.className = 'ban-list';

        bans.forEach(function(ban) {
            const row = document.createElement('div');
            row.className = 'ban-row';

            const expires = ban.expires_at ? fmtDate(ban.expires_at) : YT('ban_never');
            const details = document.createElement('div');
            details.className = 'ban-details';
            details.innerHTML =
                '<div class="ban-mask">' + esc(ban.mask) + '</div>' +
                '<div class="ban-meta">' +
                    '<span>👤 ' + esc(ban.set_by || YT('ban_unknown')) + '</span>' +
                    '<span>🕐 ' + esc(fmtDate(ban.created_at)) + '</span>' +
                    '<span>⏳ ' + YT('ban_expires') + ' ' + esc(expires) + '</span>' +
                '</div>' +
                (ban.reason ? '<div class="ban-reason">💬 ' + esc(ban.reason) + '</div>' : '');
            row.appendChild(details);

            if (canEditBans) {
                const btn = document.createElement('button');
                btn.className = 'unban-btn';
                btn.textContent = '✅ ' + YT('ban_unban');
                btn.addEventListener('click', function() { removeBan(ban, btn); });
                row.appendChild(btn);
            }

            list.appendChild(row);
        });

        card.appendChild(list);
        return card;
    }

    async function removeBan(ban, btn) {
        if (!confirm(YTF('ban_remove_confirm', {mask: ban.mask, channel: ban.channel}))) return;

        btn.disabled = true;
        try {
            const result = await apiCall('channels_ban_remove', {
                channel: ban.channel,
                mask: ban.mask
            }, 'POST');

            if (result.success) {
                notify('✅ ' + YTF('ban_removed', {mask: ban.mask, channel: ban.channel}), 'success');
                bansData = bansData.filter(function(b) {
                    return !(b.channel === ban.channel && b.mask === ban.mask);
                });
                renderBanCards(bansData);
            } else {
                notify('❌ ' + (result.error || YT('ban_remove_failed')), 'error');
                btn.disabled = false;
            }
        } catch (error) {
            const msg = String((error && error.message) || error);
            if (msg.includes('403')) {
                notify('⚠️ ' + YT('ban_only_mod'), 'warning');
            } else {
                notify('❌ ' + YT('c_error') + ': ' + msg, 'error');
            }
            btn.disabled = false;
        }
    }

    // ---- Channel protections (moderation) ----
    let protInitialized = false;
    const protBoolFields = ['flood_enabled','repeat_enabled','joinflood_enabled','nickflood_enabled','badword_enabled','antipub_enabled','caps_enabled','clone_enabled','badnick_enabled'];
    const protNumFields = ['flood_count','flood_seconds','repeat_count','joinflood_count','joinflood_seconds','nickflood_count','caps_percent','clone_count','ban_minutes'];
    const protTextFields = ['badwords','badnick_patterns','badhost_patterns'];

    function initProtection() {
        const loadBtn = document.getElementById('protLoadBtn');
        if (!loadBtn) return;
        if (!protInitialized) {
            protInitialized = true;
            loadBtn.addEventListener('click', loadProtection);
            const saveBtn = document.getElementById('protSaveBtn');
            if (saveBtn) saveBtn.addEventListener('click', saveProtection);
        }
        loadProtection();
    }

    async function loadProtection() {
        const chEl = document.getElementById('protChannel');
        if (!chEl) return;
        const channel = chEl.value.trim() || '#YnM';
        try {
            const result = await apiCall('protection_get', {channel: channel}, 'GET');
            if (!result.success) { notify('❌ ' + (result.error || YT('c_error')), 'error'); return; }
            const s = result.settings || {};
            protBoolFields.forEach(function(f){ const el=document.getElementById('prot_'+f); if(el) el.checked=!!s[f]; });
            protNumFields.forEach(function(f){ const el=document.getElementById('prot_'+f); if(el) el.value=s[f]||''; });
            protTextFields.forEach(function(f){ const el=document.getElementById('prot_'+f); if(el) el.value=s[f]||''; });
            const listsEl = document.getElementById('protLists');
            if (listsEl) {
                let html = '';
                ['exempt','invite','gag'].forEach(function(lt){
                    const items = (result.lists && result.lists[lt]) || [];
                    html += '<div><strong>' + lt + '</strong>: ' +
                        (items.length ? items.map(function(e){ return esc(e.mask); }).join(', ') : '—') + '</div>';
                });
                listsEl.innerHTML = html;
            }
            const saveBtn = document.getElementById('protSaveBtn');
            if (saveBtn) saveBtn.disabled = !result.can_edit;
        } catch (error) {
            console.error('Error loading protection:', error);
        }
    }

    async function saveProtection() {
        const chEl = document.getElementById('protChannel');
        const payload = {channel: (chEl && chEl.value.trim()) || '#YnM'};
        protBoolFields.forEach(function(f){ const el=document.getElementById('prot_'+f); payload[f]=!!(el&&el.checked); });
        protNumFields.forEach(function(f){ const el=document.getElementById('prot_'+f); payload[f]=parseInt(el&&el.value,10)||0; });
        protTextFields.forEach(function(f){ const el=document.getElementById('prot_'+f); payload[f]=(el&&el.value)||''; });
        try {
            const result = await apiCall('protection_save', payload, 'POST');
            if (result.success) {
                notify('✅ ' + YT('prot_saved'), 'success');
                loadProtection();
            } else {
                notify('❌ ' + (result.error || YT('prot_save_failed')), 'error');
            }
        } catch (error) {
            notify('❌ ' + YT('prot_save_failed'), 'error');
            console.error('Error saving protection:', error);
        }
    }

    // AUTO-INIT (mint a mode oldalon)
    function tryInit() {
        if (document.getElementById('channelsBanContainer')) {
            window.initYnmchannelsban();
            return true;
        }
        return false;
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', tryInit);
    } else {
        setTimeout(tryInit, 100);
    }
})();
