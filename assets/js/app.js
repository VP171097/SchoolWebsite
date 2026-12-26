(() => {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* Mobile menu */
  const menuBtn = $('.menu-btn'), nav = $('#nav');
  if (menuBtn && nav) {
    const set = (open) => {
      nav.classList.toggle('open', open);
      menuBtn.setAttribute('aria-expanded', String(open));
      menuBtn.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
      menuBtn.innerHTML = '<svg class="ic"><use href="#' + (open ? 'i-close' : 'i-menu') + '"/></svg>';
    };
    menuBtn.addEventListener('click', () => set(!nav.classList.contains('open')));
    nav.addEventListener('click', (e) => { if (e.target.closest('a')) set(false); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') set(false); });
  }

  /* Hero: a school day, scrubbed with a slider */
  const stage = $('#stage');
  if (stage) {
    const range = $('#dayRange'), timeEl = $('#dayTime'), titleEl = $('#dayTitle'), textEl = $('#dayText');
    const sun = $('#sun'), bus = $('#bus'), hh = $('#hh'), mh = $('#mh');
    const START = 7 * 60 + 30, SPAN = 390;
    let day = [];
    try { day = JSON.parse(stage.dataset.day).map(d => { const [h, m] = d.t.split(':').map(Number); return { ...d, m: h * 60 + m }; }); } catch (e) {}

    const hex = (h) => [1, 3, 5].map(i => parseInt(h.slice(i, i + 2), 16));
    const mix = (a, b, t) => '#' + hex(a).map((v, i) => Math.round(v + (hex(b)[i] - v) * t).toString(16).padStart(2, '0')).join('');
    const SKY = [
      [0,    '#a9cfff', '#ffe0b3'],
      [0.25, '#6db3ff', '#d6ecff'],
      [0.55, '#4f9cff', '#cfe8ff'],
      [0.85, '#74a9f0', '#ffe3b8'],
      [1,    '#8fa6e8', '#ffd0a0'],
    ];
    const sky = (u) => {
      let i = 0; while (i < SKY.length - 2 && u > SKY[i + 1][0]) i++;
      const [u0, t0, b0] = SKY[i], [u1, t1, b1] = SKY[i + 1];
      const k = Math.min(1, Math.max(0, (u - u0) / (u1 - u0)));
      return [mix(t0, t1, k), mix(b0, b1, k)];
    };
    const fmt = (m) => { const h = Math.floor(m / 60), mm = String(m % 60).padStart(2, '0'); return ((h + 11) % 12 + 1) + ':' + mm + ' ' + (h < 12 ? 'am' : 'pm'); };
    const ease = (t) => t < .5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2;
    let lastTitle = '';

    const render = (v) => {
      const u = v / SPAN, m = START + v;
      const [top, bot] = sky(u);
      stage.style.setProperty('--sky-top', top);
      stage.style.setProperty('--sky-bot', bot);
      sun.setAttribute('transform', `translate(${70 + u * 580} ${310 - Math.sin(u * Math.PI) * 235})`);
      mh.setAttribute('transform', `rotate(${(m % 60) * 6} 360 236)`);
      hh.setAttribute('transform', `rotate(${((m / 60) % 12) * 30} 360 236)`);
      // Bus drives in at the start of the day and out at the end.
      const bx = v < 40 ? -260 + ease(v / 40) * 300 : v > 345 ? 40 + ease((v - 345) / 45) * 860 : 40;
      bus.setAttribute('transform', `translate(${bx} 538)`);
      timeEl.textContent = fmt(m);
      range.style.setProperty('--p', (u * 100) + '%');
      range.setAttribute('aria-valuetext', fmt(m));
      let cur = day[0];
      for (const d of day) if (d.m <= m) cur = d;
      if (cur && cur.title !== lastTitle) { lastTitle = cur.title; titleEl.textContent = cur.title; textEl.textContent = cur.text; }
    };

    let userTouched = false;
    ['pointerdown', 'keydown', 'input'].forEach(ev => range.addEventListener(ev, () => { userTouched = true; }, { once: true }));
    range.addEventListener('input', () => render(+range.value));

    render(0);
    if (!reduced) {
      // One opening moment: the bus arrives and the morning gets going.
      const target = 120, dur = 3200, t0 = performance.now();
      const tick = (now) => {
        if (userTouched) return;
        const k = Math.min(1, (now - t0) / dur), v = Math.round(ease(k) * target / 5) * 5;
        range.value = v; render(v);
        if (k < 1) requestAnimationFrame(tick);
      };
      setTimeout(() => requestAnimationFrame(tick), 500);
    } else { range.value = 120; render(120); }
  }

  /* Parent app preview */
  const phone = $('#phone');
  if (phone) {
    $$('.tabbar button', phone).forEach(b => b.addEventListener('click', () => {
      phone.dataset.screen = b.dataset.go;
      $$('.tabbar button', phone).forEach(x => x.setAttribute('aria-selected', String(x === b)));
    }));
  }

  /* Enquiry forms */
  $$('form[data-enquiry]').forEach(form => {
    const status = $('[data-status]', form), btn = $('button[type=submit]', form);
    const clear = () => { $$('.field.bad', form).forEach(f => f.classList.remove('bad')); $$('[data-err]', form).forEach(p => p.textContent = ''); status.textContent = ''; status.className = 'form-status full'; };
    const showErrors = (errs) => Object.entries(errs).forEach(([k, msg]) => {
      const p = $('[data-err="' + k + '"]', form); if (p) { p.textContent = msg; p.closest('.field').classList.add('bad'); }
    });
    form.addEventListener('submit', async (e) => {
      e.preventDefault(); clear();
      const f = form.elements, errs = {};
      const phone = f.phone.value.replace(/\D/g, '').replace(/^(91|0)(?=\d{10}$)/, '');
      if (f.parent_name.value.trim().length < 2) errs.parent_name = 'Enter the parent or guardian name.';
      if (!/^[6-9]\d{9}$/.test(phone)) errs.phone = 'Enter a 10-digit mobile number.';
      if (!f.class_applying.value) errs.class_applying = 'Choose the class you are applying for.';
      if (Object.keys(errs).length) {
        showErrors(errs); const first = $('.field.bad input, .field.bad select', form); first && first.focus();
        status.className = 'form-status full bad'; status.textContent = 'Please fix the highlighted fields.'; return;
      }
      btn.disabled = true; const label = btn.textContent; btn.textContent = 'Sending…';
      try {
        const res = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
        const data = await res.json().catch(() => ({}));
        if (data.ok) {
          form.reset();
          status.className = 'form-status full ok'; status.textContent = data.message || 'Thank you. We will call you soon.';
          status.scrollIntoView({ block: 'nearest', behavior: reduced ? 'auto' : 'smooth' });
        } else {
          if (data.errors) showErrors(data.errors);
          status.className = 'form-status full bad'; status.textContent = data.error || 'Something went wrong. Please call the school office.';
        }
      } catch (err) {
        status.className = 'form-status full bad'; status.textContent = 'We could not reach the server. Check your connection or call the school office.';
      } finally { btn.disabled = false; btn.textContent = label; }
    });
  });

  /* Installable app shell */
  if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost')) {
    addEventListener('load', () => navigator.serviceWorker.register('sw.js').catch(() => {}));
  }

  /* Welcome popup: once per visit, closes with X, Esc, "Maybe later" or a click outside */
  (() => {
    const box = document.getElementById('promo'); if (!box) return;
    try { if (sessionStorage.getItem('promoSeen')) return; } catch (e) {}
    let opener = null;
    const close = () => { box.classList.remove('on'); setTimeout(() => { box.hidden = true; }, 250); try { sessionStorage.setItem('promoSeen', '1'); } catch (e) {} document.removeEventListener('keydown', onKey); if (opener && opener.focus) opener.focus(); };
    const onKey = (ev) => { if (ev.key === 'Escape') close(); };
    setTimeout(() => {
      opener = document.activeElement; box.hidden = false; requestAnimationFrame(() => box.classList.add('on'));
      document.addEventListener('keydown', onKey); const x = box.querySelector('.promo-x'); if (x) x.focus();
    }, 1200);
    box.addEventListener('click', (ev) => { if (ev.target === box || ev.target.closest('[data-promo-close]')) close(); });
    box.querySelector('.promo-cta').addEventListener('click', () => { try { sessionStorage.setItem('promoSeen', '1'); } catch (e) {} });
  })();
})();
