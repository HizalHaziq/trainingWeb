# Attendance scope decision

The user selected **Option B, staff-managed attendance with QR optional**, on 30 November 2026. Manual attendance is available in Filament under **Training Completions**. QR check-in remains disabled. The original 23 November removal retired the operational attendance interface, check-in scanner and reports while making staff completion approval the basis of certificate governance. The removal report describes the scope and implementation. It does not record a separate sponsor rationale. [Original removal report](attendance-removal/ATTENDANCE-REMOVAL-REPORT.md)

| Option | Implementation impact |
|---|---|
| A. Attendance-free workflow | Keep the original removal and formally change the acceptance gate to audited staff completion. |
| B. Staff-managed attendance, selected | Reuse the confirmed participant roster and existing attendance tables. Active verified Training Administrators and Super Administrators record status and give a reason for corrections. The history retains the previous status, new status and actor. |
| C. Full attendance and QR | Reintroduce token authorization, duplicate and invalid-code handling, scanner permissions and devices, check-in and correction workflows, and associated reporting. This would require its own business scope and regression checks. |

Staff can record attendance after a session starts for confirmed or completed bookings. The application respects historical roster and record locks, excludes withdrawn participants and rejects other session records. It records each actual status change once. Historical records continue to use the existing schema.

Attendance is evidence for staff review. A separate authorized completion action records the approver and timestamp and writes an audit log. Certificate rules still evaluate the concluded session, financial clearance, applicable assessment and evaluation, approved completion, participant status and existing certificate state. Payment and attendance leave completion pending until approval. No attendance percentage, automatic certification, or new attendance role was introduced.

The original QR-specific tests are superseded for this scope. Certificate verification QR remains covered by the existing tests. [Current regression evidence](final-post-remediation-regression-results.md)
