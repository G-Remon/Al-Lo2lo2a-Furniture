// المسح بيحتاج ضغطتين
document.addEventListener('click', e => { const b = e.target.closest('[data-sure]'); if (b && !b.dataset.ok) { e.preventDefault(); b.dataset.ok = 1; b.textContent = b.dataset.sure; } });
const q = document.getElementById('q'); q && q.addEventListener('input', () => document.querySelectorAll('.items li').forEach(l => l.hidden = !l.textContent.toLowerCase().includes(q.value.trim().toLowerCase())));
// تصغير الصور على الموبايل قبل الرفع عشان الرفع يبقى سريع
const f = document.getElementById('photos');
f && f.addEventListener('change', async () => {
  const box = document.getElementById('prev'), btn = document.querySelector('.save .btn'), dt = new DataTransfer(); box.textContent = ''; btn.disabled = true;
  for (const x of f.files) {
    let out = x;
    try { const b = await createImageBitmap(x, { imageOrientation: 'from-image' }), k = Math.min(1, 1800 / Math.max(b.width, b.height)), c = document.createElement('canvas'); c.width = b.width * k; c.height = b.height * k; const g = c.getContext('2d'); g.fillStyle = '#fbf7f0'; g.fillRect(0, 0, c.width, c.height); g.drawImage(b, 0, 0, c.width, c.height); out = new File([await new Promise(r => c.toBlob(r, 'image/jpeg', .88))], 'p.jpg', { type: 'image/jpeg' }); } catch {}
    dt.items.add(out); const i = new Image(); i.src = URL.createObjectURL(out); box.append(i);
  }
  f.files = dt.files; btn.disabled = false;
});
