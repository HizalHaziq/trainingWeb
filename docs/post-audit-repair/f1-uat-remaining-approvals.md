# F1 remaining approvals and blockers

Date: 13 November 2026. **AWAITING FORMAL COMPANY APPROVAL**. Normal operational activation: **BLOCKED — FORMAL COMPANY F1 POLICY APPROVAL REQUIRED**.

No signed company policy evidence was supplied or discovered. The current request authorizes isolated fictional-data implementation/testing only; it does not approve any business policy or recovered-database activation.

| Written company decision required | Provisional isolated implementation |
|---|---|
| Authorized score-entry roles | Existing Training Administrator / Super Administrator with certificates.manage |
| Independent two-person approval | Reviewer differs from both score entrant and submitter; self-rejection also refused |
| Percentage scoring | 0.00–100.00, at most two decimals, no rounding up |
| Explicit per-course passing thresholds | Required for assessed programme; pass iff score >= explicit mark |
| No default percentage | Silent 60 fallback and form default removed only in copied UAT |
| One original attempt / no reassessments | Attempt one; approved changes only through audited correction |
| Amendments and reapproval | Meaningful written reason, prior/current values, approval reset and independent reapproval |
| Finalized attendance | Ended session, finalized recorded qualifying attendance, existing Present100/Partial50 rule |
| Certificate issuance eligibility | Registration/payment/attendance/approval/score/manual-review/feedback/duplicate gates retained; no assessed-course exemption bypass |
| Assessment privacy and audit retention | Scores restricted to authorized administrators; public verification redacts scores; append-only application audit with actor FKs; formal retention/legal deletion policy undecided |

Additional technical authorization is needed before resuming write-based work after the preservation failure, and a separately named target/backup/migration/promotion approval is needed for future activation. Log/cache changes must not be silently restored. Policy sign-off alone does not make the current UAT build accepted.

Open acceptance blockers: original cache/log preservation incident and early-bootstrap isolation, failed validation-message visibility assertion, unexecuted parallel/policy/full regression, all eight real browser journeys, mobile keyboard/accessibility, final formatting/build asset review, and inherited PDF overwrite/write-failure handling. The system is not ready for formal company UAT sign-off.

Separate gates remain unchanged: F2 certificate versioning schema, F3 certificate runtime/reissue, historical reservation reconciliation, external payment/mail connection, persistent scheduling, recovery/data freshness decisions, and production deployment. None is authorized by this work; none was activated.
