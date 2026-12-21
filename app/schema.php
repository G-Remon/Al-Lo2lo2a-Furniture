<?php
function install(PDO $d): void {
    try { $d->query('SELECT 1 FROM settings LIMIT 1'); return; } catch (PDOException) {}
    $my = $d->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
    $id = $my ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $end = $my ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
    foreach ([
        "CREATE TABLE categories (id $id, slug VARCHAR(60) NOT NULL UNIQUE, name VARCHAR(120) NOT NULL, prefix VARCHAR(4) NOT NULL UNIQUE, seq INT NOT NULL DEFAULT 100, note VARCHAR(255) NOT NULL DEFAULT '', image VARCHAR(160) NOT NULL DEFAULT '', sort INT NOT NULL DEFAULT 0, visible INT NOT NULL DEFAULT 1)",
        "CREATE TABLE products (id $id, code VARCHAR(20) NOT NULL UNIQUE, category_id INT NOT NULL, name VARCHAR(160) NOT NULL, price INT NULL, old_price INT NULL, price_from INT NOT NULL DEFAULT 0, dims VARCHAR(160) NOT NULL DEFAULT '', material VARCHAR(160) NOT NULL DEFAULT '', description TEXT, featured INT NOT NULL DEFAULT 0, visible INT NOT NULL DEFAULT 1, created_at VARCHAR(19) NOT NULL, FOREIGN KEY (category_id) REFERENCES categories(id))",
        "CREATE TABLE images (id $id, product_id INT NOT NULL, file VARCHAR(80) NOT NULL, sort INT NOT NULL DEFAULT 0, FOREIGN KEY (product_id) REFERENCES products(id))",
        "CREATE TABLE users (id $id, name VARCHAR(60) NOT NULL UNIQUE, pass VARCHAR(255) NOT NULL)",
        "CREATE TABLE attempts (id $id, ip VARCHAR(45) NOT NULL, at INT NOT NULL)",
    ] as $s) $d->exec($s . $end);

    $c = $d->prepare('INSERT INTO categories (slug, name, prefix, seq, note, image, sort) VALUES (?,?,?,?,?,?,?)');
    foreach ([
        ['bedrooms', 'غرف النوم', 'BR', 100, 'تبدأ من 40,000 ج'],
        ['dining', 'السفرة', 'DN', 100, 'السفرة الكاملة 47,000 ج'],
        ['corners', 'الركن', 'CR', 100, 'ركنة سرير وسحارة 27,000 ج'],
        ['salons', 'الأنتريهات', 'LR', 100, 'كنب وكراسي بأي لون قماش'],
        ['kids', 'أطفال وشباب', 'KD', 100, 'السرير الفرداني 120 بـ 5,000 ج'],
        ['mattresses', 'مراتب يانسن', 'MT', 100, 'إحنا الوكيل الحصري'],
    ] as $i => $r) $c->execute([...$r, "/assets/img/{$r[0]}.jpg", $i]);
    // منتجات تجريبية بصور المعرض ومن غير أسعار: الأسعار بتتكتب من الداشبورد
    $dir = dirname(__DIR__) . '/seed/';
    $ids = array_column($d->query('SELECT id, slug, prefix FROM categories')->fetchAll(PDO::FETCH_ASSOC), null, 'slug'); $seq = [];
    $p = $d->prepare('INSERT INTO products (code, category_id, name, description, featured, created_at) VALUES (?,?,?,?,?,?)');
    $im = $d->prepare('INSERT INTO images (product_id, file) VALUES (?, ?)'); $up = $d->prepare('UPDATE categories SET seq = ? WHERE id = ?');
    foreach (is_file($dir . 'products.json') ? json_decode(file_get_contents($dir . 'products.json'), true) : [] as $r) {
        $c = $ids[$r['cat']]; $n = $seq[$c['id']] = ($seq[$c['id']] ?? 100) + 1;
        $p->execute([$c['prefix'] . '-' . $n, $c['id'], $r['name'], $r['desc'], $r['featured'], date('Y-m-d H:i:s')]);
        $im->execute([$d->lastInsertId(), $r['file']]); $up->execute([$n, $c['id']]);
        foreach ([$r['file'] . '.webp', $r['file'] . '.jpg', 's-' . $r['file'] . '.webp'] as $f) if (is_file($dir . $f)) copy($dir . $f, PUB . '/uploads/' . $f);
    }
    // جدول الإعدادات آخر حاجة: وجوده معناه إن التركيب كمل
    $d->exec("CREATE TABLE settings (k VARCHAR(40) PRIMARY KEY, v TEXT)$end");
    $s = $d->prepare('INSERT INTO settings (k, v) VALUES (?, ?)');
    foreach ([
        'whatsapp' => '01224677161', 'phone' => '01224677161', 'address' => '2 عمارات أبو غزالة، جسر السويس، القاهرة', 'facebook' => 'https://www.facebook.com/allo2lo2afurniture',
        'offer_on' => '1', 'offer_title' => 'عرض الشقة الكاملة', 'offer_items' => "غرفة نوم كاملة: سرير ودولاب وتسريحة و2 كومودينو\nسفرة بـ 6 كراسي\nركنة من اختيارك: سوفت، أو سرير وسحارة", 'offer_price' => '74900', 'offer_old' => '84900', 'offer_end' => '2026-12-31', 'offer_image' => '/assets/img/offer.jpg',
    ] as $k => $v) $s->execute([$k, $v]);
}
