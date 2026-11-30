# Company acceptance readiness

30 November 2026, Malaysia time. The website implements the core individual and corporate workflow under local test conditions. It is **not fully verified for real-world company acceptance**. Genuine Stripe hosted Checkout for both customer types, current external webhook delivery, maintenance credential rotations and residual mandated UAT remain outstanding.

| Decision | Verdict | Evidence or open requirement |
|---|---|---|
| Development readiness | Ready for continued development | Current PHP and build checks, isolated workflows and healthy local endpoint. |
| Staging readiness | Local rehearsal available | 52 tables, 21 migrations, responsive HTTP and HTTPS. External payment and rotations remain open. |
| Individual workflow | Partially verified | Sign-in, booking and reservation verified. Genuine payment lifecycle remains blocked. |
| Corporate workflow | Partially verified | Company Portal, approval, 1–20 seats, 21 rejected, invoice, local settlement, withdrawal and Finance split verified. Genuine payment lifecycle remains blocked. |
| Payment test-mode readiness | Blocked | Owner-led Stripe key and CLI replacement and genuine Checkout. |
| Supervisor demo readiness | Ready for a local workflow rehearsal | Demonstrate registration, approval, invoice, staff attendance and completion with synthetic data. Genuine payment demonstration remains blocked. |
| Human UAT readiness | Partial | Operational UI can be reviewed. Payment and external notification acceptance remains open. |
| Production technical readiness | Open | Credential rotations, external delivery, offsite DR, mandatory scenario evidence and formal acceptance required. |
| Public deployment | Authorization pending | This work was restricted to local environments. |
| Live payment | Authorization pending | Local profiles and audit fixtures use test mode. |

### Mandatory acceptance gates

| Gate | Current evidence |
|---|---|
| Individual and corporate E2E | Booking and approval exercised. Genuine Checkout blocked for both. |
| Company Portal and cross-company protection | Passed in isolated portal and permission checks. |
| 20 participants and rejection of 21 | Passed in isolated browser plus database verification. |
| Mandatory approval and invoice issuance | Passed in isolated browser and backend checks. |
| Signed webhook, receipts, duplicate finance control | Fixture-gateway signature, reconciliation and replay checks passed. Genuine Stripe delivery remains blocked. |
| No overselling | Both MySQL booking races and capacity reconciliation passed. |
| Withdrawal and Finance separation | Staff approval releases one seat, no automatic refund, Finance approval only. Passed on synthetic data. |
| Attendance and certificates | Option B approved. Browser attendance submission, one history row and separate audited completion verified. Original QR check-in requirement superseded by the user decision. |
| Historical data | Original protected staging business rows matched over common columns. Transient cache and session rows naturally changed across audit runs. |
| Staging and HTTPS | Schema parity and local HTTP/HTTPS health verified. |
| All high-priority dependencies and obligations | Composer advisories cleared. Credential and genuine payment gates remain open. |

Human UAT and formal company approval remain separate. [Traceability and unresolved scenarios](remaining-uat-scenario-resolution.md)
