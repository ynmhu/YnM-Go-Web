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


// #YnM-Go-Privat figyelés beállításai panel Bot Control oldalról

// Panel Rendszer irányítópult: valós adatok 2 mp frissítéssel,
// grafikonok a szerver history + élő minták alapján.
window.YT = window.YT || function (k) { return k; };
(function () {
  let timer = null, charts = {}, loading = false;
  function fmtBytes(n) {
    n = Number(n) || 0;
    const u = ['B', 'KB', 'MB', 'GB', 'TB'];
    let i = 0; while (n >= 1024 && i < u.length - 1) { n /= 1024; i++; }
    return n.toFixed(i ? 1 : 0) + ' ' + u[i];
  }
  function fmtBps(n) { return fmtBytes(n) + '/s'; }
  function fmtDur(sec) {
    sec = Math.floor(Number(sec) || 0);
    const d = Math.floor(sec / 86400), h = Math.floor(sec % 86400 / 3600), m = Math.floor(sec % 3600 / 60);
    return (d ? d + 'd ' : '') + h + 'h ' + m + 'm';
  }
  function set(id, txt) { const e = document.getElementById(id); if (e) e.textContent = txt; }
  function gauge(id, valId, pct) {
    const g = document.getElementById(id);
    if (g) g.style.setProperty('--p', Math.max(0, Math.min(100, pct)).toFixed(1));
    set(valId, pct.toFixed(1) + '%');
  }
  function makeChart(id, datasets) {
    const el = document.getElementById(id);
    if (!el || typeof Chart === 'undefined') return null;
    if (charts[id]) charts[id].destroy();
    charts[id] = new Chart(el, {
      type: 'line',
      data: { labels: [], datasets: datasets },
      options: { responsive: true, animation: false, plugins: { legend: { display: datasets.length > 1, labels: { boxWidth: 10, font: { size: 10 } } } },
        scales: { x: { display: false }, y: { beginAtZero: true, ticks: { font: { size: 10 }, maxTicksLimit: 4 }, grid: { color: 'rgba(0,170,220,.16)' } } },
        elements: { point: { radius: 0 }, line: { tension: .35, borderWidth: 2 } } }
    });
    return charts[id];
  }
  function ds(label, color, fill) {
    return { label: label, data: [], borderColor: color, backgroundColor: color + '33', fill: !!fill };
  }
  function initCharts() {
    makeChart('sysCpuChart', [ds('CPU %', '#00c8e0', true)]);
    makeChart('sysRamChart', [ds('RAM %', '#2f7bff', true)]);
    makeChart('sysNetChart', [ds('⬇ B/s', '#00c8e0', true), ds('⬆ B/s', '#7c5cff', true)]);
    makeChart('sysPingChart', [ds('ms', '#22c07a', true)]);
  }
  function pushHistory(h) {
    const map = { sysCpuChart: [x => x.cpu], sysRamChart: [x => x.ram],
      sysNetChart: [x => x.rx_bps, x => x.tx_bps], sysPingChart: [x => x.ping_ms] };
    Object.keys(map).forEach(function (id) {
      const c = charts[id]; if (!c) return;
      c.data.labels = h.map(x => x.at);
      map[id].forEach(function (f, i) { c.data.datasets[i].data = h.map(f); });
      c.update('none');
    });
  }
  function setLive(on) {
    const e = document.getElementById('sysLive');
    if (e) e.hidden = !on;
  }
  async function load() {
    if (!document.getElementById('ynmSystem')) { stop(); return; }
    if (loading) return;
    loading = true;
    try {
      const r = await apiCall('system_stats', {}, 'GET');
      if (!r || !r.success) throw new Error((r && r.error) || YT('sys_error'));
      const err = document.getElementById('sysError'); if (err) err.classList.add('d-none');
      // Élő csak tényleg friss adatnál (bot-restart alatti régi cache nem élő)
      setLive(Math.abs(Date.now() / 1000 - (Number(r.at) || 0)) < 20);
      set('sysHost', r.hostname || '—');
      set('sysClock', new Date(r.at * 1000).toLocaleTimeString());
      gauge('sysCpuGauge', 'sysCpuVal', Number(r.cpu_pct) || 0);
      set('sysCpuSub', (r.cpu_cores || '?') + ' ' + YT('sys_cores'));
      gauge('sysRamGauge', 'sysRamVal', Number(r.ram_pct) || 0);
      set('sysRamSub', fmtBytes(r.ram_used) + ' / ' + fmtBytes(r.ram_total));
      set('sysSwapSub', 'Swap: ' + fmtBytes(r.swap_used) + ' / ' + fmtBytes(r.swap_total));
      set('sysLoad', (r.load || []).map(x => Number(x).toFixed(2)).join(' · '));
      set('sysUptime', fmtDur(r.uptime_sec));
      set('sysProcs', String(r.processes || '—'));
      set('sysBotSub', YT('sys_bot') + ': RAM ' + fmtBytes(r.bot_rss) + ' · ' +
        (r.bot_goroutines || '?') + ' goroutine');
      set('sysBotUptime', fmtDur(r.bot_uptime_sec));
      set('sysBotMaxUptime', fmtDur(r.bot_max_uptime_sec));
      set('sysBotMaxConnect', fmtDur(r.bot_max_connect_sec));
      const disks = document.getElementById('sysDisks');
      if (disks) disks.innerHTML = (r.disks || []).map(function (d) {
        return '<div class="ynm-sys-disk"><div class="ynm-sys-disk-top"><b>' +
          String(d.path).replace(/</g, '&lt;') + '</b><span>' + fmtBytes(d.used) + ' / ' +
          fmtBytes(d.total) + ' (' + Number(d.pct).toFixed(1) + '%) · ' + fmtBytes(d.free) + ' ' +
          YT('sys_free') + '</span></div><div class="ynm-sys-bar"><i style="width:' +
          Math.min(100, Number(d.pct) || 0) + '%"></i></div></div>';
      }).join('') || '—';
      set('sysRx', fmtBps(r.net_rx_bps)); set('sysTx', fmtBps(r.net_tx_bps));
      set('sysRxTotal', fmtBytes(r.net_rx_bytes)); set('sysTxTotal', fmtBytes(r.net_tx_bytes));
      set('sysIfaces', (r.interfaces || []).slice(0, 4).map(function (i) {
        return i.name + ' ⬇' + fmtBytes(i.rx_bytes) + ' ⬆' + fmtBytes(i.tx_bytes);
      }).join(' · '));
      set('sysBotRx', fmtBps(r.bot_internet_rx_bps)); set('sysBotTx', fmtBps(r.bot_internet_tx_bps));
      set('sysBotRxTotal', fmtBytes(r.bot_internet_rx_bytes)); set('sysBotTxTotal', fmtBytes(r.bot_internet_tx_bytes));
      set('sysBotLocal', YT('sys_bot_local') + ': ⬇' + fmtBytes(r.bot_local_rx_bytes) + ' ⬆' + fmtBytes(r.bot_local_tx_bytes) +
        ' · ' + (r.bot_sockets || 0) + ' ' + YT('sys_sockets'));
      set('sysPingVal', r.ping_ms ? Number(r.ping_ms).toFixed(1) + ' ms' : '—');
      const ph = document.getElementById('sysPingHosts');
      if (ph) ph.innerHTML = (r.ping_hosts || []).map(function (h) {
        return (h.ok ? '🟢 ' : '🔴 ') + String(h.name).replace(/</g, '&lt;') +
          (h.ok ? ' ' + Number(h.ms).toFixed(1) + ' ms' : '');
      }).join('<br>');
      if (Array.isArray(r.history) && r.history.length) pushHistory(r.history);
    } catch (e) {
      setLive(false);
      const err = document.getElementById('sysError');
      const msg = String((e && e.message) || e || '');
      const base = YT('sys_error');
      // Ugyanaz a hiba csak egyszer jelenjen meg (API is ezt küldi)
      const text = (!msg || msg === base || msg.indexOf(base) === 0)
        ? '⛔ ' + base
        : '⛔ ' + base + ': ' + msg;
      if (err) { err.textContent = text; err.classList.remove('d-none'); }
    } finally {
      loading = false;
    }
  }
  function stop() { if (timer) { clearInterval(timer); timer = null; } }
  window.initYnmsystem = function () {
    stop(); initCharts(); load();
    const root = document.getElementById('ynmSystem');
    const refreshMs = Math.max(2000, Number(root && root.dataset.refreshMs) || 2000);
    timer = setInterval(load, refreshMs);
    const btn = document.getElementById('sysRefresh');
    if (btn && !btn.dataset.bound) { btn.dataset.bound = '1'; btn.addEventListener('click', load); }
  };
})();
