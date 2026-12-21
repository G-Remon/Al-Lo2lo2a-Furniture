<?php $eager = ($eager ?? 0) - 1; ?><a class="card" href="/p/<?= e($p['code']) ?>">
  <span class="pic"><?php if ($p['cover']): ?><img src="/uploads/s-<?= e($p['cover']) ?>.webp" alt="<?= e($p['name']) ?>"<?= ($eager ?? 0) >= 0 ? ' fetchpriority="high"' : ' loading="lazy"' ?> width="640" height="640"><?php elseif ($p['cimage']): ?><img src="<?= e(webp($p['cimage'])) ?>" alt="" loading="lazy" width="640" height="640"><small>صورة توضيحية</small><?php endif ?></span>
  <b><?= e($p['name']) ?></b>
  <span class="price"><?= e(price_text($p)) ?><?php if ($p['old_price'] && priced($p)): ?> <s><?= money($p['old_price']) ?></s><?php endif ?></span>
  <span class="code" dir="ltr"><?= e($p['code']) ?></span>
</a>
