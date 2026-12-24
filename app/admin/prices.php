<h1>بيانات المنتجات</h1><p>اختار القسم، واكتب الاسم والسعر والوصف لكل منتج، ودوس احفظ مرة واحدة في الآخر. ولو السعر المكتوب صح، علّم "ده الصح".</p>
<nav class="tabs"><?php foreach ($cats as $x): ?><a href="/admin/prices?c=<?= $x['id'] ?>"<?= $c == $x['id'] ? ' aria-current="page"' : '' ?>><?= e($x['name']) ?><?= $x['left'] ? ' (' . $x['left'] . ')' : '' ?></a><?php endforeach ?></nav>
<form method="post" class="prices"><?= csrf() ?><?php foreach ($list as $p): $id = $p['id']; ?>
<div class="line<?= $p['price_draft'] || !$p['price'] ? ' draft' : '' ?>"><?php if ($p['cover']): ?><img src="/uploads/s-<?= e($p['cover']) ?>.webp" alt="" loading="lazy"><?php else: ?><i></i><?php endif ?>
<label class="wide">الاسم <small><bdi><?= e($p['code']) ?></bdi></small><input name="f[<?= $id ?>][name]" maxlength="160" value="<?= e($p['name']) ?>"></label>
<label>السعر<input name="price[<?= $id ?>]" inputmode="numeric" value="<?= e($p['price']) ?>"></label><label>قبل الخصم<input name="old[<?= $id ?>]" inputmode="numeric" value="<?= e($p['old_price']) ?>"></label>
<?php if ($p['price_draft'] && $p['price']): ?><label class="chk"><input type="checkbox" name="ok[<?= $id ?>]" value="1">ده الصح</label><?php endif ?>
<label class="full">الوصف<textarea name="f[<?= $id ?>][description]" rows="3" maxlength="1500"><?= e($p['description']) ?></textarea></label>
<label class="half">المقاس<input name="f[<?= $id ?>][dims]" maxlength="160" value="<?= e($p['dims']) ?>" placeholder="مثلًا: 200 × 100 سم"></label><label class="half">الخامة<input name="f[<?= $id ?>][material]" maxlength="160" value="<?= e($p['material']) ?>" placeholder="مثلًا: خشب زان"></label>
<a class="full" href="/admin/product/<?= $id ?>">الصور والألوان والإنجليزي</a></div><?php endforeach ?><?php if (!$list): ?><p>مفيش منتجات في القسم ده لسه.</p><?php endif ?><div class="stick"><button class="btn">احفظ الكل</button></div></form>
