const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];

/* الهيدر: يستخبى وإنت نازل ويرجع وإنت طالع */
const head = $('.top'), menu = $('#menu'), burger = $('#burger'), mega = $('#mega'), cats = $('#cats'), dlg = $('#search');
const setMenu = o => { menu.classList.toggle('open', o); burger.setAttribute('aria-expanded', o); document.documentElement.style.overflow = o ? 'hidden' : ''; };
burger.addEventListener('click', () => setMenu(!menu.classList.contains('open')));
menu.addEventListener('click', e => { if (e.target.closest('a')) setMenu(false); });
const setMega = o => { mega.hidden = !o; cats.setAttribute('aria-expanded', o); };
cats.addEventListener('click', e => { e.stopPropagation(); setMega(mega.hidden); });
document.addEventListener('click', e => { if (!mega.hidden && (!mega.contains(e.target) || e.target.closest('a'))) setMega(false); });
addEventListener('keydown', e => { if (e.key === 'Escape') { setMega(false); setMenu(false); } });
let py = scrollY; addEventListener('scroll', () => { const y = scrollY; head.classList.toggle('stuck', y > 30); if (Math.abs(y - py) < 8) return; if (!mega.hidden) setMega(false); head.classList.toggle('away', y > py && y > 260 && !menu.classList.contains('open')); py = y; }, { passive: true });

const EN = document.documentElement.lang === 'en', tx = (a, b) => EN ? b : a;
/* البحث */
const box = $('input', dlg), res = $('.res', dlg); let sid, turn = 0;
$('#find').addEventListener('click', () => { setMenu(false); dlg.showModal(); box.focus(); });
$('[value=close]', dlg).addEventListener('click', () => dlg.close()); dlg.addEventListener('click', e => { if (e.target === dlg || e.target.closest('.res a')) dlg.close(); });
box.addEventListener('input', () => { clearTimeout(sid); const q = box.value.trim(), me = ++turn; if (!q) { res.textContent = ''; return; }
  sid = setTimeout(async () => { let l = []; try { l = await (window.localSearch ? localSearch(q) : fetch((EN ? '/en' : '') + '/search.json?q=' + encodeURIComponent(q)).then(r => r.json())); } catch { return; } if (me !== turn) return; res.textContent = '';
    for (const p of l) res.append(row(p));
    if (!l.length) { const t = document.createElement('p'); t.textContent = tx('مفيش نتيجة. جرّب كلمة تانية، أو اسألنا على واتساب.', 'No results. Try another word, or ask us on WhatsApp.'); res.append(t); } }, 180); });

/* عدّاد مجمّع للداشبورد */
const pid = document.body.dataset.pid || 0, hit = (k, p = pid) => { if (!window.localSearch) navigator.sendBeacon?.('/hit', new URLSearchParams({ k, p })); };
if (pid) hit('view'); try { if (!sessionStorage.v) { sessionStorage.v = 1; hit('visit'); } } catch {}
document.addEventListener('click', e => { const a = e.target.closest('[data-hit]'); if (a) hit(a.dataset.hit, a.dataset.pid || pid); });

/* اختياراتي: الأكواد بس بتتحفظ على جهاز الزائر، والاسم والسعر بييجوا من الموقع */
const picked = $('#picked'), likes = $('#likes'), list = $('.res', picked), send = $('.wa', picked);
let mine = []; try { mine = JSON.parse(localStorage.likes || '[]').filter(c => /^[A-Z]{1,4}-\d+$/.test(c)).slice(0, 40); } catch {}
const mark = () => { $$('[data-like]').forEach(b => b.setAttribute('aria-pressed', mine.includes(b.dataset.like))); const n = $('b', likes); n.hidden = !mine.length; n.textContent = mine.length; };
const keep = c => { mine = mine.includes(c) ? mine.filter(x => x !== c) : [...mine, c].slice(-40); try { localStorage.likes = JSON.stringify(mine); } catch {} mark(); };
const row = p => { const a = document.createElement('a'), t = document.createElement('span'), b = document.createElement('b'); a.href = p.href || '/p/' + p.code; if (p.img) { const i = new Image(); i.src = p.img; i.alt = ''; a.append(i); } b.textContent = p.name; t.append(b, p.price + tx('، ', ', ') + p.code); a.append(t); return a; };
const showMine = async () => { let l = []; if (mine.length) try { l = window.localPick ? localPick(mine) : await fetch((EN ? '/en' : '') + '/search.json?codes=' + mine.join()).then(r => r.json()); } catch { list.textContent = tx('النت وقف. جرّب تاني.', 'Connection lost. Try again.'); return; }
  list.textContent = ''; $('.none2', picked).hidden = !!l.length; send.hidden = !l.length;
  l.forEach(p => { const d = document.createElement('div'), x = document.createElement('button'); x.type = 'button'; x.textContent = '×'; x.setAttribute('aria-label', tx('شيل ', 'Remove ') + p.name); x.addEventListener('click', () => { keep(p.code); showMine(); }); d.append(row(p), x); list.append(d); });
  send.href = `https://wa.me/${picked.dataset.wa}?text=${encodeURIComponent([tx('أهلاً، عاجبني الموديلات دي وعايز تفاصيلها:', 'Hello, I like these models and would like details:'), ...l.map(p => `- ${p.name} (${p.code})`)].join('\n'))}`; };
likes.addEventListener('click', () => { setMenu(false); picked.showModal(); showMine(); });
picked.addEventListener('click', e => { if (e.target === picked || e.target.closest('[value=close], .res a')) picked.close(); });
document.addEventListener('click', e => { const b = e.target.closest('[data-like]'); if (b) { e.preventDefault(); keep(b.dataset.like); } });
addEventListener('pageshow', e => { if (e.persisted) { try { mine = JSON.parse(localStorage.likes || '[]'); } catch {} mark(); } }); mark();

/* صور المنتج: أسهم، وعدّاد، وتكبير ملو الشاشة */
const step = (g, d) => g.scrollBy({ left: d * g.clientWidth * (EN ? 1 : -1), behavior: 'smooth' });
let zoom;
const openZoom = (ims, at) => {
  if (!zoom) { zoom = document.createElement('dialog'); zoom.id = 'zoom'; zoom.setAttribute('aria-label', tx('الصورة مكبّرة', 'Enlarged photo')); zoom.innerHTML = `<button type="button" aria-label="${tx('اقفل', 'Close')}">×</button><p></p><div class="rail" tabindex="0"></div>`; document.body.append(zoom);
    const rail = $('.rail', zoom), n = $('p', zoom); $('button', zoom).addEventListener('click', () => zoom.close());
    rail.addEventListener('click', e => { const im = e.target.closest('img'); if (!im) return; const d = im.parentElement, r = im.getBoundingClientRect(), fx = (e.clientX - r.left) / r.width, fy = (e.clientY - r.top) / r.height; if (d.classList.toggle('in')) { const w = d.scrollWidth - d.clientWidth; d.scrollTop = fy * d.scrollHeight - d.clientHeight / 2; d.scrollLeft = EN ? fx * d.scrollWidth - d.clientWidth / 2 : fx * d.scrollWidth - d.clientWidth / 2 - w; } });
    rail.addEventListener('scroll', () => { n.textContent = Math.round(Math.abs(rail.scrollLeft) / rail.clientWidth) + 1 + ' / ' + rail.children.length; }, { passive: true });
    zoom.addEventListener('keydown', e => { if (e.key.startsWith('Arrow')) { e.preventDefault(); step(rail, (e.key === 'ArrowLeft') === EN ? -1 : 1); } }); }
  const rail = $('.rail', zoom); rail.textContent = ''; ims.forEach(m => { const d = document.createElement('div'), i = new Image(); i.src = m.src; i.alt = m.alt; d.append(i); rail.append(d); });
  zoom.showModal(); rail.scrollLeft = at * rail.clientWidth * (EN ? 1 : -1); $('p', zoom).textContent = at + 1 + ' / ' + ims.length; rail.focus({ preventScroll: true });
};
document.addEventListener('click', e => { const b = e.target.closest('.galbox .go'); if (b) return step($('.gal', b.parentElement), b.classList.contains('fw') ? 1 : -1); const m = e.target.closest('.gal img'); if (m) { const l = [...m.parentElement.children].filter(x => !x.hidden); openZoom(l, l.indexOf(m)); } });

/* الجولة: باب الشقة بيتفتح، والكاميرا بتمشي جوه صور حقيقية ليها عمق */
const tour = $('#tour');
if (tour) {
  const canvas = $('canvas', tour), caps = $$('.cap', tour), dots = $$('.steps a', tour), look = $('.look', tour); let t = null;
  // موبايل ضعيف أو حركة مقفولة: نفس الأوض صور ثابتة
  const flat = () => { if (tour.classList.contains('flat')) return; tour.classList.remove('live', 'ready'); tour.classList.add('flat'); t?.stop(); t = null; caps.forEach(c => { c.classList.add('on'); c.style.opacity = ''; if (c.dataset.img && !$('.fp', c)) { const i = new Image(); i.className = 'fp'; i.loading = 'lazy'; i.alt = $('h2,h1', c).textContent; i.src = c.dataset.img; c.prepend(i); } }); head.classList.remove('over'); };
  const start = async () => { try { const { createTour } = await import('./tour.js'); t = createTour(canvas, { onFrame: paint }); t.dead.catch(flat); await t.ready; run(); } catch { flat(); } };
  if (matchMedia('(prefers-reduced-motion: reduce)').matches || navigator.connection?.saveData || navigator.deviceMemory <= 1) flat();
  else { tour.classList.add('live'); caps.forEach((c, i) => { if (i) c.style.opacity = 0; }); const seen = new IntersectionObserver(([e]) => { if (e.isIntersecting) { seen.disconnect(); start(); } }), watch = () => seen.observe(tour); document.readyState === 'complete' ? watch() : addEventListener('load', watch); }
  const prog = () => { const r = tour.getBoundingClientRect(); return Math.min(1, Math.max(0, -r.top / (r.height - innerHeight))); };
  function run() {
    const on = () => { if (!t || !tour.offsetHeight) return; t.set(prog()); head.classList.toggle('over', tour.getBoundingClientRect().bottom > innerHeight * .86); };
    addEventListener('scroll', on, { passive: true }); addEventListener('resize', on);
    t.jump(prog()); paint(prog()); on(); requestAnimationFrame(() => requestAnimationFrame(() => tour.classList.add('ready')));
    new IntersectionObserver(([e]) => { t?.show(e.isIntersecting); }).observe(tour);
    dots.forEach(d => d.addEventListener('click', e => { e.preventDefault(); scrollTo({ top: tour.offsetTop + d.dataset.p * (tour.offsetHeight - innerHeight), behavior: 'smooth' }); }));
    $$('[data-fabric]').forEach(b => b.addEventListener('click', () => { t?.fabric(b.dataset.fabric, 'plain' in b.dataset); $$('[data-fabric]').forEach(x => x.setAttribute('aria-pressed', x === b)); }));
    addEventListener('pagehide', e => { if (!e.persisted) t?.stop(); });
  }
  function paint(p) {
    caps.forEach(c => { const a = +c.dataset.a, b = +c.dataset.b, inn = a <= 0 ? 1 : (p - a) / .02, out = b >= 1 ? 1 : (b - p) / .02, o = Math.max(0, Math.min(1, inn, out)); c.style.opacity = o; c.style.setProperty('--y', `${(1 - Math.min(1, Math.max(0, inn))) * 24 - (1 - Math.min(1, Math.max(0, out))) * 24}px`); c.classList.toggle('on', o > .5); });
    tour.classList.toggle('talk', caps.some(c => c.classList.contains('on')));
    look.classList.toggle('on', p > .215 && p < .3);
    let i = 0; dots.forEach((d, j) => { if (p >= d.dataset.p - .07) i = j; }); dots.forEach((d, j) => d.toggleAttribute('aria-current', j === i));
  }
}

document.querySelectorAll('.tabs').forEach(n => { const a = $('[aria-current]', n); if (a) n.scrollLeft = a.offsetLeft + a.offsetWidth / 2 - n.clientWidth / 2; });

/* صور المنتج */
const gal = $('.gal');
if (gal) { const th = $$('.thumbs button'), hook = (b, i) => b.addEventListener('click', () => gal.children[i].scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' })); th.forEach(hook);
  const io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) th.forEach((b, j) => b.toggleAttribute('aria-current', gal.children[j] === e.target)); }), { root: gal, threshold: .6 });
  [...gal.children].forEach(c => io.observe(c));
  /* اختيار اللون: نفس الزاوية بتفضل، والقماش بس اللي بيتغير */
  const sw = $$('.cols button'), wab = $('.ask .wa'), ims = [...gal.children]; let turn = 0;
  const set = (im, f) => { const my = f.startsWith('pr'); im.srcset = my ? `/uploads/s-${f}.webp 640w, /uploads/${f}.webp 1080w` : `/uploads/m-${f}.webp 900w, /uploads/${f}.webp 1500w`; im.src = `/uploads/${f}.webp`; };
  sw.forEach(b => b.addEventListener('click', async () => {
    const f = b.dataset.files.split(','), me = ++turn, at = Math.max(0, Math.min(ims.length - 1, Math.round(Math.abs(gal.scrollLeft) / gal.clientWidth)));
    sw.forEach(x => x.setAttribute('aria-pressed', x === b)); $('#colname').textContent = b.title; wab.href = b.dataset.wa;
    history.replaceState(null, '', location.pathname + (b.dataset.main === '1' ? '' : '?c=' + b.dataset.id));
    const pre = new Image(); pre.sizes = ims[at].sizes; set(pre, f[at] || f[0]); gal.classList.add('wait'); await pre.decode().catch(() => {}); if (me !== turn) return; gal.classList.remove('wait');
    while (th.length && ims.length < f.length) { const im = ims[0].cloneNode(), t = th[0].cloneNode(true), i = ims.length; im.loading = 'lazy'; t.removeAttribute('aria-current'); gal.append(im); th[0].parentNode.append(t); ims.push(im); th.push(t); hook(t, i); io.observe(im); }
    ims.forEach((im, i) => { im.hidden = !f[i]; if (f[i]) set(im, f[i]); }); th.forEach((t, i) => { t.hidden = !f[i]; if (f[i]) t.firstElementChild.src = `/uploads/s-${f[i]}.webp`; });
  })); }

/* نفّذ تصميمك: يفتح واتساب برسالة مرتبة */
$('#custom')?.addEventListener('submit', e => {
  e.preventDefault(); const f = new FormData(e.target), L = [tx('أهلاً، عايز أنفّذ تصميم عندكم', 'Hello, I would like you to build a design for me')];
  if (f.get('kind')) L.push(tx('النوع: ', 'Type: ') + f.get('kind')); if (f.get('size')) L.push(tx('المقاسات: ', 'Measurements: ') + f.get('size')); if (f.get('note')) L.push(tx('ملاحظات: ', 'Notes: ') + f.get('note'));
  L.push(tx('هبعت صورة التصميم في الرسالة الجاية.', 'I will send a photo of the design next.'));
  const a = $('#custom-link'); a.href = `https://wa.me/${e.target.dataset.wa}?text=${encodeURIComponent(L.join('\n'))}`; a.click();
});
$$('select[data-go]').forEach(s => s.addEventListener('change', () => s.form.submit()));
