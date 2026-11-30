# Post-remediation regression results

30 November 2026, Malaysia time. PHP 8.5.13, Laravel 13.44.1, Filament 5.11.0, Livewire 4.4.8, MySQL 8.4.13, Vite 8.3.5 and Chromium were used. PHPUnit and workflow writes targeted a socket-only disposable MySQL instance. The database guard and `phpunit.xml` limit PHPUnit to `company_training_testing`; browser and financial fixture writes used `company_training_audit_testing`. Protected development and staging used the existing project MySQL server.

| Check and command | Exit | Observed result |
|---|---:|---|
| `./bin/php vendor/bin/phpunit --do-not-cache-result` with disposable socket, test profile, array mail and synchronous queue | 0 | **618 passed, 4,262 assertions, zero failures and zero skips**, 41.556 seconds. Up 9 tests and 52 assertions from 609 / 4,210. Includes payment, tenant authorization, Filament, Livewire and administrative concurrency. |
| `python -m unittest discover -s tests -p 'test_*.py' -v` | 0 | 25 passed, 0.818 seconds. |
| `./bin/php vendor/bin/pint --dirty --format agent` and `./bin/php vendor/bin/pint --test --format agent` | 0 | Both passed. Newly created PHP files were formatted explicitly as well. |
| `./bin/composer validate --no-check-publish --no-interaction --no-plugins` | 0 | Valid manifest and lockfile. |
| `./bin/composer audit --locked --format=json --no-interaction --no-plugins` | 0 | Current lockfile has zero advisories and no abandoned packages. Same command against baseline produced eight advisories and exit 1. |
| `npm audit --json --ignore-scripts` with writable private cache | 0 | Zero vulnerabilities. |
| `npm --ignore-scripts run build` | 0 | Production bundle built in 1.51 seconds. Two public font paths resolve at runtime, and browser logs show the regular font served HTTP 200. |
| Private `run-isolated-audit.sh` using reviewed Playwright and PHP harnesses | 0 | Browser produced 67 classified checks. Backend produced 44. Reconciliation produced zero discrepancies. The wrapper exit covers execution, with scenario failures recorded in its JSON. |
| `python .runtime/final-verification-zHLdrk/retest_pdfs_and_attendance.py` with temporary PHP server and explicit private storage environment | 0 | Brochure and authenticated individual receipt returned valid PDFs with HTTP 200. Training Administrator submitted manual attendance and exactly one matching history row was recorded. |
| `python .runtime/final-verification-zHLdrk/staging_smoke.py` over staging HTTP and local HTTPS | 0 | Filament and Billing Contact sign-in, secure HttpOnly staging cookie, staff completions and current invoice PDF passed. Homepage fit all three widths tested, with 12 visible keyboard focus targets and no automated axe finding. |
| `python .runtime/final-verification-zHLdrk/verify_protected.py` | 0 | Two backup hashes verified, pre-migration staging restored in isolation and all original business rows matched up to new columns. No protected table checksum changed during read-only comparison. |
| `./bin/php artisan schedule:list --env=staging --no-interaction` and `./bin/php artisan queue:failed --env=staging --no-interaction` | 0 | Four scheduled commands and zero failed staging queue jobs. |

The initial PHPUnit run exposed stale Company Portal schema state and incomplete coordinator session setup in the inherited payment page regression. The test now clears the existing schema caches and signs in through the normal controller. It still checks the original invoice unit rate and the active/withdrawn breakdown. A concurrent admin test exceeded its worker barrier in one earlier run while browser automation was active, then passed in the final full run. The new attendance tests cover authorization, audited updates, no duplicate history, participant and session constraints, locks and separate completion approval.

## Browser and financial evidence

The initial isolated browser run recorded 61 passed, two partial, one blocked, one historical-route attendance gap and two file-download 404s. The browser server did not receive the private fixture storage root in the expected PHP superglobal. The focused rerun enabled that environment and both PDF downloads passed. The same rerun verified attendance on the approved staff roster, which replaces the older probe of the retired URL.

The independent backend run recorded 43 passed and substitution partial. Two concurrent check scenarios passed with six individual requests competing for two seats, and four two-person corporate requests competing for three seats. There were exactly two individual wins and one corporate win, with one seat left in the corporate case. Reconciliation found 12 registrations, two invoices, 12 payment rows, four receipts, one approved refund, two certificates, seven sessions and 56 outbox rows. There were zero orphans, duplicates, capacity discrepancies or unexpected active certificates for withdrawn participants.

The successful local corporate settlement used a five-participant booking at 250,000 sen. It produced a matched MYR test payment, marked the invoice paid, confirmed the booking and generated one private receipt PDF. Replays did not create additional financial records. Approved withdrawal released one seat and Finance independently authorized a 50,000-sen refund. The original invoice and settlement amounts were preserved. Invalid signatures, mismatched amounts or currencies, late payments and payment failure notifications were exercised with controlled fixtures.

No genuine Stripe Checkout or external SMTP result is available. Screenshots, command output and evidence JSON are in the private `.runtime/final-verification-zHLdrk/` directory. [Payment restoration](stripe-test-mode-restoration-report.md)
