// جولة عرض الشقة: صور حقيقية ليها عمق. كل صورة بتتفرد مجسّم حسب بُعد كل نقطة فيها، والكاميرا بتمشي جواها بجد.
// كل قطعة (ركنة، ترابيزة، كرسي، سرير) طبقة لوحدها: صورتها، وملف d فيه العمق والحدود ومكان القماش. القايمة في scenes.json
import SCENES from './scenes.json';
const DIR = new URL('./tour/', import.meta.url).href;
const clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v)), span = (p, a, b) => clamp((p - a) / (b - a)), ease = t => t * t * (3 - 2 * t), mix = (a, b, t) => a + (b - a) * t;

const ROOM_V = `#version 300 es
layout(location=0) in vec2 g; uniform sampler2D D; uniform mat4 M; uniform vec2 T; uniform vec4 box; uniform float frame; out vec2 uv; out float wy;
void main(){ vec2 c = clamp(g, vec2(.002), vec2(.998)), G = box.xy + g * box.zw; float z = 1. / (1.04 * textureLod(D, c, 0.).r + .22);
  if (G.y > 1. && frame < .5) z *= .5 / (G.y - .5); uv = g; wy = (.5 - G.y) * 2. * T.y * z; gl_Position = M * vec4((G.x - .5) * 2. * T.x * z, wy, -z, 1.); }`;
const ROOM_F = `#version 300 es
precision highp float; in vec2 uv; in float wy; uniform sampler2D C, D; uniform float frame, L0, h, t, low; uniform vec4 dyeA, dyeB; out vec4 o;
vec3 tint(vec3 c, vec4 k, float m){ return mix(c, clamp(k.rgb * pow(dot(c, vec3(.3, .59, .11)) / L0, 1.12), 0., 1.), m * k.a); }
void main(){ if (frame > .5 ? wy < -h : uv.y > 1.) discard; vec2 q = clamp(uv, vec2(.002), vec2(.998)); vec3 k = texture(D, q).rgb; if (k.g < .01) discard; float far = max(max(-uv.x, uv.x - 1.), 0.);
  vec3 c = texture(C, q).rgb; if (far > 0. && frame > .5) c = mix(c, textureLod(C, vec2(clamp(q.x, .012, .988), .5), 6.).rgb, smoothstep(0., .03, far)) * (1. - .45 * smoothstep(0., .5, far));
  if (k.b > .01 && t >= 0.) c = mix(tint(c, dyeA, k.b), tint(c, dyeB, k.b), t); o = vec4(c, k.g * (1. - smoothstep(low, low + (low > 1. ? 1. : 1. - low), uv.y))); }`;
const FLAT_V = `#version 300 es
layout(location=0) in vec3 p; layout(location=1) in vec2 t; uniform mat4 M; out vec2 uv; out vec3 w; void main(){ uv = t; w = p; gl_Position = M * vec4(p, 1.); }`;
// الحيطة والباب والأرضية بتاعة المدخل. الأرضية متاخدة من أرضية الأوضة نفسها
const FLAT_F = `#version 300 es
precision highp float; in vec2 uv; in vec3 w; uniform sampler2D C; uniform float mode, lum, wall; out vec4 o;
vec3 wide(float x){ vec3 s = vec3(0.); for (int i = -6; i < 7; i++) s += textureLod(C, vec2(clamp(x + float(i) * .012, .01, .99), .005), 1.).rgb; return s / 13.; }
void main(){ vec3 c; if (mode > 1.5) c = vec3(.17, .09, .05); else if (mode > .5) c = texture(C, w.xz * 1.35 + vec2(.5, 0.)).rgb * mix(vec3(1.), vec3(.74, .62, .47), smoothstep(wall - .25, wall + .15, w.z)); else c = uv.y < .004 ? wide(uv.x) : texture(C, uv).rgb;
  o = vec4(c * lum, 1.); }`;
const MIX_V = `#version 300 es
layout(location=0) in vec2 g; out vec2 uv; void main(){ uv = g; gl_Position = vec4(g * 2. - 1., 0., 1.); }`;
// من أوضة للي بعدها: بتعدّي من جنب حلق الباب، والأوضة الجديدة بتدخل من وراه
const MIX_F = `#version 300 es
precision highp float; in vec2 uv; uniform sampler2D A, B; uniform float t, asp; out vec4 o;
void main(){ float e = t * t * (3. - 2. * t), w = min(.16, .1 / asp), x0 = mix(1., -w, e); vec3 c;
  if (t <= 0. || uv.x < x0) { c = texture(A, vec2(min(uv.x + e * .45, .999), uv.y)).rgb; if (t > 0.) c *= mix(.45, 1., smoothstep(0., .22, x0 - uv.x)); }
  else if (uv.x < x0 + w) { float k = (uv.x - x0) / w; c = mix(vec3(.13, .066, .036), vec3(.31, .17, .1), k * k) * (.93 + .07 * sin(uv.x * 900. + sin(uv.y * 3.) * 2.)); }
  else c = texture(B, vec2(clamp(uv.x - (1. - e) * .3, .001, 1.), uv.y)).rgb;
  vec2 v = uv - .5; o = vec4(c * (1. - dot(v, v) * .34), 1.); }`;

// مسار الكاميرا في كل أوضة: من فين لفين (يمين، فوق، لقدام) وبتبص على فين
const PATH = {
  land: { cor: [[-.03, .02, .32], [.17, .05, -.42], [.05, -.16, -2.6]], din: [[.1, .05, .24], [-.12, .13, -.2], [.05, -.12, -2.4]], bed: [[-.16, .03, .3], [.02, .06, -.5], [.04, -.1, -2.7]] },
  port: { cor: [[0, .02, .25], [.12, .05, -.85], [.04, -.14, -2.8]], din: [[-.05, .05, .15], [.11, .14, -.5], [.1, -.1, -2.6]], bed: [[-.06, .02, .2], [.09, .05, -.75], [.1, -.1, -2.8]] },
};
const ORDER = ['cor', 'din', 'bed'], AT = [[.2, .5], [.43, .755], [.69, 1]], CUT = [[.44, .5], [.69, .75]], OPEN = [.03, .17], WALK = [.05, .235];

export function createTour(canvas, opts = {}) {
  const gl = canvas.getContext('webgl2', { antialias: false, alpha: false, powerPreference: 'high-performance', preserveDrawingBuffer: !!opts.still }); if (!gl) throw new Error('webgl2');
  const program = (v, f) => { const p = gl.createProgram(); for (const [t, s] of [[gl.VERTEX_SHADER, v], [gl.FRAGMENT_SHADER, f]]) { const x = gl.createShader(t); gl.shaderSource(x, s); gl.compileShader(x); if (!gl.getShaderParameter(x, gl.COMPILE_STATUS)) throw new Error(gl.getShaderInfoLog(x)); gl.attachShader(p, x); } gl.linkProgram(p); if (!gl.getProgramParameter(p, gl.LINK_STATUS)) throw new Error('link'); const u = {}; for (let i = 0, n = gl.getProgramParameter(p, gl.ACTIVE_UNIFORMS); i < n; i++) { const a = gl.getActiveUniform(p, i).name; u[a] = gl.getUniformLocation(p, a); } return { p, u }; };
  const RM = program(ROOM_V, ROOM_F), FL = program(FLAT_V, FLAT_F), MX = program(MIX_V, MIX_F);

  const mesh = (verts, idx, dims) => { const v = gl.createVertexArray(); gl.bindVertexArray(v); const b = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, b); gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(verts), gl.STATIC_DRAW); const st = dims.reduce((a, c) => a + c, 0) * 4; let o = 0; dims.forEach((n, i) => { gl.enableVertexAttribArray(i); gl.vertexAttribPointer(i, n, gl.FLOAT, false, st, o); o += n * 4; }); const e = gl.createBuffer(); gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, e); gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, new Uint32Array(idx), gl.STATIC_DRAW); gl.bindVertexArray(null); return { v, n: idx.length }; };
  const grid = (nx, ny) => { const X = [-.6, ...Array.from({ length: nx + 1 }, (_, i) => i / nx), 1.6], Y = [-2, -.5, ...Array.from({ length: ny + 1 }, (_, i) => i / ny), 1.05, 1.12, 1.4, 2, 3], v = [], d = [], w = X.length; Y.forEach(y => X.forEach(x => v.push(x, y))); for (let j = 0; j < Y.length - 1; j++) for (let i = 0; i < w - 1; i++) { const a = j * w + i; d.push(a, a + 1, a + w, a + 1, a + w + 1, a + w); } return mesh(v, d, [2]); };
  const GR = grid(120, 90), cell = (n => { const v = [], d = []; for (let j = 0; j <= n; j++) for (let i = 0; i <= n; i++) v.push(i / n, j / n); for (let j = 0; j < n; j++) for (let i = 0; i < n; i++) { const a = j * (n + 1) + i; d.push(a, a + 1, a + n + 1, a + 1, a + n + 2, a + n + 1); } return mesh(v, d, [2]); })(130), full = mesh([0, 0, 1, 0, 0, 1, 1, 1], [0, 1, 2, 1, 3, 2], [2]);

  const tex = (img, data) => { const t = gl.createTexture(); gl.bindTexture(gl.TEXTURE_2D, t); gl.pixelStorei(gl.UNPACK_COLORSPACE_CONVERSION_WEBGL, gl.NONE); gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, img); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
    if (data) { gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR); } else { gl.generateMipmap(gl.TEXTURE_2D); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR); const x = gl.getExtension('EXT_texture_filter_anisotropic'); if (x) gl.texParameteri(gl.TEXTURE_2D, x.TEXTURE_MAX_ANISOTROPY_EXT, 4); } return t; };
  const load = async (n, data) => { const i = new Image(); i.src = DIR + n + '.webp'; await i.decode(); return tex(i, data); };

  let kind = '', rooms = {}, door, floor, W = 1, H = 1, dpr = Math.min(devicePixelRatio || 1, 2), fb = [];
  const fetchRoom = async (k, n) => { const s = k === 'port' ? '-p' : '', key = k + n; if (rooms[key]) return rooms[key]; return rooms[key] = (async () => { const r = await Promise.all(SCENES[n + s].map(async ([k, box], i) => { const [c, d] = await Promise.all([load(`${n}${s}-${i}`), load(`${n}${s}-${i}d`, true)]); return { k, box, c, d }; })); rooms[key + '!'] = r; dirty = true; return r; })(); };
  const size = () => { const r = canvas.getBoundingClientRect(); W = Math.max(1, r.width); H = Math.max(1, r.height); canvas.width = Math.round(W * dpr); canvas.height = Math.round(H * dpr);
    fb.forEach(f => { gl.deleteFramebuffer(f.f); gl.deleteTexture(f.t); gl.deleteRenderbuffer(f.r); });
    fb = [0, 1].map(() => { const t = gl.createTexture(); gl.bindTexture(gl.TEXTURE_2D, t); gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, canvas.width, canvas.height, 0, gl.RGBA, gl.UNSIGNED_BYTE, null); for (const a of [gl.TEXTURE_WRAP_S, gl.TEXTURE_WRAP_T]) gl.texParameteri(gl.TEXTURE_2D, a, gl.CLAMP_TO_EDGE); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR); const r = gl.createRenderbuffer(); gl.bindRenderbuffer(gl.RENDERBUFFER, r); gl.renderbufferStorage(gl.RENDERBUFFER, gl.DEPTH_COMPONENT24, canvas.width, canvas.height); const f = gl.createFramebuffer(); gl.bindFramebuffer(gl.FRAMEBUFFER, f); gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.TEXTURE_2D, t, 0); gl.framebufferRenderbuffer(gl.FRAMEBUFFER, gl.DEPTH_ATTACHMENT, gl.RENDERBUFFER, r); return { f, t, r }; });
    const k = W / H < .95 ? 'port' : 'land'; if (k !== kind) { kind = k; fetchRoom(k, 'cor').then(() => fetchRoom(k, 'din')).then(() => fetchRoom(k, 'bed')).catch(fail); } dirty = true; };
  let onFail; const fail = e => onFail?.(e), dead = new Promise((_, no) => { onFail = no; }); dead.catch(() => {});
  const TAN = { land: [.645, .43], port: [.4333, .65] };

  let cur = 0, target = 0, mx = 0, my = 0, sx = 0, sy = 0, visible = true, running = true, dirty = true, last = 0, slow = 0, dyeA = [0, 0, 0, 0], dyeB = [0, 0, 0, 0], dyeT = 1;
  const eye = (cam, at, zoom = 1) => { // مصفوفة الكاميرا
    const [TX, TY] = TAN[kind], a = W / H, ty = (kind === 'port' ? Math.max(TY * 1.08, 0) : Math.min(TY, TX / a) * .985) / zoom, tx = ty * a;
    let fx = at[0] - cam[0], fy = at[1] - cam[1], fz = at[2] - cam[2], l = Math.hypot(fx, fy, fz); fx /= l; fy /= l; fz /= l; const rl = Math.hypot(fz, fx), r = [-fz / rl, 0, fx / rl], u = [r[1] * fz - r[2] * fy, r[2] * fx - r[0] * fz, r[0] * fy - r[1] * fx];
    const n = .02, f = 40, A = (f + n) / (n - f), B = 2 * f * n / (n - f), d = (v) => -(v[0] * cam[0] + v[1] * cam[1] + v[2] * cam[2]), rt = d(r), ut = d(u), ft = d([fx, fy, fz]);
    return new Float32Array([r[0] / tx, u[0] / ty, -A * fx, fx, r[1] / tx, u[1] / ty, -A * fy, fy, r[2] / tx, u[2] / ty, -A * fz, fz, rt / tx, ut / ty, -A * ft + B, ft]); };
  const bind = (i, t, u) => { gl.activeTexture(gl.TEXTURE0 + i); gl.bindTexture(gl.TEXTURE_2D, t); gl.uniform1i(u, i); };
  const room = (n, M) => { const r = rooms[kind + n + '!']; if (!r) return; const u = RM.u; gl.useProgram(RM.p); gl.uniformMatrix4fv(u.M, false, M); gl.uniform2fv(u.T, TAN[kind]); gl.uniform1f(u.h, entry[kind]?.h ?? 9); gl.uniform1f(u.L0, kind === 'port' ? .62 : .61); gl.uniform4fv(u.dyeA, dyeA); gl.uniform4fv(u.dyeB, dyeB);
    gl.disable(gl.DEPTH_TEST); gl.enable(gl.BLEND); gl.blendFunc(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA);
    for (const l of r) { const wide = l.k === 'bg' || l.k === 'frame', m = wide ? GR : cell; gl.uniform4fv(u.box, l.box); gl.uniform1f(u.low, l.k !== 'bg' ? 2 : kind === 'port' ? .9 : .975); gl.uniform1f(u.frame, l.k === 'frame' ? 1 : 0); gl.uniform1f(u.t, l.k === 'sofa' ? dyeT : -1); bind(0, l.c, u.C); bind(1, l.d, u.D); gl.bindVertexArray(m.v); gl.drawElements(gl.TRIANGLES, m.n, gl.UNSIGNED_INT, 0); }
    gl.disable(gl.BLEND); gl.enable(gl.DEPTH_TEST); gl.clear(gl.DEPTH_BUFFER_BIT); };

  /* المدخل: حيطة فيها فتحة، وضلفتين بيتفتحوا لجوه */
  const PX = [437, 768, 1097], TOP = 37, BOT = 966, WALL = .42; let entry = {};
  const build = k => { const h = TAN[k][1] * .985, s = h / .6 / (BOT - TOP), x = p => (p - 768) * s, y = p => -h + (BOT - p) * s, q = (a, b, c, d) => mesh([...a, ...b, ...c, ...d], [0, 1, 2, 1, 3, 2], [3, 2]), rect = (x0, y0, x1, y1, z = 0, out = 0) => { const U = p => p / 1536, V = p => p / 1024; return [[x(x0), y(y0), z, U(x0), V(y0)], [x(x1), y(y0), z, U(x1), V(y0)], [x(x0), y(y1), z, U(x0), V(y1)], [x(x1), y(y1), z, U(x1), V(y1)]]; };
    const far = 6000, R = (a, b, c, d) => q(...rect(a, b, c, d)), J = -.07, box = (x0, y0, x1, y1) => q([x0, y0, 0, 0, 0], [x1, y1, 0, 0, 0], [x0, y0, J, 0, 0], [x1, y1, J, 0, 0]);
    // الضلفة بتتلف حوالين مفصلتها: المفصلة عند x=0
    const leaf = (a, b) => { const c = rect(a, TOP, b, BOT), hx = a === PX[1] ? x(b) : x(a); c.forEach(p => { p[0] -= hx; }); return { m: q(...c), hx, s: a === PX[1] ? 1 : -1 }; };
    return { h, s, cy: y(512), half: [768 * s, 512 * s], dw: (PX[2] - PX[0]) / 2 * s, wall: [R(-far, -far, PX[0], BOT), R(PX[2], -far, 1536 + far, BOT), R(PX[0], -far, PX[2], TOP)], jamb: [box(x(PX[0]), y(TOP), x(PX[0]), -h), box(x(PX[2]), y(TOP), x(PX[2]), -h), box(x(PX[0]), y(TOP), x(PX[2]), y(TOP))], leaves: [leaf(PX[0], PX[1]), leaf(PX[1], PX[2])], floor: q([-8, -h, -1.9, 0, 0], [8, -h, -1.9, 0, 0], [-8, -h, 6, 0, 0], [8, -h, 6, 0, 0]) }; };
  const mul = (a, b) => { const o = new Float32Array(16); for (let c = 0; c < 4; c++) for (let r = 0; r < 4; r++) o[c * 4 + r] = a[r] * b[c * 4] + a[4 + r] * b[c * 4 + 1] + a[8 + r] * b[c * 4 + 2] + a[12 + r] * b[c * 4 + 3]; return o; };
  const drawDoor = (M, open) => { const e = entry[kind]; if (!e || !door) return; gl.useProgram(FL.p); const Z = new Float32Array([1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1, 0, 0, 0, WALL, 1]), draw = (m, mode, N = Z, lum = 1) => { gl.uniform1f(FL.u.mode, mode); gl.uniform1f(FL.u.lum, lum); gl.uniformMatrix4fv(FL.u.M, false, mul(M, N)); gl.bindVertexArray(m.v); gl.drawElements(gl.TRIANGLES, m.n, gl.UNSIGNED_INT, 0); };
    bind(0, door, FL.u.C); e.wall.forEach(m => draw(m, 0)); e.jamb.forEach(m => draw(m, 2));
    e.leaves.forEach(l => { const a = open * 1.72 * l.s, c = Math.cos(a), s = Math.sin(a); draw(l.m, 0, new Float32Array([c, 0, s, 0, 0, 1, 0, 0, -s, 0, c, 0, l.hx, 0, WALL + -.03, 1]), 1 - open * .34); });
    };
  const ground = M => { const e = entry[kind]; if (!e || !floor) return; gl.useProgram(FL.p); gl.depthMask(false); bind(0, floor, FL.u.C); gl.uniform1f(FL.u.mode, 1); gl.uniform1f(FL.u.lum, 1); gl.uniform1f(FL.u.wall, WALL); gl.uniformMatrix4fv(FL.u.M, false, M); gl.bindVertexArray(e.floor.v); gl.drawElements(gl.TRIANGLES, 6, gl.UNSIGNED_INT, 0); gl.depthMask(true); };

  const camFor = (i, p) => { const [a, b, at] = PATH[kind][ORDER[i]], q = span(p, ...AT[i]), k = q * .55 + ease(q) * .45, c = a.map((v, j) => mix(v, b[j], k)); return { c, at: [at[0] + (c[0] - 0) * .25, at[1], at[2]] }; };
  function scene(f, i, p) { gl.bindFramebuffer(gl.FRAMEBUFFER, fb[f].f); gl.viewport(0, 0, canvas.width, canvas.height); gl.clearColor(.1, .06, .04, 1); gl.enable(gl.DEPTH_TEST); gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
    let { c, at } = camFor(i, p), sway = 1; const e = entry[kind];
    if (i === 0 && p < WALK[1] && e) { const [TX, TY] = TAN[kind], a = W / H, ty = kind === 'port' ? TY * 1.08 : Math.min(TY, TX / a) * .985, D = kind === 'port' ? e.dw * 1.32 / (ty * a) : Math.min(e.half[1] / ty, e.half[0] / (ty * a)) * .99, k = span(p, ...WALK), q = k * k * (2 - k), s0 = kind === 'port' ? e.cy + .06 : e.cy; c = [mix(0, c[0], ease(k)), mix(s0, c[1], ease(k)), mix(WALL + D, c[2], q)]; at = [mix(0, at[0], ease(k)), mix(s0, at[1], ease(k)), at[2]]; sway = .35 + .65 * k; }
    c = [c[0] + sx * .075 * sway, c[1] - sy * .035 * sway, c[2]]; const M = eye(c, at);
    ground(M); room(ORDER[i], M); if (i === 0 && p < WALK[1] + .02 && c[2] > WALL - .12) drawDoor(M, .035 + .965 * ease(span(p, ...OPEN))); }
  function draw(p) {
    let i = p < CUT[0][0] ? 0 : p < CUT[1][0] ? 1 : 2, t = 0; CUT.forEach(([a, b], j) => { if (p >= a && p < b) { i = j; t = (p - a) / (b - a); } });
    if (t > 0 && !rooms[kind + ORDER[i + 1] + '!']) t = 0; while (i > 0 && !rooms[kind + ORDER[i] + '!']) i--;
    scene(0, i, p); if (t > 0) scene(1, i + 1, p);
    gl.bindFramebuffer(gl.FRAMEBUFFER, null); gl.viewport(0, 0, canvas.width, canvas.height); gl.disable(gl.DEPTH_TEST); gl.useProgram(MX.p); bind(0, fb[0].t, MX.u.A); bind(1, fb[1].t, MX.u.B); gl.uniform1f(MX.u.t, t); gl.uniform1f(MX.u.asp, W / H); gl.bindVertexArray(full.v); gl.drawElements(gl.TRIANGLES, 6, gl.UNSIGNED_INT, 0); dirty = false; }
  function loop(now) { if (!running) return; requestAnimationFrame(loop); if (!visible) { last = 0; return; } const dt = last ? Math.min(100, now - last) : 16; last = now; const f = 1 - Math.exp(-dt / 130);
    cur += (target - cur) * f; if (Math.abs(target - cur) < .00004) cur = target; sx += (mx - sx) * f * .7; sy += (my - sy) * f * .7;
    const dyeing = dyeT < 1; if (dyeing) dyeT = Math.min(1, dyeT + dt / 420);
    if (cur !== target || Math.abs(mx - sx) + Math.abs(my - sy) > .002 || dyeing || dirty) { draw(cur); opts.onFrame?.(cur); slow = dt > 34 ? slow + 1 : Math.max(0, slow - 1); if (slow > 30 && dpr > 1) { dpr = Math.max(1, dpr - .35); size(); slow = 0; } } }

  size(); entry = { land: build('land'), port: build('port') }; const ro = new ResizeObserver(() => { size(); if (!opts.still) draw(cur); }); ro.observe(canvas);
  canvas.addEventListener('webglcontextlost', e => { e.preventDefault(); running = false; fail(new Error('lost')); });
  /* بص حواليك: الماوس، أو سحب الصباع بالعرض، أو ميل الموبايل */
  let drag = null; const hover = matchMedia('(hover:hover)').matches;
  addEventListener('pointermove', e => { if (hover && e.pointerType !== 'touch') { mx = e.clientX / innerWidth * 2 - 1; my = e.clientY / innerHeight * 2 - 1; } else if (drag) { mx = clamp(drag[1] - (e.clientX - drag[0]) / innerWidth * 3.2, -1.6, 1.6); } }, { passive: true });
  canvas.parentElement.addEventListener('pointerdown', e => { if (e.pointerType === 'touch') drag = [e.clientX, mx]; }, { passive: true }); for (const k of ['pointerup', 'pointercancel']) addEventListener(k, () => { drag = null; });
  let g0 = null; addEventListener('deviceorientation', e => { if (e.gamma === null || drag) return; g0 ??= [e.gamma, e.beta]; g0[0] += (e.gamma - g0[0]) * .01; g0[1] += (e.beta - g0[1]) * .01; mx = clamp((e.gamma - g0[0]) / 16, -1.3, 1.3); my = clamp((e.beta - g0[1]) / 22, -1, 1); });
  const ready = Promise.race([Promise.all([load('door').then(t => { door = t; }), load('floor').then(t => { floor = t; for (const a of [gl.TEXTURE_WRAP_S, gl.TEXTURE_WRAP_T]) gl.texParameteri(gl.TEXTURE_2D, a, gl.REPEAT); }), fetchRoom(kind, 'cor')]).then(() => { dirty = true; draw(cur); if (!opts.still) requestAnimationFrame(loop); }), dead]);
  return { ready, dead, all: () => Promise.all(ORDER.map(n => fetchRoom(kind, n))), set: p => { target = clamp(p); }, jump: p => { cur = target = clamp(p); dirty = true; }, show: v => { visible = v; dirty = true; },
    fabric: (c, plain) => { // من اللون اللي ظاهر دلوقتي للجديد على طول، من غير ما يعدّي على الأساسي
      const n = [1, 3, 5].map(i => parseInt(c.slice(i, i + 2), 16) / 255), now = dyeA.map((v, i) => i < 3 && !dyeA[3] ? dyeB[i] : i < 3 && !dyeB[3] ? v : mix(v, dyeB[i], dyeT)); dyeA = now[3] ? now : [...n, 0]; dyeB = plain ? [...dyeA.slice(0, 3), 0] : [...n, 1]; dyeT = 0; dirty = true; },
    still: (p, x = 0, y = 0, d, t = 1) => { sx = x; sy = y; if (d) { dyeB = [...d, 1]; dyeT = t; } draw(cur = p); }, resize: size, stop: () => { running = false; ro.disconnect(); gl.getExtension('WEBGL_lose_context')?.loseContext(); } };
}
