import { createTour } from './tour.js';
const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];

/* القائمة */
const menu = $('#menu'), burger = $('#burger');
burger?.addEventListener('click', () => { const o = menu.classList.toggle('open'); burger.setAttribute('aria-expanded', o); });
menu?.addEventListener('click', e => { if (e.target.closest('a')) { menu.classList.remove('open'); burger.setAttribute('aria-expanded', false); } });

/* الجولة */
const tour = $('#tour');
if (tour) {
  const canvas = $('canvas', tour), veil = $('.veil', tour), caps = $$('.cap', tour), dots = $$('.steps a', tour), head = $('.top');
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  let t = null;
  tour.classList.add('live');
  try { if (!reduce) t = createTour(canvas, { onFrame: paint }); } catch { t = null; }
  if (!t) { tour.classList.replace('live', 'flat'); caps.forEach(c => c.classList.add('on')); }
  else {
    const prog = () => { const r = tour.getBoundingClientRect(); return Math.min(1, Math.max(0, -r.top / (r.height - innerHeight))); };
    const on = () => { t.set(prog()); const inside = tour.getBoundingClientRect().bottom > innerHeight * .86; head.classList.toggle('over', inside); };
    addEventListener('scroll', on, { passive: true }); addEventListener('resize', on);
    t.jump(prog()); paint(prog()); on();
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
if (gal) { const th = $$('.thumbs button'); th.forEach((b, i) => b.addEventListener('click', () => gal.children[i].scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' })));
  const io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) th.forEach((b, j) => b.toggleAttribute('aria-current', gal.children[j] === e.target)); }), { root: gal, threshold: .6 });
  [...gal.children].forEach(c => io.observe(c)); }

/* نفّذ تصميمك: يفتح واتساب برسالة مرتبة */
$('#custom')?.addEventListener('submit', e => {
  e.preventDefault(); const f = new FormData(e.target), L = ['أهلاً، عايز أنفّذ تصميم عندكم'];
  if (f.get('kind')) L.push('النوع: ' + f.get('kind')); if (f.get('size')) L.push('المقاسات: ' + f.get('size')); if (f.get('note')) L.push('ملاحظات: ' + f.get('note'));
  L.push('هبعت صورة التصميم في الرسالة الجاية.');
  const a = $('#custom-link'); a.href = `https://wa.me/${e.target.dataset.wa}?text=${encodeURIComponent(L.join('\n'))}`; a.click();
});
$$('select[data-go]').forEach(s => s.addEventListener('change', () => s.form.submit()));
