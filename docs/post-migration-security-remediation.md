# Post-migration security remediation

10 November 2026, Asia/Kuala_Lumpur. The user approved the exact five-package proposal; all five patches are installed. Final Composer audit: **zero advisories, zero abandoned packages**.

Fresh development/staging SQL, configuration, storage, source and lockfile backups were created and their SHA-256 checksums verified under `.runtime/post-migration-stabilization/backups/`. Current audit confirms ten advisories across five Symfony packages.

## Approved and installed update

| Package | Installed | Proposed | Advisories |
| --- | --- | --- | ---: |
| `symfony/html-sanitizer` | 7.4.20 | 7.4.23 | 3 |
| `symfony/http-foundation` | 7.4.21 | 7.4.23 | 4 |
| `symfony/http-kernel` | 7.4.21 | 7.4.23 | 1 |
| `symfony/routing` | 7.4.21 | 7.4.23 | 1 |
| `symfony/yaml` | 7.4.21 | 7.4.23 | 1 |

Composer's dry run resolves exactly these five patch updates, zero installs and zero removals. Laravel 13.39.0, Filament 5.11.0, Livewire 4.4.8, Stripe PHP 22.0.1 and all other locked packages remain unchanged. The existing PHP 8.3 platform constraint and PHP 8.5 runtime are compatible. No `composer.json` constraint change is proposed.

```bash
./bin/composer update symfony/html-sanitizer symfony/http-foundation symfony/http-kernel symfony/routing symfony/yaml --with-dependencies --minimal-changes --patch-only --no-interaction
```

`AGENTS.md` requires: “Do not change the application's dependencies without approval.” The exact proposal was presented and the user selected “Approve these five security patches” before installation. The actual update pinned each package to 7.4.23 using Composer's temporary command-line constraints. The final lockfile comparison confirms exactly five version changes and an unchanged `composer.json`. No advisories were suppressed and no platform requirements were bypassed.

## Authoritative patch evidence

All ten advisory ranges exclude 7.4.23 as the fixed version in the installed major/minor series. Sources and affected ranges were recorded in `.runtime/post-migration-stabilization/security/audit-before.json`.

- HTML Sanitizer: [srcset media allow-list bypass](https://github.com/symfony/symfony/security/advisories/GHSA-q8jq-xrf4-v5j8), [meta refresh parsing](https://github.com/symfony/symfony/security/advisories/GHSA-wm2w-4mgj-vw33), [malformed URL authorities](https://symfony.com/cve-2026-118517).
- HTTP Foundation: [HEAD request method matching](https://symfony.com/cve-2026-118514), [script-name path bypass](https://github.com/symfony/symfony/security/advisories/GHSA-3h27-hjv7-fqjx), [private proxy ranges](https://github.com/symfony/symfony/security/advisories/GHSA-xg2q-4rrq-657q), [client-selected generated URL host](https://github.com/symfony/symfony/security/advisories/GHSA-5mx8-mwrp-5693).
- HTTP Kernel: [inline fragments and forwarded headers](https://github.com/symfony/symfony/security/advisories/GHSA-wg5q-m2ww-f3c9).
- Routing: [compiled host/path matching](https://symfony.com/cve-2026-118516). Clear compiled route caches after patching, as required by the advisory.
- YAML: [parser resource exhaustion](https://github.com/symfony/symfony/security/advisories/GHSA-hwfg-qwvh-2wfx).

## Verification

Passed after installation: strict Composer validation, installed platform requirements, clean Composer audit, framework boot, 84 targeted security tests / 350 assertions, full PHPUnit 395 tests / 1,981 assertions, Vite build, npm audit with zero vulnerabilities, Pint and real Chromium checks. Compiled routes were cleared after installing the routing patch. The existing Composer hooks refreshed Filament assets and views; no Laravel/Filament/Livewire/Stripe SDK upgrade occurred.

Evidence: `security/update.log`, `audit-before.json`, `audit-after.json`, `audit-final.json`, `platform-after.log`, `security-tests.log` and the saved original lockfile under `.runtime/post-migration-stabilization/`.

## Local listener safeguards

Corrected `bin/stripe-test-listen` to explicitly reject unauthenticated CLI profiles even when `whoami` exits successfully. It finds the user-local CLI, removes inherited API-key overrides during the login check, binds listener requests to the application's configured test API key through a private subprocess environment, and holds a project lock to prevent duplicate listeners. Existing compromised-credential checks, secret redaction, test-mode restrictions and staging-only forwarding remain enforced.

Seven offline listener guard tests pass, including the two new missing-authentication and duplicate-listener cases. The successful fake-CLI case also proves that the configured application key overrides a different inherited key. These tests use synthetic credentials and do not constitute genuine Stripe forwarding evidence.
