# موقع اللؤلؤة للأثاث

موقع المعرض: جولة 3D، أقسام ومنتجات بأكواد، واتساب لكل منتج، وداشبورد عربي. مفيش دفع أونلاين.

PHP 8.1+ وMySQL من غير أي مكتبات خارجية على السيرفر. الـ3D مكتوب بـ Three.js ومبني جاهز في `public/assets/site.js`.

| المكان | فيه إيه |
|---|---|
| `public/` | اللي بيتحط في `public_html` |
| `app/` | الكود والصفحات والداشبورد، بره `public_html` |
| `seed/` | الصور والمنتجات التجريبية لأول تشغيل |
| `src/` | مصدر الـ3D (بعد أي تعديل: `npm i && npm run build`) |

## التشغيل على الجهاز

    SETUP_KEY=any-long-local-key npm run dev

وبعدها `localhost:8000` و`localhost:8000/admin`. محليًا بيستخدم SQLite لوحده.

## الرفع على هوستنجر

1. من hPanel: PHP 8.3، واعمل قاعدة بيانات MySQL.
2. جوه `domains/alloloafurniture.com/`: ارفع `app` و`seed`، وحط محتوى `public` جوه `public_html` (ومعاه ملفات `.htaccess`).
3. انسخ `app/config.example.php` باسم `app/config.php` واملا بيانات القاعدة و`setup_key`.
4. افتح `/admin/setup` واعمل حسابك. الجداول والمنتجات التجريبية بتتعمل لوحدها.

`app/config.php` فيه باسورد القاعدة: ممنوع يترفع على GitHub (متسجّل في `.gitignore`).
