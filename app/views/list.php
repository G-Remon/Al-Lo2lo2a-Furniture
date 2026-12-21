<main id="main" class="page">
<div class="cover"><?php if (!empty($cat['image'])): ?><img src="<?= e($cat['image']) ?>" alt=""><?php endif ?><div class="wrap"><h1><?= e($title) ?></h1><?php if (!empty($cat['note'])): ?><p><?= e($cat['note']) ?></p><?php endif ?></div></div>
<div class="wrap">
  <nav class="tabs" aria-label="الأقسام"><a href="/products"<?= $cat ? '' : ' aria-current="page"' ?>>الكل</a><?php foreach (categories() as $c): ?><a href="/c/<?= e($c['slug']) ?>"<?= $cat && $cat['id'] == $c['id'] ? ' aria-current="page"' : '' ?>><?= e($c['name']) ?></a><?php endforeach ?></nav>
  <form class="find" role="search"><input type="search" name="q" value="<?= e($s) ?>" placeholder="ابحث بالاسم أو الكود" aria-label="بحث"><select name="sort" data-go aria-label="الترتيب"><option value="">الأحدث</option><option value="low"<?= $sort === 'low' ? ' selected' : '' ?>>الأقل سعرًا</option><option value="high"<?= $sort === 'high' ? ' selected' : '' ?>>الأعلى سعرًا</option></select><button class="btn">بحث</button></form>
  <?php if ($products): ?><div class="grid"><?php foreach ($products as $p) require __DIR__ . '/_card.php'; unset($p) ?></div>
  <?php else: ?><div class="none"><h2><?= $s !== '' ? 'مفيش نتيجة لـ "' . e($s) . '"' : 'الموديلات بتتصوّر دلوقتي' ?></h2><p>ابعتلنا واتساب اللي بتدور عليه، ونبعتلك صور الموجود في المعرض.</p><a class="btn wa" href="<?= e(wa('أهلاً، بدوّر على: ' . ($s !== '' ? $s : $title))) ?>" target="_blank" rel="noopener"><?php require __DIR__ . '/_wa.php' ?>اسأل على واتساب</a></div><?php endif ?>
</div>
</main>
