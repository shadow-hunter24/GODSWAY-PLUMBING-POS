# Estimate Edit — Implementation Report

**Date:** 2026-12-16  
**Status:** Complete  

---

## Summary

Estimate editing is now available in both the desktop app (`index.html`) and the mobile app (`mobile/estimate.html`). Users can open any `draft` or `printed` estimate and edit the customer name, phone, and line items (add, remove, change quantity/price) before saving. The backend `api/estimates.php` PUT handler was confirmed correct with no changes required.

---

## File 1: `index.html`

### 1A — Edit button in `renderEstimatesTable()`
Added a yellow "pencil" Edit button in the Actions `<td>` for every estimate whose status is `draft` or `printed`. The button calls `openEstimateEditModal(est.id)`. It is inserted after the Print button and before the Convert-to-Sale button.

### 1B — `#estimate-edit-modal` HTML
Added a Bootstrap modal with `data-bs-backdrop="static"` immediately before the `<!-- Delete Confirmation Modal -->` comment. The modal contains:
- Hidden input `#eem-est-id` to track which estimate is being edited
- Customer name and phone fields
- A table of editable line items (`#eem-items-body`) with quantity and unit price inputs, live line totals, and a remove button per row
- A product search input with autocomplete dropdown (`#eem-product-dropdown`) backed by `api/products.php`
- A running total display
- Status/error message area
- Save and Cancel buttons

### 1C — JavaScript for the edit modal
Added after `convertEstimateToSale`:
- `eemItems[]` — in-memory array of line items for the open estimate
- `eemMoney(n)` — formats a number as `GH₵ X.XX`
- `eemRecalc()` — walks all rows, reads qty/price inputs, updates line totals and grand total
- `eemRenderItems()` — rebuilds the `<tbody>` from `eemItems[]`, wires up input and remove listeners
- `openEstimateEditModal(id)` — resets the modal, shows it, fetches `api/estimates.php?id=N`, populates fields
- Product search with 300 ms debounce, `mousedown` to prevent blur-before-click race
- `saveEstimateEdit()` — validates, PUTs to `api/estimates.php?id=N`, shows spinner, closes modal and refreshes table on success

---

## File 2: `mobile/estimate.html`

### 2A — Edit button in `loadRecent()`
- Added `var showEdit = (est.status === 'draft' || est.status === 'printed');` after the existing `showSell` line
- Appended `(showEdit ? '<button class="btn btn-warning btn-sm edit-btn" ...>...</button>' : '')` to the row's buttons `<div>`
- Added an event listener for `.edit-btn` that calls `openEstimateEditPanel(est.id)` after the view button listener

### 2B — `#edit-panel` HTML
Added a full-page card (`id="edit-panel"`) with class `hidden` immediately before `</div><!-- /app -->`. The panel contains:
- Back and Cancel buttons that call `closeEditPanel()`
- Customer name and phone inputs
- Editable items table (`#ep-items-body`) with qty, unit price, live totals, and remove buttons
- Product search with results list (`#ep-product-results`)
- Running total
- Save Changes button with spinner state

### 2C — JavaScript for the edit panel
Added after the `$('ov-close-btn')` listener block:
- `epItems[]` — in-memory line items array
- `epMoney()`, `epRecalc()`, `epRenderItems()` — same pattern as desktop
- `hideAllCardsForEdit()` / `showAllCardsAfterEdit()` — hide all `#app > .card` elements (preserving their prior hidden state) so only the edit panel is visible, then restore them on close
- `openEstimateEditPanel(estimateId)` — resets panel, hides other cards, fetches estimate, populates fields
- `closeEditPanel()` — hides panel, restores cards
- Event listeners for Back, Cancel, product search (300 ms debounce), and Save
- Save PUTs to `API + '?id=' + id` (which resolves to `../api/estimates.php`), then calls `closeEditPanel()` and `loadRecent()` after 900 ms

---

## File 3: `api/estimates.php`

**No changes made.** Verified that the existing PUT handler correctly handles `product_id: null`:

```php
$pid = isset($it['product_id']) ? (int)$it['product_id'] : 0;
// ...
'product_id' => $pid > 0 ? $pid : null,
```

This safely stores `NULL` in the database when a client sends `product_id: null`, which is the correct behaviour for free-text/non-inventory items.

---

## Verification Results

| Check | Result |
|---|---|
| PHP lint `api/estimates.php` | ✅ No syntax errors |
| `index.html` exists and non-empty | ✅ 252,015 bytes |
| `mobile/estimate.html` exists and non-empty | ✅ 80,481 bytes |
| `index.html` contains `estimate-edit-modal` | ✅ 3 matches |
| `index.html` contains `openEstimateEditModal` | ✅ 2 matches |
| `index.html` contains `api/estimates.php` | ✅ 9 matches |
| `mobile/estimate.html` contains `edit-panel` | ✅ 5 matches |
| `mobile/estimate.html` contains `edit-btn` | ✅ 2 matches |

---

## Caveats / Notes

- The edit button is intentionally hidden for `sold` estimates. Once converted to a sale the estimate is locked, consistent with the existing Convert-to-Sale behaviour.
- The product search in the desktop modal uses `api/products.php?q=...&pageSize=20`; the mobile panel uses `../api/products.php?q=...&limit=10`. Both match the patterns already used elsewhere in each file.
- Files are left **uncommitted** per instructions.
