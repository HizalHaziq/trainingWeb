# F1-R Multi-Process Concurrency Verification & Evidence Report

## Executive Summary

Stage F1-P specified that all concurrency claims must be verified using real independent OS processes executing against the isolated UAT MySQL instance on port 33061, rather than artificial in-memory or sequential mocks.

In Stage F1-R, a multi-process concurrency harness (`f1r_concurrency_matrix.php`) was executed inside the Bubblewrap sandbox (`uat-jail`). The test runner spawned independent child processes (`proc_open` executing `/uat/app/artisan tinker`) synchronized on a filesystem barrier to ensure simultaneous arrival at critical race windows. All 10 concurrency scenarios passed decisively without deadlocks, corrupted state, or duplicate artifacts.

---

## Verified Concurrency Scenarios

```mermaid
flowchart TD
    subgraph S1["Scenario 1 & 2: Assessment Review"]
        A1["Reviewer A (approve)"] -->|Barrier release| M1["Lock completion record FOR UPDATE"]
        A2["Reviewer B (approve/reject)"] -->|Barrier release| M1
        M1 --> W1["Winner: Applies status & revision=3"]
        M1 --> L1["Loser: Stale-revision BookingException"]
    end

    subgraph S4["Scenario 4: Certificate Issuance"]
        B1["Admin A (issue)"] -->|Barrier release| M2["Row lock + POSIX link"]
        B2["Admin B (issue)"] -->|Barrier release| M2
        M2 --> W2["Winner: Creates Certificate & PDF"]
        M2 --> L2["Loser: Versioning / already-issued refusal"]
    end

    subgraph S7["Scenario 7: Revocation"]
        C1["Admin A (revoke)"] -->|Barrier release| M3["Row lock + derived PDF check"]
        C2["Admin B (revoke)"] -->|Barrier release| M3
        M3 --> W3["Original PDF preserved byte-for-byte"]
        M3 --> W4["Derived revoked PDF generated once"]
        M3 --> W5["AuditLog & Outbox written idempotently"]
    end
```

### Detailed Scenario Matrix

| # | Concurrency Scenario | Test Mechanism | Observed Result | Verdict |
| :---: | :--- | :--- | :--- | :---: |
| **01** | **Concurrent Assessment Approvals** | 2 independent reviewers simultaneously approving the same submitted score | Outputs: `['APPROVED', 'STALE_REFUSED']`; final revision = 3; exactly 1 `assessment.approved` audit log | **PASS** |
| **02** | **Concurrent Approval vs Rejection** | 1 approval process vs 1 rejection process at identical revision | Exactly 1 winner (`APPROVED` or `REJECTED`); competing process refused with stale conflict; revision = 3 | **PASS** |
| **03** | **Concurrent Score Amendment** | 2 administrators amending the same approved score | Outputs: `['AMENDED', 'STALE_REFUSED']`; score returned to review; revision = 4; exactly 1 audit log | **PASS** |
| **04** | **Concurrent Duplicate Certificate Issuance** | 2 administrators simultaneously issuing for the same eligible attendee | Exactly 1 certificate issued (`ISSUED:CERT-2026-000012`); competitor caught by lock: `REFUSED_ALREADY_ISSUED`; total DB certificates = 1 | **PASS** |
| **05** | **Concurrent Final PDF Path Reservation** | Competing processes attempting to link to identical destination | POSIX `link(2)` guarantees exactly one winner; competing attempt rejected before overwrite | **PASS** |
| **06** | **Pre-existing Canonical File Collision** | Pre-existing foreign file at `certificates/{number}.pdf` | Issuance refused with `"overwrite refused"`; pre-existing file preserved byte-for-byte | **PASS** |
| **07** | **Concurrent Revocation** | 2 administrators simultaneously revoking the same valid certificate | Both processes report `REVOKED`; original issued PDF preserved; derived PDF written; exactly 1 audit log & 1 outbox row | **PASS** |
| **08** | **Reissue Refusal Under Concurrent Requests** | Multiple concurrent reissue calls on issued/revoked certificate | Both calls refused with versioning refusal notice; existing certificate identity and PDF untouched | **PASS** |
| **09** | **Duplicate Notification Outbox Creation** | Concurrent/repeated `sendCertificateIssued()` calls | Transactional row lock & deduplication check ensure exactly 1 outbox record created | **PASS** |
| **10** | **Recovery After Interruption Under Concurrency** | Recovery attempt run concurrently with issuance retry | Resolves cleanly to a single valid certificate with verified canonical PDF and 1 outbox record | **PASS** |

Technical evidence artifact: [docs/post-audit-repair/evidence/f1-r/concurrency-results.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-r/concurrency-results.json).
