# Production readiness checklist

Audited 12 November 2026 (Asia/Kuala_Lumpur). Audit only: no application repairs, dependency changes, credential rotations, real payments, external emails, or production deployment. Evidence is linked below; all write reproductions used fictional records in disposable databases/storage.

**Verdict: NOT READY for real company use.** The application is useful for controlled development and demonstration, but confirmed P1 security/workflow defects and external acceptance gaps prevent UAT/production sign-off.

## Confirmed foundations

- [x] Actual installed stack and current working directory verified.
- [x] All 395 PHPUnit tests / 1,981 assertions pass on dedicated testing schema.
- [x] Composer/npm current advisories: zero.
- [x] Build and non-modifying style check pass.
- [x] Four responsive widths, two public themes, keyboard/theme checks completed.
- [x] Normal individual/company submissions, publishing, approve/reject, filtered CSV and evaluation browser journeys pass.
- [x] Sampled role restrictions, CSRF and unsigned webhook rejection operate.
- [x] Original databases each have 46 tables, no checked FK orphans, and referenced media exist.
- [x] Existing backup checksums verified and original business data/source preserved during audit.

## Required before real company use

- [ ] Remove hardcoded active credential, approve and complete rotation (AUD-001).
- [ ] Prevent anonymous existing-profile disclosure and correct confirmation names (AUD-002/006).
- [ ] Fix stale lifecycle transitions and concurrency regression coverage (AUD-003).
- [ ] Complete new-attendee attendance → completion → certificate → verification browser journey (AUD-004).
- [ ] Supply approved assessment entry/approval for assessed courses (AUD-005).
- [ ] Preserve certificate reissue history and old verification identity (AUD-007).
- [ ] Resolve misleading completed-session unlock and unused public settings (AUD-008/009).
- [ ] Review historical reservation inconsistency without blind expiration (AUD-010).
- [ ] Explicitly decide when to reconnect Stripe; verify genuine test checkout and receipts before claiming payment readiness (AUD-011).
- [ ] Verify controlled real mail delivery, retry alerts and privacy-safe links (AUD-012).
- [ ] Install/monitor approved continuous scheduler; supervise queue only if used (AUD-013).
- [ ] Establish latest old-disk data comparison or formally accept snapshot freshness limitations (AUD-014).
- [ ] Replace fictional company/contact/training content with verified approved details; legal/privacy/terms approval (AUD-015).
- [ ] Confirm corporate upload/claim/invoice delivery scope; do not imply existing receipts are invoices (INV-002).
- [ ] Agree whether same person may separately book the same session (INV-001).
- [ ] Apply targeted older-user hit-area improvement and update durable project context (AUD-016/017).
- [ ] Validate actual production HTTPS, trusted proxy/secure-cookie settings, debug disabled, secret handling, least-privilege DB and private storage/backup access. Local HTTP/debug is not a production configuration.
- [ ] Establish production backup retention, off-machine restore drill, monitoring/alerting, rollback and incident ownership.
- [ ] Run role-based supervisor UAT and all eight journeys after approved repairs; no skipped external step represented as PASS.
- [ ] Obtain explicit deployment approval. No public deployment is authorized by this audit.

## Explicitly unverified external/device acceptance

Physical QR camera operation; production mail/provider delivery; genuine hosted Stripe test checkout, external refund/reconciliation; latest old-volume records; real touch/assistive-technology/older-user usability; large-dataset load/performance. These are stated limitations, not fabricated failures.
