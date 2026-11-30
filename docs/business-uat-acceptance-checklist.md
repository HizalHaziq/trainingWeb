# Business UAT Acceptance Checklist (Human & Business Sign-Off)

**Audit Date:** 2026-11-30  
**Purpose:** Actionable sign-off checklist for MIROS Business Sponsor, Finance Lead, Training Coordinator Lead, and Security/IT Owner. Automated & sandbox audit results are pre-populated; human UAT and business sign-off fields remain **PENDING HUMAN EXECUTION**.

---

## 1. Automated & Sandbox Pre-UAT Gate Status (Section 30 Gates)

| # | Section 30 Acceptance Gate | Technical Audit Status | Evidence / Blocker |
|---:|---|---|---|
| 1 | Individual registration works end to end | `BLOCKED` *(local flow PASS; external Stripe Checkout BLOCKED)* | `IND-01`..`IND-25` pass except `IND-11` (`BLK-01`) |
| 2 | Company registration works end to end | `BLOCKED` *(local flow PASS; external Stripe Checkout BLOCKED)* | `COM-01`..`GRP-15` pass; `PAY-EXT-01` blocked (`BLK-01`) |
| 3 | Company Portal restrictions enforced | `PASS` | `PUB-08`..`PUB-10`, `COM-13`, `COM-15`, `COM-14` |
| 4 | Twenty-participant registration works | `PASS` | `GRP-04` (`REG-01M8N3KHNRKFNBR07CT7TPN1KM`, `GRP-14`) |
| 5 | Twenty-one participants rejected | `PASS` | `GRP-05` UI disabled + crafted POST rejected (`05-company-21-blocked.png`) |
| 6 | Mandatory company approval cannot be bypassed | `PASS` | `APP-04`..`APP-17`, `INV-02` (`403`) |
| 7 | Approved bookings generate invoices | `PASS` | `INV-01`, `INV-11`, `INV-13` (`INV-01M8N3KNA0ST5PGD4154GXWP98`, 2,175 B PDF) |
| 8 | Stripe test payments work (genuine external hosted Checkout) | `BLOCKED` | `BLK-01` — `STRIPE_SECRET` cleared under Phase 13 containment; Stripe CLI unauthenticated |
| 9 | Signed webhooks are verified | `CONDITIONAL PASS` | Local signed webhook verification & replay/mismatch/live-mode guards `PASS` (`PAY-07`..`PAY-25`); live Stripe CLI forwarding `BLOCKED` (`PAY-EXT-02`) |
| 10 | Receipts are generated | `PASS` | `PAY-11`, `IND-17`, `DEF-02`, `DEF-08` (`4/4` PDFs on disk) |
| 11 | Duplicate financial records prevented | `PASS` | `PAY-16`, `PAY-17`, Reconciliation (`0` duplicates) |
| 12 | Capacity remains accurate (no overselling) | `PASS` | `CAP-04`, `CAP-10`, `CAP-11`, `CAP-12`, `IND-25`, `PAY-28` (`0` oversold) |
| 13 | Participant withdrawal releases seats only after staff approval | `PASS` | `WDR-01`, `WDR-04`, `WDR-06`, `WDR-09`..`WDR-11`, `CAP-10` |
| 14 | Refund decisions remain under Finance control | `PASS` | `WDR-13`, `WDR-14`, `WDR-16` |
| 15 | Cross-company data access prevented | `PASS` | `COM-14`, `IND-21`, `SEC-CO-ADM` |
| 16 | Attendance and certificates work | `FAILED` *(Attendance retired; Certificates PASS)* | Certificates (`TRN-12`..`TRN-20`) `PASS`; Attendance (`TRN-02`) removed 2026-11-23 (`BLK-05`) |
| 17 | No unresolved critical or high-priority defects remain | `FAILED` *(External/Env P0/P1 blockers remain)* | All 10 code defects (`DEF-01`..`DEF-10`) fixed; `BLK-01`..`BLK-05` open |
| 18 | Existing historical data remains intact | `PASS` | Exact 0-byte diff across all 98 protected dev & staging tables |

---

## 2. Mandatory Human UAT Sign-Off Checklist (To Be Executed After `BLK-01`..`BLK-05` Resolution)

- [ ] **IT / Security Owner:** Rotate & install fresh Stripe test keys + webhook secret; authenticate Stripe CLI; patch 8 Composer advisories (`BLK-02`); execute staging `APP_KEY` & DB password rotation (`BLK-03`); migrate `company_training_staging` (+7 migrations) and start staging (`8080`) + HTTPS (`8443`) (`BLK-04`).
- [ ] **Business Sponsor:** Formally sign off on scope/policy decisions:
  - [ ] Confirm Attendance Management remains permanently retired from UAT gates (`BLK-05`) OR commission restoration.
  - [ ] Confirm whether Employee Substitution (`REP-01`) stays disabled or define governance & UI scope (`BLK-06`).
  - [ ] Approve corporate post-approval payment hold duration beyond 15 minutes (`BLK-07`).
  - [ ] Confirm passwordless individual sign-in (`IND-03`), Company Portal light-only mode (`UX-THEME`), and all-or-nothing waitlist policy (`OPS-16`).
- [ ] **Human Tester — Individual Customer:** Complete public registration -> live Stripe hosted test Checkout (`4242...`) -> receipt PDF download -> evaluation -> certificate verification.
- [ ] **Human Tester — Corporate Customer (Admin / Officer / Approver / Billing):** Register 20-employee cohort -> attempt 21st -> reject 1 cohort -> approve 1 cohort -> download invoice PDF -> pay via live Stripe hosted test Checkout (`4242...`) -> verify receipt & emails -> request 1 participant withdrawal.
- [ ] **Human Tester — MIROS Registration Staff:** Approve participant withdrawal -> verify +1 seat release -> confirm refund button/actions are denied -> verify reschedule notification.
- [ ] **Human Tester — MIROS Finance Officer:** Verify payment reconciliation, CSV export accuracy (`DEF-07`), and process manual partial refund decision.

| Role | Name | Decision (`APPROVE` / `REJECT`) | Date | Notes |
|---|---|---|---|---|
| Business Sponsor | ________________________ | `[ ]` | __________ | |
| Finance Lead | ________________________ | `[ ]` | __________ | |
| Training Operations Lead | ________________________ | `[ ]` | __________ | |
| IT / Security Owner | ________________________ | `[ ]` | __________ | |
