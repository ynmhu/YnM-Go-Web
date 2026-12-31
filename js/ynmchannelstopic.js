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

// js/ynmchannelstopic.js
window.YT=window.YT||function(k){return k;};window.YTF=window.YTF||function(k){return k;};
// A változót egy IIFE-be csomagoljuk, hogy ne legyen globális
(function() {
    let topicsData = [];

    function getGlobalRole() {
        return (localStorage.getItem('userRole') || 'user').toLowerCase();
    }

    function canEditTopicsGlobally() {
        const r = getGlobalRole();
        return r === 'owner' || r === 'admin' || r === 'mod' || r === 'vip';
    }

    window.initYnmChannelsTopic = function initYnmChannelsTopic() {
        console.log('initYnmChannelsTopic()');

        const tbody = document.getElementById('channelsTopicTableBody');
        if (!tbody) {
            console.warn('channelsTopicTableBody not found - page HTML not loaded?');
            return;
        }

        loadChannelTopics();
        setupEventListeners();
    };

	function setupEventListeners() {
	  const refreshBtn = document.getElementById('refreshTopicsBtn');
	  if (refreshBtn) refreshBtn.addEventListener('click', loadChannelTopics);

	  // Event delegation: edit gomb a táblában
	  const tableBody = document.getElementById('channelsTopicTableBody');
	  if (tableBody) {
		tableBody.addEventListener('click', (e) => {
		  const btn = e.target.closest('.js-edit-topic');
		  if (!btn) return;

		  if (!canEditTopicsGlobally()) {
			showNotification('⚠️ ' + YT('topic_only_vip'), 'warning');
			return;
		  }

		  const id = parseInt(btn.dataset.id, 10);
		  openEditModal(id);
		});
	  }

	  const editForm = document.getElementById('editTopicForm');
	  if (editForm) {
		editForm.addEventListener('submit', onEditTopicSubmit);
	  }

	  const clearInlineBtn = document.getElementById('clearTopicInlineBtn');
	  if (clearInlineBtn) {
		clearInlineBtn.addEventListener('click', async () => {
		  const id = parseInt(document.getElementById('editTopicChannelId').value, 10);
		  if (!id) return;

		  if (!confirm(YT('topic_delete_confirm'))) return;

		  await saveTopic(id, '');
		  closeModal('editTopicModal');
		});
	  }
	}

    async function loadChannelTopics() {
        const tbody = document.getElementById('channelsTopicTableBody');
        if (!tbody) return;
        tbody.innerHTML = '<tr><td colspan="6">' + YT('loading') + '</td></tr>';
        
        try {
            const result = await apiCall('channels_topic', {}, 'GET');
            if (result.success) {
                topicsData = result.topics || [];
                renderChannelTopics(topicsData);
                
                const totalCount = topicsData.length;
                const withTopicCount = topicsData.filter(t => t.current_topic && t.current_topic.trim() !== '').length;
                
                const countElement = document.getElementById('channelsWithTopicCount');
                if (countElement) {
                    countElement.textContent = `${withTopicCount} / ${totalCount}`;
                }
            } else {
                tbody.innerHTML = '<tr><td colspan="6" class="error">' + YT('topic_load_failed') + '</td></tr>';
            }
        } catch (error) {
            tbody.innerHTML = '<tr><td colspan="6" class="error">' + YT('topic_load_error') + '</td></tr>';
            console.error('Error loading topics:', error);
        }
    }

    function renderChannelTopics(topics) {
	  const canEdit = canEditTopicsGlobally();
	  const tbody = document.getElementById('channelsTopicTableBody');
	  if (!tbody) return;

	  if (!topics || topics.length === 0) {
		tbody.innerHTML = '<tr><td colspan="6">' + YT('topic_none') + '</td></tr>';
		return;
	  }

	  tbody.innerHTML = '';
	  topics.forEach(topic => {
		const row = document.createElement('tr');
		row.dataset.id = topic.id;

		const topicSetBy = topic.topic_set_by || '-';
		const topicSetAt = topic.topic_set_at ? formatDate(topic.topic_set_at) : '-';

		const safeName = sanitizeInput(topic.name);
		const safeTopic = sanitizeInput(topic.current_topic || '');

		row.innerHTML = `
		  <td>${topic.id}</td>
		  <td><strong>${safeName}</strong></td>
		  <td class="topic-cell">${safeTopic || '<span class="muted">—</span>'}</td>
		  <td>${sanitizeInput(topicSetBy)}</td>
		  <td>${topicSetAt}</td>
		  <td>
			${
			  canEdit
				? `<button class="btn btn-secondary btn-sm js-edit-topic"
						   data-id="${topic.id}">✏️ ${YT('c_edit')}</button>`
				: `<span class="muted" title="${YT('topic_only_vip')}">${YT('c_no_permission')}</span>`
			}
		  </td>
		`;
		tbody.appendChild(row);
	  });
	}

    // Fontos: a függvényt hozzáadjuk a window objektumhoz
    window.updateChannelTopic = async function(channelId, element) {
        const value = (element.innerText || element.textContent).trim();
        
        try {
            const result = await apiCall('channels_topic_update', {
                id: channelId,
                topic: value
            }, 'POST');
            
            if (result.success) {
                let message = '✅ ' + YT('topic_updated');
                if (result.bot_action && result.bot_action.message) {
                    message += '\n🤖 ' + result.bot_action.message;
                }
                showNotification(message, 'success');
                
                element.style.backgroundColor = '#d4edda';
                setTimeout(() => { 
                    element.style.backgroundColor = ''; 
                    loadChannelTopics();
                }, 1000);
            } else {
                showNotification('❌ ' + (result.error || YT('topic_update_failed')), 'error');
                loadChannelTopics();
            }
        } catch (error) {
            const msg = String(error.message || error);
            
            if (msg.includes('403')) {
                showNotification('⚠️ ' + YT('topic_only_vip'), 'warning');
            } else {
                showNotification('❌ ' + YT('c_error') + ': ' + msg, 'error');
            }
            loadChannelTopics();
        }
    };
function openEditModal(channelId) {
  const item = topicsData.find(t => Number(t.id) === Number(channelId));
  if (!item) {
    showNotification(YT('topic_channel_not_found'), 'error');
    return;
  }

  document.getElementById('editTopicChannelId').value = item.id;
  document.getElementById('editTopicChannelName').textContent = item.name;
  document.getElementById('editTopicTextarea').value = item.current_topic || '';

  openModal('editTopicModal');
}

async function onEditTopicSubmit(e) {
  e.preventDefault();

  const id = parseInt(document.getElementById('editTopicChannelId').value, 10);
  const topic = (document.getElementById('editTopicTextarea').value || '').trim();

  if (!id) return;

  await saveTopic(id, topic);
  closeModal('editTopicModal');
}

async function saveTopic(channelId, topicValue) {
  try {
    const result = await apiCall('channels_topic_update', {
      id: channelId,
      topic: topicValue
    }, 'POST');

    if (result.success) {
      let message = '✅ ' + YT(topicValue ? 'topic_updated' : 'topic_cleared');
      if (result.bot_action?.message) message += '\n🤖 ' + result.bot_action.message;

      showNotification(message, 'success');
      await loadChannelTopics();
    } else {
      showNotification('❌ ' + (result.error || YT('topic_update_failed')), 'error');
    }
  } catch (error) {
    const msg = String(error.message || error);
    if (msg.includes('403')) {
      showNotification('⚠️ ' + YT('topic_only_vip'), 'warning');
    } else {
      showNotification('❌ ' + YT('c_error') + ': ' + msg, 'error');
    }
  }
}
    // Clear Topic Modal
    const showClearTopicBtn = document.getElementById('showClearTopicBtn');
    if (showClearTopicBtn) {
        showClearTopicBtn.onclick = function () {
            openModal('clearTopicModal');
            populateChannelSelect();
        };
    }

    function populateChannelSelect() {
        const select = document.getElementById('clearTopicChannelSelect');
        if (!select) return;
        
        select.innerHTML = '<option value=""></option>';
        select.firstChild.textContent = YT('topic_select_option');
        
        topicsData.forEach(topic => {
            if (topic.current_topic && topic.current_topic.trim() !== '') {
                const option = document.createElement('option');
                option.value = topic.id;
                const topicPreview = topic.current_topic.substring(0, 50);
                option.textContent = `${topic.name} - ${topicPreview}${topic.current_topic.length > 50 ? '...' : ''}`;
                select.appendChild(option);
            }
        });
    }

    const clearTopicForm = document.getElementById('clearTopicForm');
    if (clearTopicForm) {
        clearTopicForm.onsubmit = async function (e) {
            e.preventDefault();
            
            const channelId = document.getElementById('clearTopicChannelSelect')?.value;
            if (!channelId) {
                showNotification(YT('topic_select_required'), 'error');
                return;
            }
            
            if (!confirm(YT('topic_clear_confirm'))) {
                return;
            }
            
            try {
                const result = await apiCall('channels_topic_update', {
                    id: parseInt(channelId),
                    topic: ''
                }, 'POST');
                
                if (result.success) {
                    let message = '✅ ' + YT('topic_cleared');
                    if (result.bot_action && result.bot_action.message) {
                        message += '\n🤖 ' + result.bot_action.message;
                    }
                    showNotification(message, 'success');
                    closeModal('clearTopicModal');
                    clearTopicForm.reset();
                    loadChannelTopics();
                } else {
                    showNotification(result.error || YT('topic_clear_failed'), 'error');
                }
            } catch (err) {
                showNotification(YT('c_error') + ': ' + err.message, 'error');
                console.error('Clear topic error:', err);
            }
        };
    }

    // ✅ AUTO-INIT
    console.log('🔄 ynmchannelstopic.js loading...');
    
    function tryInit() {
        const tbody = document.getElementById('channelsTopicTableBody');
        
        if (tbody) {
            console.log('✅ channelsTopicTableBody found, initializing...');
            window.initYnmChannelsTopic();
            return true;
        }
        
        console.log('⏳ channelsTopicTableBody not found yet, waiting...');
        return false;
    }
    
    // Egyszerűbb inicializálás
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', tryInit);
    } else {
        // Ha már betöltött, próbáljuk azonnal
        setTimeout(tryInit, 100);
    }
	
	
})();
