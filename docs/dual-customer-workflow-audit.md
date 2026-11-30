# Dual-customer workflow audit

## Baseline on 30 November 2026

The accessible Laravel checkout is `/home/hizal/trainingWeb`. The initial Git state had an unborn `main`, local checkpoints, and untracked application files. Development returned HTTP 200 on its health route. Read-only MySQL 8.4.13 inventory found 50 development tables and 46 staging tables. The staging HTTP and HTTPS listeners were offline. The application uses PHP 8.5.13, Laravel 13.39.0, Filament 5.11.0, Livewire 4.4.8, its bundled Alpine 3.17.5, Stripe PHP 22.0.1, Tailwind 4.3.3, Vite 8.3.5, Node 26.13.1, and Composer 2.11.1.

The pre-change PHPUnit suite passed 593 tests and 4,085 assertions using the separate socket-only MySQL test instance. [Current Phase 13 evidence](phase-13-final-report.md)

| Requirement | Existing implementation | Status | Required action |
| --- | --- | --- | --- |
| Individual registration | Public wizard, 15-minute holds, tracking credentials, signed payment routes | Present | Preserve guest behavior and add customer account access |
| Company registration | Company Portal books active roster members and existing public flow accepts sponsorship requests | Partial | Bind new portal bookings to company approval, cap quantity and guard checkout |
| Company accounts | Verified tenant, coordinator membership, roster, MFA, profile and role assignment | Partial | Add approver and billing permissions alongside existing roles |
| Company approval | Staff review in `BookingService`; optional company hold cutover | Partial | Separate the company decision from staff oversight and expire new holds |
| Maximum 20 participants | Roster limit defaults to 50, public wizard defaults to 10 | Partial | Enforce the corporate cap in form validation and the booking transaction |
| Stripe company payment | Test checkout exists under its own feature flag; legacy settlements are supported | Partial | Require company approval and issued invoice on the new path |
| Company invoices | No invoice model or table; finance records payments and receipts | Missing | Add one invoice per approved booking and authorize PDF downloads |
| Payment receipts | Receipt generation and verified settlement idempotency exist | Present | Expose a tenant-scoped receipt download to company billing users |
| Customer dashboards | Company dashboard and histories; individuals use separate tracking and certificate pages | Partial | Add appropriate account and booking views |
| Participant replacement | Existing feature-gated roster substitution with history | Partial | Keep the approved cutoff decision and expose only authorized operations |
| Cancellation and rescheduling | Session exceptions and reviewed cancellation through staff tools | Partial | Preserve current process and record any missing customer-request flow |
| Waitlist management | Session capacity exists without a waitlist entity or offers | Missing | Add an all-or-nothing flow once offer handling is defined |
| Notifications | Existing outbox for booking, payment, session changes, certificates and evaluations | Partial | Reuse outbox for company approval and invoice events |
| Attendance and certificates | Separate attendance and completion, private downloads and public verification | Present | Preserve these boundaries |

The Phase 13 hardening already exists in this checkout. Stripe incident status, local proxy verification, and recovery history remain in the Phase 13 reports. Corporate invoicing here means a booking invoice using existing MYR fees. Tax registration, statutory e-invoicing, and refund rules require company policy.
