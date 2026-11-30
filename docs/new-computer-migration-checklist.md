# New computer migration checklist

Verified on 10 November 2026 (Asia/Kuala_Lumpur). See `new-computer-recovery-report.md` for evidence and `new-computer-startup-guide.md` for commands.

## Successfully transferred or recovered

- [x] Original Laravel application at `/home/hizal/trainingWeb`; no replacement project or redesign.
- [x] Source, routes, configuration, migrations, factories, tests, documentation and helper scripts.
- [x] Composer/npm lockfiles; installed their locked packages and built the frontend.
- [x] Existing MIROS inspired public design, Filament dashboard, fonts, icons and images.
- [x] Development, staging and testing environment configuration, with original keys/passwords preserved.
- [x] Development SQL snapshot dated 2 November: 46 tables, 21 registrations, 23 payments, 16 users.
- [x] Separate staging SQL snapshot dated 2 November: 46 tables, 5 registrations, 6 payments, 8 users.
- [x] Original administrator access; no new administrator or password reset.
- [x] Public/private/staging storage and relative public-disk links.
- [x] Six missing original uploads recovered from verified storage archives.
- [x] Every checked media reference resolves; no foreign key or checked payment/registration association errors.
- [x] Dedicated MySQL 8.4.13 installation and safe start/stop/status/backup helper.
- [x] Composer and Stripe CLI installed locally without sudo or global service changes.
- [x] Development/staging website, existing admin accounts and local HTTPS rehearsal browser checks.
- [x] 395 PHPUnit tests / 1,981 assertions, 12 offline Python tests and 249 browser checks passed.
- [x] Queue startup and isolated scheduler execution verified; customer mail captured locally.
- [x] Source snapshots, checksums and post-recovery logical backups retained privately.

## Missing or intentionally deferred

- [ ] Fresh usable Stripe test API secret and matching CLI listener signing secret.
- [ ] Stripe account owner browser reauthentication; hosted test checkout/external webhook verification.
- [ ] Clean Composer security audit: ten advisories remain in five locked Symfony dependencies.
- [ ] Recovery of any database changes newer than the chosen SQL snapshots.
- [ ] Continuous expiry processing after review of the nine historical held reservations.
- [ ] Independent copy of the new recovery backups/storage on a separate safe disk.
- [ ] A trusted local HTTPS certificate, if browser certificate warnings need to be removed. Current self-signed rehearsal works with explicit trust-error allowance.

No referenced upload remains missing relative to the recovered snapshots. The absence of newer database data cannot be inferred from matching the available backups.

## Items requiring manual authorization or account access

- [ ] Approve dependency security updates before changing `composer.lock`; application dependencies were deliberately not upgraded during recovery.
- [ ] Authorize Stripe CLI in the account owner's browser and enter fresh test credentials privately. Existing exposed credentials must remain revoked/contained.
- [ ] If latest physical-volume recovery is desired, administrator access is needed to copy container-owned files safely. Work on a copy with MySQL 8.4.13 before producing a logical export; never attach the original directory to a different database version.
- [ ] Any new local test administrator must use the application's provisioning procedure with explicit approval. None was necessary.
- [ ] Persistent system services would need separate approval. None were installed.

## Items on the previous computer / mounted old disk

- [ ] Original `trainingweb-mysql` Podman volume remains under the mounted old home at `@home/hizal/.local/share/containers/storage/volumes/trainingweb-mysql/_data`, owned by container user 100998. Not imported or modified.
- [ ] Old Stripe authentication files/binaries exist on that disk. They were not copied as active credentials because the prior incident requires fresh authentication/secrets.
- [ ] Keep the previous disk and its original project/environment backups until snapshot recency and the independent backup have been accepted.

Podman is not installed on this computer; the user selected snapshot recovery. The recovered database starts through `bin/recovery-db`. No Podman installation is needed for the working local website, and starting a new empty container would not recover the original volume.

## Backups to retain

- [x] `.runtime/new-computer-recovery/safety`: original development/staging SQL copies, environment copies, checksums, original public links and pre-recovery asset/storage copies.
- [x] `.runtime/new-computer-recovery/backups`: new logical development/staging exports and SHA-256 manifests.
- [x] `.runtime/backups`: transferred older SQL/storage/source/binlog archives.
- [x] `storage/app`, including private certificates, receipts and brochures as well as public uploads.
- [x] `.env`, `.env.staging`, `.env.testing` and the local MySQL private connection file. Do not publish these or database files.
- [ ] Separate-disk/offsite private backup and a later restore rehearsal from that independent copy.

Original database data, test data and runtime evidence remain local. No public deployment, real card use or live Stripe activation occurred.
