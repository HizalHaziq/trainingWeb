# Filament administration audit

Audited 12 November 2026 (Asia/Kuala_Lumpur). Audit only: no application repairs, dependency changes, credential rotations, real payments, external emails, or production deployment. Evidence is linked below; all write reproductions used fictional records in disposable databases/storage.

## Actual modules and browser evidence

The final admin matrix covered dashboard, programmes, categories, venues, instructors, registrations, participants, companies, attendance, completions, certificates, evaluations, payments, reports, banners, and **website-settings**, at 390/768/1024/1440px: **64 rendering/reflow checks pass**. These checks also reject unexpected JavaScript exceptions and login redirects. They prove rendering, not every mutation.

| Area | Actual action verification | Conclusion |
|---|---|---|
| Dashboard/navigation | Browser loads, authorized menu, role-specific hiding | PASS; widgets depend on fictional copied data, not production accounting assurance. |
| Programme/session lifecycle | Browser creates draft, configures dates/capacity/open status, saves published state, anonymous public listing/details | Journey 3 PASS. |
| Categories/instructors/venues/companies | Source CRUD/forms/policies and passing automated tests; browser list rendering | Implemented; all browser CRUD combinations not claimed verified. |
| Media/gallery/brochure | Restrictive uploads, normalization, private brochure storage, cleanup/source/tests | Tests pass; no arbitrary public disk write demonstrated. All 34 original file references exist. |
| Registrations | Actual row search → Approve/Reject → alertdialog Confirm → persisted statuses | Journey 4 PASS; stale-service-state transition AUD-003 remains. |
| Participants | List, relations, policy/test review | Implemented; profile ownership defect originates in public booking reuse. |
| Attendance | Actual roster Present persisted; completed lock/override source and isolated reproduction | Partial, AUD-008. No physical scanner test. |
| Completions | Early review, attendance update, return/resync | BROKEN sequence AUD-004; scoring UI missing AUD-005. |
| Certificates | Existing records/verification and automated issuance/PDF/access; isolated service reissue | Partial, AUD-007. Journey 6 stops before issuance. |
| Evaluations | Actual anonymous survey appears in admin | Journey 8 PASS. |
| Payments/refunds | Role-restricted views, source/test lifecycle | Real gateway operations blocked; no actual refund issued. |
| Reports/finance | Apply date filter, download CSV, confirm excluded data is absent | Journey 7 PASS. |
| Banners | Carousel with fictional active banners, source/time window tests | Controls pass. |
| Website settings | Actual form save and DB persistence | Two public settings have no effect, AUD-009. |
| Users/roles | Trusted-console provisioning command and policies | No web account/role CRUD is supplied by design; not counted as missing. |

## Authorization

Eight browser boundary checks pass: superadmin settings allowed; trainingadmin trainings allowed and payments 403; registration staff registrations allowed and payments 403; finance payments allowed and trainings 403; ordinary participant redirected to login on admin access. Full policy/action suite also passes. No account reset, hidden admin, session injection, or bypass was used. Stored browser state came from normal successful login.

## Controls needing correction

Three individually identified ineffective controls: **Registration guidance setting**, **Contact assistance setting**, and **Unlock session on a completed session**. These are grouped into two findings, AUD-009 and AUD-008. The absent Issue Certificate action is the result of eligibility failure, not counted as a fourth inert button. An absent assessment interface is a missing feature, not a clicked-but-inert control.

Search, CSV download, draft save/publication, normal approval/rejection, evaluation submission and appearance controls worked. Destructive record deletion and every entity/state combination were not exhaustively browser-tested. Source/automated checks provide narrower supporting evidence; do not equate them with full manual acceptance.

[Admin matrix](evidence/admin-matrix.json) · [Role probes](evidence/role-access.json) · [Journey evidence](evidence/journeys.json) · [Saved-unused settings](evidence/settings-unused.json)

## Background jobs and notifications

Current development has zero queued jobs and zero failed_jobs rows; its 46 notification-outbox rows are marked sent. With a log transport, sent does **not** establish real inbox delivery. NotificationService records failures, logs them, and supports bounded retries through notifications:retry; existing failure/retry tests passed. Notifications currently use synchronous outbox delivery, so absence of an app/Jobs directory is not a missing module.

The schedule defines reservations:expire every minute, notifications:retry every five minutes, media cleanup hourly, and payments:reconcile at 02:00, with overlap guards. No continuously running scheduler/cron/queue process was observed (AUD-013). No scheduler, expiry, reconciliation or cleanup was started against recovered records. Existing isolated tests cover expiry/retry/media behavior; this does not prove persistent host service operation. Future production monitoring needs a scheduler heartbeat and failed-outbox alerts.

[Runtime observations](evidence/runtime.json) · [Defined schedule](evidence/schedule.txt)
