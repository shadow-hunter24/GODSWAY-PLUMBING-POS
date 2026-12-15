# Mobile Sale Tab — Implementation Report

## File changed
`mobile/estimate.html`  (no PHP files touched, no commits made)

## Changes made

### 1. Page title
Updated to `Estimate & Sale - God's Way Building & Plumbing Ltd`.

### 2. CSS additions (inside existing `<style>` block)
- `.tab-bar` and `.tab-btn` — brand-coloured tab bar; active = brand-red / white, inactive = brand-dark / muted white.
- `#pos-results` and `.pos-result-row` — POS search dropdown styles.

### 3. Tab bar HTML
Inserted a `div#tab-bar` (hidden by default) between the login card and `#app`, containing two buttons: `#tab-btn-estimate` and `#tab-btn-sale`.

### 4. Estimate content wrapped
All existing cards inside `#app` are now inside `div#tab-estimate`. No existing HTML was altered.

### 5. New `#tab-sale` div (hidden by default)
Contains:
- **Search card** — `#pos-search` input + `#pos-results` dropdown.
- **Cart card** — `#pos-cart-table` with Item / Qty / Price / Total / Remove columns, empty-state row, subtotal/total footer (`#pos-subtotal`, `#pos-total`).
- **Sale card** — `#pos-customer`, `#pos-cash`, `#pos-change`, `#pos-status`, `#pos-submit-btn`.

### 6. JS additions (inside existing IIFE, before closing `})()`)
- `showTab(name)` — hides/shows `#tab-estimate` and `#tab-sale`, updates active button styles.
- Tab button click handlers wired to `showTab()`.
- `showApp()` updated to call `showTab('estimate')` and unhide `#tab-bar`.
- `showLogin()` updated to hide `#tab-bar`.
- `posCart` array.
- `posSearch()` — debounced 300 ms, calls `apiFetch('../api/products.php?q=…&limit=10')`, renders tappable result rows.
- `posAddToCart(product)` — increments qty if already in cart, otherwise pushes new entry; re-renders.
- `posRenderCart()` — rebuilds cart table rows with qty inputs and × remove buttons; updates footer; calls `posUpdateChange()`.
- `posCartTotal()` — sums cart.
- `posUpdateChange()` — computes change from `#pos-cash`, updates `#pos-change` colour (red if negative).
- `#pos-submit-btn` click — validates cart, builds payload matching `api/receipts.php` POST shape exactly (`invoice_number`, `customer_name`, `dealer_name`, `company_name`, `company_location`, `cash_received`, `change_amount`, `created_by_username`, `items[]`), POSTs to `../api/receipts.php`, shows result or error without clearing cart on failure.

## Verification results

| Check | Result |
|---|---|
| `node -e` JS syntax check | PASS |
| `id="tab-bar"` present | PASS |
| `id="tab-estimate"` present | PASS |
| `id="tab-sale"` present | PASS |
| `id="pos-search"` present | PASS |
| `id="pos-submit-btn"` present | PASS |
| `apiFetch('../api/receipts.php')` + `method: 'POST'` present | PASS |
| No CDN links added | PASS |

## Constraints respected
- No existing HTML elements, CSS rules, or JS functions were modified (only `showApp`/`showLogin` received one-line additions to manage tab-bar visibility).
- No PHP files touched.
- No CDN links added.
- Uses existing `apiFetch()`, `companySettings`, `currentUser`, `money()`, `esc()` helpers.
- Changes left uncommitted as requested.
