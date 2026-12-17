# Licensing Implementation — Summary Report

**Verdict: APPROVED** — No blockers found. All required behaviours are present and correctly implemented.

---

## 1. Files Changed

### `config.php`
A `$LICENSE_CONFIG` array was added (lines 17–22) with four keys:

| Key | Value |
|---|---|
| `client_id` | `'dev'` (dev-bypass identifier) |
| `gist_url` | Placeholder URL — **must be replaced before going live** |
| `cache_hours` | `1` (how long a successful Gist check is cached) |
| `grace_hours` | `72` (how long a stale cache is trusted when the Gist is unreachable) |

### `api/license.php`
New PHP endpoint that handles all license validation logic (see section 2 below for the full flow).

### `index.html`
Two additions:

- **`#license-screen` div** (line 355) — a full-screen lock overlay with `z-index: 9999`. It sits above `#login-screen` in the DOM so it blocks the app before the user ever reaches the login form.
- **JavaScript** — `checkLicense()` async function (line 5766), `retryLicense()` helper (line 5781), and integration into `DOMContentLoaded` so the license gate runs before `checkAuth()`. A `setInterval` re-checks the license every 5 minutes while the app is open.

### `.gitignore`
The entry `data/license_cache.json` was added so the local cache file is never accidentally committed to the repository.

---

## 2. How the Licensing System Works

The flow runs in this order every time the app loads (and again every 5 minutes):

1. **Dev bypass** — If `client_id` in `config.php` is `'dev'`, `api/license.php` returns `{active: true, reason: 'dev'}` immediately. No network call is made. This keeps the app working during local development.

2. **Gist check** — For any other `client_id`, the server fetches the GitHub Gist URL configured in `config.php`. The request has a 6-second timeout so a slow network doesn't hang the app.

3. **Cache** — A successful Gist response is written to `data/license_cache.json`. On the next check, if the cached result is less than `cache_hours` (1 hour) old, the Gist is not fetched again — the cached result is used instead.

4. **Grace period** — If the Gist fetch fails (network down, GitHub unavailable) and the cache is stale but less than `grace_hours` (72 hours) old, the last known cached result is served. This means the app keeps working through up to 3 days of connectivity problems.

5. **Fail-open fallback** — If there is no cache at all and the Gist cannot be reached, the endpoint returns `active: true`. The app never locks a user out simply because a network check failed for the first time.

6. **Lock screen** — If `active` comes back `false`, the `#license-screen` overlay is shown and `checkAuth()` is not called, preventing access to the app. When the license becomes active again (via `retryLicense()`), the overlay is hidden and normal app startup continues.

---

## 3. Next Steps — Activating the License in Production

### Step 1 — Create the GitHub Gist

1. Go to [https://gist.github.com](https://gist.github.com) and sign in.
2. Create a **secret** Gist with any filename (e.g. `license.json`).
3. Set the file content to:
   ```json
   {"active": true}
   ```
4. Click **Create secret gist**.
5. On the Gist page, click the **Raw** button.
6. Copy the full raw URL from your browser's address bar. It will look like:
   ```
   https://gist.githubusercontent.com/YOUR_USERNAME/GIST_ID/raw/FILE_NAME
   ```

### Step 2 — Update `config.php`

Open `config.php` and replace the placeholder `gist_url` value with the raw URL you copied:

```php
$LICENSE_CONFIG = [
    'client_id'   => 'godswayplumbing',   // change from 'dev' to a real ID
    'gist_url'    => 'https://gist.githubusercontent.com/YOUR_USERNAME/GIST_ID/raw/license.json',
    'cache_hours' => 1,
    'grace_hours' => 72,
];
```

> **Important:** Also change `client_id` from `'dev'` to anything else (e.g. `'godswayplumbing'`). While it remains `'dev'`, the server bypasses all checks and the Gist URL is never used.

### Step 3 — Revoking access (if ever needed)

Edit the raw Gist content and change `"active": true` to `"active": false`. The app will lock within 1 hour (the `cache_hours` window). To lock immediately, also delete `data/license_cache.json` on the server.

---

## 4. Review Verdict

| Item | Status |
|---|---|
| `$LICENSE_CONFIG` in `config.php` | ✅ All four keys present |
| Dev bypass in `api/license.php` | ✅ Returns immediately for `client_id === 'dev'` |
| Gist fetch with 6-second timeout | ✅ Confirmed |
| Cache write to `data/license_cache.json` | ✅ Confirmed |
| Grace period logic (72 h) | ✅ Confirmed |
| Fail-open fallback | ✅ Both expired-cache and no-cache paths return `active: true` |
| `#license-screen` div with `z-index: 9999` | ✅ Positioned before `#login-screen` |
| `checkLicense()` / `retryLicense()` functions | ✅ Present and wired into `DOMContentLoaded` |
| `setInterval` re-check every 5 minutes | ✅ Single instance confirmed |
| `.gitignore` entry for cache file | ✅ Present |
| Existing functionality untouched | ✅ Login, `checkAuth`, `showDashboard` unmodified |
| `mobile/estimate.html` unmodified | ✅ No license references added |

**Overall verdict: APPROVED. No findings.**
