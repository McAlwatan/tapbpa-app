/* TAPBPA — Forma Editorial Interactions (v4):
   Adaptive header switch, drawer menu, word-by-word scroll reveal,
   odometer digit rollers, fee filter, FAQ accordion. */
(function () {
  var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* 1. Adaptive header: switches from transparent dark (over hero) to solid #f2f2f2 once hero is overlapped */
  var hdr = document.getElementById('hdr');
  var hero = document.querySelector('.hero');
  function updateHeader() {
    if (!hdr || !hero) return;
    var threshold = Math.max(120, hero.offsetHeight - 72);
    hdr.classList.toggle('is-light', (window.scrollY || window.pageYOffset || 0) >= threshold);
  }
  window.addEventListener('scroll', updateHeader, { passive: true });
  window.addEventListener('resize', updateHeader, { passive: true });
  updateHeader();

  /* 2. Slide-down menu drawer */
  var menuBtn = document.getElementById('menu-btn');
  var drawer = document.getElementById('drawer');
  if (menuBtn && drawer) {
    function setDrawer(open) {
      drawer.classList.toggle('is-open', open);
      menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    menuBtn.addEventListener('click', function () {
      setDrawer(!drawer.classList.contains('is-open'));
    });
    drawer.querySelectorAll('a').forEach(function (a) {
      a.addEventListener('click', function () { setDrawer(false); });
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') setDrawer(false);
    });
  }

  /* 3. Word-by-word scroll reveal on editorial statements */
  var statements = Array.prototype.slice.call(document.querySelectorAll('[data-word-reveal]'));
  var wordGroups = statements.map(function (el) {
    var words = el.textContent.trim().split(/\s+/);
    el.textContent = '';
    var spans = words.map(function (w, idx) {
      var s = document.createElement('span');
      s.className = 'reveal-word' + (reduced ? ' is-lit' : '');
      s.textContent = w + (idx < words.length - 1 ? ' ' : '');
      el.appendChild(s);
      return s;
    });
    return { el: el, spans: spans };
  });

  function updateWords() {
    if (reduced || !wordGroups.length) return;
    var vh = window.innerHeight || 800;
    wordGroups.forEach(function (g) {
      var r = g.el.getBoundingClientRect();
      var start = vh * 0.88;
      var end = vh * 0.25;
      var p = Math.min(1, Math.max(0, (start - r.top) / Math.max(1, start - end)));
      var litCount = Math.round(p * g.spans.length);
      for (var i = 0; i < g.spans.length; i++) {
        g.spans[i].classList.toggle('is-lit', i < litCount);
      }
    });
  }
  window.addEventListener('scroll', updateWords, { passive: true });
  updateWords();

  /* 4. Odometer digit rollers */
  var odos = Array.prototype.slice.call(document.querySelectorAll('[data-odo]'));
  function rollOdo(el) {
    var val = el.getAttribute('data-odo') || '';
    if (reduced) { el.textContent = val; return; }
    el.textContent = '';
    var strips = [];
    for (var i = 0; i < val.length; i++) {
      var ch = val[i];
      if (/[0-9]/.test(ch)) {
        var digit = parseInt(ch, 10);
        var col = document.createElement('span');
        col.className = 'odo-col';
        var strip = document.createElement('span');
        strip.className = 'odo-strip';
        for (var d = 0; d <= 9; d++) {
          var item = document.createElement('i');
          item.textContent = String(d);
          strip.appendChild(item);
        }
        col.appendChild(strip);
        el.appendChild(col);
        strips.push({ strip: strip, digit: digit, idx: i });
      } else {
        var lit = document.createElement('span');
        lit.textContent = ch;
        el.appendChild(lit);
      }
    }
    requestAnimationFrame(function () {
      strips.forEach(function (s) {
        s.strip.style.transitionDelay = (s.idx * 70) + 'ms';
        s.strip.style.transform = 'translateY(-' + (s.digit * 10) + '%)';
      });
    });
  }

  /* 5. IntersectionObserver for fades & odometers */
  var fades = Array.prototype.slice.call(document.querySelectorAll('[data-fade]'));
  if (!reduced && 'IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        var el = entry.target;
        if (el.hasAttribute('data-odo')) {
          rollOdo(el);
        } else {
          el.classList.add('is-in');
        }
        io.unobserve(el);
      });
    }, { threshold: 0.16 });
    fades.forEach(function (el) { io.observe(el); });
    odos.forEach(function (el) { io.observe(el); });
  } else {
    fades.forEach(function (el) { el.classList.add('is-in'); });
    odos.forEach(function (el) { rollOdo(el); });
  }

  /* 6. Interactive Fee Filter */
  var filterBtns = Array.prototype.slice.call(document.querySelectorAll('[data-fee-filter]'));
  var feeRows = Array.prototype.slice.call(document.querySelectorAll('[data-fee-row]'));
  filterBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var f = btn.getAttribute('data-fee-filter');
      filterBtns.forEach(function (b) {
        var active = b === btn;
        b.classList.toggle('is-active', active);
        b.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      feeRows.forEach(function (row) {
        var payer = row.getAttribute('data-payer');
        var unit = row.getAttribute('data-unit');
        var show =
          f === 'all' ||
          (f === 'promoter' && (payer === 'promoter' || payer === 'both')) ||
          (f === 'agent' && (payer === 'agent' || payer === 'both')) ||
          (f === 'fight' && (unit === 'fight' || unit === 'boxer'));
        row.classList.toggle('is-hidden', !show);
      });
    });
  });

  /* 7. FAQ Accordion */
  document.querySelectorAll('.faq-q').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var item = btn.closest('.faq-item');
      var open = item.classList.contains('is-open');
      document.querySelectorAll('.faq-item.is-open').forEach(function (other) {
        other.classList.remove('is-open');
        var ob = other.querySelector('.faq-q');
        if (ob) ob.setAttribute('aria-expanded', 'false');
      });
      if (!open) {
        item.classList.add('is-open');
        btn.setAttribute('aria-expanded', 'true');
      }
    });
  });

  /* 7. Footer wordmark elastic punch hit */
  var wms = document.querySelectorAll('[data-wm-hit]');
  if (wms.length && !reduced) {
    function triggerHit(el) {
      el.classList.remove('is-hit');
      void el.offsetWidth;
      el.classList.add('is-hit');
    }
    if ('IntersectionObserver' in window) {
      var wmObs = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            triggerHit(entry.target);
          }
        });
      }, { threshold: 0.35 });
      wms.forEach(function (el) {
        wmObs.observe(el);
        el.addEventListener('mouseenter', function () { triggerHit(el); });
        el.addEventListener('click', function () { triggerHit(el); });
      });
    }
  }
})();
