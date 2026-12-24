<?php $eager = ($eager ?? 0) - 1; $off = priced($p) && $p['old_price'] > $p['price'] ? round((1 - $p['price'] / $p['old_price']) * 100) : 0; ?><article class="card">
  <div class="pic"><?php if ($p['cover']): ?><img src="/uploads/s-<?= e($p['cover']) ?>.webp" alt="<?= e(tr($p, 'name')) ?>"<?= $eager >= 0 ? ' fetchpriority="high"' : ' loading="lazy"' ?> width="640" height="640"><?php elseif ($p['cimage']): ?><img src="<?= e(tile($p['cimage'])) ?>" alt="" loading="lazy" width="640" height="640"><small><?= t('صورة توضيحية', 'Illustration') ?></small><?php endif ?><?php if ($off): ?><em><?= t('خصم ', '') . $off . t('٪', '% off') ?></em><?php endif ?></div>
  <<?= $h = empty($cardH2) ? 'h3' : 'h2' ?> class="nm"><a href="<?= u('/p/' . e($p['code'])) ?>"><?= e(tr($p, 'name')) ?></a></<?= $h ?>>
  <p class="meta"><bdi><?= e($p['code']) ?></bdi><?php if ($p['dims']): ?><span><?= e(tr($p, 'dims')) ?></span><?php endif ?></p>
  <p class="price"><?= e(price_text($p)) ?><?php if ($off): ?><s><?= money($p['old_price']) ?></s><?php endif ?></p>
</article>
