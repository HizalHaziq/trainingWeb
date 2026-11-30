# Stage 2A — Certificate Versioning Technical Design (AUD-007)

## 1. Stage 1 Refusal Gate & Prototype Baseline

The active recovered codebase currently preserves existing records via two safeguards:

1. **Database constraint**: `certificates.certificates_registration_participant_id_unique` prevents inserting more than one certificate row per `registration_participant_id`.
2. **Service refusal gate** ([CertificateEligibilityService.php](file:///home/hizal/trainingWeb/app/Services/CertificateEligibilityService.php#L306-L308)): When a row already exists for `registration_participant_id`, `issueCertificate()` throws a `BookingException` refusing implicit replacement until schema approval is granted.
3. **Stage 1 inactive proposal** (`docs/post-audit-repair/evidence/proposals/`): Demonstrated initial `version`, `is_current`, `current_attendee_id`, and transactional reissue, but still mapped superseded records onto `CertificateStatus::Revoked` with a `"Superseded by..."` revocation reason rather than a distinct status.

---

## 2. Stage 2A Refined Architecture

### Status Taxonomy (`Stage2aCertificateStatus`)

Stage 2A strictly separates **Revocation** from **Supersession** across storage, PDFs, admin tables, and public verification:

| Effective Status | Meaning | `is_current` | `revoked_at` / `revocation_reason` | `superseded_at` / `superseded_by_certificate_id` | Public Verification UI |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Valid** | Active credential (`status = 'valid'`, not expired) | `true` | `NULL` | `NULL` | Green valid banner (+ version badge if `version > 1`) |
| **Superseded** | Historical predecessor cleanly replaced by an authorized reissue | `false` | `NULL` | Populated pointing to successor | Amber notice: **Superseded Certificate** + link to replacement (explicitly states *not revoked*) |
| **Revoked** | Permanently invalidated for disciplinary/administrative cause | `true` (if latest) | Populated | `NULL` | Red notice: **Certificate Officially Revoked** + revocation reason |
| **Expired** | Active credential past `expires_at` (`status = 'valid'`, `expires_at < now()`) | `true` | `NULL` | `NULL` | Expiry banner prompting recertification |

---

## 3. Data Model & Integrity Invariants

Prototype migration: [2026_11_12_150101_stage2a_prepare_certificate_version_history.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/2026_11_12_150101_stage2a_prepare_certificate_version_history.php)
Prototype model: [Stage2aCertificate.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/Stage2aCertificate.php)

### Columns Added to `certificates`

- `version` (`INT UNSIGNED NOT NULL DEFAULT 1`)
- `is_current` (`TINYINT(1) NOT NULL DEFAULT 1`)
- `current_attendee_id` (`BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN is_current = 1 THEN registration_participant_id ELSE NULL END) STORED`)
- `reissue_request_id` (`CHAR(36) NULL`)
- `superseded_at` (`TIMESTAMP NULL`)
- `superseded_by` (`BIGINT UNSIGNED NULL`, FK -> `users.id` `ON DELETE SET NULL`)
- `superseded_by_certificate_id` (`BIGINT UNSIGNED NULL`, FK -> `certificates.id` `ON DELETE SET NULL`)

### Structural Engine Constraints (Verified on MySQL 8.4 without `SUPER` Privilege)

1. **`certificates_current_attendee_unique` (`UNIQUE (current_attendee_id)`)**: Enforces at most **one active current row** per `registration_participant_id`, while permitting unlimited historical (`is_current = 0` → `current_attendee_id = NULL`) rows.
2. **`certificates_previous_certificate_id_unique` & `certificates_superseded_by_certificate_id_unique`**: Enforces linear chain topology (`v1 -> v2 -> v3`) in storage engine so a single predecessor cannot fork two successor versions.
3. **`certificates_reissue_request_id_unique`**: Prevents duplicate versions on browser double-submit or retry.
4. **`chk_certificates_version_positive CHECK (version >= 1)`**: Rejects zero or negative version numbers.
5. **Trigger Limitation Note (MySQL 8.4 Binary Logging)**: Creating SQL triggers fails under non-`SUPER` application credentials when binary logging is enabled (`ERROR 1419`). Furthermore, MySQL 8.4 forbids `CHECK` constraints referencing `AUTO_INCREMENT` (`id`) or FK referential-action columns (`previous_certificate_id` / `superseded_by_certificate_id`, `ERROR 3823`). Therefore self-link checks (`previous_certificate_id !== id`, `superseded_by_certificate_id !== id`) are enforced cleanly in `Stage2aCertificate::booted()` saving hooks and `Stage2aCertificateVersioningService`.
6. **Eloquent Relations (`RegistrationParticipant` & `TrainingCompletionRecord`)**: On activation, default `certificate()` MUST scope to `where('is_current', true)` (alongside explicit `currentCertificate()` and `certificates()` ordered by `version DESC`), preventing `$regPart->certificate` from returning superseded `v1` after `v2` exists.

---

## 4. Transactional Reissue, Concurrency, and Revocation Rules

Verified in [Stage2aCertificateVersioningService.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/Stage2aCertificateVersioningService.php):

1. **Authorization**: Both `reissue()` and `revoke()` call `Gate::forUser($actor)->authorize('certificates.manage')` (`SuperAdministrator` / `TrainingAdministrator` only).
2. **Deadlock-Safe Lock Ordering**: Acquires InnoDB locks in fixed ascending parent hierarchy order inside `DB::transaction`:
   `TrainingSession (FOR UPDATE)` → `RegistrationParticipant (FOR UPDATE)` → attendee `certificates ORDER BY id (FOR UPDATE)`.
3. **Idempotency & Cross-Participant Replay Guard**: If `reissue_request_id` already exists in `certificates`, returns the matching record idempotently *only* when bound to the same `registration_participant_id`; cross-participant UUID reuse throws `BookingException`.
4. **Stale Modal Rejection**: Rejects requests if `!$targetCertificate->is_current` or if `expected_current_certificate_id !== $current->id`.
5. **Revocation Preservation**: `revoke()` operates only on non-superseded current certificates (`revoked` and `superseded` historical rows are immutable), refuses standard `reissue()` while `Revoked`, and never deletes prior history.
6. **Non-Destructive PDF Generation**: Prior version PDF (`certificates/CERT-YYYY-NNNNNN.pdf`) is never touched or overwritten. Successor `v(N+1)` receives its own sequential certificate number, fresh UUID v4 `verification_token`, fresh JSON `snapshot`, and independent PDF path. If PDF creation fails, any newly created file is deleted and the DB transaction rolls back cleanly.

---

## 5. UI & Public Verification Design

- **Admin History & Reissue Prototype** ([certificate-detail.blade.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/views/certificate-detail.blade.php)): Displays full version chain (`v1`, `v2`, `v3`), mandatory reason + UUID idempotency token + `expected_current_certificate_id`, separate destructive confirmation for revocation, and direct verification links per version.
- **Public Verification Prototype** ([verify.blade.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/views/verify.blade.php)): Distinguishes `Valid`, `Superseded` (with link to active replacement token), `Revoked` (with official reason), and `Expired`, masking full names (`S*** H****`) and omitting NRIC, telephone, and assessment marks.
- **Participant Portal Note**: Upon schema activation, `ParticipantCertificateController::index()` should label historical superseded cards cleanly (or highlight current active versions) so participants do not confuse superseded versions with revoked credentials.
