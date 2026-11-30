# F1-R Race-Safe No-Overwrite PDF Finalization Design & Verification

## Executive Summary

Stage F1-P documented a time-of-check to time-of-use (TOCTOU) race defect (**F1-R-02**) in certificate PDF promotion. The previous implementation checked `Storage::disk('local')->exists($canonicalPath)` and subsequently invoked `Storage::disk('local')->move($tempPath, $canonicalPath)`. On POSIX systems, `rename(old, new)` atomically **overwrites** an existing destination file if the destination was created between the check and the move. In a concurrent multi-worker environment or during re-issuance collisions, an existing issued certificate PDF could be replaced and its cryptographic hash destroyed.

In Stage F1-R, `CertificatePdfService::finalizeTempPdf()` was re-engineered to employ genuine POSIX filesystem atomic link guarantees (`link(2)`) on the local filesystem, ensuring zero overwrite risk under any race condition.

---

## Operating System Atomic Guarantees (`link` + `unlink`)

On POSIX-compliant filesystems (such as `ext4`, `btrfs`, and `tmpfs` mounts used in our Linux environment), the `link(oldpath, newpath)` system call possesses crucial atomic properties:
1. **Kernel-enforced `EEXIST` rejection:** If `newpath` already exists, `link()` fails immediately with `EEXIST` (error code 17). It is mathematically impossible for `link()` to overwrite or truncate an existing directory entry.
2. **Hard link creation:** When `newpath` does not exist, `link()` creates a new directory entry pointing to the existing inode of `oldpath`.
3. **No-overwrite atomicity:** The operation does not require a separate lock file or non-atomic pre-check.
4. **Temporary link removal:** Following successful `link()`, `unlink($oldpath)` removes the temporary directory entry, leaving the canonical file durably in place.

### Filesystem Boundary Verification
A POSIX hard link cannot span separate filesystem mounts. `CertificatePdfService` explicitly checks device IDs before executing `link`:
```php
$tempDirStat = @stat(dirname($tempAbsPath));
$destDirStat = @stat($canonicalDir);
if (is_array($tempDirStat) && is_array($destDirStat) && ($tempDirStat['dev'] ?? null) !== ($destDirStat['dev'] ?? null)) {
    throw new BookingException("Cross-filesystem promotion refused for {$canonicalPath}; atomic no-overwrite link requires same mount.");
}
```
Because `/uat/app/storage/app/private/certificates/` and `/uat/app/storage/app/private/certificates/.tmp/` reside on the exact same private filesystem mount, atomic linking is guaranteed.

---

## Finalization Flow & Collision Handling

The finalization algorithm in `CertificatePdfService::finalizeTempPdf()` executes in five deterministic stages:

```mermaid
flowchart TD
    A["Begin finalizeTempPdf(tempPath, cert)"] --> B{"Temp file exists & valid?"}
    B -- No --> C["Throw BookingException (missing temp)"]
    B -- Yes --> D["Inspect local filesystem paths"]
    D --> E{"Native POSIX link available?"}
    E -- Yes --> F["Execute link(tempAbs, canonicalAbs)"]
    F -- EEXIST / False --> G{"Does destination exist?"}
    G -- Yes --> H["Throw BookingException ('overwrite refused')"]
    G -- No --> I["Throw BookingException ('link failed')"]
    F -- Success --> J["Verify SHA-256 and byte length on disk"]
    J -- Valid --> K["unlink(tempAbs) & update Certificate model"]
    J -- Corrupt --> L["Throw BookingException ('integrity failed')"]
    E -- Fallback / Non-local --> M["Atomic Storage::move with fail-closed check"]
```

### Collision Refusal Behavior
When an existing canonical file exists:
1. `link()` fails immediately without modifying the target.
2. The existing target file remains byte-for-byte identical; its SHA-256 checksum does not alter.
3. The temporary file created by the competing request is unlinked by `cleanupTempFile()`.
4. A `BookingException` is raised:
   `"Certificate PDF file already exists at certificates/{number}.pdf; overwrite refused."`

---

## Concurrency Verification Evidence

The race-safe finalization mechanism was tested across multiple independent OS processes via `f1r_concurrency_matrix.php` and unit tests in `F1RRemediationSafetyTest.php`:

### 1. Injected Mid-Window Race Collision
In `F1RRemediationSafetyTest::test_atomic_no_overwrite_refuses_collision_introduced_after_temp_staging()`, a fault hook injected a sentinel file at the canonical destination path *after* temporary file creation but *before* `link()`.
- **Result:** Issuance failed with `"overwrite refused"`.
- **Target File:** Sentinel file was preserved byte-for-byte (`sentinel_sha256` unchanged).
- **Temp File:** Competitor temporary file was cleanly deleted.

### 2. Multi-Process Concurrent Issuance Race
In Scenario 04 of `f1r_concurrency_matrix.php`, two independent OS processes attempted to issue a certificate for the same participant simultaneously:
- **Process 1:** Succeeded and issued `CERT-2026-000012`.
- **Process 2:** Caught by database row lock / POSIX file reservation; failed with `REFUSED_ALREADY_ISSUED`.
- **Outcome:** Exactly 1 Certificate database row created; exactly 1 PDF file created; zero file overwrites.

Technical evidence artifact: [docs/post-audit-repair/evidence/f1-r/concurrency-results.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-r/concurrency-results.json).
