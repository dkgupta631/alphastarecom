/* AlphaStarEcom VIP Portal – real-time UI */
(function () {
  'use strict';
  var V = window.VIPP || {};
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var page = document.body.getAttribute('data-page');
  var LS = {
    get: function (k, d) { try { var v = localStorage.getItem(k); return v === null ? d : JSON.parse(v); } catch (e) { return d; } },
    set: function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
  };

  /* ------------------------------------------------------------ helpers */
  var nf2 = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  var nf0 = new Intl.NumberFormat('en-US');
  function money(n) { return nf2.format(+n || 0); }
  function fmt(v, f) {
    if (f === 'money') return money(v);
    if (f === 'pct') return (+v || 0).toFixed(1).replace(/\.0$/, '') + '%';
    return nf0.format(+v || 0);
  }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function qs(o) { return Object.keys(o).filter(function (k) { return o[k] !== '' && o[k] != null; }).map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(o[k]); }).join('&'); }
  function api(path, params) {
    return fetch(V.base + path + (params ? '?' + qs(params) : ''), { credentials: 'same-origin', headers: { 'Accept': 'application/json' }, cache: 'no-store' })
      .then(function (r) {
        if (r.status === 401) { location.href = V.base + '/login'; throw new Error('auth'); }
        if (!r.ok) throw new Error('http ' + r.status);
        return r.json();
      });
  }
  var ICON = {
    success: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m8 12 3 3 5-6"/></svg>',
    pending: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>',
    failed: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6M9 9l6 6"/></svg>',
    refunded: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5"/></svg>'
  };
  var LABEL = { success: 'Success', pending: 'Pending', failed: 'Failed', refunded: 'Refunded' };
  var DOTS = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="12" cy="5" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="12" cy="19" r="1"/></svg>';
  var SEND = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="m22 2-7 20-4-9-9-4z"/><path d="M22 2 11 13"/></svg>';
  function sendCallback(id, btn) {
    var tab = window.open('about:blank', '_blank'); // opened now so the browser does not block it
    if (tab) { try { tab.document.write('<p style="font:15px sans-serif;padding:24px">Sending notification…</p>'); } catch (e) {} }
    if (btn) { btn.disabled = true; btn.classList.add('busy'); }
    var fd = new FormData(); fd.append('id', id); fd.append('_token', V.csrf);
    fetch(V.base + '/api/callback', { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json().catch(function () { return { ok: false, error: 'Server error (' + r.status + ')' }; }); })
      .then(function (d) {
        if (d.redirect) {
          if (tab) tab.location.href = d.redirect; else window.open(d.redirect, '_blank');
          note(d.ok ? 'success' : 'failed', d.ok ? 'Notification sent' : 'Notification delivered with HTTP ' + (d.http || 'error'),
            (d.ok ? 'POST ' + d.http + ' · ' : (d.error ? d.error + ' · ' : '')) + d.params.payment_reference_id + ' · ' + d.params.status);
        } else {
          if (tab) tab.close();
          note('failed', 'Notification not sent', d.error || 'Unknown error');
        }
      })
      .catch(function () { if (tab) tab.close(); note('failed', 'Notification not sent', 'Network error, please try again.'); })
      .then(function () { if (btn) { btn.disabled = false; btn.classList.remove('busy'); } });
  }
  function note(status, title, text) {
    var box = $('#toasts'); if (!box) return;
    var el = document.createElement('div'); el.className = 'toast';
    el.innerHTML = '<span class="ti ' + status + '">' + (ICON[status] || '') + '</span><div><b>' + esc(title) + '</b><small>' + esc(text) + '</small></div>';
    box.appendChild(el);
    setTimeout(function () { el.classList.add('out'); setTimeout(function () { el.remove(); }, 320); }, 7000);
  }
  function pill(s) { return '<span class="pill ' + esc(s) + '">' + (ICON[s] || '') + ' ' + (LABEL[s] || esc(s)) + '</span>'; }
  function ago(ts) {
    var s = Math.max(0, Math.round(Date.now() / 1000 - ts));
    if (s < 45) return 'just now';
    if (s < 3600) return Math.round(s / 60) + ' min ago';
    if (s < 86400) return Math.round(s / 3600) + ' h ago';
    return Math.round(s / 86400) + ' d ago';
  }
  function txCells(t) {
    return '<td class="id"><b>' + esc(t.orders) + '</b><small>Reference: ' + esc(t.reference) + '</small></td>' +
      '<td class="cust">' + esc(t.customer) + '</td>' +
      '<td class="amt">' + money(t.amount) + '<small>' + esc(t.currency) + '</small></td>' +
      '<td class="chan"><span class="ch">' + esc(t.channel) + '</span></td>' +
      '<td class="st">' + pill(t.status) + '</td>' +
      '<td class="when"><b>' + esc(t.date) + '</b><small>' + esc(t.time) + '</small></td>' +
      '<td class="c act"><span class="act-wrap"><button class="cb-btn" data-cb="' + t.id + '" title="Send Notification" aria-label="Send Notification">' + SEND + '<span>Send Notification</span></button><button class="dots-btn" data-tx="' + t.id + '" aria-label="View details">' + DOTS + '</button></span></td>';
  }
  function setVals(attr, data, root) {
    $$('[' + attr + ']', root).forEach(function (el) {
      var k = el.getAttribute(attr);
      if (!(k in data)) return;
      var txt = fmt(data[k], el.getAttribute('data-fmt'));
      if (el.textContent !== txt) {
        var had = !el.querySelector('.sk') && el.textContent.trim() !== '' && el.textContent !== '–';
        el.textContent = txt;
        if (had) { el.classList.remove('bump'); void el.offsetWidth; el.classList.add('bump'); }
      }
    });
  }

  /* ------------------------------------------------------------ toasts + sound */
  function toast(t, title) {
    var box = $('#toasts'); if (!box) return;
    var el = document.createElement('div');
    el.className = 'toast';
    el.innerHTML = '<span class="ti ' + esc(t.status) + '">' + (ICON[t.status] || '') + '</span><div><b>' + esc(title) + ' · ' + money(t.amount) + ' ' + esc(t.currency) + '</b><small>' + esc(t.orders) + ' · ' + esc(t.customer) + '</small></div>';
    el.onclick = function () { openTx(t.id); };
    box.appendChild(el);
    setTimeout(function () { el.classList.add('out'); setTimeout(function () { el.remove(); }, 320); }, 6000);
  }
  var soundOn = LS.get('vipp_sound', true), actx = null;
  function beep(status) {
    if (!soundOn) return;
    try {
      actx = actx || new (window.AudioContext || window.webkitAudioContext)();
      var notes = status === 'success' ? [880, 1320] : status === 'failed' ? [440, 330] : [660];
      notes.forEach(function (f, i) {
        var o = actx.createOscillator(), g = actx.createGain(), t0 = actx.currentTime + i * 0.14;
        o.type = 'sine'; o.frequency.value = f;
        g.gain.setValueAtTime(0.0001, t0); g.gain.exponentialRampToValueAtTime(0.18, t0 + 0.02); g.gain.exponentialRampToValueAtTime(0.0001, t0 + 0.22);
        o.connect(g); g.connect(actx.destination); o.start(t0); o.stop(t0 + 0.25);
      });
    } catch (e) {}
  }

  /* ------------------------------------------------------------ shell */
  var menuBtn = $('#menuBtn');
  if (menuBtn) menuBtn.addEventListener('click', function () {
    if (window.innerWidth <= 960) document.body.classList.toggle('nav-open');
    else document.body.classList.toggle('nav-collapsed');
  });
  var bd = $('#backdrop'); if (bd) bd.addEventListener('click', function () { document.body.classList.remove('nav-open'); });
  $$('.dd > button').forEach(function (b) {
    b.addEventListener('click', function (e) {
      e.stopPropagation();
      var dd = b.parentNode, open = dd.classList.contains('open');
      $$('.dd.open').forEach(function (d) { d.classList.remove('open'); });
      if (!open) dd.classList.add('open');
    });
  });
  document.addEventListener('click', function (e) { if (!e.target.closest('.dd-menu')) $$('.dd.open').forEach(function (d) { d.classList.remove('open'); }); });
  var soundBtn = $('#soundBtn');
  function paintSound() { if (soundBtn) soundBtn.classList.toggle('muted', !soundOn); }
  paintSound();
  if (soundBtn) soundBtn.addEventListener('click', function () { soundOn = !soundOn; LS.set('vipp_sound', soundOn); paintSound(); if (soundOn) beep('success'); });

  /* ------------------------------------------------------------ live engine */
  var readKey = 'vipp_read_' + V.cid;
  var lastRead = LS.get(readKey, 0);
  var known = null; // id -> status
  var latest = [];
  var listeners = [];
  var failures = 0;
  function onLive(fn) { listeners.push(fn); }
  function paintBell() {
    var unread = latest.filter(function (t) { return Math.max(t.ts, t.updated) > lastRead; });
    var b = $('#bellCount');
    if (b) { b.textContent = unread.length > 9 ? '9+' : unread.length; b.hidden = !unread.length; }
    var list = $('#notifList');
    if (!list) return;
    if (!latest.length) { list.innerHTML = '<div class="empty sm">No activity yet</div>'; return; }
    list.innerHTML = latest.map(function (t) {
      var un = Math.max(t.ts, t.updated) > lastRead;
      return '<a href="#" class="notif-item' + (un ? ' unread' : '') + '" data-tx="' + t.id + '"><span class="pill ' + esc(t.status) + '">' + (ICON[t.status] || '') + '</span><span class="t"><b>' + esc(t.orders) + '</b><small>' + esc(t.customer) + ' · ' + ago(Math.max(t.ts, t.updated)) + '</small></span><span class="amt">' + money(t.amount) + '</span></a>';
    }).join('');
  }
  var mr = $('#markRead');
  if (mr) mr.addEventListener('click', function (e) {
    e.stopPropagation();
    lastRead = latest.reduce(function (m, t) { return Math.max(m, t.ts, t.updated); }, lastRead);
    LS.set(readKey, lastRead); paintBell();
  });
  function setOnline(ok, server) {
    var p = $('#livePill'); if (!p) return;
    p.classList.toggle('offline', !ok);
    $('#liveText').textContent = ok ? 'Live' : 'Reconnecting…';
    if (ok && server) $('#syncTime').textContent = 'Synced ' + server.split(' ').slice(3).join(' ');
  }
  function tick() {
    return api('/api/live').then(function (d) {
      failures = 0; setOnline(true, d.server);
      latest = d.latest || [];
      if (known) {
        latest.slice().reverse().forEach(function (t) {
          if (!(t.id in known)) { toast(t, 'New transaction'); beep(t.status); }
          else if (known[t.id] !== t.status) { toast(t, 'Status: ' + (LABEL[t.status] || t.status)); beep(t.status); }
        });
      }
      known = {}; latest.forEach(function (t) { known[t.id] = t.status; });
      paintBell();
      if (d.kpis) { var tc = d.kpis.today_count || 0; ['#navToday', '#navTodayM'].forEach(function (s) { var nb = $(s); if (nb) { nb.textContent = tc > 99 ? '99+' : tc; nb.hidden = !tc; } }); }
      listeners.forEach(function (fn) { try { fn(d); } catch (e) { console.error(e); } });
    }).catch(function (e) { if (e.message !== 'auth') { failures++; setOnline(false); } });
  }
  var timer = null;
  function schedule() { clearTimeout(timer); timer = setTimeout(function () { tick().then(schedule, schedule); }, failures ? Math.min(30000, V.interval * (failures + 1)) : V.interval); }
  document.addEventListener('visibilitychange', function () { if (!document.hidden) { tick().then(schedule); } });
  tick().then(schedule);

  /* ------------------------------------------------------------ detail modal */
  var modal = $('#txModal');
  function closeModal() { if (modal) { modal.classList.remove('open'); modal.setAttribute('aria-hidden', 'true'); } }
  if (modal) {
    modal.addEventListener('click', function (e) { if (e.target === modal || e.target.closest('[data-close]')) closeModal(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeModal(); });
  }
  function openTx(id) {
    if (!modal) return;
    var body = $('#txModalBody');
    body.innerHTML = '<div class="loading">Loading…</div>';
    modal.classList.add('open'); modal.setAttribute('aria-hidden', 'false');
    api('/api/transaction', { id: id }).then(function (d) {
      var t = d.tx || {}, p = d.payment, c = d.customer || {};
      var copy = function (v) { return v && v !== '—' ? '<button class="copy" data-copy="' + esc(v) + '" title="Copy">⧉</button>' : ''; };
      var h = '<div class="tx-hero"><div><small>Amount</small><br><b>' + money(t.amount) + '</b> <small>' + esc(t.currency) + '</small></div>' + pill(t.status) + '</div>';
      h += '<dl class="kv">' +
        '<dt>Order</dt><dd>' + esc(t.orders) + copy(t.orders) + '</dd>' +
        '<dt>Reference</dt><dd>' + esc(t.reference) + copy(t.reference) + '</dd>' +
        '<dt>Channel</dt><dd>' + esc(t.channel) + '</dd>' +
        '<dt>Created</dt><dd>' + esc(t.date + ' ' + t.time) + '</dd>' +
        (p ? '<dt>Last update</dt><dd>' + esc(p.updated) + '</dd><dt>Payment status</dt><dd>' + esc(p.status) + '</dd>' : '') +
        '<dt>Customer</dt><dd>' + esc(c.name || '—') + '</dd>' +
        (c.email ? '<dt>Email</dt><dd>' + esc(c.email) + '</dd>' : '') +
        (c.phone ? '<dt>Phone</dt><dd>' + esc(c.phone) + '</dd>' : '') +
        '</dl>';
      if (d.items && d.items.length) {
        var multi = d.orders && d.orders.length > 1;
        h += '<div class="sec-title">Products (' + d.items.length + ')</div><div class="table-scroll"><table class="mini"><thead><tr><th>Product</th>' + (multi ? '<th>Order</th>' : '') + '<th class="r">Qty</th><th class="r">Price</th><th class="r">Total</th></tr></thead><tbody>' +
          d.items.map(function (i) { return '<tr><td>' + esc(i.name) + '</td>' + (multi ? '<td class="muted">' + esc(i.order) + '</td>' : '') + '<td class="r">' + i.qty + '</td><td class="r">' + money(i.price) + '</td><td class="r"><b>' + money(i.total) + '</b></td></tr>'; }).join('') +
          '</tbody><tfoot>' + (d.charge ? '<tr class="sub"><td colspan="' + (multi ? 4 : 3) + '">Subtotal</td><td class="r">' + money(d.subtotal) + '</td></tr><tr class="sub"><td colspan="' + (multi ? 4 : 3) + '">Charge</td><td class="r">' + money(d.charge) + '</td></tr>' : '') + '<tr><td colspan="' + (multi ? 4 : 3) + '"><b>Total</b></td><td class="r"><b>' + money(d.total) + ' ' + esc(t.currency) + '</b></td></tr></tfoot></table></div>';
      }
      if (d.orders && d.orders.length > 1) {
        h += '<div class="sec-title">Orders in this payment (' + d.orders.length + ')</div><table class="mini"><thead><tr><th>Order</th><th>Status</th><th class="r">Amount</th></tr></thead><tbody>' +
          d.orders.map(function (o) { return '<tr><td>' + esc(o.code) + '</td><td>' + esc(o.status) + '</td><td class="r">' + money(o.amount) + '</td></tr>'; }).join('') + '</tbody></table>';
      }
      h += '<div class="modal-actions"><button class="btn primary" data-cb="' + id + '">' + SEND + ' Send Notification</button></div>';
      body.innerHTML = h;
    }).catch(function () { body.innerHTML = '<div class="empty">Could not load this transaction.</div>'; });
  }
  document.addEventListener('click', function (e) {
    var cb = e.target.closest('[data-cb]');
    if (cb) { e.preventDefault(); sendCallback(cb.getAttribute('data-cb'), cb); return; }
    var b = e.target.closest('[data-tx]');
    if (b) { e.preventDefault(); $$('.dd.open').forEach(function (d) { d.classList.remove('open'); }); openTx(b.getAttribute('data-tx')); return; }
    var c = e.target.closest('[data-copy]');
    if (c && navigator.clipboard) { navigator.clipboard.writeText(c.getAttribute('data-copy')); c.textContent = '✓'; setTimeout(function () { c.textContent = '⧉'; }, 1200); }
  });

  /* ------------------------------------------------------------ charts */
  function whenChart(fn) { if (window.Chart) fn(); else setTimeout(function () { whenChart(fn); }, 80); }
  function barLine(canvas, days, opts) {
    var ctx = canvas.getContext('2d');
    var grad = ctx.createLinearGradient(0, 0, 0, canvas.clientHeight || 300);
    grad.addColorStop(0, 'rgba(11,58,140,.95)'); grad.addColorStop(1, 'rgba(11,58,140,.55)');
    return new Chart(ctx, {
      data: {
        labels: days.map(function (d) { return d.label; }),
        datasets: [
          { type: 'bar', label: 'Successful amount', data: days.map(function (d) { return d.success_amount; }), backgroundColor: grad, borderRadius: 6, maxBarThickness: 34, yAxisID: 'y', order: 2 },
          { type: 'line', label: 'Transactions', data: days.map(function (d) { return d.count; }), borderColor: '#e11d2a', backgroundColor: '#e11d2a', tension: .35, pointRadius: days.length > 40 ? 0 : 3, borderWidth: 2, yAxisID: 'y1', order: 1 }
        ]
      },
      options: {
        responsive: true, maintainAspectRatio: false, animation: { duration: opts && opts.noAnim ? 0 : 500 },
        interaction: { mode: 'index', intersect: false },
        plugins: {
          legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, font: { family: 'Plus Jakarta Sans', weight: '600' } } },
          tooltip: { callbacks: { label: function (c) { return c.dataset.label + ': ' + (c.datasetIndex === 0 ? money(c.raw) : c.raw); } } }
        },
        scales: {
          x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 12, font: { family: 'Plus Jakarta Sans' } } },
          y: { beginAtZero: true, grid: { color: '#eef1f6' }, title: { display: true, text: 'Amount (' + V.currency + ')' }, ticks: { callback: function (v) { return nf0.format(v); } } },
          y1: { beginAtZero: true, position: 'right', grid: { display: false }, ticks: { precision: 0 }, title: { display: true, text: 'Count' } }
        }
      }
    });
  }

  /* ------------------------------------------------------------ dashboard */
  if (page === 'dashboard') {
    var body = $('#latestBody'), chart = null, donut = null, chartDays = 7, prevIds = null;
    onLive(function (d) {
      setVals('data-k', d.kpis);
      var rows = d.latest || [];
      if (!rows.length) { body.innerHTML = '<tr><td colspan="7"><div class="empty"><b>No transactions yet</b>New payments will appear here instantly.</div></td></tr>'; }
      else {
        body.innerHTML = rows.map(function (t) {
          var fresh = prevIds && !(prevIds[t.id] === t.status);
          return '<tr class="' + (fresh ? 'flash new-row' : '') + '">' + txCells(t) + '</tr>';
        }).join('');
      }
      var changed = prevIds && rows.some(function (t) { return prevIds[t.id] !== t.status; });
      prevIds = {}; rows.forEach(function (t) { prevIds[t.id] = t.status; });
      whenChart(function () {
        var k = d.kpis, vals = [k.success_count, k.pending_count, k.failed_count];
        if (!donut) {
          donut = new Chart($('#statusChart'), { type: 'doughnut', data: { labels: ['Success', 'Pending', 'Failed'], datasets: [{ data: vals, backgroundColor: ['#12a150', '#f5a524', '#e5383b'], borderWidth: 0, hoverOffset: 6 }] }, options: { cutout: '74%', maintainAspectRatio: false, plugins: { legend: { display: false } } } });
        } else if (donut.data.datasets[0].data.join() !== vals.join()) { donut.data.datasets[0].data = vals; donut.update(); }
      });
      if (changed) loadChart(true);
    });
    function loadChart(silent) {
      api('/api/chart', { days: chartDays }).then(function (d) {
        whenChart(function () {
          if (chart && silent) {
            chart.data.labels = d.days.map(function (x) { return x.label; });
            chart.data.datasets[0].data = d.days.map(function (x) { return x.success_amount; });
            chart.data.datasets[1].data = d.days.map(function (x) { return x.count; });
            chart.update();
          } else { if (chart) chart.destroy(); chart = barLine($('#mainChart'), d.days); }
        });
      });
    }
    $$('#chartRange button').forEach(function (b) {
      b.addEventListener('click', function () {
        $$('#chartRange button').forEach(function (x) { x.classList.remove('on'); }); b.classList.add('on');
        chartDays = +b.getAttribute('data-days');
        $('#chartTitle').textContent = 'Successful amount – ' + b.textContent;
        loadChart(false);
      });
    });
    loadChart(false);
    setInterval(function () { if (!document.hidden) loadChart(true); }, 60000);
  }

  /* ------------------------------------------------------------ transactions */
  if (page === 'transactions') {
    var form = $('#txFilters'), tbody = $('#txBody'), state = { page: 1, per: 25 }, seen = null, reqId = 0, debounce;
    var per = $('#perPage');
    function params() {
      var p = { range: form.range.value, status: form.status.value, q: form.q.value.trim(), page: state.page, per: state.per };
      if (p.range === 'custom') { p.from = form.from.value; p.to = form.to.value; }
      return p;
    }
    function syncUrl() {
      var p = params(); delete p.per; if (p.page === 1) delete p.page;
      history.replaceState(null, '', location.pathname + (qs(p) ? '?' + qs(p) : ''));
      var ex = Object.assign({}, p); delete ex.page;
      $('#exportBtn').href = V.base + '/export/transactions?' + qs(ex);
    }
    function load(live) {
      var my = ++reqId;
      if (!live) tbody.style.opacity = '.55';
      return api('/api/transactions', params()).then(function (d) {
        if (my !== reqId) return;
        tbody.style.opacity = '';
        setVals('data-s', d.summary);
        $('#rangeLabel').textContent = d.range.label;
        $('#resultCount').textContent = '· ' + nf0.format(d.total) + ' transaction' + (d.total === 1 ? '' : 's');
        state.page = d.page;
        if (!d.rows.length) {
          tbody.innerHTML = '<tr><td colspan="8"><div class="empty"><b>No transactions found</b>Try another date range or clear the search.</div></td></tr>';
        } else {
          var start = (d.page - 1) * d.per;
          tbody.innerHTML = d.rows.map(function (t, i) {
            var cls = live && seen && seen[t.id] !== t.status ? 'flash' + (!(t.id in seen) ? ' new-row' : '') : '';
            return '<tr class="' + cls + '"><td class="num">' + (start + i + 1) + '</td>' + txCells(t) + '</tr>';
          }).join('');
        }
        seen = {}; d.rows.forEach(function (t) { seen[t.id] = t.status; });
        renderPages(d.page, d.pages);
      }).catch(function () { tbody.style.opacity = ''; });
    }
    function renderPages(p, n) {
      var box = $('#pages'), h = '<button data-p="' + (p - 1) + '"' + (p <= 1 ? ' disabled' : '') + '>‹</button>';
      var list = [];
      for (var i = 1; i <= n; i++) if (i === 1 || i === n || Math.abs(i - p) <= 1) list.push(i); else if (list[list.length - 1] !== '…') list.push('…');
      list.forEach(function (i) { h += i === '…' ? '<span>…</span>' : '<button data-p="' + i + '" class="' + (i === p ? 'on' : '') + '">' + i + '</button>'; });
      h += '<button data-p="' + (p + 1) + '"' + (p >= n ? ' disabled' : '') + '>›</button>';
      box.innerHTML = h;
    }
    $('#pages').addEventListener('click', function (e) { var b = e.target.closest('button[data-p]'); if (!b || b.disabled) return; state.page = +b.getAttribute('data-p'); syncUrl(); load(false); window.scrollTo({ top: 0, behavior: 'smooth' }); });
    $$('#rangeChips [data-range]').forEach(function (b) {
      b.addEventListener('click', function () {
        $$('#rangeChips .chip').forEach(function (x) { x.classList.remove('on'); }); b.classList.add('on');
        form.range.value = b.getAttribute('data-range'); state.page = 1; syncUrl(); load(false);
      });
    });
    $('#applyCustom').addEventListener('click', function () {
      if (!form.from.value || !form.to.value) { form.from.focus(); return; }
      $$('#rangeChips .chip').forEach(function (x) { x.classList.remove('on'); }); this.classList.add('on');
      form.range.value = 'custom'; state.page = 1; syncUrl(); load(false);
    });
    form.status.addEventListener('change', function () { state.page = 1; syncUrl(); load(false); });
    form.q.addEventListener('input', function () { clearTimeout(debounce); debounce = setTimeout(function () { state.page = 1; syncUrl(); load(false); }, 350); });
    per.value = LS.get('vipp_per', 25); state.per = +per.value || 25;
    per.addEventListener('change', function () { state.per = +per.value; LS.set('vipp_per', state.per); state.page = 1; load(false); });
    syncUrl(); load(false);
    onLive(function () { if (!modal.classList.contains('open')) load(true); });
  }

  /* ------------------------------------------------------------ report */
  if (page === 'report') {
    var rp = { range: 'this_month' }, repChart = null;
    function loadRep() {
      var ex = V.base + '/export/report?' + qs(rp);
      $('#repExport').href = ex;
      api('/api/report', rp).then(function (d) {
        setVals('data-t', d.totals);
        var rows = d.days;
        $('#repBody').innerHTML = rows.length ? rows.map(function (r) {
          return '<tr><td><b>' + esc(r.label) + '</b> <small class="muted">' + esc(r.date.slice(0, 4)) + '</small></td><td class="r">' + r.count + '</td><td class="r">' + r.success_count + '</td><td class="r">' + r.pending_count + '</td><td class="r">' + r.failed_count + '</td><td class="amt">' + money(r.success_amount) + '</td><td class="r">' + fmt(r.success_rate, 'pct') + '</td></tr>';
        }).join('') : '<tr><td colspan="7"><div class="empty">No data</div></td></tr>';
        var t = d.totals;
        $('#repFoot').innerHTML = '<tr><td>Total</td><td class="r">' + t.count + '</td><td class="r">' + t.success_count + '</td><td class="r">' + t.pending_count + '</td><td class="r">' + t.failed_count + '</td><td class="amt">' + money(t.success_amount) + '</td><td class="r">' + fmt(t.success_rate, 'pct') + '</td></tr>';
        whenChart(function () { if (repChart) repChart.destroy(); repChart = barLine($('#repChart'), rows.slice().reverse()); });
      });
    }
    $$('#repChips [data-range]').forEach(function (b) {
      b.addEventListener('click', function () {
        $$('#repChips .chip').forEach(function (x) { x.classList.remove('on'); }); b.classList.add('on');
        rp = { range: b.getAttribute('data-range') }; loadRep();
      });
    });
    $('#repApply').addEventListener('click', function () {
      var f = $('#repFrom').value, t = $('#repTo').value; if (!f || !t) return;
      $$('#repChips .chip').forEach(function (x) { x.classList.remove('on'); }); this.classList.add('on');
      rp = { range: 'custom', from: f, to: t }; loadRep();
    });
    loadRep();
  }
})();