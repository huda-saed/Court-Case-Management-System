(function () {
  'use strict';
  var C = window.CCMS || {};

  /* theme (light / dark) */
  var tt = document.getElementById('themeToggle');
  if (tt) tt.addEventListener('click', function () {
    var cur = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-bs-theme', cur);
    try { localStorage.setItem('ccms_theme', cur); } catch (e) {}
  });

  /* mobile sidebar */
  var sb = document.getElementById('sidebar'), bd = document.getElementById('sbBackdrop'), st = document.getElementById('sbToggle');
  function toggleSb(open) { sb.classList.toggle('open', open); bd.classList.toggle('show', open); }
  if (st) st.addEventListener('click', function () { toggleSb(!sb.classList.contains('open')); });
  if (bd) bd.addEventListener('click', function () { toggleSb(false); });

  /* confirm dialogs on forms/buttons carrying data-confirm */
  document.addEventListener('submit', function (e) {
    var f = e.target, msg = f.getAttribute && f.getAttribute('data-confirm');
    if (msg !== null && msg !== undefined && !window.confirm(msg || C.confirmText)) e.preventDefault();
  });

  /* dependent region -> city selects */
  function loadCities(regionSel, citySel, selected) {
    var rid = regionSel.value;
    citySel.innerHTML = '<option value="">-</option>';
    if (!rid) return Promise.resolve();
    return fetch(C.base + '/ajax/cities.php?region_id=' + encodeURIComponent(rid), {credentials: 'same-origin'})
      .then(function (r) { return r.json(); })
      .then(function (list) {
        list.forEach(function (c) {
          var o = document.createElement('option'); o.value = c.id; o.textContent = c.name; citySel.appendChild(o);
        });
        if (selected) citySel.value = selected;
      }).catch(function () {});
  }
  document.querySelectorAll('select[data-cities]').forEach(function (rs) {
    var cs = document.querySelector(rs.getAttribute('data-cities'));
    if (cs) rs.addEventListener('change', function () { loadCities(rs, cs, ''); });
  });

  /* add / edit modals: fill the form from the button's data-row JSON */
  document.addEventListener('show.bs.modal', function (ev) {
    var modal = ev.target, btn = ev.relatedTarget, form = modal.querySelector('form[data-fill]');
    if (!form) return;
    form.reset();
    var title = modal.querySelector('.modal-title');
    var raw = btn && btn.getAttribute ? btn.getAttribute('data-row') : null;
    var idf = form.elements['id'];
    if (raw) {
      var d = JSON.parse(raw);
      Object.keys(d).forEach(function (k) {
        var el = form.elements[k];
        if (!el || el.type === 'file' || el.type === 'password') return;
        if (el.type === 'checkbox') el.checked = !!Number(d[k]); else el.value = d[k] === null ? '' : d[k];
      });
      if (title && title.dataset.edit) title.textContent = title.dataset.edit;
    } else {
      if (idf) idf.value = '';
      if (title && title.dataset.add) title.textContent = title.dataset.add;
    }
    form.querySelectorAll('[data-add-only]').forEach(function (el) { el.disabled = !!raw; });
    form.querySelectorAll('select[data-cities]').forEach(function (rs) {
      var cs = document.querySelector(rs.getAttribute('data-cities'));
      if (cs && rs.value) loadCities(rs, cs, raw ? JSON.parse(raw)[cs.name] : '');
    });
  });

  /* ?open=1 opens the main modal automatically (used by "Upload document" etc. links) */
  if (location.search.indexOf('open=1') > -1) {
    var m = document.getElementById('formModal');
    if (m && window.bootstrap) new bootstrap.Modal(m).show();
  }

  /* notification badge polling */
  var badge = document.getElementById('notifBadge');
  function poll() {
    fetch(C.base + '/ajax/notifications.php', {credentials: 'same-origin'}).then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d || !badge) return;
        badge.textContent = d.unread; badge.classList.toggle('d-none', !d.unread);
      }).catch(function () {});
  }
  if (badge) setInterval(poll, 60000);
})();
