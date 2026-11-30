# UAT-RESUME-01: Multi-Process Concurrency & Database Race Condition Report

**Database Target:** Isolated MySQL `33061` (`company_training_f1_uat` & `company_training_testing`)  
**Test Suite:** [.runtime/f1-uat-app/tests/Feature/F1AssessmentConcurrencyTest.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/tests/Feature/F1AssessmentConcurrencyTest.php)  
**Supporting Suites:**
- [PostAuditAdministrativeConcurrencyTest.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/tests/Feature/PostAuditAdministrativeConcurrencyTest.php)
- [RegistrationLifecycleAndConcurrencyTest.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/tests/Feature/RegistrationLifecycleAndConcurrencyTest.php)  
**Execution Runtime:** Multi-process independent PHP subprocesses inside `uat-jail`  
**Verdict:** **VERIFIED IN ISOLATED UAT**  

---

## 1. Concurrency Testing Strategy

Concurrency verification was not simulated via mock objects. Real independent OS worker processes were launched concurrently against isolated MySQL `33061` using filesystem barrier synchronization (`ready-*` and `go` signals).

Each worker process bootstraps Laravel through the approved entry point `/uat/app/artisan tinker --execute '...'`, ensuring strict compliance with `UatPreBootstrapGuard` while maintaining independent database connections, process IDs, and transaction scopes.

---

## 2. Test Scenarios & Observed MySQL Serialization

### A. Simultaneous Independent Assessment Approvals (`F1AssessmentConcurrencyTest`)

- **Setup:**
  - A training programme with `passing_score = 75.00` and `min_attendance_percentage = 80.00`.
  - Attendee marked Present with finalized qualifying attendance.
  - Score `88.00%` entered and submitted (Revision = 1).
- **Execution:**
  - Two independent reviewer processes (Reviewer B and Reviewer C) launched concurrently.
  - Both workers synchronized at a filesystem barrier and simultaneously called `AssessmentService::approveAssessment($participant, $actor, $expectedRevision = 1)`.
- **Observed Behavior:**
  - MySQL InnoDB pessimistic row locking on `training_completion_records` serialized the two approval transactions.
  - **Worker 1:** Successfully acquired the lock, incremented revision to `3`, updated status to `Approved`, stamped `assessment_approved_by`, and returned `APPLIED`.
  - **Worker 2:** Blocked on row lock until Worker 1 committed. Upon lock acquisition, Worker 2 detected that the record's revision had changed from `1` to `3`.
  - Worker 2 rejected the stale approval with `BookingException` ("The completion record changed since this review was opened").
- **Final Database State:**
  - `assessment_status`: `approved`
  - `assessment_revision`: `3`
  - `assessment_attempt`: `1`
  - Exactly **1** approval audit log entry recorded.
  - Subprocess exit codes: both `0`.
  - Results array: `['APPLIED', 'REJECTED_STALE']`.

### B. Concurrent Administrative Decisions (`PostAuditAdministrativeConcurrencyTest`)

- **Matrix Tested:**
  - `['approve', 'reject']`
  - `['approve', 'cancel']`
  - `['approve', 'approve']`
  - `['reject', 'reject']`
- **Result:**
  - Across all 4 data-driven scenarios, exactly one decision was applied (`APPLIED`), and the second was rejected due to stale review state (`REJECTED_STALE`).
  - Exactly 1 status history record created; seat count preserved.

### C. Simultaneous Last-Seat Booking Race (`RegistrationLifecycleAndConcurrencyTest`)

- **Scenario:** Training session with capacity = 1. Two separate worker processes attempt to book the last available seat simultaneously.
- **Result:** Exactly 1 registration succeeded (`SUCCESS: ...`), and exactly 1 registration failed with capacity exhaustion (`FAILED: ...`). Database confirmed 0 available seats remaining and exactly 1 registration recorded.

---

## 3. Summary of Concurrency Coverage

| Scenario | Tested Mechanism | Result | Lock Ordering / Serialization Note |
|---|---|:---:|---|
| **Dual Assessment Approval** | 2 Workers calling `approveAssessment` | **PASSED** | Pessimistic `SELECT ... FOR UPDATE` + optimistic revision token |
| **Approval vs Rejection** | Simultaneous approve and reject | **PASSED** | State machine invalidates subsequent transition |
| **Last-Seat Capacity Race** | 2 Workers calling `BookingService::book` | **PASSED** | `lockForUpdate` on `training_sessions` serializes seat allocation |
| **Reissue Refusal Lookup** | Pre-existing certificate query | **PASSED** | Direct indexed query on `registration_participant_id` |
| **Database Rollback on PDF** | Injected failure during issuance | **PASSED** | Staged temporary PDF deleted immediately upon rollback |
