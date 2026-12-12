<!-- Managed by Foundation — identical in every full-stack project. -->
# النشر — Scan AR

## Docker (التطوير)
```bash
cp .env.example .env
docker compose up -d                   # http://127.0.0.1:8008
docker compose --profile tools up -d   # + phpMyAdmin http://127.0.0.1:9008
docker compose logs -f app-008
docker compose exec app-008 composer test
docker compose down        # docker compose down -v يحذف القاعدة
```
الخدمات: `app-008` (PHP-FPM، يشغّل `composer install` ويبني قاعدة فارغة من `database/schema.sql` عند البدء)، `web-008` (nginx)، `mysql-008`، `node-008` (يبني الأصول مرة ثم يتوقف؛ للمراقبة: `docker compose run --rm node-008 node scripts/serve.mjs --no-server`)، و`phpmyadmin-008` عند الطلب فقط (`--profile tools`).

## استضافة PHP (الإنتاج)
```bash
composer install --no-dev -o     # أو داخل حاوية app-008
npm ci && npm run package        # ← release/scan-ar-<الوقت>.zip
```
ارفع الزيب وفكّه، ثم اتبع `DEPLOY.txt` الموجود داخله (فيه أيضاً `deploy/nginx.conf`).

**HTTPS** إلزامي للكوكيز الآمنة والتثبيت والعمل دون إنترنت.
