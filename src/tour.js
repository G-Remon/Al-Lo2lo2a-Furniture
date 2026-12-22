// "ادخل المعرض": كرسي اللوجو الدهبي ثم شقة من ثلاث غرف تتركّب قطعها مع النزول في الصفحة
import * as T from 'three';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';

const clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v));
const span = (p, a, b) => clamp((p - a) / (b - a));
const ease = t => t * t * (3 - 2 * t);
const back = t => 1 + 2.2 * (t - 1) ** 3 + 1.2 * (t - 1) ** 2;

/* ---------- خامات مرسومة بالكود، من غير أي صور خارجية ---------- */
let seed = 7;
const rnd = () => (seed = (seed * 16807) % 2147483647) / 2147483647;
function canvasTex(w, h, draw, rx = 1, ry = 1, color = true) {
  const c = document.createElement('canvas'); c.width = w; c.height = h;
  draw(c.getContext('2d'), w, h);
  const t = new T.CanvasTexture(c);
  t.wrapS = t.wrapT = T.RepeatWrapping; t.repeat.set(rx, ry); t.anisotropy = 4;
  if (color) t.colorSpace = T.SRGBColorSpace;
  return t;
}
function grain(base, dark, light) {
  return (g, w, h) => {
    g.fillStyle = base; g.fillRect(0, 0, w, h);
    for (let i = 0; i < 150; i++) {
      const y = rnd() * h, a = 1 + rnd() * 4, f = 1, o = rnd() * 6;
      g.strokeStyle = rnd() > .45 ? dark : light; g.globalAlpha = .08 + rnd() * .2; g.lineWidth = .5 + rnd() * 2;
      g.beginPath();
      for (let x = 0; x <= w; x += 16) g.lineTo(x, y + Math.sin(x / w * 6.283 * f + o) * a);
      g.stroke();
    }
    g.globalAlpha = 1;
  };
}
function marble(g, w, h) {
  g.fillStyle = '#ece5db'; g.fillRect(0, 0, w, h);
  for (let i = 0; i < 26; i++) {
    let x = rnd() * w, y = rnd() * h, d = .6 + rnd() * .7; const big = i < 9;
    g.strokeStyle = i % 4 ? '#6e6a68' : '#b08a4c'; g.globalAlpha = big ? .62 : .26; g.lineWidth = big ? 2.4 : 1; g.filter = big ? 'blur(.7px)' : 'none'; g.beginPath(); g.moveTo(x, y);
    for (let k = 0; k < 26; k++) { d += (rnd() - .5) * .9; x += Math.cos(d) * 17; y += Math.sin(d) * 17; g.lineTo(x, y); } g.stroke();
  }
  g.globalAlpha = 1; g.filter = 'none';
}
// أرضية المعرض: جرانيت رمادي بشرايط سودا
function terrazzo(g, w, h) {
  g.fillStyle = '#a09486'; g.fillRect(0, 0, w, h);
  for (let i = 0; i < 15000; i++) { g.fillStyle = ['#8d8379', '#d8cfc3', '#6d645c', '#e8e0d5', '#a08f7c'][i % 5]; g.globalAlpha = .5; const r = .8 + rnd() * 2.4; g.fillRect(rnd() * w, rnd() * h, r, r); }
  g.globalAlpha = 1; g.fillStyle = '#29241f'; const b = w * .085; g.fillRect(0, 0, w, b); g.fillRect(0, 0, b, h);
  g.fillStyle = 'rgba(240,235,228,.5)'; g.fillRect(b, w / 2 + b / 2, w - b, 1.5); g.fillRect(w / 2 + b / 2, b, 1.5, h - b);
}
const noise = (g, w, h) => { const d = g.createImageData(w, h); for (let i = 0; i < d.data.length; i += 4) { const v = 110 + ((i / 4 + ((i / 4 / w) | 0)) % 2) * 50 + rnd() * 70; d.data[i] = d.data[i + 1] = d.data[i + 2] = v; d.data[i + 3] = 255; } g.putImageData(d, 0, 0); };

export function createTour(canvas, opts = {}) {
  const small = Math.min(innerWidth, innerHeight) < 620;
  const renderer = new T.WebGLRenderer({ canvas, antialias: !small || devicePixelRatio < 2, powerPreference: 'high-performance', preserveDrawingBuffer: !!opts.still });
  let dpr = Math.min(devicePixelRatio || 1, small ? 1.75 : 2);
  renderer.setPixelRatio(dpr);
  renderer.toneMapping = T.ACESFilmicToneMapping; renderer.toneMappingExposure = .98;
  renderer.shadowMap.enabled = true; renderer.shadowMap.type = T.PCFShadowMap; renderer.shadowMap.autoUpdate = false;
  const pm = new T.PMREMGenerator(renderer), env = pm.fromScene(new RoomEnvironment(), .04).texture;

  const weave = canvasTex(128, 128, noise, 5, 5, false);
  const std = o => new T.MeshStandardMaterial({ roughness: .7, ...o });
  const cloth = (color, bumpScale = .5) => std({ color, bumpMap: weave, bumpScale, roughness: .96 });
  const marbleTex = canvasTex(512, 512, marble), floorTex = canvasTex(1024, 1024, terrazzo, .8, .8);
  const M = {
    wood: std({ map: canvasTex(512, 512, grain('#7a563b', '#442a19', '#9b7350')), roughness: .5 }),
    woodV: std({ map: (t => { t.center.set(.5, .5); t.rotation = Math.PI / 2; return t; })(canvasTex(512, 512, grain('#7a563b', '#442a19', '#9b7350'), 1.6, 1.6)), roughness: .5 }),
    dark: std({ map: canvasTex(512, 512, grain('#46301f', '#1f120a', '#6b4c33')), roughness: .5 }),
    honey: std({ map: canvasTex(512, 512, grain('#94602f', '#5a3415', '#bd8850')), roughness: .45 }),
    gold: std({ color: '#c79c48', metalness: .95, roughness: .26 }), glass: std({ color: '#17120f', metalness: .35, roughness: .06 }), bronze: std({ color: '#4a3628', metalness: .6, roughness: .12 }),
    cream: std({ color: '#e6d9c3', roughness: .5 }), gloss: std({ color: '#c5b48f', roughness: .07 }), lacquer: std({ color: '#fbf6ec', roughness: .28 }), navy: std({ color: '#1b2c52', roughness: .34 }),
    linen: cloth('#dccbb2'), sheet: cloth('#f0e7d9', .25), throwB: cloth('#a5896a', .9), chairG: cloth('#8b8f95'), chairC: cloth('#d8c7b0'), sofa: cloth('#969ba3', .6),
    wall: std({ color: '#e2d2bc', roughness: .96 }), marble: std({ map: marbleTex, roughness: .16 }), leaf: std({ color: '#5a7038', roughness: .8, side: T.DoubleSide }), petal: std({ color: '#fdfaf0', roughness: .9 }),
    mirror: std({ color: '#efe6d6', metalness: 1, roughness: .05 }), cap: std({ color: '#3a2316', roughness: .8 }), led: new T.MeshBasicMaterial({ color: '#fff0cc' }), sky: new T.MeshBasicMaterial({ map: canvasTex(64, 256, (g, w, h) => { const l = g.createLinearGradient(0, 0, 0, h); l.addColorStop(0, '#9cc3de'); l.addColorStop(.65, '#f3dfbf'); l.addColorStop(1, '#d9b98d'); g.fillStyle = l; g.fillRect(0, 0, w, h); }) }),
  };

  /* ---------- كرسي اللوجو ---------- */
  const sea = new T.Scene(); sea.background = new T.Color('#2a180e');
  { // استوديو تصوير: شرايط نور ناعمة بتنعكس على الدهب
    const st = new T.Scene(); st.background = new T.Color('#6b4a2a');
    for (const [w, h, x, y, z, c, k] of [[2.2, 7, -5, 2, 3, '#fff0d4', 7], [1.1, 7, 5.4, 1.5, 1.5, '#ffd9a0', 9], [7, 1.6, 0, 6, 1, '#fff6e6', 6], [9, 6, 1.5, 2.5, 8, '#e9c08a', 1.35], [4, 5, 1, 1, -7, '#d9a868', 2], [9, 4, 0, -5, 2, '#8a6038', 1]]) { const m = new T.Mesh(new T.PlaneGeometry(w, h), new T.MeshBasicMaterial({ color: new T.Color(c).multiplyScalar(k), side: T.DoubleSide })); m.position.set(x, y, z); m.lookAt(0, 0, 0); st.add(m); }
    sea.environment = pm.fromScene(st, .035).texture;
  }
  const goldM = new T.MeshPhysicalMaterial({ color: '#dfb06a', metalness: 1, roughness: .23, clearcoat: .6, clearcoatRoughness: .12 });
  const K = 2.3 / 1030, X0 = 485, Y0 = 1068; // إحداثيات متاخدة من رسمة اللوجو نفسها
  function trace(start, ...c) { const P = (x, y) => [(x - X0) * K, (Y0 - y) * K], o = new T.Shape(); o.moveTo(...P(...start)); c.forEach(a => a.length === 2 ? o.lineTo(...P(...a)) : o.bezierCurveTo(...P(a[0], a[1]), ...P(a[2], a[3]), ...P(a[4], a[5]))); return o; }
  function cast(shape, depth, r) {
    const g = new T.ExtrudeGeometry(shape, { depth: depth - r * 2, bevelEnabled: true, bevelSize: r, bevelOffset: -r, bevelThickness: r, bevelSegments: small ? 8 : 12, curveSegments: small ? 22 : 34 }); g.translate(0, 0, -(depth - r * 2) / 2);
    const q = g.attributes.position, n = g.attributes.normal, key = i => `${Math.round(q.getX(i) * 4e3)},${Math.round(q.getY(i) * 4e3)},${Math.round(q.getZ(i) * 4e3)}`, sum = {};
    for (let i = 0; i < q.count; i++) if (Math.abs(n.getZ(i)) < .9995) { const v = sum[key(i)] ||= [0, 0, 0]; v[0] += n.getX(i); v[1] += n.getY(i); v[2] += n.getZ(i); }
    for (let i = 0; i < q.count; i++) if (Math.abs(n.getZ(i)) < .9995) { const v = sum[key(i)], l = Math.hypot(...v) || 1; n.setXYZ(i, v[0] / l, v[1] / l, v[2] / l); }
    return new T.Mesh(g, goldM);
  }
  const seat = cast(trace([455, 976], [300, 960, 150, 830, 85, 702], [72, 672, 76, 655, 92, 635], [130, 595, 165, 552, 205, 520], [245, 485, 305, 478, 345, 508], [400, 550, 440, 612, 505, 645], [562, 672, 625, 660, 650, 590], [680, 500, 660, 400, 630, 310], [612, 260, 600, 225, 606, 190], [615, 140, 670, 130, 712, 158], [868, 256], [888, 270, 893, 282, 894, 306], [905, 500, 880, 650, 800, 800], [730, 900, 630, 965, 510, 976], [455, 976]), .72, .085);
  const rest = cast(trace([486, 580], [530, 535, 530, 450, 490, 350], [460, 270, 420, 215, 395, 155], [375, 90, 420, 40, 485, 48], [535, 62, 575, 82, 612, 102], [634, 114, 632, 136, 608, 144], [572, 160, 562, 200, 578, 250], [600, 320, 640, 390, 636, 480], [632, 560, 600, 630, 550, 632], [525, 632, 510, 626, 494, 618], [474, 608, 472, 594, 486, 580]), .6, .036);
  const foot = new T.Mesh(new T.LatheGeometry([[0, 0], [352, 0], [360, 5], [362, 12], [356, 20], [325, 27], [80, 54], [44, 62], [30, 74], [29, 84], [36, 94], [60, 104]].map(([x, y]) => new T.Vector2(x * K, y * K)), 96), goldM);
  const chair3 = new T.Group(); chair3.add(seat, rest, foot);
  // أرضية لامعة: نسخة مقلوبة تحت طبقة شفافة
  const twin = chair3.clone(); twin.scale.y = -1; const stage3 = new T.Group(); stage3.add(chair3, twin); sea.add(stage3);
  const radial = (c, k) => canvasTex(256, 256, (g, w) => { const l = g.createRadialGradient(w / 2, w / 2, 0, w / 2, w / 2, w / 2); l.addColorStop(0, `rgba(${c},${k})`); l.addColorStop(.45, `rgba(${c},${k * .42})`); l.addColorStop(1, `rgba(${c},0)`); g.fillStyle = l; g.fillRect(0, 0, w, w); });
  const gloss3 = new T.Mesh(new T.PlaneGeometry(13, 13), new T.MeshBasicMaterial({ map: canvasTex(256, 256, (g, w) => { const l = g.createRadialGradient(w / 2, w / 2, 0, w / 2, w / 2, w / 2); l.addColorStop(0, 'rgba(42,24,14,.8)'); l.addColorStop(.5, 'rgba(42,24,14,.86)'); l.addColorStop(1, 'rgba(42,24,14,0)'); g.fillStyle = l; g.fillRect(0, 0, w, w); }), transparent: true, depthWrite: false, toneMapped: false })); gloss3.rotation.x = -Math.PI / 2; gloss3.position.y = -.004; gloss3.renderOrder = 1; sea.add(gloss3);
  const pool = new T.Mesh(new T.PlaneGeometry(5.4, 5.4), new T.MeshBasicMaterial({ map: radial('214,150,72', .5), transparent: true, depthWrite: false, blending: T.AdditiveBlending })); pool.rotation.x = -Math.PI / 2; pool.position.y = .002; pool.renderOrder = 2; sea.add(pool);
  const aura = new T.Mesh(new T.PlaneGeometry(7, 7), new T.MeshBasicMaterial({ map: radial('176,112,50', .55), transparent: true, depthWrite: false, blending: T.AdditiveBlending })); aura.position.set(0, 1.5, -2.2); aura.renderOrder = -1; sea.add(aura);
  const key = new T.SpotLight('#ffe6bd', 70, 16, .6, .9); key.position.set(-3, 4.6, 4); key.target.position.set(0, 1.1, 0); sea.add(key, key.target);
  const rim = new T.PointLight('#ffb45e', 26, 10); rim.position.set(2.8, 2.2, -1.8); sea.add(rim);
  const dustGeo = new T.BufferGeometry(), dp = []; for (let i = 0; i < 130; i++) dp.push((rnd() - .5) * 8, rnd() * 5 - .2, (rnd() - .6) * 5);
  dustGeo.setAttribute('position', new T.Float32BufferAttribute(dp, 3));
  const dust = new T.Points(dustGeo, new T.PointsMaterial({ color: '#e7c27a', size: .018, transparent: true, opacity: .7 })); sea.add(dust);

  /* ---------- الشقة ---------- */
  const flat = new T.Scene(); flat.environment = env; flat.environmentIntensity = .26; flat.background = new T.Color('#23140b'); flat.fog = new T.Fog('#23140b', 30, 60);
  const sun = new T.DirectionalLight('#ffe2ba', 1.75); sun.castShadow = true; sun.shadow.mapSize.setScalar(small ? 1024 : 2048); sun.shadow.radius = 5; sun.shadow.bias = -.0006; sun.shadow.normalBias = .03;
  Object.assign(sun.shadow.camera, { near: 1, far: 26 }); flat.add(sun, sun.target, new T.HemisphereLight('#ffeeda', '#5f4530', .42));

  const geoCache = {};
  const rbox = (w, h, d, r) => geoCache[[w, h, d, r]] ||= new RoundedBoxGeometry(w, h, d, r > .03 ? 4 : 2, Math.min(r, w / 2.01, h / 2.01, d / 2.01));
  const mesh = (g, m, x = 0, y = 0, z = 0) => { const o = new T.Mesh(g, m); o.position.set(x, y, z); o.castShadow = o.receiveShadow = true; return o; };
  const box = (w, h, d, m, x, y, z, r = .012) => mesh(rbox(w, h, d, r), m, x, y, z);
  const cyl = (a, b, h, m, x, y, z, s = 24) => mesh(new T.CylinderGeometry(a, b, h, s), m, x, y, z);
  const grp = (...c) => { const g = new T.Group(); g.add(...c); return g; };
  const at = (o, x, y, z, ry = 0) => { o.position.set(x, y, z); o.rotation.y = ry; return o; };
  const quiet = o => { o.traverse(m => { m.castShadow = false; }); return o; };
  // مخدة منفوخة من النص ورفيعة من الحروف
  function pillow(w, h, t, m, x = 0, y = 0, z = 0) {
    const g = geoCache['p' + [w, h, t]] ||= (() => { const b = new T.SphereGeometry(1, 28, 20), q = b.attributes.position; for (let i = 0; i < q.count; i++) { const f = v => Math.sign(v) * Math.abs(v) ** .42; const X = q.getX(i), Y = q.getY(i), Z = q.getZ(i), e = Math.hypot(X, Y), nx = e ? X / e : 0, ny = e ? Y / e : 0, k = Math.max(Math.abs(nx), Math.abs(ny)) || 1, r = e / k * (1 - .05 * Math.abs(Math.sin(2 * Math.atan2(ny, nx))) ); q.setXYZ(i, nx * r * w / 2, ny * r * h / 2, f(Z) * t / 2 * Math.sqrt(Math.max(.0, 1 - .82 * e ** 5))); } b.computeVertexNormals(); return b; })();
    return mesh(g, m, x, y, z);
  }
  const extrude = (s, d, m, bevel = .02) => mesh(new T.ExtrudeGeometry(s, { depth: d, bevelEnabled: true, bevelSize: bevel, bevelThickness: bevel, bevelSegments: 4, curveSegments: 28 }), m);
  const path = (...c) => { const s = new T.Shape(); s.moveTo(...c[0]); c.slice(1).forEach(a => a.length === 2 ? s.lineTo(...a) : a.length === 4 ? s.quadraticCurveTo(...a) : s.bezierCurveTo(...a)); return s; };
  // سطح مضلّع (بوفيه وترابيزة)
  function flute(r, h, n, m) { const g = new T.CylinderGeometry(r, r, h, n * 6, 1, true), q = g.attributes.position; for (let i = 0; i < q.count; i++) { const a = Math.atan2(q.getZ(i), q.getX(i)), k = 1 - .035 * Math.abs(Math.cos(a * n / 2)) ** 3; q.setX(i, q.getX(i) * k); q.setZ(i, q.getZ(i) * k); } g.computeVertexNormals(); return mesh(g, m); }
  const slab = (w, d, r, h, m) => { const s = new T.Shape(), x = w / 2, y = d / 2; s.moveTo(-x + r, -y); s.lineTo(x - r, -y); s.quadraticCurveTo(x, -y, x, -y + r); s.lineTo(x, y - r); s.quadraticCurveTo(x, y, x - r, y); s.lineTo(-x + r, y); s.quadraticCurveTo(-x, y, -x, y - r); s.lineTo(-x, -y + r); s.quadraticCurveTo(-x, -y, -x + r, -y); const o = extrude(s, h, m, .008); o.rotation.x = -Math.PI / 2; return o; };
  // ضل ناعم تحت كل قطعة، وهالة نور جنب الليد
  const fade = (c, sq) => canvasTex(128, 128, (g, w, h) => { const d = g.createImageData(w, h); for (let i = 0; i < w * h; i++) { const x = Math.abs(i % w / w * 2 - 1), y = Math.abs((i / w | 0) / h * 2 - 1), v = sq ? Math.max(0, 1 - Math.max(0, Math.hypot(Math.max(0, x - .6), Math.max(0, y - .6)) / .4)) : Math.max(0, 1 - x) ** 2; d.data.set([...c, v * v * (3 - 2 * v) * 255], i * 4); } g.putImageData(d, 0, 0); });
  const shadeM = new T.MeshBasicMaterial({ map: fade([28, 16, 8], true), transparent: true, opacity: .55, depthWrite: false }), haloM = new T.MeshBasicMaterial({ map: fade([255, 205, 130]), transparent: true, opacity: .38, depthWrite: false, blending: T.AdditiveBlending });
  const shade = (w, d, x = 0, z = 0) => { const o = new T.Mesh(new T.PlaneGeometry(w * 1.35, d * 1.35), shadeM); o.rotation.x = -Math.PI / 2; o.position.set(x, .008, z); o.renderOrder = 1; return o; };
  const halo = (w, h, x, y, z) => { const o = new T.Mesh(new T.PlaneGeometry(w, h), haloM); o.position.set(x, y, z); return o; };
  const led = (h, x, y, z) => grp(quiet(box(.022, h, .02, M.led, x, y, z, .004)), halo(.75, h, x, y, z - .006));
  const slats = (n, x, z, m = M.dark) => { const g = new T.Group(); for (let i = 0; i < n; i++) g.add(box(.045, 2.76, .05, m, x + (i - (n - 1) / 2) * .08, 1.4, z, .006)); return g; };

  const Z = -2.4, F = 4.1, H = 2.8, rooms = [], ceil = new T.Group(), shellHome = new T.Group(); flat.add(shellHome, ceil);
  function room(cx, build) {
    const g = new T.Group(); g.position.x = cx; flat.add(g); const parts = [];
    const add = (o, drop = 1.6, spin = 0) => { g.add(o); parts.push({ o, y: o.position.y, ry: o.rotation.y, drop, spin }); return o; };
    build(add, g); rooms.push({ g, parts, cx, k: -1 });
    // سقف جبس بليد مخفي، بيترفع في الآخر
    const W = 5.72, c = new T.Group(); c.position.x = cx; const L = std({ color: '#fbf6ee', roughness: 1, emissive: '#fff3df', emissiveIntensity: .1 });
    for (const [w, d, x, z] of [[W, .7, 0, Z + .35], [W, .7, 0, 1.95], [.7, 3.6, -W / 2 + .35, -.2], [.7, 3.6, W / 2 - .35, -.2]]) c.add(box(w, .08, d, L, x, H + .04, z, .004));
    c.add(box(W, .06, 4.8, L, 0, H + .24, -.05, .004)); for (const [w, d, x, z] of [[4.3, .03, 0, Z + .72], [4.3, .03, 0, 1.58], [.03, 3.5, -2.14, -.2], [.03, 3.5, 2.14, -.2]]) c.add(box(w, .03, d, M.led, x, H + .1, z, .004));
    for (const x of [-1.7, -.55, .55, 1.7]) c.add(cyl(.055, .055, .012, M.led, x, H - .004, Z + .34, 20)); ceil.add(quiet(c));
  }
  const lamp = (h = .5) => grp(cyl(.07, .09, .03, M.gold, 0, .015, 0), cyl(.012, .012, h * .55, M.gold, 0, h * .28, 0, 10), quiet(mesh(new T.CylinderGeometry(.09, .15, .2, 28, 1, true), new T.MeshStandardMaterial({ color: '#fff0d2', emissive: '#ffbf66', emissiveIntensity: 1.1, side: T.DoubleSide }), 0, h * .55 + .1, 0)));
  function bouquet(k = 1) { const g = grp(mesh(new T.SphereGeometry(.07, 24, 16), M.gold, 0, .07, 0), cyl(.035, .05, .08, M.gold, 0, .14, 0)); for (let i = 0; i < 9; i++) { const a = i * 2.4, r = i ? .085 : 0; g.add(mesh(new T.IcosahedronGeometry(.055, 2), M.petal, Math.cos(a) * r, .24 + (i % 3) * .028 + (i ? 0 : .06), Math.sin(a) * r)); } for (let i = 0; i < 5; i++) { const l = mesh(new T.SphereGeometry(.045, 10, 6), M.leaf, Math.cos(i * 1.26) * .12, .19, Math.sin(i * 1.26) * .12); l.scale.set(1, .25, .6); l.rotation.y = -i * 1.26; g.add(l); } g.scale.setScalar(k); return g; }
  const lantern = () => { const g = new T.Group(); for (let i = 0; i < 8; i++) { const a = i * .785; g.add(cyl(.004, .004, .17, M.gold, Math.cos(a) * .05, .085, Math.sin(a) * .05, 6)); } g.add(cyl(.053, .053, .008, M.gold, 0, .004, 0), mesh(new T.TorusGeometry(.05, .005, 6, 24).rotateX(1.5708), M.gold, 0, .17, 0), quiet(cyl(.025, .025, .08, M.led, 0, .045, 0))); return g; };
  function plant(h = 1.5) {
    const g = grp(cyl(.2, .15, .38, M.gold, 0, .19, 0, 32), shade(.5, .5));
    for (let i = 0; i < 20; i++) { const s = path([0, 0], [.12, .3, 0, .74], [-.12, .3, 0, 0]), l = mesh(new T.ShapeGeometry(s, 6), M.leaf, 0, .34 + i % 5 * h * .085, 0); l.rotation.set(.2 + rnd() * .7, i * 2.4, 0, 'YXZ'); l.scale.setScalar(.7 + rnd() * .6); g.add(l); } return g;
  }
  const rug = (w, d, c, c2) => grp(box(w, .02, d, cloth(c, 1), 0, .012, 0, .01), box(w - .16, .022, d - .16, cloth(c2, 1), 0, .013, 0, .01));
  function drawers(w, h, d, n, m = M.wood) { const g = grp(box(w, h, d, m, 0, h / 2, 0, .008)); for (let i = 0; i < n; i++) { const k = (h - .04) / n; g.add(box(w - .03, k - .015, .02, m, 0, .02 + k * (i + .5), d / 2 + .008, .004), box(w - .03, .012, .012, M.dark, 0, .02 + k * (i + 1) - .008, d / 2 + .016, .002)); } return g; }

  /* غرفة نوم العرض: سرير جوزي بضهر منحني وجلد كريمي */
  room(0, (add, g) => {
    add(at(rug(2.9, 1.7, '#8f775c', '#d3c3ab'), -.75, 0, .75), .25);
    const X = -.75, bz = -1.22;
    add(at(grp(box(1.86, .34, 2.16, M.wood, 0, .2, 0, .012), shade(1.95, 2.25)), X, 0, bz), 1.3);
    const hb = grp(extrude(path([-1.02, 0], [-1.02, .5], [-1.0, .8, -.55, .8], [.72, .8], [1.02, .8, 1.02, .5], [1.02, 0]), .06, M.wood, .006));
    const up = extrude(path([-.42, .775], [.72, .775], [.99, .775, .99, .5], [.99, .43], [.3, .43], [-.02, .43, .02, .7, -.42, .775]), .05, M.linen, .025), lo = extrude(path([-.97, .02], [-.94, .37, -.55, .37], [.99, .37], [.99, .02]), .05, M.linen, .025); up.position.z = lo.position.z = .07; hb.add(up, lo);
    add(at(hb, X, .36, Z + .1), 1.9);
    add(box(1.76, .26, 2.02, M.sheet, X, .46, bz + .02, .1), 1.7);
    add(box(1.82, .16, 1.5, M.linen, X, .55, bz + .3, .075), 1.7); add(box(1.86, .17, .52, M.throwB, X, .555, bz + .5, .078), 1.7);
    add(grp(...[-.44, .44].map(x => { const q = pillow(.78, .5, .24, M.sheet, X + x, .79, -1.98); q.rotation.x = -.62; return q; }), (() => { const q = pillow(.56, .34, .2, M.throwB, X, .79, -1.7); q.rotation.x = -.7; return q; })()), 1.5);
    for (const k of [-1, 1]) add(at(grp(drawers(.5, .46, .42, 2), at(lamp(.44), 0, .47, 0), shade(.5, .42)), X + k * 1.25, 0, -2.12), 1.4, k * .8);
    // تسريحة بعمود إزاز غامق
    add(at(grp(at(grp(box(.42, 1.9, .3, M.wood, 0, .95, 0), box(.35, 1.8, .02, M.glass, 0, .97, .155)), -.44, 0, 0), box(1.02, .05, .42, M.wood, .2, .74, .02), at(drawers(.36, .7, .4, 3), .52, 0, .02), box(.62, .13, .36, M.wood, -.02, .66, .02), at(bouquet(.8), .5, .765, 0), shade(1.2, .45)), 1.42, 0, -2.13), 1.7);
    add(at(grp(cyl(.2, .2, .34, M.linen, 0, .25, 0, 36), cyl(.17, .17, .08, M.gold, 0, .04, 0, 36), shade(.42, .42)), 1.38, 0, -1.5), 1);
    // دولاب بضلفتين إزاز في النص
    const w = grp(box(2.7, 2.35, .6, M.woodV, 0, 1.18, 0)); for (let i = 0; i < 6; i++) { const x = -1.115 + i * .446, mid = i === 2 || i === 3; w.add(box(.44, 2.3, .022, mid ? M.glass : M.woodV, x, 1.18, .305, .003), box(.014, .9, .022, mid ? M.gold : M.dark, x + (i % 2 ? -.18 : .18), 1.15, .322, .004)); }
    w.add(shade(2.7, .65)); add(at(w, 2.42, 0, -.55, -Math.PI / 2), 2.4);
  });

  /* سفرة العرض: قرصة كريمي لامعة، وبوفيه كحلي مضلّع */
  room(-6, (add, g) => {
    const pan = mesh(new T.PlaneGeometry(1.35, 2.78), M.marble, -2.05, 1.4, Z + .09), pan2 = pan.clone(); pan2.position.x = 2.05; g.add(pan, pan2);
    for (const k of [-1, 1]) g.add(slats(4, k * 1.2, Z + .11), led(2.7, k * 1.4, 1.4, Z + .1), led(2.7, k * 1, 1.4, Z + .1));
    add(at(rug(3.3, 2.3, '#a98a55', '#d9c9ae'), 0, 0, .15), .25);
    const tz = .1;
    add(grp(...[-1, 1].flatMap(a => [-1, 1].map(b => cyl(.05, .03, .7, M.honey, a * .88, .36, tz + b * .33, 20))), box(1.7, .08, .6, M.cream, 0, .69, tz), shade(2.2, 1.1, 0, tz)), 1.3);
    const top = grp(slab(2.2, 1.02, .2, .035, M.cream), at(slab(2.14, .96, .18, .012, M.gloss), 0, .036, 0)); top.children[1].rotation.x = -Math.PI / 2; add(at(top, 0, .73, tz), 1.9);
    const chair = m => { const bk = mesh(new T.CylinderGeometry(.29, .235, .46, 40, 1, true, -Math.PI * .47, Math.PI * .94), m.clone(), 0, .7, -.02); bk.material.side = T.DoubleSide; bk.receiveShadow = false; const rim = mesh(new T.TorusGeometry(.288, .018, 8, 40, Math.PI * .94), m, 0, .93, -.02); rim.rotation.set(Math.PI / 2, 0, Math.PI * .03); const c = grp(box(.5, .13, .5, m, 0, .46, 0, .06), bk, rim, shade(.55, .55)); for (let i = -3; i <= 3; i++) { const a = i * .3; c.add(cyl(.007, .006, .42, m, Math.sin(a) * .272, .7, Math.cos(a) * .272 - .02, 6)); } for (const a of [-1, 1]) for (const b of [-1, 1]) c.add(cyl(.022, .013, .42, M.cream, a * .18, .21, b * .18, 12)); return c; };
    [[-.55, .82, 0, 0], [.55, .82, 0, 0], [-.55, -.62, Math.PI, 0], [.55, -.62, Math.PI, 0], [-1.45, tz, -Math.PI / 2, 1], [1.45, tz, Math.PI / 2, 1]].forEach(([x, z, r, c]) => add(at(chair(c ? M.chairG : M.chairC), x, 0, z, r), 1.2, 1.1));
    add(grp(box(1.5, .006, .3, M.linen, 0, .784, tz, .002), at(bouquet(1.25), -.12, .787, tz), at(lantern(), .28, .787, tz)), 1);
    // بوفيه
    const bf = grp(slab(2.3, .5, .2, .7, M.cream), at(slab(2.36, .56, .22, .03, M.cream), 0, .75, 0), at(slab(2.3, .5, .2, .012, M.gloss), 0, .785, 0)); bf.children.forEach(o => { o.rotation.x = -Math.PI / 2; }); bf.children[0].position.y = .08;
    for (let i = 0; i < 13; i++) for (const k of [-1, 1]) bf.add(cyl(.03, .03, .62, M.navy, k * (.5 + i * .046), .43, .245 - Math.max(0, i - 8) ** 2 * .009, 12));
    for (const k of [-1, 1]) bf.add(box(.45, .62, .02, M.bronze, k * .23, .43, .262, .004), box(.014, .2, .025, M.gold, k * .44, .47, .28, .004), at(lamp(.5), k * .92, .8, 0)); for (const a of [-1, 1]) bf.add(cyl(.02, .012, .1, M.gold, a * .9, .05, .15)); bf.add(shade(2.4, .6));
    add(at(bf, 0, 0, Z + .42), 1.8);
    const mr = cyl(.36, .36, .03, M.mirror, 0, 0, .05, 64); mr.rotation.x = Math.PI / 2; add(at(grp(mr, mesh(new T.TorusGeometry(.45, .075, 20, 72), M.cream), mesh(new T.TorusGeometry(.37, .022, 12, 72), M.gold, 0, 0, .055)), 0, 1.62, Z + .13), 1);
    const ch = grp(cyl(.008, .008, .62, M.gold, 0, 2.6, 0, 8), mesh(new T.TorusGeometry(.5, .018, 10, 72).rotateX(Math.PI / 2), M.gold, 0, 2.28, 0)); for (let i = 0; i < 10; i++) ch.add(quiet(mesh(new T.SphereGeometry(.055, 20, 14), M.led, Math.cos(i * .6283) * .5, 2.22, Math.sin(i * .6283) * .5))); add(at(ch, 0, 0, tz), .8, 2);
    // بوفيه أبيض بخط دهبي على الجنب
    add(at(grp(box(1.5, .84, .42, M.lacquer, 0, .5, 0), ...[-.5, 0, .5].flatMap(x => [box(.48, .78, .015, M.lacquer, x, .5, .212, .004), box(.012, .3, .02, M.gold, x + .18, .55, .23, .004)]), box(1.52, .015, .44, M.gold, 0, .915, 0, .004), box(1.4, .08, .36, M.gold, 0, .04, 0), at(bouquet(1.1), -.45, .925, 0), at(lantern(), .4, .925, 0), shade(1.55, .5)), -2.55, 0, .2, Math.PI / 2), 1.6);
  });

  /* ركنة العرض: رمادي سوفت، وترابيزة مضلّعة برخام */
  room(-12, (add, g) => {
    const pan = mesh(new T.PlaneGeometry(2.1, 2.78), M.marble, -1.72, 1.4, Z + .09); g.add(pan, slats(7, -.3, Z + .11, M.honey), led(2.7, -.62, 1.4, Z + .1), led(2.7, .02, 1.4, Z + .1));
    g.add(at(grp(box(.1, .2, .09, M.glass, 0, 0, 0), halo(.5, .8, 0, .1, .04)), -.3, 1.95, Z + .18));
    g.add(at(grp(box(.95, .3, .22, M.lacquer, 0, 0, 0, .05), box(.85, .012, .02, M.cap, 0, -.1, .11, .003)), 1.7, 2.42, Z + .18));
    add(at(rug(3.4, 2.5, '#8b7458', '#d6c8b2'), .25, 0, .45), .25);
    const S = M.sofa;
    add(grp(box(3.15, .34, .98, S, .05, .21, -1.78, .05), box(.98, .34, 1.35, S, -1.04, .21, -.66, .05), shade(3.3, 1.1, .05, -1.75), shade(1.1, 2.1, -1.04, -.95)), 1.1);
    add(box(2.96, .5, .22, S, -.05, .56, -2.18, .1), 1.6); add(box(.22, .5, 2.1, S, -1.43, .56, -1.12, .1), 1.6);
    const arm = grp(box(.26, .56, .98, S, 0, .34, 0, .06)); const roll = cyl(.15, .15, .98, S, 0, .6, 0, 32); roll.rotation.x = Math.PI / 2; roll.scale.set(1.05, 1, .8); arm.add(roll); add(at(arm, 1.68, 0, -1.78), 1.6);
    for (const [x, z, w, d] of [[-.02, -1.68, 1.02, .92], [1.02, -1.68, 1.02, .92], [-.92, -1.68, .82, .92], [-.92, -.62, .86, 1.24]]) { const c = pillow(w, d, .3, S, x, .47, z); c.rotation.x = -Math.PI / 2; add(c, 1.4); }
    for (const [x, z, r, w] of [[-.1, -1.98, 0, .82], [.72, -1.98, 0, .8], [1.32, -1.92, -.25, .56], [-1.24, -.35, Math.PI / 2, .74], [-1.24, -1.05, Math.PI / 2, .7], [-.98, -1.9, .75, .6]]) { const c = pillow(w, .48, .26, S, x, .78, z); c.rotation.set(-.2, r, 0, 'YXZ'); add(c, 1.3); }
    { const c = pillow(.5, .36, .18, S, 1.12, .7, -1.62); c.rotation.set(-.55, -.3, .08, 'YXZ'); add(c, 1.2); }
    const t = grp(at(flute(.5, .36, 44, M.honey), 0, .2, 0), cyl(.52, .52, .03, M.gold, 0, .035, 0, 64), cyl(.53, .53, .045, M.marble, 0, .41, 0, 72), cyl(.2, .2, .008, M.gold, -.06, .437, -.04, 48), at(bouquet(1.25), -.06, .44, -.04), at(lantern(), .25, .433, .1), shade(1.15, 1.15)); add(at(t, .55, 0, .2), 1.4, 1);
    const fl = grp(cyl(.16, .18, .03, M.gold, 0, .015, 0, 32), cyl(.013, .013, 1.5, M.gold, 0, .76, 0, 10), quiet(mesh(new T.CylinderGeometry(.17, .27, .32, 36, 1, true), new T.MeshStandardMaterial({ color: '#fff0d2', emissive: '#ffbf66', emissiveIntensity: 1, side: T.DoubleSide }), 0, 1.6, 0)), shade(.4, .4)); add(at(fl, 2.25, 0, -1.95), 1.5);
    add(at(plant(1.7), -2.35, 0, 1.2), 1.2);
  });

  /* البيت: أرضية وحيطان وشبابيك وباب */
  { const g = shellHome, W = 17.86, cx = -6, wall = (w, d, x, z, h = H) => g.add(box(w, h, d, M.wall, x, h / 2, z, .002), quiet(box(w + .01, .03, d + .01, M.cap, x, h + .015, z, .002)));
    const fl = mesh(new T.PlaneGeometry(W, F - Z), std({ map: floorTex, roughness: .2 }), cx, 0, (F + Z) / 2); fl.rotation.x = -Math.PI / 2; { const u = fl.geometry.attributes.uv; for (let i = 0; i < u.count; i++) u.setXY(i, u.getX(i) * W / 1.5, u.getY(i) * (F - Z) / 1.5); } g.add(fl, box(W + .3, .34, F - Z + .3, M.cap, cx, -.18, (F + Z) / 2, .03));
    wall(W + .3, .16, cx, Z); for (const x of [2.93, -14.93]) wall(.16, F - Z, x, (F + Z) / 2); for (const x of [-3, -9]) wall(.14, 2.9, x, Z + 1.45); wall(W + .3, .12, cx, F, .16);
    g.add(box(W, .1, .03, M.cap, cx, .05, Z + .095, .004));
    const window_ = (x, z, side) => { const o = at(grp(new T.Mesh(new T.PlaneGeometry(1.5, 1.7), M.sky), ...[[1.62, .07, 0, .87], [1.62, .07, 0, -.87], [.07, 1.8, -.78, 0], [.07, 1.8, .78, 0], [.04, 1.7, 0, 0]].map(([w, h, a, b]) => box(w, h, .06, M.lacquer, a, b, .01, .004)), ...[-1, 1].flatMap(k => [0, 1, 2, 3].map(i => { const c = cyl(.055, .06, 2.35, M.sheet, k * (.72 + i * .085), -.18, .1 + (i % 2) * .03, 12); return c; })), cyl(.014, .014, 2.3, M.gold, 0, 1.02, .1, 8)), x, 1.5, z, side); o.children.at(-1).rotation.z = Math.PI / 2; g.add(quiet(o)); };
    window_(2.83, 2.3, -Math.PI / 2); window_(-14.83, -.4, Math.PI / 2);
    // باب الشقة وكونسول المدخل
    g.add(at(grp(box(1, 2.2, .06, M.dark, 0, 1.1, 0), box(1.12, .06, .08, M.gold, 0, 2.23, 0), box(.05, 2.24, .08, M.gold, -.53, 1.12, 0), box(.05, 2.24, .08, M.gold, .53, 1.12, 0), box(.03, .28, .06, M.gold, .4, 1.05, .05)), -14.83, 0, 2.9, Math.PI / 2));
    g.add(at(plant(1.6), 2.4, 0, 3.6), at(plant(1.4), -9, 0, 1.05), at(plant(1.4), -3, 0, 1.05), at(rug(7.5, .85, '#7a2f2a', '#c9a97e'), -6.5, 0, 3), at(rug(1.3, .7, '#5a4632', '#8f7657'), -14.1, 0, 2.9));
  }
  const warm = [0, -6, -12].map(x => { const l = new T.PointLight('#ffcf8f', 5, 6, 1.7); l.position.set(x, 2.3, -1); flat.add(l); return l; });

  /* ---------- الكاميرا ---------- */
  const cam = new T.PerspectiveCamera(40, 1, .1, 90);
  let portrait = false, keys = [];
  function plan() {
    const P = portrait;
    keys = [
      [.13, [0, 1.5, P ? 9.5 : 7.4], [-.2, 1.1, -1]], [.24, P ? [.9, 1.75, 7] : [.9, 1.55, 4.3], [-.5, 1, -1.2]], [.34, P ? [-1.2, 1.6, 6.2] : [-1.5, 1.4, 3.5], P ? [-.55, .95, -1.2] : [-.1, .95, -1.2]],
      [.45, P ? [-4.9, 1.95, 7] : [-4.7, 1.75, 4.6], [-6, 1, -.6]], [.555, P ? [-6.9, 1.8, 6.1] : [-7, 1.55, 3.9], [-6, .95, -.6]],
      [.665, P ? [-10.7, 1.9, 7] : [-10.6, 1.75, 4.5], [-12, .85, -1]], [.775, P ? [-12.4, 1.75, 6] : [-12.2, 1.5, 3.7], [-12, .8, -1]],
      [.9, P ? [-3, 28, 6] : [-9, 10.5, 16.5], P ? [-6, 0, .8] : [-6.2, .4, .4]], [1, P ? [-1, 33, 1] : [-6, 14.5, 19.8], P ? [-6, 0, .85] : [-6, 0, .7]],
    ];
  }
  const A = new T.Vector3(), B = new T.Vector3();
  function camAt(p) {
    let i = 0; while (i < keys.length - 2 && p > keys[i + 1][0]) i++;
    const t = ease(span(p, keys[i][0], keys[i + 1][0])), lerp = (n, v) => v.set(...keys[i][n]).lerp(B.set(...keys[i + 1][n]), t);
    lerp(1, cam.position); lerp(2, A);
  }
  function resize() {
    const w = canvas.clientWidth || innerWidth, h = canvas.clientHeight || innerHeight;
    renderer.setSize(w, h, false); cam.aspect = w / h; portrait = w / h < .85; plan();
    // نرفع المشهد على الموبايل عشان الكلام تحته، ونزقّه للشمال على الشاشات العريضة
    if (portrait) cam.setViewOffset(w, h, 0, h * .13, w, h); else cam.setViewOffset(w, h, w * (document.documentElement.dir === 'ltr' ? -.17 : .17), 0, w, h);
    dirty = true;
  }
  const windows = [[.15, .27], [.365, .475], [.585, .695]];
  let opened = false, cur = opts.start ?? 0, target = cur, dirty = true, born = performance.now(), mx = 0, my = 0, sx = 0, sy = 0, running = true, visible = true, slow = 0, last = 0;

  function assemble(p) {
    let ch = false;
    rooms.forEach((r, i) => {
      const k = opts.built ? 1 : span(p, ...windows[i]); if (k === r.k) return; r.k = k; ch = true;
      const n = r.parts.length;
      r.parts.forEach((q, j) => { const s = j / n * .68, t = span(k, s, s + .32), e = back(t); q.o.visible = t > .002; q.o.position.y = q.y + q.drop * (1 - e); q.o.rotation.y = q.ry + q.spin * (1 - e); q.o.scale.setScalar(.55 + .45 * Math.min(1, t * 1.8)); });
    });
    return ch;
  }
  function draw(now) {
    if (!opened) { opened = true; born = now; }
    const p = cur, inSea = p < .125 && !opts.built;
    cam.fov = portrait ? 44 : 40;
    if (inSea) {
      // لفة كاملة، والضهر يترفع وينزل في مكانه، وبعدها حركة هادية
      const t = (now - born) / 1000, i = opts.still ? 1 : ease(clamp((t - .35) / 2.6)), s = ease(span(p, 0, .115));
      stage3.rotation.y = -.42 + i * Math.PI * 2 + (opts.still ? 0 : Math.sin(Math.max(0, t - 2.9) * .5) * .3) + sx * .3 + s * .42;
      const lift = Math.sin(Math.PI * clamp((t - .5) / 2.1)) * (opts.still ? 0 : .5); rest.position.y = lift; twin.children[1].position.y = lift;
      key.position.x = -3 + Math.sin(t * .6) * 1.6; dust.rotation.y = t * .02;
      const d0 = portrait ? 7.6 : 4.9; A.set(0, (portrait ? 1.02 : 1.12) - s * .22, 0); cam.position.set(sx * .3, 1.5 - s * .5 - sy * .15, d0 + (.75 - d0) * s);
      cam.lookAt(A); cam.updateProjectionMatrix(); renderer.render(sea, cam);
    } else {
      camAt(Math.max(p, .13)); const o = 1 - span(p, .8, .9);
      cam.position.x += sx * .35 * o; cam.position.y -= sy * .15 * o;
      if (portrait && p > .775) { const q = ease(span(p, .79, .9)); cam.up.set(-q, 1 - q * .9, 0).normalize(); } else cam.up.set(0, 1, 0);
      cam.lookAt(A); cam.updateProjectionMatrix();
      { const u = opts.built ? 1 : span(p, .765, portrait ? .8 : .83); ceil.visible = u < .98; ceil.position.y = u * u * 7; }
      const over = p > .79, cx = over ? -6 : A.x, r = over ? 10.5 : 5, sc = sun.shadow.camera;
      if (Math.abs(sun.target.position.x - cx) > .01 || sc.right !== r) { sun.target.position.set(cx, 0, 0); sun.position.set(cx + 3.2, 9, 7); sc.left = -r; sc.right = r; sc.top = r; sc.bottom = -r; sc.updateProjectionMatrix(); dirty = true; }
      if (assemble(p) || dirty) renderer.shadowMap.needsUpdate = true;
      renderer.render(flat, cam);
    }
    dirty = false; return inSea;
  }
  function loop(now) {
    if (!running) return; requestAnimationFrame(loop); if (!visible) { last = 0; return; }
    const dt = last ? Math.min(100, now - last) : 16; last = now;
    const f = 1 - Math.exp(-dt / 110); cur += (target - cur) * f; if (Math.abs(target - cur) < .00004) cur = target;
    sx += (mx - sx) * f * .6; sy += (my - sy) * f * .6;
    const moving = cur !== target || Math.abs(mx - sx) + Math.abs(my - sy) > .002 || cur < .125 || dirty;
    if (moving) { draw(now); opts.onFrame?.(cur); slow = dt > 34 ? slow + 1 : Math.max(0, slow - 1); if (slow > 40 && dpr > 1) { dpr = Math.max(1, dpr - .35); renderer.setPixelRatio(dpr); resize(); slow = 0; } }
  }
  resize(); new ResizeObserver(resize).observe(canvas);
  if (matchMedia('(hover:hover)').matches) addEventListener('pointermove', e => { mx = e.clientX / innerWidth * 2 - 1; my = e.clientY / innerHeight * 2 - 1; }, { passive: true });
  assemble(cur); if (!opts.still) { rooms.forEach(r => r.parts.forEach(q => { q.o.visible = true; })); renderer.compileAsync(flat, cam).catch(() => {}).then(() => { rooms.forEach(r => { r.k = -1; }); dirty = true; }); }
  if (!opts.still) requestAnimationFrame(loop);
  return {
    set: p => { target = clamp(p); }, jump: p => { cur = target = clamp(p); dirty = true; }, show: v => { visible = v; dirty = true; },
    shot: (pos, tgt, fov = 34, r = 4.6) => { assemble(1); cam.clearViewOffset(); cam.fov = fov; cam.up.set(0, 1, 0); cam.position.set(...pos); cam.lookAt(...tgt); cam.updateProjectionMatrix(); sun.target.position.set(tgt[0], 0, 0); sun.position.set(tgt[0] + 4, 8.5, 6.5); const c = sun.shadow.camera; c.left = c.bottom = -r; c.right = c.top = r; c.updateProjectionMatrix(); renderer.shadowMap.needsUpdate = true; renderer.render(flat, cam); },
    fabric: c => { M.sofa.color.set(c); dirty = true; }, still: (p) => { cur = p; dirty = true; draw(performance.now()); }, resize,
    stop: () => { running = false; renderer.dispose(); },
  };
}
