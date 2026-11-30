# Booking Capacity & Real Multi-Process Concurrency Report

**Audit Date:** 2026-11-30  
**Database Engine:** Isolated Oracle MySQL 8.4.13 (`company_training_audit_testing`, InnoDB row-level `SELECT ... FOR UPDATE` locking)  
**Test Harness:** `.runtime/business-workflow-audit/run_backend_and_concurrency_audit.php` spawning true parallel PHP OS processes via `.runtime/business-workflow-audit/concurrency_worker.php`  
**Evidence Log:** `.runtime/business-workflow-audit/backend-audit-results.json`, `.runtime/business-workflow-audit/reconciliation-results.json`

---

## 1. Real Multi-Process OS Concurrency Stress Tests (`CAP-11`, `CAP-12`)

Unlike single-process mocked tests, these tests launched simultaneous independent PHP OS processes competing for the exact same MySQL `training_sessions` row lock at the same instant.

### Test 1: `CAP-11` — 6 Concurrent Individual Bookings on a 2-Seat Session (Session #3)
- **Session Capacity:** `2` seats
- **Concurrent OS Workers:** `6` simultaneous PHP processes executing `BookingService`
- **Observed Outcome:**
  - **Exact Winners (`2`):**
    - Worker #3 -> `REG-01M8N3P1B6F6S61ZCEAS982BXP` (`1` seat)
    - Worker #5 -> `REG-01M8N3P13TZ2KP251G154V7D01` (`1` seat)
  - **Clean Rejections (`4`):** Workers #1, #2, #4, #6 all rejected with `"This session is fully booked."`
  - **Resulting Session Occupancy:** `reserved=2`, `available=0`, **oversold = `0`**
- **Verdict:** **`PASS`**

### Test 2: `CAP-12` — 4 Concurrent 2-Seat Corporate Group Bookings on a 3-Seat Session (Session #6)
- **Session Capacity:** `3` seats
- **Concurrent OS Workers:** `4` simultaneous PHP processes each submitting a 2-employee corporate cohort (`8` requested seats total)
- **Observed Outcome:**
  - **Exact Winner (`1`):** Worker #1 -> `REG-01M8N3P1VA4EQ8N65ZJYQF952W` (`2` seats, `awaiting_approval`)
  - **Clean Rejections (`3`):** Workers #2, #3, #4 all rejected with `"Only 1 seat(s) remaining for this training session."`
  - **Partial Bookings Created:** `0`
  - **Resulting Session Occupancy:** `reserved=2`, `available=1`, **oversold = `0`**
- **Verdict:** **`PASS`**

---

## 2. Lifecycle Capacity Integrity Checks (`CAP-04`, `CAP-10`, `IND-25`, `PAY-28`)

| Check ID | Scenario | Observed Behavior & Evidence | Status |
|---|---|---|---|
| `CAP-04` | Confirmation must not double-count seats | Settling 5-seat corporate booking `REG-01M8N3KDS61KCC6613R7RCQQTN` kept Session #1 available seats identical (`before=24`, `after=24`) | `PASS` |
| `CAP-10` | Repeated withdrawal approval must not double-release seats | Re-running withdrawal approval for the same participant was rejected; `seat_count` remained `4` and Session #1 available seats remained `24` | `PASS` |
| `IND-25` | Expired individual seat hold release | Expiring hold on 1-seat Session #7 (`REG-01M8N3P2BV51WK44KZDRVZRRTF`) transitioned booking to `cancelled` and restored `available=1` | `PASS` |
| `PAY-28` | Late Stripe webhook after expiry must NOT oversell | After a new customer took the released seat (`REG-01M8N3P2KADD7SE8SKMJM7E9ZA`), delivering a late `succeeded` webhook for the expired booking flagged `resolution_required=true` & `reconciliation_status='requires_resolution'`, preserved the payment & receipt for Finance review, and kept Session #7 at `occupied=1 / capacity=1` (**zero overselling**) | `PASS` |

---

## 3. Post-Audit Session Capacity Reconciliation (All 7 Audit Sessions)

| Session ID | Training | Status | Capacity | Occupied (`reservedSeatsCount()`) | Available (`availableSeats()`) | Sum == Cap | Oversold |
|---:|---|---|---:|---:|---:|:---:|:---:|
| 1 | Road Safety Audit Practitioner | `open` | 30 | 6 | 24 | Yes | No |
| 2 | Road Safety Audit Practitioner | `open` | 25 | 20 | 5 | Yes | No |
| 3 | Road Safety Audit Practitioner | `open` | 2 | 1 | 1 | Yes | No |
| 4 | Community Road Safety Awareness Briefing | `open` | 25 | 0 | 25 | Yes | No |
| 5 | Road Safety Audit Practitioner | `completed` | 20 | 2 | 18 | Yes | No |
| 6 | Road Safety Audit Practitioner | `open` | 3 | 2 | 1 | Yes | No |
| 7 | Road Safety Audit Practitioner | `open` | 1 | 1 | 0 | Yes | No |

**Conclusion:** Database-backed pessimistic locking (`SELECT ... FOR UPDATE`), atomic hold release, late-payment oversell protection, and withdrawal seat tracking all passed with **0 capacity discrepancies**.
