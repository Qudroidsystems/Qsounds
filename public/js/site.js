/* Qsounds website: theme switch, scroll reveals, counters, the hero's live sequencer and stems, small touches. No libraries. */
(function () {
  'use strict';
  var root = document.documentElement;
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  root.classList.add('js');

  /* ---- light / dark ---- */
  function setTheme(t) {
    root.setAttribute('data-theme', t);
    var meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.setAttribute('content', t === 'light' ? '#F7F6FC' : '#0D0C15');
    document.querySelectorAll('[data-theme-toggle]').forEach(function (b) {
      b.setAttribute('aria-label', t === 'light' ? 'Switch to dark theme' : 'Switch to light theme');
      b.innerHTML = b.innerHTML; // restart the icon animation
    });
  }
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-theme-toggle]');
    if (!btn) return;
    var next = root.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
    try { localStorage.setItem('qs-theme', next); } catch (err) {}
    if (!document.startViewTransition || reduce) { setTheme(next); return; }
    var r = btn.getBoundingClientRect(), x = r.left + r.width / 2, y = r.top + r.height / 2;
    var end = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));
    var t = document.startViewTransition(function () { setTheme(next); });
    t.ready.then(function () {
      root.animate({ clipPath: ['circle(0 at ' + x + 'px ' + y + 'px)', 'circle(' + end + 'px at ' + x + 'px ' + y + 'px)'] },
        { duration: 650, easing: 'cubic-bezier(.2,.7,.2,1)', pseudoElement: '::view-transition-new(root)' });
    });
  });
  window.matchMedia('(prefers-color-scheme: light)').addEventListener('change', function (m) {
    var saved = null; try { saved = localStorage.getItem('qs-theme'); } catch (err) {}
    if (!saved) setTheme(m.matches ? 'light' : 'dark');
  });

  /* ---- top bar and mobile menu ---- */
  var bar = document.querySelector('.top-bar');
  function onScroll() { if (bar) bar.classList.toggle('scrolled', scrollY > 8); }
  addEventListener('scroll', onScroll, { passive: true }); onScroll();
  document.addEventListener('click', function (e) {
    var m = e.target.closest('.menu-toggle');
    if (m) { var top = document.getElementById('top'); top.classList.toggle('open'); m.setAttribute('aria-expanded', top.classList.contains('open')); }
  });

  /* ---- reveal on scroll, counters ---- */
  function countUp(el) {
    var to = parseInt(el.getAttribute('data-count'), 10);
    if (isNaN(to)) return;
    if (reduce || to === 0) { el.textContent = to.toLocaleString(); return; }
    var start = null, dur = 1400;
    function step(ts) {
      if (!start) start = ts;
      var p = Math.min(1, (ts - start) / dur), eased = 1 - Math.pow(1 - p, 3);
      el.textContent = Math.round(to * eased).toLocaleString();
      if (p < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
  }
  var watched = document.querySelectorAll('.reveal, .flow, .numbers, [data-count]');
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        en.target.classList.add('in');
        if (en.target.hasAttribute('data-count')) countUp(en.target);
        io.unobserve(en.target);
      });
    }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });
    watched.forEach(function (el) { io.observe(el); });
  } else {
    watched.forEach(function (el) { el.classList.add('in'); if (el.hasAttribute('data-count')) countUp(el); });
  }

  /* ---- a soft light that follows the cursor (hero and feature cards) ---- */
  document.querySelectorAll('.feature').forEach(function (card) {
    card.addEventListener('pointermove', function (e) {
      var r = card.getBoundingClientRect();
      card.style.setProperty('--x', (e.clientX - r.left) + 'px');
      card.style.setProperty('--y', (e.clientY - r.top) + 'px');
    });
  });
  var hero = document.querySelector('.hero'), light = document.querySelector('.hero .bg-light');
  if (hero && light && !reduce) {
    hero.addEventListener('pointermove', function (e) {
      var r = hero.getBoundingClientRect();
      light.style.setProperty('--mx', ((e.clientX - r.left) / r.width * 100) + '%');
      light.style.setProperty('--my', ((e.clientY - r.top) / r.height * 100) + '%');
    });
  }

  /* ---- the headline's changing word ---- */
  document.querySelectorAll('.rotator').forEach(function (rot) {
    var items = rot.querySelectorAll('span'), i = 0;
    if (items.length < 2 || reduce) return;
    setInterval(function () {
      items[i].classList.remove('on'); items[i].classList.add('out');
      var prev = items[i]; setTimeout(function () { prev.classList.remove('out'); }, 600);
      i = (i + 1) % items.length; items[i].classList.add('on');
    }, 2600);
  });

  /* ---- the hero demo: a groove plays in the step sequencer, then the song's stems, drums muted ---- */
  var demo = document.getElementById('demo');
  if (demo) {
    var rows = demo.querySelectorAll('.seq-row'), bpmEl = demo.querySelector('[data-bpm]'), stepEl = demo.querySelector('[data-step]');
    var grooves = JSON.parse(demo.getAttribute('data-grooves') || '[]'), g = 0, step = 0, loops = 0, timer = null;
    var nameEl = demo.querySelector('[data-groove]'), stems = demo.querySelectorAll('.stem');
    function paint() {
      var gr = grooves[g % grooves.length];
      if (nameEl) nameEl.textContent = gr.name;
      if (bpmEl) bpmEl.textContent = gr.bpm;
      rows.forEach(function (row) {
        var hits = gr.tracks[row.getAttribute('data-voice')] || {};
        row.querySelectorAll('i').forEach(function (cell, s) {
          var v = hits[s];
          cell.classList.toggle('on', v !== undefined);
          if (v !== undefined) cell.style.setProperty('--h', Math.round(v / 127 * 100) + '%');
        });
      });
    }
    function tick() {
      rows.forEach(function (row) {
        var cells = row.querySelectorAll('i');
        cells.forEach(function (c, s) { c.classList.toggle('head', s === step); });
      });
      if (stepEl) stepEl.textContent = (Math.floor(step / 4) + 1) + '.' + (step % 4 + 1);
      step = (step + 1) % 16;
      if (step === 0) {
        loops++;
        if (loops % 4 === 0) { g++; paint(); }
        // Every other groove the band drops the drums: the drummer plays along.
        stems.forEach(function (st) { if (st.getAttribute('data-stem') === 'drums') st.classList.toggle('off', (loops % 4) >= 2); });
      }
    }
    function start() {
      if (!grooves.length) return;
      paint();
      if (reduce) return;
      var ms = function () { return 60000 / (grooves[g % grooves.length].bpm || 110) / 4; };
      (function loop() { tick(); timer = setTimeout(loop, ms()); })();
    }
    if ('IntersectionObserver' in window) {
      var started = false;
      new IntersectionObserver(function (en, obs) { if (en[0].isIntersecting && !started) { started = true; start(); obs.disconnect(); } }).observe(demo);
    } else { start(); }
  }

  /* ---- tempo trainer teaser: the tempo really climbs ---- */
  document.querySelectorAll('[data-trainer]').forEach(function (el) {
    var from = parseInt(el.getAttribute('data-from'), 10) || 80, to = parseInt(el.getAttribute('data-to'), 10) || 120, v = from;
    var t = el.querySelector('.time'), barEl = el.querySelector('.bar');
    function draw() { t.textContent = v; if (barEl) barEl.style.setProperty('--p', ((v - from) / (to - from) * 100) + '%'); }
    draw();
    if (!reduce) setInterval(function () { v = v >= to ? from : v + 2; draw(); }, 1200);
  });
})();
