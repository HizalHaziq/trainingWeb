# Assessment and certificate schema promotion review

This sprint applied the combined candidate only to an isolated MySQL 8.4.13 database. The patch is based on the end-of-sprint main source and prepared for review. Its migration guards enforce the disposable runtime. Neither feature is enabled on the main portal. [Combined rehearsal patch](COMBINED-REHEARSAL.patch)

## F1 assessment

The candidate adds 12 fields to `training_completion_records`. They cover status, attempt, revision, passing-score snapshot, and four actor and time pairs for entry, submission, review and approval. It adds the session/status index and four nullable user foreign keys using restrictive deletion in the rehearsal. Assessed legacy rows receive `pending` and other legacy rows receive `not_required`. Existing scores, booleans, certificate links and completion dates are retained. No historical score is treated as independently approved by the migration.

The workflow validates numeric scores, records revision and actor, blocks the submitter or original entrant from being the independent reviewer, and requires qualifying finalized attendance. An approved result and matching threshold drive assessed certificate eligibility. The rehearsal uses one original attempt and the existing `certificates.manage` permission. MIROS needs to approve thresholds per programme, who may enter/review a score, permitted attempts and amendments, authorization of exemptions, and retention of actor and audit history. Confirm these before deciding whether to extend the existing role mapping.

## Certificate versions

The candidate adds seven fields to `certificates` for current version, unique request key, the generated active-attendee key and superseding history. It preserves both directions of the certificate chain, limits each attendee to one current version, prevents duplicate links, retains old private PDF bytes and publishes a new file. Public verification distinguishes superseded, revoked, and current records. Review retains authorization, requires a reissue reason and publishes only after storage succeeds. Full-version tests included two real concurrent processes requesting the same reissue, audit deduplication, failed writes, immutable original PDF, authorized revocation and public verification.

Only the candidate rollback needed a repair. MySQL replaced the implicit index for the pre-existing `previous_certificate_id` foreign key when the new unique index was added. The reverse migration now ensures the nonunique backing index exists before removing the rehearsal unique index. It can also resume the reversible DDL after the failed attempt observed in QA. The original foreign key is preserved.

## Migration proof and release decision

- Both migrations ran successfully, rolled back with no assessment or version history, and were applied again. After recording history, both reverse migrations explicitly refused to proceed. Tests verified the refusal using drafted assessment history and a reissued certificate.
- Inspect target data and estimated DDL lock time before any approved promotion. Include current constraints, pre-existing linked certificate rows, counts of assessed records by status, audit actor retention, and a private restore rehearsal. Safe rollback is available before new history exists. After history exists, plan a forward repair that retains files and decisions.
- Release requires approval of both DDL changes and the associated policy decisions. A release owner must review the combined source against the intended release revision. [Earlier schema design and impact](../project-completion/SCHEMA-REHEARSALS.md) · [Organizational decisions](ORGANIZATIONAL-DECISIONS.md)
