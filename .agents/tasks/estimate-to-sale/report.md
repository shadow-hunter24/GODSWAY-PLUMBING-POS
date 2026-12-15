# Estimate-to-Sale Review Fixes — Report

**Task:** Fix all CHANGES_REQUESTED findings from `review.json` (B1, B2, B3).
**Files modified:** `index.html` only.
**No new commits** (per prompt instructions).

---

## Changes Made

### B1 — clearReceipt() stale conversion state (index.html line 3849)

Added `window.pendingEstimateConversion = null;` inside `clearReceipt()`, immediately after `receiptItems = []`. This ensures that clicking the Clear button or navigating away (which calls clearReceipt) also kills the pending conversion state, preventing a later manual sale from spuriously marking an unrelated estimate as sold.

### B2 — pendingEstimateConversion not cleared on receipt API failure (index.html line 5736)

Added `window.pendingEstimateConversion = null;` as the first statement in the `catch (error)` block of the receipt form submit handler. If the API call fails (stock error, server error), the conversion state is now cleared immediately, so a subsequent successful manual sale cannot corrupt an estimate.

### B3 — Mandatory customer_address blocks estimate-to-sale submission (index.html line 5676)

Changed the address validation guard from:
```js
if (!customerAddress) {
```
to:
```js
if (!customerAddress && !window.pendingEstimateConversion) {
```
When a conversion is pending, the address check is skipped. Estimates carry no address, so the cashier no longer needs to type one — matching the stated acceptance criterion ("only needs to confirm the items, enter cash received, and submit").

---

## Verification Results

### 1. PHP lint — src/db.php
```
Command: .\desktop\php\php.exe -l src/db.php
Result:  No syntax errors detected in src/db.php   [EXIT 0]
```

### 2. PHP lint — api/estimates.php
```
Command: .\desktop\php\php.exe -l api/estimates.php
Result:  No syntax errors detected in api/estimates.php   [EXIT 0]
```

### 3. JS syntax check (node --check)
```
Command: Extract <script> block to $env:TEMP\idx_check.js; node --check $env:TEMP\idx_check.js
Result:  (no output — clean)   [EXIT 0]
```

### 4. Grep checks

| Check | File | Line | Result |
|---|---|---|---|
| `'sold'` in estimates PUT `in_array` | api/estimates.php | 263 | PASS |
| `'sold'` in receipt_id branch | api/estimates.php | 269 | PASS |
| `convertEstimateToSale` function exists | index.html | 4191 | PASS |
| `receipt_id` ALTER TABLE in db.php | src/db.php | 146 | PASS |
| `bi-cart` Sell button in renderEstimatesTable | index.html | 3920 | PASS |
| `window.pendingEstimateConversion = null` in clearReceipt | index.html | 3849 | PASS (B1) |
| `window.pendingEstimateConversion = null` in success path (after PUT) | index.html | 5720 | PASS (pre-existing) |
| `window.pendingEstimateConversion = null` in catch block | index.html | 5736 | PASS (B2) |
| Address check conditional on `!pendingEstimateConversion` | index.html | 5676 | PASS (B3) |

All checks pass.
