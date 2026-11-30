# Lecturer demonstration guide

The presentation server runs the current main application code on a separate loopback port with a fictional training programme, dedicated MySQL schema and user, distinct application key, private storage, array mail, and external payments disabled. The synthetic staff credentials and fixture IDs are in the local owner-only file `.runtime/next-sprint/run/demo-fixtures.json`. Keep that file off the projected screen. [Open the demonstration portal](http://127.0.0.1:8178)

| Step | What to show | Suggested words |
|---|---|---|
| 1. Open Home and select Training programmes. | Search for `QA Road Safety Workshop`, then choose the available session. | “This site helps people find a programme, see when it runs and check the fee and available places.” |
| 2. Open the training details and register. | Use a new fictional name, phone and `@example.test` email. Choose individual registration and submit after reviewing the details. | “The portal validates the form and checks the available places when the booking is recorded.” |
| 3. Open the confirmation and My Registrations. | Save the reference, request secure access using the exact fictional address, and redeem the latest access link privately. | “The reference helps identify a booking. The portal uses a one-time email link to verify access to private registration details.” |
| 4. Sign in as synthetic admin and open Registrations. | Submit a second fictional sponsored booking before the presentation if you want an approval waiting. Review that record and approve it. | “Staff permissions control what each account can do. A sponsored booking can be reviewed before it is confirmed.” |
| 5. Open Attendance & check-in. | Choose the fixture’s attendance session. Use the badge action for `QR Workshop Guest`. Scan the badge from a second screen or demonstrate manual input when hardware is unavailable. Show the result and roster. | “The QR and manual code both use the same check. A code belongs to one session and records attendance only once.” |
| 6. Open Completions. | Select the completed fixture session and find `Certificate Workshop Guest`. Issue the first certificate, download it as staff, and open its public verification page. | “The portal verifies eligibility and completes the PDF write before recording an issued certificate. Private details stay in the authorized PDF download.” |
| 7. Open Payments and Reports. | Show the synthetic TEST receipt and the pending-payments report. Keep any Stripe connection outside the demonstration. | “This is test payment data. Finance can check receipts, and the report keeps test amounts separate from business amounts.” |
| 8. Explain the architecture. | Point to the public frontend, staff interface, application services and database. | “Laravel applies business rules, Livewire handles forms, and Filament gives staff a role-based workspace. MySQL stores bookings and attendance. Files like certificates and receipts use private storage.” |

Use a separate browser context for the public participant steps and staff sign-in. For the local array-mail demonstration, request the link in the browser, then retrieve it from a private terminal with the exact fictional address. Open the displayed link once in the participant window.

```bash
cd /home/hizal/trainingWeb
.runtime/next-sprint/demo-shell bin/php /portal/run/demo-fixture.php lookup fictional-participant@example.test
```

The completed and live session IDs are in the owner-only fixture file. A consumed badge can be shown as a replay rejection. Use a fresh fictional fixture to demonstrate a first scan again. F1 independent review and certificate reissue remain rehearsal features pending authorization. If either is discussed, use the labeled rehearsal evidence and explain its current status. [Assessment and versioning rehearsal](SCHEMA-PROMOTION.md)
