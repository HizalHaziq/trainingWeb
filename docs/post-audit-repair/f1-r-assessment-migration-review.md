# F1-R Assessment Migration Review & Safety Rehearsal

## Executive Summary

Stage F1-P documented significant migration risks (**F1-R-05**) in the provisional UAT migration (`2026_11_13_001741_add_f1_assessment_workflow_to_training_completion_records.php`). The previous migration assigned a default of `'pending'` to `assessment_status`, which incorrectly mutated historical non-assessed training completion records into a pending assessment state upon migration. Furthermore, F1-P noted that deciding between `restrictOnDelete` and `nullOnDelete` for assessment actor foreign keys is an unratified business policy decision (**F1.10**) that cannot be unilaterally enacted by engineering.

In Stage F1-R:
1. The migration default for `assessment_status` was updated to the legacy-safe value `'not_required'`.
2. A targeted data backfill explicitly transitioned only existing completion records belonging to courses with `trainings.has_assessment = 1` and no approved score to `'pending'`.
3. All historical non-assessed completion records, completion statuses, scores, and certificates were preserved without approving legacy boolean flags or backfilling passing scores.
4. Both foreign-key deletion variants (`restrictOnDelete` and `nullOnDelete`) were rehearsed in separate disposable schemas on port 33061, confirming that neither is unilaterally promoted and that formal company policy approval (**F1.10**) remains pending.
5. Migration safety checks (`assertIsolatedRuntime()`) were hardened with positive database allowlisting, MySQL instance identity verification, datadir checking, and explicit rejection of `SKIP_MIGRATION_SAFETY`.

---

## Detailed Rehearsal Criteria & Evidence

The 16 migration rehearsal criteria specified in Section 23 were executed in dedicated disposable schemas on MySQL port 33061:

| Rehearsal Criterion | Verification Method | Outcome |
| :--- | :--- | :--- |
| **1. Migration UP execution** | Fresh disposable schema `company_training_f1_rehearsal` | Migration executed with exit code 0; all columns/indexes created |
| **2. Non-assessed rows 'not_required'** | Seeded pre-F1 non-assessed completion rows | Retained `assessment_status = 'not_required'`; legacy fields unchanged |
| **3. New assessed rows 'pending'** | New completion record created for assessed training | Assigned `assessment_status = 'pending'` automatically |
| **4. Missing threshold preserved** | Assessed training with `passing_score = null` | Retained `null`; no fallback 60% or 75% backfilled |
| **5. Legacy boolean not approved** | Row with legacy `assessment_passed = 1` | Left unapproved; `assessment_approved_by` remains `null` |
| **6. Completion statuses intact** | Rows in completed, in_progress, awaiting_review | Statuses identical pre- and post-migration |
| **7. Existing certificates intact** | Pre-F1 certificates table rows | All certificate numbers, tokens, and records identical |
| **8. FK `restrictOnDelete` rehearsal** | Tested in `company_training_f1_fk_restrict` | Deletion of actor blocked with MySQL errno 1451; confirmed as UAT assumption |
| **9. FK `nullOnDelete` rehearsal** | Tested in `company_training_f1_fk_setnull` | Deletion of actor sets column to `null`; comparative evidence captured |
| **10. Invalid FK rejected** | Injected non-existent user ID | Blocked with MySQL errno 1452 |
| **11. Compound index verified** | `completion_session_assessment_status_index` | Verified present in `Schema::getIndexes()` |
| **12. Idempotent repeat UP** | Executed migration `up()` a second time | Cleanly completed without column collision errors |
| **13. Rollback before history** | Rolled back before assessment history recorded | Cleanly dropped columns; legacy rows intact |
| **14. Rollback refusal after history** | Rolled back after `assessment_attempt = 1` | Threw `RuntimeException`; refused to delete historical scores/audit |
| **15. Target allowlist guard** | Attempted execution against unauthorized schema | Refused with `RuntimeException` |
| **16. SKIP_MIGRATION_SAFETY blocked** | Attempted execution with `SKIP_MIGRATION_SAFETY=1` | Refused with `RuntimeException` |

---

## Policy Decision Status (F1.10)

> [!IMPORTANT]
> **F1.10 Business Decision Remains Pending Company Approval**
> While the isolated UAT environment currently uses `restrictOnDelete()` as a conservative working assumption to prevent orphan references, the rehearsal in `company_training_f1_fk_setnull` proves that `nullOnDelete()` is technically viable. Neither strategy is declared approved company policy. Formal approval from the business stakeholders is required before promoting either foreign key retention rule into staging or production.

Technical evidence artifact: [docs/post-audit-repair/evidence/f1-r/migration-rehearsal-results.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-r/migration-rehearsal-results.json).
