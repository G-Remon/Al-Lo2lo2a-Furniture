<?php
// محليًا: السيرفر المدمج يبعت الملفات الثابتة زي ما هي
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)) && !str_ends_with(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '.php')) return false;
$_SERVER['DOCUMENT_ROOT'] = __DIR__;
require dirname(__DIR__) . '/app/bootstrap.php';
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; connect-src 'self'; object-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");

$path = '/' . trim(rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/'), '/');
$full = $path; if ($path === '/en' || str_starts_with($path, '/en/')) { $EN = true; $path = substr($path, 3) ?: '/'; }
if ($path === '/admin' || str_starts_with($path, '/admin/')) { require dirname(__DIR__) . '/app/admin/admin.php'; exit; }

if ($path === '/hit' && $_SERVER['REQUEST_METHOD'] === 'POST') { // عدّاد مجمّع بس: مفيش أي بيانات عن الزائر
    $k = $_POST['k'] ?? ''; $id = (int)($_POST['p'] ?? 0);
    if (in_array($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin', ['same-origin'], true) && in_array($k, ['visit', 'view', 'wa', 'call'], true) && (!$id || row('SELECT id FROM products WHERE id = ?', [$id]))) hit($k, $id);
    http_response_code(204); exit;
}
if ($path === '/search.json') {
    header('Content-Type: application/json; charset=utf-8'); $item = fn($p) => ['code' => $p['code'], 'name' => tr($p, 'name'), 'href' => u('/p/' . $p['code']), 'price' => price_text($p), 'img' => $p['cover'] ? '/uploads/s-' . $p['cover'] . '.webp' : ''];
    if (is_string($_GET['codes'] ?? null)) { // اختياراتي: الاسم والسعر دايمًا من الداتا الحالية
        $c = array_slice(array_values(array_filter(explode(',', strtoupper($_GET['codes'])), fn($x) => preg_match('/^[A-Z]{1,4}-\d+$/', $x))), 0, 40);
        echo json_encode($c ? array_map($item, rows(P_SELECT . 'WHERE p.visible = 1 AND c.visible = 1 AND p.code IN (' . implode(',', array_fill(0, count($c), '?')) . ')', $c)) : [], JSON_UNESCAPED_UNICODE); exit;
    }
    $s = is_string($_GET['q'] ?? null) ? trim(mb_substr($_GET['q'], 0, 60)) : ''; $k = '%' . strtr($s, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    echo json_encode($s === '' ? [] : array_map($item, rows(P_SELECT . "WHERE p.visible = 1 AND c.visible = 1 AND (p.name LIKE ? ESCAPE '!' OR p.name_en LIKE ? ESCAPE '!' OR p.code LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!' OR c.name_en LIKE ? ESCAPE '!' OR p.description LIKE ? ESCAPE '!') ORDER BY p.id DESC LIMIT 8", [$k, $k, $k, $k, $k, $k])), JSON_UNESCAPED_UNICODE); exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'GET' && empty($_SERVER['QUERY_STRING'])) { $f = cache_file($full); if (is_file($f)) { readfile($f); exit; } $cache_to = $f; }

if ($path === '/') view('home', ['title' => t('اللؤلؤة للأثاث', 'Alloloa Furniture'), 'home' => true, 'products' => rows(P_SELECT . 'WHERE p.visible = 1 AND c.visible = 1 AND p.featured = 1 ORDER BY p.id DESC LIMIT 8')]);
if ($path === '/offers') {
    $o = offer(); $n = $o ? $o['title'] . t(' بـ ', ' for ') . egp($o['price']) : t('عروض الأثاث', 'Furniture offers');
    view('offers', ['title' => $n, 'home' => false, 'img' => setting('offer_image') ?: '/assets/img/share.jpg', 'desc' => $o ? $n . t(' بدل ', ' instead of ') . egp($o['old']) . ': ' . implode(t('، ', ', '), $o['items']) . '.' : t('عروض اللؤلؤة للأثاث، ومعاها جولة 3D في شقة مفروشة.', 'Alloloa Furniture offers, and a 3D walk through a furnished apartment.')]);
}
if ($path === '/offers/3d') view('tour', ['title' => t('جولة 3D في شقة العرض', '3D tour of the offer apartment'), 'tour' => true, 'desc' => t('اتمشّى في شقة العرض من موبايلك: الركنة والسفرة وغرفة النوم.', 'Walk through the offer apartment from your phone: the sofa, dining room and bedroom.')]);
if ($path === '/custom') view('custom', ['title' => t('نفّذ تصميمك', 'Build your own design')]);
if (preg_match('~^/p/([A-Za-z]{1,4}-\d+)$~', $path, $m)) {
    $p = row(P_SELECT . 'WHERE p.code = ? AND p.visible = 1 AND c.visible = 1', [strtoupper($m[1])]) ?? not_found();
    $colors = rows('SELECT * FROM colors WHERE product_id = ? ORDER BY sort, id', [$p['id']]); $all = rows('SELECT * FROM images WHERE product_id = ? ORDER BY sort, id', [$p['id']]);
    $by = []; foreach ($all as $i) $by[$i['color_id']][] = $i; $colors = array_values(array_filter($colors, fn($k) => !empty($by[$k['id']])));
    $on = $colors ? (array_values(array_filter($colors, fn($k) => $k['id'] == ($_GET['c'] ?? 0)))[0] ?? $colors[0]) : null; $images = $on ? $by[$on['id']] : $all; if ($images) $p['cover'] = $images[0]['file'];
    view('product', ['title' => tr($p, 'name') . ' ' . $p['code'], 'p' => $p, 'img' => $p['cover'] ? '/uploads/' . $p['cover'] . '.jpg' : ($p['cimage'] ?: '/assets/img/share.jpg'), 'desc' => trim(price_text($p) . '. ' . mb_substr(tr($p, 'description'), 0, 140)), 'images' => $images, 'colors' => $colors, 'on' => $on, 'by' => $by,
        'more' => rows(P_SELECT . 'WHERE p.visible = 1 AND p.category_id = ? AND p.id <> ? ORDER BY p.id DESC LIMIT 4', [$p['category_id'], $p['id']])]);
}
if ($path === '/products' || preg_match('~^/c/([a-z0-9-]+)$~', $path, $m)) {
    $cat = null; $w = 'WHERE p.visible = 1 AND c.visible = 1'; $a = [];
    if (isset($m[1])) { $cat = row('SELECT * FROM categories WHERE slug = ? AND visible = 1', [$m[1]]) ?? not_found(); $w .= ' AND p.category_id = ?'; $a[] = $cat['id']; }
    $s = trim(mb_substr(is_string($_GET['q'] ?? '') ? ($_GET['q'] ?? '') : '', 0, 60));
    if ($s !== '') { $w .= " AND (p.name LIKE ? ESCAPE '!' OR p.name_en LIKE ? ESCAPE '!' OR p.code LIKE ? ESCAPE '!' OR p.material LIKE ? ESCAPE '!')"; $k = '%' . strtr($s, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%'; array_push($a, $k, $k, $k, $k); }
    $sort = $_GET['sort'] ?? ''; $real = launched() ? 'CASE WHEN p.price_draft = 1 THEN NULL ELSE p.price END' : 'p.price'; $o = ['low' => "$real IS NULL, $real", 'high' => "$real DESC"][is_string($sort) ? $sort : ''] ?? 'p.id DESC';
    view('list', ['title' => $cat ? tr($cat, 'name') : t('كل المنتجات', 'All products'), 'cat' => $cat, 'desc' => $cat ? trim(tr($cat, 'name') . ': ' . cat_note($cat) . '. ' . tr($cat, 'about')) : t('كل منتجات اللؤلؤة للأثاث بالصور والأكواد: غرف نوم، سفرة، ركن، أنتريهات، غرف أطفال وشباب، ومراتب يانسن.', 'All Alloloa Furniture products with photos and codes: bedrooms, dining, corner sofas, living rooms, kids and youth rooms, and Janssen mattresses.'), 'img' => $cat['image'] ?? '/assets/img/share.jpg', 's' => $s, 'sort' => $sort, 'products' => rows(P_SELECT . "$w ORDER BY $o LIMIT 300", $a)]);
}
if ($path === '/sitemap.xml') {
    header('Content-Type: application/xml; charset=utf-8'); $u = [['/'], ['/offers', setting('offer_image')], ['/products'], ['/custom']];
    foreach (categories() as $c) $u[] = ['/c/' . $c['slug'], $c['image']];
    foreach (rows(P_SELECT . 'WHERE p.visible = 1 AND c.visible = 1') as $p) $u[] = ['/p/' . $p['code'], $p['cover'] ? '/uploads/' . $p['cover'] . '.jpg' : ''];
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1" xmlns:xhtml="http://www.w3.org/1999/xhtml">'; foreach ($u as $x) foreach (['', '/en'] as $l) { $loc = fn($g) => e(url($g . ($g && $x[0] === '/' ? '' : $x[0]))); echo '<url><loc>' . $loc($l) . '</loc><xhtml:link rel="alternate" hreflang="ar" href="' . $loc('') . '"/><xhtml:link rel="alternate" hreflang="en" href="' . $loc('/en') . '"/>' . (!empty($x[1]) ? '<image:image><image:loc>' . e(url($x[1])) . '</image:loc></image:image>' : '') . '</url>'; } echo '</urlset>'; exit;
}
if ($path === '/robots.txt') { header('Content-Type: text/plain'); echo "User-agent: *\nDisallow: /admin\nSitemap: " . url('/sitemap.xml') . "\n"; exit; }
not_found();
