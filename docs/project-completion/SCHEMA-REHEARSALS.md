# MIROS Training Portal schema rehearsals

These changes were tested on MySQL 8.4.13, first in separate disposable schemas and then together in a third disposable schema. The recovered development and staging databases still use the existing schema. The patches contain application source, migrations, and relevant regression tests against current main. Both migration files check the test environment, schema, Unix socket, and isolated server identity before doing any work.

## F1 assessment management

Migration `2026_11_13_001741_add_f1_assessment_workflow_to_training_completion_records.php` changes `training_completion_records` as follows.

- Adds `assessment_status`, `assessment_attempt`, `assessment_revision`, and `assessment_passing_score`.
- Adds actor and timestamp pairs for entry, submission, review, and approval. The four nullable actor columns refer to `users`. The rehearsal uses restrictive deletion for actor references, pending an organizational retention decision.
- Adds the `completion_session_assessment_status_index` on training session and assessment status.
- Initializes existing completion rows for assessed programmes to `pending`. Other rows default to `not_required`. Existing scores, pass flags, certificates, and completion dates are preserved during initialization. The full workflow treats the newly initialized rows as awaiting an explicit decision.

The Filament workflow supports recording an original score, submission, independent approval or return with a reason, and an audited correction that requires fresh review. It checks permissions, locks the selected participant and session context, and checks the assessment revision on every transition. Eligibility requires a valid numeric score, an explicit threshold, and any required independent review or exemption approval. The rehearsal limits scoring to the original attempt. The organization must confirm reassessment and exemption policy before promotion. Any staff deletion policy must preserve the assessment audit record.

The reverse migration refuses to drop the new columns once an assessment or related audit event exists. The useful rollback window is before accepting assessment writes. After that point use a reviewed forward migration with the history retained. [F1 source patch](F1-REHEARSAL.patch)

## Certificate reissue and version history

Migration `2026_11_12_150101_stage2a_prepare_certificate_version_history.php` changes `certificates` as follows.

- Adds `version` (default `1`), `is_current` (default `true`), and `current_attendee_id`, generated from the current flag. A unique key on the generated column permits a single current version per attendee after removing the older single-row constraint.
- Adds the nullable `reissue_request_id` (unique), `superseded_at`, `superseded_by`, and `superseded_by_certificate_id`. The last two reference `users` and `certificates`. Their rehearsal deletion action is `SET NULL`.
- Adds indexes for history and current lookups, uniqueness on the existing `previous_certificate_id` and new `superseded_by_certificate_id`, and a positive-version check. The new indexes are in place before the old unique index is removed.

A permitted staff member supplies a reason. The service locks the current version and participant, binds repeat submissions to a single request ID, stages a new private PDF, and commits a new certificate with its own number and verification token. The previous version retains its original PDF, digest, and token. Its public result becomes `Superseded`. The new active version can be revoked through the authorized workflow. The application records the actor and reason in audit history.

The reverse migration refuses once version history or a linked certificate exists. Main hides the reissue control pending approval of the versioning schema, reissue authority, reasons, and PDF, verification and audit retention policies. [Versioning source patch](CERTIFICATE-VERSIONING-REHEARSAL.patch)

## Combined verification

The combined candidate uses F1 approval when deciding eligibility and uses the current certificate record when distinguishing first issue from reissue. Both migrations ran in `company_training_combined_testing`. The full combined PHPUnit suite passed **564 tests and 3,046 assertions** with zero errors, failures or skips. All three patch files passed Git's application check against current main. For joint review use the combined patch, which already contains both candidates and the test fixture adaptations. [Combined rehearsal source patch](COMBINED-SCHEMA-REHEARSAL.patch) · [Test evidence](test-evidence.json)

## Review before promotion

1. Approve the exact schema changes and the treatment of historical assessment rows. Confirm programme thresholds, approval and exemption criteria, the actor retention rule, and reissue and verification policy.
2. Compare the approved policy with the tested combined candidate. Rerun the rehearsals against the intended release revision and verify constraints and private artifacts with synthetic and approved representative records. Review compatibility with both recovered schemas.
3. Take and restore-check a fresh private snapshot. Review lock time, rollback conditions, nullable relationship counts, and expected counts by assessment and certificate state before permitting an approved schema change.
4. After an authorized change, confirm the main migration history, approve staff user acceptance results, and verify that certificate files and public verification behave as agreed. Use a forward fix if business history has been written.
