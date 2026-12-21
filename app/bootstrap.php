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
function set_setting(string $k, string $v): void { q('DELETE FROM settings WHERE k = ?', [$k]); q('INSERT INTO settings (k, v) VALUES (?, ?)', [$k, $v]); }
function url(string $p = ''): string { return rtrim(cfg('url'), '/') . $p; }
function asset(string $p): string { return $p . '?v=' . (@filemtime(PUB . $p) ?: 1); }
function go(string $to): never { header('Location: ' . $to, true, 303); exit; }

function price_text(array $p): string { return $p['price'] ? ($p['price_from'] ? 'يبدأ من ' : '') . money($p['price']) . ' ج' : 'اسأل عن السعر'; }
function wa_number(): string { $d = preg_replace('/\D/', '', setting('whatsapp')); return str_starts_with($d, '0') ? '2' . $d : $d; }
function wa(string $text): string { return 'https://wa.me/' . wa_number() . '?text=' . rawurlencode($text); }
function wa_product(array $p): string {
    $l = ['أهلاً، بسأل عن المنتج ده من الموقع:', '*' . $p['name'] . '*', 'الكود: ' . $p['code'], 'السعر: ' . price_text($p)];
    if ($p['dims']) $l[] = 'المقاس: ' . $p['dims'];
    if ($p['material']) $l[] = 'الخامة: ' . $p['material'];
    $l[] = url('/p/' . $p['code']); // اللينك بيظهر معاه صورة المنتج كمعاينة في واتساب
    return wa(implode("\n", $l));
}
function offer(): ?array {
    if (setting('offer_on') !== '1') return null;
    $end = setting('offer_end');
    if ($end && $end < date('Y-m-d')) return null; // بيختفي لوحده بعد آخر يوم
    return ['title' => setting('offer_title'), 'items' => array_filter(array_map('trim', explode("\n", setting('offer_items')))), 'price' => (int)setting('offer_price'), 'old' => (int)setting('offer_old'), 'end' => $end, 'image' => setting('offer_image'),
        'days' => $end ? (int)(new DateTime('today'))->diff(new DateTime($end))->days + 1 : null];
}
function categories(bool $all = false): array { return rows('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.visible = 1) n FROM categories c ' . ($all ? '' : 'WHERE c.visible = 1 ') . 'ORDER BY c.sort, c.id'); }
const P_SELECT = 'SELECT p.*, c.name cname, c.slug cslug, c.image cimage, (SELECT file FROM images i WHERE i.product_id = p.id ORDER BY i.sort, i.id LIMIT 1) cover FROM products p JOIN categories c ON c.id = p.category_id ';

function view(string $name, array $v = []): never { extract($v); ob_start(); require __DIR__ . "/views/$name.php"; $body = ob_get_clean(); require __DIR__ . '/views/layout.php'; exit; }
function not_found(): never { http_response_code(404); view('404', ['title' => 'الصفحة مش موجودة']); }
