<?php $o = offer(); $by = array_column(categories(), null, 'slug'); $msg = $o ? wa(t('أهلاً، عايز تفاصيل ', 'Hello, I would like details of ') . $o['title'] . t(' بـ ', ' for ') . egp($o['price'])) : wa(t('أهلاً، عايز أعرف العروض اللي عندكم.', 'Hello, what offers do you have?'));
$left = $o && $o['days'] ? (en() ? ($o['days'] === 1 ? 'Last day today' : $o['days'] . ' days left') : ($o['days'] === 1 ? 'النهارده آخر يوم' : ($o['days'] === 2 ? 'فاضل يومين' : 'فاضل ' . $o['days'] . ($o['days'] <= 10 ? ' أيام' : ' يوم')))) : '';
$cube = '<svg viewBox="0 0 24 24" width="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="m12 2.8 8 4.6v9.2l-8 4.6-8-4.6V7.4zM4.2 7.5 12 12l7.8-4.5M12 12v9"/></svg>';
$rooms = [
  ['corners', 'cor', t('الركنة', 'The corner sofa'), t('جلسة عميقة ومخدات عريضة، ومعاها حرية تختار لون القماش اللي يليق على بيتك.', 'A deep seat and wide cushions, in the fabric colour that suits your home.')],
  ['dining', 'din', t('السفرة', 'The dining room'), t('قرصة كريمي لامعة و6 كراسي، وبوفيه كحلي بخطوط دهبي ومرايته فوقيه.', 'A high-gloss cream table with 6 chairs, and a navy buffet with gold lines and its mirror.')],
  ['bedrooms', 'bed', t('غرفة النوم', 'The bedroom'), t('سرير بضهر منحني، ودولاب بإزاز غامق، وتسريحة، و2 كومودينو.', 'Curved-headboard bed, wardrobe with dark glass, a dresser and 2 nightstands.')],
]; ?>
<main id="main">
<section id="deal"><picture><source media="(max-width:899px)" srcset="/assets/offer/hero-m.webp"><img src="/assets/offer/hero.webp" alt="<?= t('الركنة والسفرة اللي في العرض في شقة واحدة', 'The corner sofa and dining set of the offer in one apartment') ?>" fetchpriority="high"></picture>
  <div class="wrap"><?php if ($o): ?><h1><?= e($o['title']) ?></h1><p class="amount"><b><?= money($o['price']) ?></b> <?= t('جنيه', 'EGP') ?><?php if ($o['old'] > $o['price']): ?> <s><?= money($o['old']) ?></s><?php endif ?></p>
    <p class="chips"><?php if ($o['old'] > $o['price']): ?><span><?= t('توفّر ', 'Save ') . egp($o['old'] - $o['price']) ?></span><?php endif ?><?php if ($left): ?><span><?= $left ?></span><?php endif ?></p>
    <?php else: ?><h1><?= t('شقتك كلها من مكان واحد', 'Your whole apartment, one place') ?></h1><p><?= t('مفيش عرض شغّال دلوقتي، بس تقدر تتفرّج على شقة مفروشة من عندنا.', 'There is no offer right now, but you can walk through an apartment we furnished.') ?></p><?php endif ?>
    <div class="acts"><a class="btn" href="<?= u('/offers/3d') ?>"><?= $cube . ($o ? t('شوف العرض في شقتك', 'See it in your apartment') : t('ادخل الشقة 3D', 'Step inside in 3D')) ?></a><a class="ghost" data-hit="wa" href="<?= e($msg) ?>" target="_blank" rel="noopener"><?php require __DIR__ . '/_wa.php' ?><?= t('اسأل عن العرض', 'Ask about the offer') ?></a></div></div>
</section>
<section id="terms"><div class="wrap"><?php require __DIR__ . '/_perks.php' ?></div></section>
<section id="gets"><div class="wrap"><h2><?= $o ? t('اللي هتاخده بالسعر ده', 'What you get for this price') : t('من جوه الشقة', 'Inside the apartment') ?></h2>
  <?php foreach ($rooms as [$slug, $f, $n, $d]): if (!isset($by[$slug])) continue; ?><article class="get"><div class="duo"><img src="/assets/offer/<?= $f ?>.webp" alt="<?= $n ?>" loading="lazy" width="1400" height="933"><img src="/assets/offer/<?= $f ?>-d.webp" alt="" loading="lazy" width="800" height="1000"></div><div><h3><?= $n ?></h3><p><?= $d ?></p><a href="<?= u('/c/' . $slug) ?>"><?= t('شوف موديلات تانية', 'See other models') ?></a></div></article><?php endforeach ?>
</div></section>
<section id="enter"><a class="wrap" href="<?= u('/offers/3d') ?>"><img src="/assets/offer/enter.webp" alt="" loading="lazy" width="1400" height="788"><div><h2><?= t('افتح الباب وادخل', 'Open the door and walk in') ?></h2><p><?= t('اتمشّى في الركنة والسفرة وغرفة النوم من موبايلك، وغيّر لون القماش وإنت جوه.', 'Walk through the sofa, dining and bedroom from your phone, and change the fabric colour as you go.') ?></p><span class="btn"><?= $cube . t('ابدأ الجولة 3D', 'Start the 3D tour') ?></span></div></a></section>
<?php if ($o): ?>
<section id="offer"><div class="wrap"><?php if ($o['image']): ?><img src="<?= e(webp($o['image'])) ?>" alt="<?= t('غرفة النوم والسفرة والركنة اللي في العرض', 'The bedroom, dining set and sofa in the offer') ?>" loading="lazy" width="1200" height="900"><?php endif ?><div class="words">
  <div><h2><?= e($o['title']) ?></h2><ul><?php foreach ($o['items'] as $i): ?><li><?= e($i) ?></li><?php endforeach ?></ul></div>
  <div class="deal"><p class="big"><?= money($o['price']) ?> <span><?= t('جنيه بس', 'EGP only') ?></span></p><?php if ($o['old'] > $o['price']): ?><p><?= t('بدل', 'Instead of') ?> <s><?= money($o['old']) ?></s><?= t('، يعني توفّر ', ', you save ') . egp($o['old'] - $o['price']) ?></p><?php endif ?>
  <?php if ($left): ?><p class="left"><?= $left ?></p><?php endif ?>
  <a class="btn wa" data-hit="wa" href="<?= e($msg) ?>" target="_blank" rel="noopener"><?php require __DIR__ . '/_wa.php' ?><?= t('اسأل عن العرض', 'Ask about the offer') ?></a></div>
</div></div></section>
<?php endif ?>
<section class="next"><div class="wrap"><h2><?= t('عايز قطعة لوحدها؟', 'Want just one piece?') ?></h2><p><?= t('كل اللي في الشقة تقدر تاخده لوحده، أو بلون ومقاس تاني.', 'Everything in the apartment is available on its own, or in another colour and size.') ?></p><div class="acts"><a class="btn" href="<?= u('/products') ?>"><?= t('كل المنتجات', 'All products') ?></a><a class="ghost" href="<?= u('/custom') ?>"><?= t('نفّذ تصميمك', 'Your design') ?></a></div></div></section>
</main>
