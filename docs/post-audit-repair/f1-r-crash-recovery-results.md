# F1-R Cross-Resource Crash & Failure Recovery Results

## Executive Summary

Cross-resource operations spanning MySQL ACID transactions, local POSIX filesystem modifications, and notification outbox tables cannot achieve distributed two-phase commit atomicity without explicit reconciliation architecture. Stage F1-P identified that an uncoordinated failure (such as an immediate process termination or storage failure occurring after database commit but before PDF promotion) left the system in an ambiguous state: a database row existed, but the canonical PDF file did not.

In Stage F1-R:
1. The 11-step certificate issuance lifecycle was explicitly modeled with observable intermediate states.
2. An interrupted certificate records `issuance_state = 'pending_pdf_finalization'` and `file_path = null` during initial commit.
3. Such interrupted certificates fail `isValid()` assertions, are rejected by public QR verification, and block file download.
4. `CertificateEligibilityService::recoverInterruptedIssuance()` provides deterministic recovery: reconciling the canonical PDF, updating `file_path`, and emitting the notification outbox once without creating duplicate records or altering certificate numbers or tokens.
5. Deterministic failure injection verified all 12 failure boundaries, including real OS subprocess termination (`SIGKILL`) between database commit and PDF promotion.

---

## 11-Step Issuance Lifecycle & Observable State Modeling

```mermaid
flowchart TD
    S1["1. Lock hierarchy (Session -> Training -> Reg -> RegPart)"] --> S2["2. Re-verify eligibility & duplicate check"]
    S2 --> S3["3. Generate certificate number & snapshot"]
    S3 --> S4["4. Insert Certificate (status: Valid, file_path: null, state: pending_pdf)"]
    S4 --> S5["5. Stage temporary PDF in certificates/.tmp/"]
    S5 --> S6["6. Verify temp PDF byte count & SHA-256"]
    S6 --> S7["7. Commit MySQL Transaction"]
    S7 --> S8["8. Promote temp PDF via atomic POSIX link"]
    S8 --> S9["9. Verify canonical PDF on disk"]
    S9 --> S10["10. Update Certificate (state: finalized, file_path: set)"]
    S10 --> S11["11. Create & dispatch NotificationOutbox"]
```

### Crash Recovery Invariant Guarantees
- **Never silently valid without a file:** If a crash terminates the process at Step 7 (post-commit before Step 8), the database row has `file_path = null` and `issuance_state = 'pending_pdf_finalization'`. Both `Certificate::isValid()` and `CertificateVerificationController::verify()` return false/not found.
- **Never duplicate certificates:** A subsequent call to `issueCertificate()` locks the attendee row, detects the existing certificate record, and throws a `BookingException` pointing to recovery rather than inserting a duplicate record.
- **Deterministic reconciliation:** `recoverInterruptedIssuance($cert, $actor)` locks the certificate row, checks whether the canonical file was already linked or needs staging, verifies the file SHA-256, sets `file_path`, marks `issuance_state = 'finalized'`, and dispatches the outbox notification.

---

## Verified Subprocess Termination Evidence (Boundary 07)

In Scenario 07 of `f1r_crash_and_failure_matrix.php`, a child PHP CLI process executing `issueCertificate()` was killed via `SIGKILL` (`kill -9`) immediately following MySQL transaction commit before post-commit file finalization:

### Pre-Recovery Interrupted State
- Child process exit: Terminated by signal 9 (`SIGKILL`, exit status 137).
- Database state: Exactly 1 Certificate record in MySQL (`CERT-2026-000009`, ID 13).
- Model attributes: `file_path = null`, `issuance_state = 'pending_pdf_finalization'`.
- Validity: `isValid() === false`.
- Canonical file on disk: `Storage::disk('local')->exists("certificates/CERT-2026-000009.pdf") === false`.
- Public QR verification: Returns 404 / `"Certificate Record Not Found"`.
- Outbox notifications: 0 emails sent; 0 outbox records created.

### Post-Recovery State
`CertificateEligibilityService::recoverInterruptedIssuance($cert, $admin)` was executed:
- Reconciled identity: Database ID remained 13; Certificate number remained `CERT-2026-000009`; Token remained unchanged.
- Canonical file created: `certificates/CERT-2026-000009.pdf` durably verified on disk.
- Canonical file SHA-256: `ec4cec263eb653c206c6309678244104833f8606713d536be095b21434535ae0`.
- Model attributes: `file_path = 'certificates/CERT-2026-000009.pdf'`, `issuance_state = 'finalized'`.
- Validity: `isValid() === true`.
- Notification dispatched: Exactly 1 `certificate_issued` outbox record created and sent.
- Total certificates for attendee: Exactly 1.

Technical evidence artifact: [docs/post-audit-repair/evidence/f1-r/crash-and-failure-injection-results.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-r/crash-and-failure-injection-results.json).
