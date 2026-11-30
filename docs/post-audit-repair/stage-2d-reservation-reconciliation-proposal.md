# Stage 2D Historical Reservation Reconciliation Proposal (`Approval E — AUD-010`)

**Date:** 2026-11-13  
**Review Status:** **REVIEWED — AWAITING RECORD-LEVEL OWNER APPROVAL (`Approval E`)**  
**Data Integrity Status:** Zero rows modified; all `9` held rows in `company_training` (plus `1` held row in `company_training_staging`) preserved identically.

---

## 1. Sanitized Record-by-Record Audit of `company_training.seat_reservations` (`status = 'held'`)

No real participant names, emails, phones, or organization names are published below:

| `sr_id` | `reg_id` | Reference | Reg Status (`sponsorship`) | Hold Status (`expires_at`) | Payment State (`id:provider:env:status:cents`) | Capacity Impact Today | Proposed Corrected State | Supporting Evidence & Risk |
|---:|---:|---|---|---|---|---|---|---|
| **1** | 1 | `REG-LOCAL-FIXTURE-001` | `pending` (`company`) | `held` (`NULL`) | `1:simulated:sandbox:pending:45000` | Consumes 1 seat on **completed** Session `1` | Set `registrations.status = 'cancelled'`, `seat_reservations.status = 'expired'` (or purge with demo fixtures) | Early local test fixture (`pending`, `0` paid) left on closed historical Session `1`. **Risk:** Low (session ended). |
| **2** | 2 | `REG-01M60TXAPFV2PGB7YY9GBN9J1Z` | **`confirmed`** (`company`) | **`held`** (`2026-10-30 16:44:30`) | `2:billplz:sandbox:succeeded:35000` (vs `total_cents=45000`) | Consumes 1 seat on completed Session `1`; **blind expiry would corrupt a paid confirmed booking** | Set `seat_reservations.status = 'committed'`, `expires_at = NULL`; preserve `registrations.status = 'confirmed'`, record audit note on RM 100 (`35,000` vs `45,000`) fee variance | Paid `billplz:sandbox` succeeded payment + `confirmed` registration. **Risk:** High if `reservations:expire` runs before fix (`confirmed` seat wrongly expired). **Capacity effect:** `0`. **Financial effect:** `0` (preserve historical RM 350 ledger). |
| **4** | 4 | `REG-01M60TXSDT9YWM0QES8F9WH7Q1` | `awaiting_approval` (`company`) | `held` (`2026-10-30 16:44:45`) | `4:simulated:sandbox:pending:45000` | Consumes 1 seat on completed Session `1` | Admin decision (likely `cancelled` + seat `expired` since Session `1` ended without payment or approval) | Unapproved corporate booking after session ended (`paid=0`). **Capacity effect:** `-1` held on completed session. **Financial effect:** `0`. |
| **7** | 7 | `REG-01M657CC5F11FZMFS49WCXGRY5` | `awaiting_payment` (`self`) | `held` (`2026-10-30 09:54:23`) | `7:simulated:sandbox:pending:45000` | Already expired 15-min hold on open Session `4` | Set `seat_reservations.status = 'expired'`, `registrations.status = 'cancelled'`, `payments.status = 'cancelled'` (matching normal `reservations:expire` flow) | Expired self checkout from `2026-10-30` (`paid=0`). **Capacity effect:** releases `1` held seat cleanly on Session `4`. **Financial effect:** `0`. |
| **8** | 8 | `REG-01M657CJFWGE6JW9M7GJ2ACMHP` | `awaiting_approval` (`company`) | `held` (`2026-11-01 09:39:30`) | `8:simulated:sandbox:pending:45000` | Consumes 1 held seat on open Session `4` | Admin explicit UI decision (`Approve` -> `confirmed` + `committed`, or `Reject`/`Cancel` -> `expired`) | Pending corporate review since `2026-10-30`/`11-01` (`paid=0`). **Risk:** Automated expiry should NOT silently reject awaiting-approval corporate bookings without admin notice. |
| **14** | 16 | `REG-01M65WVDTNGC4TQ6BE29401SNV` | `awaiting_payment` (`self`) | `held` (`2026-10-30 16:09:37`) | `13:simulated:sandbox:pending:45000` | Already expired 15-min hold on open Session `4` | Set `seat_reservations.status = 'expired'`, `registrations.status = 'cancelled'`, `payments.status = 'cancelled'` | Expired self checkout from `2026-10-30` (`paid=0`). **Capacity effect:** releases `1` held seat cleanly on Session `4`. **Financial effect:** `0`. |
| **17** | 19 | `REG-01M65X2WT6X1JGHNXEWGC99EPB` | **`confirmed`** (`company`) | **`held`** (`2026-11-01 15:58:41`) | `18:simulated:sandbox:pending:45000` | Consumes 1 seat on **open** Session `4`; **blind expiry would drop a confirmed seat** | Set `seat_reservations.status = 'committed'`, `expires_at = NULL`; keep `registrations.status = 'confirmed'` | Confirmed company registration whose seat metadata stayed `held` due to pre-Stage-1 approval code (`paid=0`, billed under company approval). **Capacity effect:** `0` (`held` -> `committed`, prevents false expiry). |
| **19** | 21 | `REG-01M65X77P3DER6KRJ6Z1YY960X` | **`confirmed`** (`company`) | **`held`** (`2026-11-01 16:01:04`) | `21:simulated:sandbox:pending:45000` | Same as `sr_id = 17` on open Session `4` | Set `seat_reservations.status = 'committed'`, `expires_at = NULL` | Same root cause as `sr_id = 17`. **Capacity effect:** `0`. **Financial effect:** `0`. |
| **21** | 23 | `REG-01M65XA1HK3528EZCC545AA764` | **`confirmed`** (`company`) | **`held`** (`2026-11-01 16:02:36`) | `24:simulated:sandbox:pending:45000` | Same as `sr_id = 17` on open Session `4` | Set `seat_reservations.status = 'committed'`, `expires_at = NULL` | Same root cause as `sr_id = 17`. **Capacity effect:** `0`. **Financial effect:** `0`. |

*(Staging note: `company_training_staging` additionally contains `1` `held` and `2` `committed` seat reservations, left untouched.)*

---

## 2. Two Mutually Exclusive Approval Paths (`Approval E`)

**Option E1 — Targeted Historical Reconciliation in `company_training` (requires pre-change SHA-256 backup):**
1. Execute verified `mysqldump --single-transaction` on `company_training` -> store with SHA-256 receipt (e.g., `backup_pre_aud010_YYYYMMDD.sql.sha256`).
2. Rehearse exact `sr_id`-keyed transition script first in a cloned disposable DB (`company_training_testing`), then run:
   - Promote `sr_id IN (2, 17, 19, 21)` -> `status = 'committed'`, `expires_at = NULL` (preserving all `4` `confirmed` bookings; append audit log entries referencing RM 100 historical variance on `reg_id = 2`).
   - Expire `sr_id IN (7, 14)` -> `expired` + `cancelled` registration/payment (`-2` abandoned holds on Session `4`).
   - Admin explicit disposition for `sr_id IN (1, 4, 8)`.
3. Verify post-change invariant SQL returns `0`:  
   `SELECT COUNT(*) FROM seat_reservations sr JOIN registrations r ON r.id=sr.registration_id WHERE r.status='confirmed' AND sr.status='held'`.
4. **Rollback:** Restore full schema cleanly from verified `backup_pre_aud010_*.sql` snapshot.

**Option E2 — Clean Production Initialization (Alternative if `company_training` is purely evaluation/demo data):**
- Leave `company_training` frozen as-is for local demonstration; initialize a brand-new empty production DB (`php artisan migrate --force` + approved real admin & company seeders) when deploying for UAT/launch, avoiding historical fixture reconciliation in live data altogether.
