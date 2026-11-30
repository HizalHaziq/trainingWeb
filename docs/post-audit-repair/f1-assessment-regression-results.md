# Approval F1 — PHPUnit & Automated Regression Results

**Verification Run Date:** 2026-11-13  
**Runtime Environment:** PHP `8.5.12`, Laravel `13.39.0`, Filament `5.11.0`, Livewire `v4.4.8`, MySQL `8.4.13` (`127.0.0.1:33060`), PHPUnit `12.5.42`

---

## 1. Isolated F1 / Stage 2A Test Suite (`phpunit-stage2a.xml`)

Executed against isolated disposable database `company_training_stage2a_testing` and isolated storage `.runtime/stage-2a/storage`:

- **Command:** `./bin/php vendor/bin/phpunit -c .runtime/stage-2a/phpunit-stage2a.xml --testdox`
- **Outcome:** **PASSED — `14` tests, `186` assertions (`0` failures, `0` errors, `0` skipped, `1,539 ms`)**

### Passing Test Cases

**`Stage2aAssessmentPrototypeTest` (`10` F1 Policy Tests — [Stage2aAssessmentPrototypeTest.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/tests/Stage2aAssessmentPrototypeTest.php)):**
1. `test_non_assessment_training_completes_issues_first_cert_and_preserves_stage1_reissue_refusal` — Verifies non-assessment courses complete normally via active `CertificateEligibilityService::issueCertificate()` while preserving Stage 1 reissue refusal (`Approval F2` required).
2. `test_missing_passing_score_blocks_eligibility_draft_submission_and_approval_without_silent_fallback` — Verifies `has_assessment = true` with `passing_score = null` blocks evaluation, draft save, and submission with no `60.00%` silent default.
3. `test_explicit_lifecycle_draft_submit_reject_resubmit_and_two_person_approve_end_to_end` — Verifies Draft -> Submit -> Option A self-approval denial (even with `allow_self_approval => true`) -> Reject/Return with written reason -> Resubmit (`attempt = 1`) -> Approve by second admin -> Initial certificate issuance -> Public `/verify-certificate/{token}` renders `valid` with raw score/NRIC/phone omitted.
4. `test_failing_score_stays_ineligible_and_reassessment_attempts_are_blocked` — Verifies `74.99 < 75.00` approved result sets `assessment_status = approved`, `assessment_passed = false`, `FailedAssessment`, `is_eligible_for_certificate = false`; verifies reassessment (`is_reassessment = true`) and direct silent draft overwrites are blocked (`F1.7`).
5. `test_approved_score_amendment_requires_reason_preserves_audit_and_forces_second_person_reapproval` — Verifies written reason `>= 5` chars, differing score validation, immutable `AuditLog` (`assessment.amended`), `assessment_attempt` preserved at `1`, full approval reset to `submitted`, denial of self-reapproval by amending actor, re-approval by another authorized admin, and post-certificate amendment lock.
6. `test_attendance_prerequisite_enforces_active_present_partial_rules_before_approval` — Verifies approval blocks on unfinalized/open session, blocks `Partial` (`50% < 80%`) without hitting nonexistent `AttendanceStatus::Late`, blocks `Absent` (`0%`), and passes `Partial` (`50%`) only when `min_attendance_percentage = 50.00` (`F1.6`).
7. `test_unapproved_assessment_passed_boolean_in_database_never_bypasses_eligibility` — Verifies raw `assessment_passed = true` in `draft` status still fails `evaluateEligibility()`.
8. `test_score_validation_rejects_out_of_range_and_malformed_values_and_accepts_boundaries` — Rejects `-0.01`, `-5`, `100.01`, `150`, `'abc'`, `''`, `null`, `true`, `'1e2'`, `'75.'`, `75.123`, `'80.999'`; accepts exact `0.00` (fails `75.00`), `75` (exact pass `75.00`), and `100` (passes).
9. `test_role_authorization_locked_records_non_assessment_sessions_and_http_guards` — Verifies `FinanceStaff`, `RegistrationStaff`, and `Participant` denied at both service (`AuthorizationException`) and HTTP routes (`403`), anonymous redirected (`302`), `TrainingAdministrator`/`SuperAdministrator` granted (`200`), locked completion record guard, and non-assessment score refusal.
10. `test_isolated_prototype_database_guard_refuses_non_disposable_connection` — Verifies disposable schema identity check (`company_training_stage2a_testing`).

**`Stage2aCertificateVersioningPrototypeTest` (`4` Preserved Stage 2A Boundary Tests — [Stage2aCertificateVersioningPrototypeTest.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/tests/Stage2aCertificateVersioningPrototypeTest.php)):**
11. `test_three_version_reissue_chain_preserves_pdfs_tokens_and_distinguishes_superseded_from_revoked`
12. `test_idempotent_retry_stale_dialog_rejection_and_authorization_guards`
13. `test_database_and_model_constraints_block_self_links_branching_and_duplicate_current`
14. `test_database_unique_constraints_enforce_single_current_and_linear_chain`

---

## 2. Active Application Full Regression Suite (`phpunit-stage2c.xml`)

Executed without `--filter` against `company_training_testing` and `.runtime/stage-2c/phpunit-storage` after all F1 prototype edits & Pint formatting:

- **Command:** `./bin/php vendor/bin/phpunit -c .runtime/stage-2c/phpunit-stage2c.xml --no-coverage`
- **Outcome:** **PASSED — `457` tests, `2,481` assertions (`0` failures, `0` errors, `0` skipped, `37,233 ms`)**

Confirms zero regressions in existing booking, payments, certificates, Stage 1 fixes, Stage 2B repairs, notification mailables, or concurrency guards.

---

## 3. Code Style Check (`Pint`)

- **Command:** `./bin/php vendor/bin/pint docs/post-audit-repair/evidence/stage-2a-proposals/{Stage2aAssessmentService,Stage2aPrototypeController,tests/Stage2aAssessmentPrototypeTest}.php --format agent`
- **Outcome:** Clean (`2` files formatted cleanly; full PHPUnit suites re-run and passed *after* Pint formatting).
