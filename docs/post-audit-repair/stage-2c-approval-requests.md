# Stage 2C Explicit Approval Requests (Gates A–G)

**Date:** 2026-11-13  
**Policy:** These seven approval gates are completely independent. Approving one does **not** authorize any other gate. No external credential connection, host service installation, historical DB modification, schema migration, content overwrite, or deployment will occur until explicitly authorized.

---

## Approval A — Stripe TEST Connection (`AUD-011`)

- **Scope Requested:** Authorize connecting a designated Stripe TEST merchant account for external checkout & webhook round-trip testing.
- **Connection Procedure:** Supply test-only API keys (`STRIPE_KEY=pk_test_...`, `STRIPE_SECRET=sk_test_...`) inside a dedicated staging/UAT `.env`, authenticate CLI (`stripe login`) inside the UAT environment, start forwarding (`./bin/stripe-test-listen`), and execute one fictional test registration through hosted Stripe Checkout using test card `4242...`.
- **Expected Artifacts & Cleanup:** Verify real `checkout.session.completed`, `checkout.session.expired`, and test-mode failure/refund callbacks against isolated UAT DB; purge or clearly tag test transactions, stop `stripe listen`, and log out (`stripe logout` / revoke test session) afterwards.

## Approval B — External Email Testing (`AUD-012`)

- **Scope Requested:** Authorize an approved email sandbox transport (e.g., Mailpit, Mailtrap Sandbox, or a staging SMTP relay) and a tightly allowlisted list of internal/tester recipient addresses.
- **Safeguards:** Store SMTP/API secrets only in non-committed `.env`; enforce recipient allowlist middleware/guard before testing so no original participant email address can ever be selected; test fictional data only (`14` notification templates + magic link + retry); disconnect/rotate sandbox token upon completion.

## Approval C — Persistent Scheduler Installation (`AUD-013`)

- **Scope Requested:** Authorize installing `trainingweb-scheduler.service` and `.timer` (or production crontab) invoking `./bin/php artisan schedule:run` against the target UAT/production database.
- **Pre-Requisites:** **Must NOT be enabled against `company_training`** until **Approval E** resolves `AUD-010` `9` held rows (or DB is cleanly reinitialized for company UAT/production). Includes failure alerting and immediate `systemctl stop/disable` rollback.

## Approval D — Old Database Acquisition (`AUD-014`)

- **Scope Requested:** Authorize read-only mounting or delivery of the archived old-computer MySQL volume (`@home/hizal/.local/share/containers/storage/volumes/trainingweb-mysql/_data` / `/dev/sda2` or verified archive).
- **Privacy & Integrity Controls:** Keep source read-only; restore only into a disposable schema (`company_training_old_compare`); run read-only row/timestamp/relationship diffs without publishing PII; destroy disposable comparison DB after sign-off.

## Approval E — Historical Reservation Repair (`AUD-010`)

- **Scope Requested:** Authorize either (Option 1) row-by-row reconciliation in `company_training` for the `9` held `seat_reservations` (`sr_id = 1, 2, 4, 7, 8, 14, 17, 19, 21`) per [stage-2c-reservation-review.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/stage-2c-reservation-review.md), **or** (Option 2) formal confirmation that recovered dev fixtures will be discarded prior to fresh company production initialization.
- **Safeguard:** Mandatory SHA-256 `mysqldump` snapshot immediately prior to any DB write.

## Approval F — Assessment & Certificate Versioning Schema Activation (`AUD-005`, `AUD-007`)

- **Scope Requested:** Authorize Stage 2A business rules and schema migrations per [stage-2a-remaining-decisions.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/stage-2a-remaining-decisions.md), [stage-2a-assessment-approval-questions.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/stage-2a-assessment-approval-questions.md), and [stage-2a-migration-plan.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/stage-2a-migration-plan.md).
- **Current State:** **PROTOTYPED IN ISOLATION** (`11/11` Stage 2A tests passing); remains safely inactive in normal application.

## Approval G — Company Content & Production Deployment (`AUD-015`)

- **Scope Requested:** Supply verified organization legal name, SSM registration, SST tax status, contact phone/email, registered office address, PDPA-reviewed Privacy Policy & Terms, real training catalogue/fees/schedules/instructors/venues, UAT sign-off, target hosting/TLS infrastructure approval, and explicit go-live authorization.
