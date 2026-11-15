/* ss-hydrate.js (13.6, static export only; loaded when SS_CONFIG.hydrate is true).
 * Compares SS_CONFIG.contentVersion with GET {apiBase}/site -> content_version. When they differ, it
 * updates only elements carrying data-cms-key (a dot path into the /site JSON). Text keys set textContent;
 * data-cms-html keys take the API's sanitized HTML. A list whose length changed (items added or removed)
 * is left as exported: that needs a re-export. If the API is down or slow, the exported copy stays as is
 * (no visible error; console.warn only when SS_CONFIG.debug). No framework, no build step. */
(function (W, D) {
  'use strict';
  var C = W.SS_CONFIG || {};
  var B = String(C.apiBase || '').replace(/\/$/, '');

  function warn() {
    if (C.debug && W.console) { W.console.warn.apply(W.console, ['[ss-hydrate]'].concat([].slice.call(arguments))); }
  }

  function get(o, path) {
    var p = path.split('.');
    for (var i = 0; i < p.length; i++) {
      if (o === null || typeof o !== 'object') { return undefined; }
      o = o[p[i]];
    }
    return o;
  }

  /* Lists whose rendered item count no longer matches the API (by first path segment, e.g. "faqs"). */
  function changedLists(els, data) {
    var seen = {}, bad = {};
    for (var i = 0; i < els.length; i++) {
      var m = /^([a-z_]+)\.(\d+)\./.exec(els[i].getAttribute('data-cms-key'));
      if (m) { (seen[m[1]] = seen[m[1]] || {})[m[2]] = 1; }
    }
    for (var list in seen) {
      if (Object.prototype.hasOwnProperty.call(seen, list)) {
        var arr = data[list];
        if (!Array.isArray(arr) || arr.length !== Object.keys(seen[list]).length) { bad[list] = 1; }
      }
    }
    return bad;
  }

  function apply(data) {
    if (!data || typeof data !== 'object' || data.content_version === undefined) { return 0; }
    if (String(data.content_version) === String(C.contentVersion)) { return 0; }
    var els = D.querySelectorAll('[data-cms-key]'), bad = changedLists(els, data), n = 0;
    for (var i = 0; i < els.length; i++) {
      var el = els[i], key = el.getAttribute('data-cms-key'), list = key.split('.')[0], v = get(data, key);
      /* Dotless keys belong to the estimator tiles (package / quality keys), not to hydration. */
      if (key.indexOf('.') < 0 || bad[list] || (typeof v !== 'string' && typeof v !== 'number')) { continue; }
      v = String(v);
      if (el.hasAttribute('data-cms-html')) {
        var t = D.createElement('template');
        t.innerHTML = v;
        if (el.innerHTML !== t.innerHTML) { el.innerHTML = t.innerHTML; n++; }
      } else if (el.textContent !== v) {
        el.textContent = v; n++;
      }
    }
    C.contentVersion = data.content_version;
    D.documentElement.setAttribute('data-cms-hydrated', String(data.content_version));
    return n;
  }

  W.SSHydrate = { apply: apply };

  if (!C.hydrate || !B || !W.fetch) { return; }

  var ac = W.AbortController ? new W.AbortController() : null;
  var timer = setTimeout(function () { if (ac) { ac.abort(); } }, Number(C.hydrateTimeout) || 5000);
  W.fetch(B + '/site?locale=' + encodeURIComponent(C.locale || 'en'), {
    headers: { Accept: 'application/json' }, credentials: 'omit', signal: ac ? ac.signal : undefined
  }).then(function (r) {
    if (!r.ok) { throw new Error('HTTP ' + r.status); }
    return r.json();
  }).then(function (data) {
    clearTimeout(timer);
    apply(data);
  })['catch'](function (err) {
    clearTimeout(timer);
    warn('API unavailable, keeping the exported content', err);
  });
})(window, document);
