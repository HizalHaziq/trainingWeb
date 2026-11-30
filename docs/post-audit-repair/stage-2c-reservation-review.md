# Stage 2C Historical Reservation Review — Read-Only Audit & Repair Proposal (`AUD-010`)

**Date:** 2026-11-13  
**Issue:** `AUD-010 — Nine historical held reservation records`  
**Status:** **APPROVAL PENDING — NO HISTORICAL RECORDS MODIFIED**  
**Stage 2C Action Taken:** Strict read-only inspection only; all `9` held rows in `company_training` (plus `1` held row in `company_training_staging`) preserved untouched.

---

## 1. Read-Only Inventory of `company_training.seat_reservations` (`status = 'held'`)

Observed directly via read-only MySQL query on `2026-11-13`:

| `sr_id` | `reg_id` | Reference | Seats | `expires_at` | Reg Status | Sponsorship | `total_cents` | Session (`id`:status) | Payment State (`id:provider:env:status:cents`) | Classification & Evidence |
|---:|---:|---|---:|---|---|---|---:|---|---|---|
| **1** | 1 | `REG-LOCAL-FIXTURE-001` | 1 | `NULL` | `pending` | `company` | 45,000 | `1`: `completed` | `1:simulated:sandbox:pending:45000` | Early fixture row with null expiry on a `completed` session (`paid=0`). |
| **2** | 2 | `REG-01M60TXAPFV2PGB7YY9GBN9J1Z` | 1 | `2026-10-30 16:44:30` | **`confirmed`** | `company` | 45,000 | `1`: `completed` | `2:billplz:sandbox:succeeded:35000` | **Critical contradiction:** Booking is `confirmed` with a succeeded `billplz` payment (`35,000` vs `45,000` total — RM 100 mismatch) yet `seat_reservation` stayed `held` instead of `committed`. Running blind expiry would cancel/release a paid confirmed seat! |
| **4** | 4 | `REG-01M60TXSDT9YWM0QES8F9WH7Q1` | 1 | `2026-10-30 16:44:45` | `awaiting_approval` | `company` | 45,000 | `1`: `completed` | `4:simulated:sandbox:pending:45000` | Unapproved corporate booking left `held` after session `1` completed (`paid=0`). |
| **7** | 7 | `REG-01M657CC5F11FZMFS49WCXGRY5` | 1 | `2026-10-30 09:54:23` | `awaiting_payment` | `self` | 45,000 | `4`: `open` | `7:simulated:sandbox:pending:45000` | Abandoned self-sponsored checkout whose 15-min hold expired `2026-10-30` (`paid=0`). |
| **8** | 8 | `REG-01M657CJFWGE6JW9M7GJ2ACMHP` | 1 | `2026-11-01 09:39:30` | `awaiting_approval` | `company` | 45,000 | `4`: `open` | `8:simulated:sandbox:pending:45000` | Unreviewed corporate booking on open session `4` (`paid=0`). |
| **14** | 16 | `REG-01M65WVDTNGC4TQ6BE29401SNV` | 1 | `2026-10-30 16:09:37` | `awaiting_payment` | `self` | 45,000 | `4`: `open` | `13:simulated:sandbox:pending:45000` | Abandoned self-sponsored checkout whose hold expired `2026-10-30` (`paid=0`). |
| **17** | 19 | `REG-01M65X2WT6X1JGHNXEWGC99EPB` | 1 | `2026-11-01 15:58:41` | **`confirmed`** | `company` | 45,000 | `4`: `open` | `18:simulated:sandbox:pending:45000` | **Confirmed company booking (`paid=0`) with `held` seat.** Blind expiry (`reservations:expire`) would wrongly expire seats because `expires_at` (`2026-11-01`) was never cleared on confirmation (pre-Stage-1 bug). |
| **19** | 21 | `REG-01M65X77P3DER6KRJ6Z1YY960X` | 1 | `2026-11-01 16:01:04` | **`confirmed`** | `company` | 45,000 | `4`: `open` | `21:simulated:sandbox:pending:45000` | **Same as `sr_id=17`:** confirmed corporate booking with stale `held` + stale `expires_at`. |
| **21** | 23 | `REG-01M65XA1HK3528EZCC545AA764` | 1 | `2026-11-01 16:02:36` | **`confirmed`** | `company` | 45,000 | `4`: `open` | `24:simulated:sandbox:pending:45000` | **Same as `sr_id=17`:** confirmed corporate booking with stale `held` + stale `expires_at`. |

*Note:* `company_training_staging` additionally contains `1` `held` and `2` `committed` seat reservation rows (left untouched).

---

## 2. Why Blind Execution of `reservations:expire` Is Unsafe Before Approval E

Four of the `9` rows (`sr_id = 2, 17, 19, 21`) already have `registrations.status = 'confirmed'`! Pre-Stage-1 code left their `seat_reservations.status = 'held'` and stale `expires_at` timestamps in the past (`2026-10-30` / `2026-11-01`). Even though Stage 1 fixed ongoing workflows, running `reservations:expire` directly against `company_training` before reconciling these historical rows—or before confirming whether `company_training` data is even retained for production vs discarded as demo data—would create inconsistent seat states.

---

## 3. Proposed Reconciliation Plan (Requires Explicit Human **Approval E**)

1. **Pre-Requisite Backup:** Take a verified SHA-256 SQL dump (`mysqldump --single-transaction`) immediately before applying any approved SQL/Artisan patch.
2. **Row-by-Row Proposed Transitions (Subject to Business Owner Decision on Demo Purge vs Retention):**
   - **Group 1 — Already `confirmed` bookings (`sr_id = 2, 17, 19, 21`):**
     - *Proposed change:* Set `seat_reservations.status = 'committed'`, `expires_at = NULL`.
     - *Financial note on `sr_id = 2`:* Confirm with business owner whether the RM `350.00` Billplz sandbox payment vs `450.00` `total_cents` reflects a historical discount/fee change (record audit note; do not alter historical payment amount).
     - *Capacity effect:* `0` change (`held` and `committed` both consume capacity, except future expiry will no longer accidentally release `4` confirmed seats).
   - **Group 2 — Expired `self` / `awaiting_payment` holds on `open` session `4` (`sr_id = 7, 14`):**
     - *Proposed change:* Transition to `seat_reservations.status = 'expired'` and `registrations.status = 'cancelled'` (matching normal expiry).
     - *Capacity effect:* Frees `2` seats on Session `4`. Financial effect: `0` (all payments pending `simulated`).
   - **Group 3 — Stale unapproved rows on already-`completed` session `1` (`sr_id = 1, 4`):**
     - *Proposed change:* Confirm whether these historical evaluation fixtures should be cancelled/archived (`status = 'cancelled'`, seat `expired`) or pruned entirely prior to go-live.
   - **Group 4 — `awaiting_approval` company booking on `open` session `4` (`sr_id = 8`):**
     - *Proposed change:* Admin manually reviews (`approve` -> commits seat, or `reject`/`cancel` -> releases `1` seat) in Filament rather than automated expiry.
3. **Rollback & Verification Method:** Restore pre-change dump on failure; verify via read-only invariant queries (`SELECT COUNT(*) FROM seat_reservations sr JOIN registrations r ... WHERE r.status='confirmed' AND sr.status!='committed'` must equal `0`) and run full regression suite in cloned DB first.
