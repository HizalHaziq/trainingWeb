# Original-data preservation and isolation

## What was protected

The normal application at `/home/hizal/trainingWeb`, recovered `company_training` and `company_training_staging` databases, original certificate files, normal environment files, application logs/cache/sessions, installed custom skills, and the earlier F1 application/runtime were outside the redesign write boundary.

Implementation and generated test data are in `.runtime/miros-portal-app` and `.runtime/miros-portal`. Only the latter contains the new preservation collector and its evidence. No normal application bootstrap, recovered-database startup, migration, reset, deletion, F1 merge, or deployment was performed by the preservation tooling.

## Baseline and observed result

The inspected existing `.runtime/f1-s/f1s_fingerprint.php` is pure PHP, with no Laravel bootstrap. Its database operations are SELECT/SHOW/CHECKSUM and read-only transaction setup/rollback. It reads connection credentials privately and does not print secret values. It remains unchanged.

It was invoked through `/usr/bin/php -d extension=pdo_mysql` because the normal `bin/php` launcher writes `.runtime/php.d`. This avoids even that normal runtime mutation.

The protected SQL endpoint refused connections. Starting recovered MySQL could change its physical files and server logs, so it was not started. Current logical table/row comparisons and record-level demo classification are therefore unavailable.

An independent Python collector created a new offline physical and filesystem baseline:

| Scope | Baseline entries | Treatment |
|---|---:|---|
| Recovered MySQL physical datadir | 775 | Hash/size metadata only; stopped server; no database startup. |
| Normal source/storage/assets/custom skills | 2,233 | Hash/size and symlink-target metadata; includes normal application source, all storage, public assets, runner scripts and project skill directories. |
| Normal top-level files | 35 | Includes environment/configuration/lockfile hashes; no environment values emitted. |
| Earlier F1 application/runtime/protection trees | 27,826 | Hash/size and symlink metadata, subject to explicit MySQL volatile-file exclusions below. |

The immediate post-baseline comparison returned exit code 0 and `all_preserved: true`, with empty difference lists for normal files, top-level files, recovered datadir and F1 files. This result is based on offline physical hashes. It does **not** mean a SQL query classified records or verified runtime database contents.

Private baseline files are `.runtime/miros-portal/preservation-baseline.json` and `preservation-extended-baseline.json`. Sanitized initial evidence is `preservation-baseline-summary.json` and `preservation-initial-summary.json`. Do not promote private baseline manifests, environment files or credentials with the visual package.

Final checkpoints must be read from the completed `preservation-*-summary.json` files and summarized in [06-verification.md](06-verification.md); this report's initial result is not a claim that later work has already been checked.

## Repeatable comparison

From the normal project directory, these commands read protected files and write only to the new MIROS runtime:

```bash
python3 .runtime/miros-portal/preservation.py compare --label after-tests
python3 .runtime/miros-portal/preservation.py compare --label final
```

The baseline cannot be overwritten through the script's capture command. Each compare writes a separately labeled sanitized summary. A difference or changed availability must be investigated; the tool never repairs or restores protected state.

## Explicit scope limits

The F1 roots are `.runtime/f1-uat-app`, `.runtime/f1-uat`, and `.runtime/f1-s`. The following are excluded because database files and server lifecycle files can change independently: `.runtime/f1-uat/mysql-data`, `mysql.sock`, `mysql.sock.lock`, `mysql.pid`, `mysql.log`, and `mysql-error.log`. F1 application source, application storage, safeguards and existing evidence remain covered. No F1 server or application was started by this redesign.

The normal Git metadata, normal `vendor` and `node_modules`, and unlisted historical runtime directories are not covered by the extended preservation claim. Dependency changes were outside scope. The recovered physical datadir is fully included at the file level; only hashes/metadata are retained in evidence. The collector checks that no running process command line references that datadir before offline hashing. This is filesystem evidence, not an independent live database audit.

## Preview confinement

The inspected prior Bubblewrap technique was adapted to the new MIROS copy. Inside the jail the application is `/preview/app`; host home/workspace paths are masked; environment variables are cleared; default automated runs use separate namespaces and network isolation. The new MySQL instance uses its own datadir and port 33064. Application/storage/cache/session/log paths, fresh application key, isolated test credentials and inert mail/payment configuration are checked before autoload/Laravel bootstrap.

The runtime provider checks resolved configuration and blocks stray Laravel HTTP/Stripe API requests. Persistent scheduling and certificate reissue remain deferred. Shared-network mode is reserved for the deliberate loopback preview and retains the pre-bootstrap/provider restrictions.

Observed `guard-probes.json` records eight refusals: outside the jail; recovered database name; recovered staging name; incorrect database port; host storage path; SMTP; external payments; and asynchronous queue configuration. Each exited 78 before accepted bootstrap. These are scoped negative checks, not exhaustive sandbox certification.

## Demo-data inventory requiring later approval

No recovered records were deleted, relabeled, overwritten, or hidden by a database update. SQL being offline prevents an honest record-by-record recovered inventory. Earlier source/seed files contain fictional/demo classifications, but those are source evidence rather than proof of the current recovered database's contents.

The new preview uses synthetic owned fixtures only. Their programme, venue, instructor, participant and organization information is illustrative and visibly disclosed as an isolated preview. Existing `is_demo`, noindex, migration safeguards and privacy controls remain intact.

After separate authorization for a safe read-only inventory, the organization should review record identifiers, publication status, `is_demo` flags, linked registration/payment/attendance/certificate counts and historical retention requirements. That review can recommend hiding irrelevant public examples; deletion or record modification still requires separate approval. No current classification or deletion approval is implied here.
