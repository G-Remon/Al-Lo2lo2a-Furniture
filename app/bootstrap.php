<?php
declare(strict_types=1);
mb_internal_encoding('UTF-8');
date_default_timezone_set('Africa/Cairo');
define('PUB', $_SERVER['DOCUMENT_ROOT'] ?: dirname(__DIR__) . '/public');

function cfg(string $k) {
    static $c;
    if ($c === null) {
        $f = __DIR__ . '/config.php';
        // من غير config.php (على جهاز المطوّر بس) بنستخدم SQLite محلي
        $c = is_file($f) ? require $f : ['dsn' => 'sqlite:' . dirname(__DIR__) . '/storage/dev.sqlite', 'db_user' => null, 'db_pass' => null, 'url' => 'http://localhost:8000', 'setup_key' => getenv('SETUP_KEY') ?: ''];
    }
    return $c[$k] ?? null;
}
function db(): PDO {
    static $d;
    if (!$d) {
        if (str_starts_with(cfg('dsn'), 'sqlite:')) @mkdir(dirname(substr(cfg('dsn'), 7)), 0700, true);
        $d = new PDO(cfg('dsn'), cfg('db_user'), cfg('db_pass'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
        require_once __DIR__ . '/schema.php';
        install($d);
    }
    return $d;
}
function q(string $sql, array $a = []): PDOStatement { $s = db()->prepare($sql); $s->execute($a); return $s; }
function rows(string $sql, array $a = []): array { return q($sql, $a)->fetchAll(); }
function row(string $sql, array $a = []): ?array { return q($sql, $a)->fetch() ?: null; }

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function money($n): string { return number_format((int)$n); }
function setting(string $k): string { static $s; $s ??= array_column(rows('SELECT k, v FROM settings'), 'v', 'k'); return $s[$k] ?? ''; }
/** نسخة أصغر للكروت والموبايل */
function tile(string $f): string { return str_starts_with($f, '/uploads/') ? preg_replace('~^/uploads/(\w+)\.jpg$~', '/uploads/m-$1.webp', $f) : preg_replace('/\.jpg$/', '-m.webp', $f); }
function webp(string $f): string { return preg_replace('/\.jpg$/', '.webp', $f); }
function faq(): array { $o = []; foreach (explode("\n", ts('faq')) as $l) { $x = array_map('trim', explode('|', $l, 2)); if (count($x) === 2 && $x[0] !== '' && $x[1] !== '') $o[] = $x; } return $o; }
function ld(array $x): string { return '<script type="application/ld+json">' . json_encode(['@context' => 'https://schema.org'] + $x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>'; }
function hit(string $kind, int $pid = 0): void { $a = [date('Y-m-d'), $kind, $pid]; if (!q('UPDATE stats SET n = n + 1 WHERE day = ? AND kind = ? AND product_id = ?', $a)->rowCount()) try { q('INSERT INTO stats (day, kind, product_id) VALUES (?, ?, ?)', $a); } catch (PDOException) {} }

/* كاش للصفحات: بيتمسح مع أي حفظ من الداشبورد، ويتجدد كل يوم عشان عدّاد العرض */
function cache_dir(): string { return dirname(__DIR__) . '/storage/cache'; }
function cache_clear(): void { foreach (glob(cache_dir() . '/*.html') ?: [] as $f) @unlink($f); }
function cache_file(string $path): string { return cache_dir() . '/' . md5($path . date('Y-m-d') . @filemtime(PUB . '/assets/site.css') . @filemtime(PUB . '/assets/site.js') . @filemtime(dirname(__DIR__) . '/seed/ready.json') . max(array_map('filemtime', glob(__DIR__ . '/views/*.php')))) . '.html'; }
function set_setting(string $k, string $v): void { q('DELETE FROM settings WHERE k = ?', [$k]); q('INSERT INTO settings (k, v) VALUES (?, ?)', [$k, $v]); }
function url(string $p = ''): string { return rtrim(cfg('url'), '/') . $p; }
function asset(string $p): string { return $p . '?v=' . (@filemtime(PUB . $p) ?: 1); }
function go(string $to): never { header('Location: ' . $to, true, 303); exit; }

// السعر التجريبي بيظهر قبل الافتتاح بس. بعد الافتتاح بيبقى "اسأل عن السعر" لحد ما السعر الحقيقي يتكتب
function launched(): bool { return setting('launched') === '1'; }
/* خصم الموقع كله: السعر المكتوب في الداشبورد هو "قبل"، والموقع بيعرض السعر بعد الخصم. المنتج اللي ليه خصم خاص بيه (خانة قبل الخصم) بيفضل زي ما هو */
function sale(): int { return max(0, min(90, (int)setting('sale_pct'))); }
function sale_price(int $price): int { return (int)(round($price * (100 - sale()) / 5000) * 50); }
function on_sale(array $p): array { if (sale() && $p['price'] && (int)$p['old_price'] <= (int)$p['price']) { $p['old_price'] = (int)$p['price']; $p['price'] = sale_price((int)$p['price']); } return $p; }
/** منتجات للموقع: بالخصم */
function shop(string $where, array $a = []): array { return array_map('on_sale', rows(P_SELECT . $where, $a)); }
function off(array $p): int { return priced($p) && $p['old_price'] > $p['price'] ? (int)round((1 - $p['price'] / $p['old_price']) * 100) : 0; }
function priced(array $p): bool { return $p['price'] && !($p['price_draft'] && launched()); }
/* اللغة: /en قبل أي صفحة بيفتحها إنجليزي. لو الترجمة ناقصة بيظهر العربي */
function en(): bool { return !empty($GLOBALS['EN']); }
function t(string $ar, string $en): string { return en() ? $en : $ar; }
function tr(array $r, string $k): string { static $m = ['description' => 'desc_en']; return (string)((en() ? ($r[$m[$k] ?? $k . '_en'] ?? '') : '') ?: ($r[$k] ?? '')); }
function ts(string $k): string { return (en() ? setting($k . '_en') : '') ?: setting($k); }
function u(string $p): string { return en() ? '/en' . ($p === '/' ? '' : (str_starts_with($p, '/#') ? substr($p, 1) : $p)) : $p; }
function egp($n): string { return en() ? 'EGP ' . money($n) : money($n) . ' ج'; }
function price_text(array $p): string { return priced($p) ? ($p['price_from'] ? t('يبدأ من ', 'From ') : '') . egp($p['price']) : t('اسأل عن السعر', 'Ask for price'); }
function wa_number(): string { $d = preg_replace('/\D/', '', setting('whatsapp')); return str_starts_with($d, '0') ? '2' . $d : $d; }
function wa(string $text): string { return 'https://wa.me/' . wa_number() . '?text=' . rawurlencode($text); }
function wa_product(array $p, ?array $k = null): string {
    $l = [t('أهلاً، بسأل عن المنتج ده من الموقع:', 'Hello, I am asking about this product from your website:'), '*' . tr($p, 'name') . '*', t('الكود: ', 'Code: ') . $p['code'], t('السعر: ', 'Price: ') . price_text($p)];
    if ($k) $l[] = t('اللون: ', 'Colour: ') . tr($k, 'name');
    if ($p['dims']) $l[] = t('المقاس: ', 'Size: ') . tr($p, 'dims');
    if ($p['material']) $l[] = t('الخامة: ', 'Material: ') . tr($p, 'material');
    $l[] = url(u('/p/' . $p['code'])) . ($k && $k['sort'] > 0 ? '?c=' . $k['id'] : ''); // اللينك بيظهر معاه صورة المنتج كمعاينة في واتساب
    return wa(implode("\n", $l));
}
function offer(): ?array {
    if (setting('offer_on') !== '1') return null;
    $end = setting('offer_end');
    if ($end && $end < date('Y-m-d')) return null; // بيختفي لوحده بعد آخر يوم
    return ['title' => ts('offer_title'), 'items' => array_values(array_filter(array_map('trim', explode("\n", ts('offer_items'))))), 'price' => (int)setting('offer_price'), 'old' => (int)setting('offer_old'), 'end' => $end, 'image' => setting('offer_image'),
        'days' => $end ? (int)(new DateTime('today'))->diff(new DateTime($end))->days + 1 : null];
}
function low_sql(string $t = 'p.'): string { return sale() ? "CASE WHEN {$t}old_price > {$t}price THEN {$t}price ELSE ROUND({$t}price * " . (100 - sale()) . " / 5000.0) * 50 END" : $t . 'price'; }
function categories(bool $all = false): array { return rows('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.visible = 1) n, (SELECT MIN(' . low_sql() . ') FROM products p WHERE p.category_id = c.id AND p.visible = 1 AND p.price > 0' . (launched() ? ' AND p.price_draft = 0' : '') . ') low FROM categories c ' . ($all ? '' : 'WHERE c.visible = 1 ') . 'ORDER BY c.sort, c.id'); }
/** "تبدأ من" بتتحسب من أرخص منتج ظاهر، عشان متختلفش عن الأسعار اللي تحتها */
function cat_note(array $c): string {
    if (!preg_match('/^(تبدأ|يبدأ|بيبدأ|from|starts)/iu', tr($c, 'note'))) return tr($c, 'note');
    $low = $c['low'] ?? row('SELECT MIN(' . low_sql('') . ') m FROM products WHERE category_id = ? AND visible = 1 AND price > 0' . (launched() ? ' AND price_draft = 0' : ''), [$c['id']])['m'];
    return $low ? t('تبدأ من ', 'From ') . egp($low) : '';
}
/** الغلاف: أول صورة في أول لون */
const COVER = '(SELECT i.file FROM images i LEFT JOIN colors k ON k.id = i.color_id WHERE i.product_id = p.id ORDER BY COALESCE(k.sort, -1), i.sort, i.id LIMIT 1)';
const P_SELECT = 'SELECT p.*, c.name cname, c.name_en cname_en, c.slug cslug, c.image cimage, ' . COVER . ' cover FROM products p JOIN categories c ON c.id = p.category_id ';

function view(string $name, array $v = []): never { extract($v); ob_start(); require __DIR__ . "/views/$name.php"; $body = ob_get_clean(); ob_start(); require __DIR__ . '/views/layout.php'; $html = ob_get_clean();
    if (!empty($GLOBALS['cache_to']) && http_response_code() === 200) { @mkdir(cache_dir(), 0700, true); $t = $GLOBALS['cache_to'] . getmypid(); if (@file_put_contents($t, $html)) @rename($t, $GLOBALS['cache_to']); }
    echo $html; exit; }
function not_found(): never { http_response_code(404); view('404', ['title' => t('الصفحة مش موجودة', 'Page not found')]); }
