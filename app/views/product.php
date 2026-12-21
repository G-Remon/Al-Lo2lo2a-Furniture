<?php $ld = ['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $p['name'], 'sku' => $p['code'], 'description' => $p['description'], 'brand' => 'اللؤلؤة للأثاث'];
if ($images) $ld['image'] = array_map(fn($i) => url('/uploads/' . $i['file'] . '.jpg'), $images);
if ($p['price']) $ld['offers'] = ['@type' => 'Offer', 'price' => $p['price'], 'priceCurrency' => 'EGP', 'url' => url('/p/' . $p['code'])];
?>
<main id="main" class="page prod">
<div class="wrap">
  <nav class="crumb"><a href="/products">المنتجات</a><a href="/c/<?= e($p['cslug']) ?>"><?= e($p['cname']) ?></a></nav>
  <div class="two">
    <div class="shots">
      <div class="gal" tabindex="0" aria-label="صور المنتج"><?php foreach ($images as $n => $i): ?><img src="/uploads/<?= e($i['file']) ?>.webp" alt="<?= e($p['name']) ?>، صورة <?= $n + 1 ?>"<?= $n ? ' loading="lazy"' : '' ?>><?php endforeach ?><?php if (!$images && $p['cimage']): ?><img src="<?= e($p['cimage']) ?>" alt=""><?php endif ?></div>
      <?php if (!$images): ?><p class="hint">دي صورة توضيحية. اطلب صور المنتج نفسه على واتساب.</p><?php endif ?>
      <?php if (count($images) > 1): ?><div class="thumbs"><?php foreach ($images as $n => $i): ?><button aria-label="صورة <?= $n + 1 ?>"><img src="/uploads/s-<?= e($i['file']) ?>.webp" alt=""></button><?php endforeach ?></div><?php endif ?>
    </div>
    <div class="info">
      <h1><?= e($p['name']) ?></h1>
      <p class="price"><?= e(price_text($p)) ?><?php if ($p['old_price'] && $p['price']): ?> <s><?= money($p['old_price']) ?></s><?php endif ?></p>
      <?php if ($p['description']): ?><p><?= nl2br(e($p['description'])) ?></p><?php endif ?>
      <dl><div><dt>الكود</dt><dd dir="ltr"><?= e($p['code']) ?></dd></div><?php if ($p['dims']): ?><div><dt>المقاس</dt><dd><?= e($p['dims']) ?></dd></div><?php endif ?><?php if ($p['material']): ?><div><dt>الخامة</dt><dd><?= e($p['material']) ?></dd></div><?php endif ?></dl>
      <div class="ask"><a class="btn wa" href="<?= e(wa_product($p)) ?>" target="_blank" rel="noopener"><?php require __DIR__ . '/_wa.php' ?>اسأل عن المنتج ده</a><a class="ghost" href="tel:<?= e(setting('phone')) ?>">اتصل</a></div>
      <p class="hint">الرسالة بتتكتب لوحدها بالاسم والكود والسعر.</p>
    </div>
  </div>
  <?php if ($more): ?><h2>موديلات تانية</h2><div class="grid"><?php $keep = $p; foreach ($more as $p) require __DIR__ . '/_card.php'; $p = $keep ?></div><?php endif ?>
</div>
</main>
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
