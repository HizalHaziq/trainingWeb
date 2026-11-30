# F1-R Failure-Injection Results Across All 12 Operational Boundaries

## Executive Summary

Stage F1-P specified that every boundary in the certificate issuance and revocation lifecycle must be subjected to deterministic failure injection to confirm that partial failures, unhandled exceptions, and system aborts fail closed without leaving unobservable corrupt state, phantom notifications, or destroyed file artifacts.

In Stage F1-R, all 12 operational boundaries were exercised in isolated UAT via `f1r_crash_and_failure_matrix.php` and `F1RRemediationSafetyTest.php`.

---

## 12-Boundary Results Matrix

| Boundary # | Lifecycle Boundary Injected | Mechanism | Observed System Behavior | Verification Status |
| :---: | :--- | :--- | :--- | :---: |
| **01** | **Before Temp Write (Render Failure)** | Exception thrown during vector QR generation | Transaction rolls back; 0 DB rows; 0 outbox rows; zero disk artifacts left behind | **PASS** |
| **02** | **After DB Insert, Before Temp Write** | Storage error injected before `Storage::put()` | Transaction rolls back; 0 DB rows; 0 outbox rows; zero disk artifacts | **PASS** |
| **03** | **During Temp Write (`put() === false`)** | Storage mock returns `false` on write | Detected immediately; temp cleaned; transaction rolls back; 0 DB rows | **PASS** |
| **04** | **Partial / Truncated Write (Disk Full)** | Temp file truncated before `%%EOF` | Post-write verification detects byte/hash mismatch; cleaned up; transaction rolls back | **PASS** |
| **05** | **After Temp Write, Before DB Commit** | Exception injected in transaction body post-staging | Database rolls back; temporary PDF unlinked; 0 DB rows; 0 outbox rows | **PASS** |
| **06** | **During Final PDF Promotion (Collision)** | Canonical file created by competitor before `link()` | POSIX `link()` fails with `EEXIST`; existing file preserved; competitor temp unlinked; cert marked `pdf_finalization_failed` | **PASS** |
| **07** | **Process Kill Between Commit & Promotion** | Subprocess terminated via `SIGKILL` post-commit | Process exits 137; DB row has `file_path=null`; `isValid()=false`; 0 outbox rows; recovery reconciles cleanly | **PASS** |
| **08** | **After Final Promotion, Before Outbox** | Database error on outbox creation | PDF is durable; `notification_pending_retry` flagged; `recoverInterruptedIssuance()` dispatches email idempotently | **PASS** |
| **09** | **During Outbox Notification Delivery** | Mail transport throws exception | Outbox status marked `failed`; retried by queue/scheduler without touching PDF | **PASS** |
| **10** | **Revocation: Derived PDF Staging Failure** | Storage error staging `certificates/revoked/` | Transaction rolls back; original PDF preserved byte-for-byte; status remains valid | **PASS** |
| **11** | **Revocation: Outbox Dispatch Failure** | Exception on `sendCertificateRevoked()` | Status is revoked; original and derived PDFs intact; outbox retried safely | **PASS** |
| **12** | **Reissue Refusal Post-Revocation** | Attempted reissue on revoked certificate | Refused by F2/F3 versioning boundary; original and derived PDFs 100% intact | **PASS** |

Technical evidence artifact: [docs/post-audit-repair/evidence/f1-r/crash-and-failure-injection-results.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-r/crash-and-failure-injection-results.json).
