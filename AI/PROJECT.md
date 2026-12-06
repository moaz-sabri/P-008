# P-008 — Scan AR

## ما هو
Web AR مفتوح المصدر: الكاميرا تتعرّف على صورة هدف (كرت منيو، بروشور، شعار) فيظهر فوقها محتوى وزر تفاعل.
وهو أيضاً مشروع اختبار لقالب Foundation: أي نقص عام يُصلَح في القالب أولاً ثم `sync`.

## النوع
`full-stack` (PHP/Slim + MySQL + Twig). المسار: Route → Middleware → Controller → Service → Repository → Model.

## المجالات (domain)
| المجال | الملفات | ملاحظات |
|---|---|---|
| تتبع الصورة | `public/vendor/mindar.js` | ملف مجمّع جاهز (انظر أدناه) |
| هدف تجريبي | `public/demo/target.png` | صورة عشوائية غنية بالتفاصيل للفحص |

## البيانات
- MySQL (SQLite للفحص فقط): `users`, `targets`, `rate_limits` (هجرة `0002`).
- الحساب: **المالك فقط** (`OWNER_EMAIL` في `.env`)، بلا تسجيل. يُنشأ من الطرفية: `php bin/console user:create --email=<OWNER_EMAIL>`؛ أي بريد آخر يُرفض ولا يستطيع الدخول. تغيير كلمة المرور: `user:password`.
- MySQL هو الافتراضي (مجرَّب على MariaDB 10.11 المتوافق؛ لم يُجرَّب على mysql:8.0 نفسه). الاختبارات تعمل على الاثنين: `DB_DRIVER=mysql php tests/php/run.php`.
- الهدف: يُترجم إلى `.mind` في متصفح المالك ثم يُرفع مع الصورة؛ الزوار يحمّلون `.mind` جاهزاً. رابط الزائر `/s/{slug}`.
- الحدّ لكل جهاز لكل رابط (جدول `rate_limits`، نافذة ثابتة): فتح 60/ساعة، طلب 5/ساعة؛ الدخول 5 محاولات/15د لكل بريد+جهاز و30 لكل IP. الجهاز = HMAC(IP|User-Agent) بـ`APP_KEY`. القيم في `app/Config/app.php`.
- خلف نفق/وكيل: `TRUSTED_PROXY=true` ليُقرأ IP الحقيقي (CF-Connecting-IP / X-Real-IP / X-Forwarded-For).
- النشر: `docker compose exec app-008 php bin/console build` ← `release/scan-ar-<الوقت>.zip` (بلا حزم التطوير ولا `.env` ولا رفعات؛ يحتوي `DEPLOY.txt` و`deploy/nginx.conf`). يلزم وجود `public/assets` مبنياً (حاوية node-008 أو `npm run build`). `npm run package` يعطي النتيجة نفسها بدون PHP.
- المجسم: `burger` أو `badge` (مرسومان بالكود) أو `file` = `.glb` يرفعه المالك (≤ 8MB، glTF 2 ثنائي، بدون ضغط Draco/meshopt). يُوسَّط ويُصغَّر تلقائياً ويشغّل حركاته إن وُجدت. فشل تحميله يظهر في console ويبقى الحلقة والنص.
- النص فوق الصورة اختياري (فارغ = بلا نص)، وزر الطلب اختياري (`order_enabled`؛ مُطفأ = لا رابط ولا مسار `/order`، الرقم لا يلزم).
- الإحصائيات: جدول `target_stats` (فتح الرابط `scans` وضغط الطلب `orders` لكل يوم)، تظهر في لوحة المالك مع آخر 7 أيام. الزيارة المرفوضة بحدّ الجهاز لا تُحسب. فشل العدّ يُسجَّل ولا يكسر الزيارة.
- الحدود: صورة ≤5MB، `.mind` ≤3MB (الصورة تُصغَّر إلى 1024px قبل الترجمة)، مجسم ≤8MB؛ مجموعها دون `post_max_size` (18M).
- زر الطلب يمر عبر `/s/{slug}/order` ← 302 إلى wa.me (الرقم لا يظهر في HTML).
- لا تضع ملفات ثابتة في `public/` باسم مسار تطبيق (`/targets` مثلاً): يتعارض مع الراوت.

## خاص بهذا المشروع
- لا `model-viewer` ولا وضع مجسم في الغرفة (مؤجل لمشروع آخر).
- لا تضف `mind-ar` إلى `package.json`: يجرّ تبعيات أصلية (canvas). نستعمل الملف المجمّع.

### ملف MindAR المجمّع
- `mind-ar@1.2.5` (آخر تعديل على npm: 2024-01-16) + `three@0.160.1` (أحدث نسخة 0.18x لا تتجمّع: `sRGBEncoding`).
- يصدّر: `MindARThree`، `Compiler`، `THREE`، `GLTFLoader` (لمجسمات `.glb` التي يرفعها المالك). الحجم 2.0MB (حوالي 530KB gzip).
- إعادة البناء (خارج المشروع): `npm i mind-ar@1.2.5 three@0.160.1 esbuild --ignore-scripts && npm rebuild esbuild`، ثم نقطة دخول:
  ```js
  import "mind-ar/dist/mindar-image.prod.js";
  export { MindARThree } from "mind-ar/dist/mindar-image-three.prod.js";
  export * as THREE from "three";
  export { GLTFLoader } from "three/examples/jsm/loaders/GLTFLoader.js";
  export const Compiler = window.MINDAR.IMAGE.Compiler;
  ```
  esbuild: `bundle, format=esm, platform=browser, minify` مع plugin يستبدل `util|fs|buffer|path|crypto` بوحدة فارغة.
- CSP: يلزم في `foundation.json` → `csp`: `worker-src 'self' blob: data:` و`connect-src 'self' blob: data:` و`media-src 'self' blob:` (انطلاقاً من `DEFAULT_CSP` في `tools/lib.mjs`) ثم `sync`.
- قرار المكتبة يُكتب في Foundation: `decisions/0010-*.md`. وعند النشر المفتوح تُذكر رخص MindAR وthree وTensorFlow.js.

### نتيجة الفحص (2026-12-06)
Chromium headless بكاميرا وهمية: تجهيز الهدف داخل المتصفح ← تشغيل ← `onTargetFound` نجح.
بناء المشروع نفسه مع CSP وPermissions-Policy من nginx (بخادم فحص، لا nginx): التعرّف، الإيقاف وإعادة التشغيل، وعدم وجود كاميرا نجحت؛ رفض الإذن بمحاكاة الخطأ.
لم يُجرَّب على موبايل أو كاميرا حقيقية.
