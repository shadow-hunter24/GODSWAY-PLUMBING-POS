# Review: mobile-estimate-improvements

## Evidence summary

**Diff source:** `git diff HEAD` on the working tree.  
**Verification notes:** No explicit coder verification notes in the commit log; the most recent commit is `docs: add full setup and Tailscale installation guide` (HEAD). The changes are uncommitted, so no test evidence is recorded.  
**Files modified:** `api/estimates.php` and `mobile/estimate.html` only. ✓ Constraint satisfied.

---

## Change 1 — Quantity parsing from hyphen/equals (`api/estimates.php`, lines 103–110)

**What the diff does:**  
Inside the `else` branch of the leading-qty check, a new `preg_match('/^(.+?)\s+[-=]\s*(\d+)$/', ...)` block is added before the existing `x 3` check, using capture group `$mhe[1]` for the product name and `$mhe[2]` for the quantity.

**Requirement check:**
- Pattern is `/^(.+?)\s+[-=]\s*(\d+)$/` — requires at least one whitespace character before the `-` or `=`. ✓ "PPR pipe 20mm - 5" matches → qty=5, name="PPR pipe 20mm". ✓
- "Elbow 90 PVC-10" — the `-` has no whitespace before it, so `\s+` does not match. ✓ Not matched.
- Runs before the trailing `x 3` check. ✓
- Guard `$q > 0 && $q <= 9999` unchanged from existing pattern. ✓
- The `/u` flag is absent (the existing `x 3` pattern has it; the new one does not). The pattern contains no Unicode meta-sequences and operates on ASCII separators and digits only, so this is harmless.

No issues found.

---

## Change 2 — Full-screen estimate detail overlay (`mobile/estimate.html`)

**Overlay HTML** (`#estimate-view-overlay`, lines 448–486):  
- `position: fixed`, `z-index: 1000`, `overflow-y: auto`. ✓
- Sticky header bar with estimate number (`#ov-est-number`), status badge (`#ov-est-badge`), Share/PDF button (`#ov-share-btn`), close button (`#ov-close-btn`). ✓
- Customer name and phone in `#ov-customer-info`. ✓
- Created-by and date in `#ov-meta`. ✓
- Items table with `thead`/`tbody`(`#ov-items-body`)/`tfoot` showing subtotal and total. ✓
- Sell button (`#ov-sell-btn`) inside `#ov-sell-btn-wrap` shown only when `status === 'draft' || status === 'printed'`. ✓

**`loadRecent()` changes:**  
- View button added to each row alongside existing Sell button. ✓
- `viewBtn.addEventListener('click', ...)` stops propagation and calls `openEstimateOverlay`. ✓
- `row.addEventListener('click', ...)` now calls `openEstimateOverlay` instead of inline expand. ✓

**`openEstimateOverlay` / `closeEstimateOverlay`:**  
- Fetches full estimate via `apiFetch(API + '?id=' + ...)`. ✓
- Overlay closes on close button tap (`$('ov-close-btn').addEventListener('click', closeEstimateOverlay)`). ✓
- `body.style.overflow = 'hidden'` while open, restored to `''` on close. ✓
- Sell button in overlay closes overlay and calls `openSaleCard(id)`. ✓

**Minor observation (not a blocker):** `var recentExpanded = null;` (line 496) is now dead code — the variable is declared but never read after the old row-click handler was removed. It has no effect on correctness.

No issues found.

---

## Change 3 — Share estimate as PDF to WhatsApp (`mobile/estimate.html`)

**Share button handler:**  
- Guard: `if (!full) { alert(...); return; }` protects against clicking before data loads. ✓
- `printHtml` string uses `esc()` for all server-supplied values (`product_name`, `estimate_number`, `customer_name`, `customer_phone`, `companySettings.*`, `created_at`). ✓
- `shareText` is plain text (passed to `navigator.share({ text: ... })`); no HTML escaping needed. ✓
- `companySettings` has hardcoded defaults and is populated by `loadCompanySettings()` early in page init; `subtitle`, `location`, `phone` fields are set there. No null-dereference risk. ✓
- `window.open('', '_blank')` → writes HTML → `pw.print()` after 500 ms timeout. ✓
- `navigator.share` called with `{ title, text }` if available; `.catch` suppresses user-dismiss rejections. ✓
- Fallback `else if (!pw)` alerts if neither popup nor share API is available. ✓
- "QUOTATION ONLY — NOT A RECEIPT" present in both `printHtml` footer and `shareText`. ✓
- `window.open` and `navigator.share` both execute when both are available (by design per the spec: "Also calls navigator.share() if available"). ✓

No issues found.

---

## Verdict

No blockers identified. All three changes implement the required behaviour as specified. Only the two allowed files were modified. No additional behaviour was introduced beyond what the task required.
