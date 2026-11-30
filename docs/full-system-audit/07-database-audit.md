# Database health and recovery audit

Audited 12 November 2026 (Asia/Kuala_Lumpur). Audit only: no application repairs, dependency changes, credential rotations, real payments, external emails, or production deployment. Evidence is linked below; all write reproductions used fictional records in disposable databases/storage.

## Current databases

Actual project path remains `/home/hizal/trainingWeb`. MySQL **8.4.13** runs through the existing project-local recovery tooling on loopback port 33060. It was not reset or reinitialized. Development and staging have separate databases, keys and storage namespaces.

| Read-only observation | Development | Staging |
|---|---:|---:|
| Base tables | 46 | 46 |
| Foreign keys checked | 58 | 58 |
| Orphaned relationships found | 0 | 0 |
| Receipt/payment/registration mismatches | 0 | 0 |
| Registrations | 21 | 5 |
| Payments | 23 | 6 |
| Participants | 11 | 4 |
| Users | 16 | 8 |

Migration status was inspected in both environments; all fourteen migration rows are present with no pending migration identified. No migration was applied during the audit. Schema review included relationships, payment/event uniqueness, idempotency keys and participant indexes; an index existing does not establish all business-policy requirements.

34 nonempty media/file references across both originals were checked on their **correct public/private namespace disks**: zero missing. Brochures and receipts are private; an early public-disk-only probe incorrectly flagged a brochure, corrected after inspecting BrochureController and filesystems configuration. This was not a missing file.

## Confirmed state concerns

**AUD-010:** development has nine held reservations: one pending, four confirmed, two awaiting approval, two awaiting payment. Some carry old/expired metadata; a pending fixture has no deadline. Confirmed seats remain capacity commitments and must never be blindly expired. Approval policies may intentionally hold seats; compare row history/payment state before repair. No orphan, FK break, duplicate payment settlement or actual overselling was demonstrated.

**AUD-007:** reissue history becomes self-referential in a disposable reproduction. The original records were not rewritten. This is a service/versioning problem, not a claim that all existing certificate relationships are already self-linked.

**INV-001:** same-person/session multiple bookings are possible with distinct idempotency keys. Business uniqueness policy must be established before changing indexes or deleting apparent duplicates.

## Recovery and backups

Private pre-stabilization backups include development/staging SQL, environment archive, source, storage and dependency manifests. Eight recorded SHA256 checks all passed. All **531 archived storage files** are still present and content-identical. Recovery/test copies are evidence of recoverability for that snapshot, not proof of the old disk’s latest state.

**AUD-014 BLOCKED:** recovered SQL is the 2 November snapshot. Old volume files may have been written later that day; the prepared old-mysql-volume.tar is **zero bytes**. No completed privileged copy or newer-state comparison exists. Therefore no assertion that the latest records are all present, and no assertion that any specific record is missing. Proposed copy/compare/merge must remain an explicit separately approved operation.

## Preservation verification

All 92 original dev/staging tables were compared with audit-start sorted-row SHA256 fingerprints. **Zero business tables changed**; only development sessions changed through ordinary HTTP activity. Existing application source/config/key files also match the baseline (576 files). Test migrations/fixtures used disposable test databases, never either recovered schema.

[Integrity](evidence/integrity.json) · [Media](evidence/media.json) · [Preservation](evidence/preservation.json) · [Storage archive comparison](evidence/storage-archive-comparison.json) · [Freshness blocker](evidence/recovery-freshness.json)
