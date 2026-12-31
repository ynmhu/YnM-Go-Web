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

// js/ynmfacebook.js — Facebook oldal (owner only, maszkolt secret/token).
(function () {
  var draftId = '';
  function csrf() {
    var el = document.getElementById('fbCsrf');
    return el ? el.value : '';
  }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }
  function msg(html) {
    var el = document.getElementById('fbMsg');
    if (el) el.innerHTML = html;
  }
  function val(id) {
    var el = document.getElementById(id);
    return el ? el.value.trim() : '';
  }
  function setVal(id, v) {
    var el = document.getElementById(id);
    if (el) el.value = v == null ? '' : v;
  }
  async function call(payload) {
    var res = await fetch('inc/ynmfacebook.php?action=call', {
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
    var f = data.facebook || {};
    setVal('fbPageName', f.page_name);
    setVal('fbPageId', f.page_id);
    setVal('fbAppId', f.app_id);
    setVal('fbAppSecret', '');
    setVal('fbPageToken', '');
    document.getElementById('fbAppSecret').placeholder =
      f.app_secret_set ? YT('c_keep_empty_masked') : YT('fb2_app_secret_ph');
    document.getElementById('fbPageToken').placeholder =
      f.token_set ? YT('c_keep_empty_masked') : YT('fb2_page_token_ph');
    document.getElementById('fbEnabled').checked = !!f.enabled;
    document.getElementById('fbDraftMode').checked = !!f.draft_mode;
    setVal('fbDailyLimit', f.daily_limit);
    setVal('fbMinInterval', f.min_interval_minutes);
    if (f.redirect_uri) document.getElementById('fbRedirectUri').textContent = f.redirect_uri;
    document.getElementById('fbStatus').innerHTML =
      '<b>' + esc(f.page_name || YT('fb2_no_name')) + '</b> · ' + esc(YT('fb2_page_id')) + ': <code>' + esc(f.page_id || '-') + '</code> · ' +
      (f.token_set
        ? '<span class="badge bg-success">' + YTF('fb2_token_set', {masked: esc(f.token_masked)}) + '</span>'
        : '<span class="badge bg-warning text-dark">' + esc(YT('fb2_no_token')) + '</span>') + ' ' +
      (f.app_secret_set
        ? '<span class="badge bg-success">' + YTF('fb2_secret_set', {masked: esc(f.app_secret_masked)}) + '</span>'
        : '<span class="badge bg-secondary">' + esc(YT('fb2_no_secret')) + '</span>') + ' ' +
      (f.enabled
        ? '<span class="badge bg-success">' + esc(YT('fb2_posting_enabled')) + '</span>'
        : '<span class="badge bg-danger">' + esc(YT('fb2_posting_disabled')) + '</span>') + ' ' +
      (f.draft_mode ? '<span class="badge bg-info text-dark">' + esc(YT('fb2_draft_mode_badge')) + '</span>' : '');
    if (data.draft && data.draft.post) {
      draftId = data.draft.id;
      setVal('fbTemplate', data.draft.post.template || 'sima');
      setVal('fbTitle', data.draft.post.title || '');
      setVal('fbBody', data.draft.post.body || '');
      setVal('fbLink', data.draft.post.link || '');
      setVal('fbImage', data.draft.post.image || '');
      showPreview(data.draft.post, data.gate_error, true);
    } else if (data.draft === null) {
      draftId = '';
    }
    if (data.preview) showPreview(data.preview, data.gate_error, false);
  }
  function showPreview(post, gateError, isDraft) {
    var el = document.getElementById('fbPreview');
    if (!el || !post) return;
    el.innerHTML =
      '<div class="card"><div class="card-body">' +
      '<h6>' + esc(YT('fb2_preview_h')) + (isDraft ? esc(YT('fb2_preview_draft_suffix')) : '') + '</h6>' +
      '<pre style="white-space:pre-wrap">' + esc(post.text) + '</pre>' +
      (post.image ? '<div>🖼️ ' + esc(post.image) + '</div>' : '') +
      (gateError ? '<div class="alert alert-warning mt-2">⚠️ ' + esc(gateError) + '</div>' : '') +
      '</div></div>';
  }
  function draftPayload() {
    return {
      template: val('fbTemplate'), title: val('fbTitle'), body: val('fbBody'),
      link: val('fbLink'), image: val('fbImage')
    };
  }
  async function load() {
    try {
      var res = await fetch('inc/ynmfacebook.php?action=list', { cache: 'no-store' });
      var data = await res.json();
      if (!data.success) throw new Error(data.error || YT('c_error'));
      render(data);
    } catch (e) {
      msg('<div class="alert alert-danger">❌ ' + esc(e.message) + '</div>');
    }
  }
  async function run(fn, okMsg) {
    msg('<div class="alert alert-secondary">' + esc(YT('fb2_processing')) + '</div>');
    try {
      var data = await fn();
      render(data);
      msg('<div class="alert alert-success">✅ ' + esc(data.message || okMsg || YT('c_done')) + '</div>');
      return data;
    } catch (e) {
      msg('<div class="alert alert-danger">❌ ' + esc(e.message) + '</div>');
      return null;
    }
  }
  window.initYnmfacebook = function () {
    if (!document.getElementById('fbSaveBtn')) return;
    document.getElementById('fbRefreshBtn').onclick = load;
    document.getElementById('fbCopyRedirect').onclick = function () {
      var t = document.getElementById('fbRedirectUri').textContent;
      if (navigator.clipboard) navigator.clipboard.writeText(t);
    };
    document.getElementById('fbSaveBtn').onclick = function () {
      run(function () {
        return call({
          action: 'save',
          page_name: val('fbPageName'), page_id: val('fbPageId'), app_id: val('fbAppId'),
          app_secret: val('fbAppSecret'), page_access_token: val('fbPageToken'),
          enabled: document.getElementById('fbEnabled').checked,
          draft_mode: document.getElementById('fbDraftMode').checked,
          daily_limit: parseInt(val('fbDailyLimit'), 10) || 5,
          min_interval_minutes: parseInt(val('fbMinInterval'), 10) || 0
        });
      }, YT('fb2_saved'));
    };
    document.getElementById('fbConnectBtn').onclick = async function () {
      var data = await run(function () { return call({ action: 'oauth-url' }); }, YT('fb2_redirecting'));
      if (data && data.oauth_url) window.location.href = data.oauth_url;
    };
    document.getElementById('fbDisconnectBtn').onclick = function () {
      if (!window.confirm(YT('fb2_disconnect_confirm'))) return;
      run(function () { return call({ action: 'disconnect' }); }, YT('fb2_disconnected'));
    };
    document.getElementById('fbPreviewBtn').onclick = function () {
      run(function () { return call(Object.assign({ action: 'preview' }, draftPayload())); }, YT('fb2_preview_done'));
    };
    document.getElementById('fbDraftSaveBtn').onclick = function () {
      run(function () { return call(Object.assign({ action: 'draft-save' }, draftPayload())); }, YT('fb2_draft_saved'));
    };
    document.getElementById('fbDraftPublishBtn').onclick = async function () {
      // Mentés + posztolás egy lépésben, hogy a szerkesztett
      // tervezet menjen ki; a jóváhagyás ez a gomb (owner + CSRF).
      if (!window.confirm(YT('fb2_publish_confirm'))) return;
      var saved = await run(function () {
        return call(Object.assign({ action: 'draft-save' }, draftPayload()));
      }, YT('fb2_draft_saved'));
      if (!saved) return;
      run(function () { return call({ action: 'draft-publish', draft_id: draftId }); }, YT('fb2_posted'));
    };
    document.getElementById('fbDraftClearBtn').onclick = function () {
      run(function () { return call({ action: 'draft-clear' }); }, YT('fb2_draft_cleared'));
    };
    load();
  };
})();
