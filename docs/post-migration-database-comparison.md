# Post-migration database comparison

10 November 2026, Asia/Kuala_Lumpur. **Database freshness: BLOCKED.** Current development and staging snapshots are protected and verified, but the newest physical-volume state has not been inspected.

## Current databases and safety copies

The existing project-local MySQL 8.4.13 server is healthy on `127.0.0.1:33060`. It was neither replaced nor reinitialized. Development is `company_training`; staging is `company_training_staging`. Each has 46 tables and 14 applied migrations; no migration was executed.

Fresh complete logical backups, storage/source/configuration archives, the original lockfile and Git status were saved under `.runtime/post-migration-stabilization/backups/` before dependency installation or QA imports. SHA-256 verification passed. Both logical backups were restored into isolated test schemas, and every table count matched its source backup.

| Critical records | Development | Staging |
| --- | ---: | ---: |
| Trainings | 9 | 3 |
| Registrations | 21 | 5 |
| Payments | 23 | 6 |
| Participants | 11 | 4 |
| Users | 16 | 8 |
| Held reservations | 9 | 1 |

Post-verification business-table fingerprints match the pre-work baseline. Cache, cache locks, sessions and audit logs are excluded from that comparison because login and browser activity legitimately changes them. Original environment files and application keys remain unchanged; development/staging keys are distinct. Their database, storage namespace, cache prefix, session cookie and queue tables remain separate.

## Previous-system disk

The old Btrfs filesystem remains mounted at `/run/media/hizal/3580ab09-4896-4a71-8c51-18b81d10ec1a` from `/dev/sda2`. Its old MySQL volume exists at:

```text
@home/hizal/.local/share/containers/storage/volumes/trainingweb-mysql/_data
```

Directory inspection recorded 48 entries. Database files are owned by UID/GID 100998 and are not readable as the current user. Readable public metadata/certificate files do not establish database contents. The associated logical dumps identify MySQL 8.4.13; the physical copy still requires compatible isolated verification.

The latest identified logical snapshots on the old project remain:

- Development: 2 November 2026, **09:56:15 MYT**, `.runtime/miros-theme/company_training-after.sql`.
- Staging: 2 November 2026, **09:56:16 MYT**, `.runtime/miros-theme/company_training_staging-after.sql`.

Visible physical data/binlog timestamps extend to approximately **16:44 MYT on 2 November**, including `binlog.000017`. Thus newer database activity may exist after the logical snapshots. Timestamps alone cannot establish whether it changed business records. No newer logical SQL dump was found in the old project's runtime/database backup locations. No additions, modifications, deletions or reconciliation can be established without reading a verified copy.

Metadata and discovered dump timestamps are recorded in `database/old-volume-metadata.json` and `database/old-disk-backups.json`. The old source directory and MySQL data were not attached to the running application, modified or merged.

## Exact manual prerequisite

An administrator must copy the protected directory to the prepared private archive, preserving source access times:

```bash
sudo tar --atime-preserve=system --numeric-owner --acls --xattrs -cpf /home/hizal/trainingWeb/.runtime/post-migration-stabilization/backups/old-mysql-volume.tar -C /run/media/hizal/3580ab09-4896-4a71-8c51-18b81d10ec1a/@home/hizal/.local/share/containers/storage/volumes/trainingweb-mysql/_data .
```

Enter the administrator password only in your own terminal. The destination file was prepared with mode 0600; a zero-byte placeholder is **not a backup**. Do not consider this copy complete until its contents and checksum have been verified. The old directory must remain unused while copying.

After a completed copy, retain an immutable archive, hash it, extract a working copy with local ownership, and use the existing MySQL 8.4.13 binaries in an isolated instance with a separate socket and no public TCP listener. Export it logically and compare records and relationships before proposing any reconciliation. No automatic merge is authorized.

**Verdict:** the current databases match the recovered 2 November logical snapshots; whether they are the latest recoverable business state is unknown pending the privileged copy.
