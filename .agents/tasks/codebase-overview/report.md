# Codebase Overview Report — God's Way Stock Manager

**Repo:** `c:\Users\AHMED MANUEL BOATENG\Downloads\GOD'SWAY  PLUMBING ENT` (single git commit `24fa698`, branch `master`, clean working tree). Read-only investigation; nothing was modified, and the SQLite database was only read.

## Summary

This is a **stock/inventory and point-of-sale system for "God's Way Building & Plumbing Ltd"** (a Ghanaian plumbing business; currency is GH₵). It is a single-page PHP-served web app wrapped in an **Electron desktop shell** for offline Windows use. Architecture in one line: `index.html` (5,114-line SPA, Bootstrap 5 + vanilla JS) → `api/*.php` (9 JSON endpoints, PHP 8 sessions for auth) → **SQLite** via PDO (`src/db.php`), with the schema auto-created/migrated on first connection. The Electron app (`desktop/main.js`) spawns a bundled `php.exe -S 127.0.0.1:8000` serving the repo root and loads `http://127.0.0.1:8000/` in a BrowserWindow, packaging the web app plus a bundled PHP runtime via electron-builder (NSIS + portable targets).

---

## 1. Overall purpose, tech stack, architecture

- **Purpose:** product catalog, stock tracking, receipt/POS creation with cash and change tracking, bulk import, user management with admin/user roles, and sales analytics. Documented in `README.md` and `PROJECT_SUMMARY.md`.
- **Stack:** HTML5/CSS3/Bootstrap 5 (local copies in `assets/css`, `assets/js/bootstrap.bundle.min.js`) frontend; PHP 8.2 backend (9 endpoint scripts, no framework); SQLite 3 (file `data/stocktracker.sqlite`, currently 177 products, 2 users, 0 receipts); Electron 28 + electron-builder 24 for the desktop build; a legacy MySQL config path retained but unused.
- **Architecture:**
  - `index.html` — the entire UI: login screen + dashboard shell in one file, section switching via `data-section` nav links (dashboard, stock, receipts, receipt-history, products, analytics, users, settings).
  - `api/*.php` — one PHP file per resource; each starts a session, requires `src/db.php`, returns JSON.
  - `src/db.php` — PDO factory `get_pdo()` that on first call runs `ensure_sqlite_initialized()` (creates tables, ALTERs missing columns), `seed_admin_if_missing()` (creates admin with password `Admin@123` — note README says `admin123`; see §6), and `ensure_deleted_product_placeholder()` (id=0 `[DELETED PRODUCT]` row used when products are force-deleted).
  - `config.php` — `$DB_CONFIG` with `driver=sqlite`, path overridable by env `STOCKTRACKER_DB_PATH` (this is how Electron points PHP at a writable copy in `%APPDATA%`).
  - `sql/` — legacy MySQL migration scripts (schema.sql etc.), effectively documentation now; the live schema is built by `src/db.php`.
  - `desktop/` — Electron main process, splash screen, bundled PHP runtime, build config, node_modules, dist output.

## 2. Web app composition

- **Frontend files:** there is exactly one page — `index.html` at the repo root (210 KB, 5,114 lines, containing all CSS, HTML for every section, and all JS inline). No other .html/.php pages exist outside `desktop/splash.html` (loading screen only). `assets/` holds only Bootstrap CSS/JS/fonts, `logo.jpeg`, and a WhatsApp image.
- **API calling convention:** a single `apiCall(url, options)` helper (index.html ~line 2060) wraps `fetch` with `Content-Type: application/json`, cache-busting `_t` param for GETs, and error normalization. Auth flows: `login()` POSTs `api/login.php`, `checkAuth()` GETs `api/me.php`, `logout()` POSTs `api/logout.php`. Sections load their data with `apiCall('api/products.php?...')`, `api/stock.php`, `api/receipts.php`, `api/analytics.php?type=...`, `api/users.php`, `api/bulk_import.php`. PHP session cookie carries identity.
- **Role gating in UI:** admin-only sidebar entries carry `admin-only hidden` classes (index.html lines 445–461); the `me.php` role drives what is shown.

## 3. Desktop app

- **`desktop/main.js`:** on `app.whenReady()`, shows a frameless `splash.html` window, then `startPhpServer()`:
  - Resolves `appDir` = repo root in dev, `process.resourcesPath/app` when packaged.
  - Computes DB path: dev uses `data/stocktracker.sqlite` directly; production copies it to `app.getPath('userData')/stocktracker.sqlite` (re-copying whenever the project DB is newer — a surprising policy, see §6), and passes it via env `STOCKTRACKER_DB_PATH`.
  - Picks PHP: dev tries `C:\xampp\php\php.exe` then PATH `php`; production uses `resourcesPath/php/php.exe`.
  - Spawns `php -S 127.0.0.1:8000` with `cwd: appDir`, watches stderr for "Development Server started" to create the main window (with 10 s fallback timer, plus a dead 30 s `checkServerReady` polling function left in place), loads `http://127.0.0.1:8000/?t=<timestamp>`.
  - Extras: power-save blocker, custom menu with refresh shortcuts, crash-restart loop (2 s delay), `webSecurity: false` + `allowRunningInsecureContent: true` in the BrowserWindow.
- **`desktop/package.json`:** name `gods-way-stock-manager`, version 0.1.0, `main: main.js`, private. Scripts: `start`, `test` (runs `test-desktop-app.js`), `precheck` (`pre-build-check.js`), `dist`, `build`, `build-installer`, `build-portable`, `build-all`. electron-builder config: appId `com.godsway.stockmanager`, NSIS + portable x64 Windows targets, icon `company-icon.ico`, `extraResources` bundles `desktop/php` as `php` and a filtered copy of the repo root (api, index.html, src, config.php, sql, assets, data) as `app`.
- Helper scripts: `desktop/pre-build-check.js` (file/PHP/DB checks before building) and `desktop/test-desktop-app.js` (Electron-based smoke test).

## 4. Database schema (read from `data/stocktracker.sqlite` via the bundled PHP, read-only)

Tables (as actually created — note columns appended by ALTER show up after the original set):

- **products** — `id` (PK autoincrement), `sku` (UNIQUE), `name`, `unit_price` REAL, `created_at`. Includes the id=0 `[DELETED PRODUCT]` placeholder row used to keep `receipt_items` referentially sane after force-deletes.
- **stock** — `id`, `product_id` (UNIQUE, FK→products), `quantity`, `updated_at`, `initial_quantity`, `total_received`.
- **receipts** — `id`, `invoice_number` (UNIQUE), `customer_name`, `dealer_name`, `company_name`, `company_location`, `subtotal`, `total`, `created_at`, plus appended `customer_phone`, `customer_address`, `created_by`, `created_by_username`, `cash_received`, `change_amount`. Indexes: `idx_receipts_created_at`, `idx_receipts_created_by`.
- **receipt_items** — `id`, `receipt_id` (FK→receipts, ON DELETE CASCADE), `product_id` (FK→products, RESTRICT), `quantity`, `unit_price`, `total_price`, `product_name` (snapshot of the name, survives product deletion). Index `idx_receipt_items_product_id`.
- **users** — `id`, `username` (UNIQUE), `password_hash`, `role` ('admin'/'user'), `created_at`, appended `status` ('active'/'inactive').
- Row counts: products 177, stock 177, receipts 0, receipt_items 0, users 2.

`sql/schema.sql` and `sql/add_*.sql` are the older MySQL variants of the same schema; they are not executed at runtime (schema creation lives in `src/db.php`).

## 5. API endpoints and auth

All endpoints return JSON; all except `login.php`/`me.php` require `$_SESSION['user_id']` (401 otherwise).

- `api/login.php` — POST username/password; `password_verify` against `users.password_hash`; rejects inactive accounts (403 `account_deactivated`); sets `$_SESSION[user_id|username|role]`.
- `api/logout.php` — POST; destroys the session.
- `api/me.php` — GET; reports `authenticated`, user_id, username, role; re-checks user still exists and is active, destroys session otherwise.
- `api/products.php` — GET (list w/ search `q`, pagination, `count`, single `id`), POST (create; duplicate-name check 409), PUT (update name/price), DELETE (single, optional `force`, or `all=true` "delete everything" — admin-only; both preserve receipt history via the placeholder product).
- `api/stock.php` — GET (products joined with stock quantities), PUT (set quantity / initial_quantity / total_received via INSERT OR REPLACE on `stock`).
- `api/receipts.php` — POST (create receipt; per-item stock check, transactional insert of items and stock deduction), GET (list — admins see all, users only their own; `id=` returns receipt + items), DELETE (admin-only).
- `api/users.php` — GET list, POST create, PUT update (username/role/status/password), DELETE (admin-only, can't delete self).
- `api/analytics.php` — GET, admin-only, `type` = dashboard (daily summary, top products, sales by user, hourly pattern), weekly, monthly, user_performance, product_performance.
- `api/bulk_import.php` — POST, admin-only; array of {name, price, quantity, sku?, action: add/update/skip/rename}; returns success/error/duplicate lists; auto-generates SKUs from the product name.

**Auth mechanism:** classic PHP sessions (cookie-based), role kept in the session and re-validated on `me.php`. Role enforcement: admin-only gates in products DELETE, users, analytics, bulk_import; regular users see only their own receipts.

## 6. Issues, dead code, and gaps worth flagging

1. **Hardcoded default admin password mismatch:** `src/db.php::seed_admin_if_missing()` seeds `admin` / `Admin@123`; `README.md` documents `admin` / `admin123`. One of them is wrong, and the seeded default is a security weak point — it's documented in a public README.
2. **MySQL legacy path is dead weight:** `config.php` MySQL block, `sql/*.sql` MySQL migrations, and the MySQL branch in `get_pdo()` are unreachable while `driver=sqlite` (which the desktop build requires). Not harmful, but confusing.
3. **Dead code in `desktop/main.js`:** the `checkServerReady()` polling function (60 attempts) is defined but its only call site is commented out; the `netstat -ano | findstr :8000` check logs but acts on nothing. `serverCheckInProgress` machinery is effectively dead.
4. **Production DB copy policy is destructive-ish:** `main.js` overwrites the user's `%APPDATA%` database whenever the packaged project DB has a newer mtime — a reinstall/update could silently replace live user data with the build-time copy. Recommend copy-once-if-missing instead.
5. **Electron security flags disabled:** `webSecurity: false` and `allowRunningInsecureContent: true` on the main window; acceptable for a localhost-only app but should be revisited.
6. **`migrate_cash_tracking.php` at root** is a one-off manual migration whose real work is already done automatically by `src/db.php`; it's a leftover and writes to the DB if run.
7. **No CSRF protection and no session hardening** on the PHP API (fine for localhost desktop use, a real issue if ever deployed to a network server).
8. **Error messages leak internals:** several endpoints echo `$e->getMessage()` to the client (`users.php` even has a `debug` field); `analytics.php` logs session info via `error_log` unconditionally.
9. **SQLite double-quoted string literals** (`sku != "DELETED"`) rely on SQLite's misfeature of treating double quotes as strings; correct as long as the driver stays SQLite, but would break under the MySQL fallback.
10. **All UI in one 5,114-line `index.html`** — workable for a small app, but any future maintenance would benefit from splitting CSS/JS into `assets/`.
11. **Docs are plentiful** (`API_DOCUMENTATION.md`, `DEPLOYMENT_GUIDE.md`, `USER_MANUAL.md`, `THERMAL_PRINTER_TROUBLESHOOTING.md`, `PROJECT_SUMMARY.md`, `bulk_import_template.txt`) and consistent with the code as far as reviewed.

**Recommendations (implement nothing now):** align/rotate the default admin password and remove it from the README; make the desktop DB copy first-run-only; delete the dead `checkServerReady`/netstat code and the root `migrate_cash_tracking.php`; stop echoing raw exception messages to clients; if the app is ever exposed beyond localhost, add CSRF tokens and session cookie hardening.

## Verification

Report covers all six brief questions with file citations. Evidence gathered: all 9 `api/*.php` files, `src/db.php`, `config.php`, `index.html` (structure + API layer), `desktop/main.js`, `desktop/package.json`, `desktop/splash.html`, `README.md`, `DEPLOYMENT_GUIDE.md`, the live SQLite schema and row counts (read-only query via `desktop/php/php.exe` with a temp script outside the repo). No files in the repo were written or modified.
