<main id="main" class="page"><div class="wrap narrow">
<h1>نفّذ تصميمك</h1><p>اكتب اللي محتاجه، ونفتحلك واتساب برسالة جاهزة. بعدها ابعت صورة التصميم في نفس المحادثة.</p>
<form id="custom" data-wa="<?= e(wa_number()) ?>">
  <label>عايز إيه؟<select name="kind"><?php foreach (['غرفة نوم', 'سفرة', 'ركنة', 'غرفة أطفال أو شباب', 'حاجة تانية'] as $k): ?><option><?= $k ?></option><?php endforeach ?></select></label>
  <label>المقاسات<input name="size" maxlength="120" placeholder="مثلًا: الحيطة 3.5 م، والعمق 2 م"></label>
  <label>ملاحظات<textarea name="note" rows="4" maxlength="500" placeholder="اللون، الخامة، أو أي تفاصيل"></textarea></label>
  <button class="btn wa"><?php require __DIR__ . '/_wa.php' ?>كمّل على واتساب</button><a id="custom-link" target="_blank" rel="noopener" hidden></a>
</form></div></main>
