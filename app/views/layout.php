<?php $home ??= false; $desc ??= 'أثاث اللؤلؤة: غرف نوم وسفرة وركن ومراتب يانسن. 40 سنة خبرة، وتنفيذ حسب التصميم. جسر السويس، القاهرة.'; $img ??= '/assets/img/share.jpg'; ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?><?= $home ? ' | غرف نوم وسفرة وركن في جسر السويس' : ' | اللؤلؤة للأثاث' ?></title>
<meta name="description" content="<?= e($desc) ?>"><meta name="theme-color" content="#2a180e">
<link rel="canonical" href="<?= e(url(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/')) ?>">
<meta property="og:type" content="website"><meta property="og:site_name" content="اللؤلؤة للأثاث"><meta property="og:title" content="<?= e($title) ?>"><meta property="og:description" content="<?= e($desc) ?>"><meta property="og:url" content="<?= e(url(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/')) ?>"><meta property="og:image" content="<?= e(url($img)) ?>">
<link rel="icon" href="/assets/img/icon.png">
<link rel="preload" href="/assets/fonts/cairo-arabic-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('/assets/site.css') ?>">
</head>
<body<?= $home ? ' class="home"' : '' ?>>
<a class="skip" href="#main">روح للمحتوى</a>
<header class="top<?= $home ? ' over' : '' ?>">
  <a class="logo" href="/" aria-label="اللؤلؤة للأثاث، الرئيسية"><img src="/assets/img/logo.webp" alt="" width="56" height="56"></a>
  <button id="burger" aria-expanded="false" aria-controls="menu" aria-label="القائمة"><i></i><i></i></button>
  <nav id="menu"><?php foreach (categories() as $c): ?><a href="/c/<?= e($c['slug']) ?>"><?= e($c['name']) ?></a><?php endforeach ?><a href="/custom">نفّذ تصميمك</a><a href="/#visit">المعرض</a></nav>
</header>
<?= $body ?>
<footer>
  <div class="wrap">
    <img src="/assets/img/logo.webp" alt="اللؤلؤة للأثاث" width="110" height="110">
    <p><?= e(setting('address')) ?></p>
    <p><a href="tel:<?= e(setting('phone')) ?>" dir="ltr"><?= e(setting('phone')) ?></a><?php if (preg_match('~^https://~', setting('facebook'))): ?><a href="<?= e(setting('facebook')) ?>" rel="noopener" target="_blank">فيسبوك</a><?php endif ?><a href="/products">كل المنتجات</a></p>
  </div>
</footer>
<?php if (empty($p)): ?><a class="wa-float" href="<?= e(wa('أهلاً، عايز أسأل عن الأثاث عندكم.')) ?>" target="_blank" rel="noopener" aria-label="كلّمنا واتساب"><?php require __DIR__ . '/_wa.php' ?></a><?php endif ?>
<script src="<?= asset('/assets/site.js') ?>" defer></script>
</body>
</html>
