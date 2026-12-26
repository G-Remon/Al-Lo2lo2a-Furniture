<?php $o = offer(); $by = array_column(categories(), null, 'slug');
// الجولة: a و b بداية ونهاية ظهور الكلام مع النزول. الصور في public/assets/tour
$steps = [
  ['corners', .245, .415, t('الركنة', 'The corner sofa'), t('مخدات عريضة وجلسة عميقة. جرّب لون القماش:', 'Wide cushions and a deep seat. Try a fabric colour:'), 'cor'],
  ['dining', .52, .67, t('السفرة', 'The dining room'), t('قرصة كريمي لامعة، و6 كراسي، وبوفيه كحلي بمرايته.', 'High-gloss cream table, 6 chairs, and a navy buffet with its mirror.'), 'din'],
  ['bedrooms', .77, .885, t('غرفة النوم', 'The bedroom'), t('سرير بضهر منحني، ودولاب بإزاز غامق، وتسريحة.', 'Curved-headboard bed, wardrobe with dark glass, and a dresser.'), 'bed'],
]; ?>
<section id="tour" aria-label="<?= t('جولة 3D في شقة العرض', '3D tour of the offer apartment') ?>">
  <div class="stage">
    <picture><source media="(min-aspect-ratio:95/100)" srcset="/assets/tour/door.webp"><img class="poster" src="/assets/tour/door-m.webp" alt="" fetchpriority="high"></picture>
    <canvas aria-hidden="true"></canvas>
    <a class="quit" href="<?= u('/offers') ?>"><?= t('ارجع للعرض', 'Back to the offer') ?></a>
    <p class="look" aria-hidden="true"><?= t('حرّك الموبايل أو الماوس وبص حواليك', 'Move your phone or mouse to look around') ?></p>
    <div class="cap first on" data-a="0" data-b=".045"><?php if ($o): ?><h1><?= e($o['title']) ?></h1><p><?= t('نوم وسفرة وركنة بـ ' . egp($o['price']) . '. انزل، والباب يتفتح وتتمشّى فيها أوضة أوضة.', 'Bedroom, dining and corner sofa for ' . egp($o['price']) . '. Scroll down, the door opens, and you walk through it.') ?></p><?php else: ?><h1><?= t('العروض', 'Offers') ?></h1><p><?= t('مفيش عرض شغّال دلوقتي. انزل، وخد جولة في شقة مفروشة من عندنا.', 'There is no offer right now. Scroll down and walk through an apartment we furnished.') ?></p><a class="ghost" href="<?= u('/products') ?>"><?= t('شوف المنتجات', 'See products') ?></a><?php endif ?></div>
    <?php foreach ($steps as [$slug, $a, $b, $h, $t, $f]): if (!isset($by[$slug])) continue; ?>
    <div class="cap" data-a="<?= $a ?>" data-b="<?= $b ?>" data-img="/assets/tour/<?= $f ?>.webp"><h2><?= $h ?></h2><p><?= $t ?></p>
      <?php if ($slug === 'corners'): ?><div class="dye"><?php foreach (['#969ba3' => t('رمادي', 'Grey'), '#6b5646' => t('موكا', 'Mocha'), '#c2a987' => t('بيج', 'Beige'), '#6b7350' => t('زيتوني', 'Olive'), '#34506a' => t('أزرق', 'Blue')] as $c => $n): ?><button data-fabric="<?= $c ?>"<?= $c === '#969ba3' ? ' data-plain' : '' ?> style="--c:<?= $c ?>" aria-label="<?= $n ?>" aria-pressed="<?= $c === '#969ba3' ? 'true' : 'false' ?>"></button><?php endforeach ?></div><?php endif ?>
      <a class="btn" href="<?= u('/c/' . $slug) ?>"><?= t('شوف الموديلات', 'See models') ?></a></div>
    <?php endforeach ?>
    <div class="cap" data-a=".915" data-b="1"><?php if ($o): ?><h2><?= t('الشقة دي كلها بـ ' . money($o['price']) . ' جنيه', 'This whole apartment for ' . egp($o['price'])) ?></h2><p><?= t('بدل ' . money($o['old']) . '. نوم وسفرة وركنة.', 'Instead of ' . egp($o['old']) . '. Bedroom, dining and corner sofa.') ?></p><a class="btn" href="<?= u('/offers#offer') ?>"><?= t('تفاصيل العرض', 'Offer details') ?></a><?php else: ?><h2><?= t('شقتك كلها من مكان واحد', 'Your whole apartment, one place') ?></h2><p><?= t('نوم وسفرة وركنة، بتنفيذ واحد وذوق واحد.', 'Bedroom, dining and sofa, made together in one style.') ?></p><a class="btn" href="<?= u('/products') ?>"><?= t('شوف المنتجات', 'See products') ?></a><?php endif ?></div>
    <nav class="steps" aria-label="<?= t('محطات الجولة', 'Tour stops') ?>"><?php foreach ([[0, t('الباب', 'Door')], [.33, t('الركنة', 'Sofa')], [.59, t('السفرة', 'Dining')], [.82, t('النوم', 'Bed')], [1, t('السعر', 'Price')]] as [$at, $n]): ?><a href="#tour" data-p="<?= $at ?>"><span><?= $n ?></span></a><?php endforeach ?></nav>
  </div>
</section>
<main id="main"><section class="next"><div class="wrap"><h2><?= t('عجبتك الشقة؟', 'Like the apartment?') ?></h2><p><?= t('كل اللي شفته تقدر تاخده كامل، أو تختار منه قطعة لوحدها.', 'Take everything you saw, or just one piece of it.') ?></p><div class="acts"><a class="btn" href="<?= u('/offers#offer') ?>"><?= $o ? t('تفاصيل العرض', 'Offer details') : t('ارجع للعروض', 'Back to offers') ?></a><a class="ghost" href="<?= u('/products') ?>"><?= t('كل المنتجات', 'All products') ?></a></div></div></section></main>
