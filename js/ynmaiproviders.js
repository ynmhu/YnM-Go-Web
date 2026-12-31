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

// js/ynmaiproviders.js — AI providerek (owner only, maszkolt kulcsok).
(function () {
  function csrf() {
    const el = document.getElementById('aiCsrf');
    return el ? el.value : '';
  }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, c =>
      ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  }
  function msg(html) {
    const el = document.getElementById('aiMsg');
    if (el) el.innerHTML = html;
  }
  function render(providers) {
    const box = document.getElementById('aiProvidersBox');
    if (!box) return;
    box.innerHTML = providers.map(p => `
      <div class="card mb-3" data-provider="${esc(p.id)}">
        <div class="card-body">
          <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
            <h5 class="mb-0">${esc(p.label)}</h5>
            <code>${esc(p.command)} &lt;${esc(YT('ai_question'))}&gt;</code>
            ${p.key_set
              ? '<span class="badge bg-success">' + YTF('ai_key_set', {masked: esc(p.key_masked)}) + '</span>'
              : '<span class="badge bg-warning text-dark">' + esc(YT('ai_no_key')) + '</span>'}
            <label class="form-check form-switch ms-auto mb-0">
              <input class="form-check-input ai-enabled" type="checkbox" ${p.enabled ? 'checked' : ''}>
              <span class="form-check-label">${esc(YT('ai_enabled'))}</span>
            </label>
          </div>
          <div class="text-muted small mb-2">${esc(p.note || '')}</div>
          <div class="row g-2">
            <div class="col-md-5">
              <label class="form-label">${esc(YT('ai_own_key'))}</label>
              <input class="form-control ai-key" type="password" autocomplete="off"
                     placeholder="${p.key_set ? esc(YT('c_keep_empty_masked')) : 'sk-...'}">
            </div>
            <div class="col-md-3">
              <label class="form-label">${esc(YT('ai_model'))}</label>
              <input class="form-control ai-model" type="text" value="${esc(p.model)}">
            </div>
            <div class="col-md-4">
              <label class="form-label">${esc(YT('ai_endpoint'))}</label>
              <input class="form-control ai-url" type="text" value="${esc(p.base_url)}">
            </div>
          </div>
          ${p.key_set ? '<label class="form-check mt-2"><input class="form-check-input ai-clear" type="checkbox"> <span class="form-check-label text-danger">' + esc(YT('ai_clear_key')) + '</span></label>' : ''}
        </div>
      </div>`).join('');
  }
  async function load() {
    try {
      const res = await fetch('inc/ynmaiproviders.php?action=list', { cache: 'no-store' });
      const data = await res.json();
      if (!data.success) throw new Error(data.error || YT('c_error'));
      render(data.providers || []);
    } catch (e) {
      msg('<div class="alert alert-danger">❌ ' + esc(e.message) + '</div>');
    }
  }
  async function save() {
    const providers = Array.from(document.querySelectorAll('[data-provider]')).map(card => ({
      id: card.getAttribute('data-provider'),
      enabled: card.querySelector('.ai-enabled').checked,
      model: card.querySelector('.ai-model').value.trim(),
      base_url: card.querySelector('.ai-url').value.trim(),
      api_key: card.querySelector('.ai-key').value.trim(),
      clear_key: !!(card.querySelector('.ai-clear') && card.querySelector('.ai-clear').checked)
    }));
    msg('<div class="alert alert-secondary">' + esc(YT('c_saving')) + '</div>');
    try {
      const res = await fetch('inc/ynmaiproviders.php?action=save', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf: csrf(), providers }),
        cache: 'no-store'
      });
      const data = await res.json();
      if (!data.success) throw new Error(data.error || YT('c_error'));
      render(data.providers || []);
      msg('<div class="alert alert-success">✅ ' + esc(data.message || YT('ai_saved')) + '</div>');
    } catch (e) {
      msg('<div class="alert alert-danger">❌ ' + esc(e.message) + '</div>');
    }
  }
  window.initYnmaiproviders = function () {
    const saveBtn = document.getElementById('aiSaveBtn');
    if (!saveBtn) return;
    saveBtn.onclick = save;
    document.getElementById('aiRefreshBtn').onclick = load;
    load();
  };
})();
