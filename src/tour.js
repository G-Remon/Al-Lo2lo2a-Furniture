// "ادخل المعرض": مشهد الصدفة ثم شقة من ثلاث غرف تتركّب قطعها مع النزول في الصفحة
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
      const y = rnd() * h, a = 1 + rnd() * 3, f = 1 + rnd() * 2, o = rnd() * 6;
      g.strokeStyle = rnd() > .45 ? dark : light; g.globalAlpha = .08 + rnd() * .2; g.lineWidth = .5 + rnd() * 2;
      g.beginPath();
      for (let x = 0; x <= w; x += 16) g.lineTo(x, y + Math.sin(x / w * 6.283 * f + o) * a);
      g.stroke();
    }
    g.globalAlpha = 1;
  };
}
function planks(g, w, h) {
  const n = 8, ph = h / n;
  for (let r = 0; r < n; r++) for (let k = 0; k < 2; k++) {
    const l = 44 + rnd() * 9, x = k * w / 2 + (r % 2) * w / 4;
    g.fillStyle = `hsl(${26 + rnd() * 5} 38% ${l}%)`; g.fillRect(x, r * ph, w / 2, ph); g.fillRect(x - w, r * ph, w / 2, ph);
    for (let i = 0; i < 9; i++) { g.fillStyle = `rgba(60,30,12,${.04 + rnd() * .09})`; g.fillRect(x + rnd() * 60, r * ph + rnd() * ph, w / 2 - 60 * rnd(), 1 + rnd() * 1.5); }
    g.fillStyle = 'rgba(40,20,8,.55)'; g.fillRect(x, r * ph, 1.5, ph); g.fillRect(x, r * ph, w / 2, 1.5);
  }
}
const noise = (g, w, h) => { const d = g.createImageData(w, h); for (let i = 0; i < d.data.length; i += 4) { const v = 110 + ((i / 4 + ((i / 4 / w) | 0)) % 2) * 50 + rnd() * 70; d.data[i] = d.data[i + 1] = d.data[i + 2] = v; d.data[i + 3] = 255; } g.putImageData(d, 0, 0); };

export function createTour(canvas, opts = {}) {
  const small = Math.min(innerWidth, innerHeight) < 620;
  const renderer = new T.WebGLRenderer({ canvas, antialias: !small || devicePixelRatio < 2, powerPreference: 'high-performance', preserveDrawingBuffer: !!opts.still });
  let dpr = Math.min(devicePixelRatio || 1, small ? 1.75 : 2);
  renderer.setPixelRatio(dpr);
  renderer.toneMapping = T.ACESFilmicToneMapping; renderer.toneMappingExposure = 1.02;
  renderer.shadowMap.enabled = true; renderer.shadowMap.type = T.PCFShadowMap; renderer.shadowMap.autoUpdate = false;
  const pm = new T.PMREMGenerator(renderer), env = pm.fromScene(new RoomEnvironment(), .04).texture;

  const woodTex = canvasTex(512, 512, grain('#74502f', '#2f1b0d', '#a87f52'));
  const darkTex = canvasTex(512, 512, grain('#432a1a', '#1c1008', '#6d4c31'));
  const weave = canvasTex(128, 128, noise, 5, 5, false);
  const std = o => new T.MeshStandardMaterial({ roughness: .7, ...o });
  const M = {
    wood: std({ map: woodTex, roughness: .48 }), dark: std({ map: darkTex, roughness: .42 }),
    gold: std({ color: '#c59a45', metalness: .95, roughness: .28 }),
    linen: std({ color: '#f3e9d8', bumpMap: weave, bumpScale: .5, roughness: .95 }),
    sheet: std({ color: '#fffaf1', roughness: .92 }),
    head: std({ color: '#a98a68', bumpMap: weave, bumpScale: .6, roughness: .95 }),
    sofa: std({ color: '#c9b08c', bumpMap: weave, bumpScale: .7, roughness: .95 }),
    cushion: std({ color: '#7d5a34', bumpMap: weave, bumpScale: .6, roughness: .95 }),
    seat: std({ color: '#d9c6a5', bumpMap: weave, bumpScale: .5, roughness: .95 }),
    marble: std({ color: '#f1e8da', roughness: .22 }), leaf: std({ color: '#5d6b3b', roughness: .8, side: T.DoubleSide }),
    mirror: std({ color: '#efe6d6', metalness: 1, roughness: .06 }),
    glow: new T.MeshBasicMaterial({ color: '#ffe2ab' }),
  };

  /* ---------- مشهد الصدفة ---------- */
  const sea = new T.Scene(); sea.environment = env; sea.environmentIntensity = .55; sea.background = new T.Color('#2a180e');
  const key = new T.SpotLight('#ffdca0', 60, 14, .7, .9); key.position.set(-2.2, 4, 3); sea.add(key, key.target);
  const rim = new T.PointLight('#c59a45', 14, 10); rim.position.set(2.6, 1.2, -1.8); sea.add(rim);
  function shellGeo(sign) {
    const A = 104, R = 26, pos = [], uv = [], ix = [], col = [], c0 = new T.Color('#fff1e2'), c1 = new T.Color('#e9b9a0'), c2 = new T.Color('#a86f35'), cc = new T.Color();
    for (let i = 0; i <= A; i++) for (let j = 0; j <= R; j++) {
      const s = i / A * 2 - 1, th = s * 1.42, t = j / R, rib = Math.cos(s * Math.PI * 13);
      const r = 1.5 * t * (1 - .16 * s ** 4) * (1 + .025 * rib * t * t);
      const dep = .5 * Math.sin(Math.PI * Math.min(1, t ** .75 * .96 + .02)) * (1 - .45 * s * s) + .034 * rib * t;
      pos.push(r * Math.sin(th), sign * dep, r * Math.cos(th)); uv.push(i / A, t); cc.copy(c0).lerp(c1, clamp(t * 1.5)).lerp(c2, clamp((t - .55) * 1.7)); cc.multiplyScalar(.86 + .14 * rib); col.push(cc.r, cc.g, cc.b);
      if (i < A && j < R) { const a = i * (R + 1) + j, b = a + R + 1; ix.push(a, b, a + 1, b, b + 1, a + 1); }
    }
    const g = new T.BufferGeometry(); g.setAttribute('position', new T.Float32BufferAttribute(pos, 3)); g.setAttribute('uv', new T.Float32BufferAttribute(uv, 2)); g.setAttribute('color', new T.Float32BufferAttribute(col, 3)); g.setIndex(ix); g.computeVertexNormals(); return g;
  }
  const nacre = new T.MeshPhysicalMaterial({ vertexColors: true, roughness: .3, metalness: .12, iridescence: 1, iridescenceIOR: 1.6, iridescenceThicknessRange: [180, 520], clearcoat: .7, clearcoatRoughness: .25, side: T.DoubleSide });
  const shell = new T.Group(), lid = new T.Group(); shell.add(new T.Mesh(shellGeo(-1), nacre), lid); lid.add(new T.Mesh(shellGeo(1), nacre));
  shell.children[0].position.z = lid.position.z = -.75;
  const pearl = new T.Mesh(new T.SphereGeometry(.36, 64, 48), new T.MeshPhysicalMaterial({ color: '#fbf3e4', roughness: .16, iridescence: .9, iridescenceIOR: 1.45, iridescenceThicknessRange: [120, 380], clearcoat: 1, clearcoatRoughness: .08, sheen: .5, sheenColor: new T.Color('#ffd9c0') }));
  pearl.position.set(0, .02, .12); shell.add(pearl); sea.add(shell);
  const dustGeo = new T.BufferGeometry(), dp = []; for (let i = 0; i < 130; i++) dp.push((rnd() - .5) * 7, (rnd() - .5) * 6, (rnd() - .6) * 5);
  dustGeo.setAttribute('position', new T.Float32BufferAttribute(dp, 3));
  const dust = new T.Points(dustGeo, new T.PointsMaterial({ color: '#e7c27a', size: .018, transparent: true, opacity: .7 })); sea.add(dust);

  /* ---------- الشقة ---------- */
  const flat = new T.Scene(); flat.environment = env; flat.environmentIntensity = .42; flat.background = new T.Color('#23140b'); flat.fog = new T.Fog('#23140b', 30, 60);
  const sun = new T.DirectionalLight('#ffe3b8', 2.7); sun.castShadow = true; sun.shadow.mapSize.setScalar(small ? 1024 : 2048); sun.shadow.radius = 5; sun.shadow.bias = -.0006; sun.shadow.normalBias = .03;
  Object.assign(sun.shadow.camera, { near: 1, far: 26 }); flat.add(sun, sun.target, new T.HemisphereLight('#fff1da', '#6b4327', .75));

  const geoCache = {};
  const rbox = (w, h, d, r) => geoCache[[w, h, d, r]] ||= new RoundedBoxGeometry(w, h, d, r > .03 ? 4 : 2, Math.min(r, w / 2.01, h / 2.01, d / 2.01));
  const mesh = (g, m, x, y, z) => { const o = new T.Mesh(g, m); o.position.set(x, y, z); o.castShadow = o.receiveShadow = true; return o; };
  const box = (w, h, d, m, x, y, z, r = .012) => mesh(rbox(w, h, d, r), m, x, y, z);
  const cyl = (a, b, h, m, x, y, z, s = 24) => mesh(new T.CylinderGeometry(a, b, h, s), m, x, y, z);

  const rooms = [];
  function room(cx, wall, build) {
    const g = new T.Group(); g.position.x = cx; flat.add(g);
    const W = 5.6, D = 4.8, wm = std({ color: wall, roughness: .95 });
    const fl = mesh(new T.PlaneGeometry(W, D), std({ map: floorTex, roughness: .5 }), 0, 0, 0); fl.rotation.x = -Math.PI / 2; g.add(fl);
    g.add(box(W, 2.8, .1, wm, 0, 1.4, -D / 2, .002), box(W, .12, .03, M.dark, 0, .06, -D / 2 + .06, .004));
    const parts = [];
    // كل جزء ينزل من فوق في دوره
    const add = (o, drop = 1.6, spin = 0) => { g.add(o); parts.push({ o, y: o.position.y, ry: o.rotation.y, drop, spin }); return o; };
    build(add, g, D); rooms.push({ g, parts, cx, k: -1 });
  }
  const floorTex = canvasTex(1024, 1024, planks, 1.7, 1.5);
  const grp = (...c) => { const g = new T.Group(); g.add(...c); return g; };
  const at = (o, x, y, z, ry = 0) => { o.position.set(x, y, z); o.rotation.y = ry; return o; };
  const lamp = (h = .5) => grp(cyl(.07, .09, .03, M.gold, 0, .015, 0), cyl(.012, .012, h * .55, M.gold, 0, h * .28, 0, 10), (() => { const s = mesh(new T.CylinderGeometry(.09, .15, .2, 28, 1, true), new T.MeshStandardMaterial({ color: '#fff0d2', emissive: '#ffbf66', emissiveIntensity: 1.1, side: T.DoubleSide }), 0, h * .55 + .1, 0); s.castShadow = false; return s; })());
  const art = (w, h, x, y, z, a, b) => grp(box(w, h, .04, M.gold, x, y, z, .005), mesh(new T.PlaneGeometry(w - .06, h - .06), std({ map: canvasTex(256, 320, (g, W, H) => { g.fillStyle = a; g.fillRect(0, 0, W, H); g.fillStyle = b; g.beginPath(); g.arc(W * .5, H * .42, W * .26, 0, 7); g.fill(); g.fillStyle = '#3a2316'; g.beginPath(); g.moveTo(0, H); g.quadraticCurveTo(W * .4, H * .55, W, H * .8); g.lineTo(W, H); g.fill(); }) }), x, y, z + .022));
  function plant(h = 1.5) {
    const g = grp(cyl(.2, .15, .36, M.marble, 0, .18, 0));
    for (let i = 0; i < 15; i++) {
      const s = new T.Shape(); s.moveTo(0, 0); s.quadraticCurveTo(.13, .3, 0, .72); s.quadraticCurveTo(-.13, .3, 0, 0);
      const l = mesh(new T.ShapeGeometry(s, 6), M.leaf, 0, .34 + i % 4 * h * .1, 0); l.rotation.set(.25 + rnd() * .65, i * 2.4, 0, 'YXZ'); l.scale.setScalar(.75 + rnd() * .6); g.add(l);
    } return g;
  }
  const rug = (w, d, c, c2) => { const o = grp(box(w, .025, d, std({ color: c, roughness: 1, bumpMap: weave, bumpScale: 1 }), 0, .013, 0, .01), box(w - .24, .027, d - .24, std({ color: c2, roughness: 1, bumpMap: weave, bumpScale: 1 }), 0, .014, 0, .01)); return o; };

  // غرفة النوم
  room(0, '#b79a78', (add, g, D) => {
    const z = -D / 2;
    for (let i = 0; i < 26; i++) g.add(box(.07, 2.75, .05, M.wood, -1.62 + i * .13, 1.38, z + .075, .008));
    add(at(rug(3.3, 2.5, '#8a6a47', '#eadcc4'), 0, 0, .25), .3);
    add(at(grp(box(2, .26, 2.12, M.wood, 0, .19, 0, .03), box(1.7, .07, 1.8, M.dark, 0, .035, 0)), 0, 0, -.95), 1.4);
    const hb = grp(box(2.5, 1.28, .1, M.dark, 0, .64, 0, .03)); for (let i = 0; i < 6; i++) hb.add(box(.385, 1.08, .14, M.head, -.985 + i * .394, .69, .06, .06));
    add(at(hb, 0, 0, z + .19), 2);
    add(box(1.86, .28, 2, M.sheet, 0, .45, -.95, .1), 1.8);
    add(grp(box(1.94, .13, 1.4, M.linen, 0, .6, -.62, .06), box(1.96, .15, .34, M.sheet, 0, .62, -1.2, .07)), 1.8);
    add(box(1.98, .05, .62, M.cushion, 0, .68, -.28, .025), 1.8);
    add(grp(...[-.46, .46].map(x => { const p = box(.74, .2, .46, M.sheet, x, .74, -1.68, .1); p.rotation.x = .5; return p; }), ...[-.3, .3].map(x => { const p = box(.46, .16, .42, M.cushion, x, .79, -1.42, .08); p.rotation.x = .8; return p; })), 1.7);
    for (const s of [-1, 1]) add(at(grp(box(.52, .46, .42, M.wood, 0, .3, 0, .02), box(.47, .19, .02, M.dark, 0, .41, .215), box(.47, .19, .02, M.dark, 0, .2, .215), box(.14, .015, .03, M.gold, 0, .41, .235), box(.14, .015, .03, M.gold, 0, .2, .235), at(lamp(), 0, .53, 0)), s * 1.56, 0, -1.95), 1.5, s * .8);
    // دولاب
    const w = grp(box(1.5, 2.3, .6, M.wood, 0, 1.16, 0, .015)); for (let i = 0; i < 3; i++) { w.add(box(.485, 2.2, .025, i === 1 ? M.mirror : M.dark, -.492 + i * .492, 1.17, .305)); if (i !== 1) w.add(box(.018, .7, .03, M.gold, -.492 + i * .492 + (i ? -.19 : .19), 1.15, .33)); }
    add(at(w, 2.38, 0, -.2, -Math.PI / 2), 2.6);
    // تسريحة
    const mir = mesh(new T.CylinderGeometry(.42, .42, .03, 56), M.mirror, 0, 1.42, -.17); mir.rotation.x = Math.PI / 2; const ring = mesh(new T.TorusGeometry(.43, .018, 10, 64), M.gold, 0, 1.42, -.15);
    add(at(grp(box(1.2, .2, .42, M.wood, 0, .74, 0, .02), ...[-1, 1].flatMap(a => [-1, 1].map(b => cyl(.018, .012, .64, M.gold, a * .54, .32, b * .16, 10))), box(.55, .13, .02, M.dark, -.29, .74, .215), box(.55, .13, .02, M.dark, .29, .74, .215), mir, ring, at(lamp(.36), .42, .84, 0)), -2.45, 0, -.1, Math.PI / 2), 1.8);
    add(at(grp(cyl(.24, .24, .36, M.head, 0, .24, 0, 36), cyl(.2, .2, .05, M.gold, 0, .03, 0, 36)), -1.86, 0, -.1), 1);
  });

  // السفرة
  room(-6, '#432a1b', (add, g, D) => {
    const z = -D / 2;
    g.add(box(5.6, .03, .03, M.gold, 0, 1.02, z + .065, .004));
    add(at(rug(3.4, 2.4, '#c59a45', '#efe2cb'), 0, 0, 0), .3);
    const top = mesh(new T.CylinderGeometry(1, 1, .06, 72), M.marble, 0, .76, 0); top.scale.set(1.12, 1, .66);
    const lip = mesh(new T.CylinderGeometry(.97, .8, .06, 72), M.dark, 0, .7, 0); lip.scale.set(1.12, 1, .66);
    add(grp(...[-.5, .5].map(x => grp(cyl(.17, .24, .66, M.dark, x, .34, 0, 32), cyl(.27, .27, .03, M.gold, x, .015, 0, 32)))), 1.4);
    add(grp(top, lip), 2);
    const chair = () => { const b = mesh(new T.CylinderGeometry(.27, .25, .46, 32, 1, true, -Math.PI * .38, Math.PI * .76), M.seat, 0, .73, 0); b.material = chairMat; b.receiveShadow = false; return grp(cyl(.255, .23, .1, M.seat, 0, .47, 0, 36), b, ...[-1, 1].flatMap(a => [-1, 1].map(c => cyl(.016, .011, .43, M.dark, a * .16, .215, c * .16, 10)))); };
    const chairMat = M.seat.clone(); chairMat.side = T.DoubleSide;
    [[-.5, .84, 0], [.5, .84, 0], [-.5, -.84, Math.PI], [.5, -.84, Math.PI], [-1.34, 0, -Math.PI / 2], [1.34, 0, Math.PI / 2]].forEach(([x, zz, r]) => add(at(chair(), x, 0, zz, r), 1.3, 1.2));
    const v = grp(mesh(new T.LatheGeometry([[0, 0], [.07, 0], [.1, .08], [.07, .2], [.035, .26], [.05, .3]].map(a => new T.Vector2(...a)), 32), M.gold, 0, 0, 0)); for (let i = 0; i < 7; i++) { const l = mesh(new T.SphereGeometry(.035, 12, 8), M.sheet, Math.sin(i * 2.4) * .09, .4 + (i % 3) * .06, Math.cos(i * 2.4) * .09); v.add(l); }
    add(at(v, 0, .79, 0), 1);
    // بوفيه ومراية
    const bf = grp(box(2.3, .78, .46, M.wood, 0, .5, 0, .02), box(2.1, .1, .36, M.gold, 0, .05, 0)); for (let i = 0; i < 4; i++) bf.add(box(.54, .68, .02, M.dark, -.84 + i * .56, .5, .235), box(.015, .3, .02, M.gold, -.84 + i * .56 + (i % 2 ? -.22 : .22), .5, .255));
    add(at(grp(bf, at(lamp(.55), -.9, .89, 0), at(lamp(.55), .9, .89, 0)), 0, 0, z + .32), 1.9);
    const mr = mesh(new T.CylinderGeometry(.5, .5, .03, 64), M.mirror, 0, 1.78, z + .09); mr.rotation.x = Math.PI / 2; add(grp(mr, mesh(new T.TorusGeometry(.52, .03, 12, 72), M.gold, 0, 1.78, z + .1)), 1.2);
    const ch = grp(cyl(.008, .008, .7, M.gold, 0, 2.55, 0, 8), mesh(new T.TorusGeometry(.5, .018, 10, 72).rotateX(Math.PI / 2), M.gold, 0, 2.18, 0)); for (let i = 0; i < 10; i++) { const s = mesh(new T.SphereGeometry(.058, 20, 14), M.glow, Math.cos(i * .6283) * .5, 2.12, Math.sin(i * .6283) * .5); s.castShadow = false; ch.add(s); }
    add(ch, .9, 2);
    add(at(plant(), -2.35, 0, -1.9), 1.2); 
  });

  // الركنة
  room(-12, '#d8c4a2', (add, g, D) => {
    const z = -D / 2;
    add(at(rug(3.5, 2.6, '#5a3520', '#e8d8bd'), .1, 0, .35), .3);
    const S = M.sofa, L = .94;
    add(grp(box(3, .2, L, M.dark, 0, .15, z + .62, .03), box(L, .2, 1.3, M.dark, -1.03, .15, z + 1.7, .03)), 1.2);
    for (let i = 0; i < 3; i++) add(box(.98, .24, .86, S, -1 + i, .37, z + .66, .09), 1.5);
    add(box(.9, .24, 1.26, S, -1.04, .37, z + 1.74, .09), 1.5);
    add(box(3, .6, .24, S, 0, .54, z + .24, .1), 1.8);
    add(box(.24, .6, 2.1, S, -1.6, .54, z + 1.3, .1), 1.8); add(box(.22, .46, .96, S, 1.6, .42, z + .64, .1), 1.8);
    for (let i = 0; i < 3; i++) { const c = box(.92, .42, .2, S, -.98 + i * .98, .66, z + .44, .1); c.rotation.x = -.16; add(c, 1.6); }
    [[-1.2, .3, M.cushion], [-.75, -.2, M.linen], [1.2, -.3, M.cushion]].forEach(([x, r, m]) => { const c = box(.46, .46, .17, m, x, .7, z + .64, .085); c.rotation.set(-.25, r, r * .4); add(c, 1.3); });
    add(at(grp(cyl(.46, .46, .05, M.marble, 0, .38, 0, 56), cyl(.3, .34, .34, M.dark, 0, .18, 0, 40), cyl(.27, .27, .04, M.wood, .52, .27, .22, 40), cyl(.03, .03, .26, M.gold, .52, .13, .22, 12), cyl(.05, .035, .1, M.gold, -.1, .45, .05)), .45, 0, .55), 1.4, 1);
    // كرسي مفرد
    add(at(grp(box(.82, .24, .78, M.cushion, 0, .34, 0, .1), box(.82, .52, .2, M.cushion, 0, .62, -.32, .1), box(.16, .3, .74, M.cushion, -.4, .52, 0, .07), box(.16, .3, .74, M.cushion, .4, .52, 0, .07), box(.7, .16, .66, M.dark, 0, .14, 0)), 1.95, 0, .75, -1), 1.5, -1);
    add(art(.82, 1.06, -.55, 1.72, z + .08, '#efe0c6', '#c59a45'), 1); add(art(.82, 1.06, .5, 1.72, z + .08, '#8a5a2c', '#fbf7f0'), 1);
    const fl = grp(cyl(.16, .18, .03, M.gold, 0, .015, 0, 32), cyl(.013, .013, 1.5, M.gold, 0, .76, 0, 10)); const sh = mesh(new T.CylinderGeometry(.17, .27, .32, 36, 1, true), new T.MeshStandardMaterial({ color: '#fff0d2', emissive: '#ffbf66', emissiveIntensity: 1, side: T.DoubleSide }), 0, 1.6, 0); sh.castShadow = false; fl.add(sh);
    add(at(fl, 2.2, 0, -1.85), 1.6); add(at(plant(1.7), -2.35, 0, 1.4), 1.2);
  });
  // حيطان جانبية وفواصل
  for (const x of [2.85, -3, -9, -14.85]) for (const [d, zz] of (x === -3 || x === -9) ? [[2.6, -1.1]] : [[4.8, 0]]) flat.add(box(.12, 2.8, d, std({ color: '#cdb491', roughness: .95 }), x, 1.4, zz, .002));
  const base = box(18.4, .3, 5.4, M.dark, -6, -.17, 0, .03); flat.add(base);

  /* ---------- الكاميرا ---------- */
  const cam = new T.PerspectiveCamera(40, 1, .1, 90);
  let portrait = false, keys = [];
  function plan() {
    const P = portrait;
    keys = [
      [.13, [0, 1.5, P ? 10 : 7.6], [0, 1, -1]], [.24, P ? [1.5, 1.9, 7.6] : [1.7, 1.6, 4.7], [0, .8, -1]], [.34, P ? [-1.7, 1.6, 6.8] : [-1.3, 1.35, 4], [0, .75, -1]],
      [.45, P ? [-4.6, 2, 7.6] : [-4.6, 1.8, 4.9], [-6, .85, -.4]], [.555, P ? [-7.4, 1.9, 6.6] : [-7.1, 1.6, 4.1], [-6, .8, -.4]],
      [.665, P ? [-10.3, 2, 7.8] : [-10.6, 1.8, 4.9], [-12, .7, -.8]], [.775, P ? [-12.6, 1.8, 6.8] : [-12.3, 1.55, 4.2], [-12, .65, -.8]],
      [.9, P ? [1, 32, 1] : [-7.5, 14, 21], [-6, 0, 0]], [1, P ? [0, 36, .2] : [-6, 19, 21], [-6, 0, 0]],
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
    if (portrait) cam.setViewOffset(w, h, 0, h * .13, w, h); else cam.setViewOffset(w, h, w * .17, 0, w, h);
    dirty = true;
  }
  const windows = [[.15, .27], [.365, .475], [.585, .695]];
  let cur = opts.start ?? 0, target = cur, dirty = true, born = performance.now(), mx = 0, my = 0, sx = 0, sy = 0, running = true, visible = true, slow = 0, last = 0;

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
    const p = cur, inSea = p < .125 && !opts.built;
    cam.fov = portrait ? 44 : 40;
    if (inSea) {
      const t = (now - born) / 1000, intro = opts.still ? 1 : ease(clamp((t - .25) / 1.9)), s = ease(span(p, 0, .1));
      lid.rotation.x = -(.12 + intro * 1.18 + s * .55); shell.rotation.set(.34 - s * .2, Math.sin(t * .35) * .12 + sx * .25, 0); shell.position.y = (portrait ? -.1 : -.25) + Math.sin(t * .8) * .025;
      pearl.scale.setScalar(.85 + .15 * intro); pearl.rotation.y = t * .3;
      dust.rotation.y = t * .02; const d0 = portrait ? 7.6 : 4.9;
      A.set(0, portrait ? .12 : .16, .1); cam.position.set(sx * .3, 1.15 - s * .95 - sy * .15, d0 + (.62 - d0) * s);
      cam.lookAt(A); cam.updateProjectionMatrix(); renderer.render(sea, cam);
    } else {
      camAt(Math.max(p, .13)); const o = 1 - span(p, .8, .9);
      cam.position.x += sx * .35 * o; cam.position.y -= sy * .15 * o;
      if (portrait && p > .775) { const q = span(p, .775, .9); cam.up.set(-q, 1 - q * .9, 0).normalize(); } else cam.up.set(0, 1, 0);
      cam.lookAt(A); cam.updateProjectionMatrix();
      const over = p > .79, cx = over ? -6 : A.x, r = over ? 10 : 4.6, sc = sun.shadow.camera;
      if (Math.abs(sun.target.position.x - cx) > .01 || sc.right !== r) { sun.target.position.set(cx, 0, 0); sun.position.set(cx + 4, 8.5, 6.5); sc.left = -r; sc.right = r; sc.top = r; sc.bottom = -r; sc.updateProjectionMatrix(); dirty = true; }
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
  assemble(cur);
  if (!opts.still) requestAnimationFrame(loop);
  return {
    set: p => { target = clamp(p); }, jump: p => { cur = target = clamp(p); dirty = true; }, show: v => { visible = v; dirty = true; },
    shot: (pos, tgt, fov = 34) => { assemble(1); cam.clearViewOffset(); cam.fov = fov; cam.up.set(0, 1, 0); cam.position.set(...pos); cam.lookAt(...tgt); cam.updateProjectionMatrix(); sun.target.position.set(tgt[0], 0, 0); sun.position.set(tgt[0] + 4, 8.5, 6.5); const c = sun.shadow.camera; c.left = c.bottom = -4.6; c.right = c.top = 4.6; c.updateProjectionMatrix(); renderer.shadowMap.needsUpdate = true; renderer.render(flat, cam); },
    fabric: c => { M.sofa.color.set(c); dirty = true; }, still: (p) => { cur = p; dirty = true; draw(performance.now()); }, resize,
    stop: () => { running = false; renderer.dispose(); },
  };
}
