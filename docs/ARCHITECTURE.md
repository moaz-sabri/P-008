# البنية — Scan AR

## الطبقات
`ui → services → repositories`، و`domain` نقي بلا I/O (Foundation Standard).

| الطبقة | الملفات | الدور |
|---|---|---|
| ui | `scan-page.js`, `overlay.js`, `burger.js` | شاشة المسح وحالاتها، والمجسم وحركته فوق الهدف |
| services | `ar-service.js` | إذن الكاميرا ← تجهيز الهدف ← التتبع ← الإيقاف |
| repositories | `target-repository.js` | تحميل `vendor/mindar.js` وصورة الهدف |
| domain | `experience.js`, `animation.js` | بيانات التجربة، رابط واتساب، سبب فشل الكاميرا، دوال الحركة |

## البيانات
البيانات: MySQL (users, targets, rate_limits). الاستضافة: Docker (php-fpm, nginx, mysql). تفاصيل في AI/PROJECT.md.

## الإضافات
لا إضافات: المشروع يستعمل Foundation فقط.
