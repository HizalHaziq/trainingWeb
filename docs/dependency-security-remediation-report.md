# Dependency security remediation

30 November 2026, Malaysia time. Packagist returned eight advisories for the baseline lockfile and zero for the current lockfile. The current npm registry audit returned zero vulnerabilities. Composer validation passed and `composer.json` is unchanged.

| Package and advisory | Baseline version | Affected range in the installed series | Severity | First applicable fix and current version | Application applicability |
|---|---|---|---|---|---|
| Laravel framework, CVE-2026-128083, PKSA-yxbx-3c9s-cjt9 | 13.39.0 | 13.0.0 to below 13.40.0 | Low, 2.3 | 13.40.0 → 13.44.1 | Framework is in the request stack. Repository code does not call the affected concurrency task API with user-controlled stdout. [Advisory](https://github.com/advisories/GHSA-63hm-g96r-2m2q) |
| League CSV, PKSA-kwst-yd6p-pksp, GHSA-m9j4-54gj-jvf8 | 9.28.0 | 9.22 to below 9.28.1, and 9.29.0 to below 9.29.1 | Moderate, 5.3 | 9.28.1 or 9.29.1 → 9.30.0 | Filament pulls this library in for CSV features. No direct use of the affected converter was found in application code. [Advisory](https://github.com/thephpleague/csv/security/advisories/GHSA-m9j4-54gj-jvf8) |
| Symfony HTML Sanitizer, CVE-2026-133756, PKSA-8dv1-1nwm-344v | 7.4.23 | 7.x below 7.4.24 | Unspecified by retrieved feed and vendor notice | 7.4.24 → 7.4.25 | Filament includes the sanitizer for HTML content. [Vendor notice](https://symfony.com/cve-2026-133756) |
| Symfony HTTP Kernel, CVE-2026-133743, PKSA-k1tg-4k6j-w4xf | 7.4.23 | 7.x below 7.4.24 | Unspecified by retrieved feed and vendor notice | 7.4.24 → 7.4.25 | Present in the HTTP stack. The affected inline-fragment pattern was not identified in application code. [Vendor notice](https://symfony.com/cve-2026-133743) |
| Symfony Mailer, CVE-2026-133751, PKSA-vqxj-j8fm-1q3k | 7.4.19 | 7.3.0 to below 7.4.24 | Unspecified by retrieved feed and vendor notice | 7.4.24 → 7.4.24 | SMTP transport applies when enabled. The verified local profiles use array or log delivery. [Vendor notice](https://symfony.com/cve-2026-133751) |
| Symfony Mailer, CVE-2026-133755, PKSA-9r8k-3vgs-8f3v | 7.4.19 | 7.3.0 to below 7.4.24 | Unspecified by retrieved feed and vendor notice | 7.4.24 → 7.4.24 | Relevant to future external SMTP transport using STARTTLS. [Vendor notice](https://symfony.com/cve-2026-133755) |
| Symfony Routing, CVE-2026-133746, PKSA-pbtx-4qgh-mmkh | 7.4.23 | 7.x below 7.4.24 | Unspecified by retrieved feed and vendor notice | 7.4.24 → 7.4.24 | Route generation is used for application links. Affected Symfony configuration was not identified in app routing. [Vendor notice](https://symfony.com/cve-2026-133746) |
| Symfony Routing, CVE-2026-133754, PKSA-2vy6-qchn-f13r | 7.4.23 | 7.x below 7.4.24 | Unspecified by retrieved feed and vendor notice | 7.4.24 → 7.4.24 | Host-placeholder routes were not identified in app routing. [Vendor notice](https://symfony.com/cve-2026-133754) |

Laravel remains within its existing `^13.17` constraint. Laravel accepts Symfony kernel, mailer and routing `^7.4.0 || ^8.0.0`. Filament Support accepts HTML Sanitizer `^7.0|^8.0`, and Filament Actions accepts League CSV `^9.27`. Composer still resolves for the repository's PHP 8.3 platform and passed the audit with the installed PHP 8.5.13 runtime. Filament remains at 5.11.0 and Livewire at 4.4.8.

Antigravity's inherited lockfile updated 35 packages including the six affected packages. This pass retained its compatible versions and made no further dependency changes. The recorded delta is wider than the theoretical six-package minimum. No advisory was suppressed. The fresh baseline audit returned exit 1 with the exact ranges for all series in the private JSON, and the current audit returned exit 0.

See the [regression results](final-post-remediation-regression-results.md) for PHP, Filament, browser, payment and authorization checks.
