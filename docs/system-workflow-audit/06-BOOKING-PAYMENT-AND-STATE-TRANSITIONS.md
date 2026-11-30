# Booking, payments and state transitions

The tables list persisted enum values and observed entry points. A dash in Current State denotes creation. A transition that leaves the displayed value unchanged may still update history, reconciliation or metadata. Refer to the [current environment](10-ACTIVATION-AND-RUNTIME-STATUS.md) for config and schema activation.

## Registration

| Current state | Action or trigger | Next state | Authorized actor | Conditions |
| --- | --- | --- | --- | --- |
| — | Self-sponsored free submission | confirmed | Public applicant | Eligible session and capacity. Commit seats immediately. |
| — | Self-sponsored paid submission | awaiting_payment | Public applicant | Hold seats and create pending payment. |
| — | Sponsored public or portal submission | awaiting_approval | Applicant or authorized coordinator | Hold seats. Portal applies roster duplicate and tenant checks. |
| pending, awaiting_approval | Approve | confirmed | Registration staff or super admin | Capacity and reviewed state pass. Free fee or matching succeeded payment with no unresolved flag. Rejected/inactive sponsor blocked. Staff approval does not recheck session availability. |
| pending, awaiting_approval | Approve | awaiting_payment | Registration staff or super admin | Fee outstanding. Give a fresh payment hold. |
| pending, awaiting_payment | Authoritative settlement | confirmed | Gateway/reconciler | Verified amount/currency/identity, open session and available capacity under the provider rules. |
| pending/awaiting states | Non-production simulation | confirmed | Authorized simulation entry point | Filament action offers eligible awaiting-payment rows. Simulation records local data. |
| pending, awaiting_approval | Reject with reason | rejected | Registration staff or super admin | Filament approval queue action. Service additionally accepts other nonterminal source states. |
| pending, awaiting_approval, awaiting_payment, confirmed | Cancel with reason | cancelled | Registration staff or super admin | Release reservation and cancel pending payment. No automatic refund. |
| pending or awaiting_payment with elapsed hold, or eligible awaiting_approval | Scheduled expiry | cancelled | Reservations scheduler | Skip unresolved registrations and those with succeeded/refunded money. |
| rejected, cancelled, completed | Reject or cancel again | Prohibited | Staff | Terminal for these actions. Settlements after termination are reviewed. |
| confirmed | Participant completion | confirmed | Training admin or super admin | Completion updates the participant-level table. No routine application transition into registration completed was found. |

`pending` and `completed` remain supported enum values. Current booking paths start in the first three states listed. Expired is a reservation state, with registration cancellation as a separate transition. `resolution_required` is a flag rather than an enum state. It blocks automatic fulfilment or retry until investigated. [RegistrationStatus](../../app/Enums/RegistrationStatus.php#L5) · [BookingService](../../app/Services/BookingService.php#L431) · [StripePaymentService](../../app/Services/Payment/StripePaymentService.php#L33)

## Seat holds and session status

| Current state | Action or trigger | Next state | Authorized actor | Conditions |
| --- | --- | --- | --- | --- |
| — | Booking | held or committed | Booking service | Paid or sponsored pending holds. Free self-sponsored commits. |
| held | Approve unpaid sponsored booking | held | Registration staff or super admin | Start payment timer. |
| held | Verified settlement / free approval | committed | Gateway/reconciler or staff | Capacity checked under the session lock. |
| held or committed | Reject/cancel application | released | Registration staff or super admin | Status history and pending payment cancellation. |
| held | Expiration | expired | Scheduler | Elapsed applicable timer and no settlement/review exception. |
| elapsed hold or stale attempt | Late settlement | committed or unchanged | Gateway/reconciler | Can commit only while provider rules still allow fulfilment. Otherwise preserve money for reconciliation. |

Occupied seats come from qualifying registrations. Confirmed/completed occupy seats and qualifying pending/awaiting rows occupy them while their hold applies. The ordinary payment hold defaults to 15 minutes, and Stripe may extend a hold to align with hosted checkout. Company approval expiry requires a configured cutover from which new bookings use the default 48-hour window. Main had no cutover, so sponsorship approvals can hold seats without a company approval expiry. [Registration::companyApprovalExpiryFrom and scopes](../../app/Models/Registration.php#L194) · [BookingService::expireHeldReservations](../../app/Services/BookingService.php#L642) · [StripeCheckoutService::prepare](../../app/Services/Payment/StripeCheckoutService.php#L83)

| Current state | Action or trigger | Next state | Authorized actor | Conditions |
| --- | --- | --- | --- | --- |
| — | Create or duplicate schedule | open by form default, chosen state, or draft on duplication | Training admin or super admin | Valid dates, capacity, deadline and required schedule information. |
| Any other than completed or target | Quick Open/Close/Postpone/Cancel | open, closed, postponed or cancelled | Training admin or super admin | Confirm action. Postpone/cancel require reason. Retains bookings and finances. |
| Form-editable session | Edit status | draft, scheduled, open, closed, postponed, cancelled or completed | Training admin or super admin | General form exposes all seven enum values. Quick-action visibility is narrower. |
| Elapsed session | Finalize completion records | completed | Training admin or super admin | Session end has passed. Adds completion-finalization markers and locks current completion rows. |
| completed/finalized | Reopen completion review | completed | Training admin or super admin | Clears finalization markers and unlocks rows with reason. |
| scheduled/open | Deadline, session start or capacity cutoff | Enum unchanged | Time or booking volume | Operational label becomes closed/full, and server-side booking checks fail. |

Session status changes do not auto-refund, cancel registrations, email participants or issue certificates. A programme separately has draft, published and archived states with a publication timestamp. [SessionStatus](../../app/Enums/SessionStatus.php#L5) · [TrainingSessionResource::statusFormOptions](../../app/Filament/Resources/TrainingSessions/TrainingSessionResource.php#L829) · [ViewTrainingSession](../../app/Filament/Resources/TrainingSessions/Pages/ViewTrainingSession.php#L64) · [Completions finalization](../../app/Filament/Pages/ManageTrainingCompletions.php#L365)

## Company, coordinator and employee

| Current state | Action or trigger | Next state | Authorized actor | Conditions |
| --- | --- | --- | --- | --- |
| — | Public account or new sponsor proposal | pending_verification | Public applicant | Extended verification schema and duplicate rules apply. |
| — | Staff company creation | verified or staff-selected valid status | Companies-managing staff | Extended fields available and staff input validated. |
| Non-verified company | Verify | verified | Companies-managing staff | Company review. Updates snapshots for eligible pending bookings. |
| Eligible company | Request corrections | needs_correction | Companies-managing staff | Notes required. Portal access blocked until approved. |
| Eligible company | Reject | rejected | Companies-managing staff | Reason required. Bookings preserved with history for review. |
| Eligible company or resolved duplicate proposal | Deactivate or resolve duplicate | inactive | Companies-managing staff | Reason for deactivation. Duplicate target must be verified and different. Eligible pending bookings can be relinked. |
| — | First account or secondary request | pending_approval | Applicant or primary coordinator | New login email, password and application inputs. |
| — | Staff adds approved representative | approved | Companies-managing staff | Dedicated action. Portal still requires verified company and active account. |
| pending_approval, suspended | Approve or reinstate | approved | Companies-managing staff | Representative verification method. Company must be verified or verified during action. |
| pending_approval | Reject | rejected | Companies-managing staff | Reason required. Optionally rejects linked pending company. |
| approved | Suspend | suspended | Companies-managing staff or allowed primary | Same company and self-suspension protection on portal route. |
| — | Add or import employee | active | Primary or coordinator | Resolve/reuse participant with identity rules, or create participant. |
| active | Confirm removal | former | Primary or coordinator | Same tenant. Archives relationship with audit. |
| former | Explicitly restore | active | Primary or companies-managing staff | Same tenant in portal. Audit history retained. |
| former | Matched by roster add service | active | Primary or coordinator | Reuses the existing matching relationship. Permission discrepancy with explicit restoration. |
| former | Edit, remove again or book | Prohibited | Portal users | Roster writes and new bookings require active membership. |

[CompanyVerificationService](../../app/Services/CompanyVerificationService.php#L18) · [CompanyAccountService](../../app/Services/CompanyAccountService.php#L303) · [CompanyEmployeeService](../../app/Services/CompanyEmployeeService.php#L39) · [Role and approval access](04-COMPANY-REGISTRATION-AND-PORTAL.md)

## Payment, attempts, refunds and reconciliation

| Current state | Action or trigger | Next state | Authorized actor | Conditions |
| --- | --- | --- | --- | --- |
| — | Create paid booking/payment or start provider attempt | pending | Booking or checkout service | Positive MYR amount. A pending simulated placeholder can precede the actual provider attempt. |
| pending, failed or cancelled | Verified provider payment | succeeded | Gateway/reconciler | Money is recorded separately from booking fulfilment. Late, duplicate or mismatched funds can require manual resolution. |
| pending or unsettled | Provider failure / unverified card state | failed or pending | Gateway/reconciler | Distinguish provider failure from unsettled payment. No seat confirmation. |
| pending or failed | Expired checkout, or pending payment on booking release | cancelled | Scheduler/staff/provider | Local and provider rules apply. A Stripe return or cancel screen alone does not reverse funds. |
| succeeded, refunded | Replay or late unpaid update | Unchanged | Gateway/reconciler | Idempotence and settled-state protection. |
| succeeded | Full verified or recorded refund | refunded | Authorized finance workflow/provider | Partial refund leaves payment succeeded. Stripe fulfils via verified provider. |
| — | Attempt lifecycle | initiated → pending, then paid, failed or expired depending on provider | Checkout/webhook/reconciler | Hosted URL after provider creation. Stripe card failure can keep the attempt pending while marking its payment failed. Cancelled is an enum value with no observed assignment in the reviewed service paths. |
| — | Authorized refund request | approved | Finance or super admin | Eligible succeeded payment, approved amount/reason and remaining unfunded amount checks. Refund enum also supports pending, failed, rejected and succeeded. |
| approved | Disburse or verify provider disposition | succeeded, approved/processing, or failed | Finance or Stripe TEST | For Stripe use verified provider status. For non-Stripe record external disbursement. |
| unreconciled | Compare provider and local state | matched, mismatched, flagged or requires_resolution | Reconciliation or finance | Provider identities, amount, currency and associated booking checked. Evidence preserved. |

[Payment enums](../../app/Enums/PaymentStatus.php) · [Attempt status](../../app/Enums/PaymentAttemptStatus.php) · [Refund status](../../app/Enums/RefundStatus.php) · [Reconciliation status](../../app/Enums/ReconciliationStatus.php) · [Stripe checkout](../../app/Services/Payment/StripeCheckoutService.php#L27) · [RefundService](../../app/Services/Payment/RefundService.php#L25)

## Checkout and finance operations

- The public payment page is GET /registration/payment/{reference}. POST /pay creates or reuses a hosted payment attempt. The customer needs booking-session context, ownership, a valid signature or an applicable legacy grant. The payment page also accepts authorized registration staff support. Checkout requires a positive amount, eligible state, sponsorship approval where applicable, no previous successful/refunded payment and no unresolved flag. Stripe applies additional status, session and hold guards. Company guard access alone does not grant checkout authorization. [PaymentCheckoutController](../../app/Http/Controllers/PaymentCheckoutController.php#L25) · [PaymentService](../../app/Services/Payment/PaymentService.php#L63)
- Stripe TEST uses hosted card checkout, explicit TEST configuration, a non-production runtime and the external-payments flag. Calls are locked and use an idempotency key. Return/cancel reads local settlement. The webhook verifies signature/time, TEST mode and event identity, and obtains authoritative provider state. It deduplicates and locks application updates. It validates attempt identity, amount, MYR and eligibility before committing seats. Retryable processing failures return 503. Unrelated/duplicate events use success responses and do not re-apply settlement. [StripeGateway](../../app/Services/Payment/StripeGateway.php#L30) · [StripeWebhookService::process](../../app/Services/Payment/StripeWebhookService.php#L17) · [StripePaymentService::apply](../../app/Services/Payment/StripePaymentService.php#L33)
- Billplz is separate legacy hosted checkout/callback code. It validates signed callback, collection, bill identity and expected amount and has its own sandbox/production gates. The local environment selects Stripe TEST. The app's production Stripe implementation is disabled. Live Billplz requires explicit production/live/external settings and configured credentials. Simulation is local test behaviour and places no real charge. Finance can manually record non-Stripe refund disbursement. No general-purpose manual bank-settlement screen was found. [PaymentService::isCheckoutAvailable](../../app/Services/Payment/PaymentService.php#L25) · [PaymentWebhookService](../../app/Services/Payment/PaymentWebhookService.php) · [BookingService::simulatePayment](../../app/Services/BookingService.php#L702)
- Private receipts are generated for applicable reconciled settlements and check customer authorization or payments.view. TEST receipts are visibly marked. Finance views expose pending payments, exceptions, attempts, refunds and amount totals. The finance widget separates test and simulated settlement from live revenue. The reconciliation command checks providers and can recover missing callbacks, subject to provider availability. [ReceiptService](../../app/Services/Payment/ReceiptService.php) · [Receipt authorization](../../app/Http/Controllers/PaymentCheckoutController.php#L174) · [PaymentReconciliationService](../../app/Services/Payment/PaymentReconciliationService.php) · [FinanceOverview](../../app/Filament/Widgets/FinanceOverview.php)

Related tests include [RegistrationBookingTest](../../tests/Feature/RegistrationBookingTest.php) · [RegistrationLifecycleAndConcurrencyTest](../../tests/Feature/RegistrationLifecycleAndConcurrencyTest.php) · [StripePaymentIntegrationTest](../../tests/Feature/StripePaymentIntegrationTest.php) · [PaymentSecurityAndWorkflowTest](../../tests/Feature/PaymentSecurityAndWorkflowTest.php) · [Runtime](10-ACTIVATION-AND-RUNTIME-STATUS.md).
