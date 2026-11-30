# UAT scenario reconciliation

30 November 2026, Malaysia time. The historical matrix lists 117 unique scenario IDs. The original master business verification prompt contains 223 explicitly numbered scenarios in sections 6–17 plus unnumbered requirements in sections 18–30. The previous 117 therefore represent a selection and consolidation. The source prompt was recovered from Antigravity's local handoff artifacts.

## Previous results

| Planned | Tracked as attempted | Completed executions | Passed | Partial | Failed | Attempted or assessed and blocked | Untested |
|---:|---:|---:|---:|---:|---:|---:|---:|
| 117 | 116 | 111 | 106 | 3 | 2 | 5 | 1 |

There are 111 unique raw browser and backend rows, including the recorded individual Stripe block and retired attendance check. The six other planned IDs are `PAY-EXT-01`, `PAY-EXT-02`, `SEC-DEPS`, `SEC-STG-SYNC`, `NOTIF-EXT-SMTP` and `OPS-16`. These are report-level classifications. In particular, an assessed missing Stripe prerequisite establishes a block even where a hosted Checkout attempt was impossible. The historical matrix counts a failed Composer execution among the 111 completed executions and excludes the five blocked entries.

| Historical status and ID | Cause and affected implementation | Resolution or required action |
|---|---|---|
| Partial `IND-03` | Original scenario asks for password recovery. `IndividualAccountController` and `individual-sign-in.blade.php` implement passwordless email links. | Passwordless authentication was exercised. Confirm acceptance as the account recovery model before marking the original scenario satisfied. |
| Partial `REP-01` | `config/training.php` disables employee substitution. `CompanyPortalBookingService` contains the guard. | Confirm policy, authority, reapproval and UI scope before enabling substitution. |
| Partial `UX-THEME` | `company-layout.blade.php` uses a light-only portal while public and Filament surfaces support theme selection. | Sponsor to accept current Company Portal theme or approve separate scope. |
| Failed `TRN-02` | Former attendance roster retired in November. | Option B selected. Staff-managed attendance implemented on Training Completions. The historical probe still targets the retired URL and must be read in that context. [Decision](attendance-scope-decision.md) |
| Failed `SEC-DEPS` | Eight locked Composer advisories. | Current Composer audit passed. [Changes](dependency-security-remediation-report.md) |
| Blocked `IND-11` | Missing test API secret blocks individual Checkout in the Stripe payment service. | Stripe account owner provision, then genuine hosted individual Checkout. |
| Blocked `PAY-EXT-01` | Missing test API and webhook credentials block approved corporate Checkout in `CompanyTrainingController`. | Stripe account owner provision and genuine approved corporate Checkout. |
| Blocked `PAY-EXT-02` | Unauthenticated Stripe CLI and absent staging signing secret. | Owner revocation and reauthorization, then forwarding via `bin/stripe-test-listen` into verified staging. |
| Blocked `SEC-STG-SYNC` | Seven staging migrations behind, offline HTTP/HTTPS, pending credential rotations. | Schema and endpoints restored. Combined environment-security gate remains open for rotations in `BLK-03`. |
| Blocked `NOTIF-EXT-SMTP` | Mail profiles use array/log in `config/mail.php`. | IT to approve a staging relay, intended recipients and outbound delivery test. |
| Untested `OPS-16` | No partial group allocation policy. Current waitlist service offers all-or-nothing. | Confirm current policy or commission partial allocation. |

`BLK-08` combines unverified external SMTP with backup and recovery infrastructure. The current backup checksum and isolated restore establish local recovery evidence. External email delivery, encrypted offsite backup and an end-to-end RTO/RPO drill are outstanding. `BLK-07` is an approved booking's short payment hold, separate from the 48-hour approval window. `BLK-09` includes both individual account design and Company Portal theme. `BLK-10` is waitlist allocation policy.

## Consolidated and missing evidence

The audit IDs are not consistently used for the original assertions. `PUB-04` checked Livewire search, so separate training category coverage requires its own evidence. `GRP-05` records the 21-person rejection requested under original `GRP-06`. The original `IND-03` password recovery is a design divergence. `COM-14` records isolation in the reverse tenant direction and accompanying automated tenant-policy tests are needed for complete direction and object coverage. Historical `TRN-02` looked at the retired route. Option B supersedes original QR check-in-specific requirements `TRN-03`–`TRN-06` and `TRN-11` where they require a QR scanner. The original certificate independence and withdrawn participant protections remain required. `APP-*`, `INV-*`, and `PAY-*` contain additional ID drift. Review each recorded assertion against its original text.

| Original section | Direct or consolidated evidence | Remaining execution gap |
|---|---|---|
| 18. Customer dashboards | Individual sign-in, booking list, status, role isolation and receipt. Company dashboard, approvals and financial access. | Every profile, filter, menu, feedback, loading and error state lacks individualized execution evidence. Attendance visibility in customer dashboards was superseded by the staff-only scope. |
| 19. Filament | `ADM-ROUTES` groups 18 routes. Feature tests cover selected record actions, exports, validation and role restrictions. | A page HTTP 200 leaves create/edit/search/filter/sort/pagination/bulk-action obligations open for resources without dedicated cases. |
| 20. Role and privacy | `SEC-RBAC`, `SEC-THROTTLE`, `SEC-CO-ADM`, tenant and receipt protections, proxy and session tests. | Complete per-object and per-role privacy matrix and authorized direct actions across all resources remain unproven. |
| 21. Notifications | Outbox deduplication and retry, failure, corporate billing and participant confirmation, reschedule fan-out. | External delivery and separate evidence for every lifecycle notification are incomplete. |
| 22. UX | `UX-RESP`, five viewports, representative axe and keyboard checks. `UX-THEME` remains partial. | Screen-reader and full interaction-state verification remain open. |
| 23. Environment and security | Local proxy, cookies, MySQL isolation, backup checksum and restore. | Stripe credential revocations, staging key/password rotation and offsite DR remain open. |
| 24–26. Regression, defect handling and reconciliation | Exact command results and controlled reconciliation in the companion reports. | Genuine Stripe records and historical transaction-by-transaction provider reconciliation remain open. |
| 27–30. Evidence, reporting and final gates | Ten current reports and historical private evidence. | Final business approval awaits the outstanding mandatory scenarios, owner actions and human sign-off. |

## Original numbered scenario crosswalk

An exact matching historical ID is a link to a recorded assertion. It does not certify that the assertion fully matched the original text. An absent ID means the original scenario had no same-ID row in the previous 117. Some of those scenarios are covered by a differently numbered assertion or automated tests and still need explicit evidence to close.

Of the 223 original IDs, 103 have identical IDs in the 117-row matrix and 120 lack a same-ID row. The matrix added 14 supplementary IDs.

| Original ID | Original requirement | Historical same-ID evidence |
|---|---|---|
| `PUB-01` | Homepage loads successfully. | Recorded pass |
| `PUB-02` | Navigation links work. | Recorded pass |
| `PUB-03` | Training catalogue displays available training. | Recorded pass |
| `PUB-04` | Training categories and filters work. | Recorded pass |
| `PUB-05` | Training details display correct information. | Recorded pass |
| `PUB-06` | Training schedules, venues, instructors and fees are correct. | Recorded pass |
| `PUB-07` | Session availability reflects actual capacity. | Recorded pass |
| `PUB-08` | Individual registration pathway works. | Recorded pass |
| `PUB-09` | Company registration pathway routes to the verified Company Portal. | Recorded pass |
| `PUB-10` | Legacy public company registration cannot bypass mandatory approval. | Recorded pass |
| `PUB-11` | Historical registration links remain functional where appropriate and authorised. | No same-ID row |
| `PUB-12` | Contact and enquiry functionality works where implemented. | Recorded pass |
| `PUB-13` | Training brochures and public downloads work. | Recorded pass |
| `PUB-14` | Website content management changes appear correctly. | Recorded pass |
| `PUB-15` | Unpublished or unavailable training is handled correctly. | Recorded pass |
| `IND-01` | Register an individual account. | Recorded pass |
| `IND-02` | Verify account authentication and login. | Recorded pass |
| `IND-03` | Verify password recovery using a controlled notification environment. | Recorded partial |
| `IND-04` | Browse available training. | No same-ID row |
| `IND-05` | Select a training session. | No same-ID row |
| `IND-06` | Complete registration information. | No same-ID row |
| `IND-07` | Validate required fields. | Recorded pass |
| `IND-08` | Confirm correct training fee. | Recorded pass |
| `IND-09` | Create an individual booking. | Recorded pass |
| `IND-10` | Verify temporary seat reservation. | Recorded pass |
| `IND-11` | Initiate Stripe-hosted Checkout. | Blocked |
| `IND-12` | Complete a genuine Stripe test-mode payment. | No same-ID row |
| `IND-13` | Receive and verify the signed webhook. | No same-ID row |
| `IND-14` | Confirm payment success in MySQL. | No same-ID row |
| `IND-15` | Confirm booking status. | No same-ID row |
| `IND-16` | Confirm receipt generation. | No same-ID row |
| `IND-17` | Confirm receipt download. | Recorded pass |
| `IND-18` | Confirm customer notification. | No same-ID row |
| `IND-19` | Confirm booking appears in the individual dashboard. | Recorded pass |
| `IND-20` | Confirm session capacity is correct. | Recorded pass |
| `IND-21` | Verify the customer cannot view another customer's booking. | Recorded pass |
| `IND-22` | Verify customer logout. | Recorded pass |
| `IND-23` | Verify individual bookings do not require company approval. | Recorded pass |
| `IND-24` | Verify failed and abandoned payments do not confirm bookings. | Recorded pass |
| `IND-25` | Verify expired seat holds release capacity. | Recorded pass |
| `COM-01` | Company account registration. | Recorded pass |
| `COM-02` | Company verification workflow. | No same-ID row |
| `COM-03` | Company account login. | Recorded pass |
| `COM-04` | Company profile management. | No same-ID row |
| `COM-05` | Company billing information. | No same-ID row |
| `COM-06` | Authorised company user invitation or assignment. | No same-ID row |
| `COM-07` | Company role management. | Recorded pass |
| `COM-08` | Company administrator permissions. | No same-ID row |
| `COM-09` | Booking officer permissions. | Recorded pass |
| `COM-10` | Company approver permissions. | Recorded pass |
| `COM-11` | Billing contact permissions. | Recorded pass |
| `COM-12` | Company dashboard displays correct company records. | Recorded pass |
| `COM-13` | Unverified company cannot bypass verification restrictions. | Recorded pass |
| `COM-14` | Company A cannot access Company B records. | Recorded pass |
| `COM-15` | Disabled company users cannot perform restricted actions. | Recorded pass |
| `COM-16` | Existing historical corporate registrations remain accessible to authorised users. | Recorded pass |
| `GRP-01` | Register one participant. | Recorded pass |
| `GRP-02` | Register five participants. | Recorded pass |
| `GRP-03` | Register ten participants. | No same-ID row |
| `GRP-04` | Register twenty participants. | Recorded pass |
| `GRP-05` | Attempt to register twenty-one participants. | Recorded pass |
| `GRP-06` | Attempt to register zero participants. | Recorded pass |
| `GRP-07` | Attempt to register more participants than available seats. | Recorded pass |
| `GRP-08` | Submit duplicate participant information and verify the applicable validation. | No same-ID row |
| `GRP-09` | Submit incomplete participant information. | No same-ID row |
| `GRP-10` | Verify correct group pricing. | No same-ID row |
| `GRP-11` | Verify correct billing information. | No same-ID row |
| `GRP-12` | Verify duplicate submission protection. | No same-ID row |
| `GRP-13` | Verify each participant is associated with the correct booking. | No same-ID row |
| `GRP-14` | Verify twenty participants can be managed through Filament. | Recorded pass |
| `GRP-15` | Verify no partial booking is silently created when insufficient seats exist. | Recorded pass |
| `APP-01` | Submit a new company booking. | No same-ID row |
| `APP-02` | Verify booking enters pending approval. | No same-ID row |
| `APP-03` | Verify approver receives the approval request. | No same-ID row |
| `APP-04` | Verify authorised approver can view the booking. | Recorded pass |
| `APP-05` | Verify participant information and total amount. | Recorded pass |
| `APP-06` | Approve the booking. | Recorded pass |
| `APP-07` | Verify approver identity and timestamp. | No same-ID row |
| `APP-08` | Verify approved booking becomes eligible for payment. | No same-ID row |
| `APP-09` | Reject a separate booking. | Recorded pass |
| `APP-10` | Verify rejection reason. | Recorded pass |
| `APP-11` | Verify rejected booking cannot proceed to payment. | No same-ID row |
| `APP-12` | Verify unauthorized user cannot approve. | Recorded pass |
| `APP-13` | Verify another company cannot approve the booking. | No same-ID row |
| `APP-14` | Verify self-approval follows explicitly authorised company policy. | No same-ID row |
| `APP-15` | Verify approval expiry. | No same-ID row |
| `APP-16` | Verify expired approval releases reserved seats. | No same-ID row |
| `APP-17` | Attempt direct payment before approval. | Recorded pass |
| `APP-18` | Attempt approval through an unauthorized API or Livewire request. | No same-ID row |
| `APP-19` | Verify repeated approval requests are idempotent. | No same-ID row |
| `APP-20` | Verify material changes to participants, prices or session details cannot bypass required reapproval. | No same-ID row |
| `INV-01` | Approved company booking automatically generates an invoice. | Recorded pass |
| `INV-02` | Invoice is not issued for an unapproved booking. | Recorded pass |
| `INV-03` | Rejected booking cannot generate an issued invoice. | Recorded pass |
| `INV-04` | Invoice number is unique. | No same-ID row |
| `INV-05` | Company name is correct. | No same-ID row |
| `INV-06` | Billing details are correct. | No same-ID row |
| `INV-07` | Training information is correct. | No same-ID row |
| `INV-08` | Participant quantity is correct. | No same-ID row |
| `INV-09` | Unit price is correct. | No same-ID row |
| `INV-10` | Total amount is correct. | No same-ID row |
| `INV-11` | Invoice PDF opens successfully. | Recorded pass |
| `INV-12` | Invoice PDF can be downloaded. | No same-ID row |
| `INV-13` | Invoice initially shows unpaid status. | Recorded pass |
| `INV-14` | Company users can access their authorised invoices. | No same-ID row |
| `INV-15` | Another company cannot access the invoice. | No same-ID row |
| `INV-16` | Duplicate approval does not generate duplicate active invoices. | No same-ID row |
| `INV-17` | Invoice retains its historical billing and pricing snapshot. | No same-ID row |
| `INV-18` | Changes to company profile do not silently rewrite historical invoices. | No same-ID row |
| `INV-19` | Cancellation or adjustment preserves an auditable document history. | No same-ID row |
| `INV-20` | Invoice becomes paid only after verified payment settlement. | No same-ID row |
| `PAY-01` | Approved company booking can initiate payment. | No same-ID row |
| `PAY-02` | Checkout amount equals invoice amount. | No same-ID row |
| `PAY-03` | Currency is MYR. | No same-ID row |
| `PAY-04` | Stripe amount conversion to integer sen is correct. | No same-ID row |
| `PAY-05` | Checkout reference identifies the correct booking. | No same-ID row |
| `PAY-06` | Successful Stripe test payment. | No same-ID row |
| `PAY-07` | Signed webhook verification. | Recorded pass |
| `PAY-08` | Payment status becomes successful. | Recorded pass |
| `PAY-09` | Invoice becomes paid. | Recorded pass |
| `PAY-10` | Booking becomes confirmed. | Recorded pass |
| `PAY-11` | Receipt is generated. | Recorded pass |
| `PAY-12` | Company billing contact receives the relevant notification. | Recorded pass |
| `PAY-13` | Participants receive relevant training information. | Recorded pass |
| `PAY-14` | Company dashboard displays correct payment status. | No same-ID row |
| `PAY-15` | Finance dashboard displays the transaction correctly. | No same-ID row |
| `PAY-16` | Duplicate webhook does not duplicate payment. | Recorded pass |
| `PAY-17` | Duplicate webhook does not duplicate receipt. | Recorded pass |
| `PAY-18` | Invalid webhook signature is rejected. | Recorded pass |
| `PAY-19` | Incorrect payment amount cannot confirm the booking. | Recorded pass |
| `PAY-20` | Incorrect currency cannot confirm the booking. | Recorded pass |
| `PAY-21` | Browser success redirect alone cannot confirm payment. | No same-ID row |
| `PAY-22` | Cancelled or failed Checkout does not confirm payment. | No same-ID row |
| `PAY-23` | Payment cannot be initiated before mandatory approval. | No same-ID row |
| `PAY-24` | Unauthorized user cannot pay or manipulate another company's booking. | No same-ID row |
| `PAY-25` | Test payments are clearly distinguished from real revenue. | Recorded pass |
| `PAY-26` | Repeated Checkout attempts cannot cause duplicate settlement. | No same-ID row |
| `PAY-27` | Delayed or out-of-order webhooks do not corrupt state. | No same-ID row |
| `PAY-28` | Payment arriving after a seat reservation expires does not cause overselling. | Recorded pass |
| `PAY-29` | Competing successful payments for the same booking are detected and safely reconciled. | No same-ID row |
| `PAY-30` | Test-mode payment references are traceable through booking, invoice, receipt and finance records. | No same-ID row |
| `CAP-01` | Individual registration consumes the correct seat quantity. | No same-ID row |
| `CAP-02` | Company booking reserves the correct number of seats. | No same-ID row |
| `CAP-03` | Approval does not double-count reserved seats. | No same-ID row |
| `CAP-04` | Payment confirmation does not double-count seats. | Recorded pass |
| `CAP-05` | Expired individual reservation releases seats. | No same-ID row |
| `CAP-06` | Expired company approval releases seats. | No same-ID row |
| `CAP-07` | Expired payment reservation is handled safely. | No same-ID row |
| `CAP-08` | Cancelled booking releases applicable seats. | No same-ID row |
| `CAP-09` | Approved participant withdrawal releases exactly one seat. | No same-ID row |
| `CAP-10` | Repeated withdrawal approval cannot release seats twice. | Recorded pass |
| `CAP-11` | Concurrent booking requests cannot oversell. | Recorded pass |
| `CAP-12` | Simultaneous group bookings cannot oversell. | Recorded pass |
| `CAP-13` | Expiry and payment processing races preserve capacity integrity. | No same-ID row |
| `CAP-14` | Capacity remains correct after participant replacement. | No same-ID row |
| `CAP-15` | Capacity remains correct after rescheduling. | No same-ID row |
| `CAP-16` | Database and displayed availability agree. | No same-ID row |
| `WDR-01` | Company submits a withdrawal request. | Recorded pass |
| `WDR-02` | Staff receives the request. | No same-ID row |
| `WDR-03` | Staff reviews the request. | No same-ID row |
| `WDR-04` | Authorised staff approves withdrawal. | Recorded pass |
| `WDR-05` | Participant status becomes withdrawn. | No same-ID row |
| `WDR-06` | Exactly one seat becomes available. | Recorded pass |
| `WDR-07` | Other participants remain confirmed. | No same-ID row |
| `WDR-08` | Original participant record is preserved. | No same-ID row |
| `WDR-09` | Original invoice remains historically accurate. | Recorded pass |
| `WDR-10` | Original payment remains recorded. | Recorded pass |
| `WDR-11` | No automatic Stripe refund occurs. | Recorded pass |
| `WDR-12` | Finance receives or can access the pending financial review. | No same-ID row |
| `WDR-13` | Finance can approve or reject a refund according to authorised policy. | Recorded pass |
| `WDR-14` | Unauthorized staff cannot process a refund. | Recorded pass |
| `WDR-15` | Any authorised refund is separately recorded. | No same-ID row |
| `WDR-16` | Duplicate refund requests cannot generate duplicate refunds. | Recorded pass |
| `WDR-17` | Finance reconciliation reflects any completed refund correctly. | No same-ID row |
| `WDR-18` | Withdrawn participant cannot improperly check in or obtain a certificate. | Recorded pass |
| `WDR-19` | Withdrawal and refund decisions remain auditable. | No same-ID row |
| `REP-01` | Company requests a participant replacement. | Recorded partial |
| `REP-02` | Authorised staff reviews the request. | No same-ID row |
| `REP-03` | Replacement details are validated. | No same-ID row |
| `REP-04` | Original participant history is preserved. | No same-ID row |
| `REP-05` | Replacement participant is associated with the correct booking. | No same-ID row |
| `REP-06` | Total seat allocation remains correct. | No same-ID row |
| `REP-07` | Original participant cannot use invalidated attendance credentials. | No same-ID row |
| `REP-08` | Replacement participant receives correct training details. | No same-ID row |
| `REP-09` | No unnecessary new payment is created. | No same-ID row |
| `REP-10` | Approval and financial implications follow authorised policy. | No same-ID row |
| `REP-11` | Replacement cannot be used to obtain an inappropriate certificate. | No same-ID row |
| `OPS-01` | Authorised staff can reschedule training. | Recorded pass |
| `OPS-02` | Updated date is displayed correctly. | No same-ID row |
| `OPS-03` | Updated venue and instructor are displayed correctly. | No same-ID row |
| `OPS-04` | Affected participants are notified. | Recorded pass |
| `OPS-05` | Company contacts are notified. | No same-ID row |
| `OPS-06` | Original schedule history is preserved. | No same-ID row |
| `OPS-07` | Authorised staff can cancel a session. | No same-ID row |
| `OPS-08` | Affected bookings are identified. | No same-ID row |
| `OPS-09` | Cancelled session cannot accept new bookings. | No same-ID row |
| `OPS-10` | Financial review is available where required. | No same-ID row |
| `OPS-11` | Individual customer can join waitlist where implemented. | Recorded pass |
| `OPS-12` | Company can request group waitlist places. | No same-ID row |
| `OPS-13` | Available seats trigger the appropriate offer. | Recorded pass |
| `OPS-14` | Expired waitlist offers are handled correctly. | No same-ID row |
| `OPS-15` | Waitlist acceptance cannot oversell capacity. | No same-ID row |
| `OPS-16` | Partial group allocation requires explicit acceptance. | Not tested |
| `TRN-01` | Confirmed participant appears in training coordinator records. | No same-ID row |
| `TRN-02` | Attendance list is correct. | Recorded failure |
| `TRN-03` | QR check-in works. | No same-ID row |
| `TRN-04` | Duplicate check-in is safely handled. | No same-ID row |
| `TRN-05` | Invalid QR code is rejected. | No same-ID row |
| `TRN-06` | Withdrawn participant cannot check in improperly. | No same-ID row |
| `TRN-07` | Attendance officer permissions are correct. | No same-ID row |
| `TRN-08` | Attendance correction retains audit history. | No same-ID row |
| `TRN-09` | Absent participant is handled correctly. | No same-ID row |
| `TRN-10` | Training completion requires applicable eligibility checks. | No same-ID row |
| `TRN-11` | QR check-in alone does not automatically issue a certificate. | No same-ID row |
| `TRN-12` | Authorised completion approval works. | Recorded pass |
| `TRN-13` | Eligible participant receives certificate. | Recorded pass |
| `TRN-14` | Certificate PDF opens and downloads. | No same-ID row |
| `TRN-15` | Certificate identifier is unique. | Recorded pass |
| `TRN-16` | Public certificate verification works. | No same-ID row |
| `TRN-17` | Revoked certificate is invalidated. | Recorded pass |
| `TRN-18` | Ineligible participant cannot receive certificate. | Recorded pass |
| `TRN-19` | Training evaluation can be submitted. | Recorded pass |
| `TRN-20` | Evaluation reports display correct information. | Recorded pass |
