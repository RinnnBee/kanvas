(() => {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const KK = window.KK, body = document.body;
  const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const wide = matchMedia('(min-width:901px) and (min-height:521px)');
  const esc = s => String(s).replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';');
  const modal = () => body.classList.contains('menu-open') || body.classList.contains('drawer-open') || $$('.gate').some(g => !g.hidden && !g.classList.contains('out'));

  /* ingat posisi saat refresh, kembali, atau ganti bahasa; membuka halaman lewat tautan tetap mulai dari awal */
  const query = new URLSearchParams(location.search); query.delete('lang');
  const spot = 'kk_pos:' + location.pathname.replace(/index\.php$/, '') + '?' + query;
  const store = { get: k => { try { return sessionStorage.getItem(k); } catch { return null; } }, set: (k, v) => { try { v === null ? sessionStorage.removeItem(k) : sessionStorage.setItem(k, v); } catch { /* penyimpanan dimatikan */ } } };
  const how = performance.getEntriesByType('navigation')[0]?.type;
  let keep = store.get('kk_lang_switch') || how === 'reload' || how === 'back_forward' ? JSON.parse(store.get(spot) || 'null') : null;
  store.set('kk_lang_switch', null);
  const saved = {};
  let switching = false;
  $('.lang')?.addEventListener('click', e => { if (e.ctrlKey || e.metaKey || e.shiftKey) return; switching = true; store.set('kk_lang_switch', '1'); });
  addEventListener('pageswap', e => { if (!switching || calm) e.viewTransition?.skipTransition(); });
  addEventListener('pageshow', () => { switching = false; });
  addEventListener('pagehide', () => { const o = { y: scrollY }; for (const k in saved) o[k] = saved[k](); store.set(spot, JSON.stringify(o)); });
  history.scrollRestoration = 'manual';
  ['wheel', 'touchstart', 'pointerdown', 'keydown'].forEach(n => addEventListener(n, () => { keep = null; }, { passive: true, capture: true }));
  const settle = () => {
    if (!keep) return;
    const s = !wide.matches && keep.at && $$('.track>section')[keep.at[0]];
    scrollTo({ top: s ? s.getBoundingClientRect().top + scrollY + keep.at[1] * s.offsetHeight : keep.y, behavior: 'instant' });
  };

  /* kursor lingkaran */
  const cur = $('.cursor');
  if (matchMedia('(hover:hover) and (pointer:fine)').matches) {
    /* pointer bawaan disembunyikan begitu lingkaran tahu posisinya; posisi terakhir dibawa ke halaman berikutnya */
    const root = document.documentElement;
    let at = store.get('kk_cursor');
    const put = () => { cur.style.transform = `translate(${at})`; root.classList.add('ring'); };
    if (at) put(); else cur.classList.add('away');
    addEventListener('pointermove', e => {
      if (e.pointerType === 'touch') return;
      at = `${e.clientX}px,${e.clientY}px`; put();
      cur.classList.remove('away');
      cur.classList.toggle('big', !!e.target.closest?.('a,button,label'));
    }, { passive: true });
    root.addEventListener('mouseleave', () => cur.classList.add('away'));
    addEventListener('pagehide', () => { if (at) store.set('kk_cursor', at); });
  }

  /* kunci fokus di dalam dialog */
  let back = null;
  const trap = (box, e) => {
    if (e.key !== 'Tab') return;
    const f = $$('a[href],button:not(:disabled),input:not([type=hidden]),textarea', box).filter(x => x.offsetWidth);
    if (!f.length) return;
    const a = f[0], z = f[f.length - 1];
    if (!box.contains(document.activeElement)) { e.preventDefault(); a.focus(); }
    else if (e.shiftKey && document.activeElement === a) { e.preventDefault(); z.focus(); }
    else if (!e.shiftKey && document.activeElement === z) { e.preventDefault(); a.focus(); }
  };

  /* menu */
  const burger = $('[data-menu]'), menu = $('#menu'), openLabel = burger.getAttribute('aria-label');
  const setMenu = on => {
    body.classList.toggle('menu-open', on);
    menu.inert = !on; $('#main').inert = on;
    burger.setAttribute('aria-expanded', on);
    burger.setAttribute('aria-label', on ? burger.dataset.close : openLabel);
  };
  burger.onclick = () => setMenu(!body.classList.contains('menu-open'));

  /* panel samping */
  const openDrawer = id => {
    back = document.activeElement;
    const d = $('#' + id); d.inert = false; d.classList.add('on'); body.classList.add('drawer-open');
    setTimeout(() => $('.x', d).focus(), 60);
  };
  const shut = () => {
    $$('.drawer.on').forEach(d => { d.classList.remove('on'); d.inert = true; });
    body.classList.remove('drawer-open'); back?.focus(); back = null;
  };
  $('[data-cart]').onclick = () => openDrawer('cart');
  $$('[data-drawer]').forEach(b => b.onclick = () => openDrawer(b.dataset.drawer));
  $$('[data-shut],[data-veil]').forEach(b => b.onclick = shut);
  addEventListener('keydown', e => {
    if (e.key === 'Escape') { shutNews(); if (body.classList.contains('drawer-open')) shut(); else if (body.classList.contains('menu-open')) { setMenu(false); burger.focus(); } }
    const box = $('.drawer.on') || $$('.gate').find(g => !g.hidden && !g.classList.contains('out'));
    if (box) trap(box, e);
  });

  /* sambutan: pilih bahasa */
  const gate = $('.gate:not(.news)');
  if (gate) {
    $('[data-gate]', gate).focus({ preventScroll: true });
    $$('[data-gate]', gate).forEach(b => b.onclick = () => {
      document.cookie = `kk_lang=${b.dataset.gate};path=${KK.base};max-age=31536000;samesite=lax`;
      if (b.dataset.gate !== document.documentElement.lang) location.reload();
      else gate.classList.add('out');
    });
  }

  /* newsletter: sekali saja, setelah pengunjung mulai menjelajah */
  const news = $('#news');
  const seen = () => { try { return localStorage.getItem('kk_news'); } catch { return '1'; } };
  function shutNews() { if (news && !news.hidden) { news.classList.add('out'); setTimeout(() => { news.hidden = true; }, 700); } }
  const offerNews = () => {
    if (!news || !news.hidden || seen() || modal()) return;
    try { localStorage.setItem('kk_news', '1'); } catch {}
    news.hidden = false; $('input', news).focus({ preventScroll: true });
  };
  $$('[data-news-close]').forEach(b => b.onclick = shutNews);

  /* permintaan ke server */
  const send = async (path, data) => {
    data.set('csrf', KK.csrf);
    const r = await fetch(KK.base + 'api/' + path + '.php', { method: 'POST', body: data });
    return [r.ok, await r.json()];
  };
  const toast = m => { const t = $('.toast'); t.textContent = m; t.classList.add('on'); clearTimeout(toast.t); toast.t = setTimeout(() => t.classList.remove('on'), 2600); };

  $$('[data-form]').forEach(f => f.onsubmit = async e => {
    e.preventDefault();
    const btn = $('button.btn', f), msg = $('.form-msg', f);
    $$('em', f).forEach(x => x.remove()); $$('[aria-invalid]', f).forEach(x => x.removeAttribute('aria-invalid')); msg.textContent = '';
    btn.disabled = true;
    try {
      const [ok, d] = await send(f.dataset.form, new FormData(f));
      if (ok) { f.reset(); msg.textContent = d.ok; }
      else if (d.errors) {
        Object.entries(d.errors).forEach(([k, v], i) => {
          const inp = f.elements[k]; inp.setAttribute('aria-invalid', 'true');
          const em = document.createElement('em'); em.id = `er-${f.dataset.form}-${k}`; em.textContent = v; inp.setAttribute('aria-describedby', em.id);
          inp.closest('label').append(em); if (!i) inp.focus();
        });
      } else msg.textContent = d.error;
    } catch { msg.textContent = KK.t.err_net; }
    btn.disabled = false;
  });

  /* bayar simulasi: jeda singkat seolah pembayaran sedang dicek */
  $('[data-pay]')?.addEventListener('submit', e => {
    e.preventDefault();
    const f = e.currentTarget, b = $('button', f);
    if (b.disabled) return;
    b.disabled = true; b.textContent = f.dataset.wait; b.classList.add('busy');
    setTimeout(() => f.submit(), 1500);
  });

  /* keranjang */
  const draw = c => {
    $$('[data-count]').forEach(x => x.textContent = c.count);
    $('[data-ship]').textContent = c.shipping_text; $('[data-total]').textContent = c.total_text;
    const go = $('[data-checkout]'); go.classList.toggle('off', !c.count); go.toggleAttribute('inert', !c.count);
    $('[data-items]').innerHTML = c.items.length ? c.items.map(i => `<div class="ci"><img src="${esc(i.image)}" alt=""><div><b><a href="${esc(i.url)}">${esc(i.title)}</a></b><small>${esc(i.artist)}, ${esc(i.size)}</small><br><span class="mini"><button type="button" data-set="${i.id}" data-qty="${i.qty - 1}" aria-label="${esc(KK.t.less)}: ${esc(i.title)}">−</button><span>${i.qty}</span><button type="button" data-set="${i.id}" data-qty="${i.qty + 1}" aria-label="${esc(KK.t.more)}: ${esc(i.title)}"${i.qty >= i.max ? ' disabled style="opacity:.3"' : ''}>+</button></span></div><div><b>${esc(i.line)}</b><button class="rm" type="button" data-set="${i.id}" data-qty="0" aria-label="${esc(KK.t.remove)}: ${esc(i.title)}">${esc(KK.t.remove)}</button></div></div>`).join('') : `<p>${esc(KK.t.cart_empty)}</p>`;
  };
  const cartPost = async (id, qty, action) => {
    const d = new FormData(); d.set('id', id); d.set('qty', qty); d.set('action', action);
    try { const [ok, c] = await send('cart', d); if (!ok) { toast(c.error); return false; } draw(c); return true; } catch { toast(KK.t.err_net); return false; }
  };
  fetch(KK.base + 'api/cart.php').then(r => r.json()).then(draw).catch(() => {});
  $('[data-items]').onclick = async e => { const b = e.target.closest('[data-set]'); if (b && await cartPost(b.dataset.set, b.dataset.qty, 'set')) $('#cart .x').focus(); };
  const add = $('[data-add]');
  if (add) {
    const n = add.elements.qty, fix = v => Math.max(1, Math.min(+n.dataset.max, parseInt(v, 10) || 1));
    $$('[data-step]', add).forEach(b => b.onclick = () => { n.value = fix(+n.value + +b.dataset.step); });
    n.onchange = () => { n.value = fix(n.value); };
    add.onsubmit = async e => { e.preventDefault(); if (await cartPost(add.elements.id.value, fix(n.value), 'add')) { toast(KK.t.added); openDrawer('cart'); } };
  }

  /* kata raksasa selalu muat */
  const fit = () => $$('[data-fit]').forEach(x => {
    x.style.fontSize = '';
    const max = innerWidth * (wide.matches ? .64 : .9);
    if (x.scrollWidth > max) x.style.fontSize = parseFloat(getComputedStyle(x).fontSize) * max / x.scrollWidth + 'px';
  });
  document.fonts.ready.then(fit); addEventListener('resize', fit);

  /* muncul saat terlihat */
  const io = new IntersectionObserver(es => es.forEach(x => { if (x.isIntersecting) { x.target.classList.add('in'); io.unobserve(x.target); } }), { threshold: .12 });
  $$('.reveal').forEach(x => io.observe(x));

  /* panggung geser ke samping */
  const track = $('.track');
  if (track) {
    const bar = $('.progress i'), pars = $$('[data-par]');
    let x = 0, to = 0, max = 0, raf = 0, moved = 0, last = 0;
    /* teks masuk dan keluar: judul per huruf, sisanya per blok */
    const units = [];
    const split = box => {
      const walk = document.createTreeWalker(box, NodeFilter.SHOW_TEXT), texts = [], chars = [];
      while (walk.nextNode()) if (walk.currentNode.data.trim()) texts.push(walk.currentNode);
      texts.forEach(t => {
        const sr = document.createElement('span'), show = document.createElement('span');
        sr.className = 'sr'; sr.textContent = t.data.trim() + ' '; show.setAttribute('aria-hidden', 'true');
        t.data.trim().split(/\s+/).forEach((word, n) => {
          if (n) show.append(' ');
          const w = document.createElement('span'); w.className = 'w';
          [...word].forEach(ch => { const c = document.createElement('span'); c.className = 'c'; c.textContent = ch; c.style.setProperty('--i', chars.length); chars.push(c); w.append(c); });
          show.append(w);
        });
        t.replaceWith(sr, show);
      });
      return chars;
    };
    const heads = $$('h1,h2:not(.sub),.mix .t2,.behind', track);
    if (!calm) {
      heads.forEach(h => {
        if (h.matches('.behind')) return split(h).forEach(c => units.push({ el: c, near: .12, far: .95 }));
        const rows = $$('.ln', h);
        (rows.length ? rows : [h]).forEach((r, n) => { split(r).forEach((c, i) => c.style.setProperty('--i', i + n * 4)); units.push({ el: r, near: .22, far: .84 }); });
      });
      $$('.hero-copy .btn,.hint,.tag,.script,.s-text p,.s-text .btn,.s-wines h3,.s-wines article p,.s-wines .btn,.cap,.s-how li,.s-last>.btn,.sub,.cost,.desc,.spec2', track).forEach(b => {
        b.classList.add('fx');
        const n = [...b.parentElement.children].filter(k => k.matches('.fx')).length - 1;
        b.style.setProperty('--d', .12 + n * .09 + 's'); units.push({ el: b, near: .22, far: b.closest('.duo') ? .95 : .84 });
      });
    }
    heads.forEach(h => h.classList.add('split'));
    /* halaman dibuka dari awal: teks pembuka ikut animasi masuk */
    if (!keep) units.forEach(u => { u.el.classList.add('fx-pre'); u.s = 'fx-pre'; });
    /* posisi disimpan sebagai bagian ke-berapa dan seberapa jauh, karena lebar teks tiap bahasa berbeda */
    const parts = $$(':scope>section', track);
    saved.at = () => {
      const pos = p => wide.matches ? p.offsetLeft - x : p.getBoundingClientRect().top, size = p => wide.matches ? p.offsetWidth : p.offsetHeight;
      const n = Math.max(0, parts.findLastIndex(p => pos(p) <= 1));
      return [n, -pos(parts[n]) / size(parts[n])];
    };
    const place = () => { const o = track.getBoundingClientRect().left; units.forEach(u => { const r = u.el.getBoundingClientRect(); u.l = r.left - o; u.r = r.right - o; }); };
    const stageText = () => {
      const w = innerWidth, end = (max - x) * .6;
      units.forEach(u => {
        /* di awal dan akhir halaman batasnya menutup, supaya tidak ada teks yang tertinggal tersembunyi */
        const lo = 77 + Math.min(u.near * w, x * .6, end), hi = w - Math.min((1 - u.far) * w, end);
        const s = u.r - x < lo ? 'fx-out' : u.l - x > hi ? 'fx-pre' : '';
        if (s !== u.s) { u.el.classList.remove('fx-out', 'fx-pre'); if (s) u.el.classList.add(s); u.s = s; }
      });
    };
    const measure = () => { max = wide.matches ? Math.max(0, track.scrollWidth - innerWidth) : 0; to = Math.min(to, max); if (wide.matches && keep?.at) { const p = parts[keep.at[0]]; if (p) x = to = Math.max(0, Math.min(max, p.offsetLeft + keep.at[1] * p.offsetWidth)); } if (!wide.matches) { x = to = 0; track.style.transform = ''; pars.forEach(p => p.style.transform = ''); } else { place(); kick(); } };
    const paint = now => {
      const dt = Math.min(100, now - last || 16); last = now;
      x += (to - x) * (calm ? 1 : 1 - Math.exp(-dt / 143)); if (Math.abs(to - x) < .3) x = to;
      track.style.transform = `translate3d(${-x}px,0,0)`;
      bar.style.transform = `scaleX(${max ? x / max : 0})`;
      if (!calm) pars.forEach(p => { const r = p.parentElement.getBoundingClientRect(); if (r.right > -50 && r.left < innerWidth + 50) p.style.transform = `translateX(${(r.left + r.width / 2 - innerWidth / 2) * -.07}px) scale(1.14)`; });
      stageText();
      raf = x === to ? 0 : requestAnimationFrame(paint);
      if (x > innerWidth * .55) offerNews();
    };
    const kick = () => { if (!raf) { last = 0; raf = requestAnimationFrame(paint); } };
    const go = v => { to = Math.max(0, Math.min(max, v)); kick(); };
    addEventListener('wheel', e => {
      if (!wide.matches || modal() || e.ctrlKey) return;
      e.preventDefault(); const k = e.deltaMode === 1 ? 32 : 1; go(to + (Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : e.deltaY) * k * 1.15);
    }, { passive: false });
    addEventListener('keydown', e => {
      if (!wide.matches || modal() || e.target.matches('input,textarea')) return;
      const s = innerWidth * .5, m = { ArrowRight: to + s, ArrowDown: to + s, PageDown: to + s * 1.7, ArrowLeft: to - s, ArrowUp: to - s, PageUp: to - s * 1.7, Home: 0, End: max };
      if (e.key in m) { e.preventDefault(); go(m[e.key]); }
    });
    let d = null;
    track.addEventListener('pointerdown', e => { moved = 0; if (wide.matches && e.button === 0 && !e.target.closest('input,button')) d = { x: e.clientX, to }; });
    addEventListener('pointermove', e => { if (!d) return; moved = Math.abs(e.clientX - d.x); if (moved > 6) { track.classList.add('drag'); go(d.to - (e.clientX - d.x) * 1.5); } });
    const end = () => { d = null; track.classList.remove('drag'); };
    addEventListener('pointerup', end); addEventListener('pointercancel', end);
    track.addEventListener('dragstart', e => e.preventDefault());
    track.addEventListener('click', e => { if (moved > 6) { e.preventDefault(); e.stopPropagation(); } }, true);
    track.addEventListener('focusin', e => {
      $('#main').scrollLeft = 0; body.scrollLeft = 0; document.documentElement.scrollLeft = 0;
      if (!wide.matches || !e.target.matches(':focus-visible')) return;
      const r = e.target.getBoundingClientRect(); if (r.left < 100 || r.right > innerWidth - 40) go(x + r.left - innerWidth * .4);
    });
    wide.addEventListener('change', measure); addEventListener('resize', measure); addEventListener('load', measure); new ResizeObserver(measure).observe(track); document.fonts.ready.then(measure); measure();
  }
  if (!track || !wide.matches) addEventListener('scroll', () => { if (scrollY > innerHeight * .8) offerNews(); }, { passive: true });

  /* slider karya */
  const sl = $('[data-slider]');
  if (sl) {
    const s = $$('.slide', sl), now = $('[data-now]', sl), fill = $('.count b', sl);
    let i = 0, lock = 0;
    const show = n => {
      const old = i; i = (n + s.length) % s.length;
      s.forEach((x, k) => { x.classList.toggle('on', k === i); x.classList.toggle('was', k === old && k !== i); x.inert = k !== i; });
      now.textContent = String(i + 1).padStart(2, '0'); fill.style.width = (i + 1) / s.length * 100 + '%';
    };
    show(keep?.slide || 0); saved.slide = () => i;
    $('[data-prev]', sl).onclick = () => show(i - 1); $('[data-next]', sl).onclick = () => show(i + 1);
    addEventListener('wheel', e => { if (modal() || !wide.matches || Date.now() < lock || Math.abs(e.deltaY) + Math.abs(e.deltaX) < 8) return; lock = Date.now() + 850; show(i + (e.deltaY + e.deltaX > 0 ? 1 : -1)); }, { passive: true });
    addEventListener('keydown', e => { if (modal()) return; if (e.key === 'ArrowRight') show(i + 1); if (e.key === 'ArrowLeft') show(i - 1); });
    let px = null, drag = 0;
    sl.addEventListener('pointerdown', e => { px = e.clientX; drag = 0; });
    addEventListener('pointerup', e => { if (px === null) return; drag = e.clientX - px; px = null; if (Math.abs(drag) > 60) show(i + (drag < 0 ? 1 : -1)); });
    sl.addEventListener('dragstart', e => e.preventDefault());
    sl.addEventListener('click', e => { if (Math.abs(drag) > 10) { e.preventDefault(); e.stopPropagation(); drag = 0; } }, true);
  }

  /* di layar kecil gambar dimuat bertahap, jadi posisinya dipaskan lagi setiap tinggi halaman berubah */
  if (keep) { if (!wide.matches) $$('.track img').forEach(m => { m.loading = 'eager'; }); settle(); addEventListener('load', settle); new ResizeObserver(settle).observe(body); }
})();
