# Changelog

## [Unreleased]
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
- Demo image moved to `public/demo/` (a `public/targets/` folder shadowed the `/targets` route).

## [0.1.0] — 2026-12-06
### Added
- Project created from Foundation Standard v2.
- Phase 1: camera image tracking (MindAR), drawn overlay, WhatsApp order button, camera states.
- Full-screen camera view: loading ring, aiming frame, translucent order button; the camera resumes after returning from WhatsApp.
- 3D burger drawn in code: layers drop in on recognition, a tap takes it apart. The camera opens on launch.
