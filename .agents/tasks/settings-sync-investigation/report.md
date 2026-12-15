# Settings Sync Investigation Report

**Repo:** `c:\Users\AHMED MANUEL BOATENG\Downloads\GOD'SWAY  PLUMBING ENT`
**Date:** 2025

---

## Summary Answer

**No, changes made in the desktop app's System Settings do not take effect on the mobile page automatically.** The mobile page (`mobile/estimate.html`) has its company name, subtitle, phone, location, and logo path all hardcoded as plain HTML. There is no API endpoint for settings, no settings table in the database, and the desktop settings form only updates an in-memory JavaScript object (`COMPANY_INFO`) that is lost the moment the Electron app restarts. The two pages have entirely separate, duplicated copies of the company information.

Products are the one exception: they **do** sync automatically, because the mobile parse/match flow queries the live SQLite `products` table on every request.

---

## Evidence

### 1. Company Info — Desktop (`index.html`)

#### Where it is defined

`index.html` line 2080 defines a plain JavaScript constant:

```js
const COMPANY_INFO = {
  name: "GOD'S WAY BUILDING & PLUMBING LTD.",
  subtitle: "Dealers In: Plumbing Materials and Plumbing Services",
  location: "Location: Nkawkaw Opposite Unity Oil, Savings & Loan Ltd.",
  phone: "TEL: 0246 227 979 / 0246 227 981",
  email: "",
  logo: "assets/logo.jpeg"
};
```

This is a `const` block in a `<script>` tag. It is not loaded from any file or database.

#### The settings form submit handler (`index.html` line 5763)

```js
document.getElementById('form-company-settings').addEventListener('submit', async function(e) {
  e.preventDefault();
  const companyData = Object.fromEntries(formData);
  try {
    // Update the COMPANY_INFO object (in a real app, this would save to database)
    COMPANY_INFO.name     = companyData.company_name;
    COMPANY_INFO.subtitle = companyData.company_subtitle;
    COMPANY_INFO.location = companyData.company_location;
    COMPANY_INFO.phone    = companyData.company_phone;
    COMPANY_INFO.email    = companyData.company_email;
    COMPANY_INFO.website  = companyData.company_website;
    updateCompanyPreview();
    alert('Company information updated successfully!\n\nNote: Changes will be reflected in new receipts.');
  } catch (error) { ... }
});
```

The comment says it all: **"in a real app, this would save to database."** The handler only mutates the in-memory `COMPANY_INFO` object. No `fetch()` call, no `localStorage`, no file write happens. The change survives only until the page reloads.

#### The `loadCompanySettings()` function (`index.html` line 5055)

```js
async function loadCompanySettings() {
  // For now, load from the current COMPANY_INFO object
  // In a real implementation, this would come from a database/API
  form.querySelector('input[name="company_name"]').value = COMPANY_INFO.name;
  ...
}
```

Again, the developer's own comment confirms this reads back from the same in-memory object, not from any persistent store.

#### How COMPANY_INFO is used in receipts/estimates print

- Receipt HTML template (line 4103): uses `COMPANY_INFO.name`, `.subtitle`, `.location`, `.phone`.
- Estimate print template (lines 3957–3961): same fields.
- When a receipt is saved to the DB via `api/receipts.php`, `company_name` and `company_location` are passed as request payload values built from `COMPANY_INFO` at the time of the click — so old receipts in history do record whatever value was set, but that is per-sale, not a persistent setting.

---

### 2. Company Info — Mobile (`mobile/estimate.html`)

#### Top bar header (lines 112–117)

```html
<div class="brand-strip">
  <img src="../assets/logo.jpeg" alt="Logo" onerror="this.style.display='none'">
  <div>
    <div class="brand-name">GOD'S WAY BUILDING &amp; PLUMBING LTD.</div>
    <div class="brand-sub">Dealers In: Plumbing Materials &amp; Services</div>
  </div>
</div>
```

**Fully hardcoded HTML.** No JavaScript fills these values at runtime.

#### Login card header (lines 131–135)

```html
<div class="card-header">
  <img src="../assets/logo.jpeg" alt="Logo" onerror="this.style.display='none'"><br>
  <div class="co-name">GOD'S WAY BUILDING &amp; PLUMBING LTD.</div>
  <div class="co-sub">Dealers In: Plumbing Materials &amp; Plumbing Services</div>
  <div class="co-sub mt-1">Nkawkaw — TEL: 0246 227 979 / 0246 227 981</div>
</div>
```

**Fully hardcoded HTML.** The subtitle text even differs slightly from the desktop version ("Plumbing Materials & Services" vs "Plumbing Materials and Plumbing Services"), showing these are independent copies.

#### Mobile JavaScript

There is no JavaScript in `mobile/estimate.html` that fetches company settings. The entire `<script>` block handles only: auth (`me.php`), login/logout, item list parsing (`estimates.php?action=parse`), estimate save, recent estimates list, and sale submission. No settings fetch anywhere.

---

### 3. No Settings Table in the Database

`src/db.php` creates all tables via `ensure_sqlite_initialized()`. The tables it creates are:

- `products`
- `stock`
- `receipts` / `receipt_items`
- `estimates` / `estimate_items`
- `users`

**There is no `settings` table.** A grep for `CREATE TABLE.*settings` across all PHP files returns zero matches. There is also no `settings.php` in the `api/` directory (confirmed by directory listing: `analytics.php`, `bulk_import.php`, `estimates.php`, `login.php`, `logout.php`, `me.php`, `products.php`, `receipts.php`, `stock.php`, `users.php`).

---

### 4. Products — Automatic Sync ✓

The mobile `match-btn` click handler calls:

```js
apiFetch('../api/estimates.php', {
  method: 'POST',
  body: JSON.stringify({ action: 'parse', text: text })
})
```

`api/estimates.php` on `action=parse` calls `matchable_products($pdo)`:

```php
function matchable_products(PDO $pdo): array {
    $stmt = $pdo->query('SELECT id, sku, name, unit_price FROM products WHERE id != 0 AND sku != \'DELETED\'');
    return $stmt->fetchAll();
}
```

This is a **live query against the SQLite database**. Any product added, edited, or deleted on the desktop is immediately reflected the next time mobile staff tap "Match items." There is no caching layer.

---

### 5. Sale Payload Bug: `company_name` is Wrong

In the mobile sale submission (`mobile/estimate.html` line ~845), the `receipts.php` payload has:

```js
company_name:     customerName,   // ← BUG: this is the customer's name, not the company name
company_location: '',             // ← always blank
```

The variable `customerName` is extracted from the estimate heading string (e.g., `"EST-0012 — John Doe"`) and placed in `company_name`. This means every receipt created from the mobile app records the customer's name as the company name in the `receipts` table, and the company location is always empty. The desktop app would print any such receipt with the wrong company header. This is a secondary bug unrelated to settings sync, but worth fixing.

---

## Conclusions

| Feature | Syncs? | Mechanism |
|---|---|---|
| Company name | ❌ No | Hardcoded HTML in both files |
| Company subtitle | ❌ No | Hardcoded HTML in both files |
| Company location | ❌ No | Hardcoded HTML in both files |
| Company phone | ❌ No | Hardcoded HTML in both files |
| Company logo | ❌ No | Both hardcode `../assets/logo.jpeg` |
| Desktop settings form | ❌ Not persisted | Mutates in-memory JS object only |
| Products (add/edit/delete) | ✅ Yes | Live DB query on every parse request |

---

## Recommendations (do not implement — planning only)

### Fix 1: Add a `settings` table to the database

Add to `src/db.php` inside `ensure_sqlite_initialized()`:

```sql
CREATE TABLE IF NOT EXISTS settings (
    key   TEXT PRIMARY KEY,
    value TEXT NOT NULL DEFAULT ''
);
```

Seed with the current hardcoded defaults on first run.

### Fix 2: Add a settings API endpoint (`api/settings.php`)

- `GET /api/settings.php` — returns all settings as a JSON object (no auth required, or at least readable by any authenticated user).
- `POST /api/settings.php` — saves/updates a setting. Restrict to admin role.

### Fix 3: Persist the desktop settings form

Change the `form-company-settings` submit handler in `index.html` to `POST` to `api/settings.php` instead of only mutating `COMPANY_INFO`. On success, also update `COMPANY_INFO` for the current session.

Change `loadCompanySettings()` to `GET /api/settings.php` and populate both the form and `COMPANY_INFO` from the response.

### Fix 4: Make mobile header dynamic

In `mobile/estimate.html`, replace the hardcoded HTML strings in the top bar and login card with placeholder elements (e.g., `<span id="co-name"></span>`) and add a small `fetch('../api/settings.php')` call on `DOMContentLoaded` that fills them in. The logo `src` can be set the same way.

This one API call at page load is sufficient — the settings rarely change, so no polling is needed.

### Fix 5: Fix the sale payload `company_name` bug

In `mobile/estimate.html`, the sale `payload` object should be:

```js
company_name:     'GOD\'S WAY BUILDING & PLUMBING LTD.',  // or fetched from settings
company_location: 'Nkawkaw Opposite Unity Oil, Savings & Loan Ltd.',
```

After Fix 4 is in place, store the fetched settings in a module-level variable and reference it here, so the receipt records the correct company info.

### Priority order

1. Fix 2 + Fix 3 (settings persistence) — this unblocks everything else.
2. Fix 1 (DB table) — required for Fix 2.
3. Fix 4 (mobile dynamic header) — straightforward once the API exists.
4. Fix 5 (sale payload) — small but causes wrong data in receipt history.
