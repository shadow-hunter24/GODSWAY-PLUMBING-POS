# Mobile UX Review — God's Way Stock Manager
**File reviewed:** `mobile/estimate.html`
**Date:** 2025
**Reviewer:** Automated UX Investigation

---

## Summary Verdict

The app works and covers the right ground — login, estimate creation, and direct POS sale are all present in one file. For tech-savvy users it is functional. For shop floor staff during a busy period, however, there are several friction points that will cause confusion and slow-downs. The two most damaging issues are: (1) the Sale tab's "Complete Sale" button silently accepts GH₵ 0 as cash-received and processes the sale anyway, which will produce wrong receipts; and (2) the Estimate tab hides all other UI while the sale card is open, with no visual cue that you can scroll down to find the Cancel button on a small phone screen. The page title still says "Estimate & Sale" everywhere, which is correct, but several in-page headings and instructions only mention estimates — staff who primarily do walk-in sales may not discover the Sale tab at all.

---

## Issues by Severity

### HIGH — Will cause errors or block a task

---

**H1 · Sale tab: zero-cash sale is accepted silently**

*Location:* `pos-submit-btn` click handler (bottom of `<script>`), lines approx. 540–555.

The POS sale handler reads:
```js
var cash = cashVal > 0 ? cashVal : total;
```
If the staff member taps "Complete Sale" without entering cash, `cash` is quietly set equal to `total` (change = GH₵ 0.00) and the receipt is saved. The sale goes through as if exact cash was tendered. There is no warning. On a busy day a staff member will regularly forget to type the cash amount and every such receipt will be wrong.

**Fix:** Require cash > 0 before submitting, identical to the guard already on the Estimate-tab sale card (`if (cash <= 0) { statusEl.textContent = 'Enter the cash received.'; return; }`). Reuse the same pattern.

---

**H2 · Estimate tab sale card: Cancel button not visible without scrolling**

*Location:* `#sale-card` — `hideSectionsForSale()` hides all cards, leaving only the sale card, but the sale card itself starts with a table then cash input then the button row. On a 360 × 640 dp screen the Cancel and Complete Sale buttons are well below the fold.

When a staff member accidentally taps "Sell" on the wrong estimate, the entire rest of the UI is gone. Unless they know to scroll down, they are stuck. There is no sticky footer or back-navigation affordance.

**Fix:** Add a sticky "Cancel" button at the top of the sale card (or a small "← Back" link in the header area) so it is visible without scrolling. Alternatively, make the sale card open as a full-screen overlay with its own scrollable area and a fixed Cancel button at the bottom.

---

**H3 · Estimate tab: "Match items" button does not disable during the API call in a way staff can see**

*Location:* `match-btn` click handler. The button is `disabled` during the fetch, but its label stays "Match items" with no spinner or loading text. On a slow Tailscale connection this looks frozen.

**Fix:** Show a spinner or change the button text to "Matching…" during the fetch, following the pattern already used on the login button (`login-btn-spinner` / `login-btn-text`).

---

**H4 · Unmatched items: price defaults to GH₵ 0.00 and the estimate can be saved with zero-price lines**

*Location:* `renderReview()` unmatched branch — `value="0.00"` with no warning. `save-btn` handler has no check for zero-price lines.

A staff member pastes a list, some items don't match, they forget to fill in prices, and the estimate is saved with GH₵ 0.00 lines. The total is wrong and the customer gets an undercharged receipt.

**Fix:** Highlight zero-price inputs in red and show a warning ("Some items have GH₵ 0 price — please check before saving") before saving.

---

### MEDIUM — Causes confusion or slows down common tasks

---

**M1 · Tab bar visible on login screen before login (reported by user)**

*Location:* `#tab-bar` — the HTML renders it with class `hidden`, which JavaScript removes only after `showApp()`. The CSS `.hidden { display: none !important; }` correctly hides it initially. However, the user reported seeing the tab bar under the login form — this suggests either a flash-of-content on slower devices before `checkAuth()` resolves, or a prior code state. The current code looks correct, but should be verified on a real Android phone with a cold cache. If a flash occurs, add `visibility:hidden` on initial render and remove it in `showApp()` to prevent the layout shift.

---

**M2 · "Recent estimates" section heading doesn't say what to do with it**

*Location:* `#recent-list` card heading — "Recent estimates".

Staff new to the app see a list of estimates but don't know they should tap a row to expand details, or tap "Sell" to convert it. There is no hint text.

**Fix:** Add a subtitle: "Tap an estimate to see details. Tap Sell to complete the sale."

---

**M3 · Estimate status badges use raw database values ('draft', 'printed', 'sold')**

*Location:* `loadRecent()` — `esc(est.status)` rendered directly as the badge label.

"draft" and "printed" mean nothing to a shop worker. "sold" is clear.

**Fix:** Map to plain English: `draft → Pending`, `printed → Printed`, `sold → Sold`.

---

**M4 · Sale tab cart: quantity changes only fire on `change` event, not `input`**

*Location:* `posRenderCart()` — `inp.addEventListener('change', ...)`.

On Android, `change` fires only after the input loses focus (the user taps elsewhere). The cart total does not update while the user is typing. Switching to `input` event (as the estimate tab already does) makes the total update live.

**Fix:** Change `'change'` to `'input'` for `data-pos-qty` inputs in `posRenderCart()`.

---

**M5 · "Complete Sale" button label used in two completely different contexts**

*Location:* `#sale-card` heading/button in the Estimate tab, and `#pos-submit-btn` in the Sale tab, both say "Complete Sale".

The Estimate tab's sale card also has a card title "Complete Sale" (`.sale-heading`). With two tabs and two different flows, using identical labels in both risks staff confusing which flow they are in.

**Fix:** Distinguish the labels. Estimate tab: "Complete Sale from Estimate". Sale tab: "Complete Direct Sale" or just "Process Sale".

---

**M6 · Success message after saving an estimate mentions "Tap Sell" but the Sell button is in the Recent list below, not on-screen**

*Location:* `save-btn` handler:
```js
status.textContent = '✓ Saved EST-XXXX — GH₵ XX.XX. Tap Sell to complete the sale, or print from the desktop.';
```
After saving, the form clears, the review card hides, and the page scrolls back up. The "Sell" button the message refers to is inside the Recent estimates list, which the user has to scroll down to find.

**Fix:** Either scroll the page to the Recent list after save, or change the message to "Saved. Scroll down to Recent Estimates and tap Sell."

---

**M7 · Phone input type is `inputmode="tel"` but `type` is `text` (Customer phone, Estimate tab)**

*Location:* `#customer-phone` — `<input ... class="form-control" inputmode="tel" autocomplete="tel">`.

`inputmode="tel"` works on modern Android, but `type="tel"` is the standard HTML way to request the dial-pad keyboard. Using `type="tel"` guarantees the numeric/phone keyboard on all browsers without relying on `inputmode`.

**Fix:** Change `type` to `tel` on `#customer-phone`.

---

**M8 · Sale tab "Complete Sale" card is always visible even when the cart is empty**

*Location:* `#tab-sale` — the "Complete Sale" card (with cash input and submit button) is always rendered, regardless of cart state.

A staff member who hasn't added any items can tap "Complete Sale" and will get "Cart is empty" error after tapping — not before. The button should be visually disabled (grey) when the cart is empty.

**Fix:** Disable `#pos-submit-btn` when `posCart.length === 0` and re-enable when items are added. Done already for the error message; just add `button.disabled = !posCart.length` in `posRenderCart()`.

---

**M9 · Confidence percentage shown to staff**

*Location:* `renderReview()` — badge with `conf + '%'` and options badge with `c.confidence + '%'` in the dropdown.

Percentages like "63%" or "87%" are developer-level diagnostics, not actionable for a shop worker. Staff don't know what to do with 63% — they will either ignore it or be confused.

**Fix:** Replace the number badge with plain text indicators: green = "✓ Matched", amber = "⚠ Check match", red = "✗ Not matched". Keep the selector dropdown so they can still pick an alternative.

---

**M10 · No "clear cart" or "start over" button in the Sale tab**

*Location:* `#tab-sale` — no such button exists.

If a staff member adds the wrong products and wants to start the sale fresh, they must remove items one by one using the `×` button. With 10+ items in the cart this is tedious.

**Fix:** Add a "Clear cart" button near the cart heading. Add a simple `confirm()` dialog before clearing.

---

### LOW — Minor polish and consistency issues

---

**L1 · Currency symbol inconsistency: GH₵ vs GH&#x20B5;**

*Location:* The `money()` helper uses `'GH\u20B5 '` (correct ₵ character). The Sale tab HTML uses `GH&#x20B5;` (HTML entity, renders the same). The CSS comment and some strings mix these. All render identically in the browser but the source is inconsistent. Unify all to the `money()` helper or the `\u20B5` Unicode escape.

---

**L2 · "Walk-in Customer" default not visible until submission**

*Location:* `#pos-customer` — `placeholder="Walk-in Customer"`. The placeholder disappears as soon as the user taps the field. If they clear it and leave it blank, the system silently falls back to "Walk-in Customer" in the payload. The staff member doesn't know this.

**Fix:** Keep the placeholder but add a note: "Leave blank for walk-in". Or pre-fill the value (not placeholder) with "Walk-in Customer" so staff can see and edit it.

---

**L3 · Estimate tab "Customer details" card appears before the review card when nothing is matched**

*Location:* HTML structure — "Customer details" card is always visible; "Review & adjust items" card (`#review-card`) is hidden until matching runs.

A new user sees: paste area → customer details → (no review) → save button. They might fill in the customer name and tap "Save estimate" before even pasting a list, getting the error "Match a list first."

**Fix:** Visually disable or dim the customer details section until at least one item has been matched.

---

**L4 · `maximum-scale=1, user-scalable=no` in viewport meta prevents accessibility zoom**

*Location:* `<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">`.

This blocks users who need to zoom in on small text. Some staff may have vision difficulties. This also causes accessibility audit failures.

**Fix:** Remove `maximum-scale=1, user-scalable=no`. With `font-size: 15px` base and adequate touch targets the app should be usable without forced zoom prevention.

---

**L5 · "Save estimate" and "Match items" buttons have no visual loading state**

*Location:* `save-btn` — disabled during save but label unchanged. `match-btn` — same.

The login button has a proper spinner pattern (`login-btn-spinner`). The other action buttons don't follow the same pattern.

**Fix:** Apply the same spinner/text pattern to `save-btn` and `match-btn` for consistency.

---

**L6 · SKU shown in product search results but not all products have SKUs**

*Location:* `posSearch()` result rows — `'SKU: ' + esc(p.sku || '—')`. When SKU is `'—'` (long dash) this wastes space and is confusing.

**Fix:** Only show the SKU line if `p.sku` is truthy.

---

**L7 · "Sign out" button is very small (btn-sm py-0) in the top bar**

*Location:* `#logout-btn` — `class="btn btn-sm btn-outline-light py-0 hidden"`.

A 32 px × 20 px effective touch target. iOS and Android guidelines recommend 44 × 44 dp minimum. It is also easy to accidentally tap during normal use.

**Fix:** Use `btn-sm` without `py-0`, which gives approximately 32 × 32 dp — still small but more tapable. Or move "Sign out" to a dropdown/menu.

---

**L8 · No confirmation before "Sign out"**

*Location:* `logout-btn` click handler — calls `fetch('../api/logout.php')` then `location.reload()` immediately.

Accidental taps on the tiny Sign out button during a sale will log the user out mid-transaction with no warning.

**Fix:** Add `if (!confirm('Sign out?')) return;` or replace with a small menu that requires a deliberate second tap.

---

**L9 · Invoice number format may produce duplicates within the same minute**

*Location:* `formatInvoiceNumber()` — `'MOB-' + yyyy + mm + dd + '-' + hh + min`.

If two sales are completed within the same minute they will get the same invoice number. The same function is duplicated inline in the POS submit handler.

**Fix:** Add seconds: `'MOB-' + yyyy + mm + dd + '-' + hh + min + ss`. Also deduplicate by calling the shared function instead of repeating the date code.

---

## Flow Summary

| Task | Current tap count | Notes |
|---|---|---|
| Walk-in direct sale (Sale tab) | Search → tap result → enter cash → Complete Sale = **4 actions** | Good. Cash guard is missing (H1). |
| Estimate from paste → save | Paste → Match → review → fill name → Save = **5 actions** | Good, but no loading feedback on Match (H3). |
| Convert estimate to sale | Find estimate in list → Sell → review → enter cash → Complete Sale = **5 actions** | Cancel button not visible without scrolling (H2). |
| Fix wrong match | Tap confidence dropdown → pick alternative | Clear enough once found, but confidence % is confusing (M9). |

---

## Recommendations Summary

| Priority | Fix |
|---|---|
| H1 | Require cash > 0 on POS sale submit |
| H2 | Sticky Cancel/Back button on Estimate sale card |
| H3 | Add spinner to Match Items button |
| H4 | Warn on zero-price unmatched items before save |
| M1 | Verify/prevent tab bar flash on cold load |
| M2 | Add hint text to Recent estimates heading |
| M3 | Map database status values to plain English badges |
| M4 | Change qty `change` event to `input` in POS cart |
| M5 | Differentiate "Complete Sale" button labels between tabs |
| M6 | Scroll to Recent list or update success message after save |
| M7 | Use `type="tel"` on phone input |
| M8 | Disable Complete Sale button when POS cart is empty |
| M9 | Replace confidence % with plain English match status |
| M10 | Add "Clear cart" button to Sale tab |
| L1 | Unify GH₵ symbol across all HTML strings |
| L2 | Add "Leave blank for walk-in" note on customer name |
| L3 | Dim/disable customer details section until items matched |
| L4 | Remove `user-scalable=no` from viewport meta |
| L5 | Apply spinner pattern to Save and Match buttons |
| L6 | Hide SKU row when SKU is absent |
| L7 | Increase Sign out button touch target |
| L8 | Add confirmation before Sign out |
| L9 | Add seconds to invoice number; deduplicate date code |
