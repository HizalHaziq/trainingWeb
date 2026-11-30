# F1-R Certificate Notification Ordering & Outbox Deduplication

## Executive Summary

Stage F1-P identified a premature notification defect (**F1-R-03**). Prior to F1-R, `CertificateEligibilityService::issueCertificate()` dispatched `NotificationService::sendCertificateIssued($certificate)` **inside** the database transaction prior to `DB::transaction()` commit and prior to post-commit temporary PDF finalization. Under this ordering, if database commit failed, or if post-commit PDF promotion failed (due to storage disk quota, read-only filesystem, or process crash), an email notification was already inserted and dispatched to the participant containing a link to a certificate and PDF file that did not exist.

In Stage F1-R, notification dispatch was re-architected to guarantee strict sequential ordering: notification eligibility occurs **only after** durable database transaction commit, verified canonical PDF availability on disk, and consistent verification state. Additionally, `NotificationService` was augmented with transaction-aware row locking and idempotency guards to eliminate duplicate outbox entries under concurrent or retry invocations.

---

## State Transition & Timing Sequence

The corrected lifecycle sequence models the following strict order:

```mermaid
sequenceDiagram
    autonumber
    actor Admin as Authorized Administrator
    participant CES as CertificateEligibilityService
    participant DB as MySQL (Port 33061)
    participant FS as Local Filesystem (/uat/app/storage)
    participant NS as NotificationService
    participant OB as NotificationOutbox

    Admin->>CES: issueCertificate(participant, actor)
    CES->>DB: Begin Transaction & acquire locks
    CES->>DB: Insert Certificate (issuance_state: pending_pdf, file_path: null)
    CES->>FS: Stage & verify temp PDF (certificates/.tmp/{num}-{token}.pdf.tmp)
    CES->>DB: Commit Transaction
    Note over CES,DB: DB committed. No notification sent yet.
    CES->>FS: Atomically link temp PDF -> canonical path (certificates/{num}.pdf)
    CES->>FS: Verify canonical PDF bytes & SHA-256
    CES->>DB: Update Certificate (issuance_state: finalized, file_path: canonical)
    Note over CES,FS: Final PDF is durably verified on disk.
    CES->>NS: sendCertificateIssued(certificate)
    NS->>DB: Check existing outbox row (with lockForUpdate)
    alt No prior outbox record exists
        NS->>OB: Create outbox row & dispatch email
    else Prior outbox record already exists
        NS->>OB: Retry existing outbox row if failed; return existing
    end
```

### Preconditions for Notification Dispatch
In `NotificationService::sendCertificateIssued()`:
1. **Durable DB row:** `$certificate->exists === true`.
2. **Finalization complete:** `$certificate->hasPendingPdfFinalization() === false`.
3. **Canonical file verified on disk:** `Storage::disk('local')->exists($certificate->file_path) === true`.
If any precondition is not satisfied, `sendCertificateIssued()` refuses dispatch and throws `BookingException`, ensuring that no phantom emails are dispatched.

---

## Outbox Deduplication & Concurrency Protection

To prevent duplicate emails when requests are retried or reconciled, `NotificationService::sendCertificateIssued()` executes inside an isolated database transaction with row locking:
```php
return DB::transaction(function () use ($certificate): ?NotificationOutbox {
    $locked = Certificate::whereKey($certificate->id)->lockForUpdate()->first() ?? $certificate;
    ...
    $existing = self::findExistingCertificateOutbox('certificate_issued', (int) $locked->id);
    if ($existing !== null) {
        if ($existing->status === 'sent') {
            return $existing;
        }
        self::retryOutbox($existing);
        return $existing->fresh();
    }
    return self::dispatch(...);
});
```

The same deduplication protection is implemented for `sendCertificateRevoked()`.

---

## Verification Evidence

All 8 notification ordering scenarios were verified in isolated UAT:

| Scenario | Tested Condition | Observed Behavior | Verdict |
| :--- | :--- | :--- | :--- |
| **Pre-commit rollback** | Exception thrown before DB commit | Outbox count = 0; no email sent; no DB record | **PASS** |
| **Post-commit PDF failure** | Storage error during `finalizeTempPdf()` | Outbox count = 0; no email sent; cert marked `pdf_finalization_failed` | **PASS** |
| **Pre-finalization check** | `sendCertificateIssued()` invoked on pending cert | Refused with `BookingException`; zero outbox rows created | **PASS** |
| **Missing disk artifact** | `sendCertificateIssued()` invoked when PDF missing | Refused with `BookingException`; zero outbox rows created | **PASS** |
| **Successful issuance** | Normal complete workflow | Outbox count = 1; sent to participant email; correct subject & download URL | **PASS** |
| **Idempotent retry** | `sendCertificateIssued()` called 3x in loop | Outbox count remains exactly 1; zero duplicate emails | **PASS** |
| **Recovery notification** | `recoverInterruptedIssuance()` after crash | Dispatches missing outbox record once; subsequent calls idempotent | **PASS** |
| **Revocation notification** | `sendCertificateRevoked()` called repeatedly | Outbox count = 1; zero duplicates; issued strictly after revocation commit | **PASS** |

Technical evidence artifact: [docs/post-audit-repair/evidence/f1-r/crash-and-failure-injection-results.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-r/crash-and-failure-injection-results.json).
