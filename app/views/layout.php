<?php $home ??= false; $desc ??= 'اللؤلؤة للأثاث في جسر السويس: غرف نوم وسفرة وركن وأنتريهات ومراتب يانسن. 40 سنة خبرة، وتنفيذ حسب التصميم.'; $img ??= '/assets/img/share.jpg'; $cats_ = categories(); $off_ = offer();
$canon = url(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/'); $isP = !empty($p); $tel = '+' . wa_number(); ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $home ? 'اللؤلؤة للأثاث | غرف نوم وسفرة وركن في جسر السويس، القاهرة' : e($title) . ' | اللؤلؤة للأثاث' ?></title>
<meta name="description" content="<?= e(mb_substr($desc, 0, 158)) ?>"><meta name="theme-color" content="#23140b">
<?php if (!launched() || !empty($_GET['q']) || http_response_code() === 404): ?><meta name="robots" content="noindex"><?php else: ?><meta name="robots" content="max-image-preview:large"><?php endif ?>
<link rel="canonical" href="<?= e($canon) ?>">
<meta property="og:type" content="<?= $isP ? 'product' : 'website' ?>"><meta property="og:locale" content="ar_EG"><meta property="og:site_name" content="اللؤلؤة للأثاث"><meta property="og:title" content="<?= e($title) ?>"><meta property="og:description" content="<?= e(mb_substr($desc, 0, 158)) ?>"><meta property="og:url" content="<?= e($canon) ?>"><meta property="og:image" content="<?= e(url($img)) ?>"><meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="/assets/img/icon.png"><link rel="apple-touch-icon" href="/assets/img/touch.png">
<link rel="preload" href="/assets/fonts/cairo-arabic-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<?php if ($home): ?><link rel="preload" as="image" href="/assets/img/poster-m.webp" media="(max-width:899px)" fetchpriority="high"><link rel="preload" as="image" href="/assets/img/poster-d.webp" media="(min-width:900px)" fetchpriority="high"><?php endif ?>
<link rel="stylesheet" href="<?= asset('/assets/site.css') ?>">
<?= ld(['@type' => 'FurnitureStore', '@id' => url('/#store'), 'name' => 'اللؤلؤة للأثاث', 'alternateName' => ['معرض اللؤلؤة للأثاث', 'Al Lo2lo2a Furniture', 'Alloloa Furniture'], 'url' => url('/'), 'logo' => url('/assets/img/logo-512.png'), 'image' => url('/assets/img/share.jpg'), 'telephone' => $tel, 'currenciesAccepted' => 'EGP', 'address' => ['@type' => 'PostalAddress', 'streetAddress' => setting('address'), 'addressLocality' => 'القاهرة', 'addressCountry' => 'EG'], 'areaServed' => 'القاهرة الكبرى'] + (setting('facebook') ? ['sameAs' => [setting('facebook')]] : [])) ?>
</head>
<body<?= $home ? ' class="home"' : '' ?><?= $isP ? ' data-pid="' . (int)$p['id'] . '"' : '' ?>>
<a class="skip" href="#main">روح للمحتوى</a>
<header class="top<?= $home ? ' over' : '' ?>">
  <div class="bar">
    <button class="ic" id="burger" aria-expanded="false" aria-controls="menu" aria-label="القائمة"><i></i><i></i></button>
    <nav class="side" aria-label="القائمة الرئيسية"><button id="cats" aria-expanded="false" aria-controls="mega">الأقسام<svg viewBox="0 0 12 8" width="12" aria-hidden="true"><path d="m1 1 5 5 5-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button><a href="/products">كل المنتجات</a><?php if ($off_): ?><a href="/#offer">عرض <?= money($off_['price']) ?></a><?php endif ?></nav>
    <a class="logo" href="/" aria-label="اللؤلؤة للأثاث، الرئيسية"><img src="/assets/img/logo.webp" alt="" width="240" height="240"></a>
    <nav class="side end" aria-label="روابط"><a href="/custom">نفّذ تصميمك</a><a href="/#visit">المعرض</a></nav>
    <button class="ic" id="find" aria-label="بحث"><svg viewBox="0 0 24 24" width="24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5"/></svg></button>
    <a class="btn wa slim" data-hit="wa" href="<?= e(wa('أهلاً، عايز أسأل عن الأثاث عندكم.')) ?>" target="_blank" rel="noopener"><?php require __DIR__ . '/_wa.php' ?>كلّمنا</a>
  </div>
  <div id="mega" hidden><?php foreach ($cats_ as $c): ?><a href="/c/<?= e($c['slug']) ?>"><?php if ($c['image']): ?><img src="<?= e(webp($c['image'])) ?>" alt="" loading="lazy" width="220" height="260"><?php endif ?><b><?= e($c['name']) ?></b></a><?php endforeach ?></div>
</header>
<div id="menu" aria-label="القائمة"><nav><?php foreach ($cats_ as $c): ?><a href="/c/<?= e($c['slug']) ?>"><?php if ($c['image']): ?><img src="<?= e(webp($c['image'])) ?>" alt="" loading="lazy" width="58" height="58"><?php endif ?><b><?= e($c['name']) ?></b></a><?php endforeach ?></nav>
  <p><a href="/products">كل المنتجات</a><a href="/custom">نفّذ تصميمك</a><a href="/#visit">المعرض</a></p><p class="acts"><a class="btn wa" data-hit="wa" href="<?= e(wa('أهلاً، عايز أسأل عن الأثاث عندكم.')) ?>" target="_blank" rel="noopener"><?php require __DIR__ . '/_wa.php' ?>واتساب</a><a class="ghost" data-hit="call" href="tel:<?= e(setting('phone')) ?>">اتصل</a></p></div>
<dialog id="search" aria-label="بحث"><form action="/products" role="search"><input type="search" name="q" placeholder="بتدوّر على إيه؟ ركنة، سفرة، أو كود المنتج" autocomplete="off" aria-label="بحث"><button type="button" class="ghost" value="close">اقفل</button></form><div class="res" aria-live="polite"></div></dialog>
<?php if (!$home && $off_ && !$isP): ?><a class="strip" href="/#offer"><?= e($off_['title']) ?> بـ <?= money($off_['price']) ?> ج بدل <?= money($off_['old']) ?></a><?php endif ?>
<?= $body ?>
<footer>
  <div class="wrap foot">
    <div class="who"><img src="/assets/img/logo.webp" alt="اللؤلؤة للأثاث" width="240" height="240" loading="lazy"><p>40 سنة بنفرش بيوت المصريين. تعالى شوف الخشب والقماش بإيدك.</p></div>
    <nav aria-label="الأقسام"><h2>الأقسام</h2><?php foreach ($cats_ as $c): ?><a href="/c/<?= e($c['slug']) ?>"><?= e($c['name']) ?></a><?php endforeach ?></nav>
    <nav aria-label="خدمة العملاء"><h2>يساعدك</h2><a href="/products">كل المنتجات</a><?php if ($off_): ?><a href="/#offer"><?= e($off_['title']) ?></a><?php endif ?><a href="/custom">نفّذ تصميمك</a><a href="/#faq">أسئلة بتتكرر</a><?php if (setting('facebook')): ?><a href="<?= e(setting('facebook')) ?>" target="_blank" rel="noopener">صفحتنا على فيسبوك</a><?php endif ?></nav>
    <div class="come"><h2>المعرض</h2><p><?= e(setting('address')) ?></p><?php if (setting('hours')): ?><p><?= e(setting('hours')) ?></p><?php endif ?><a class="num" data-hit="call" href="tel:<?= e(setting('phone')) ?>" dir="ltr"><?= e(setting('phone')) ?></a><a class="btn wa" data-hit="wa" href="<?= e(wa('أهلاً، عايز أسأل عن الأثاث عندكم.')) ?>" target="_blank" rel="noopener"><?php require __DIR__ . '/_wa.php' ?>ابعتلنا واتساب</a></div>
  </div>
  <div class="giant" aria-hidden="true">اللؤلؤة</div>
</footer>
<?php if (!$isP): ?><a class="wa-float" data-hit="wa" href="<?= e(wa('أهلاً، عايز أسأل عن الأثاث عندكم.')) ?>" target="_blank" rel="noopener" aria-label="كلّمنا واتساب"><?php require __DIR__ . '/_wa.php' ?></a><?php endif ?>
<?php if (!launched()): ?><p class="soon">الموقع لسه بيتجهّز، والأسعار اللي فيه تجريبية</p><?php endif ?>
<script type="module" src="<?= asset('/assets/site.js') ?>"></script>
</body>
</html>
