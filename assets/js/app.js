/* =====================================================================
   Qisha — app.js (shared by every page)
   1. Language switch (English / Arabic, right-to-left)
   2. Small interactions: mobile menu, flash close, FAQ, tabs, sorting,
      city filter, password toggle, delete confirmations, video button
   3. Form validation (every form is checked here before PHP checks it again)
   4. Motion: loading screen, heading reveals, scroll reveals, counters
   ===================================================================== */
(function () {
  'use strict';
  var root = document.documentElement;
  var $ = function (sel, el) { return (el || document).querySelector(sel); };
  var $$ = function (sel, el) { return Array.prototype.slice.call((el || document).querySelectorAll(sel)); };
  var motion = root.classList.contains('m');
  var lang = root.lang === 'ar' ? 'ar' : 'en';
  var ar = function () { return lang === 'ar'; };

  /* =================================================================
     1. LANGUAGE
     Elements carry their Arabic text in data-ar (English is the normal
     content). We remember the English in data-en and swap.
     ================================================================= */
  function applyLang() {
    root.lang = lang;
    root.dir = ar() ? 'rtl' : 'ltr';
    $$('[data-ar]').forEach(function (el) {
      if (el.dataset.en === undefined) el.dataset.en = el.textContent;
      el.textContent = ar() ? el.dataset.ar : el.dataset.en;
    });
    // data-ar-html is only used on our own static markup (e.g. a heading with <em>)
    $$('[data-ar-html]').forEach(function (el) {
      if (el.dataset.enHtml === undefined) el.dataset.enHtml = el.innerHTML;
      el.innerHTML = ar() ? el.dataset.arHtml : el.dataset.enHtml;
    });
    $$('[data-ar-ph]').forEach(function (el) {
      if (el.dataset.enPh === undefined) el.dataset.enPh = el.placeholder;
      el.placeholder = ar() ? el.dataset.arPh : el.dataset.enPh;
    });
    var btn = $('#lang span');
    if (btn) btn.textContent = ar() ? 'English' : 'العربية';
    // Re-split animated headings (their text just changed)
    $$('.split').forEach(splitWords);
    // Re-show any validation messages in the new language
    $$('.field.bad').forEach(function (f) { var inp = $('input,select,textarea', f); if (inp) checkField(inp); });
  }

  var langBtn = $('#lang');
  if (langBtn) {
    langBtn.addEventListener('click', function () {
      var swap = function () {
        lang = ar() ? 'en' : 'ar';
        try { localStorage.setItem('qishaLang', lang); } catch (e) {}
        applyLang();
      };
      // Crossfade the whole page if the browser supports View Transitions
      if (motion && document.startViewTransition) document.startViewTransition(swap); else swap();
    });
  }

  /* =================================================================
     2. INTERACTIONS (event handlers that are not validation)
     ================================================================= */

  // Mobile menu
  var burger = $('#burger'), menu = $('#menu');
  if (burger && menu) {
    var setMenu = function (open) {
      menu.classList.toggle('open', open);
      burger.setAttribute('aria-expanded', open ? 'true' : 'false');
    };
    burger.addEventListener('click', function () { setMenu(!menu.classList.contains('open')); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setMenu(false); });
    $$('a', menu).forEach(function (a) { a.addEventListener('click', function () { setMenu(false); }); });
  }

  // Close the flash message
  $$('.flash-x').forEach(function (b) {
    b.addEventListener('click', function () { b.closest('.flash').remove(); });
  });

  // FAQ accordion
  $$('.faq-q').forEach(function (q) {
    q.addEventListener('click', function () {
      var item = q.closest('.faq-item');
      var open = !item.classList.contains('open');
      item.classList.toggle('open', open);
      q.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  });

  // Tabs (account and admin pages)
  $$('.tabs').forEach(function (tabs) {
    var btns = $$('[role="tab"]', tabs);
    btns.forEach(function (b) {
      b.addEventListener('click', function () {
        btns.forEach(function (o) {
          var on = o === b;
          o.setAttribute('aria-selected', on ? 'true' : 'false');
          $('#' + o.getAttribute('aria-controls')).hidden = !on;
        });
        try { history.replaceState(null, '', '#' + b.id.replace('tab-', '')); } catch (e) {}
      });
    });
    // Open the tab named in the address (e.g. admin.php#users)
    var want = location.hash && $('#tab-' + location.hash.slice(1));
    if (want) want.click();
  });

  // Sort quotes by price or delivery time (request details page)
  $$('[data-sort]').forEach(function (b) {
    b.addEventListener('click', function () {
      var list = $('#qlist'), key = b.dataset.sort;
      $$('[data-sort]').forEach(function (o) { o.classList.toggle('on', o === b); });
      $$('.qitem', list)
        .sort(function (x, y) { return parseFloat(x.dataset[key]) - parseFloat(y.dataset[key]); })
        .forEach(function (el, i) {
          list.appendChild(el);
          el.classList.remove('enter'); void el.offsetWidth;   // restart the slide-in
          el.style.setProperty('--i', i); el.classList.add('enter');
        });
    });
  });

  // City filter on the home page (filters rows already on the page)
  var chips = $('#chips');
  if (chips) {
    chips.addEventListener('click', function (e) {
      var chip = e.target.closest('.chip'); if (!chip) return;
      $$('.chip', chips).forEach(function (c) { c.classList.toggle('on', c === chip); });
      var city = chip.dataset.city, shown = 0;
      $$('#rows .row').forEach(function (r) {
        var ok = city === 'all' || r.dataset.city === city;
        r.hidden = !ok;
        r.classList.remove('enter');
        if (ok) { void r.offsetWidth; r.style.setProperty('--i', shown++); r.classList.add('enter'); }
      });
      var empty = $('#rows-empty'); if (empty) empty.hidden = shown > 0;
    });
  }

  // Show a field only when a radio choice matches, e.g. data-show-when="role=supplier".
  // The hidden field is also made optional so validation skips it.
  $$('[data-show-when]').forEach(function (box) {
    var rule = box.dataset.showWhen.split('='), form = box.closest('form');
    var update = function () {
      var picked = $('input[name="' + rule[0] + '"]:checked', form);
      var show = !!picked && picked.value === rule[1];
      box.hidden = !show;
      $$('select,input', box).forEach(function (f) { f.required = show; });
    };
    $$('input[name="' + rule[0] + '"]', form).forEach(function (r) { r.addEventListener('change', update); });
    update();
  });

  // Show / hide password
  $$('.pw button').forEach(function (b) {
    b.addEventListener('click', function () {
      var inp = b.previousElementSibling, show = inp.type === 'password';
      inp.type = show ? 'text' : 'password';
      b.textContent = show ? (ar() ? 'إخفاء' : 'Hide') : (ar() ? 'إظهار' : 'Show');
    });
  });

  // Ask before destructive actions (delete, cancel, approve)
  $$('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (!confirm(ar() ? f.dataset.confirmAr : f.dataset.confirm)) e.preventDefault();
    });
  });

  // Live character counter under text areas
  $$('textarea[maxlength]').forEach(function (ta) {
    var c = ta.parentNode.querySelector('.counter'); if (!c) return;
    var upd = function () { c.textContent = ta.value.length + ' / ' + ta.maxLength; };
    ta.addEventListener('input', upd); upd();
  });


  /* =================================================================
     3. FORM VALIDATION
     Forms with data-validate are checked before they are sent.
     Rules come from the field's attributes: required, minlength,
     maxlength, min, max, type="email", pattern, data-match, data-future.
     The PHP page checks everything again on the server.
     ================================================================= */
  var MSG = {
    required: ['This field is required.', 'هذا الحقل مطلوب.'],
    email: ['Enter a valid email, like name@example.com.', 'أدخل بريدًا صحيحًا مثل name@example.com.'],
    min: ['Must be at least {n} characters.', 'يجب ألا يقل عن {n} أحرف.'],
    max: ['Must be at most {n} characters.', 'يجب ألا يزيد عن {n} حرفًا.'],
    num: ['Enter a number.', 'أدخل رقمًا.'],
    lo: ['Must be {n} or more.', 'يجب أن يكون {n} أو أكثر.'],
    hi: ['Must be {n} or less.', 'يجب أن يكون {n} أو أقل.'],
    match: ['The passwords do not match.', 'كلمتا المرور غير متطابقتين.'],
    future: ['Pick a date from tomorrow on.', 'اختر تاريخًا يبدأ من الغد.'],
    choose: ['Please choose one.', 'اختر واحدًا من فضلك.']
  };
  var say = function (k, n) { return MSG[k][ar() ? 1 : 0].replace('{n}', n); };

  function checkField(inp) {
    var v = (inp.value || '').trim(), err = '';
    var form = inp.form;
    if (inp.type === 'radio') {
      var group = $$('input[name="' + inp.name + '"]', form);
      if (inp.required && !group.some(function (g) { return g.checked; })) err = say('choose');
    } else if (inp.required && v === '') {
      err = say('required');
    } else if (v !== '') {
      if (inp.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) err = say('email');
      else if (inp.minLength > 0 && v.length < inp.minLength) err = say('min', inp.minLength);
      else if (inp.maxLength > 0 && v.length > inp.maxLength) err = say('max', inp.maxLength);
      else if (inp.type === 'number') {
        var n = Number(v);
        if (!isFinite(n)) err = say('num');
        else if (inp.min !== '' && n < Number(inp.min)) err = say('lo', Number(inp.min).toLocaleString('en'));
        else if (inp.max !== '' && n > Number(inp.max)) err = say('hi', Number(inp.max).toLocaleString('en'));
      }
      if (!err && inp.pattern && !new RegExp('^(?:' + inp.pattern + ')$').test(v)) {
        err = ar() ? (inp.dataset.msgAr || say('required')) : (inp.dataset.msg || say('required'));
      }
      if (!err && inp.dataset.match && v !== $(inp.dataset.match).value) err = say('match');
      if (!err && inp.hasAttribute('data-future')) {
        var tomorrow = new Date(); tomorrow.setHours(0, 0, 0, 0); tomorrow.setDate(tomorrow.getDate() + 1);
        if (new Date(v + 'T00:00:00') < tomorrow) err = say('future');
      }
    }
    var field = inp.closest('.field') || inp.closest('.roles').parentNode;
    var msg = $('.msg', field);
    field.classList.toggle('bad', !!err);
    if (msg) msg.textContent = err;
    inp.setAttribute('aria-invalid', err ? 'true' : 'false');
    return !err;
  }

  $$('form[data-validate]').forEach(function (form) {
    form.setAttribute('novalidate', '');      // we show our own messages instead of the browser's
    var inputs = $$('input:not([type=hidden]),select,textarea', form);
    form.addEventListener('submit', function (e) {
      var firstBad = null;
      inputs.forEach(function (inp) { if (!checkField(inp) && !firstBad) firstBad = inp; });
      if (firstBad) { e.preventDefault(); e.stopImmediatePropagation(); firstBad.focus(); }
      else { var b = $('button[type=submit]', form); if (b) b.disabled = true; }   // no double submits
    }, true);
    // After the first try, re-check each field as the user fixes it
    inputs.forEach(function (inp) {
      inp.addEventListener(inp.tagName === 'SELECT' || inp.type === 'radio' || inp.type === 'date' ? 'change' : 'input', function () {
        var f = inp.closest('.field') || form;
        if (f.classList.contains('bad') || form.dataset.tried) checkField(inp);
      });
      inp.addEventListener('blur', function () { if (inp.value.trim() !== '') checkField(inp); });
    });
    form.addEventListener('submit', function () { form.dataset.tried = '1'; }, true);
  });

  /* =================================================================
     4. MOTION
     ================================================================= */

  // Wrap each word of a heading in a mask so it can slide up (keeps <em> etc.)
  function splitWords(el) {
    var i = 0;
    (function walk(node) {
      Array.prototype.slice.call(node.childNodes).forEach(function (n) {
        if (n.nodeType === 3) {
          var f = document.createDocumentFragment();
          n.textContent.split(/(\s+)/).forEach(function (tok) {
            if (!tok) return;
            if (/^\s+$/.test(tok)) { f.appendChild(document.createTextNode(tok)); return; }
            var w = document.createElement('span'), s = document.createElement('span');
            w.className = 'w'; s.textContent = tok; s.style.setProperty('--i', i++);
            w.appendChild(s); f.appendChild(w);
          });
          n.parentNode.replaceChild(f, n);
        } else if (n.nodeType === 1 && !n.classList.contains('w')) walk(n);
      });
    })(el);
  }

  // Count a number up from 0 with an ease-out curve
  function countUp(el, dur) {
    var to = parseFloat(el.dataset.count), t0 = performance.now();
    (function step(now) {
      var p = Math.min(1, (now - t0) / dur), v = Math.round(to * (1 - Math.pow(1 - p, 4)));
      el.textContent = v.toLocaleString('en');
      if (p < 1) requestAnimationFrame(step);
    })(t0);
  }

  // Headings that animate word by word
  $$('h1.split-me, h2.split-me').forEach(function (h) { h.classList.add('split'); });

  applyLang();               // first paint in the saved language (also splits headings)
  window.qishaReady = true;  // tells the safety net in <head> that JS is running

  if (!motion) return;       // reduced motion: everything is already visible

  // Tag groups for reveal; --d staggers siblings
  $$('[data-reveal]').forEach(function (group) {
    $$(group.dataset.reveal, group).forEach(function (el, k) { el.classList.add('rv'); el.style.setProperty('--d', k); });
  });
  $$('.card .q').forEach(function (el, k) { el.style.setProperty('--d', k); });

  // Reveal on scroll. Anything already scrolled past is shown at once (no hidden content on reload).
  var io = new IntersectionObserver(function (entries) {
    entries.forEach(function (en) {
      if (en.isIntersecting || en.boundingClientRect.bottom < 0) {
        en.target.classList.add('in');
        $$('[data-count]', en.target).concat(en.target.dataset.count !== undefined ? [en.target] : [])
          .forEach(function (c) { if (!c.dataset.done) { c.dataset.done = 1; countUp(c, 1400); } });
        io.unobserve(en.target);
      }
    });
  }, { rootMargin: '0px 0px -10% 0px' });
  $$('.rv, .split, .steps, .stats').forEach(function (el) { if (!el.closest('.hero')) io.observe(el); });

  // Home hero intro: headline, text, photo, then the quote card plays out
  var hero = $('.hero');
  function intro() {
    if (!hero) return;
    var at = function (ms, fn) { setTimeout(fn, ms); };
    $$('.split, .rv', hero).forEach(function (el) { el.classList.add('in'); });
    $('.hero-photo', hero).classList.add('in');
    var card = $('.card', hero);
    if (card) {
      at(500, function () { card.classList.add('in'); });
      at(520, function () { $$('[data-count]', card).forEach(function (c) { countUp(c, 1100); }); });
      at(2000, function () { var b = $('.q.best', card); if (b) b.classList.add('flag'); });
    }
  }

  // Loading screen: once per visit, then the curtain lifts and the intro starts
  var loader = $('#loader');
  if (loader) {
    var seen = false;
    try { seen = sessionStorage.getItem('qishaSeen') === '1'; sessionStorage.setItem('qishaSeen', '1'); } catch (e) {}
    if (seen) { loader.remove(); intro(); }
    else {
      setTimeout(function () {
        loader.classList.add('out');
        setTimeout(intro, 250);
        setTimeout(function () { loader.remove(); }, 1000);
      }, 1450);
    }
  } else intro();

  // Header: shadow once scrolled, hides going down, comes back going up
  var header = $('.site-header'), lastY = window.scrollY, ticking = false;
  function onScroll() {
    var y = window.scrollY;
    header.classList.toggle('scrolled', y > 8);
    var menuOpen = menu && menu.classList.contains('open');
    header.classList.toggle('hide', !menuOpen && y > lastY && y > 500);
    lastY = y;
    $$('[data-parallax]').forEach(function (img) {
      var r = img.parentNode.getBoundingClientRect();
      if (r.bottom < 0 || r.top > innerHeight) return;
      img.style.transform = 'translate3d(0,' + ((r.top + r.height / 2 - innerHeight / 2) * -0.08).toFixed(1) + 'px,0)';
    });
    ticking = false;
  }
  addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(onScroll); } }, { passive: true });
  onScroll();

  // Smooth scrolling on mouse/trackpad devices only (touch keeps native scrolling)
  addEventListener('load', function () {
    if (window.Lenis && matchMedia('(hover: hover) and (pointer: fine)').matches) {
      var lenis = new Lenis({ lerp: 0.1 });
      (function raf(t) { lenis.raf(t); requestAnimationFrame(raf); })(0);
      // Keep in-page links (like "Back to top") smooth too
      $$('a[href^="#"]').forEach(function (a) {
        a.addEventListener('click', function (e) {
          var target = a.getAttribute('href') === '#top' ? 0 : $(a.getAttribute('href'));
          if (target === null) return;
          e.preventDefault(); lenis.scrollTo(target);
        });
      });
    }
  });
})();
