# Review — Convert to Sale Feature

**Files reviewed:** `src/db.php`, `api/estimates.php`, `index.html`  
**Evidence base:** coder's report at `.agents/tasks/estimate-to-sale/report.md`, codebase overview report, direct source reading.

---

## Evidence summary

### src/db.php
`receipt_id INTEGER DEFAULT NULL` is added via `try { $pdo->exec('ALTER TABLE estimates ADD COLUMN receipt_id ...') } catch (Exception $e) {}` at line ~146 — identical to every other ALTER migration in the file. ✓

### api/estimates.php — PUT handler
`'sold'` is present in the `in_array` allowed-status check (line 263). The conditional branch at line 269 issues `UPDATE estimates SET status = ?, receipt_id = ? WHERE id = ?` only when `$status === 'sold'` and `$receiptId !== null && $receiptId > 0`. Both UPDATE statements use prepared statements with `?` placeholders. No new endpoints; `api/receipts.php` is not modified. ✓

### index.html — renderEstimatesTable
- `'sold'` badge renders as `bg-primary` with `bi-check-circle` icon. ✓  
- Sell button (`btn-success`, `bi-cart`, `convertEstimateToSale(id)`) is wrapped in `${(est.status === 'draft' || est.status === 'printed') ? ... : ''}` — absent for 'sold'. ✓

### index.html — convertEstimateToSale
Fetches estimate, sets `window.pendingEstimateConversion = { estimateId, estimateNumber }`, calls `showSection('receipts')` (which calls `loadReceiptProducts()`, not `clearReceipt()` — safe), then in a 300 ms timeout pre-fills customer name, phone, `receiptItems`, calls `updateReceiptDisplay()`, shows the banner. ✓

### index.html — clearReceipt (line 3847)
Sets `receiptItems = []`, then `window.pendingEstimateConversion = null`, resets the form, hides the banner. Correctly clears conversion state on explicit Clear. ✓

### index.html — receipt form submit — catch block (line 5736)
`window.pendingEstimateConversion = null` is the first statement. ✓

### index.html — address validation (line 5676)
Guard is `if (!customerAddress && !window.pendingEstimateConversion)` — skipped during conversion. ✓

### JS syntax check
Coder's report records `node --check` exit 0 with no output. ✓

### Banner HTML (line 915)
`<div id="estimate-conversion-banner" class="alert alert-info mb-0 d-none">` is present in the receipt form card, above the receipt items. ✓

---

## Blocker

### B1 — Estimate is never marked 'sold': clearReceipt() nulls pendingEstimateConversion before the sold-PUT check runs

**File:** `index.html`, lines 5716–5718  
**Path:** Receipt form submit → `apiCall('api/receipts.php')` succeeds → `clearReceipt()` called at line 5716 → `clearReceipt()` unconditionally sets `window.pendingEstimateConversion = null` (line 3849) → control returns to line 5718, which tests `if (window.pendingEstimateConversion && result && result.id)` → condition is always `false` → `apiCall('api/estimates.php?id=…', { status:'sold', receipt_id })` is never executed.

**Consequence:** After a cashier converts an estimate to a sale and completes payment, the receipt is created correctly and stock deducts, but the estimate remains in `'draft'` or `'printed'` status indefinitely. The Sell button reappears on the same estimate, the estimate table shows no visual confirmation that the item was sold, and `receipt_id` is never stored. The core acceptance criterion — "the estimate status updates to 'sold'" — is not met.

**Correction:** Capture the conversion state before calling `clearReceipt()`, then use the captured value for the PUT call. Replace the sequence at lines 5716–5728 with:

```js
// Capture conversion state before clearReceipt() nulls it
const pendingConv = window.pendingEstimateConversion;
clearReceipt();
// Convert-to-sale: if this receipt was created from an estimate, mark it sold
if (pendingConv && result && result.id) {
  window.pendingEstimateConversion = null; // already null, belt-and-suspenders
  document.getElementById('estimate-conversion-banner').classList.add('d-none');
  try {
    await apiCall('api/estimates.php?id=' + pendingConv.estimateId, {
      method: 'PUT',
      body: JSON.stringify({ status: 'sold', receipt_id: result.id })
    });
  } catch (convErr) {
    console.error('Failed to mark estimate sold:', convErr);
  }
}
```

---

## Verdict

**CHANGES_REQUESTED** — one blocker remains (B1). All other acceptance criteria are correctly implemented.
