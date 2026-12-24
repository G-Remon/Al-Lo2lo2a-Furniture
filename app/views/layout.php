<?php $home ??= false; $tour ??= false; $desc ??= t('اللؤلؤة للأثاث في جسر السويس: غرف نوم وسفرة وركن وأنتريهات ومراتب يانسن. 40 سنة خبرة، وتنفيذ حسب التصميم.', 'Alloloa Furniture in Gesr El Suez, Cairo: bedrooms, dining, corner sofas, living rooms and Janssen mattresses. 40 years of experience, made to order.'); $img ??= '/assets/img/share.jpg'; $cats_ = categories(); $off_ = offer();
$here = '/' . trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/', '/'); $canon = url($here); $bare = en() ? (substr($here, 3) ?: '/') : $here; $other = en() ? $bare : '/en' . ($bare === '/' ? '' : $bare); $isP = !empty($p); $tel = '+' . wa_number(); ?>
<!DOCTYPE html>
<html lang="<?= t('ar', 'en') ?>" dir="<?= t('rtl', 'ltr') ?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $home ? t('اللؤلؤة للأثاث | غرف نوم وسفرة وركن في جسر السويس، القاهرة', 'Alloloa Furniture | Bedrooms, dining and sofas in Cairo') : e($title) . t(' | اللؤلؤة للأثاث', ' | Alloloa Furniture') ?></title>
<meta name="description" content="<?= e(mb_substr($desc, 0, 158)) ?>"><meta name="theme-color" content="#23140b">
<?php if (!launched() || !empty($_GET['q']) || http_response_code() === 404): ?><meta name="robots" content="noindex"><?php else: ?><meta name="robots" content="max-image-preview:large"><?php endif ?>
<link rel="canonical" href="<?= e($canon) ?>"><link rel="alternate" hreflang="ar" href="<?= e(url($bare)) ?>"><link rel="alternate" hreflang="en" href="<?= e(url('/en' . ($bare === '/' ? '' : $bare))) ?>"><link rel="alternate" hreflang="x-default" href="<?= e(url($bare)) ?>">
<meta property="og:type" content="<?= $isP ? 'product' : 'website' ?>"><meta property="og:locale" content="<?= t('ar_EG', 'en_US') ?>"><meta property="og:site_name" content="<?= t('اللؤلؤة للأثاث', 'Alloloa Furniture') ?>"><meta property="og:title" content="<?= e($title) ?>"><meta property="og:description" content="<?= e(mb_substr($desc, 0, 158)) ?>"><meta property="og:url" content="<?= e($canon) ?>"><meta property="og:image" content="<?= e(url($img)) ?>"><meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="/assets/img/icon.png"><link rel="apple-touch-icon" href="/assets/img/touch.png">
<link rel="preload" href="/assets/fonts/cairo-arabic-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<?php if ($tour): ?><link rel="preload" as="image" href="/assets/img/poster-m.webp" media="(max-width:899px)" fetchpriority="high"><link rel="preload" as="image" href="/assets/img/poster-d.webp" media="(min-width:900px)" fetchpriority="high"><?php endif ?>
<link rel="stylesheet" href="<?= asset('/assets/site.css') ?>">
<?= ld(['@type' => 'FurnitureStore', '@id' => url('/#store'), 'name' => 'اللؤلؤة للأثاث', 'alternateName' => ['معرض اللؤلؤة للأثاث', 'Al Lo2lo2a Furniture', 'Alloloa Furniture'], 'url' => url('/'), 'logo' => url('/assets/img/logo-512.png'), 'image' => url('/assets/img/share.jpg'), 'telephone' => $tel, 'currenciesAccepted' => 'EGP', 'address' => ['@type' => 'PostalAddress', 'streetAddress' => ts('address'), 'addressLocality' => 'القاهرة', 'addressCountry' => 'EG'], 'areaServed' => 'القاهرة الكبرى'] + (setting('facebook') ? ['sameAs' => [setting('facebook')]] : [])) ?>
</head>
<body<?= $home ? ' class="home"' : ($tour ? ' class="tourpage"' : '') ?><?= $isP ? ' data-pid="' . (int)$p['id'] . '"' : '' ?>>
<a class="skip" href="#main"><?= t('روح للمحتوى', 'Skip to content') ?></a>
<header class="top<?= $tour ? ' over' : '' ?>">
  <div class="bar">
    <button class="ic" id="burger" aria-expanded="false" aria-controls="menu" aria-label="<?= t('القائمة', 'Menu') ?>"><i></i><i></i></button>
    <nav class="side" aria-label="<?= t('القائمة الرئيسية', 'Main menu') ?>"><button id="cats" aria-expanded="false" aria-controls="mega"><?= t('الأقسام', 'Categories') ?><svg viewBox="0 0 12 8" width="12" aria-hidden="true"><path d="m1 1 5 5 5-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button><a href="<?= u('/products') ?>"><?= t('كل المنتجات', 'All products') ?></a><a href="<?= u('/offers') ?>"><?= t('العروض', 'Offers') ?></a></nav>
    <a class="logo" href="<?= u('/') ?>" aria-label="<?= t('اللؤلؤة للأثاث، الرئيسية', 'Alloloa Furniture, home') ?>"><img src="/assets/img/logo.webp" alt="" width="240" height="240"></a>
    <nav class="side end" aria-label="<?= t('روابط', 'Links') ?>"><a href="<?= u('/custom') ?>"><?= t('نفّذ تصميمك', 'Your design') ?></a><a href="<?= u('/#visit') ?>"><?= t('المعرض', 'Showroom') ?></a></nav>
    <a class="lang" href="<?= e($other) ?>" hreflang="<?= t('en', 'ar') ?>" lang="<?= t('en', 'ar') ?>"><?= t('EN', 'عربي') ?></a>
    <button class="ic" id="find" aria-label="<?= t('بحث', 'Search') ?>"><svg viewBox="0 0 24 24" width="24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5"/></svg></button>
    <a class="btn wa slim" data-hit="wa" href="<?= e(wa(t('أهلاً، عايز أسأل عن الأثاث عندكم.', 'Hello, I would like to ask about your furniture.'))) ?>" target="_blank" rel="noopener"><?php require __DIR__ . '/_wa.php' ?><?= t('كلّمنا', 'Chat') ?></a>
  </div>
  <div id="mega" hidden><?php foreach ($cats_ as $c): ?><a href="<?= u('/c/' . e($c['slug'])) ?>"><?php if ($c['image']): ?><img src="<?= e(tile($c['image'])) ?>" alt="" loading="lazy" width="220" height="260"><?php endif ?><b><?= e(tr($c, 'name')) ?></b></a><?php endforeach ?></div>
</header>
<div id="menu" aria-label="<?= t('القائمة', 'Menu') ?>"><nav><?php foreach ($cats_ as $c): ?><a href="<?= u('/c/' . e($c['slug'])) ?>"><?php if ($c['image']): ?><img src="<?= e(tile($c['image'])) ?>" alt="" loading="lazy" width="58" height="58"><?php endif ?><b><?= e(tr($c, 'name')) ?></b></a><?php endforeach ?></nav>
  <p><a href="<?= u('/offers') ?>"><?= t('العروض', 'Offers') ?></a><a href="<?= u('/products') ?>"><?= t('كل المنتجات', 'All products') ?></a><a href="<?= u('/custom') ?>"><?= t('نفّذ تصميمك', 'Your design') ?></a><a href="<?= u('/#visit') ?>"><?= t('المعرض', 'Showroom') ?></a></p><p class="acts"><a class="btn wa" data-hit="wa" href="<?= e(wa(t('أهلاً، عايز أسأل عن الأثاث عندكم.', 'Hello, I would like to ask about your furniture.'))) ?>" target="_blank" rel="noopener"><?php require __DIR__ . '/_wa.php' ?><?= t('واتساب', 'WhatsApp') ?></a><a class="ghost" data-hit="call" href="tel:<?= e(setting('phone')) ?>"><?= t('اتصل', 'Call') ?></a></p></div>
<dialog id="search" aria-label="<?= t('بحث', 'Search') ?>"><form action="<?= u('/products') ?>" role="search"><input type="search" name="q" placeholder="<?= t('بتدوّر على إيه؟ ركنة، سفرة، أو كود المنتج', 'Search sofas, dining, or a product code') ?>" autocomplete="off" aria-label="<?= t('بحث', 'Search') ?>"><button type="button" class="ghost" value="close"><?= t('اقفل', 'Close') ?></button></form><div class="res" aria-live="polite"></div></dialog>
<?php if (!$home && !$tour && $off_ && !$isP): ?><a class="strip" href="<?= u('/offers') ?>"><?= e($off_['title']) . t(' بـ ', ' for ') . egp($off_['price']) ?><?php if (!en()): ?> بدل <?= money($off_['old']) ?><?php endif ?></a><?php endif ?>
<?= $body ?>
<footer>
  <div class="wrap foot">
    <div class="who"><img src="/assets/img/logo.webp" alt="<?= t('اللؤلؤة للأثاث', 'Alloloa Furniture') ?>" width="240" height="240" loading="lazy"><p><?= t('40 سنة بنفرش بيوت المصريين. تعالى شوف الخشب والقماش بإيدك.', '40 years furnishing Egyptian homes. Come and feel the wood and fabric yourself.') ?></p></div>
    <nav aria-label="<?= t('الأقسام', 'Categories') ?>"><h2><?= t('الأقسام', 'Categories') ?></h2><?php foreach ($cats_ as $c): ?><a href="<?= u('/c/' . e($c['slug'])) ?>"><?= e(tr($c, 'name')) ?></a><?php endforeach ?></nav>
    <nav aria-label="<?= t('خدمة العملاء', 'Customer help') ?>"><h2><?= t('يساعدك', 'Help') ?></h2><a href="<?= u('/products') ?>"><?= t('كل المنتجات', 'All products') ?></a><a href="<?= u('/offers') ?>"><?= t('العروض', 'Offers') ?></a><a href="<?= u('/custom') ?>"><?= t('نفّذ تصميمك', 'Your design') ?></a><a href="<?= u('/#faq') ?>"><?= t('أسئلة بتتكرر', 'Common questions') ?></a><?php if (setting('facebook')): ?><a href="<?= e(setting('facebook')) ?>" target="_blank" rel="noopener"><?= t('صفحتنا على فيسبوك', 'Our Facebook page') ?></a><?php endif ?></nav>
    <div class="come"><h2><?= t('المعرض', 'Showroom') ?></h2><p><?= e(ts('address')) ?></p><?php if (ts('hours')): ?><p><?= e(ts('hours')) ?></p><?php endif ?><a class="num" data-hit="call" href="tel:<?= e(setting('phone')) ?>" dir="ltr"><?= e(setting('phone')) ?></a><a class="btn wa" data-hit="wa" href="<?= e(wa(t('أهلاً، عايز أسأل عن الأثاث عندكم.', 'Hello, I would like to ask about your furniture.'))) ?>" target="_blank" rel="noopener"><?php require __DIR__ . '/_wa.php' ?><?= t('ابعتلنا واتساب', 'Message us on WhatsApp') ?></a></div>
  </div>
  <div class="giant" aria-hidden="true"><?= t('اللؤلؤة', 'Alloloa') ?></div>
</footer>
<?php if (!$isP): ?><a class="wa-float" data-hit="wa" href="<?= e(wa(t('أهلاً، عايز أسأل عن الأثاث عندكم.', 'Hello, I would like to ask about your furniture.'))) ?>" target="_blank" rel="noopener" aria-label="<?= t('كلّمنا واتساب', 'Chat on WhatsApp') ?>"><?php require __DIR__ . '/_wa.php' ?></a><?php endif ?>
<?php if (!launched()): ?><p class="soon"><?= t('الموقع لسه بيتجهّز، والأسعار اللي فيه تجريبية', 'This site is still being prepared, and its prices are samples') ?></p><?php endif ?>
<script type="module" src="<?= asset('/assets/site.js') ?>"></script>
</body>
</html>
