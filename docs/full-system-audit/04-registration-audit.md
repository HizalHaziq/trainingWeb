# Registration and booking integrity

Audited 12 November 2026 (Asia/Kuala_Lumpur). Audit only: no application repairs, dependency changes, credential rotations, real payments, external emails, or production deployment. Evidence is linked below; all write reproductions used fictional records in disposable databases/storage.

## Browser journeys

1. Browse → details → schedule → individual wizard → review/consent → actual submission → confirmation: **PASS**, with confirmation/privacy defects recorded separately.
2. Company-sponsored group with two participants → review → actual submission → approval state: **PASS**.
3. Admin approval → awaiting_payment; separate rejection → rejected: **PASS**. State verification waits for asynchronous action completion.

The public interaction suite explicitly checks required fields, validation feedback, preserved group details, review values, consent and actual confirmation. Automated tests additionally cover participant maximums, duplicate emails within one payload, sponsorship/company validation, pricing, transaction rollback, closed/draft/expired availability, canceled holds and concurrency.

## Confirmed defects

- **AUD-002 P1:** arbitrary submitted existing email selects an existing user/participant before identity verification. The newly successful booking grants a confirmation session which displays that existing participant’s job title. This is an observed anonymous data exposure using a synthetic marker, not a theoretical SQL injection claim.
- **AUD-003 P1:** approval checks a stale Eloquent object inside the transaction. The session is locked; the registration is not refreshed/locked. Reject then stale-approve revives the rejected record. Normal fresh-object approvals passing does not cover this race.
- **AUD-006 P2:** confirmation reads Participant.name instead of full_name, leaving the attendee name blank.
- **AUD-010 P2:** original reservation metadata contains old held states needing a reviewed reconciliation plan; no data was expired or repaired.

## Integrity tests and policy question

Last-seat concurrency passes in the final dedicated MySQL testing schema. Same-key submissions are idempotent; payload duplicates are rejected; group overflow rolls back without partial bookings. Expired awaiting-payment rows are excluded from relevant availability calculation. Confirmed seats must remain counted regardless of stale hold metadata.

**INV-001 NEEDS INVESTIGATION:** two different idempotency keys can register the same email for one session twice. This behavior was reproduced but the business rule is unspecified. It could represent allowed separate bookings. Agree the rule before adding constraints; any policy must consider canceled/rejected/reissued bookings and company/self sponsorship.

Capacity correctness under tested concurrency is not a guarantee of every administrative stale-state transition. Add regression coverage for interleaved reject/approve and for anonymous existing-email submission after remediation approval.

[Backend observations](evidence/backend-observations.json) · [Privacy proof](evidence/privacy-reproduction.json) · [Original integrity](evidence/integrity.json)
