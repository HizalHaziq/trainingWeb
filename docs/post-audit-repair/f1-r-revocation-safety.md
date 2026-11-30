# F1-R Non-Destructive Authorized Certificate Revocation Safety

## Executive Summary

Stage F1-P documented multiple high-severity defects in certificate revocation (**F1-R-04**):
1. **Destructive PDF Overwrite:** Revocation previously called `CertificatePdfService::generateAndSave($certificate, allowOverwrite: true)`, which deleted and replaced the original issued PDF at `certificates/{number}.pdf` with a revocation-watermarked document, permanently destroying the original issued cryptographic proof and modifying its SHA-256 hash.
2. **Missing Authorization:** Revocation lacked server-side authorization enforcement via `Gate::forUser($actor)->authorize('certificates.manage')`.
3. **Missing Validation:** Revocation accepted empty or meaningless reasons without minimum length or character validation.
4. **Uncoordinated Transactions & Audit:** Revocation operated without row locking or transactional coordination, risking race conditions and partial states.

In Stage F1-R, `CertificateEligibilityService::revokeCertificate()` was completely redesigned to ensure non-destructive archival, server-side authorization, immutable audit logging, and idempotent execution.

---

## Technical Architecture of Safe Revocation

```mermaid
flowchart TD
    A["revokeCertificate(cert, actor, reason)"] --> B["Gate::forUser(actor)->authorize('certificates.manage')"]
    B --> C["Validate reason (min 5 chars, max 1000)"]
    C --> D["Begin DB::transaction & lock Certificate FOR UPDATE"]
    D --> E["Verify original PDF exists at certificates/{number}.pdf"]
    E --> F["Compute & record original SHA-256"]
    F --> G{"Is certificate already revoked?"}
    G -- Yes --> H["Ensure derived PDF exists & return existing record"]
    G -- No --> I["Generate derived PDF: certificates/revoked/{number}-revoked.pdf"]
    I --> J["Verify original PDF was NOT modified"]
    J --> K["Update Certificate model (status: Revoked, revoked_at, revoked_by, reason)"]
    K --> L["Create append-only AuditLog (event: certificate.revoked)"]
    L --> M["Commit Transaction"]
    M --> N["Dispatch NotificationService::sendCertificateRevoked(cert)"]
```

### 1. Byte-for-Byte Preservation of Original Issued PDF
The canonical issued file at `certificates/{number}.pdf` is strictly treated as an immutable legal artifact:
- `CertificatePdfService::generateRevokedPdf()` stages a temporary file in `certificates/.tmp/` and finalizes it to a distinct derived path:
  `certificates/revoked/{number}-revoked.pdf`.
- The original file at `certificates/{number}.pdf` is never touched, renamed, deleted, or overwritten.
- Before committing, `revokeCertificate()` computes the SHA-256 of the original file and asserts that it matches the SHA-256 recorded prior to the operation. If modified, the transaction rolls back.

### 2. Authorization & Input Validation
- Server-side authorization check: `Gate::forUser($actor)->authorize('certificates.manage')`. Non-administrative actors receive an immediate `AuthorizationException` (HTTP 403).
- Reason normalization: `normalizeRevocationReason()` trims whitespace, strips control characters, and enforces a minimum of 5 alphanumeric characters and a maximum of 1,000 characters.

### 3. Append-Only Audit Trail
Every revocation writes an immutable `AuditLog` row:
- `event`: `'certificate.revoked'`
- `user_id`: `$actor->id`
- `subject_type`: `Certificate::class`, `subject_id`: `$certificate->id`
- `metadata`: includes `certificate_number`, `reason`, `original_pdf_path`, `original_pdf_sha256`, and `derived_revoked_pdf_path`.

### 4. Idempotence & Reissue Protection
- If an already-revoked certificate is revoked again, the method returns the existing record without altering the original revocation timestamp, actor, reason, or original PDF hash, and without creating duplicate audit logs or notifications.
- Reissue attempts on revoked certificates continue to be strictly refused by the F2/F3 versioning boundary:
  `BookingException("Certificate versioning requires an approved schema change. The existing certificate has been preserved.")`.

---

## Verification Evidence

All 13 revocation safety scenarios were verified in isolated UAT:

| Test Scenario | Condition Tested | Observed Behavior | Verdict |
| :--- | :--- | :--- | :--- |
| **Unauthorized actor** | Non-admin user invokes revocation | `AuthorizationException` thrown; zero state changes | **PASS** |
| **Empty reason** | Reason is empty string or whitespace | `BookingException` thrown; zero state changes | **PASS** |
| **Short reason (<5 chars)** | Reason is `"no"` or `"err"` | `BookingException` thrown; minimum character rule enforced | **PASS** |
| **Overly long reason** | Reason exceeds 1,000 characters | `BookingException` thrown | **PASS** |
| **Original PDF preserved** | Canonical file SHA-256 checked pre/post | SHA-256 is 100% identical byte-for-byte | **PASS** |
| **Derived PDF generated** | Derived file at `certificates/revoked/` | Derived file exists, valid PDF 1.4, contains `"REVOKED"` stamp | **PASS** |
| **Storage failure during staging** | Staging derived PDF fails | Transaction rolls back; original file and DB status preserved | **PASS** |
| **Audit log created** | `AuditLog` table queried | Exactly 1 `certificate.revoked` log with complete metadata | **PASS** |
| **Repeated revocation** | Revocation invoked twice on same cert | Idempotent; initial timestamp/reason preserved; 1 audit log | **PASS** |
| **Reissue refusal** | `issueCertificate(allow_reissue: true)` | Refused with versioning notice; original PDF preserved | **PASS** |
| **Public verification display** | Public verification URL checked | Displays `"Certificate Has Been Revoked"` banner and reason | **PASS** |
| **Participant download** | Participant downloads revoked certificate | Serves revocation-stamped derived artifact | **PASS** |
| **Notification timing** | Outbox checked | Notification outbox created strictly post-commit | **PASS** |

Technical evidence artifact: [docs/post-audit-repair/evidence/f1-r/concurrency-results.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-r/concurrency-results.json).
