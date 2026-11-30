# Stage 1 executive report

12 November 2026 · `/home/hizal/trainingWeb` · Targeted Stage 1 repair. Original audit evidence is preserved. No recovered schema migration, historical business-data repair, external customer email, live payment, provider activation or public deployment was performed.

Five assigned findings are **FIXED AND VERIFIED**. Assessment remains **AWAITING BUSINESS REQUIREMENTS**. Destructive certificate reissue is mitigated, but full versioning is **PARTIALLY FIXED / awaiting schema approval**. The application is **NOT READY for real company use** yet.

| Issue | Status | Evidence | Remaining action |
|---|---|---|---|
| AUD-001 | FIXED AND VERIFIED | Nine security-tool tests; current scan clean; approved original admin rotation, normal browser login, three administrator pages and logout verified | No further rotation approval needed for admin@example.test; maintain private credential handling. Git has no committed HEAD, so historical remote exposure cannot be established. |
| AUD-002 | FIXED AND VERIFIED | Anonymous existing-email Livewire/browser regressions show only newly submitted profile; original profile unchanged | No new identity-verification policy implemented. Any future profile reuse/merge requires explicit ownership rules. |
| AUD-003 | FIXED AND VERIFIED | Stale-model permutations; four real MySQL process races; signed callback interleavings; actual two-tab stale confirmation blocked | Keep the reviewed-state token on future admin decision controls and maintain lock ordering. |
| AUD-004 | FIXED AND VERIFIED | Early completion review → Present → explicit resync → Completed → Issue → private PDF → anonymous verification passes in browser | Do not interpret this as implementing assessment entry/approval. Explicit review/lock gates remain. |
| AUD-005 | AWAITING BUSINESS REQUIREMENTS | Existing schema/gates inspected; decision specification prepared | Company must approve assessor, scoring, approval, reassessment and amendment rules before implementation. |
| AUD-006 | FIXED AND VERIFIED | Confirmation displays full submitted name in HTTP, Livewire and mobile screenshot checks | No outstanding issue for this defect. |
| AUD-007 | PARTIALLY FIXED | Current runtime refuses destructive overwrite; nine separate prototype/version-history tests pass | Approve versioning schema and coordinated version-aware application changes before enabling reissue. No recovered migration was applied. |

## What changed in plain language

- Browser tests no longer contain or silently use an administrator password. You explicitly approved rotation of **admin@example.test** in development; the old password is rejected, and the new value exists only in the private local credential file. The other 15 development accounts, existing administrator roles and permissions are unchanged.
- A booking now stores its own submitted participant details in a new participant row. Supplying someone’s email does not read, overwrite or attach their protected participant profile. Existing historical relationships stay intact. Confirmation uses full_name, and new receipts prefer booking-submitted names.
- Administrative decisions lock and reread current state. Stale decisions fail with refresh/review guidance. Confirmation dialogs retain the status originally reviewed, so Livewire rehydration cannot erase the stale-state check. Fresh, deliberate rejection/cancellation still follows existing rules.
- Completion can progress after attendance changes without needing its own eligibility to be true first. Synchronization is explicit and audited. Merely visiting historical completions does not update them; locked/finalized and manual-review gates remain protected.
- Reissue no longer replaces an old certificate’s number/token or creates a self-reference. Until the schema is approved, it returns a safe explanatory message. New, first-time eligible issuance continues to work.

## Actual verification

| Collection | Result |
|---|---|
| Before-change full PHPUnit baseline | 395 passed, 1,981 assertions |
| Final full application PHPUnit suite | **435 passed, 2,147 assertions; zero failures/errors/skips** |
| Added application regression cases | 40; legacy reissue test strengthened for the explicit safety gate |
| Separate inactive versioning proposal | 9 passed, 29 assertions, on its own disposable schema |
| Python credential/scanner regressions | 9 passed |
| Repeated historical browser collection | 236 passed: 128 public + 27 interactions + 9 accessibility tests + 64 admin + 8 role checks |
| Targeted browser repair checks | 8 passed for privacy/completion/PDF/verification/reissue safety; 4 additional real-dialog decisions passed |
| Original administrator rotation verification | Login + three authorized pages + logout passed |
| Composer/npm audits, Vite build, Pint | PASS; zero current dependency advisories |

These collections overlap and are not combined into an inflated test total. The old failed certificate journey is now verified end-to-end. Genuine Stripe-hosted TEST checkout remains **BLOCKED** by the owner’s earlier deferral; no real provider account was connected.

## Data protection and one corrected harness incident

Fresh private SQL backups of both recovered databases were restored into separate test schemas and all 46 table digests in each matched. Application tests used restricted dedicated test accounts and schemas. All 657 pre-existing file fingerprints were reviewed; changes are limited to the targeted source/test files. Original audit files, environment files/APP_KEYs, dependency manifests, design assets and migrations are unchanged.

A storage check caught one fictional test PDF temporarily overwriting an original certificate PDF because the temporary PHP HTTP server did not populate the environment globals used by Laravel’s storage-path helper. The original PDF was restored from a verified archive and matched the **pre-stage SHA256 exactly**. The private browser router now explicitly sets the application storage path and verifies both database and private-disk roots before handling requests. The affected journey was rerun with a fresh fictional attendee; the new PDF exists in isolated storage. Final checks show **all 803 original storage files unchanged and no new files in original storage**. No original certificate row changed. This incident is documented rather than hidden.

Across 92 original tables, there are no unexpected business-table changes. The only authorized persistent account change is the approved admin password/remember-token rotation. Its four sessions were invalidated as approved; audit/cache/session activity from normal verification is recorded separately. No historical registrations, payments, participants, certificates or completions were repaired or merged.

## What needs your decision and what comes next

Approve the [assessment requirements](assessment-requirements.md) before grading work. Review the [certificate versioning proposal](certificate-versioning.md) before any recovered schema migration or version-aware runtime integration. Password rotation is already approved, completed and verified.

Stage 2 should address attendance unlocking (AUD-008), unused public settings (AUD-009), reviewed reservation cleanup (AUD-010), mail/scheduler operation (AUD-012/013), and separately approved Stripe testing, recovery freshness and real company/legal content (AUD-011/014/015). The [remaining blockers](remaining-blockers.md) keep these separate from this stage’s completed fixes. No redesign, claims/invoice feature expansion or deployment occurred.

Module reports: [security](security-fixes.md), [registration privacy](registration-privacy.md), [registration concurrency](registration-concurrency.md), [completion](completion-lifecycle.md), [regressions](regression-results.md).
