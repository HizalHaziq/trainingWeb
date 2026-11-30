# Filament Administration & Role-Permission Audit Report

**Audit Date:** 2026-11-30  
**Admin Stack:** Filament 5 on Laravel 13, Spatie Permission RBAC, Livewire 4  
**Environment:** Isolated Audit Sandbox (`http://127.0.0.1:8191/admin` & HTTPS proxy `https://127.0.0.1:8491/admin`)  
**Evidence Logs:** `.runtime/business-workflow-audit/e2e-results.json`, `.runtime/business-workflow-audit/screenshots/09-admin-dashboard-1366.png`, `10-admin-reg20.png`, `11-admin-payments.png`

---

## 1. Filament Route Coverage (`ADM-ROUTES` — 18 Routes Audited)

Authenticated as `SuperAdmin` in Chromium, all **18 active administration routes** loaded cleanly with HTTP `200`, `0` uncaught JS page errors, `0` server 500s, and `0` `axe-core` WCAG 2.1 AA violations on the audited admin views (`admin-dashboard`: 31 passes / 0 violations; `admin-view-registration`: 33 passes / 0 violations; `admin-payments`: 31 passes / 0 violations):

- `/admin` (Dashboard overview & operational widgets — `09-admin-dashboard-1366.png`)
- `/admin/trainings` (Training programmes)
- `/admin/training-sessions` (Training sessions & schedule management)
- `/admin/venues` (Training venues)
- `/admin/instructors` (Instructors)
- `/admin/companies` (Company directory & verification)
- `/admin/company-users` (Company portal users)
- `/admin/registrations` & `/admin/registrations/6` (20-participant corporate booking view — `10-admin-reg20.png`)
- `/admin/registration-participants` (Participant roster & withdrawal approvals)
- `/admin/payments` (Stripe test payments, reconciliation & CSV export — `11-admin-payments.png`)
- `/admin/refunds` (Finance refund requests & approvals)
- `/admin/receipts` (Private receipts)
- `/admin/certificates` (Certificate issuance, download & revocation)
- `/admin/course-evaluations` (Evaluation submissions & analytics)
- `/admin/waitlist-entries` (Waitlist queue & offers)
- `/admin/banners` (Homepage banners)
- `/admin/reports` (Completion, financial & operational reports)
- `/admin/users` (Staff accounts & role management)

**Retired Route Confirmed (`TRN-02`):** `/admin/attendance` returned HTTP `404` consistent with the 2026-11-23 Attendance Removal scope change (`docs/attendance-removal/ATTENDANCE-REMOVAL-REPORT.md`).

---

## 2. Staff Role-Based Access Control Matrix (`SEC-RBAC`)

Verified across **3 distinct staff roles** in real browser sessions (`failures=[]`) plus PHPUnit Gate/Policy tests:

| Role | Registrations & Participants | Payments | Refunds (`refunds.manage`) | Users / Staff Management | Attendance (Retired) | Observed Result |
|---|---|---|---|---|---|---|
| **Super Admin** | Full access | Full access | Allowed | Full access | Disabled (`404` / Policy `false`) | `PASS` |
| **Registration Staff** | View / manage registrations & approve participant withdrawals (cannot bypass company approval) | Read-only / operational view | **Denied (`403` / Gate `false`)** (`WDR-14`) | **Denied (`403`)** | Disabled | `PASS` |
| **Finance Officer** | Read-only financial context | Full payment reconciliation & CSV export | **Allowed** (`WDR-13`, `WDR-16`) | **Denied (`403`)** | Disabled | `PASS` |
| **Company Portal User** | Scoped to own company in `/company/*` only | Scoped to own company (`can_manage_billing`) | **Denied** | **Denied (`302` away from `/admin`)** (`SEC-CO-ADM`) | N/A | `PASS` |
| **Attendance Officer** *(in prompt Section 5/19)* | N/A | N/A | N/A | N/A | **Retired with Attendance module** | `MISSING` *(See `BLK-05`)* |

---

## 3. Admin Operational & Reporting Defects Fixed

1. **`DEF-04` (P2 — Fixed & Retested):** Rescheduling a session (including `venue_id` changes) in `app/Actions/UpdateTrainingSessionSchedule.php` did not automatically dispatch schedule-change notifications to affected corporate billing contacts and active participants. Wired post-commit `NotificationService::sendSessionCancelledOrPostponed()` and scoped company fan-out to billing email + non-withdrawn participants (preserving self-sponsored behavior); verified in `OPS-04` (`delta=8` notifications sent) and `Stage2cNotificationDeliveryTest` + `BusinessWorkflowAuditRegressionTest`.
2. **`DEF-07` (P2 — Fixed & Retested):** `app/Filament/Resources/Payments/PaymentResource.php` CSV export (line 558) exported `amount_cents` under `Paid Amount (MYR)` even when a payment was `Pending`, `Failed`, or `Cancelled` (`paid_amount_cents=0`). Fixed to export `paid_amount_cents` for settled payments and `0.00` for non-settled statuses; verified in `BusinessWorkflowAuditRegressionTest`.
3. **`DEF-08` (P2 — Fixed & Retested):** `app/Services/ReportService.php::getTrainingCompletionSummary()` included withdrawn participants in completion denominators. Fixed with `->whereNull('withdrawn_at')`; verified in `BusinessWorkflowAuditRegressionTest`.
