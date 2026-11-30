# MIROS Training Portal workflow audit

Audit date: 25 November 2026, Malaysia Time.

MIROS publishes **programmes** and schedules separately bookable **sessions**. A session carries the date range, booking deadline, capacity and any override fee. A booking can cover several people and consumes one seat per participant. Free self-sponsored bookings confirm immediately. Paid self-sponsored bookings await payment. Both public sponsorship declarations and bookings from a company roster await MIROS registration review. Approval confirms free or already cleared applications, or opens payment for a fee-bearing application. A concluded session and an authorized participant-level completion decision then make certificate issuance possible, subject to financial, assessment and programme requirements. [BookingService::book and approve](../../app/Services/BookingService.php#L43) · [CertificateEligibilityService::evaluate](../../app/Services/CertificateEligibilityService.php#L44)

Public visitors and participants use the public site. Individual applicants submit their details without creating a password. A private reference and access code unlock eligible single-person registrations for viewing. Company representatives have three portal roles: primary coordinator, coordinator and certificate viewer. Companies and their representatives require separate approval. MIROS has four staff roles: super administrator, training administrator, registration staff and finance staff. The database also has a participant role with no staff permissions. [Roles and matrix](02-USER-ROLES-AND-PERMISSIONS.md) · [Public workflow](03-PUBLIC-AND-INDIVIDUAL-WORKFLOW.md)

Company representatives can request a portal account, obtain MIROS approval, keep a roster and book active employees across annual cohorts. Employee removal archives the company relationship. Booking and certificate history survives, and the sponsoring company retains its historical certificate rights under the same sponsorship and validity rules. A public sponsorship declaration establishes a booking relationship, while company account approval establishes management authority. [Company workflow](04-COMPANY-REGISTRATION-AND-PORTAL.md)

## Current operation

- The listener on port 8000 serves the checkout under `/home/hizal/trainingWeb`. On the main schema, all four November feature migrations are recorded and both activation gates pass. Fresh Chromium checks of the serving source against the main database showed usable company login, company registration and tracking forms. Both historical activation warnings were absent. The running listener uses database sessions, so the checks used a separate GET-only runtime with a read-only database session. [Runtime evidence](10-ACTIVATION-AND-RUNTIME-STATUS.md)
- The staging schema lacks the November portal, tracking and manual-certificate source metadata. Its company portal and tracking gates remain closed. The main schema had zero coordinator rows and zero employee relationships at inspection. Staff and company authentication, roster operations, tracking and certificate flows can be demonstrated with disposable synthetic data. [Runtime evidence](10-ACTIVATION-AND-RUNTIME-STATUS.md)
- Main selects Stripe TEST with live payments disabled. The current local mail transport is in-memory, so mail-backed customer flows cannot deliver to actual inboxes under the observed configuration. Payment confirmation requires authoritative gateway or permitted simulation state. Attendance has been retired from the active workflow. [Payment](06-BOOKING-PAYMENT-AND-STATE-TRANSITIONS.md) · [Completion](07-TRAINING-COMPLETION-AND-CERTIFICATES.md) · [Notifications](09-NOTIFICATIONS-AND-INTEGRATIONS.md)

## Reading guide

| Document | Use |
| --- | --- |
| [02 Roles and permissions](02-USER-ROLES-AND-PERMISSIONS.md) | Identify roles, scope and authorizers |
| [03 Public and individual](03-PUBLIC-AND-INDIVIDUAL-WORKFLOW.md) | Browse, book, confirm and track |
| [04 Company portal](04-COMPANY-REGISTRATION-AND-PORTAL.md) | Enrol a company, maintain a roster and handle former employees |
| [05 MIROS administration](05-MIROS-ADMIN-WORKFLOWS.md) | Run registration, training, finance and administration |
| [06 States and payments](06-BOOKING-PAYMENT-AND-STATE-TRANSITIONS.md) | Interpret transitions, holds and exceptions |
| [07 Certificates](07-TRAINING-COMPLETION-AND-CERTIFICATES.md) | Approve completion, issue, upload, verify and download |
| [08 Database and security](08-DATABASE-AND-SECURITY-ARCHITECTURE.md) | Review data ownership, constraints and boundaries |
| [09 Notifications](09-NOTIFICATIONS-AND-INTEGRATIONS.md) | Understand mail, scheduled work and integrations |
| [10 Runtime status](10-ACTIVATION-AND-RUNTIME-STATUS.md) | Review current observations and test scope |
| [11 Diagrams](11-END-TO-END-WORKFLOW-DIAGRAMS.md) | Follow all ten flows visually |
| [12 Issues](12-OPEN-ISSUES-AND-RECOMMENDATIONS.md) | Prioritize unresolved operational and security issues |
| [13 Staff quick reference](13-STAFF-QUICK-REFERENCE.md) | Follow daily MIROS procedures |
| [14 Company user guide](14-COMPANY-USER-GUIDE.md) | Follow coordinator procedures |
