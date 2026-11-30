# AUD-004 — attendance, completion and certificate eligibility

12 November 2026 · `/home/hizal/trainingWeb` · Targeted Stage 1 repair. Original audit evidence is preserved. No recovered schema migration, historical business-data repair, external customer email, live payment, provider activation or public deployment was performed.

**Status: FIXED AND VERIFIED** for the circular completion defect. Assessment entry is separate AUD-005 work.

## Defect and reproduction

Opening completion early created Not Started. Eligibility then required an already completed/approved record, while synchronization promoted the record only if it was already eligible. This circular dependency left a fully present attendee permanently ineligible. The new pre-fix regression follows early review → attendance → resync and fails at the expected Completed state. The original audit recorded the same real browser failure at 100% attendance.

## Correction / files

[CertificateEligibilityService](../../app/Services/CertificateEligibilityService.php) separates derived baseline completion from the persisted eligibility flag. Automatic Not Started/In Progress states can qualify when attendance, concluded-session timing and assessment gates pass. Explicit Awaiting Review still needs the existing recorded approval; Not Completed/Failed Assessment are not silently promoted, and exemption behavior remains explicit. All other certificate gates—registration, financial clearance, required feedback and duplicate active issuance—still apply.

Synchronization locks current records, loads fresh attendance instead of a cached relation, recalculates metrics and eligibility together, and records completion.synchronized audit entries when values change. Supplied actors require certificates.manage. Locked records are returned unchanged; finalized sessions cannot silently acquire an implicit completion. A future closed session is not treated as concluded merely because of its status.

[ManageTrainingCompletions](../../app/Filament/Pages/ManageTrainingCompletions.php) no longer synchronizes during mount/session selection. Viewing historical data is read-only; authorized staff explicitly use **Re-Evaluate Criteria**. This prevents applying corrected calculations automatically to recovered historical completions.

Issuance rereads current state under locks, requires the existing management permission, honors all eligibility gates and does not alter a locked completion. The unsafe force-override route to ignoring eligibility has been removed. First-time eligible issuance continues to produce its PDF and private/public access paths. Existing-certificate reissue is separately blocked pending versioning approval.

## Regressions and actual browser journey

Fourteen new completion feature cases pass: early review then Present, partial/absent/excused attendance, correction from Present to Absent, explicit review/failure states, required unpassed assessment, future session, locked record preservation, read-only historical viewing, locked-unapproved eligibility, and finalized-session safety. Existing certificate/evaluation tests cover exemption, manual recorded approval/assessment values, revocation, access controls and other eligibility cases.

Real isolated browser sequence:

1. Open a new fictional unfinalized session’s completion page before attendance; assert no record was written automatically.
2. Explicitly Re-Evaluate Criteria; Not Started appears.
3. Mark Present in attendance; verify persistence.
4. Return and explicitly reevaluate; **100.0%, Completed, Eligible** appear.
5. Authorized staff issue the certificate; download returns a PDF.
6. Anonymous public verification shows **Valid Certificate of Completion** with existing privacy protections.

**PASS.** [Completed/eligible screenshot](evidence/screenshots/completion-fixed.png) · [public verification](evidence/screenshots/certificate-verified.png) · [eight targeted checks](evidence/stage1-journeys.json).

The original storage override incident was caught, corrected and this complete journey rerun with a fresh attendee. [Isolation correction](evidence/storage-isolation-correction.json). The new certificate PDF is in the isolated storage tree; all original storage fingerprints match.

## Remaining limits / approval

No original completion was bulk synchronized, approved or repaired. Explicit manual review/assessment policy was not invented, and the missing scoring/reassessment interface is **AWAITING BUSINESS REQUIREMENTS**. The existing completed-attendance Unlock issue (AUD-008) is unchanged Stage 2 work. Physical QR-camera acceptance and real external mail remain unverified.
