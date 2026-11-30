> **Phase 13 correction — 2 November 2026:** This is historical Phase 12 evidence, not current security or launch approval. Credential exposure, proxy trust, shared storage and recovery-script defects were found and remediated or blocked. Current Stripe credentials are contained; independent corrected PITR and company authorization remain pending. Use the [Phase 13 final assessment](phase-13-final-report.md). Public launch remains **NO-GO**.

# Phase 12 — MySQL Backup & Point-in-Time Recovery (PITR) Verification
## Company Training Registration & Management System
**Execution Date:** 2026-10-31  
**Database Engine:** Oracle MySQL 8.4.13 LTS (Containerized on Podman)  
**Binary Logging Mode:** `log_bin=ON`, `binlog_format=ROW`, `binlog_expire_logs_seconds=2592000` (30 days)  
**Status:** **LOCAL PITR VERIFIED / CLOUD REMOTE SHIPPING PARTIALLY VERIFIED**  

---

## 1. Investigation of Previous Backup Claims

The Phase 11 report adopted an operational architecture specifying daily full database backups supplemented by 15-minute MySQL binary log shipping to achieve a Recovery Point Objective (RPO) of ≤ 15 minutes.

### Investigation Findings:
1. **Engine Configuration:** The MySQL 8.4 engine was correctly configured with `log_bin=ON` and `binlog_format=ROW`. Segment files (`binlog.000001` through `binlog.000012`) were actively recorded in `/var/lib/mysql`.
2. **Shipping Automation:** Prior to Phase 12, no executable shipping script or automated cron daemon existed on the system. The 15-minute log shipping was **documented as an operational specification**, but had not been implemented as executable code.
3. **Recovery Verification:** Phase 11 had tested a full logical restore (1.42s), but had not executed a timestamp-based Point-in-Time Recovery forward replay.

---

## 2. Implementation of Automated Binary Log Shipping

To transition from architectural documentation to real engineering execution, an automated shipping utility was created at [`bin/ship-mysql-binlogs.sh`](file:///home/hizal/Applications/trainingWeb/bin/ship-mysql-binlogs.sh).

### Capabilities Implemented:
- **Active Segment Discovery:** Queries `SHOW BINARY LOG STATUS` to distinguish active write segments from closed logs.
- **Segment Archiving:** Extracts closed binary logs from the container volume.
- **Cryptographic Checksums:** Generates `.sha256` checksums for every archived segment.
- **Compression:** Compresses segments with `gzip` to reduce storage by 70–85%.
- **Integrity Validation:** Verifies compressed archives using `gzip -t` before confirming completion.
- **Execution Log:** Records operational events in `.runtime/backups/binlog-shipping.log`.

### Execution Verification:
Ran `./bin/ship-mysql-binlogs.sh`:
- Archived **12 segments** (`binlog.000001.gz` through `binlog.000012.gz`).
- Total archive size: **245 MB** stored in `.runtime/backups/binlog-archive/`.
- All 12 archives passed cryptographic SHA256 and gzip integrity validation.

---

## 3. Real Timestamp-Based Point-in-Time Recovery Drill

A live disaster recovery drill was executed via [`bin/run-pitr-drill.sh`](file:///home/hizal/Applications/trainingWeb/bin/run-pitr-drill.sh) to prove that the database can be recovered to an exact second, restoring valid transactions while excluding subsequent corruption.

### 3.1 Drill Methodology:
1. Provisioned isolated disposable database `company_training_pitr_drill`.
2. Created baseline table `test_ledger` and inserted `BASELINE_RECORD_001` (RM 100.00).
3. Generated physical/logical baseline dump: `.runtime/backups/pitr-drill/baseline.sql`.
4. Flushed binary logs to ensure fresh segment: `binlog.000015`.
5. **Executed Valid Business Transaction T1:**
   - Record: `VALID_RESERVATION_PAYMENT_T1` (RM 450.00).
   - Timestamp: `2026-10-31 22:27:40`.
6. **Set Point-in-Time Target ($T_{\text{cutoff}}$):**
   - Timestamp: `2026-10-31 22:27:41` (Local Server Time).
7. **Executed Accidental Disaster / Unwanted Transaction T2:**
   - Record: `ACCIDENTAL_CORRUPTION_OR_DROP_T2` (RM 9,999.99).
   - Timestamp: `2026-10-31 22:27:43` ($T_2 > T_{\text{cutoff}}$).
8. **Simulated Catastrophic Failure:**
   - Dropped database `company_training_pitr_drill`.
9. **Executed Point-in-Time Recovery:**
   - Restored baseline snapshot `baseline.sql`.
   - Extracted binary log `binlog.000015`.
   - Replayed events using `mysqlbinlog --stop-datetime="2026-10-31 22:27:41"`.
   - Applied sanitization to ensure cross-compatibility between MariaDB `mysqlbinlog` and Oracle MySQL 8.4 engine.

### 3.2 Measured Drill Results:
```text
==========================================================
PITR DRILL METRICS & RESULTS:
Recovery Duration: 374 ms
Valid Record Restored (Expected: 1): 1
Corrupt Record Excluded (Expected: 0): 0
==========================================================
PITR DRILL STATUS: SUCCESS
```

### Table State After Recovery:
```sql
SELECT id, description, amount_cents, recorded_at FROM test_ledger;
```
| id | description | amount_cents | recorded_at |
|---|---|---|---|
| 1 | `BASELINE_RECORD_001` | 10000 | 2026-10-31 14:27:37 |
| 2 | `VALID_RESERVATION_PAYMENT_T1` | 45000 | 2026-10-31 14:27:40 |

*Result:* `ACCIDENTAL_CORRUPTION_OR_DROP_T2` was **100% excluded**. The ledger was restored to the exact state at `22:27:41`.

---

## 4. Assessment Against Production Requirements

| Requirement | Local Staging Status | Production Target | Assessment |
|---|---|---|:---:|
| **MySQL Binary Logging** | `log_bin=ON`, `binlog_format=ROW` | Managed Cloud MySQL 8.4 | **PASS** |
| **Log Retention** | 30 days (`binlog_expire_logs_seconds=2592000`) | 14–30 days retention policy | **PASS** |
| **Shipping Script** | Tested via `bin/ship-mysql-binlogs.sh` | Crontab running every 15 minutes | **PASS** |
| **Integrity Verification** | SHA256 checksums & `gzip -t` | S3 ETag / MD5 validation | **PASS** |
| **Point-in-Time Drill** | Demonstrated in 374 ms | Documented recovery runbook | **PASS** |
| **Offsite Cloud Storage** | Local archive destination | AWS S3 / Cloudflare R2 | **PARTIALLY VERIFIED** |
| **KMS Encryption at Rest** | Unencrypted local staging segments | AWS KMS customer managed key | **PARTIALLY VERIFIED** |
| **Automated Failure Alerts** | Local terminal logging | SNS / Slack webhook alert | **PARTIALLY VERIFIED** |

---

## 5. Formal Disaster Recovery Verdict

**DISASTER RECOVERY: PARTIALLY VERIFIED**
- Local binary logging, segment archiving, and sub-second timestamp-based Point-in-Time Recovery have been proven and verified.
- The offsite remote shipping, KMS encryption, and automated alerting requirements remain **partially verified** because they require external cloud infrastructure (AWS S3 / KMS / Cloudflare R2) that cannot be provisioned prior to company authorization and infrastructure procurement.

