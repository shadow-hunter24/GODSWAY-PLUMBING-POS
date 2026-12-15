# Mobile Sale Flow — Implementation Report

**File modified:** `mobile/estimate.html` only. No other files touched.

---

## What was added

### HTML additions

1. **CSS rules** (inside `<style>`): two new rules for `#sale-card .sale-heading` and `#sale-card .change-display` (with `.negative` variant for negative change). No CDN links added.

2. **`#sale-card` div** — added after the recent estimates card, hidden by default (`class="hidden"`). Contains:
   - Heading (`<h6>`) with cart-check icon and "Complete Sale" text.
   - `#sale-heading-detail` — shows estimate number + customer name, populated on open.
   - Editable items table (`#sale-items-table` / `#sale-items-body`) with columns: Product, Qty (`data-sale-qty`), Unit Price (`data-sale-price`), Total (`data-sale-linetotal`). Uses distinct `data-sale-*` attributes to avoid colliding with the existing `data-qty` / `data-price` attributes on the estimate review.
   - Subtotal and Total footer rows (`#sale-subtotal`, `#sale-total`).
   - Cash received number input (`#sale-cash`).
   - Change due display (`#sale-change`) with `.negative` class when cash < total.
   - `#sale-status` message area.
   - "Complete Sale" (`#sale-submit-btn`, `btn-primary`) and "Cancel" (`#sale-cancel-btn`, `btn-secondary`) buttons.

### JS additions

All JS stays inside the existing IIFE; `var` declarations and `function` declarations used throughout to match existing style.

**New variables at IIFE scope:**
- `var RECEIPTS_API = '../api/receipts.php';`
- `var currentUser = null;` — stores the user object from `checkAuth`/`me.php`.
- `var currentSaleEstimateId = null;` — tracks which estimate is being sold.

**Modified: `showApp(user)`** — now stores `user` in `currentUser` before the existing body.

**Modified: `loadRecent()`**
- Badge colour now also handles `'sold'` → `'success'`.
- Each estimate row now includes a green "Sell" button (`btn-success btn-sm`) with a `bi-cart` icon when `status === 'draft'` or `status === 'printed'`.
- The Sell button's click handler calls `event.stopPropagation()` and then `openSaleCard(est.id)`.

**New functions:**
- `hideSectionsForSale()` — iterates all `#app > .card` elements (except `#sale-card`), records whether each was already hidden in a `data-sale-hidden` attribute, then hides them all.
- `showSectionsAfterSale()` — restores the previously-hidden state from `data-sale-hidden` and removes the attribute.
- `formatInvoiceNumber()` — returns `MOB-YYYYMMDD-HHMM` using `new Date()`.
- `recalcSaleTotal()` — reads all `data-sale-qty`/`data-sale-price` inputs, updates `data-sale-linetotal` cells and `#sale-subtotal`/`#sale-total`, returns numeric total.
- `recalcChange()` — calls `recalcSaleTotal()`, reads `#sale-cash`, updates `#sale-change` and toggles `.negative`.
- `openSaleCard(estimateId)` — resets the card, calls `hideSectionsForSale()`, shows `#sale-card`, fetches `api/estimates.php?id=`, populates the editable items table, wires `input` events on qty/price/cash inputs to `recalcChange`.

**New event listeners:**
- `#sale-cancel-btn` click → hides sale card, restores main sections, clears state.
- `#sale-submit-btn` click:
  1. Validates: items with `product_id > 0` only (unmatched items without a valid product ID are skipped per spec), cash > 0, cash ≥ total.
  2. Builds payload: `invoice_number` (MOB-…), `customer_name`, `dealer_name: ''`, `company_name: customerName`, `company_location: ''`, `cash_received`, `change_amount`, `created_by_username: currentUser.username`, `items[]`.
  3. POSTs to `../api/receipts.php`.
  4. On success: PUTs `../api/estimates.php?id=X` with `{status:"sold", receipt_id: <id>}`.
  5. Shows success message with receipt ID and change due for 1.5 s, then hides sale card, restores main sections, calls `loadRecent()`.
  6. On error (400/409/5xx): displays the error message on `#sale-status` without clearing the card so the user can fix and retry.

---

## Verification results

| Check | Result |
|---|---|
| Node.js syntax check (`new Function(...)`) | **OK** |
| `sale-card` div exists in HTML | **PASS** (line 102, 225) |
| "Complete Sale" button text exists | **PASS** (lines 225, 261) |
| POST to `api/receipts.php` present in JS | **PASS** (`apiFetch(RECEIPTS_API, …)` at line 856) |
| PUT to `api/estimates.php` with `status: 'sold'` | **PASS** (line 864–866) |
| `MOB-` invoice prefix present | **PASS** (line 702) |
| No new CDN links | **PASS** (zero `cdn.` matches) |

All six checks passed on the first run. No follow-up fixes were needed.

---

## Files not touched

- `api/receipts.php` — unchanged
- `api/estimates.php` — unchanged
- `src/db.php` — unchanged
- `index.html` — unchanged
- `desktop/main.js` — unchanged

Changes are **left uncommitted** per instructions.
