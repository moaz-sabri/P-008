# P-008 — Scan AR

## ما هو
Web AR مفتوح المصدر: الكاميرا تتعرّف على صورة هدف (كرت منيو، بروشور، شعار) فيظهر فوقها محتوى وزر تفاعل.
وهو أيضاً مشروع اختبار لقالب Foundation: أي نقص عام يُصلَح في القالب أولاً ثم `sync`.

## النوع
`frontend` — راجع `foundation.json`. (`full-stack` في المرحلة 3.)

## المجالات (domain)
| المجال | الملفات | ملاحظات |
|---|---|---|
| تتبع الصورة | `public/vendor/mindar.js` | ملف مجمّع جاهز (انظر أدناه) |
| هدف تجريبي | `public/targets/target.png` | صورة عشوائية غنية بالتفاصيل للفحص |

## البيانات
- المرحلة 1: لا تخزين. المرحلة 2: IndexedDB `p008`.

## خاص بهذا المشروع
- لا `model-viewer` ولا وضع مجسم في الغرفة (مؤجل لمشروع آخر).
- لا تضف `mind-ar` إلى `package.json`: يجرّ تبعيات أصلية (canvas). نستعمل الملف المجمّع.

### ملف MindAR المجمّع
- `mind-ar@1.2.5` (آخر تعديل على npm: 2024-01-16) + `three@0.160.1` (أحدث نسخة 0.18x لا تتجمّع: `sRGBEncoding`).
- يصدّر: `MindARThree`، `Compiler`، `THREE`. الحجم 1.9MB (حوالي 512KB gzip).
- إعادة البناء (خارج المشروع): `npm i mind-ar@1.2.5 three@0.160.1 esbuild --ignore-scripts && npm rebuild esbuild`، ثم نقطة دخول:
  ```js
  import "mind-ar/dist/mindar-image.prod.js";
  export { MindARThree } from "mind-ar/dist/mindar-image-three.prod.js";
  export * as THREE from "three";
  export const Compiler = window.MINDAR.IMAGE.Compiler;
  ```
  esbuild: `bundle, format=esm, platform=browser, minify` مع plugin يستبدل `util|fs|buffer|path|crypto` بوحدة فارغة.
- CSP: يلزم في `foundation.json` → `csp`: `worker-src 'self' blob: data:` و`connect-src 'self' blob: data:` و`media-src 'self' blob:` (انطلاقاً من `DEFAULT_CSP` في `tools/lib.mjs`) ثم `sync`.
- قرار المكتبة يُكتب في Foundation: `decisions/0010-*.md`. وعند النشر المفتوح تُذكر رخص MindAR وthree وTensorFlow.js.

### نتيجة الفحص (2026-12-06)
Chromium headless بكاميرا وهمية: تجهيز الهدف داخل المتصفح ← تشغيل ← `onTargetFound` نجح.
بناء المشروع نفسه مع CSP وPermissions-Policy من nginx (بخادم فحص، لا nginx): التعرّف، الإيقاف وإعادة التشغيل، وعدم وجود كاميرا نجحت؛ رفض الإذن بمحاكاة الخطأ.
لم يُجرَّب على موبايل أو كاميرا حقيقية.
