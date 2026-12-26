<?php
// أول تشغيل بيعمل الجداول لوحده. أي تعديل بعد الرفع يتكتب في migrate
function install(PDO $d): void {
    try { $v = $d->query("SELECT v FROM settings WHERE k = 'schema'")->fetchColumn(); } catch (PDOException) { create_all($d); $v = false; }
    if ((int)$v < 2) migrate2($d);
    if ((int)$v < 3) migrate3($d);
    if ((int)$v < 4) migrate4($d);
    if ((int)$v < 5) migrate5($d);
    add_ready($d);
}
/** 2: نسخة إنجليزي. بيضيف خانات ومبيلمسش أي حاجة مكتوبة */
function migrate2(PDO $d): void {
    foreach (['products' => ['name_en VARCHAR(160)', 'desc_en VARCHAR(1500)', 'dims_en VARCHAR(160)', 'material_en VARCHAR(160)'], 'categories' => ['name_en VARCHAR(120)', 'note_en VARCHAR(255)', 'about_en VARCHAR(1500)']] as $t => $cols)
        foreach ($cols as $c) try { $d->exec("ALTER TABLE $t ADD COLUMN $c NOT NULL DEFAULT ''"); } catch (PDOException) {}
    $c = $d->prepare("UPDATE categories SET name_en = ?, note_en = ?, about_en = ? WHERE slug = ? AND name_en = ''");
    foreach ([
        ['Bedrooms', 'From EGP 40,000', 'Complete bedrooms: bed, wardrobe, dresser and 2 nightstands, in modern and classic styles. Choose your wood tone and fabric, or have it made to your room size. See every model in person at our showroom in Gesr El Suez.', 'bedrooms'],
        ['Dining', 'Complete dining set EGP 47,000', 'Dining sets with 4 or 6 chairs, and buffets with or without a display cabinet. High-gloss or wood tops, fluted bases and upholstered chairs in a range of fabrics.', 'dining'],
        ['Corner sofas', 'Sofa bed with storage EGP 27,000', 'Soft corner sofas, or a corner that opens into a bed with storage underneath. If the size does not fit your room, send us your wall measurements and we will build to them.', 'corners'],
        ['Living rooms', 'Sofas and armchairs in any fabric colour', 'Modern living sets with rounded lines or exposed wood. Choose the sofa and armchair layout that suits your reception, and the fabric colour you like.', 'salons'],
        ['Kids and youth', 'Single bed 120 cm, EGP 5,000', 'Kids and youth bedrooms with a single bed, twin beds or a bunk, designed to make the most of the space. Wardrobe, desk and dresser in matching colours.', 'kids'],
        ['Janssen mattresses', 'We are the exclusive dealer', 'Alloloa Furniture is the exclusive dealer of Janssen mattresses. Visit the showroom and try the mattress before you choose.', 'mattresses'],
    ] as $r) $c->execute($r);
    $f = dirname(__DIR__) . '/seed/products.json'; $p = $d->prepare("UPDATE products SET name_en = ?, desc_en = ? WHERE name = ? AND name_en = ''");
    foreach (is_file($f) ? json_decode(file_get_contents($f), true) : [] as $r) $p->execute([$r['name_en'], $r['desc_en'], $r['name']]);
    $s = $d->prepare('INSERT INTO settings (k, v) VALUES (?, ?)');
    foreach (['address_en' => '2 Abu Ghazala Buildings, Gesr El Suez, Cairo', 'offer_title_en' => 'The complete apartment offer', 'offer_items_en' => "Complete bedroom: bed, wardrobe, dresser and 2 nightstands\nDining set with 6 chairs\nCorner sofa of your choice: soft, or sofa bed with storage",
        'faq_en' => "Where is the showroom? | 2 Abu Ghazala Buildings, Gesr El Suez, close to Nasr City.\nCan you build my own design? | Yes. Send us a photo and the measurements on WhatsApp, then visit the showroom to choose the material and colour.\nDo you offer instalments? | No, we sell for cash only.\nCan I change the fabric colour? | Yes, you choose it from the fabric catalogue in the showroom.\nDo you sell mattresses? | Yes, we are the exclusive dealer of Janssen mattresses.", 'schema' => '2'] as $k => $v) try { $s->execute([$k, $v]); } catch (PDOException) {}
}
/** 3: ألوان للمنتج. كل لون ليه صوره، وأول لون هو اللون الحقيقي */
function migrate3(PDO $d): void {
    $my = $d->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
    $d->exec('CREATE TABLE IF NOT EXISTS colors (id ' . ($my ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT') . ", product_id INT NOT NULL, name VARCHAR(60) NOT NULL, name_en VARCHAR(60) NOT NULL DEFAULT '', hex VARCHAR(7) NOT NULL DEFAULT '#cccccc', sort INT NOT NULL DEFAULT 0, FOREIGN KEY (product_id) REFERENCES products(id))" . ($my ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : ''));
    try { $d->exec('ALTER TABLE images ADD COLUMN color_id INT NOT NULL DEFAULT 0'); } catch (PDOException) {}
    $d->exec("UPDATE settings SET v = '3' WHERE k = 'schema'");
}
/** 4: قسم ترابيزات الأنتريه، وخصم الموقع. نصوص الأقسام بتتجدد لو محدش عدّلها */
function migrate4(PDO $d): void {
    $n = (int)$d->query("SELECT COUNT(*) FROM categories WHERE slug = 'tables' OR prefix = 'CT'")->fetchColumn();
    if (!$n) {
        $at = (int)$d->query("SELECT COALESCE(MAX(sort), 0) FROM categories WHERE slug = 'salons'")->fetchColumn();
        $d->exec('UPDATE categories SET sort = sort + 1 WHERE sort > ' . $at);
        $d->prepare('INSERT INTO categories (slug, name, prefix, seq, note, about, image, sort, name_en, note_en, about_en) VALUES (?,?,?,100,?,?,?,?,?,?,?)')->execute(['tables', 'ترابيزات الأنتريه', 'CT', "تبدأ من 6,000\u{a0}ج", 'القطعة اللي بتكمّل القعدة. ترابيزات وأطقم بارتفاعين، خشب بعروق ظاهرة وإزاز ورخام، بأشكال منحنية وهندسية تليق على الأنتريه والركنة. بننفّذها بالمقاس واللون اللي يناسبوا الريسبشن عندك.', '/assets/img/tables.jpg', $at + 1,
            'Coffee tables', 'From EGP 6,000', 'The piece that completes the seating. Single tables and two-height sets in visible wood grain, glass and marble, with curved and geometric shapes that suit your living set or corner sofa. Made in the size and finish that fit your room.']);
    }
    $u = fn(string $slug, string $k, string $was, string $now) => $d->prepare("UPDATE categories SET $k = ? WHERE slug = ? AND $k = ?")->execute([$now, $slug, $was]);
    $u('kids', 'note', "السرير الفرداني 120 بـ 5,000\u{a0}ج", 'غرف كاملة بسريرين'); $u('kids', 'note_en', 'Single bed 120 cm, EGP 5,000', 'Complete rooms with two beds');
    $u('kids', 'about', 'غرف أطفال وشباب بسرير أو سريرين أو دورين، بتصميمات بتستغل المساحة. دولاب ومكتب أو تسريحة بنفس الألوان.', 'غرف كاملة بسريرين منفصلين، بتصميمات فيها روح الشباب وخامات تعيش معاهم. دولاب وكومودينو ومراية من نفس الخشب والقماش، والمقاسات بتتظبط على أوضتهم.');
    $u('kids', 'about_en', 'Kids and youth bedrooms with a single bed, twin beds or a bunk, designed to make the most of the space. Wardrobe, desk and dresser in matching colours.', 'Complete rooms with two separate beds, in designs with a youthful spirit and materials made to last. Wardrobe, nightstand and mirror in the same wood and fabric, sized to fit their room.');
    // السعر المكتوب في النص ممكن يختلف عن الخصم، فبيتحسب من المنتجات
    foreach (['dining' => ["السفرة الكاملة 47,000\u{a0}ج", 'Complete dining set EGP 47,000'], 'corners' => ["ركنة سرير وسحارة 27,000\u{a0}ج", 'Sofa bed with storage EGP 27,000']] as $c => $w) { $u($c, 'note', $w[0], 'تبدأ من'); $u($c, 'note_en', $w[1], 'From'); }
    if (!$d->query("SELECT 1 FROM settings WHERE k = 'sale_pct'")->fetchColumn()) $d->exec("INSERT INTO settings (k, v) VALUES ('sale_pct', '15')");
    $d->exec("UPDATE settings SET v = '4' WHERE k = 'schema'");
}
/** 5: تقسيط valU، وضمان 5 سنين، والاستلام في أقل من أسبوع. اللي اتكتب من الداشبورد مبيتغيّرش */
function migrate5(PDO $d): void {
    $g = fn(string $k) => $d->query('SELECT v FROM settings WHERE k = ' . $d->quote($k))->fetchColumn();
    $s = function (string $k, string $v) use ($d) { $d->prepare('DELETE FROM settings WHERE k = ?')->execute([$k]); $d->prepare('INSERT INTO settings (k, v) VALUES (?, ?)')->execute([$k, $v]); };
    foreach (['pay' => 'بتطبيق valU', 'pay_en' => 'With the valU app', 'warranty' => '5 سنين', 'warranty_en' => '5 years', 'lead' => 'في أقل من أسبوع', 'lead_en' => 'Less than a week'] as $k => $v) if ((string)$g($k) === '') $s($k, $v);
    foreach (['faq' => ['فيه تقسيط؟ | لأ، البيع كاش.', "فيه تقسيط؟ | أيوه، عن طريق تطبيق valU.\nالضمان قد إيه؟ | 5 سنين.\nهستلم إمتى؟ | في أقل من أسبوع."],
        'faq_en' => ['Do you offer instalments? | No, we sell for cash only.', "Do you offer instalments? | Yes, through the valU app.\nHow long is the warranty? | 5 years.\nWhen will I receive my order? | In less than a week."]] as $k => $w) if (($o = $g($k)) && str_contains($o, $w[0])) $s($k, str_replace($w[0], $w[1], $o));
    $s('schema', '5');
}
/** المنتجات الجاهزة بصورها وألوانها (seed/ready.json): بتتضاف مرة واحدة، والمنتج التجريبي اللي محدش عدّله بيتشال مكانها */
function add_ready(PDO $d): void {
    $dir = dirname(__DIR__) . '/seed/'; if (!is_file($dir . 'ready.json')) return;
    $g = $d->prepare('SELECT v FROM settings WHERE k = ?'); $ver = substr(md5_file($dir . 'ready.json'), 0, 12); $g->execute(['ready']); if ($g->fetchColumn() === $ver) return;
    $lock = fopen(sys_get_temp_dir() . '/ready-' . md5($dir) . '.lock', 'c'); if ($lock) flock($lock, LOCK_EX); // زيارتين مع بعض ما يضيفوش مرتين
    $g->execute(['ready']); $done = $g->fetchColumn(); if ($done === $ver) return;
    $r = json_decode(file_get_contents($dir . 'ready.json'), true);
    $have = json_decode($done === false ? '[]' : (function () use ($d) { return $d->query("SELECT v FROM settings WHERE k = 'ready_codes'")->fetchColumn() ?: '[]'; })(), true);
    @set_time_limit(300); $d->beginTransaction();
    $cats = array_column($d->query('SELECT id, slug, prefix, seq FROM categories')->fetchAll(PDO::FETCH_ASSOC), null, 'slug');
    foreach (array_unique(array_column($r['products'], 'cat')) as $slug) if (isset($cats[$slug]) && !preg_grep('/^' . $cats[$slug]['prefix'] . '-/', $have)) { // أول مرة القسم ده ياخد صوره الحقيقية
        $old = $d->query('SELECT p.id FROM products p WHERE p.price_draft = 1 AND p.category_id = ' . (int)$cats[$slug]['id'] . " AND NOT EXISTS (SELECT 1 FROM images i WHERE i.product_id = p.id AND i.file NOT LIKE 'demo%')")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($old as $id) { $d->exec('DELETE FROM images WHERE product_id = ' . (int)$id); $d->exec('DELETE FROM stats WHERE product_id = ' . (int)$id); $d->exec('DELETE FROM products WHERE id = ' . (int)$id); }
    }
    // صور اتعدّلت ألوانها بعد ما نزلت: الاسم القديم prlr → pr2lr
    if ($d->query("SELECT 1 FROM images WHERE file LIKE 'prlr%'")->fetchColumn()) {
        $up = $d->prepare('UPDATE images SET file = ? WHERE file = ?'); $hx = $d->prepare('UPDATE colors SET hex = ? WHERE id = (SELECT color_id FROM images WHERE file = ? LIMIT 1)');
        foreach ($r['products'] as $x) foreach ($x['colors'] as $k) foreach ($k['files'] as $f) if (strncmp($f, 'pr2lr', 5) === 0) {
            $o = 'pr' . substr($f, 3); $up->execute([$f, $o]); if (!$up->rowCount()) continue; if ($f === $k['files'][0]) $hx->execute([$k['hex'], $f]);
            foreach (["$f.webp", "s-$f.webp", "$f.jpg"] as $z) if (is_file($dir . 'ready/' . $z) && !is_file(PUB . '/uploads/' . $z)) (@link($dir . 'ready/' . $z, PUB . '/uploads/' . $z) || @copy($dir . 'ready/' . $z, PUB . '/uploads/' . $z));
            foreach (["$o.webp", "s-$o.webp", "$o.jpg"] as $z) @unlink(PUB . '/uploads/' . $z);
        }
    }
    // نص اتكتب أحسن: بيتبدّل بس لو اللي في الداشبورد هو النص القديم زي ما هو
    $tn = $d->prepare('UPDATE products SET name = ?, name_en = ? WHERE code = ? AND name = ?'); $td = $d->prepare('UPDATE products SET description = ?, desc_en = ? WHERE code = ? AND description = ?');
    $tc = $d->prepare('UPDATE colors SET name = ?, name_en = ? WHERE name = ? AND sort = 0 AND product_id = (SELECT id FROM products WHERE code = ?)');
    foreach ($r['products'] as $x) if (!empty($x['was']) && in_array($x['code'], $have, true)) { $w = $x['was']; $tn->execute([$x['name'], $x['name_en'], $x['code'], $w[0]]); $td->execute([$x['desc'], $x['desc_en'], $x['code'], $w[1]]); if (isset($w[2])) $tc->execute([$x['colors'][0]['name'], $x['colors'][0]['name_en'], $w[2], $x['code']]); }
    // منتج نزل بصورة واحدة وبعدين صوره كملت: بتتضاف لو لسه زي ما نزل
    foreach ($r['products'] as $x) if (in_array($x['code'], $have, true) && count($x['colors']) === 1 && count($x['colors'][0]['files']) > 1) {
        $z = $d->prepare('SELECT i.* FROM images i JOIN products p ON p.id = i.product_id WHERE p.code = ?'); $z->execute([$x['code']]); $z = $z->fetchAll(PDO::FETCH_ASSOC);
        if (count($z) !== 1 || $z[0]['file'] !== $x['colors'][0]['files'][0]) continue;
        foreach (array_slice($x['colors'][0]['files'], 1) as $j => $f) { $d->prepare('INSERT INTO images (product_id, color_id, file, sort) VALUES (?,?,?,?)')->execute([$z[0]['product_id'], $z[0]['color_id'], $f, $j + 1]); foreach (["$f.webp", "s-$f.webp", "$f.jpg"] as $w) if (is_file($dir . 'ready/' . $w) && !is_file(PUB . '/uploads/' . $w)) (@link($dir . 'ready/' . $w, PUB . '/uploads/' . $w) || @copy($dir . 'ready/' . $w, PUB . '/uploads/' . $w)); }
    }
    $has = $d->prepare('SELECT 1 FROM products WHERE code = ?');
    $p = $d->prepare('INSERT INTO products (code, category_id, name, name_en, description, desc_en, featured, created_at, price, price_draft) VALUES (?,?,?,?,?,?,?,?,?,1)');
    $c = $d->prepare('INSERT INTO colors (product_id, name, name_en, hex, sort) VALUES (?,?,?,?,?)'); $im = $d->prepare('INSERT INTO images (product_id, color_id, file, sort) VALUES (?,?,?,?)');
    foreach ($r['products'] as $x) if (isset($cats[$x['cat']])) $cats[$x['cat']]['seq'] = max((int)$cats[$x['cat']]['seq'], (int)preg_replace('/\\D/', '', $x['code']));
    foreach ($r['products'] as $x) {
        if (in_array($x['code'], $have, true) || !isset($cats[$x['cat']])) continue;
        $cat = &$cats[$x['cat']]; $code = $x['code']; $has->execute([$code]);
        if ($has->fetchColumn()) $code = $cat['prefix'] . '-' . ++$cat['seq']; unset($cat);
        $p->execute([$code, $cats[$x['cat']]['id'], $x['name'], $x['name_en'], $x['desc'], $x['desc_en'], $x['featured'] ?? 0, date('Y-m-d H:i:s'), $x['trial_price']]); $pid = $d->lastInsertId();
        foreach ($x['colors'] as $n => $k) { $c->execute([$pid, $k['name'], $k['name_en'], $k['hex'], $n]); $cid = $d->lastInsertId();
            foreach ($k['files'] as $j => $f) { $im->execute([$pid, $cid, $f, $j]); foreach (["$f.webp", "s-$f.webp", "$f.jpg"] as $z) if (is_file($dir . 'ready/' . $z) && !is_file(PUB . '/uploads/' . $z)) (@link($dir . 'ready/' . $z, PUB . '/uploads/' . $z) || @copy($dir . 'ready/' . $z, PUB . '/uploads/' . $z)); } }
        $have[] = $x['code'];
    }
    $u = $d->prepare('UPDATE categories SET seq = ? WHERE id = ?'); foreach ($cats as $k) $u->execute([$k['seq'], $k['id']]);
    foreach (['ready' => $ver, 'ready_codes' => json_encode($have)] as $k => $v) { $d->prepare('DELETE FROM settings WHERE k = ?')->execute([$k]); $d->prepare('INSERT INTO settings (k, v) VALUES (?, ?)')->execute([$k, $v]); }
    $d->commit(); if (function_exists('cache_clear')) cache_clear();
}
function create_all(PDO $d): void {
    $my = $d->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
    $id = $my ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $end = $my ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
    foreach ([
        "CREATE TABLE categories (id $id, slug VARCHAR(60) NOT NULL UNIQUE, name VARCHAR(120) NOT NULL, prefix VARCHAR(4) NOT NULL UNIQUE, seq INT NOT NULL DEFAULT 100, note VARCHAR(255) NOT NULL DEFAULT '', about TEXT, image VARCHAR(160) NOT NULL DEFAULT '', sort INT NOT NULL DEFAULT 0, visible INT NOT NULL DEFAULT 1)",
        "CREATE TABLE products (id $id, code VARCHAR(20) NOT NULL UNIQUE, category_id INT NOT NULL, name VARCHAR(160) NOT NULL, price INT NULL, old_price INT NULL, price_from INT NOT NULL DEFAULT 0, price_draft INT NOT NULL DEFAULT 0, dims VARCHAR(160) NOT NULL DEFAULT '', material VARCHAR(160) NOT NULL DEFAULT '', description TEXT, featured INT NOT NULL DEFAULT 0, visible INT NOT NULL DEFAULT 1, created_at VARCHAR(19) NOT NULL, FOREIGN KEY (category_id) REFERENCES categories(id))",
        "CREATE TABLE images (id $id, product_id INT NOT NULL, file VARCHAR(80) NOT NULL, sort INT NOT NULL DEFAULT 0, FOREIGN KEY (product_id) REFERENCES products(id))",
        "CREATE TABLE users (id $id, name VARCHAR(60) NOT NULL UNIQUE, pass VARCHAR(255) NOT NULL)",
        "CREATE TABLE stats (day VARCHAR(10) NOT NULL, kind VARCHAR(8) NOT NULL, product_id INT NOT NULL DEFAULT 0, n INT NOT NULL DEFAULT 1, PRIMARY KEY (day, kind, product_id))",
        "CREATE TABLE attempts (id $id, ip VARCHAR(45) NOT NULL, at INT NOT NULL)",
    ] as $s) $d->exec($s . $end);

    $c = $d->prepare('INSERT INTO categories (slug, name, prefix, seq, note, about, image, sort) VALUES (?,?,?,?,?,?,?,?)');
    foreach ([
        ['bedrooms', 'غرف النوم', 'BR', 100, 'تبدأ من 40,000 ج', 'غرف نوم كاملة: سرير ودولاب وتسريحة و2 كومودينو، مودرن وكلاسيك. تقدر تختار لون الخشب والقماش، ولو عندك مقاس معين للأوضة بننفّذ عليه. كل الموديلات تقدر تشوفها على الطبيعة في معرضنا في جسر السويس.'],
        ['dining', 'السفرة', 'DN', 100, 'السفرة الكاملة 47,000 ج', 'سفرة بـ 4 أو 6 كراسي، وبوفيه بنيش أو من غير نيش. فيه قرص لامع وقرص خشب، وقواعد مضلّعة، وكراسي منجّدة بألوان قماش مختلفة.'],
        ['corners', 'الركن', 'CR', 100, 'ركنة سرير وسحارة 27,000 ج', 'ركنة سوفت، أو ركنة بتتفتح سرير وتحتها سحارة تخزين. لو المقاس مش مناسب لأوضتك، ابعتلنا مقاس الحيطة وإحنا ننفّذ عليه.'],
        ['salons', 'الأنتريهات', 'LR', 100, 'كنب وكراسي بأي لون قماش', 'أنتريهات مودرن بخطوط مدوّرة أو بخشب ظاهر. اختار توزيعة الكنب والكراسي اللي تناسب الريسبشن، ولون القماش اللي يعجبك.'],
        ['kids', 'أطفال وشباب', 'KD', 100, 'السرير الفرداني 120 بـ 5,000 ج', 'غرف أطفال وشباب بسرير أو سريرين أو دورين، بتصميمات بتستغل المساحة. دولاب ومكتب أو تسريحة بنفس الألوان.'],
        ['mattresses', 'مراتب يانسن', 'MT', 100, 'إحنا الوكيل الحصري', 'اللؤلؤة للأثاث هي الوكيل الحصري لمراتب يانسن. تعالى المعرض جرّب المرتبة بنفسك قبل ما تختار.'],
    ] as $i => $r) $c->execute([...$r, "/assets/img/{$r[0]}.jpg", $i]);
    // منتجات تجريبية بصور المعرض وأسعار تجريبية (price_draft): بمجرد ما تحفظ سعر من الداشبورد بيبقى حقيقي
    $dir = dirname(__DIR__) . '/seed/';
    $ids = array_column($d->query('SELECT id, slug, prefix FROM categories')->fetchAll(PDO::FETCH_ASSOC), null, 'slug'); $seq = [];
    $p = $d->prepare('INSERT INTO products (code, category_id, name, description, featured, created_at, price, price_draft) VALUES (?,?,?,?,?,?,?,1)');
    $im = $d->prepare('INSERT INTO images (product_id, file) VALUES (?, ?)'); $up = $d->prepare('UPDATE categories SET seq = ? WHERE id = ?');
    foreach (is_file($dir . 'products.json') ? json_decode(file_get_contents($dir . 'products.json'), true) : [] as $r) {
        $c = $ids[$r['cat']]; $n = $seq[$c['id']] = ($seq[$c['id']] ?? 100) + 1;
        $p->execute([$c['prefix'] . '-' . $n, $c['id'], $r['name'], $r['desc'], $r['featured'], date('Y-m-d H:i:s'), $r['trial_price']]);
        $im->execute([$d->lastInsertId(), $r['file']]); $up->execute([$n, $c['id']]);
        foreach ([$r['file'] . '.webp', $r['file'] . '.jpg', 's-' . $r['file'] . '.webp', 'm-' . $r['file'] . '.webp'] as $f) if (is_file($dir . $f)) copy($dir . $f, PUB . '/uploads/' . $f);
    }
    // جدول الإعدادات آخر حاجة: وجوده معناه إن التركيب كمل
    $d->exec("CREATE TABLE settings (k VARCHAR(40) PRIMARY KEY, v TEXT)$end");
    $s = $d->prepare('INSERT INTO settings (k, v) VALUES (?, ?)');
    foreach ([
        'whatsapp' => '01224677161', 'phone' => '01224677161', 'address' => '2 عمارات أبو غزالة، جسر السويس، القاهرة', 'facebook' => 'https://www.facebook.com/allo2lo2afurniture',
        'launched' => '0', 'hours' => '', 'faq' => "المعرض فين؟ | 2 عمارات أبو غزالة، جسر السويس، قريب من مدينة نصر.\nممكن تنفّذوا تصميم من عندي؟ | أيوه. ابعتلنا صورة التصميم والمقاسات على واتساب، وتعالى المعرض اختار الخامة واللون.\nفيه تقسيط؟ | لأ، البيع كاش.\nأقدر أغيّر لون القماش؟ | أيوه، بتختار اللون من كتالوج الأقمشة في المعرض.\nعندكم مراتب؟ | أيوه، إحنا الوكيل الحصري لمراتب يانسن.",
        'offer_on' => '1', 'offer_title' => 'عرض الشقة الكاملة', 'offer_items' => "غرفة نوم كاملة: سرير ودولاب وتسريحة و2 كومودينو\nسفرة بـ 6 كراسي\nركنة من اختيارك: سوفت، أو سرير وسحارة", 'offer_price' => '74900', 'offer_old' => '84900', 'offer_end' => '2026-12-31', 'offer_image' => '/assets/img/offer.jpg',
    ] as $k => $v) $s->execute([$k, $v]);
}
