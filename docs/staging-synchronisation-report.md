# Staging synchronisation and preservation

30 November 2026, Malaysia time. MySQL 8.4.13 serves both local schemas. Development and staging each have **52 tables and 21 applied migrations**. The migration lists agree and no additional staging migration was needed during this pass. Health checks returned HTTP 200 for development on port 8000, staging on 8080, and HTTPS rehearsal on 8443.

## Recovered migration evidence

Antigravity's pre-migration backup includes both protected databases in the private backup directory. Both SHA-256 entries were verified again. Its staging copy rehearsal restored 46 tables and 14 migrations, applied all seven migrations, and compared row counts and totals. It rehearsed down/up only on the disposable copy. The staging migration log records each of these seven migrations:

- `2026_11_23_120000_extend_companies_for_verification_and_duplicate_control`
- `2026_11_23_180000_create_company_portal_tables`
- `2026_11_23_180100_extend_certificates_for_manual_upload_and_source`
- `2026_11_23_230802_create_registration_access_credentials_table`
- `2026_11_30_002216_add_company_booking_approval_and_invoices`
- `2026_11_30_003356_create_training_waitlist_entries_table`
- `2026_11_30_004214_add_withdrawal_to_registration_participants`

The up migrations add six tables, extend existing tables and backfill company verification and normalized names. Historical approval flags retain their compatibility default. Down migrations remove schema and are appropriate for disposable rehearsal only. To recover, verify the backup checksums, restore the staging SQL into a separate schema on an isolated MySQL instance, verify the expected migration IDs and compare protected row projections and file artifacts before approving any service cutover. Hold the current database and later financial records for reconciliation before a recovery promotion.

## Current preservation and environment controls

This pass restored the pre-migration staging backup into an empty disposable schema and compared all original staging tables over their common columns. Historical application and business rows matched. Only cache and sessions had original rows with changed values or absent, as expected for transient state. The additional registrations, participants, invoices and related staging rows align with the prior synthetic staging run. The read-only database comparison observed zero table checksum changes during its measurement window. The subsequent staging smoke test signed in with existing synthetic users, which can update session, login and audit metadata. All new booking, payment, refund, certificate and attendance test writes used disposable data.

The current staging database has no failed jobs and its scheduled commands are listed for media inspection, hold expiry, outbox retry and reconciliation. Prior evidence records a one-shot queue worker. A continuously supervised worker and scheduler remain to be witnessed.

Staging APP_KEY and local DB credential rotation remain pending an authorized maintenance window. The current staging aggregate inventory found zero populated values in encrypted online join details, coordinator MFA secrets and recovery codes, and encrypted outbox sign-in links. Redo the inventory at rotation time. Backup and rehearse any needed re-encryption on a disposable copy. Invalidate old encrypted sessions and remember state and reissue affected signed links, including Stripe return and certificate download links. Do not retain the exposed key in the active previous-key list. Rotate database users in coordination with the applications, workers and backup client, verify access using each account's expected grants, and preserve the MySQL data directory.

The test certificate is self-signed and has no Subject Alternative Name. Recorded browser rehearsal used explicit local certificate trust bypass. The production trust chain and public hosting remain separate acceptance work. [Staging browser results](final-staging-e2e-verification.md)
