# Stage 2A — Remaining Decisions & Approval Gates

Stage 2A has completed architecture, schema validation, isolated prototyping, multi-process concurrency verification, security review, and browser E2E verification for both remaining blockers (`AUD-005` and `AUD-007`). Activation in the recovered application remains gated strictly on explicit human sign-off below.

## Pending Approvals Required Before Production/Staging Rollout

| Finding | Current Stage 2A Status | Blocking Sign-Off Needed | Safe Behaviour Preserved Today |
| :--- | :--- | :--- | :--- |
| **AUD-005 — Assessment Management** | `PROTOTYPED IN ISOLATION` / `AWAITING COMPANY REQUIREMENTS` | Company sign-off on Q1–Q10 in [stage-2a-assessment-approval-questions.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/stage-2a-assessment-approval-questions.md): especially self-approval vs dual-control (Q2), missing `passing_score` policy (Q4), reassessment limit/fee policy (Q6–Q7), and approval of the 6 `training_completion_records` workflow columns vs Zero-DDL option (Q8). | No arbitrary assessment rules committed into production config; non-assessment trainings complete and issue normally. |
| **AUD-007 — Certificate Versioning** | `PROTOTYPED IN ISOLATION` / `AWAITING SCHEMA APPROVAL` | Formal schema approval for [2026_11_12_150101_stage2a_prepare_certificate_version_history.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/2026_11_12_150101_stage2a_prepare_certificate_version_history.php) and coordinated activation of `Superseded` status, relations, public verification view, and reissue modal. Also confirm whether an expired current cert may be reissued directly vs requiring recertification, and confirm revoked certs remain non-reissuable without formal reinstatement. | Stage 1 refusal gate remains active in `CertificateEligibilityService::issueCertificate()`; historical rows and certificate PDFs (`CERT-2026-000001`..`000006`) remain 100% preserved. |

## Follow-Up Operational Recommendation

- **Default `phpunit.xml` Storage Isolation**: During Stage 2A verification, executing the unmodified root `phpunit.xml` wrote 5 synthetic payment receipt PDFs (`RCP-20261112-*.pdf`) into `storage/app/private/receipts/`. Those 5 files were isolated cleanly out of `storage/app/private` and verified restored against baseline SHA256 hashes. Recommend adding `<env name="LARAVEL_STORAGE_PATH" value="storage/framework/testing-storage" force="true"/>` (or explicitly calling `Storage::fake('local')` in all remaining payment tests) upon next repository cleanup so standard `./bin/php artisan test` runs never touch `storage/app/private`.
