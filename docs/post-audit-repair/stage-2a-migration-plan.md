# Stage 2A — Database Migration, Backfill & Rollback Plan

> [!IMPORTANT]
> This plan governs isolated verification and future **explicitly approved** rollout. Do **NOT** execute Stage 2A migrations against `company_training` or `company_training_staging` until formal schema approval (AUD-007) and assessment policy sign-off (AUD-005) are recorded.

---

## 1. Migration Artifacts

1. **Certificate Versioning (`AUD-007`)**:
   [2026_11_12_150101_stage2a_prepare_certificate_version_history.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/2026_11_12_150101_stage2a_prepare_certificate_version_history.php)
2. **Assessment Workflow Columns (`AUD-005`)**:
   [2026_11_12_150102_stage2a_prepare_assessment_workflow_columns.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/2026_11_12_150102_stage2a_prepare_assessment_workflow_columns.php)

Both migrations currently enforce an environment database allowlist (`company_training_stage2a_testing`, `company_training_stage1_versioning_testing`) and abort immediately on `company_training` or `company_training_staging`.

---

## 2. InnoDB Index & Foreign Key Execution Sequence (`AUD-007`)

Because `certificates.certificates_registration_participant_id_unique` serves as the backing index for `certificates_registration_participant_id_foreign`, MySQL 8.4 rejects dropping it until a replacement leftmost-prefix index exists. The migration strictly enforces this exact order:

1. Pre-flight check: verify zero duplicate `registration_participant_id` rows exist.
2. Add columns (`version DEFAULT 1`, `is_current DEFAULT 1`, `reissue_request_id`, `superseded_at`, `superseded_by`, `superseded_by_certificate_id`).
3. Add stored generated column:
   `current_attendee_id BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN is_current = 1 THEN registration_participant_id ELSE NULL END) STORED`.
4. Add foreign keys (`certificates_superseded_by_foreign`, `certificates_superseded_by_certificate_id_foreign`).
5. Create composite supporting index `certificates_attendee_history_index (registration_participant_id, version, id)` and `certificates_attendee_current_index (registration_participant_id, is_current, status)`.
6. Create unique indexes `certificates_current_attendee_unique`, `certificates_reissue_request_id_unique`, `certificates_previous_certificate_id_unique`, and `certificates_superseded_by_certificate_id_unique`.
7. **Only after step 5 succeeds**, drop `certificates_registration_participant_id_unique`.
8. Add `CHECK (version >= 1)`.

### Backfill Impact on Existing Records

- Verified on restored staging data (`CERT-2026-000001`): existing rows default deterministically to `version = 1`, `is_current = 1`, `current_attendee_id = registration_participant_id`, leaving `status`, `issued_at`, `revoked_at`, `verification_token`, `snapshot`, and `file_path` 100% untouched.

---

## 3. MySQL 8.4 Privilege & Binary-Log Findings During Testing

Two engine behaviors were observed directly on the local MySQL 8.4.13 instance under restricted non-`SUPER` credentials (`training_stage2a`@`127.0.0.1`):

- **Triggers (`SQLSTATE 1419`)**: Creating triggers requires `SUPER` / `log_bin_trust_function_creators = 1` when binary logging is enabled. Triggers were intentionally excluded so production migrations run cleanly under least-privilege `training_app` grants.
- **`CHECK` Constraints on FK Columns (`SQLSTATE 3823`)**: MySQL 8.4 disallows `CHECK` constraints referencing columns used in FK referential actions (`ON DELETE SET NULL`) or `AUTO_INCREMENT` columns. Self-reference and linear-chain invariants are enforced cleanly via `UNIQUE (previous_certificate_id)`, `UNIQUE (superseded_by_certificate_id)`, `CHECK (version >= 1)`, and model/service validation.

---

## 4. Rollback Safety (`down()`)

- **Pre-History Rollback**: Verified cleanly on disposable database:
  1. Drops `chk_certificates_version_positive`.
  2. Recreates `certificates_registration_participant_id_unique`.
  3. **Drops foreign keys (`superseded_by_certificate_id`, `superseded_by`) BEFORE dropping `certificates_superseded_by_certificate_id_unique`** (preventing MySQL `ERROR 1553`).
  4. Drops new indexes and columns (`superseded_at`, `reissue_request_id`, `current_attendee_id`, `is_current`, `version`).
- **Post-History Safety Refusal**: Once any attendee has `> 1` certificate row or any row has `version > 1`, `previous_certificate_id IS NOT NULL`, or `superseded_by_certificate_id IS NOT NULL`, `down()` throws a `RuntimeException` and refuses rollback so version history cannot be silently destroyed.

---

## 5. Production Deployment Sequence (Once Approved)

1. Take fresh encrypted/verified pre-migration dump of `company_training` and `company_training_staging` via `./bin/recovery-db backup` and archive `storage/app/private/certificates`.
2. Deploy coordinated runtime classes (`CertificateStatus::Superseded`, `Certificate` relations & model guards, `CertificateEligibilityService` updates, `CertificateVerificationController`, Filament `CertificateResource` / `ManageTrainingCompletions`) **together** with the approved migrations.
3. Run migration on `company_training_staging` first; run post-migration smoke & verify PDF preservation.
4. Run migration on `company_training` during maintenance window; confirm `SHOW CREATE TABLE certificates` matches expected constraints and verify existing historical tokens (`CERT-2026-000001`..`CERT-2026-000006`) remain byte-identical.
