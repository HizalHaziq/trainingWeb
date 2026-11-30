# Phase 13 — Company approval pack

Prepared 2 November 2026. **DRAFT FOR HUMAN REVIEW — NOT APPROVED.**

## Objectives and current capabilities

The application manages training discovery, individual/group/company registration, capacity reservations, staff approvals, test-mode payment records, private receipts, attendance, certificate eligibility/issuance/verification, reports and website content. Role-based permissions separate training, registration and finance duties. Accessible text-size/theme controls support staff readability.

Technical verification and fixes are described in the [final report](phase-13-final-report.md) and [regression evidence](phase-13-regression-results.md). Automated results are not company authorization. The [demonstration guide](phase-13-supervisor-demo-readiness.md) uses fictional staging records and actual navigation.

## Conditions management must understand

- Stripe live payments remain disabled. Exposed test credentials have been removed from local use, but upstream revocation and genuine replacement verification remain pending.
- A leaked staging APP_KEY requires a dedicated migration; database credentials require coordinated rotation. Security approval is not granted.
- Staging now has separate storage. The development PDF affected by the former shared root was restored and checked against backup.
- Closed-log archives and offline guardrails pass. Corrected independent PITR replay is blocked by a matching reader prerequisite; encrypted offsite storage and full recovery are not verified.
- Company identity/contact, approved policies, production email, hosting/domain/ingress and operational owners remain decisions. Local logged email is not production delivery evidence.
- No public deployment, hosting purchase or live charge occurred. Human usability/UAT and signatures remain pending.

## Decision register

| # | Company decision | Decision / named owner | Evidence / approval |
| --- | --- | --- | --- |
| 1 | Application business and technical ownership | PENDING | PENDING |
| 2 | Hosting budget, recurring costs and spending authority | PENDING | PENDING |
| 3 | Hosting provider, region and data residency | PENDING | PENDING |
| 4 | Official domain | PENDING | PENDING |
| 5 | DNS administrator and recovery access | PENDING | PENDING |
| 6 | Production email provider, sender identity and delivery owner | PENDING | PENDING |
| 7 | Stripe business account custody and access | PENDING | PENDING |
| 8 | Merchant verification and bank settlement authority | PENDING | PENDING |
| 9 | Refund/cancellation policy and approving staff | PENDING | PENDING |
| 10 | Backup custody, encryption keys, retention, RPO and RTO | PENDING | PENDING |
| 11 | Monitoring, alert response and on-call responsibility | PENDING | PENDING |
| 12 | Participant support and incident escalation | PENDING | PENDING |
| 13 | Staff onboarding, permission review, departure/offboarding | PENDING | PENDING |
| 14 | Maintenance, vulnerability patching and release ownership | PENDING | PENDING |
| 15 | Public deployment authorization | PENDING — NOT AUTHORIZED | PENDING |
| 16 | Separate live-payment authorization | PENDING — DISABLED | PENDING |

Additional required decisions: approved company/privacy/training terms, financial/tax representations, data retention/deletion, log/evidence custody, credential incident handling and supervisor defect priorities. Hosting suggestions in older documents are options, not purchases or approved budgets.

## Supervisor UAT record

For each row, record actual observed result, PASS/FAIL/NOT TESTED, issue reference and reviewer initials.

| Workflow | Observed result | Status / issue / initials |
| --- | --- | --- |
| Homepage/catalogue/search/details on phone and desktop | PENDING | NOT TESTED by supervisor |
| Individual registration and validation | PENDING | NOT TESTED by supervisor |
| Corporate/group registration and approval | PENDING | NOT TESTED by supervisor |
| Fresh Stripe test checkout and signed replacement webhook | PENDING | BLOCKED |
| Verified status lookup and private receipt | PENDING | NOT TESTED by supervisor |
| Staff login, permissions and training creation | PENDING | NOT TESTED by supervisor |
| Attendance and completion eligibility | PENDING | NOT TESTED by supervisor |
| Certificate issuance/private download/public verification | PENDING | NOT TESTED by supervisor |
| Finance totals, refunds, reports and exports | PENDING | NOT TESTED by supervisor |
| Website settings and banners | PENDING | NOT TESTED by supervisor |
| Larger text, themes and older-administrator usability | PENDING | NOT TESTED by supervisor |
| Recovery/incident responsibilities understood | PENDING | NOT TESTED by supervisor |

## Human acceptance and signatures

Authorized representative name/position: ____________________

Review date/environment/version: ____________________

Decision: [ ] Approved for the explicitly recorded scope [ ] Changes requested [ ] Not approved

Accepted limitations and outstanding defects: ____________________

Conditions and responsible owners/dates: ____________________

Representative signature/date: ____________________

Technical handover recipient/signature/date: ____________________

Public deployment authorization reference/signature/date: ____________________

Separate live-payment authorization reference/signature/date: ____________________

All fields are deliberately blank. Signing technical/UAT acceptance does not automatically authorize deployment or live payments.
