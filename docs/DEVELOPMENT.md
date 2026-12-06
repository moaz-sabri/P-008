# التطوير — Scan AR

## الأوامر
```bash
npm install
npm run dev        # بناء + مراقبة + http://127.0.0.1:8008
npm run check && npm test && npm run build
```

## أين أضيف
| الشيء | المكان |
|---|---|
| نص واجهة | `src/i18n/*.json` ثم `t("key")` |
| رقم واتساب / صورة الهدف | `src/js/domain/experience.js` |
| أنماط | `src/sass/app.scss` بعد `@import "foundation/index"` |
