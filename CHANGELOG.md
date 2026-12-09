# Changelog

## [Unreleased]
### Fixed
- Uploaded models are lit more gently (pale or dark materials were washed out); tested with a gear and a character model.
- The 3D ring and dots around the target are gone (text and model only).
- The form checks the files against the server's real upload limit before sending and says the numbers; verified with a 6.6 MB model.
- Only the chosen button template shows its fields (Bootstrap `d-grid` overrode `hidden`).
- The AR bundle is requested with the build version, so a browser never mixes a new page with an old cached `mindar.js` (`RoomEnvironment is not a constructor`).

### Changed
- Foundation Standard 2.4.0 (بلا الوحدة `tam-sync`: الدخول هنا إلزامي).
- Sign-in only through TAM (`/auth/login` → TAM → `/auth/callback`); local passwords, `OWNER_EMAIL`, `user:create`/`user:password` and login throttling are gone. Target limits follow the TAM plan; deleting a target checks the TAM session live. Migration `0006` (run `php bin/console migrate`).

### Changed (debts)
- Migration `0005` moves the old WhatsApp columns into `action_data` and drops `phone`, `order_text`, `order_enabled` (run `php bin/console migrate`).
- A target's image can be replaced from the edit form (same link; old image and recognition file deleted).
- `php bin/console uploads:clean [--dry-run] [--grace=3600]` removes uploads no target uses.
- QR code of each link on the dashboard (drawn in the browser, downloadable SVG).
### Added (buttons and Explore)
- The button is a template: WhatsApp, call, website, Google review, map, e-mail, contact card (vCard), Instagram — or none; own button text.
- Explore page on `/` for targets the owner makes public; the demo moved to `/demo`.
- Uploaded models: Draco and meshopt compression, and an environment light so metallic materials are no longer black; the model is read in the owner's browser before saving.
### Changed
- `/s/{slug}/order` is now `/s/{slug}/go`.
### Added (stage 2 finish)
- Own 3D model (.glb) per target, or the drawn burger / ring; the text above the image and the WhatsApp order button are optional.
- Per-target statistics (opens and order taps, per day, last 7 days) on the owner's dashboard.
### Fixed
- Uploaded models are lit more gently (pale or dark materials were washed out); tested with a gear and a character model.
- The 3D ring and dots around the target are gone (text and model only).
- The form checks the files against the server's real upload limit before sending and says the numbers; verified with a 6.6 MB model.
- The ring-only model logged a three.js error on every start (`add()` with no object).
- Twig templates are re-checked on every request (`auto_reload`): an update unzipped over an old install no longer serves the old compiled pages.
- The upload form words 413/5xx answers instead of a generic "image could not be prepared"; a failed file deletion is logged.
### Added (deploy)
- `php bin/console build`: deployment zip in `release/` (production vendor only, DEPLOY.txt, nginx.conf).
### Changed
- Owner-only sign-in: `OWNER_EMAIL` is the only account that can be created or sign in.
- Tests run against MySQL too (tables are truncated between tests).
### Added
- Full-stack (PHP/Slim, MySQL, Twig): login-only accounts created from the console, CSRF, login throttling.
- Private targets: image compiled in the owner's browser, stored per account, public link `/s/{slug}`, 3D model choice, WhatsApp order via redirect.
- Per-device per-link limits on scan opens and order taps.
### Fixed
- Uploaded models are lit more gently (pale or dark materials were washed out); tested with a gear and a character model.
- The 3D ring and dots around the target are gone (text and model only).
- The form checks the files against the server's real upload limit before sending and says the numbers; verified with a 6.6 MB model.
- Demo image moved to `public/demo/` (a `public/targets/` folder shadowed the `/targets` route).

## [0.1.0] — 2026-12-06
### Added
- Project created from Foundation Standard v2.
- Phase 1: camera image tracking (MindAR), drawn overlay, WhatsApp order button, camera states.
- Full-screen camera view: loading ring, aiming frame, translucent order button; the camera resumes after returning from WhatsApp.
- 3D burger drawn in code: layers drop in on recognition, a tap takes it apart. The camera opens on launch.
