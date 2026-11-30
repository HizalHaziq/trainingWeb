# Approval F1 — Remaining Active Risks & Future Company Decisions (`AUD-005` / `AUD-007`)

**Status Overview:**  
- **F1 (`AUD-005` Isolated Assessment Prototype):** **IMPLEMENTED AND VERIFIED IN ISOLATION**  
- **Active Production / Runtime Rollout (`app/` & `company_training`):** **AWAITING COMPANY APPROVAL** *(Controlled promotion authorization required after company UAT review)*  
- **F2 (`AUD-007` Certificate Versioning & Reissue):** **AWAITING COMPANY APPROVAL** *(Stage 1 reissue refusal preserved; excluded from F1 scope)*

---

## 1. Unresolved Active-Runtime Risks (Left Untouched by F1 Isolation Rule)

Until formal promotion approval is granted to move F1 changes out of `docs/post-audit-repair/evidence/stage-2a-proposals/` into active `app/`, the live application still contains:
1. **`app/Services/CertificateEligibilityService.php:80`:** Silent `$passingScore = (float) ($training->passing_score ?? 60.00);` fallback when `passing_score` is `NULL` (mitigated operationally right now only because `0` of `9` live trainings in `company_training` have `has_assessment = 1`).
2. **`app/Services/CertificateEligibilityService.php:87`:** Evaluates `$completion->assessment_passed` without requiring `assessment_status = approved` or distinct second-person actor/timestamp columns (`assessment_approved_by/at`).
3. **`app/Filament/Pages/ManageTrainingCompletions.php` & `manage-completions.blade.php`:** Displays assessment text only; does not yet embed active Livewire actions for Draft entry, Submission, Two-Person Approval/Rejection, or Audited Score Amendment.

---

## 2. Decisions Still Required Before Full Active Rollout or Future Expansion

1. **Formal Promotion Approval (Active Code + Migration `2026_11_12_150102`):**
   - Authorize integrating the verified `F1.1–F1.10` rules into `app/Services/CertificateEligibilityService.php`, `app/Models/TrainingCompletionRecord.php`, `app/Filament/Resources/Trainings/` (requiring non-null `passing_score` whenever `has_assessment = true`), and `ManageTrainingCompletions`, plus applying the 6-column schema migration [2026_11_12_150102_stage2a_prepare_assessment_workflow_columns.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/2026_11_12_150102_stage2a_prepare_assessment_workflow_columns.php) after a verified pre-migration SQL dump.
2. **Future Reassessment Policy (Future Approval beyond `F1.7`):**
   - Currently blocked at `1` original attempt. If the company later wishes to permit retakes, business sign-off must define:
     - Maximum permitted attempts (`N`, e.g., `2` or `3`) per course or company-wide;
     - Cooldown period / administrative fee or new registration requirement vs in-place retake;
     - Grading aggregation rule (latest approved score vs highest approved score).
3. **Approval F2 (`AUD-007` Certificate Versioning & Reissue):**
   - Remains separate from F1. Multi-version `Superseded` history chains (`v1 -> v2 -> v3`) remain verified in isolation ([Stage2aCertificateVersioningService.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/Stage2aCertificateVersioningService.php)) and inactive until Approval F2 is granted.
4. **Stage 2D Other Unresolved Approvals Unchanged:**
   - Payment reconciliation / historical bookings (`AUD-010`), production Stripe live activation (`AUD-011`), external domain mail activation (`AUD-012`), scheduler cron activation (`AUD-013`), and real company content replacement (`AUD-015`) remain outside F1 scope (`NOT STARTED` / `AWAITING COMPANY APPROVAL`).
