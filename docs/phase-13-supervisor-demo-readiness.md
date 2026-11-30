# Phase 13 — Supervisor demonstration readiness

2 November 2026. **READY WITH CONDITIONS for a supervised local demonstration. Company acceptance: PENDING.** Public deployment and live payments remain unauthorized.

## Safe preparation

Use isolated staging on port 8080 or the self-signed HTTPS rehearsal on 8443. Development remains on 8000. The presenter retrieves the existing fictional account credentials privately from `.runtime/phase-13/demo-credentials.json`; never display that file during screen sharing. Five previously exposed passwords were replaced with unique values through Laravel's password broker. No backdoor account or new staff privilege was created. New staff, if approved later, use `app:create-staff` and hidden password input.

`PhaseThirteenDemoSeeder` is restricted to the staging database, safe mail drivers and disabled live payments. It creates a clearly labelled fictional programme with a future corporate approval example and an ended free practice session with attendance/completion/certificate examples. It uses random retry keys and verifies each returned booking belongs to its newly created session. It retains existing fixtures unchanged on repeat runs. A regression verifies refusal outside staging. The seeder was run successfully and repeated without changes.

Programme: **Supervisor Demonstration — Fictional Workplace Learning** (`phase13-supervisor-demonstration`). No actual course or accreditation is offered. The practice certificate is a fictional demonstration credential; it does not represent a real participant's completion. Existing historical Stripe test settlement/receipt remain available separately. Fresh hosted payment demonstration is currently BLOCKED by credential containment.

## Presenter walkthrough

| Step | Actual location / action | Expected observation / condition |
| --- | --- | --- |
| 1 | Homepage, Courses, search and programme details | Calm readable layout, real database dates/fees, theme/text-size controls |
| 2 | Choose a future schedule and Register | Review all four steps; try invalid email and missing privacy acknowledgement; use fictional `.test` identities only |
| 3 | Select Company sponsorship and add another learner | Company fields and group totals remain visible and correct; do not submit on behalf of real people |
| 4 | Registration status | Explain email verification; a reference alone does not grant private record access; local mail is logged, not delivered externally |
| 5 | Staff Dashboard; Training management → Trainings | Inspect existing fictional programme; open Create training; avoid changing ordinary company records |
| 6 | Registrations → Registrations | Locate the Phase 13 fictional company example awaiting approval; explain review, notes and role controls before any deliberate demo mutation |
| 7 | Attendance → Attendance & check-in | Select the fictional ended practice session and inspect its attendance; do not override real locked records |
| 8 | Certificates → Training completions; Certificates | Inspect eligibility and fictional issued certificate; ordinary Registration Staff cannot finalize/unlock/dispatch certificate actions |
| 9 | Private certificate download and public QR verification | Authorized staff PDF works; anonymous number-only download is denied; public verification masks the learner name |
| 10 | Payments & finance → Payments | Inspect historical test settlement and sandbox receipt. Explain that test amounts are separate from live revenue |
| 11 | Reports → Reports | Review reporting and authorized CSV export; explain that company reporting approval is still required |
| 12 | Website settings → Website settings; Banners | Inspect contact/content settings; keep fictional content clearly labelled |
| 13 | Acceptance pack | Record actual observations, defects, owner decisions and signatures; leave untested items unapproved |

For a fresh Stripe checkout, stop at the unavailable-credentials state until the account owner completes replacement and genuine-event verification. Do not disguise a simulation or historical receipt as a new hosted transaction.

## Evidence and remaining human work

Browser smoke covers phone/desktop public pages, staff login/navigation, HTTPS sessions and certificate privacy. The final regression report gives actual counts. The browser checks are technical evidence, not supervisor UAT.

Ask a real older administrator to read labels, use larger text, find a course, review a registration, and return from an error without assistance. Record task completion, misunderstandings and requested changes. No human observation or signature has been fabricated. Owner credential remediation and recovery prerequisites remain conditions for broader use.
