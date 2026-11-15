/* Extracted verbatim from resources/site-source/index.html (BACKEND-PLAN 13.1): the six <head> scripts, in order. */
/* ---- runtime block 1: core reveal runtime ---- */
(function () {
'use strict';
var doc = document;
var root = doc.documentElement;
root.className += ' js';
var mq = function (q) {
try { return window.matchMedia(q).matches; } catch (e) { return false; }
};
var reduce = mq('(prefers-reduced-motion:reduce)');
var touch = mq('(hover:none)') || mq('(pointer:coarse)');
if (reduce) { root.className += ' rt-reduce'; }
if (touch) { root.className += ' rt-touch'; }
var hasIO = typeof window.IntersectionObserver === 'function';
var RT = window.RT = {
reduce: reduce,
touch: touch,
ready: function (fn) {
if (doc.readyState === 'loading') {
doc.addEventListener('DOMContentLoaded', fn, { once: true });
} else {
fn();
}
},
inView: function (el, cb, opts) {
if (!hasIO) { cb(null); return; }
var io = new IntersectionObserver(function (entries) {
for (var i = 0; i < entries.length; i++) {
if (entries[i].isIntersecting) { io.unobserve(entries[i].target); cb(entries[i]); }
}
}, opts || { threshold: 0.15, rootMargin: '0px 0px -8% 0px' });
io.observe(el);
return io;
},
watch: function (el, cb, opts) {
if (!hasIO) { cb(true); return; }
var io = new IntersectionObserver(function (entries) {
cb(entries[entries.length - 1].isIntersecting);
}, opts || { threshold: 0 });
io.observe(el);
return io;
},
loop: function (el, tick) {
var running = false, id = 0, last = 0, stopped = false;
function frame(t) {
if (!running) { return; }
id = requestAnimationFrame(frame);
tick(t, t - (last || t));
last = t;
}
function start() {
if (running || stopped || RT.reduce) { return; }
running = true; last = 0; id = requestAnimationFrame(frame);
}
function pause() { running = false; if (id) { cancelAnimationFrame(id); id = 0; } }
RT.watch(el, function (visible) { visible ? start() : pause(); });
doc.addEventListener('visibilitychange', function () {
doc.hidden ? pause() : start();
});
window.addEventListener('pagehide', function () { stopped = true; pause(); });
return function stop() { stopped = true; pause(); };
},
pointer: function (cb, ease) {
if (touch || reduce) { return function () {}; }
var x = window.innerWidth / 2, y = window.innerHeight / 2, sx = x, sy = y;
var e = ease || 0.18, id = 0, idle = 0;
function frame() {
sx += (x - sx) * e; sy += (y - sy) * e;
cb(sx, sy, x, y);
if (Math.abs(x - sx) < 0.1 && Math.abs(y - sy) < 0.1 && ++idle > 12) { id = 0; return; }
id = requestAnimationFrame(frame);
}
window.addEventListener('pointermove', function (ev) {
x = ev.clientX; y = ev.clientY; idle = 0;
if (!id) { id = requestAnimationFrame(frame); }
}, { passive: true });
return function () { if (id) { cancelAnimationFrame(id); id = 0; } };
},
onScroll: function (fn) {
var queued = false;
function run() { queued = false; fn(window.pageYOffset || root.scrollTop || 0); }
window.addEventListener('scroll', function () {
if (!queued) { queued = true; requestAnimationFrame(run); }
}, { passive: true });
run();
}
};
function initReveals() {
var els = doc.querySelectorAll('[data-reveal]');
if (!els.length) { return; }
if (!hasIO || reduce) {
for (var i = 0; i < els.length; i++) { els[i].classList.add('is-in'); }
return;
}
var counts = new WeakMap();
var io = new IntersectionObserver(function (entries) {
for (var i = 0; i < entries.length; i++) {
var e = entries[i];
if (!e.isIntersecting) { continue; }
e.target.classList.add('is-in');
io.unobserve(e.target);
}
}, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
for (var j = 0; j < els.length; j++) {
var el = els[j];
var parent = el.parentNode || root;
var n = counts.get(parent) || 0;
counts.set(parent, n + 1);
if (n > 0) {
el.style.transitionDelay = Math.min(n, 5) * parseInt(
getComputedStyle(root).getPropertyValue('--rt-stagger') || '90', 10
) + 'ms';
}
io.observe(el);
}
}
var FOCUSABLE = 'a[href],button:not([disabled]),input:not([disabled]),select,textarea,[tabindex]:not([tabindex="-1"])';
function initNav() {
var nav = doc.getElementById('site-nav');
var toggles = doc.querySelectorAll('[data-nav-toggle]');
mirrorLinks();
for (var i = 0; i < toggles.length; i++) { wireToggle(toggles[i]); }
wireSpy(nav);
wireScrollFlags();
}
function mirrorLinks() {
var source = doc.querySelector('[data-nav-links]');
var mirrors = doc.querySelectorAll('[data-nav-mirror]');
if (!source) { return; }
for (var i = 0; i < mirrors.length; i++) {
if (!mirrors[i].children.length) { mirrors[i].innerHTML = source.innerHTML; }
}
}
function wireToggle(btn) {
var panel = doc.getElementById(btn.getAttribute('aria-controls') || 'rt-nav-panel');
if (!panel) { return; }
var scrim = doc.querySelector('[data-nav-scrim]');
var lastFocus = null;
var closeTimer = 0;
function isOpen() { return panel.classList.contains('is-open'); }
function open() {
if (isOpen()) { return; }
clearTimeout(closeTimer);
lastFocus = doc.activeElement;
panel.hidden = false;
if (scrim) { scrim.hidden = false; }
requestAnimationFrame(function () {
requestAnimationFrame(function () {
panel.classList.add('is-open');
if (scrim) { scrim.classList.add('is-open'); }
});
});
btn.setAttribute('aria-expanded', 'true');
root.classList.add('rt-nav-open');
if (panel.dataset.navLock !== 'off') { root.classList.add('rt-lock'); }
var first = panel.querySelector(FOCUSABLE);
if (first) { first.focus(); }
}
function close() {
if (!isOpen()) { return; }
panel.classList.remove('is-open');
if (scrim) { scrim.classList.remove('is-open'); }
btn.setAttribute('aria-expanded', 'false');
root.classList.remove('rt-nav-open', 'rt-lock');
closeTimer = setTimeout(function () {
panel.hidden = true;
if (scrim) { scrim.hidden = true; }
}, reduce ? 0 : 420);
if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
}
btn.addEventListener('click', function (e) {
e.preventDefault();
isOpen() ? close() : open();
});
if (scrim) { scrim.addEventListener('click', close); }
panel.addEventListener('click', function (e) {
var a = e.target.closest ? e.target.closest('a[href]') : null;
if (a && panel.contains(a)) { close(); }
});
doc.addEventListener('keydown', function (e) {
if (!isOpen()) { return; }
if (e.key === 'Escape') { close(); return; }
if (e.key !== 'Tab') { return; }
var items = panel.querySelectorAll(FOCUSABLE);
if (!items.length) { return; }
var first = items[0], last = items[items.length - 1];
if (e.shiftKey && doc.activeElement === first) { e.preventDefault(); last.focus(); }
else if (!e.shiftKey && doc.activeElement === last) { e.preventDefault(); first.focus(); }
});
try {
window.matchMedia('(min-width:1024px)').addEventListener('change', function (ev) {
if (ev.matches) { close(); }
});
} catch (e) { /* older Safari: the resize case is cosmetic, not a blocker */ }
}
function wireSpy(nav) {
var links = doc.querySelectorAll('[data-nav-links] a[href^="#"], [data-nav-mirror] a[href^="#"]');
if (!links.length || !hasIO) { return; }
var byId = {}, targets = [], order = {}, next = 0;
for (var i = 0; i < links.length; i++) {
var id = links[i].getAttribute('href').slice(1);
var target = id ? doc.getElementById(id) : null;
if (!target) { continue; }
if (!order[id]) { order[id] = ++next; targets.push(target); }
links[i].dataset.rtIndex = String(order[id]);
(byId[id] = byId[id] || []).push(links[i]);
}
if (!targets.length) { return; }
var num = doc.querySelector('[data-nav-current-num]');
var label = doc.querySelector('[data-nav-current-label]');
function activate(group) {
for (var i = 0; i < links.length; i++) {
links[i].classList.remove('is-active');
links[i].removeAttribute('aria-current');
if (links[i].parentNode && links[i].parentNode.classList) {
links[i].parentNode.classList.remove('is-active');
}
}
for (var g = 0; g < group.length; g++) {
group[g].classList.add('is-active');
group[g].setAttribute('aria-current', 'true');
if (group[g].parentNode && group[g].parentNode.classList) {
group[g].parentNode.classList.add('is-active');
}
}
var idx = group[0].dataset.rtIndex || '1';
if (nav) { nav.style.setProperty('--rt-active', idx); }
if (num) { num.textContent = (idx.length < 2 ? '0' : '') + idx; }
if (label) { label.textContent = (group[0].textContent || '').trim(); }
}
var spy = new IntersectionObserver(function (entries) {
for (var i = 0; i < entries.length; i++) {
if (!entries[i].isIntersecting) { continue; }
var group = byId[entries[i].target.id];
if (group) { activate(group); }
}
}, { rootMargin: '-45% 0px -45% 0px', threshold: 0 });
for (var t = 0; t < targets.length; t++) { spy.observe(targets[t]); }
}
function wireScrollFlags() {
var TOP = 80;         // at/under this, the page counts as "at the top"
var FOLD = window.innerHeight * 0.6;
var HYSTERESIS = 24;  // px of continuous travel required before direction flips
var anchor = 0;       // scrollY where the current confirmed direction began
var dir = 'up';       // confirmed direction; starts 'up' so top + rt-up agree
RT.onScroll(function (y) {
var max = (doc.body ? doc.body.scrollHeight : 0) - window.innerHeight;
root.style.setProperty('--rt-progress', String(max > 0 ? Math.min(1, y / max) : 0));
root.classList.toggle('rt-scrolled', y > 24);
root.classList.toggle('rt-top', y <= TOP);
root.classList.toggle('rt-past-fold', y > FOLD);
if (y <= TOP) {
dir = 'up'; anchor = y;
} else {
var delta = y - anchor;
if (delta > HYSTERESIS && dir !== 'down') { dir = 'down'; anchor = y; }
else if (delta < -HYSTERESIS && dir !== 'up') { dir = 'up'; anchor = y; }
}
root.classList.toggle('rt-down', dir === 'down');
root.classList.toggle('rt-up', dir === 'up');
});
var readyTimer = setTimeout(markNavReady, 1200);
window.addEventListener('scroll', markNavReady, { passive: true, once: true });
function markNavReady() {
clearTimeout(readyTimer);
root.classList.add('rt-nav-ready');
}
}
function initMagnetic() {
if (touch || reduce) { return; }
var els = doc.querySelectorAll('[data-magnetic]');
for (var i = 0; i < els.length; i++) { wireMagnet(els[i]); }
}
function wireMagnet(el) {
var strength = parseFloat(el.dataset.magnetic) || 0.3;
el.addEventListener('pointermove', function (e) {
var r = el.getBoundingClientRect();
var dx = (e.clientX - (r.left + r.width / 2)) * strength;
var dy = (e.clientY - (r.top + r.height / 2)) * strength * 1.2;
el.style.transform = 'translate(' + dx.toFixed(1) + 'px,' + dy.toFixed(1) + 'px)';
});
el.addEventListener('pointerleave', function () { el.style.transform = ''; });
}
RT.ready(function () {
initReveals();
initNav();
initMagnetic();
});
})();
/* ---- runtime block 2: grid glow ---- */
(function () {
'use strict';
if (!window.RT) { return; }
RT.ready(function () {
var grids = document.querySelectorAll('.rt-bg--grid');
if (!grids.length || RT.touch) { return; }   // the CSS parks the glow on touch
RT.pointer(function (x, y) {
for (var i = 0; i < grids.length; i++) {
var el = grids[i];
if (el.classList.contains('rt-bg--local')) {
var r = el.getBoundingClientRect();
el.style.setProperty('--rt-glow-x', (x - r.left).toFixed(0) + 'px');
el.style.setProperty('--rt-glow-y', (y - r.top).toFixed(0) + 'px');
} else {
el.style.setProperty('--rt-glow-x', x.toFixed(0) + 'px');
el.style.setProperty('--rt-glow-y', y.toFixed(0) + 'px');
}
}
}, 0.12);
});
})();
/* ---- runtime block 3: split-text reveal ---- */
(function () {
'use strict';
if (!window.RT) { return; }
var MAX_WORDS = 24;
RT.ready(function () {
var els = document.querySelectorAll('.rt-split');
for (var i = 0; i < els.length; i++) { split(els[i]); }
});
function split(el) {
if (el.children.length || el.dataset.rtSplit === '1') {
el.classList.add('is-in');
return;
}
var words = (el.textContent || '').trim().split(/\s+/);
if (!words.length || words.length > MAX_WORDS) { el.classList.add('is-in'); return; }
var html = '';
for (var i = 0; i < words.length; i++) {
html += '<span class="rt-split__w" style="--rt-i:' + i + '"><i>' + escapeHtml(words[i]) + '</i></span>';
if (i < words.length - 1) { html += ' '; }
}
el.innerHTML = html;
el.dataset.rtSplit = '1';
if (RT.reduce) { el.classList.add('is-in'); return; }
RT.inView(el, function () { el.classList.add('is-in'); }, { threshold: 0.35 });
}
function escapeHtml(s) {
return s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}
})();
/* ---- runtime block 4: hover tilt ---- */
(function () {
'use strict';
if (!window.RT || RT.touch || RT.reduce) { return; }
RT.ready(function () {
var els = document.querySelectorAll('[data-tilt]');
for (var i = 0; i < els.length; i++) { wire(els[i]); }
});
function wire(el) {
var max = parseFloat(el.getAttribute('data-tilt')) || 8;
var queued = false, ex = 0, ey = 0;
el.addEventListener('pointermove', function (e) {
ex = e.clientX; ey = e.clientY;
if (queued) { return; }
queued = true;
requestAnimationFrame(function () {
queued = false;
var r = el.getBoundingClientRect();
var px = (ex - r.left) / r.width - 0.5;
var py = (ey - r.top) / r.height - 0.5;
el.style.transform =
'perspective(900px) rotateX(' + (-py * max).toFixed(2) + 'deg) rotateY(' +
(px * max).toFixed(2) + 'deg)';
});
}, { passive: true });
el.addEventListener('pointerleave', function () { el.style.transform = ''; });
}
})();
/* ---- runtime block 5: scroll counter ---- */
(function () {
'use strict';
if (!window.RT) { return; }
RT.ready(function () {
var els = document.querySelectorAll('[data-count]');
for (var i = 0; i < els.length; i++) { wire(els[i]); }
});
function wire(el) {
if (RT.reduce) { return; }   // the authored text is already correct
var to = parseFloat(el.getAttribute('data-count'));
if (isNaN(to)) { return; }
var decimals = parseInt(el.getAttribute('data-decimals'), 10) || 0;
var prefix = el.getAttribute('data-prefix') || '';
var suffix = el.getAttribute('data-suffix') || '';
var duration = parseInt(el.getAttribute('data-duration'), 10) || 1500;
RT.inView(el, function () {
var start = 0;
function tick(now) {
if (!start) { start = now; }
var p = Math.min(1, (now - start) / duration);
var eased = 1 - Math.pow(1 - p, 3);
el.textContent = prefix + (to * eased).toFixed(decimals) + suffix;
if (p < 1) { requestAnimationFrame(tick); }
}
requestAnimationFrame(tick);
}, { threshold: 0.5 });
}
})();
/* ---- runtime block 6: scroll parallax ---- */
(function () {
'use strict';
if (!window.RT) { return; }
var supported = false;
try { supported = CSS.supports('animation-timeline', 'view()'); } catch (e) { supported = false; }
RT.ready(function () {
if (supported || RT.reduce) { return; }
var els = document.querySelectorAll('[data-parallax]');
if (!els.length) { return; }
var live = [];
for (var i = 0; i < els.length; i++) { track(els[i]); }
function track(el) {
RT.watch(el, function (visible) {
var at = live.indexOf(el);
if (visible && at === -1) { live.push(el); }
if (!visible && at !== -1) { live.splice(at, 1); el.style.transform = ''; }
});
}
RT.onScroll(function () {
var vh = window.innerHeight;
for (var i = 0; i < live.length; i++) {
var el = live[i];
var r = el.getBoundingClientRect();
var factor = parseFloat(el.getAttribute('data-parallax')) || 1;
var progress = (r.top + r.height / 2 - vh / 2) / vh;   // -1 … 1 across the screen
el.style.transform = 'translate3d(0,' + (progress * -40 * factor).toFixed(1) + 'px,0)';
}
});
});
})();
