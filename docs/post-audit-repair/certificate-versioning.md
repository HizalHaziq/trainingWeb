# AUD-007 — safe reissue gate and versioning proposal

12 November 2026 · `/home/hizal/trainingWeb` · Targeted Stage 1 repair. Original audit evidence is preserved. No recovered schema migration, historical business-data repair, external customer email, live payment, provider activation or public deployment was performed.

**Status: PARTIALLY FIXED.** Runtime identity destruction is prevented and verified. Full versioned reissue is **AWAITING OWNER APPROVAL** for schema and coordinated application integration.

## Original defect and reproduction

The existing schema permits one certificate per registration participant. The old reissue branch revoked then updated that same row with a new number/token, and set previous_certificate_id to its own ID. Old verification identities stopped resolving. The new pre-fix regression executes that path and fails because destructive reissue was accepted; the original audit also preserves explicit row-reuse/self-link/old-token evidence.

## Safe correction applied now

[CertificateEligibilityService](../../app/Services/CertificateEligibilityService.php) now requires management permission, locks/reloads state and refuses to overwrite any existing certificate, including a revoked/expired record encountered by normal issuance. No force override can bypass eligibility. New eligible first issuance still works. [CertificateResource](../../app/Filament/Resources/Certificates/CertificateResource.php) catches the refusal and gives a clear **Cannot Reissue** notification, preserving the certificate and number/token.

This intentionally leaves reissue unavailable until a safe version model is approved. It is not reported as fully working. The old weak reissue test checked only a new number after overwrite; its expectation was strengthened to verify the explicit fail-safe gate and preserved identity. It was not skipped or disabled. Separate proposal tests verify genuinely independent new identities.

Two new runtime history-preservation regressions and existing issuance/revocation/access tests pass. The browser confirms safe refusal after first issuance, and the original verification remains reachable. No original certificate/history row was changed.

## Proposed schema — inactive, tested only in a disposable database

[Migration proposal](evidence/proposals/2026_11_12_040101_prepare_certificate_version_history.php) stays outside database/migrations. It contains a hard guard allowing only company_training_stage1_versioning_testing; attempting to run it against recovered databases is rejected. It is **not a deployment-ready migration approval**.

1. Keep every original row, number, verification token, PDF path, snapshot and relationship.
2. Add version (default 1), is_current (default true), nullable unique reissue_request_id and generated nullable current_attendee_id.
3. Enforce unique (registration_participant_id, version), one current identity per attendee through generated-key uniqueness, and one successor per previous_certificate_id.
4. Add the attendee-history index **before** removing the old one-per-attendee unique index, preserving the existing MySQL foreign-key index requirement.
5. Preserve number/token unique constraints. A new version receives a different row ID, sequential number and UUID; previous_certificate_id points to the former version, never itself.

Existing certificate rows become version 1/current through metadata defaults; no numbers/tokens are replaced and no historical lineage is invented. Any self-links or missing old identifiers discovered in other data must be investigated separately rather than automatically “repaired.” The reviewed development rows have no non-null self-link; this does not establish older remote/history contents.

## Prototype transaction and compatibility plan

[Test-only prototype](evidence/proposals/certificate-versioning-prototype.php) authorizes management, validates reason/request UUID, locks session → registration participant → current certificate, rechecks eligibility, recognizes identical request retries, rejects stale/branched reissues, marks the former version revoked/superseded and creates an independent successor. It preserves the old snapshot/PDF and does not extend the old expiry automatically. A certificate.reissued audit links old/new IDs and reason. Expiry extension/name-correction policy must be explicitly confirmed before production integration.

The prototype is not autoloaded or invoked by the running application. Before enabling it, coordinate:

- RegistrationParticipant and TrainingCompletionRecord current-certificate relationships plus explicit history relationships; existing hasOne must not return an arbitrary historical version.
- Eligibility, batch issuance and duplicate checks using current version consistently.
- Resource actions carrying an expected prior certificate ID and idempotent request ID; reject stale dialogs and unauthorized records.
- Participant portfolio/history display and download permissions without weakening masking, revocation or signed/email/session protections.
- Version-aware issue/revoke/PDF/notification code deployed alongside the approved schema. Never merely run the migration and leave old overwrite logic active.

## Tests actually run

**Nine proposal tests, 29 assertions, all PASS** on company_training_stage1_versioning_testing:

- Different row/number/token and valid successor; old number/token retained and publicly show revoked.
- Identical request retry returns the same successor.
- Stale second request cannot branch history.
- Unauthorized role denied.
- Database rejects two current identities and duplicate version numbers.
- Original PDF bytes/snapshot preserved; successor PDF has an independent path.
- Three versions form a linear chain with one current identity.
- Rollback refuses to discard populated history.

[Proposal results](evidence/versioning-proposal.txt) · [JUnit](evidence/versioning-proposal.xml) · [source](evidence/proposals/CertificateVersioningProposalTest.php).

Migration down/up was also exercised while no multi-version history existed; original certificate columns matched before/after. [Roundtrip](evidence/versioning-roundtrip.json). Initial prototype checks found JSON key-order comparison and strict GROUP BY issues; fixture comparison and rollback preflight were corrected before the final nine-test pass.

## Backup, migration and recovery plan for approval

Both recovered SQL backups have been restored into separate verification schemas, with all 46 table digests matching each backup. Original APP_KEYs are preserved. Before any future application:

1. Obtain explicit approval for target environment/schema and version/expiry behavior; take another current backup and pause issuance/reissue writers.
2. Preflight existing identities, self-links, FK/index requirements and any conflicting history. Fail closed on ambiguity.
3. Deploy coordinated version-aware code/schema in an approved staging environment first. Existing rows retain identity; no speculative backfill or reconstruction of previously lost IDs.
4. Verify all old tokens, current relationships, first issuance, retries, concurrent reissues, revocation, history downloads, masking and rollback rehearsal before approving the recovered development schema.
5. MySQL DDL is not generally transactionally reversible. The down migration refuses when more than one version exists; do not delete history to make rollback pass. Prefer a forward fix. A backup restore requires separate approval, quiescence and preservation/reconciliation of newer records, never an automatic overwrite of live payments/registrations.

**No recovered schema change or bulk historical data migration has been applied.**
