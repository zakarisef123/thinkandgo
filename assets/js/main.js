/* thinkGo — interactions */
(function () {
  'use strict';

  var doc = document;
  var body = doc.body;
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- Textes de l'interface (FR / EN / DE) ---------- */
  var LANG = (doc.documentElement.lang || 'fr').slice(0, 2);
  var I18N = {
    fr: { menuOpen: 'Ouvrir le menu', menuClose: 'Fermer le menu', play: 'Lire la vidéo', pause: 'Mettre la vidéo en pause',
          subjAcq: 'Projet d’acquisition', subjCes: 'Projet de cession', subjTail: ' · échange confidentiel',
          appMail: 'Application e-mail (Mail, Outlook…)', openWith: 'Ouvrir le message avec', chooseMail: 'Choisir votre messagerie',
          lastUsed: 'Dernier utilisé', copyAddr: 'Copier l’adresse', copied: 'Adresse copiée', remember: 'Se souvenir de mon choix', addr: 'Adresse',
          icloud: 'iCloud Mail a été ouvert dans un nouvel onglet. L’adresse de Servais Micolot est copiée : collez-la dans un nouveau message.' },
    en: { menuOpen: 'Open menu', menuClose: 'Close menu', play: 'Play the video', pause: 'Pause the video',
          subjAcq: 'Acquisition project', subjCes: 'Divestment project', subjTail: ' · confidential discussion',
          appMail: 'E-mail app (Mail, Outlook…)', openWith: 'Open the message with', chooseMail: 'Choose your e-mail service',
          lastUsed: 'Last used', copyAddr: 'Copy the address', copied: 'Address copied', remember: 'Remember my choice', addr: 'Address',
          icloud: 'iCloud Mail has opened in a new tab. Servais Micolot’s address has been copied: paste it into a new message.' },
    de: { menuOpen: 'Menü öffnen', menuClose: 'Menü schliessen', play: 'Video abspielen', pause: 'Video pausieren',
          subjAcq: 'Akquisitionsprojekt', subjCes: 'Verkaufsprojekt', subjTail: ' · vertrauliches Gespräch',
          appMail: 'E-Mail-Programm (Mail, Outlook…)', openWith: 'Nachricht öffnen mit', chooseMail: 'E-Mail-Dienst wählen',
          lastUsed: 'Zuletzt verwendet', copyAddr: 'Adresse kopieren', copied: 'Adresse kopiert', remember: 'Meine Wahl speichern', addr: 'Adresse',
          icloud: 'iCloud Mail wurde in einem neuen Tab geöffnet. Die Adresse von Servais Micolot ist kopiert: Fügen Sie sie in eine neue Nachricht ein.' }
  };
  var L = I18N[LANG] || I18N.fr;

  /* ---------- Grand titre : découpage en mots, montée ligne par ligne ---------- */
  function splitTitle(el) {
    var walker = doc.createTreeWalker(el, NodeFilter.SHOW_TEXT);
    var nodes = [];
    while (walker.nextNode()) nodes.push(walker.currentNode);
    nodes.forEach(function (n) {
      var frag = doc.createDocumentFragment();
      n.textContent.split(/([ \t\n\r]+)/).forEach(function (part) {
        if (!part) return;
        if (/^[ \t\n\r]+$/.test(part)) { frag.appendChild(doc.createTextNode(' ')); return; }
        var mask = doc.createElement('span');
        mask.className = 'wm';
        var inner = doc.createElement('span');
        inner.className = 'wm__i';
        inner.textContent = part;
        mask.appendChild(inner);
        frag.appendChild(mask);
      });
      n.parentNode.replaceChild(frag, n);
    });
    // Same delay for every word of a line, staggered line after line
    var tops = [];
    el.querySelectorAll('.wm').forEach(function (w) {
      var t = Math.round(w.offsetTop);
      var line = tops.indexOf(t);
      if (line === -1) { tops.push(t); line = tops.length - 1; }
      w.firstChild.style.setProperty('--d', (0.12 + line * 0.13).toFixed(2) + 's');
    });
    el.classList.add('split');
    el.setAttribute('aria-label', el.textContent.replace(/\s+/g, ' ').trim());
  }
  if (!reduceMotion) {
    doc.querySelectorAll('main h1').forEach(function (h1) {
      h1.classList.remove('reveal');
      splitTitle(h1);
    });
  }

  /* ---------- Méthode : ligne du temps au défilement ---------- */
  var timelines = Array.prototype.slice.call(doc.querySelectorAll('[data-timeline]'));
  function updateTimelines() {
    var trigger = window.innerHeight * 0.62;
    timelines.forEach(function (tl) {
      var rail = tl.querySelector('.timeline__rail');
      var r = rail.getBoundingClientRect();
      var p = reduceMotion ? 1 : Math.max(0, Math.min(1, (trigger - r.top) / r.height));
      tl.style.setProperty('--p', p.toFixed(4));
      tl.querySelectorAll('.tl-step').forEach(function (step) {
        var num = step.querySelector('.tl-step__num').getBoundingClientRect();
        step.classList.toggle('is-on', reduceMotion || num.top + num.height / 2 < trigger);
      });
    });
  }
  window.addEventListener('resize', updateTimelines);

  /* ---------- Header: scrolled state, hide on scroll down, progress ---------- */
  var header = doc.getElementById('header');
  var progress = header.querySelector('.progress');
  var sticky = doc.getElementById('sticky-cta');
  var hero = doc.querySelector('.hero') || doc.getElementById('contact');
  var contact = doc.getElementById('funnel');
  var lastY = window.scrollY;
  var ticking = false;

  function onScroll() {
    var y = window.scrollY;
    var max = doc.documentElement.scrollHeight - window.innerHeight;
    header.classList.toggle('is-scrolled', y > 24);
    if (!body.classList.contains('menu-open')) {
      header.classList.toggle('is-hidden', y > 600 && y > lastY + 4);
      if (y < lastY - 4) header.classList.remove('is-hidden');
    }
    progress.style.transform = 'scaleX(' + (max > 0 ? Math.min(y / max, 1) : 0) + ')';

    // Sticky CTA: visible after the hero, hidden around the contact form
    var heroBottom = hero ? hero.offsetTop + hero.offsetHeight - 200 : 400;
    var nearContact = false;
    if (contact) {
      var c = contact.getBoundingClientRect();
      nearContact = c.top < window.innerHeight && c.bottom > 0;
    }
    sticky.classList.toggle('is-visible', y > heroBottom && !nearContact);

    updateTimelines();
    lastY = y;
    ticking = false;
  }
  window.addEventListener('scroll', function () {
    if (!ticking) { window.requestAnimationFrame(onScroll); ticking = true; }
  }, { passive: true });
  onScroll();

  /* ---------- Mobile menu ---------- */
  var burger = doc.querySelector('.burger');
  var menu = doc.getElementById('mobile-menu');
  function setMenu(open) {
    body.classList.toggle('menu-open', open);
    burger.setAttribute('aria-expanded', String(open));
    burger.setAttribute('aria-label', open ? L.menuClose : L.menuOpen);
    menu.setAttribute('aria-hidden', String(!open));
    if (open) header.classList.remove('is-hidden');
  }
  burger.addEventListener('click', function () { setMenu(!body.classList.contains('menu-open')); });
  menu.addEventListener('click', function (e) { if (e.target.closest('a')) setMenu(false); });
  doc.addEventListener('keydown', function (e) { if (e.key === 'Escape' && body.classList.contains('menu-open')) { setMenu(false); burger.focus(); } });
  window.addEventListener('resize', function () { if (body.classList.contains('menu-open') && getComputedStyle(burger).display === 'none') setMenu(false); });

  /* ---------- Reveal on scroll ---------- */
  var revealEls = doc.querySelectorAll('.reveal, [data-ring], .region, .discretion__statement');
  if ('IntersectionObserver' in window && !reduceMotion) {
    var revObs = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          revObs.unobserve(entry.target);
        }
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0 });
    revealEls.forEach(function (el) { revObs.observe(el); });
    /* Filet de sécurité : tout bloc présent à l'écran (saut direct vers un numéro, lien d'ancre,
       défilement très rapide) s'affiche, même si l'observateur n'a pas réagi. */
    var pending = Array.prototype.slice.call(revealEls), revTick = 0;
    function revealInView() {
      revTick = 0;
      var h = window.innerHeight;
      pending = pending.filter(function (el) {
        if (el.classList.contains('is-visible')) return false;
        var r = el.getBoundingClientRect();
        if (r.top < h && r.bottom > 0) { el.classList.add('is-visible'); revObs.unobserve(el); return false; }
        return true;
      });
      if (!pending.length) { window.removeEventListener('scroll', onRevScroll); window.removeEventListener('hashchange', onRevScroll); }
    }
    function onRevScroll() { if (!revTick) revTick = setTimeout(revealInView, 150); }
    window.addEventListener('scroll', onRevScroll, { passive: true });
    window.addEventListener('hashchange', onRevScroll);
    window.addEventListener('load', onRevScroll);
  } else {
    revealEls.forEach(function (el) { el.classList.add('is-visible'); });
  }

  /* ---------- Count-up stats ---------- */
  var counters = doc.querySelectorAll('[data-count]');
  if ('IntersectionObserver' in window && !reduceMotion) {
    var cObs = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        var el = entry.target;
        var end = parseInt(el.getAttribute('data-count'), 10);
        var suffix = el.getAttribute('data-suffix') || '';
        var start = null;
        var dur = 1400;
        function frame(t) {
          if (!start) start = t;
          var p = Math.min((t - start) / dur, 1);
          var eased = 1 - Math.pow(1 - p, 3);
          el.textContent = Math.round(end * eased) + suffix;
          if (p < 1) window.requestAnimationFrame(frame);
        }
        window.requestAnimationFrame(frame);
        cObs.unobserve(el);
      });
    }, { threshold: 0.6 });
    counters.forEach(function (el) { cObs.observe(el); });
  }

  /* ---------- Tabs (méthode) ---------- */
  var tabs = Array.prototype.slice.call(doc.querySelectorAll('[role="tab"]'));
  function selectTab(tab) {
    tabs.forEach(function (t) {
      var selected = t === tab;
      t.setAttribute('aria-selected', String(selected));
      t.tabIndex = selected ? 0 : -1;
      var panel = doc.getElementById(t.getAttribute('aria-controls'));
      panel.hidden = !selected;
      if (selected) {
        panel.classList.remove('is-entering');
        void panel.offsetWidth;
        panel.classList.add('is-entering');
        panel.querySelectorAll('.reveal').forEach(function (r) { r.classList.add('is-visible'); });
      }
    });
  }
  tabs.forEach(function (tab, i) {
    tab.addEventListener('click', function () { selectTab(tab); });
    tab.addEventListener('keydown', function (e) {
      var dir = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
      if (!dir) return;
      e.preventDefault();
      var next = tabs[(i + dir + tabs.length) % tabs.length];
      next.focus();
      selectTab(next);
    });
  });

  /* ---------- Conversion funnel ---------- */
  var funnel = doc.getElementById('funnel');
  if (funnel) initFunnel(funnel);

  function initFunnel(funnel) {
  var form = funnel.querySelector('form');
  var steps = Array.prototype.slice.call(form.querySelectorAll('.funnel__step'));
  var bar = funnel.querySelector('.funnel__bar span');
  var curEl = funnel.querySelector('[data-step-current]');
  var totEl = funnel.querySelector('[data-step-total]');
  var btnPrev = form.querySelector('[data-prev]');
  var btnNext = form.querySelector('[data-next]');
  var btnSubmit = form.querySelector('[data-submit]');
  var errorEl = form.querySelector('.funnel__error');
  var summaryEl = form.querySelector('[data-summary]');
  var current = 0;

  totEl.textContent = steps.length;

  function render(direction) {
    steps.forEach(function (s, i) {
      s.classList.toggle('is-active', i === current);
      s.classList.toggle('is-back', i === current && direction === 'back');
    });
    curEl.textContent = current + 1;
    bar.style.width = ((current + 1) / steps.length * 100) + '%';
    btnPrev.hidden = current === 0;
    var last = current === steps.length - 1;
    btnNext.hidden = last;
    btnSubmit.hidden = !last;
    errorEl.textContent = '';
    if (last) buildSummary();
  }

  function buildSummary() {
    var data = new FormData(form);
    var items = [];
    ['projet', 'profil', 'taille', 'horizon'].forEach(function (k) { if (data.get(k)) items.push(data.get(k)); });
    data.getAll('zone').forEach(function (z) { items.push(z); });
    summaryEl.innerHTML = '';
    items.forEach(function (t) {
      var s = doc.createElement('span');
      s.textContent = t;
      summaryEl.appendChild(s);
    });
  }

  function validateStep(i) {
    var step = steps[i];
    var groups = {};
    var ok = true;
    var msg = '';

    step.querySelectorAll('input[type="radio"][required]').forEach(function (r) { groups[r.name] = true; });
    Object.keys(groups).forEach(function (name) {
      if (!form.querySelector('input[name="' + name + '"]:checked')) {
        ok = false;
        msg = msg || 'Merci de sélectionner une option pour continuer.';
      }
    });

    step.querySelectorAll('.field').forEach(function (f) { f.classList.remove('has-error'); });
    step.querySelectorAll('.field input[required]').forEach(function (input) {
      var valid = input.value.trim() !== '' && (input.type !== 'email' || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(input.value.trim()));
      if (!valid) {
        ok = false;
        input.closest('.field').classList.add('has-error');
        msg = msg || (input.type === 'email' && input.value.trim() ? 'Merci d’indiquer une adresse e-mail valide.' : 'Merci de compléter les champs obligatoires.');
      }
    });

    var consent = step.querySelector('.consent input');
    if (consent) {
      consent.closest('.consent').classList.toggle('has-error', !consent.checked);
      if (!consent.checked) { ok = false; msg = msg || 'Merci d’accepter d’être recontacté.'; }
    }

    errorEl.textContent = ok ? '' : msg;
    if (!ok) {
      var firstBad = step.querySelector('.has-error input') || step.querySelector('input');
      if (firstBad && firstBad.type !== 'radio') firstBad.focus();
    }
    return ok;
  }

  function goTo(i, direction) {
    current = Math.max(0, Math.min(i, steps.length - 1));
    render(direction);
    var top = funnel.getBoundingClientRect().top;
    if (top < 0 || top > window.innerHeight * 0.4) {
      window.scrollTo({ top: window.scrollY + top - 100, behavior: reduceMotion ? 'auto' : 'smooth' });
    }
    var focusTarget = steps[current].querySelector('legend');
    if (focusTarget) { focusTarget.setAttribute('tabindex', '-1'); focusTarget.focus({ preventScroll: true }); }
  }

  btnNext.addEventListener('click', function () { if (validateStep(current)) goTo(current + 1, 'next'); });
  btnPrev.addEventListener('click', function () { goTo(current - 1, 'back'); });

  // Auto-advance on single-choice steps (steps 1 & 2)
  form.addEventListener('change', function (e) {
    var t = e.target;
    if (t.type !== 'radio') return;
    errorEl.textContent = '';
    var step = t.closest('.funnel__step');
    var idx = steps.indexOf(step);
    if (idx === current && step.querySelectorAll('.choice').length && idx < steps.length - 1) {
      window.setTimeout(function () { goTo(idx + 1, 'next'); }, 280);
    }
  });

  // Clear error state as soon as the user corrects a field
  form.addEventListener('input', function (e) {
    var f = e.target.closest('.field');
    if (f) f.classList.remove('has-error');
    if (e.target.closest('.consent')) e.target.closest('.consent').classList.remove('has-error');
    if (!form.querySelector('.has-error')) errorEl.textContent = '';
  });

  // Enter key moves forward instead of submitting early
  form.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && e.target.tagName !== 'TEXTAREA' && current < steps.length - 1) {
      e.preventDefault();
      btnNext.click();
    }
  });

  // Pre-select intent from the URL (?projet=acquerir|ceder) or any CTA with data-intent
  function preselect(intent) {
    var radio = form.querySelector('[data-intent-value="' + intent + '"]');
    if (radio && !funnel.classList.contains('is-done')) {
      radio.checked = true;
      current = 1;
      render('next');
    }
  }
  var qs = new URLSearchParams(window.location.search).get('projet');
  if (qs) preselect(qs);

  doc.querySelectorAll('[data-intent]').forEach(function (cta) {
    cta.addEventListener('click', function () {
      var intent = cta.getAttribute('data-intent');
      var radio = form.querySelector('[data-intent-value="' + intent + '"]');
      if (radio && !funnel.classList.contains('is-done')) {
        radio.checked = true;
        current = 1;
        render('next');
      }
    });
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!validateStep(current)) return;

    btnSubmit.classList.add('is-loading');
    btnSubmit.querySelector('use').setAttribute('href', '#i-loader');

    var data = new FormData(form);
    var params = new URLSearchParams();
    data.forEach(function (value, key) { params.append(key, value); });

    fetch(form.getAttribute('action') || '/', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: params.toString()
    }).then(function (res) {
      if (!res.ok) throw new Error('HTTP ' + res.status);
      funnel.classList.add('is-done');
      var done = funnel.querySelector('.funnel__done h3');
      if (done) { done.setAttribute('tabindex', '-1'); done.focus(); }
    }).catch(function () {
      errorEl.innerHTML = 'L’envoi n’a pas abouti. Merci de réessayer ou de nous appeler au <a href="tel:+41792000703" style="text-decoration:underline">+41 79 200 07 03</a>.';
    }).then(function () {
      btnSubmit.classList.remove('is-loading');
      btnSubmit.querySelector('use').setAttribute('href', '#i-arrow');
    });
  });

  if (!qs) render();
  }

  /* ---------- Revue M&A : carrousel ---------- */
  doc.querySelectorAll('[data-pubs]').forEach(function (vp) {
    var section = vp.closest('.pubs');
    var prev = section.querySelector('[data-pubs-prev]');
    var next = section.querySelector('[data-pubs-next]');
    function step() {
      var card = vp.querySelector('.pub');
      var gap = parseFloat(getComputedStyle(vp.querySelector('.pubs__track')).columnGap) || 0;
      return card ? card.getBoundingClientRect().width + gap : vp.clientWidth * 0.8;
    }
    function update() {
      var max = vp.scrollWidth - vp.clientWidth - 2;
      prev.disabled = vp.scrollLeft <= 2;
      next.disabled = vp.scrollLeft >= max;
    }
    prev.addEventListener('click', function () { vp.scrollBy({ left: -step(), behavior: reduceMotion ? 'auto' : 'smooth' }); });
    next.addEventListener('click', function () { vp.scrollBy({ left: step(), behavior: reduceMotion ? 'auto' : 'smooth' }); });
    vp.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowRight') { e.preventDefault(); next.click(); }
      if (e.key === 'ArrowLeft') { e.preventDefault(); prev.click(); }
    });
    vp.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
    update();
  });

  /* ---------- Hero vidéo : pause, mouvement réduit ---------- */
  var heroVideo = doc.querySelector('.hero__video');
  if (heroVideo) {
    var cityBox = doc.querySelector('.hero__city');
    var cityText = cityBox && cityBox.querySelector('span');
    var cities = (heroVideo.getAttribute('data-cities') || '').split('|').filter(Boolean).map(function (c) {
      var i = c.indexOf(':'); return { t: parseFloat(c.slice(0, i)), name: c.slice(i + 1) };
    });
    if (cities.length && cityText) {
      var currentCity = cities[0].name;
      heroVideo.addEventListener('timeupdate', function () {
        var name = cities[0].name;
        cities.forEach(function (c) { if (heroVideo.currentTime >= c.t + 0.4) name = c.name; });
        if (name !== currentCity) {
          currentCity = name;
          cityBox.classList.add('is-changing');
          setTimeout(function () {
            var parts = name.split(' · ');
            var c = cityText.querySelector('.hero__city-c'), p = cityText.querySelector('.hero__city-p');
            if (c && p) { c.textContent = parts[0]; p.textContent = parts[1] || ''; } else { cityText.textContent = name; }
            cityBox.classList.remove('is-changing');
          }, 350);
        }
      });
    }
    var toggle = doc.querySelector('.hero__toggle');
    function setPaused(paused) {
      if (paused) heroVideo.pause(); else { var pr = heroVideo.play(); if (pr && pr.catch) pr.catch(function () {}); }
      if (toggle) {
        toggle.setAttribute('aria-pressed', String(paused));
        toggle.setAttribute('aria-label', paused ? L.play : L.pause);
      }
    }
    if (toggle) toggle.addEventListener('click', function () { setPaused(!heroVideo.paused); });
    /* Lecture garantie : Safari (Mac, iPhone, iPad) peut refuser la lecture automatique ;
       on relance la vidéo dès qu'elle est prête, quand elle redevient visible, et au premier geste. */
    heroVideo.muted = true;
    heroVideo.defaultMuted = true;
    heroVideo.setAttribute('playsinline', '');
    heroVideo.setAttribute('webkit-playsinline', '');
    function tryPlay() { if (heroVideo.paused) setPaused(false); }
    ['loadedmetadata', 'canplay'].forEach(function (ev) { heroVideo.addEventListener(ev, tryPlay); });
    tryPlay();
    function onGesture() { tryPlay(); if (!heroVideo.paused) ['pointerdown', 'touchstart', 'keydown', 'scroll', 'wheel'].forEach(function (ev) { window.removeEventListener(ev, onGesture); }); }
    ['pointerdown', 'touchstart', 'keydown', 'scroll', 'wheel'].forEach(function (ev) { window.addEventListener(ev, onGesture, { passive: true }); });
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) { if (entries[0].isIntersecting) tryPlay(); }).observe(heroVideo);
    }
    doc.addEventListener('visibilitychange', function () { if (!doc.hidden) tryPlay(); });
  }

  /* ---------- Contact : e-mail pré-rempli selon le projet, copie de l'adresse ---------- */
  var subjects = { acquerir: L.subjAcq, ceder: L.subjCes };
  var projet = new URLSearchParams(window.location.search).get('projet');
  if (projet && subjects[projet]) {
    doc.querySelectorAll('[data-mailto]').forEach(function (a) {
      var key = a.getAttribute('data-subject-key') || 'subject';
      a.setAttribute('href', a.getAttribute('href').replace(new RegExp('([?&])' + key + '=[^&]*'), '$1' + key + '=' + encodeURIComponent(subjects[projet] + L.subjTail)));
    });
  }
  /* ---------- E-mail : choix de la messagerie (ordinateur), mémorisé ---------- */
  var MAIL_PROVIDERS = [
    { id: 'gmail', label: 'Gmail', url: function (m) { return 'https://mail.google.com/mail/?view=cm&fs=1&to=' + m.to + '&su=' + m.subject + '&body=' + m.body; } },
    { id: 'outlook', label: 'Outlook (Microsoft 365)', url: function (m) { return 'https://outlook.office.com/mail/deeplink/compose?to=' + m.to + '&subject=' + m.subject + '&body=' + m.body; } },
    { id: 'outlookcom', label: 'Outlook.com / Hotmail', url: function (m) { return 'https://outlook.live.com/mail/0/deeplink/compose?to=' + m.to + '&subject=' + m.subject + '&body=' + m.body; } },
    { id: 'icloud', label: 'iCloud Mail', url: null },
    { id: 'yahoo', label: 'Yahoo Mail', url: function (m) { return 'https://compose.mail.yahoo.com/?to=' + m.to + '&subject=' + m.subject + '&body=' + m.body; } },
    { id: 'app', label: L.appMail, url: null }
  ];
  function parseMailto(href) {
    var q = href.split('?')[1] || '';
    var params = {};
    q.split('&').forEach(function (kv) { var i = kv.indexOf('='); if (i > 0) params[kv.slice(0, i)] = kv.slice(i + 1); });
    return { to: encodeURIComponent(href.slice(7).split('?')[0]), subject: params.subject || '', body: params.body || '' };
  }
  function storedProvider() { try { return localStorage.getItem('tg-mail-provider'); } catch (e) { return null; } }
  function storeProvider(id) { try { localStorage.setItem('tg-mail-provider', id); } catch (e) {} }
  var isApple = /Mac|iPhone|iPad|iPod/.test(navigator.platform || '') || /Mac OS X|iPhone|iPad/.test(navigator.userAgent);
  function toast(text) {
    var t = doc.createElement('div');
    t.className = 'mail-toast';
    t.setAttribute('role', 'status');
    t.textContent = text;
    doc.body.appendChild(t);
    setTimeout(function () { t.classList.add('is-out'); setTimeout(function () { t.remove(); }, 400); }, 7000);
  }
  function openWith(id, href) {
    if (id === 'icloud') {
      // iCloud Mail has no web "compose" link: Apple devices use the Mail app (iCloud account), others get icloud.com + copied address
      if (isApple) { window.location.href = href; return; }
      var addr = decodeURIComponent(parseMailto(href).to);
      var done = function () { toast(L.icloud); };
      if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(addr).then(done, done); else done();
      window.open('https://www.icloud.com/mail/', '_blank', 'noopener');
      return;
    }
    var p = MAIL_PROVIDERS.filter(function (x) { return x.id === id; })[0];
    if (!p || !p.url) { window.location.href = href; return; }
    window.open(p.url(parseMailto(href)), '_blank', 'noopener');
  }
  var isDesktop = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
  var pop = null, popFor = null;
  function closePop() { if (pop) { pop.remove(); pop = null; if (popFor) popFor.setAttribute('aria-expanded', 'false'); popFor = null; } }
  function showPop(link) {
    closePop();
    var href = link.getAttribute('href');
    var last = storedProvider();
    var to = decodeURIComponent(parseMailto(href).to);
    pop = doc.createElement('div');
    pop.className = 'mailpop';
    pop.setAttribute('role', 'dialog');
    pop.setAttribute('aria-label', L.chooseMail);
    var html = '<p class="mailpop__t">' + L.openWith + '</p><ul class="mailpop__list">';
    var ordered = MAIL_PROVIDERS.slice().sort(function (a, b) { return (b.id === last) - (a.id === last); });
    ordered.forEach(function (p) {
      html += '<li><button type="button" data-provider="' + p.id + '">' + p.label + (p.id === last ? '<small>' + L.lastUsed + '</small>' : '') + '</button></li>';
    });
    html += '</ul><button type="button" class="mailpop__copy" data-copy-pop>' + L.copyAddr + ' · ' + to + '</button>';
    html += '<label class="mailpop__remember"><input type="checkbox" checked> ' + L.remember + '</label>';
    pop.innerHTML = html;
    doc.body.appendChild(pop);
    var r = link.getBoundingClientRect();
    var w = pop.offsetWidth, h = pop.offsetHeight;
    var left = Math.min(Math.max(12, r.left), window.innerWidth - w - 12);
    var top = r.bottom + 10;
    if (top + h > window.innerHeight - 12) top = Math.max(12, r.top - h - 10);
    pop.style.left = (left + window.scrollX) + 'px';
    pop.style.top = (top + window.scrollY) + 'px';
    popFor = link; link.setAttribute('aria-expanded', 'true');
    pop.querySelectorAll('[data-provider]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var id = btn.getAttribute('data-provider');
        if (pop.querySelector('.mailpop__remember input').checked) storeProvider(id);
        closePop();
        openWith(id, href);
      });
    });
    pop.querySelector('[data-copy-pop]').addEventListener('click', function (e) {
      var b = e.currentTarget;
      var done = function () { b.textContent = L.copied; };
      if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(to).then(done, done); else done();
    });
    var first = pop.querySelector('[data-provider]'); if (first) first.focus();
  }
  doc.querySelectorAll('a[href^="mailto:"]').forEach(function (link) {
    link.setAttribute('aria-haspopup', 'dialog');
    link.addEventListener('click', function (e) {
      if (!isDesktop) return; // phones: the mail app opens directly
      e.preventDefault();
      var last = storedProvider();
      if (last && !e.altKey) { openWith(last, link.getAttribute('href')); return; }
      showPop(link);
    });
    link.addEventListener('contextmenu', function () {}); // keep native "copy email address"
  });
  doc.addEventListener('click', function (e) { if (pop && !pop.contains(e.target) && !(popFor && popFor.contains(e.target))) closePop(); });
  doc.addEventListener('keydown', function (e) { if (e.key === 'Escape' && pop) { var f = popFor; closePop(); if (f) f.focus(); } });
  window.addEventListener('resize', closePop);
  // "Changer de messagerie" : forget the stored choice
  doc.querySelectorAll('[data-mail-reset]').forEach(function (btn) {
    btn.addEventListener('click', function () { try { localStorage.removeItem('tg-mail-provider'); } catch (e) {} btn.hidden = true; });
    if (!storedProvider()) btn.hidden = true;
  });

  doc.querySelectorAll('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var value = btn.getAttribute('data-copy');
      var msg = doc.querySelector('[data-copy-msg]');
      function done(ok) {
        if (!msg) return;
        msg.textContent = ok ? L.copied + ' : ' + value : L.addr + ' : ' + value;
        msg.classList.toggle('is-ok', ok);
      }
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(value).then(function () { done(true); }, function () { done(false); });
      } else { done(false); }
    });
  });

  /* ---------- Bandeau d'information cookies ---------- */
  (function () {
    var KEY = 'tg-cookie-notice';
    try { if (localStorage.getItem(KEY)) return; } catch (e) { return; }
    var lang = (doc.documentElement.lang || 'fr').slice(0, 2);
    var T = {
      fr: ['Cookies', 'Ce site n’utilise aucun cookie de suivi ni de statistiques. Seules des préférences techniques sont enregistrées sur votre appareil.', 'En savoir plus', 'J’ai compris'],
      en: ['Cookies', 'This website uses no tracking or analytics cookies. Only technical preferences are stored on your device.', 'Learn more', 'Got it'],
      de: ['Cookies', 'Diese Website verwendet keine Tracking- oder Statistik-Cookies. Auf Ihrem Gerät werden nur technische Einstellungen gespeichert.', 'Mehr erfahren', 'Verstanden']
    }[lang] || null;
    if (!T) return;
    var box = doc.createElement('div');
    box.className = 'cookie-notice';
    box.setAttribute('role', 'region');
    box.setAttribute('aria-label', T[0]);
    box.innerHTML = '<strong>' + T[0] + '</strong><p>' + T[1] + '</p><div class="cookie-notice__actions"><button type="button" class="btn btn--sm">' + T[3] + '</button><a href="confidentialite.html#cookies">' + T[2] + '</a></div>';
    doc.body.appendChild(box);
    box.querySelector('button').addEventListener('click', function () {
      try { localStorage.setItem(KEY, '1'); } catch (e) {}
      box.remove();
    });
  })();

  /* ---------- Year ---------- */
  var y = doc.querySelector('[data-year]');
  if (y) y.textContent = new Date().getFullYear();
})();
