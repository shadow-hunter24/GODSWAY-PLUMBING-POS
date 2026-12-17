# PWA Implementation Report — God's Way Stock Manager (mobile estimate app)

Review status: `.agents/tasks/pwa/review.json` did not exist at the start of this run, so the task was implemented fresh (no findings to fix).

## What changed

### 1. Icons (generated, generator script deleted)
- Created repo-root `generate_icons.php`: reads `assets/logo.jpeg` via `imagecreatefromjpeg()`, draws a square PNG with brand-red `#c0392b` background, logo centred with 12% padding (aspect preserved), and writes 192/512/180 PNGs.
- First run failed: XAMPP CLI PHP had GD compiled but the `gd` extension not enabled (`imagecreatefromjpeg` undefined). Fixed by loading it for the run only: `php.exe -d extension_dir="C:\xampp\php\ext" -d extension=gd generate_icons.php`. `php.ini` was not modified.
- Ran the script, then deleted `generate_icons.php`.
- Outputs: `assets/icon-192.png`, `assets/icon-512.png`, `assets/apple-touch-icon.png`.

### 2. mobile/manifest.json (replaced)
- `name`: "God's Way Stock Manager" (static fallback; header stays dynamic via JS), `short_name`: "GW Stock".
- `start_url`: `estimate.html`, `scope`: `"."` — fully relative, so the manifest works over any domain/IP including the Tailscale HTTPS URL. The old absolute/IP-based `/mobile/...` URLs were removed.
- `display`: "standalone", `orientation`: "portrait", `background_color`: `#1a1a2e`, `theme_color`: `#c0392b`, plus description/lang/categories kept.
- Icons: `../assets/icon-192.png` (192x192, any), `../assets/icon-512.png` (512x512, any) and again (512x512, maskable), `../assets/apple-touch-icon.png` (180x180, any) — all `image/png`.
- Shortcuts: Estimate → `estimate.html#estimate` and Sale → `estimate.html#sale`, both using `../assets/icon-192.png`.

### 3. mobile/sw.js (replaced)
- Cache name incremented to `gw-stock-v2` (busts the old v1 cache).
- `APP_SHELL` cached on install: `estimate.html`, `manifest.json`, `../assets/css/bootstrap.min.css`, `../assets/css/bootstrap-icons.css`, `../assets/js/bootstrap.bundle.min.js`, `../assets/logo.jpeg`, `../assets/icon-192.png`, `../assets/icon-512.png`, `../assets/apple-touch-icon.png`. Paths are relative to the SW URL (`mobile/`), matching the notes' pattern of resolving correctly over any host.
- Fetch rules: `/api/` paths and any `.php` request are never cached (plain network, no respondWith). `/assets/` paths are cache-first with network fallback and an offline cache fallback. `estimate.html` is network-first (fresh page) with cache fallback when offline.
- `skipWaiting()` on install and `clients.claim()` plus old-cache cleanup on activate.

### 4. mobile/estimate.html head (verified + one update)
- Verified present and correct: `manifest` link, `theme-color #c0392b`, `mobile-web-app-capable`, `apple-mobile-web-app-capable`, `apple-mobile-web-app-status-bar-style black-translucent`, `apple-mobile-web-app-title GW Stock`.
- Updated the apple-touch-icon link from `../assets/logo.jpeg` to the new `../assets/apple-touch-icon.png`.
- Existing `navigator.serviceWorker.register('/mobile/sw.js')` registration was left untouched — it resolves correctly under the served root (`/mobile/...`).

### 5. Docs — Tailscale serve note
- README.md: new subsection "PWA Install (HTTPS) — `tailscale serve`" in the mobile section explaining that Chrome on Android requires HTTPS, the one-time `tailscale serve --bg 8000` command, the resulting `https://shadow-hunter-1809.tailcde656.ts.net → http://127.0.0.1:8000` mapping with a trusted Let's Encrypt cert, and the install URL `https://shadow-hunter-1809.tailcde656.ts.net/mobile/estimate.html`.
- SETUP_GUIDE.md: same note added at the end of Section 8 (Add Mobile App to Home Screen), and the Quick Reference Card now lists the HTTPS install URL alongside the HTTP IP URL.

## Commands run and results (running notes — work left uncommitted per instructions)

1. `Get-ChildItem assets` + `Test-Path C:\xampp\php\php.exe` — logo.jpeg present (66,163 bytes), PHP present.
2. `C:\xampp\php\php.exe generate_icons.php` — FATAL: `imagecreatefromjpeg` undefined (GD not enabled for CLI).
3. `C:\xampp\php\php.exe -m` / `--ini` / `Test-Path C:\xampp\php\ext\php_gd.dll` — php.ini at `C:\xampp\php\php.ini`, `php_gd.dll` exists but GD not in the module list.
4. `C:\xampp\php\php.exe -d extension_dir="C:\xampp\php\ext" -d extension=gd generate_icons.php` — success: wrote icon-192 (192×192), icon-512 (512×512), apple-touch-icon (180×180). `generate_icons.php` deleted afterwards (`Test-Path` later returned False).

## Verification results

- Icon files exist and are >1KB: `assets/icon-192.png` 17,792 bytes; `assets/icon-512.png` 80,627 bytes; `assets/apple-touch-icon.png` 16,007 bytes. PASS
- `mobile/manifest.json` valid JSON (`php -r json_decode` + `json_last_error`): "JSON OK". PASS
- `node --check mobile/sw.js`: exit code 0. PASS
- Grep `gw-stock-v2` in sw.js: line 6 `const CACHE_NAME = 'gw-stock-v2';`. PASS
- Grep never-cache rule in sw.js: line 53 `if (url.pathname.includes('/api/') || url.pathname.endsWith('.php')) { return; }`. PASS
- Grep head tags in estimate.html: lines 7–13 contain the manifest link, both theme/meta capable tags, status-bar style, title, and `<link rel="apple-touch-icon" href="../assets/apple-touch-icon.png">`. PASS
- Grep `tailscale serve` in README.md: lines 103 (section heading) and 107 (`tailscale serve --bg 8000`). PASS
- Grep `tailscale serve` in SETUP_GUIDE.md: lines 180 (Section 8 note) and 260 (Quick Reference Card). PASS

No PHP API files, `index.html`, or `desktop/main.js` were modified. All changes are uncommitted in the working tree.
