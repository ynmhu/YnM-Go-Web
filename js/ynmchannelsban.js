// js/ynmchannelsban.js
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
        return isNaN(d) ? String(value) : d.toLocaleString('hu-HU');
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
    };
    window.initYnmChannelsBan = window.initYnmchannelsban;

    async function loadChannelBans() {
        const container = document.getElementById('channelsBanContainer');
        if (!container) return;

        container.innerHTML = '<div class="loading-state">Loading bans...</div>';

        try {
            const result = await apiCall('channels_bans', {}, 'GET');
            if (result.success) {
                bansData = result.bans || [];
                canEditBans = (typeof result.can_edit === 'boolean') ? result.can_edit : canEditGlobally();
                renderBanCards(bansData);
            } else {
                container.innerHTML = '<div class="loading-state error">Failed to load bans: ' + esc(result.error || '') + '</div>';
            }
        } catch (error) {
            container.innerHTML = '<div class="loading-state error">Error loading bans</div>';
            console.error('Error loading bans:', error);
        }
    }

    function renderBanCards(bans) {
        const container = document.getElementById('channelsBanContainer');
        if (!container) return;

        if (!bans || bans.length === 0) {
            container.innerHTML = '<div class="loading-state">✅ No active channel bans</div>';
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
            '<div class="channel-info"><span>🚫 ' + bans.length + ' ban' + (bans.length > 1 ? 's' : '') + '</span></div>';
        card.appendChild(header);

        if (!canEditBans) {
            const msg = document.createElement('div');
            msg.className = 'no-permission-message';
            msg.textContent = '⚠️ Only Mod/Admin/Owner can remove channel bans';
            card.appendChild(msg);
        }

        const list = document.createElement('div');
        list.className = 'ban-list';

        bans.forEach(function(ban) {
            const row = document.createElement('div');
            row.className = 'ban-row';

            const expires = ban.expires_at ? fmtDate(ban.expires_at) : 'never';
            const details = document.createElement('div');
            details.className = 'ban-details';
            details.innerHTML =
                '<div class="ban-mask">' + esc(ban.mask) + '</div>' +
                '<div class="ban-meta">' +
                    '<span>👤 ' + esc(ban.set_by || 'Unknown') + '</span>' +
                    '<span>🕐 ' + esc(fmtDate(ban.created_at)) + '</span>' +
                    '<span>⏳ Expires: ' + esc(expires) + '</span>' +
                '</div>' +
                (ban.reason ? '<div class="ban-reason">💬 ' + esc(ban.reason) + '</div>' : '');
            row.appendChild(details);

            if (canEditBans) {
                const btn = document.createElement('button');
                btn.className = 'unban-btn';
                btn.textContent = '✅ Unban';
                btn.addEventListener('click', function() { removeBan(ban, btn); });
                row.appendChild(btn);
            }

            list.appendChild(row);
        });

        card.appendChild(list);
        return card;
    }

    async function removeBan(ban, btn) {
        if (!confirm('Remove ban ' + ban.mask + ' from ' + ban.channel + '?')) return;

        btn.disabled = true;
        try {
            const result = await apiCall('channels_ban_remove', {
                channel: ban.channel,
                mask: ban.mask
            }, 'POST');

            if (result.success) {
                notify('✅ Ban removed: ' + ban.mask + ' (' + ban.channel + ')', 'success');
                bansData = bansData.filter(function(b) {
                    return !(b.channel === ban.channel && b.mask === ban.mask);
                });
                renderBanCards(bansData);
            } else {
                notify('❌ ' + (result.error || 'Failed to remove ban'), 'error');
                btn.disabled = false;
            }
        } catch (error) {
            const msg = String((error && error.message) || error);
            if (msg.includes('403') || msg.includes('Only Mod')) {
                notify('⚠️ Only Mod/Admin/Owner can remove channel bans', 'warning');
            } else {
                notify('❌ Error: ' + msg, 'error');
            }
            btn.disabled = false;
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
