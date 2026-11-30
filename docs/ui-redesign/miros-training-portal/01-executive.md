# MIROS Training Portal redesign

Prepared 17 November 2026, Malaysia Time. This package documents an implemented isolated preview and the evidence needed to review it. It does not authorize deployment, promotion, recovered-database changes, or organizational branding.

## Result and scope

The working application is `.runtime/miros-portal-app`; its independent runtime is `.runtime/miros-portal`. The normal application and previously verified F1 application are outside the implementation boundary. The preview uses the existing public browsing, four-step booking, verified registration lookup, certificate lookup, and Filament administration workflows.

The interface now uses **MIROS Training Portal** as its provisional product name. Shared gold/orange/black tokens, a dark public navigation bar, straightforward task links, clear training dates, a guided registration workspace, status explanations, and an organized staff sidebar replace generic company branding and inconsistent presentation. A text wordmark is used; no official logo, endorsement, accreditation claim, or MIROS programme photography was fabricated.

## Participant experience

- The homepage leads with training discovery, upcoming dates, registration tracking, certificate access, and practical help. Categories and programme/session lists depend on actual application data and have explicit empty states.
- Programme cards and details retain real fee, availability, schedule, delivery, objectives, and requirement fields. Seat calculations and registration guards remain in the existing backend.
- Booking keeps its actual four steps: training, participants, sponsorship, and review. Field labels, progress, loading feedback, error associations, and a visible submission state support completion without a new registration model.
- My Registrations and My Certificates remain the existing verified lookup experiences. No participant-account dashboard or new authentication system is invented. The interface explains unavailable external email delivery instead of promising inbox access.
- The preview continues to identify synthetic records visibly. Removing obsolete student/prototype product copy does not remove legitimate privacy, payment, or testing disclosures.

## Staff experience

The Filament 5 theme is compiled through the supported `viteTheme()` entrypoint. Navigation groups are Training Management, Registration Management, Training Delivery, and Administration. Existing modules and permissions determine what a user sees. Sessions remain under their training programme; no nonexistent session or user-management module was added.

Tables use clearer labels and discoverable filters. Shared styles improve focus visibility, touch controls, tables, and forms while retaining Filament/Livewire components and actions. The code review evidence is in the runtime's `admin-review.json`; this is a review of the changed PHP scope, not a security certification.

## Operational boundaries

| Area | Treatment |
|---|---|
| Recovered databases | Both remain untouched; their configured server is offline and was not started. Preservation uses physical datadir hashes. |
| F1 assessment implementation | Not copied or activated; independent file hashes cover the preserved F1 application and runtime scope. |
| Payment gateways | External checkout remains disabled. Local payment records remain distinguishable from live payment. |
| Email | Array/local transport only; no SMTP delivery activated. |
| Persistent processing | No scheduler daemon, persistent worker, or automatic background processing activated. |
| Certificates | Existing issuance/verification presentation retained; no reissue/version-history activation. |
| Normal source | No application edits or migrations promoted. |

## Evidence and remaining decisions

The initial preservation comparison passed with zero differences. Eight negative guard probes refused unsafe configurations before Laravel bootstrap. These observations do not establish final functional or accessibility acceptance. Final current-run PHPUnit, browser, responsive, accessibility, build, syntax, screenshot, and preservation results belong in [06-verification.md](06-verification.md); exact promotion scope belongs in [07-change-manifest.md](07-change-manifest.md).

The first isolated PHPUnit run was not a passing result: 457 tests were exercised with 2,403 assertions and 31 failures during the redesign. Failures included earlier presentation expectations and a Blade parse issue subsequently repaired. Only the final run in the verification report may be used as acceptance evidence; historical 457-test and F1 527-test reports are not current results.

Organizational approval remains necessary for the public name, authorized logo/assets, programme offerings, contact details, privacy/retention wording, training terms, and service operations. The recovered database's current record-level demo classification cannot be asserted while its server stays offline. This package must be reviewed before any separate visual-only promotion.

## Report index

1. [Skills discovery and use](02-skills.md)
2. [Page inventory and UX changes](03-page-inventory-and-ux.md)
3. [Original-data preservation](04-preservation.md)
4. [Approvals and promotion plan](05-approvals-and-promotion.md)
5. [Current verification evidence](06-verification.md)
6. [Exact changed-file manifest](07-change-manifest.md)
7. Actual rendered evidence: `screenshots/` (see the verification report for the final capture index and scope).
