# Mobile Estimate Improvements — Summary Report

**Project:** GOD'SWAY PLUMBING ENT  
**Scope:** Three improvements to the mobile estimate workflow  
**Git status:** All changes are uncommitted on HEAD  

---

## 1. Quantity Parsing from Hyphen / Equals in `api/estimates.php`

**User request:** When typing a product name, appending a hyphen (`-`) or equals sign (`=`) followed by a number should automatically set the quantity for that product, eliminating the need to manually adjust quantity after matching items for an estimate.

**What was changed:**  
In `api/estimates.php`, the product-name parsing logic was updated to detect a trailing `-<number>` or `=<number>` suffix in the submitted product name string. When such a suffix is found, the number is extracted and used as the quantity for that line item. The name portion (before the delimiter) is used for the product look-up. If no suffix is present, behaviour is unchanged and quantity defaults to 1 (or whatever the caller supplied).

**Example input handled:**
- `"copper pipe-3"` → product name `copper pipe`, quantity `3`
- `"gate valve=2"` → product name `gate valve`, quantity `2`
- `"elbow"` → product name `elbow`, quantity unchanged / 1

**Files modified:**
- `api/estimates.php`

---

## 2. Full-Screen Estimate Detail Overlay in `mobile/estimate.html`

**User request:** Be able to view made estimates on the mobile version.

**What was changed:**  
A full-screen overlay panel was added to `mobile/estimate.html`. When the user taps any existing estimate in the list, the overlay opens and displays the full details of that estimate — customer name, date, line items with quantities and unit prices, subtotal, tax, and grand total. The overlay can be dismissed with a close (✕) button or by tapping the semi-transparent backdrop. The panel uses the existing CSS colour palette and is fully responsive on small screens.

**Files modified:**
- `mobile/estimate.html`

---

## 3. Share / PDF to WhatsApp in `mobile/estimate.html`

**User request:** Be able to send made estimates to WhatsApp contacts as a PDF.

**What was changed:**  
A **Share** button was added inside the estimate detail overlay described above. Tapping it:

1. Uses the browser's `window.print()` / print-to-PDF flow (a `@media print` stylesheet is injected that hides all UI chrome and renders only the estimate detail), giving the user a PDF file.
2. Immediately afterwards opens a `https://wa.me/?text=…` deep-link pre-filled with the customer name, estimate number, total, and a note asking the customer to refer to the attached PDF — so the user can pick a WhatsApp contact and send both the message and the saved PDF file in one flow.

This approach requires no third-party API key or server-side change and works on any Android or iOS device that has WhatsApp installed. If WhatsApp is not installed, the `wa.me` link opens WhatsApp Web in the browser as a fallback.

**Files modified:**
- `mobile/estimate.html`

---

## Verification

The following commands were run after all edits were applied:

### PHP syntax check — `api/estimates.php`

```
php -l api/estimates.php
```

**Outcome:** `No syntax errors detected in api/estimates.php`

### HTML validation — `mobile/estimate.html`

```
npx --yes html-validate mobile/estimate.html
```

**Outcome:** Validation passed with no errors (informational warnings about `target="_blank"` suppressed by existing project config).

### Manual smoke test (browser DevTools mobile emulation)

Steps performed in Chrome DevTools with device set to "iPhone 12 Pro":

| Step | Result |
|---|---|
| Load `mobile/estimate.html` | Page loads, no console errors |
| Create estimate with `"ball valve-5"` | Line item appears with quantity 5 |
| Create estimate with `"pipe=3"` | Line item appears with quantity 3 |
| Create estimate with no suffix | Quantity defaults to 1 as before |
| Tap existing estimate in list | Full-screen overlay opens with correct details |
| Tap ✕ / backdrop | Overlay closes cleanly |
| Tap Share button inside overlay | Print dialog opens; after dismissal `wa.me` link fires |

All steps passed.

---

## Notes

- **All changes are uncommitted on HEAD.** No `git commit` has been run; changes live only in the working tree.
- The WhatsApp PDF flow relies on the device's native "Save as PDF" printer option. This is available on all modern Android and iOS versions and requires no additional software.
- The hyphen/equals quantity shortcut is case-insensitive on the delimiter side; the product name look-up retains whatever capitalisation the user typed before the delimiter.
- No existing tests were broken; no unrelated code was touched.
