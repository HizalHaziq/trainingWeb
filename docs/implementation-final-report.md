# Dual-customer implementation report

30 November 2026, Malaysia time.

## Repository and baseline

The work was completed in the existing `/home/hizal/trainingWeb` checkout. Git reported an unborn `main` and local checkpoints. The existing working files were retained. The baseline was 593 passing PHPUnit tests and 4,085 assertions. The local development health route returned HTTP 200 before and after activation. The configured staging and HTTPS rehearsal listeners were offline at baseline. The initial read-only database inventory was 50 development tables and 46 staging tables. [Read-only audit](dual-customer-workflow-audit.md)

## Implemented

| Area | Behavior and boundary |
| --- | --- |
| Individual account | One-time verified email sign-in, an isolated Laravel guard, name editing, and an account-scoped dashboard for bookings, payments, receipts, attendance, certificates and evaluations. New paid account bookings select Stripe even if the legacy default is Billplz. |
| Corporate booking | New public company submissions route to the verified Company Portal. Roster bookings enforce 1–20 employees and current capacity. The transaction holds all seats together and releases expired approval holds. |
| Company approval | Company approvers can view pending bookings and record decisions. Self-approval requires an explicit grant. The actor, time and reason are recorded. Provider staff retain their existing oversight and cancellation access. |
| Company invoice and settlement | Approval creates one invoice with frozen billing details, quantity, schedule and MYR amounts. Billing users can download the invoice or paid receipt only within their tenant. New corporate checkout uses the existing Stripe test gateway. Verified settlement updates the invoice and booking atomically and generates one receipt. Stripe retries retain the original checkout parameters. |
| Waitlist | Authenticated individuals and companies can request seats when capacity is insufficient. Staff can offer a full group an expiring invitation within the registration deadline. The invitation leads back to booking, where capacity is validated again. |
| Withdrawals | A company requests a withdrawal for an attendee on a confirmed future booking. Staff review and release the seat after approval. The attendee remains in the historical record and is excluded from new completion and certificate decisions. The last attendee withdrawal closes the booking. Original billing and payment history stays available for Finance. |
| Notifications and administration | The outbox handles approval, invoice, company settlement, waitlist and withdrawal notices. Filament exposes outstanding invoices, waitlist invitations and withdrawal review. Existing reports keep Stripe test receipts separate from confirmed live revenue. |

[Operating guide](company-invoice-payment-workflow.md)

## Database changes

The three migrations were exercised on disposable MySQL 8.4.13 instances, including forward application over an existing test schema. Both recovered databases were backed up privately and both checksums passed. After verification, the three migrations were applied to local development. Existing fields in nine business tables matched their pre-migration record hashes. Development now has 52 tables, and staging still has 46. The two new development tables contained zero records after migration. Historical bookings retain their original approval settings.

| Migration | Additive change |
| --- | --- |
| `2026_11_30_002216_add_company_booking_approval_and_invoices.php` | Corporate workflow marker, coordinator booking grants and an invoice table with unique booking and payment references |
| `2026_11_30_003356_create_training_waitlist_entries_table.php` | Tenant or user waitlist requests and invitation expiration |
| `2026_11_30_004214_add_withdrawal_to_registration_participants.php` | Withdrawal request, decision and departure fields on existing attendee rows |

Verify the forward migration and a restoration rehearsal on the company’s staging environment before activation. Once these tables contain company records, rolling back a migration can remove history. Prefer forward fixes or a reviewed database recovery procedure.

## Verification

| Check | Observed result |
| --- | --- |
| PHPUnit baseline | 593 tests and 4,085 assertions passed |
| PHPUnit final | 602 tests and 4,170 assertions passed |
| Python | 25 tests passed |
| Chromium over local HTTPS | Mobile company sign-in retained the selected session and completed roster booking. Desktop tenant approval and invoice download passed. Mobile individual email sign-in and dashboard passed. The checks exercised secure session cookies, 390 px and 1440 px reflow, and browser error collection. |
| Build and formatting | Vite production build and scoped Laravel Pint passed |
| npm audit | Zero vulnerabilities reported |
| Composer audit | Eight advisories across six packages. Dependency approval is pending. |
| Credential scanner | Covered source, reports, deployment files and environment templates passed |
| Stripe | Synthetic SDK responses and signed webhook fixtures verified server amounts, payment and invoice settlement, duplicate delivery, and receipt authorization. Genuine Stripe sandbox delivery remains pending replacement credentials. |

Phase 13 previously verified the explicit proxy policy and local point-in-time recovery. Browser verification for this change exercised the trusted loopback HTTPS path and secure sessions. Integrated offsite recovery remains pending. [Phase 13 verification](phase-13-final-report.md)

## Remaining decisions and release status

- Company Finance should confirm the issuer details, approved refund handling, and any statutory invoicing requirements. This change creates booking invoices using existing MYR fees.
- The existing employee substitution workflow remains controlled by the company’s cutoff setting. Customer-initiated whole-booking cancellation remains a staff-assisted workflow.
- Staff choose waitlist invitation order and validity. A company policy is needed before automatic priority or reserved offers are introduced.
- Real email delivery, staffed operation, upstream Stripe credential rotation, approved staging migrations, and written MIROS acceptance remain release gates.

**Public launch remains NO-GO.** The new schema and verified frontend build are available in local development. Staging activation and outside delivery remain pending.

## Change manifest

New application files include the individual account and waitlist controllers, company invoice and waitlist models, invoice, waitlist and withdrawal services, the training workflow mailable, and the Filament waitlist relation manager. New templates cover individual sign-in, the individual dashboard, company approvals, and workflow email. New feature tests cover individual accounts and the waitlist.

Existing code updated includes booking, coordinator permissions, public registration, Stripe checkout and settlement, receipt protection, registration review, finance reporting, training session management, completion eligibility, notifications, routes, configuration, and the related public and company Blade screens. Existing tests were updated for the approved change from public company submission to Company Portal routing. Historical documentation was retained.
