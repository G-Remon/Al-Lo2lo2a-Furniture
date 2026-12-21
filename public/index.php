<?php
// محليًا: السيرفر المدمج يبعت الملفات الثابتة زي ما هي
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)) && !str_ends_with(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '.php')) return false;
$_SERVER['DOCUMENT_ROOT'] = __DIR__;
require dirname(__DIR__) . '/app/bootstrap.php';
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");

$path = '/' . trim(rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/'), '/');
if ($path === '/admin' || str_starts_with($path, '/admin/')) { require dirname(__DIR__) . '/app/admin/admin.php'; exit; }

if ($path === '/') view('home', ['title' => 'اللؤلؤة للأثاث', 'home' => true, 'products' => rows(P_SELECT . 'WHERE p.visible = 1 AND c.visible = 1 AND p.featured = 1 ORDER BY p.id DESC LIMIT 8')]);
if ($path === '/custom') view('custom', ['title' => 'نفّذ تصميمك']);
if (preg_match('~^/p/([A-Za-z]{1,4}-\d+)$~', $path, $m)) {
    $p = row(P_SELECT . 'WHERE p.code = ? AND p.visible = 1 AND c.visible = 1', [strtoupper($m[1])]) ?? not_found();
    view('product', ['title' => $p['name'] . ' ' . $p['code'], 'p' => $p, 'img' => $p['cover'] ? '/uploads/' . $p['cover'] . '.jpg' : ($p['cimage'] ?: '/assets/img/share.jpg'), 'desc' => trim(price_text($p) . '. ' . mb_substr((string)$p['description'], 0, 140)), 'images' => rows('SELECT * FROM images WHERE product_id = ? ORDER BY sort, id', [$p['id']]),
        'more' => rows(P_SELECT . 'WHERE p.visible = 1 AND p.category_id = ? AND p.id <> ? ORDER BY p.id DESC LIMIT 4', [$p['category_id'], $p['id']])]);
}
if ($path === '/products' || preg_match('~^/c/([a-z0-9-]+)$~', $path, $m)) {
    $cat = null; $w = 'WHERE p.visible = 1 AND c.visible = 1'; $a = [];
    if (isset($m[1])) { $cat = row('SELECT * FROM categories WHERE slug = ? AND visible = 1', [$m[1]]) ?? not_found(); $w .= ' AND p.category_id = ?'; $a[] = $cat['id']; }
    $s = trim(mb_substr(is_string($_GET['q'] ?? '') ? ($_GET['q'] ?? '') : '', 0, 60));
    if ($s !== '') { $w .= " AND (p.name LIKE ? ESCAPE '!' OR p.code LIKE ? ESCAPE '!' OR p.material LIKE ? ESCAPE '!')"; $k = '%' . strtr($s, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%'; array_push($a, $k, $k, $k); }
    $sort = $_GET['sort'] ?? ''; $o = ['low' => 'p.price IS NULL, p.price', 'high' => 'p.price DESC'][is_string($sort) ? $sort : ''] ?? 'p.id DESC';
    view('list', ['title' => $cat['name'] ?? 'كل المنتجات', 'cat' => $cat, 's' => $s, 'sort' => $sort, 'products' => rows(P_SELECT . "$w ORDER BY $o LIMIT 300", $a)]);
}
if ($path === '/sitemap.xml') {
    header('Content-Type: application/xml; charset=utf-8'); $u = ['/', '/products', '/custom'];
    foreach (categories() as $c) $u[] = '/c/' . $c['slug'];
    foreach (rows('SELECT p.code FROM products p JOIN categories c ON c.id = p.category_id WHERE p.visible = 1 AND c.visible = 1') as $p) $u[] = '/p/' . $p['code'];
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'; foreach ($u as $x) echo '<url><loc>' . e(url($x)) . '</loc></url>'; echo '</urlset>'; exit;
}
if ($path === '/robots.txt') { header('Content-Type: text/plain'); echo "User-agent: *\nDisallow: /admin\nSitemap: " . url('/sitemap.xml') . "\n"; exit; }
not_found();
