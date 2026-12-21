<?php $o = offer(); $cats = categories(); $by = array_column($cats, null, 'slug');
$steps = [
  ['bedrooms', .19, .35, 'غرفة النوم', 'السرير، وبعده الكومودينو، وبعده الدولاب. الأوضة بتتفرش قدامك.', .29],
  ['dining', .40, .565, 'السفرة', '4 كراسي أو 6. والبوفيه بنيش أو من غير.', .5],
  ['corners', .62, .785, 'الركنة', 'التنفيذ حسب طلبك. جرّب لون القماش:', .72],
]; ?>
<section id="tour" aria-label="جولة في المعرض">
  <div class="stage">
    <canvas aria-hidden="true"></canvas>
    <div class="veil" aria-hidden="true"></div>
    <div class="cap first on" data-a="0" data-b=".07"><h1>اللؤلؤة</h1><p>40 سنة بنفرش بيوت. انزل، وادخل المعرض.</p><a class="ghost" href="#rooms">روح للأقسام على طول</a></div>
    <?php foreach ($steps as [$slug, $a, $b, $h, $t]): if (!isset($by[$slug])) continue; ?>
    <div class="cap" data-a="<?= $a ?>" data-b="<?= $b ?>"><h2><?= $h ?></h2><p><?= $t ?></p>
      <?php if ($slug === 'corners'): ?><div class="dye"><?php foreach (['#c9b08c' => 'رملي', '#6d7350' => 'زيتوني', '#8c8a86' => 'رمادي', '#7a2f2a' => 'نبيتي', '#34506a' => 'أزرق'] as $c => $n): ?><button data-fabric="<?= $c ?>" style="--c:<?= $c ?>" aria-label="<?= $n ?>" aria-pressed="<?= $c === '#c9b08c' ? 'true' : 'false' ?>"></button><?php endforeach ?></div><?php endif ?>
      <a class="btn" href="/c/<?= $slug ?>">شوف الموديلات</a></div>
    <?php endforeach ?>
    <div class="cap" data-a=".87" data-b="1"><?php if ($o): ?><h2>الشقة دي كلها بـ <?= money($o['price']) ?> جنيه</h2><p>بدل <?= money($o['old']) ?>. نوم وسفرة وركنة.</p><a class="btn" href="#offer">تفاصيل العرض</a><?php else: ?><h2>شقتك كلها من مكان واحد</h2><p>نوم وسفرة وركنة، بتنفيذ واحد وذوق واحد.</p><a class="btn" href="#rooms">شوف الأقسام</a><?php endif ?></div>
    <nav class="steps" aria-label="محطات الجولة"><?php foreach ([[0, 'البداية'], [.3, 'النوم'], [.5, 'السفرة'], [.72, 'الركنة'], [1, 'الشقة']] as [$at, $n]): ?><a href="#tour" data-p="<?= $at ?>"><span><?= $n ?></span></a><?php endforeach ?></nav>
  </div>
</section>
<main id="main">
<?php if ($o): ?>
<section id="offer"><div class="wrap"><?php if ($o['image']): ?><img src="<?= e($o['image']) ?>" alt="غرفة النوم والسفرة والركنة اللي في العرض" loading="lazy" width="1200" height="900"><?php endif ?><div class="words">
  <div><h2><?= e($o['title']) ?></h2><ul><?php foreach ($o['items'] as $i): ?><li><?= e($i) ?></li><?php endforeach ?></ul></div>
  <div class="deal"><p class="big"><?= money($o['price']) ?> <span>جنيه بس</span></p><?php if ($o['old'] > $o['price']): ?><p>بدل <s><?= money($o['old']) ?></s>، يعني توفّر <?= money($o['old'] - $o['price']) ?></p><?php endif ?>
  <?php if ($o['days']): ?><p class="left"><?= $o['days'] === 1 ? 'النهارده آخر يوم' : ($o['days'] === 2 ? 'فاضل يومين' : 'فاضل ' . $o['days'] . ($o['days'] <= 10 ? ' أيام' : ' يوم')) ?></p><?php endif ?>
  <a class="btn wa" href="<?= e(wa("أهلاً، عايز تفاصيل {$o['title']} بـ " . money($o['price']) . ' ج.')) ?>" target="_blank" rel="noopener"><?php require __DIR__ . '/_wa.php' ?>اسأل عن العرض</a></div>
</div></div></section>
<?php endif ?>
<section id="rooms"><div class="wrap"><h2>اختار الأوضة</h2>
  <div class="rooms"><?php foreach ($cats as $c): ?><a href="/c/<?= e($c['slug']) ?>"><?php if ($c['image']): ?><img src="<?= e($c['image']) ?>" alt="" loading="lazy"><?php endif ?><span><b><?= e($c['name']) ?></b><?= e($c['note']) ?></span></a><?php endforeach ?></div>
</div></section>
<?php if ($products): ?>
<section id="picks"><div class="wrap"><div class="row"><h2>من المعرض</h2><a href="/products">كل المنتجات</a></div><div class="grid"><?php foreach ($products as $p) require __DIR__ . '/_card.php'; unset($p) ?></div></div></section>
<?php endif ?>
<section id="own"><div class="wrap"><h2>عندك تصميم في دماغك؟</h2><p>ابعت الصورة والمقاسات، وإحنا ننفّذه. وتعالى المعرض اختار الخامة واللون بإيدك.</p><a class="btn" href="/custom">نفّذ تصميمك</a></div></section>
<section id="visit"><div class="wrap"><h2>تعالى شوفه على الطبيعة</h2><p class="addr"><?= e(setting('address')) ?></p>
  <div class="acts"><a class="btn" href="https://www.google.com/maps/search/?api=1&amp;query=<?= rawurlencode('اللؤلؤة للأثاث ' . setting('address')) ?>" target="_blank" rel="noopener">افتح الخريطة</a><a class="ghost" href="tel:<?= e(setting('phone')) ?>">اتصل <span dir="ltr"><?= e(setting('phone')) ?></span></a></div></div></section>
</main>
