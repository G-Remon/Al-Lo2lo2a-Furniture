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
    for (const p of l) { const a = document.createElement('a'), t = document.createElement('span'), b = document.createElement('b'); a.href = p.href || '/p/' + p.code; if (p.img) { const i = new Image(); i.src = p.img; i.alt = ''; a.append(i); } b.textContent = p.name; t.append(b, p.price + tx('، ', ', ') + p.code); a.append(t); res.append(a); }
    if (!l.length) { const t = document.createElement('p'); t.textContent = tx('مفيش نتيجة. جرّب كلمة تانية، أو اسألنا على واتساب.', 'No results. Try another word, or ask us on WhatsApp.'); res.append(t); } }, 180); });

/* عدّاد مجمّع للداشبورد */
const pid = document.body.dataset.pid || 0, hit = (k, p = pid) => { if (!window.localSearch) navigator.sendBeacon?.('/hit', new URLSearchParams({ k, p })); };
if (pid) hit('view'); try { if (!sessionStorage.v) { sessionStorage.v = 1; hit('visit'); } } catch {}
document.addEventListener('click', e => { const a = e.target.closest('[data-hit]'); if (a) hit(a.dataset.hit, a.dataset.pid || pid); });

/* باب الرئيسية */
const hero = $('#hero');
if (hero) {
  const b = $$('.pick button', hero), d = $$('.door a', hero), door = $('.door', hero); let at = 0, timer, x0 = null, moved = false;
  const load = i => { const m = $('img', d[i]); if (m.dataset.src) { if (m.dataset.srcset) m.srcset = m.dataset.srcset; m.src = m.dataset.src; delete m.dataset.src; } return m.decode().catch(() => {}); };
  const go = async i => { i = (i + d.length) % d.length; if (i === at) return; const from = at; at = i; await load(i); if (at !== i) return;
    d.forEach((a, j) => { a.classList.toggle('on', j === i); a.style.zIndex = j === i ? 3 : j === from ? 1 : 0; a.tabIndex = j === i ? 0 : -1; a.ariaHidden = j === i ? null : 'true'; b[j].setAttribute('aria-pressed', j === i); });
    d[from].style.clipPath = 'inset(0)'; setTimeout(() => { d[from].style.clipPath = ''; }, 900);
    hero.style.setProperty('--bg', b[i].dataset.bg); hero.style.setProperty('--fg', b[i].dataset.fg);
    const row = b[0].parentElement; row.scrollTo({ left: b[i].offsetLeft + b[i].offsetWidth / 2 - row.clientWidth / 2, behavior: 'smooth' }); load((i + 1) % d.length); };
  const halt = () => { clearInterval(timer); timer = 0; };
  b.forEach((x, i) => x.addEventListener('click', () => { halt(); go(i); }));
  door.addEventListener('pointerdown', e => { x0 = e.clientX; moved = false; }); addEventListener('pointerup', e => { if (x0 === null) return; const dx = e.clientX - x0; x0 = null; if (Math.abs(dx) > 40) { moved = true; halt(); go(at + ((dx > 0) !== EN ? 1 : -1)); } });
  door.addEventListener('click', e => { if (moved) { e.preventDefault(); moved = false; } }); door.addEventListener('dragstart', e => e.preventDefault());
  for (const k of ['pointerenter', 'focusin']) hero.addEventListener(k, e => { if (e.pointerType !== 'touch') halt(); });
  if (d.length > 1 && !matchMedia('(prefers-reduced-motion: reduce)').matches) addEventListener('load', () => { load(1); timer = setInterval(() => { if (scrollY < innerHeight * .6 && !document.hidden) go(at + 1); }, 5000); });
}

/* الجولة */
const tour = $('#tour');
if (tour) {
  const canvas = $('canvas', tour), veil = $('.veil', tour), caps = $$('.cap', tour), dots = $$('.steps a', tour);
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  let t = null;
  const flat = () => { tour.classList.replace('live', 'flat'); caps.forEach(c => c.classList.add('on')); head.classList.remove('over'); };
  tour.classList.add('live');
  // الـ3D ملف منفصل بينزل بعد ما الصفحة تظهر، وصورة الكرسي مكانه لحد ما يجهز
  const start = async () => { try { const { createTour } = await import('./tour.js'); t = createTour(canvas, { onFrame: paint }); run(); } catch { flat(); } };
  const weak = navigator.connection?.saveData || navigator.deviceMemory <= 1;
  if (reduce || weak) flat();
  else { // أول لمسة، أو بعد ثانية من ظهور الصفحة
    let gone = false; const once = () => { if (gone) return; gone = true; start(); };
    for (const k of ['pointerdown', 'touchstart', 'wheel', 'keydown', 'scroll']) addEventListener(k, once, { once: true, passive: true });
    const soon = () => setTimeout(once, 1000); document.readyState === 'complete' ? soon() : addEventListener('load', soon);
  }
  function run() {
    const prog = () => { const r = tour.getBoundingClientRect(); return Math.min(1, Math.max(0, -r.top / (r.height - innerHeight))); };
    const on = () => { t.set(prog()); const inside = tour.getBoundingClientRect().bottom > innerHeight * .86; head.classList.toggle('over', inside); };
    addEventListener('scroll', on, { passive: true }); addEventListener('resize', on);
    t.jump(prog()); paint(prog()); on(); requestAnimationFrame(() => requestAnimationFrame(() => tour.classList.add('ready')));
    new IntersectionObserver(([e]) => { t.show(e.isIntersecting); }).observe(tour);
    dots.forEach(d => d.addEventListener('click', e => { e.preventDefault(); scrollTo({ top: tour.offsetTop + d.dataset.p * (tour.offsetHeight - innerHeight), behavior: 'smooth' }); }));
    $$('[data-fabric]').forEach(b => b.addEventListener('click', () => { t.fabric(b.dataset.fabric); $$('[data-fabric]').forEach(x => x.setAttribute('aria-pressed', x === b)); }));
    addEventListener('pagehide', e => { if (!e.persisted) t.stop(); });
  }
  function paint(p) {
    const k = p < .125 ? (p - .075) / .05 : 1 - (p - .125) / .035;
    veil.style.opacity = Math.max(0, Math.min(1, k));
    caps.forEach(c => { const a = +c.dataset.a, b = +c.dataset.b, inn = a <= 0 ? 1 : (p - a) / .025, out = b >= 1 ? 1 : (b - p) / .025, o = Math.max(0, Math.min(1, inn, out)); c.style.opacity = o; c.style.setProperty('--y', `${(1 - Math.min(1, Math.max(0, inn))) * 28 - (1 - Math.min(1, Math.max(0, out))) * 28}px`); c.classList.toggle('on', o > .5); });
    let i = 0; dots.forEach((d, j) => { if (p >= d.dataset.p - .09) i = j; }); dots.forEach((d, j) => d.toggleAttribute('aria-current', j === i));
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
