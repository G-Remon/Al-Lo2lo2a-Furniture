<a class="card" href="/p/<?= e($p['code']) ?>">
  <span class="pic"><?php if ($p['cover']): ?><img src="/uploads/s-<?= e($p['cover']) ?>.webp" alt="<?= e($p['name']) ?>" loading="lazy" width="640" height="640"><?php elseif ($p['cimage']): ?><img src="<?= e($p['cimage']) ?>" alt="" loading="lazy" width="640" height="640"><small>صورة توضيحية</small><?php endif ?></span>
  <b><?= e($p['name']) ?></b>
  <span class="price"><?= e(price_text($p)) ?><?php if ($p['old_price'] && $p['price']): ?> <s><?= money($p['old_price']) ?></s><?php endif ?></span>
  <span class="code" dir="ltr"><?= e($p['code']) ?></span>
</a>
