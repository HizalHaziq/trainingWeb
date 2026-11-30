# Attendance, completion, certificates and evaluation

Audited 12 November 2026 (Asia/Kuala_Lumpur). Audit only: no application repairs, dependency changes, credential rotations, real payments, external emails, or production deployment. Evidence is linked below; all write reproductions used fictional records in disposable databases/storage.

## Attendance

Browser roster selection and Present action persisted correctly in the disposable database. Existing tests cover manual marking, duplicate scans, wrong-session and invalid/expired tokens, history/reasons, permission checks, locking and exports. QR generation/token routes are implemented; physical camera scanning was **not verified on a device**.

**AUD-008:** a completed session is always locked in `TrainingSession::isAttendanceLocked()`. Unlock only clears attendance_locked_at, so the visible unlock action cannot achieve its promise for completed sessions. Preserve audit reasons and finalized-session safety when designing the fix.

## Completion — journey 6 FAIL

Reproduction on a closed, unfinalized fictional session:

1. Administrator opens completion before recording attendance; automatic sync creates Not Started.
2. Administrator marks the fictional attendee Present in attendance; DB confirms present.
3. Administrator returns/resyncs completion: attendance is **100.00%**, completion remains **not_started**, eligibility is false, and no Issue Certificate action appears.

`CertificateEligibilityService` requires the completion record to be Completed/Exempted or approved, while sync only promotes the record when eligibility is already true. This circular dependency is **AUD-004 P1**. Do not describe attendance-to-certificate as reliable merely because issuance tests start from already eligible records.

**AUD-005 P1:** passing-score/assessment-required settings exist, but there is no authorized interface to record or approve assessment results. The completion view only displays existing score/pass state. Direct database intervention is not a completed staff workflow. Assessed programmes need an agreed scoring/approval path.

[Browser failure](evidence/completion-lifecycle.json) · [Backend confirmation](evidence/completion-lifecycle-backend.json) · [Screenshot](evidence/screenshots/completion-after-attendance.png)

## Certificate issuance, PDFs and identity

Existing automated tests pass for supported issuance, numbering, PDF content/access controls, masking and verification/revocation cases. The valid public verification view renders in the browser matrix. This does not complete the failed new-attendee journey.

**AUD-007 P2:** an isolated eligible-certificate reissue updates the existing row with a new number/token and sets previous_certificate_id to its own ID. The old number/token no longer resolve. A version-preserving reissue needs explicit schema/index review and regression tests for old revoked identities, current certificate and chain traversal. No original certificate was reissued.

## Evaluation — journey 8 PASS

A fictional eligible participant submitted the real star-rating form with anonymous feedback. The admin evaluation list displayed Anonymous, confirming the browser-to-admin path. Existing tests cover eligibility/tokens, invalid ratings, duplicates, anonymity, reports/exports. A survey harness assumption about radio inputs was corrected to the actual star buttons; source was unchanged.

[Certificate reissue](evidence/certificate-reissue.json) · [Attendance unlock](evidence/attendance-unlock.json) · [Journey results](evidence/journeys.json)
