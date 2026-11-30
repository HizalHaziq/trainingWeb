# Stage 2B Attendance Control Repair (AUD-008)

**Issue:** `AUD-008` — Completed-session attendance `Unlock` is ineffective  
**Status:** **RESOLVED** (Conservatively enforced without altering existing completed-session locking policy)

---

## 1. Root Cause Analysis

1. `TrainingSession::isAttendanceLocked()` returns `true` whenever `$this->status === SessionStatus::Completed` OR `$this->attendance_locked_at !== null`.
2. Previously, `AttendanceService::unlockSessionAttendance()` cleared `attendance_locked_at` unconditionally without rejecting `SessionStatus::Completed`. In the Filament UI (`ManageAttendance`), clicking **Unlock session** on a completed session dispatched a false `"Attendance unlocked"` toast while the session remained permanently locked, leaving no honest UI explanation and encouraging operators to guess why buttons remained blocked.
3. Furthermore, `AttendanceService::markAttendance()` checked only for empty strings rather than rejecting whitespace-only override reasons (`trim((string) $reason) === ''`), and `ManageAttendance::lockAttendance()` / `unlockAttendance()` relied on UI visibility rather than explicit `Gate::authorize('attendance.manage')` enforcement.

---

## 2. Design Decision

To preserve existing Stage 1 locking integrity without inventing unapproved policy about reopening completed rosters:

- **Completed sessions remain locked against bulk unlock.** Attempting to invoke `AttendanceService::unlockSessionAttendance()` on a `SessionStatus::Completed` session throws a domain `BookingException` explaining that completed sessions cannot be bulk-unlocked and require an audited per-participant override.
- **Open and Closed sessions** locked manually via `attendance_locked_at` continue to support `Lock session` / `Unlock session` with mandatory non-whitespace audit reasons.
- **Audited Per-Row Override** provides authorized operators (`attendance.manage`) with an explicit modal workflow on locked rosters (`Present`, `Absent`, `Excused`, mandatory reason >= 5 characters, optional notes) recorded via `AttendanceService::markAttendance()` into `attendance_histories`.

---

## 3. Code Changes

- [TrainingSession.php](file:///home/hizal/trainingWeb/app/Models/TrainingSession.php): Added `isAttendanceLockedByCompletion(): bool` and `canUnlockAttendance(): bool`.
- [AttendanceService.php](file:///home/hizal/trainingWeb/app/Services/AttendanceService.php):
  - Updated `markAttendance()` to trim and reject empty/whitespace override reasons with `BookingException`.
  - Updated `unlockSessionAttendance()` to reject `SessionStatus::Completed` sessions with `BookingException`.
- [ManageAttendance.php](file:///home/hizal/trainingWeb/app/Filament/Pages/ManageAttendance.php):
  - Added `Gate::authorize('attendance.manage')` inside `lockAttendance()` and `unlockAttendance()`.
  - Blocked completed sessions cleanly in `lockAttendance()` / `unlockAttendance()` with clear Filament notifications.
  - Restricted `unlock_attendance` action visibility using `canUnlockAttendance()`.
  - Added `overrideAttendanceAction(): Action` modal (`status`, `reason` min length `5`, `notes`).
- [manage-attendance.blade.php](file:///home/hizal/trainingWeb/resources/views/filament/pages/manage-attendance.blade.php):
  - Rendered distinct `"Completed session locked (Override required)"` status badge + explanatory copy instead of misleading unlock affordances.
  - Added per-row `Override` button when `isAttendanceLocked()` and `@can('attendance.manage')`.

---

## 4. Automated & Browser Verification

- **Feature Suite:** [PostAuditAttendanceControlsTest.php](file:///home/hizal/trainingWeb/tests/Feature/PostAuditAttendanceControlsTest.php) (`6` tests):
  - `test_open_and_closed_sessions_can_be_locked_and_unlocked_with_audit_reason`
  - `test_completed_session_refuses_bulk_unlock_and_hides_unlock_action`
  - `test_unlock_still_requires_non_empty_audit_reason`
  - `test_completed_session_rejects_unexplained_and_whitespace_attendance_edits`
  - `test_authorized_override_records_audit_history_on_completed_session`
  - `test_unauthorized_roles_cannot_unlock_or_override_session_attendance`
- **Playwright Browser Verification (Journey A, `127.0.0.1:8013`):**
  - Confirmed `"Completed session locked (Override required)"` badge visible, `Unlock session` button count = `0`, `Lock session` button count = `0`.
  - Confirmed direct `Present` click on completed session showed `"Cannot update attendance"` and preserved `Absent`.
  - Confirmed per-row `Override` modal updated status to `Present` with audit toast `"Override recorded: Farah Stage TwoB"`.
  - Confirmed manually locked `Open` session unlocked cleanly when given an audit reason and returned to `"Active check-in open"`.
  - Confirmed `Finance` role received HTTP `403` on `/admin/attendance` and `/admin/website-settings`.
  - Screenshot captured in [journey-a-completed-locked.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2b-screenshots/journey-a-completed-locked.png).
