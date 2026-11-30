# Database Integrity & Financial Reconciliation Report

**Audit Date:** 2026-11-30  
**Audit Database Reconciled:** `company_training_audit_testing` (isolated socket-only MySQL 8.4.13; stopped after audit)  
**Protected Databases Verified Read-Only:** `company_training` (Development, `127.0.0.1:33060`) & `company_training_staging` (Staging, `127.0.0.1:33060`)  
**Evidence:** `.runtime/business-workflow-audit/reconciliation-results.json`, `pre-audit-db-fingerprint.txt`, `post-audit-db-fingerprint.txt`

---

## 1. Protected Database Pre-Audit vs Post-Audit Integrity Proof

| Protected Database | Tables | Migrations | Latest Migration | Pre vs Post Diff (`diff -u`) | Historical Data Status |
|---|---:|---:|---|---|---|
| `company_training` (Development) | 52 | 21 | `2026_11_30_004214_add_withdrawal_to_registration_participants` | **0 bytes changed (52/52 tables identical row counts & checksums)** | **100% Intact** |
| `company_training_staging` (Staging) | 46 | 14 | `2026_10_29_072138_add_stripe_test_identifiers_to_payment_infrastructure` | **0 bytes changed (46/46 tables identical row counts & checksums)** | **100% Intact (7 migrations behind dev)** |

- **New Database Migrations Introduced During Audit:** `0` (no schema changes required for `DEF-01`..`DEF-10`).
- **Automated Testing Isolation Verified:** `training_test` MySQL user has privileges strictly limited to `company_training_testing`; `tests/TestCase.php` aborts unless `APP_ENV=testing` and DB name ends in `_testing`.

---

## 2. Controlled Audit Transaction Reconciliation (`company_training_audit_testing`)

**Aggregate Record Counts:** `12` registrations, `2` company invoices, `12` payments, `4` receipts, `1` refund, `1` webhook event (`sig_ok:processed`), `2` certificates (`1` valid, `1` revoked), `56` outbox notifications (`56` sent, `0` failed).

| # | Booking Ref | Type | Sess | Status | Seats (Act/Wd) | Total (MYR) | Approval | Invoice | Payment (`Provider/Env/Status/Paid/Recon`) | Receipt PDF | Refunds | Certs |
|---:|---|---|---:|---|---|---:|---|---|---|---|---:|---:|
| 1 | `REG-HISTORICAL-AUDIT-001` | company | 5 | `confirmed` | 1 (1/0) | 500.00 | No (hist) | None | `PAY-HISTORICAL-AUDIT-001` (`stripe/test/succeeded/500.00/matched`) | `RCP-20261130-O3WH3` (OK) | 0.00 | 1 (revoked) |
| 2 | `REG-IND-ENDED-001` | self | 5 | `confirmed` | 1 (1/0) | 500.00 | No | None | `PAY-IND-ENDED-001` (`stripe/test/succeeded/500.00/matched`) | `RCP-20261130-M4UUM` (OK) | 0.00 | 1 (valid) |
| 3 | `REG-01M8N3JQKEZVZ886JMCAS8PPG6` | self | 1 | `awaiting_payment` | 1 (1/0) | 500.00 | No | None | `PAY-01M8N3JQKKVK2PHBXMKQ1DZWBR` (`stripe/test/pending/0.00/unreconciled`) | None | 0.00 | 0 |
| 4 | `REG-01M8N3KC5MN5ATHXBKGJ23ATZ9` | company | 1 | `rejected` | 1 (1/0) | 500.00 | Yes (rejected) | None | None | None | 0.00 | 0 |
| 5 | `REG-01M8N3KDS61KCC6613R7RCQQTN` | company | 1 | `confirmed` | 4 (4/1) | 2,500.00 | Yes (approved) | `INV-01M8N3KNA0ST5PGD4154GXWP98` (`paid`, qty=5, 2,500.00) | `PAY-01M8N3P1Z4EYMT4C220Z2SRQCR` (`stripe/test/succeeded/2,500.00/matched`) | `RCP-20261130-E0KAD` (OK) | 500.00 | 0 |
| 6 | `REG-01M8N3KHNRKFNBR07CT7TPN1KM` | company | 2 | `awaiting_payment` | 20 (20/0) | 8,000.00 | Yes (approved) | `INV-01M8N3KPK4MR1T9045R2MXWMJD` (`issued`, qty=20, 8,000.00) | `PAY-01M8N3P24MM565031N429AYMJC` (`stripe/test/succeeded/100.00/mismatched`, `res=true`) | None | 0.00 | 0 |
| 7 | `REG-01M8N3P13TZ2KP251G154V7D01` | self | 3 | `cancelled` | 1 (1/0) | 500.00 | No | None | `PAY-01M8N3P13Z8R983MERN14NRMYS` (`simulated/local/cancelled/0.00/unreconciled`) | None | 0.00 | 0 |
| 8 | `REG-01M8N3P1B6F6S61ZCEAS982BXP` | self | 3 | `awaiting_payment` | 1 (1/0) | 500.00 | No | None | `PAY-01M8N3P1BA4T9DYPTNB2CC5746` (`simulated/local/pending/0.00/unreconciled`) | None | 0.00 | 0 |
| 9 | `REG-01M8N3P1VA4EQ8N65ZJYQF952W` | company | 6 | `awaiting_approval` | 2 (2/0) | 1,000.00 | Yes (pending) | None | None | None | 0.00 | 0 |
| 10 | `REG-01M8N3P2BV51WK44KZDRVZRRTF` | self | 7 | `cancelled` | 1 (1/0) | 500.00 | No | None | `PAY-01M8N3P2MAEM1V3EAVCNVSVMN8` (`stripe/test/succeeded/500.00/requires_resolution`, `res=true`) | `RCP-20261130-MSXBS` (OK) | 0.00 | 0 |
| 11 | `REG-01M8N3P2KADD7SE8SKMJM7E9ZA` | self | 7 | `awaiting_payment` | 1 (1/0) | 500.00 | No | None | `PAY-01M8N3P2KCV263TZWARABG8MW2` (`simulated/local/pending/0.00/unreconciled`) | None | 0.00 | 0 |
| 12 | `REG-01M8N3P2V6HTDD1WNHXD2QYYKX` | self | 1 | `awaiting_payment` | 1 (1/0) | 500.00 | No | None | `PAY-01M8N3P2WE674DBG5CWWP1QKR5` (`stripe/test/failed/0.00/unreconciled`) | None | 0.00 | 0 |

---

## 3. Orphan, Duplicate, Capacity & Integrity Assertions

| Integrity Check | Count Found | Expected | Result |
|---|---:|---:|---|
| Orphaned registrations / participants / invoices / payments / receipts / refunds / certificates | `0` | `0` | `PASS` |
| Duplicate invoice numbers (`company_invoices.number`) | `0` | `0` | `PASS` |
| Duplicate receipt numbers (`receipts.number`) | `0` | `0` | `PASS` |
| Duplicate certificate numbers (`certificates.number`) | `0` | `0` | `PASS` |
| Duplicate payment references (`payments.reference`) | `0` | `0` | `PASS` |
| Multiple receipts per payment / multiple invoices per registration | `0` | `0` | `PASS` |
| Withdrawn participants holding active certificates | `0` | `0` | `PASS` |
| Missing receipt PDFs on private `audit_testing` storage disk | `0` (`4/4` verified on disk) | `0` | `PASS` |
| Oversold training sessions across all 7 sessions | `0` | `0` | `PASS` |
| Total financial / capacity reconciliation discrepancies | **`0`** | **`0`** | **`PASS`** |
