<?php
// داشبورد صاحب المعرض
$secure = str_starts_with(cfg('url'), 'https://');
session_name($secure ? '__Host-adm' : 'adm');
session_set_cookie_params(['lifetime' => 60 * 60 * 24 * 14, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
ini_set('session.gc_maxlifetime', (string)(60 * 60 * 24 * 14)); ini_set('session.use_strict_mode', '1');
$sd = dirname(__DIR__, 2) . '/storage/sessions'; @mkdir($sd, 0700, true); session_save_path($sd);
session_start();
header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
$_SESSION['csrf'] ??= bin2hex(random_bytes(24));
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$at = trim(substr($path, 6), '/');
function csrf(): string { return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">'; }
function flash(string $m): void { $_SESSION['flash'] = $m; }
function txt(string $k, int $max = 160): string { $v = $_POST[$k] ?? ''; return is_string($v) ? trim(mb_substr($v, 0, $max)) : ''; }
function num(string $k): ?int { $v = preg_replace('/\D/', '', strtr(txt($k), ['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9'])); return $v === '' ? null : min((int)$v, 99999999); }
function screen(string $name, array $v = []): never { extract($v); ob_start(); require __DIR__ . "/$name.php"; $body = ob_get_clean(); require __DIR__ . '/shell.php'; exit; }

/** يحفظ الصورة بـ 4 نسخ: كبيرة، ومتوسطة للموبايل، ومصغّرة، وJPG لمعاينة واتساب. إعادة الرسم بتشيل أي بيانات مخفية */
function save_image(string $tmp): ?string {
    $i = @getimagesize($tmp);
    if (!$i || !in_array($i[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || $i[0] * $i[1] > 50_000_000) return null;
    ini_set('memory_limit', '768M');
    $im = @imagecreatefromstring(file_get_contents($tmp)); if (!$im) return null;
    if ($i[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) { $r = [3 => 180, 6 => -90, 8 => 90][(@exif_read_data($tmp) ?: [])['Orientation'] ?? 0] ?? 0; if ($r) $im = imagerotate($im, $r, 0); }
    $w = imagesx($im); $h = imagesy($im); $n = bin2hex(random_bytes(8)); $d = PUB . '/uploads/';
    $make = function (int $W, int $H, int $sx, int $sy, int $sw, int $sh) use ($im) { $o = imagecreatetruecolor($W, $H); imagefill($o, 0, 0, imagecolorallocate($o, 251, 247, 240)); imagecopyresampled($o, $im, 0, 0, $sx, $sy, $W, $H, $sw, $sh); return $o; };
    $fit = fn(int $m) => ($k = min(1, $m / max($w, $h))) ? $make(max(1, (int)round($w * $k)), max(1, (int)round($h * $k)), 0, 0, $w, $h) : null;
    $s = min($w, $h);
    $ok = imagewebp($fit(1600), "$d$n.webp", 80) && imagewebp($fit(1000), "{$d}m-$n.webp", 76) && imagejpeg($fit(1000), "$d$n.jpg", 80) && imagewebp($make(640, 640, intdiv($w - $s, 2), (int)(($h - $s) * .6), $s, $s), "{$d}s-$n.webp", 78);
    return $ok ? $n : null;
}
function drop_image(string $f): void { if (preg_match('/^[a-z0-9]+$/', $f)) foreach (["$f.webp", "$f.jpg", "s-$f.webp", "m-$f.webp"] as $x) @unlink(PUB . '/uploads/' . $x); }
function files(string $k): array { $f = $_FILES[$k] ?? null; if (!$f) return []; $o = []; foreach ((array)$f['tmp_name'] as $i => $t) if (((array)$f['error'])[$i] === UPLOAD_ERR_OK && is_uploaded_file($t)) $o[] = $t; return $o; }

if ($post) { cache_clear(); register_shutdown_function('cache_clear'); }
if ($post && !hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) { http_response_code(400); flash('الصفحة قديمة أو الصور أكبر من المسموح. حدّث الصفحة وجرّب تاني.'); go('/admin'); }
$first = !row('SELECT id FROM users LIMIT 1');

if ($at === 'setup' && $first) {
    if ($post) {
        $err = strlen((string)cfg('setup_key')) < 12 || !hash_equals((string)cfg('setup_key'), txt('key', 200)) ? 'كلمة التركيب غلط. هي المكتوبة في setup_key جوه config.php.' : (mb_strlen($_POST['pass'] ?? '') < 10 ? 'الباسورد لازم 10 حروف على الأقل.' : (txt('name') === '' ? 'اكتب اسم المستخدم.' : ''));
        if (!$err) { q('INSERT INTO users (name, pass) VALUES (?, ?)', [mb_substr(txt('name'), 0, 60), password_hash($_POST['pass'], PASSWORD_DEFAULT)]); flash('الحساب اتعمل. سجّل دخولك.'); go('/admin'); }
    }
    screen('login', ['setup' => true, 'err' => $err ?? '']);
}
if (empty($_SESSION['uid']) || !row('SELECT id FROM users WHERE id = ?', [$_SESSION['uid']])) {
    if ($first) go('/admin/setup');
    if ($post) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? ''; q('DELETE FROM attempts WHERE at < ?', [time() - 900]);
        if (row('SELECT COUNT(*) n FROM attempts WHERE ip = ?', [$ip])['n'] >= 6) screen('login', ['err' => 'محاولات كتير غلط. استنى ربع ساعة وجرّب تاني.']);
        $u = row('SELECT * FROM users WHERE name = ?', [txt('name')]);
        if (password_verify((string)($_POST['pass'] ?? ''), $u['pass'] ?? '$2y$10$usesomesillystringforsaltuOjQ1VbZ9c0xTn1sJ9Yw3cXk0kq2e5W') && $u) { session_regenerate_id(true); $_SESSION['uid'] = $u['id']; $_SESSION['csrf'] = bin2hex(random_bytes(24)); q('DELETE FROM attempts WHERE ip = ?', [$ip]); go('/admin'); }
        q('INSERT INTO attempts (ip, at) VALUES (?, ?)', [$ip, time()]); screen('login', ['err' => 'الاسم أو الباسورد غلط.']);
    }
    screen('login', ['err' => '']);
}

if ($at === 'logout' && $post) { $_SESSION = []; session_destroy(); go('/admin'); }
if ($at === '') {
    if ($post && ($_POST['do'] ?? '') === 'launch') { set_setting('launched', launched() ? '0' : '1'); go('/admin?l=' . time()); }
    $d = fn(int $n) => date('Y-m-d', strtotime("-$n days")); $sum = fn(string $k, int $n) => (int)(row('SELECT SUM(n) s FROM stats WHERE kind = ? AND day > ?', [$k, $d($n)])['s'] ?? 0);
    $by = array_column(rows("SELECT day, SUM(n) s FROM stats WHERE kind = 'wa' AND day > ? GROUP BY day", [$d(14)]), 's', 'day'); $days = []; for ($i = 13; $i >= 0; $i--) $days[$d($i)] = (int)($by[$d($i)] ?? 0);
    screen('home', ['tab' => 'home', 'visit' => $sum('visit', 7), 'waN' => $sum('wa', 7), 'call' => $sum('call', 7), 'days' => $days, 'draft' => row('SELECT COUNT(*) n FROM products WHERE visible = 1 AND (price IS NULL OR price_draft = 1)')['n'], 'total' => row('SELECT COUNT(*) n FROM products WHERE visible = 1')['n'],
        'top' => rows("SELECT p.id, p.name, p.code, SUM(CASE WHEN s.kind = 'wa' THEN s.n ELSE 0 END) w, SUM(CASE WHEN s.kind = 'view' THEN s.n ELSE 0 END) v, " . COVER . " cover FROM stats s JOIN products p ON p.id = s.product_id WHERE s.day > ? GROUP BY p.id, p.name, p.code ORDER BY w DESC, v DESC LIMIT 6", [$d(30)])]);
}
if ($at === 'prices') { // الاسم والسعر والوصف والمقاس والخامة لكل منتجات القسم من صفحة واحدة
    $cats = categories(true); foreach ($cats as &$x) $x['left'] = (int)row('SELECT COUNT(*) n FROM products WHERE category_id = ? AND (price IS NULL OR price_draft = 1)', [$x['id']])['n']; unset($x);
    $c = (int)($_GET['c'] ?? 0); if (!in_array($c, array_map('intval', array_column($cats, 'id')), true)) $c = (int)($cats[0]['id'] ?? 0);
    if ($post && ($_POST['do'] ?? '') === 'sale') { $n = min(90, max(0, num('sale_pct') ?? 0)); set_setting('sale_pct', (string)$n); flash($n ? "الخصم بقى {$n}٪ على كل الموقع." : 'الخصم اتقفل.'); go('/admin/prices?c=' . $c); }
    if ($post) {
        $n = 0; foreach ((array)($_POST['price'] ?? []) as $id => $v) {
            $p = row('SELECT * FROM products WHERE id = ?', [(int)$id]); if (!$p || !is_string($v)) continue; $hit = 0;
            $_POST['_a'] = $v; $_POST['_b'] = $_POST['old'][$id] ?? ''; $a = num('_a') ?: null; $b = num('_b') ?: null; $ok = !empty($_POST['ok'][$id]);
            if ((int)$a !== (int)$p['price'] || (int)$b !== (int)$p['old_price'] || ($ok && $p['price_draft'])) { q('UPDATE products SET price = ?, old_price = ?, price_draft = 0 WHERE id = ?', [$a, $b, $p['id']]); $hit = 1; }
            foreach (['name' => 160, 'description' => 1500, 'dims' => 160, 'material' => 160, 'name_en' => 160, 'desc_en' => 1500] as $k => $max) {
                $t = $_POST['f'][$id][$k] ?? null; if (!is_string($t)) continue; $t = trim(mb_substr(str_replace("\r\n", "\n", $t), 0, $max)); // المتصفح بيبعت السطر الجديد بشكل مختلف
                if ($t === trim(str_replace("\r\n", "\n", (string)$p[$k])) || ($k === 'name' && $t === '')) continue; q("UPDATE products SET $k = ? WHERE id = ?", [$t, $p['id']]); $hit = 1;
            }
            $n += $hit;
        }
        flash($n ? "اتحفظ $n منتج وظهر في الموقع." : 'مفيش حاجة اتغيّرت.'); go('/admin/prices?c=' . $c);
    }
    screen('prices', ['tab' => 'prices', 'cats' => $cats, 'c' => $c, 'list' => rows(P_SELECT . 'WHERE p.category_id = ' . $c . ' ORDER BY p.id')]);
}
if ($at === 'products') {
    if ($post && ($p = row('SELECT * FROM products WHERE id = ?', [(int)($_POST['id'] ?? 0)]))) { q('UPDATE products SET visible = ? WHERE id = ?', [$p['visible'] ? 0 : 1, $p['id']]); flash($p['visible'] ? 'اتخفى من الموقع.' : 'ظهر في الموقع.'); go('/admin/products' . (isset($_GET['c']) ? '?c=' . (int)$_GET['c'] : '')); }
    $c = (int)($_GET['c'] ?? 0); $noprice = isset($_GET['noprice']);
    screen('products', ['tab' => 'products', 'cats' => categories(true), 'c' => $c, 'noprice' => $noprice, 'missing' => row('SELECT COUNT(*) n FROM products WHERE price IS NULL OR price_draft = 1')['n'], 'list' => rows(P_SELECT . 'WHERE 1=1' . ($c ? ' AND p.category_id = ' . $c : '') . ($noprice ? ' AND (p.price IS NULL OR p.price_draft = 1)' : '') . ' ORDER BY p.id DESC')]);
}
if (preg_match('~^product/(new|\d+)$~', $at, $m)) {
    $p = $m[1] === 'new' ? null : (row('SELECT * FROM products WHERE id = ?', [(int)$m[1]]) ?? go('/admin/products'));
    if ($post) {
        $do = $_POST['do'] ?? 'save';
        if ($p && preg_match('/^(cover|del):(\d+)$/', $do, $x) && ($i = row('SELECT * FROM images WHERE id = ? AND product_id = ?', [(int)$x[2], $p['id']]))) {
            if ($x[1] === 'del') { q('DELETE FROM images WHERE id = ?', [$i['id']]); drop_image($i['file']); } else { q('UPDATE images SET sort = sort + 1 WHERE product_id = ?', [$p['id']]); q('UPDATE images SET sort = 0 WHERE id = ?', [$i['id']]); }
            flash($x[1] === 'del' ? 'الصورة اتمسحت.' : 'بقت صورة الغلاف.'); go('/admin/product/' . $p['id']);
        }
        if ($p && preg_match('/^(colmain|coldel):(\d+)$/', $do, $x) && ($k = row('SELECT * FROM colors WHERE id = ? AND product_id = ?', [(int)$x[2], $p['id']]))) {
            if ($x[1] === 'coldel') { $im = rows('SELECT * FROM images WHERE color_id = ?', [$k['id']]); q('DELETE FROM images WHERE color_id = ?', [$k['id']]); q('DELETE FROM colors WHERE id = ?', [$k['id']]); foreach ($im as $i) drop_image($i['file']); $min = row('SELECT MIN(sort) n FROM colors WHERE product_id = ?', [$p['id']])['n']; if ($min) q('UPDATE colors SET sort = sort - ? WHERE product_id = ?', [(int)$min, $p['id']]); }
            else { q('UPDATE colors SET sort = sort + 1 WHERE product_id = ?', [$p['id']]); q('UPDATE colors SET sort = 0 WHERE id = ?', [$k['id']]); }
            flash($x[1] === 'coldel' ? 'اللون اتمسح بصوره.' : 'بقى اللون الأساسي.'); go('/admin/product/' . $p['id']);
        }
        if ($p && $do === 'delete') { $im = rows('SELECT file FROM images WHERE product_id = ?', [$p['id']]); q('DELETE FROM images WHERE product_id = ?', [$p['id']]); q('DELETE FROM colors WHERE product_id = ?', [$p['id']]); q('DELETE FROM products WHERE id = ?', [$p['id']]); foreach ($im as $i) drop_image($i['file']); flash('المنتج اتمسح.'); go('/admin/products'); }
        if ($p && $do === 'copy') { db()->beginTransaction(); q('UPDATE categories SET seq = seq + 1 WHERE id = ?', [$p['category_id']]); $c = row('SELECT * FROM categories WHERE id = ?', [$p['category_id']]); q('INSERT INTO products (name_en, desc_en, dims_en, material_en, category_id, name, price, old_price, price_from, price_draft, dims, material, description, featured, visible, code, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,0,0,?,?)', [$p['name_en'], $p['desc_en'], $p['dims_en'], $p['material_en'], $p['category_id'], $p['name'], $p['price'], $p['old_price'], $p['price_from'], $p['price_draft'], $p['dims'], $p['material'], $p['description'], $c['prefix'] . '-' . $c['seq'], date('Y-m-d H:i:s')]); $id = db()->lastInsertId(); db()->commit(); flash('اتعملت نسخة مخفية بكود ' . $c['prefix'] . '-' . $c['seq'] . '. غيّر الاسم والصور واظهرها.'); go('/admin/product/' . $id); }
        $cat = row('SELECT * FROM categories WHERE id = ?', [(int)($_POST['category_id'] ?? 0)]); $name = txt('name');
        if (!$cat || $name === '') { flash('اكتب اسم المنتج واختار القسم.'); go('/admin/product/' . $m[1]); }
        $v = [$cat['id'], $name, num('price') ?: null, num('old_price') ?: null, isset($_POST['price_from']) ? 1 : 0, txt('dims'), txt('material'), txt('description', 1500), isset($_POST['featured']) ? 1 : 0, isset($_POST['visible']) ? 1 : 0];
        $same = $p && (int)$p['price'] === (int)$v[2] && $p['price_draft'] && empty($_POST['price_ok']);
        if ($p) { q('UPDATE products SET price_draft = ? WHERE id = ?', [$same ? 1 : 0, $p['id']]); q('UPDATE products SET category_id=?, name=?, price=?, old_price=?, price_from=?, dims=?, material=?, description=?, featured=?, visible=? WHERE id=?', [...$v, $p['id']]); $id = $p['id']; }
        else { // الكود بيطلع لوحده وما بيتكررش حتى لو منتج قديم اتمسح
            db()->beginTransaction(); q('UPDATE categories SET seq = seq + 1 WHERE id = ?', [$cat['id']]); $code = $cat['prefix'] . '-' . row('SELECT seq FROM categories WHERE id = ?', [$cat['id']])['seq'];
            q('INSERT INTO products (category_id, name, price, old_price, price_from, dims, material, description, featured, visible, code, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)', [...$v, $code, date('Y-m-d H:i:s')]); $id = db()->lastInsertId(); db()->commit();
        }
        q('UPDATE products SET name_en = ?, desc_en = ?, dims_en = ?, material_en = ? WHERE id = ?', [txt('name_en'), txt('desc_en', 1500), txt('dims_en'), txt('material_en'), $id]);
        $bad = 0; $n = (int)(row('SELECT MAX(sort) n FROM images WHERE product_id = ?', [$id])['n'] ?? 0);
        foreach (files('photos') as $t) { if ($f = save_image($t)) q('INSERT INTO images (product_id, file, sort) VALUES (?, ?, ?)', [$id, $f, ++$n]); else $bad++; }
        if (($cn = txt('cname', 60)) !== '') { // لون جديد بصوره
            $hex = preg_match('/^#[0-9a-f]{6}$/i', $_POST['chex'] ?? '') ? $_POST['chex'] : '#cccccc'; $s = row('SELECT MAX(sort) n FROM colors WHERE product_id = ?', [$id])['n'];
            q('INSERT INTO colors (product_id, name, name_en, hex, sort) VALUES (?, ?, ?, ?, ?)', [$id, $cn, txt('cname_en', 60), $hex, $s === null ? 0 : $s + 1]); $cid = db()->lastInsertId();
            foreach (files('cphotos') as $j => $t) { if ($f = save_image($t)) q('INSERT INTO images (product_id, color_id, file, sort) VALUES (?, ?, ?, ?)', [$id, $cid, $f, $j]); else $bad++; }
        }
        flash(($p ? 'اتحفظ.' : "المنتج اتضاف بكود $code.") . ($bad ? " $bad صورة ما اترفعتش: لازم JPG أو PNG أو WebP." : '')); go('/admin/product/' . $id);
    }
    screen('product', ['tab' => 'products', 'p' => $p, 'cats' => categories(true), 'images' => $p ? rows('SELECT * FROM images WHERE product_id = ? AND color_id = 0 ORDER BY sort, id', [$p['id']]) : [], 'colors' => $p ? rows('SELECT * FROM colors WHERE product_id = ? ORDER BY sort, id', [$p['id']]) : []]);
}
if ($at === 'categories') {
    if ($post) {
        $c = row('SELECT * FROM categories WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
        if (($_POST['do'] ?? '') === 'delete' && $c) { if (row('SELECT id FROM products WHERE category_id = ? LIMIT 1', [$c['id']])) flash('القسم فيه منتجات. انقلها لقسم تاني الأول، أو اخفي القسم.'); else { q('DELETE FROM categories WHERE id = ?', [$c['id']]); flash('القسم اتمسح.'); } go('/admin/categories'); }
        $name = txt('name', 120); if ($name === '') { flash('اكتب اسم القسم.'); go('/admin/categories'); }
        $img = $c['image'] ?? ''; if ($t = files('image')) { if ($f = save_image($t[0])) $img = "/uploads/$f.jpg"; }
        if ($c) q('UPDATE categories SET about=? WHERE id=?', [txt('about', 1500), $c['id']]) && q('UPDATE categories SET name=?, note=?, image=?, sort=?, visible=? WHERE id=?', [$name, txt('note', 255), $img, num('sort') ?? 0, isset($_POST['visible']) ? 1 : 0, $c['id']]);
        else {
            $pre = strtoupper(txt('prefix', 4)); if (!preg_match('/^[A-Z]{2,4}$/', $pre) || row('SELECT id FROM categories WHERE prefix = ?', [$pre])) { flash('حروف الكود لازم 2 لـ 4 حروف إنجليزي، ومش مستخدمة في قسم تاني.'); go('/admin/categories'); }
            q('INSERT INTO categories (slug, name, prefix, note, about, image, sort) VALUES (?,?,?,?,?,?,?)', [strtolower($pre), $name, $pre, txt('note', 255), txt('about', 1500), $img, num('sort') ?? 99]);
        }
        q('UPDATE categories SET name_en = ?, note_en = ?, about_en = ? WHERE id = ?', [txt('name_en', 120), txt('note_en', 255), txt('about_en', 1500), $c['id'] ?? db()->lastInsertId()]);
        flash('القسم اتحفظ.'); go('/admin/categories');
    }
    screen('categories', ['tab' => 'categories', 'cats' => categories(true)]);
}
if ($at === 'settings') {
    if ($post) {
        if (($_POST['do'] ?? '') === 'pass') {
            $u = row('SELECT * FROM users WHERE id = ?', [$_SESSION['uid']]);
            if (!password_verify((string)($_POST['old'] ?? ''), $u['pass'])) flash('الباسورد الحالي غلط.'); elseif (mb_strlen($_POST['pass'] ?? '') < 10) flash('الباسورد الجديد لازم 10 حروف على الأقل.'); else { q('UPDATE users SET pass = ? WHERE id = ?', [password_hash($_POST['pass'], PASSWORD_DEFAULT), $u['id']]); session_regenerate_id(true); flash('الباسورد اتغيّر.'); }
            go('/admin/settings');
        }
        set_setting('offer_on', isset($_POST['offer_on']) ? '1' : '0');
        foreach (['offer_title' => 120, 'offer_items' => 800, 'whatsapp' => 20, 'phone' => 20, 'address' => 200, 'hours' => 120, 'hero_title' => 80, 'hero_text' => 200, 'faq' => 3000, 'hero_title_en' => 80, 'hero_text_en' => 250, 'offer_title_en' => 120, 'offer_items_en' => 800, 'faq_en' => 3000, 'address_en' => 200, 'hours_en' => 120, 'pay' => 80, 'pay_en' => 80, 'lead' => 120, 'ship' => 160, 'warranty' => 160, 'lead_en' => 120, 'ship_en' => 160, 'warranty_en' => 160] as $k => $n) set_setting($k, txt($k, $n));
        foreach (['offer_price', 'offer_old'] as $k) set_setting($k, (string)(num($k) ?? 0));
        set_setting('offer_end', preg_match('/^\d{4}-\d\d-\d\d$/', txt('offer_end')) ? txt('offer_end') : ''); $fb = txt('facebook', 200); set_setting('facebook', str_starts_with($fb, 'https://') ? $fb : '');
        if (($t = files('pay_logo')) && ($f = save_image($t[0]))) set_setting('pay_logo', "/uploads/$f.jpg");
        if (($t = files('offer_image')) && ($f = save_image($t[0]))) set_setting('offer_image', "/uploads/$f.jpg");
        flash('اتحفظ وظهر في الموقع.'); go('/admin/settings');
    }
    screen('settings', ['tab' => 'settings']);
}
go('/admin');
