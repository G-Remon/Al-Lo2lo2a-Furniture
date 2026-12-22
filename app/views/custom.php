<main id="main" class="page"><div class="wrap narrow">
<h1><?= t('نفّذ تصميمك', 'Build your own design') ?></h1><p><?= t('اكتب اللي محتاجه، ونفتحلك واتساب برسالة جاهزة. بعدها ابعت صورة التصميم في نفس المحادثة.', 'Tell us what you need and we will open WhatsApp with a ready message. Then send a photo of the design in the same chat.') ?></p>
<form id="custom" data-wa="<?= e(wa_number()) ?>">
  <label><?= t('عايز إيه؟', 'What do you need?') ?><select name="kind"><?php foreach ([['غرفة نوم', 'Bedroom'], ['سفرة', 'Dining set'], ['ركنة', 'Corner sofa'], ['أنتريه', 'Living set'], ['غرفة أطفال أو شباب', 'Kids or youth room'], ['حاجة تانية', 'Something else']] as $k): ?><option><?= t(...$k) ?></option><?php endforeach ?></select></label>
  <label><?= t('المقاسات', 'Measurements') ?><input name="size" maxlength="120" placeholder="<?= t('مثلًا: الحيطة 3.5 م، والعمق 2 م', 'For example: wall 3.5 m, depth 2 m') ?>"></label>
  <label><?= t('ملاحظات', 'Notes') ?><textarea name="note" rows="4" maxlength="500" placeholder="<?= t('اللون، الخامة، أو أي تفاصيل', 'Colour, material or any details') ?>"></textarea></label>
  <button class="btn wa"><?php require __DIR__ . '/_wa.php' ?><?= t('كمّل على واتساب', 'Continue on WhatsApp') ?></button><a id="custom-link" target="_blank" rel="noopener" hidden></a>
</form></div></main>
