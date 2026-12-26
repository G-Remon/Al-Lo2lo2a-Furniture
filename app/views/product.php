<?php $name = tr($p, 'name'); $ld = ['@type' => 'Product', 'name' => $name, 'sku' => $p['code'], 'description' => tr($p, 'description'), 'category' => tr($p, 'cname'), 'brand' => ['@type' => 'Brand', 'name' => t('اللؤلؤة للأثاث', 'Alloloa Furniture')]];
if ($images) $ld['image'] = array_map(fn($i) => url('/uploads/' . $i['file'] . ($on ? '.webp' : '.jpg')), $images);
$set = fn($i) => str_starts_with($i['file'], 'pr') ? "/uploads/s-{$i['file']}.webp 800w, /uploads/{$i['file']}.webp 1254w" : "/uploads/m-{$i['file']}.webp 900w, /uploads/{$i['file']}.webp 1500w";
if (priced($p)) $ld['offers'] = ['@type' => 'Offer', 'price' => $p['price'], 'priceCurrency' => 'EGP', 'url' => url(u('/p/' . $p['code'])), 'seller' => ['@id' => url('/#store')]]; ?>
<main id="main" class="page prod">
<div class="wrap">
  <nav class="crumb" aria-label="<?= t('مسار الصفحة', 'Breadcrumb') ?>"><a href="<?= u('/products') ?>"><?= t('المنتجات', 'Products') ?></a><span aria-hidden="true">/</span><a href="<?= u('/c/' . e($p['cslug'])) ?>"><?= e(tr($p, 'cname')) ?></a></nav>
  <div class="two">
    <div class="shots">
      <div class="galbox"><div class="gal" tabindex="0" aria-label="<?= t('صور المنتج', 'Product photos') ?>"><?php foreach ($images as $n => $i): ?><img src="/uploads/<?= e($i['file']) ?>.webp" srcset="<?= e($set($i)) ?>" sizes="(min-width:900px) 620px, 100vw" alt="<?= e($name) . t('، صورة ', ', photo ') . ($n + 1) ?>"<?= $n ? ' loading="lazy"' : ' fetchpriority="high"' ?>><?php endforeach ?><?php if (!$images && $p['cimage']): ?><img src="<?= e(webp($p['cimage'])) ?>" alt=""><?php endif ?></div><?php if (count($images) > 1): ?><button class="go bk" type="button" aria-label="<?= t('الصورة اللي قبلها', 'Previous photo') ?>"></button><button class="go fw" type="button" aria-label="<?= t('الصورة اللي بعدها', 'Next photo') ?>"></button><?php endif ?><span class="big-hint" aria-hidden="true"><?= t('دوس على الصورة تكبر', 'Tap the photo to enlarge') ?></span></div>
      <?php if (!$images): ?><p class="hint"><?= t('دي صورة توضيحية. اطلب صور المنتج نفسه على واتساب.', 'This is an illustration. Ask for photos of the product on WhatsApp.') ?></p><?php endif ?>
      <?php if (count($images) > 1 || count($colors) > 1): ?><div class="thumbs"><?php foreach ($images as $n => $i): ?><button aria-label="<?= t('صورة ', 'Photo ') . ($n + 1) ?>"><img src="/uploads/s-<?= e($i['file']) ?>.webp" alt=""></button><?php endforeach ?></div><?php endif ?>
    </div>
    <div class="info">
      <div class="row top1"><h1><?= e($name) ?></h1><button class="like" type="button" data-like="<?= e($p['code']) ?>" aria-pressed="false" aria-label="<?= t('ضيف لاختياراتي', 'Add to my picks') ?>"><?php require __DIR__ . '/_heart.php' ?></button></div>
      <p class="price<?= off($p) ? ' cut' : '' ?>"><?= e(price_text($p)) ?><?php if (off($p)): ?> <s><?= money($p['old_price']) ?></s> <em><?= t('خصم ', '') . off($p) . t('٪', '% off') ?></em><?php endif ?></p>
      <?php require __DIR__ . '/_perks.php' ?>
      <?php if (count($colors) > 1): ?><div class="cols" role="group" aria-label="<?= t('اختار اللون', 'Choose a colour') ?>"><p><?= t('اللون: ', 'Colour: ') ?><b id="colname"><?= e(tr($on, 'name')) ?></b></p><div><?php foreach ($colors as $k): ?><button type="button" aria-pressed="<?= $k['id'] == $on['id'] ? 'true' : 'false' ?>" aria-label="<?= e(tr($k, 'name')) ?>" title="<?= e(tr($k, 'name')) ?>" data-id="<?= (int)$k['id'] ?>" data-main="<?= $k['sort'] ? 0 : 1 ?>" data-files="<?= e(implode(',', array_map(fn($i) => $i['file'], $by[$k['id']]))) ?>" data-wa="<?= e(wa_product($p, $k)) ?>" style="--c:<?= e($k['hex']) ?>"></button><?php endforeach ?></div></div><?php endif ?>
      <?php if (tr($p, 'description')): ?><p><?= nl2br(e(tr($p, 'description'))) ?></p><?php endif ?>
      <dl><div><dt><?= t('الكود', 'Code') ?></dt><dd><bdi><?= e($p['code']) ?></bdi></dd></div><?php if ($p['dims']): ?><div><dt><?= t('المقاس', 'Size') ?></dt><dd><?= e(tr($p, 'dims')) ?></dd></div><?php endif ?><?php if ($p['material']): ?><div><dt><?= t('الخامة', 'Material') ?></dt><dd><?= e(tr($p, 'material')) ?></dd></div><?php endif ?><?php if (!$colors): ?><div><dt><?= t('اللون', 'Colour') ?></dt><dd><?= t('بتختاره في المعرض', 'Choose it in the showroom') ?></dd></div><?php endif ?><?php foreach (['ship' => t('التوصيل', 'Delivery')] as $k => $n): if (ts($k)): ?><div><dt><?= $n ?></dt><dd><?= e(ts($k)) ?></dd></div><?php endif; endforeach ?></dl>
      <div class="ask"><a class="btn wa" data-hit="wa" href="<?= e(wa_product($p, $on)) ?>" target="_blank" rel="noopener"><?php require __DIR__ . '/_wa.php' ?><?= t('اسأل عن المنتج ده', 'Ask about this product') ?></a><a class="ghost" data-hit="call" href="tel:<?= e(setting('phone')) ?>"><?= t('اتصل', 'Call') ?></a></div>
      <p class="hint"><?= t('الرسالة بتتكتب لوحدها بالاسم والكود' . ($colors ? ' واللون' : '') . ' والسعر.', 'The message is filled in with the name, code' . ($colors ? ', colour' : '') . ' and price.') ?></p>
    </div>
  </div>
  <?php if ($more): ?><h2><?= t('موديلات تانية', 'More models') ?></h2><div class="grid"><?php $keep = $p; foreach ($more as $p) require __DIR__ . '/_card.php'; $p = $keep ?></div><?php endif ?>
</div>
</main>
<?= ld($ld), ld(['@type' => 'BreadcrumbList', 'itemListElement' => [['@type' => 'ListItem', 'position' => 1, 'name' => t('الرئيسية', 'Home'), 'item' => url(u('/'))], ['@type' => 'ListItem', 'position' => 2, 'name' => tr($p, 'cname'), 'item' => url(u('/c/' . $p['cslug']))], ['@type' => 'ListItem', 'position' => 3, 'name' => $name]]]) ?>
