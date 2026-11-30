# Phase 13 — Disaster recovery readiness

Reviewed 2 November 2026. **Verdict: PARTIALLY VERIFIED. No operational one-hour RPO or agreed RTO is established.**

## Confirmed defects and repairs

The old shipping script copied the active segment, then skipped the compressed file forever. It could therefore retain an incomplete segment as a finished archive. It did not reliably revalidate checksums, publish atomically, lock concurrent runs, check disk space or maintain source identity/size metadata. Database passwords were hardcoded.

The old PITR drill replayed a shared-server binlog into a client with a default database. That does not restrict binlog `USE`/row events to the default database. It could replay concurrent development/staging activity into the original databases. It also used a fixed disposable database name, host-local timestamps and a different vendor's binlog reader. **That drill was not rerun. Its historical 374 ms result is not accepted as operational RTO.**

The shell entry points now call `bin/mysql-recovery.py`:

- Shipping uses only SELECT/SHOW and file copies on the original container. It excludes the active segment, checks inventory sequence and immutable source sizes, records source UUID/raw SHA-256/length, verifies existing gzip contents, takes a lock, checks free space, and publishes verified files by rename. Failures return nonzero. An interrupted unmanifested final file fails closed on the next run.
- Managed archives live under a source-UUID subdirectory. Legacy archives remain retained and are not silently certified. Archive paths are private with restrictive permissions; credentials are forwarded through a private environment, not command arguments.
- The replacement drill accepts no original database/container/volume target. It creates random isolated, network-disabled, resource-limited MySQL 8.4 containers with temporary data. It captures baseline coordinates, bounds replay by start/stop position, filters the dedicated drill database, removes the source before restoring to the independent destination, and checks valid transaction inclusion/unwanted transaction exclusion.
- The drill refuses a mismatched reader before creating containers. The installed reader is MariaDB 13; the available MySQL 8.4 image lacks `mysqlbinlog`. A compatible approved binary must be supplied with `MYSQLBINLOG_BINARY`. No application dependencies were changed.

## Actual verification

**30 November 2026 update.** A matching Oracle MySQL 8.4.13 reader is available in the recovered local toolchain. A native rehearsal used two separate disposable, socket-only Oracle MySQL 8.4.13 instances. The source was shut down before restore. Both the baseline dump and closed binlog passed checksum verification. Replay from position 920 to 1220 on the separate restore instance recovered the baseline and intended transaction and excluded the later transaction. The integrated Podman wrapper remains unverified on this workstation because Podman is unavailable. The rehearsal establishes local replay behavior for synthetic records. Offsite recovery, retention, and service recovery targets require company-owned infrastructure.

**PASS:** 15 closed segments archived and validated; repeated run revalidates them; active segment excluded. Five offline regression tests cover exclusion/repeat validation, tampering, inventory gaps, failed-copy publication and mismatched-reader refusal. No original database was targeted by the new drill. The initial isolated attempt could create/dump its own baseline but could not replay with the absent matching utility; temporary containers were removed.

**BLOCKED:** successful full independent replay with the corrected script. **NOT TESTED:** offsite upload, encrypted transport/storage custody, provider outage, backup retrieval, complete application/files/email/DNS recovery. Local archives are not encrypted and were not uploaded anywhere.

## Operational checklist

| Requirement | Owner / decision | Status |
| --- | --- | --- |
| Run and retain the integrated Podman drill on an approved recovery host | Database/operations owner: PENDING | Native replay passed, integrated drill pending |
| Link each consistent baseline to source UUID and exact start coordinates; retain every required segment | Database owner: PENDING | PENDING |
| Close segments often enough or stream active logs so low-traffic periods do not exceed RPO | Database owner: PENDING | PENDING |
| Scheduler, overlap control, gap/lag/failed-job/disk alerts with escalation | Operations owner: PENDING | PENDING |
| Encrypt full backups and logs; keep keys separately recoverable | Security/backup owner: PENDING | PENDING |
| Approved offsite durable storage, immutable retention, least-privilege access and delivery confirmation | Management/backup owner: PENDING | PENDING |
| Prevent primary log purging before successful verified shipment; set retention from actual lag and restore needs | Database owner: PENDING | PENDING |
| Restore on independent infrastructure from retrieved offsite copies, including private PDFs and configuration | Recovery lead: PENDING | NOT TESTED |
| Agree RPO/RTO and time complete recovery, not just tiny SQL replay | Company representative: PENDING | PENDING |
| Review restore evidence on schedule; rehearse incident communications | Incident owner: PENDING | PENDING |

Inventory continuity within retained source logs does not prove that already-purged logs or a baseline-to-archive chain have no gap. Closed-only shipping also does not protect the current open segment. These gaps must be resolved before a one-hour production RPO claim is made. No AWS resource was provisioned and no private backup was uploaded.
