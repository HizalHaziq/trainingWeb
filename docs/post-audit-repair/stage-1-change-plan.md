# Stage 1 change plan recorded before application changes

Authorized scope: AUD-001, AUD-002/006, AUD-003, AUD-004; assess AUD-005 and prepare safe AUD-007 mitigation/versioning proposal. No recovered schema/data changes, credential rotation, external mail/payment, or deployment.

Expected existing-file changes:

- tests/browser_accessibility.py — explicit/private test credentials, fail closed.
- bin/audit-report-secrets — detect credential defaults without printing values.
- app/Services/BookingService.php — isolate submitted participant records; lock fresh lifecycle state.
- resources/views/public/registration-confirmation.blade.php — correct full_name.
- app/Services/Payment/PaymentService.php — recheck eligibility inside the same session/registration locks if required by concurrency reproduction.
- app/Services/CertificateEligibilityService.php — independent completion calculation and safe existing-certificate handling.
- app/Filament/Pages/ManageTrainingCompletions.php — prevent automatic writes when viewing historical records.
- app/Filament/Resources/Certificates/CertificateResource.php — safe reissue error feedback if schema gate is needed.
- tests/Feature/CertificateAndEvaluationTest.php — retain and strengthen reissue coverage to reflect explicit versioning approval gate where necessary.

Expected additions: focused PHPUnit privacy, transition, completion and certificate regressions; security-tool Python regressions; requested nine reports and sanitized evidence. Any versioning migration stays outside automatically discovered database/migrations until approved; only disposable test schemas may exercise proposals.

Before changes: fresh private SQL backups of development/staging; copied staging restored with all 46 table digests verified; original file/storage/database fingerprints; baseline full suite 395 passed / 1,981 assertions. Git has no committed HEAD and all project source is untracked; preserve that state and unrelated work. Private source/environment backups are retained under ignored .runtime/post-audit-stage-1/backups.

## Scope amendments discovered during repair

Tracing identity display required `app/Services/Payment/ReceiptService.php` as well as checkout contact resolution; this closes the same booking-profile exposure in new receipts. Livewire stale-dialog reproduction additionally required `app/Filament/Resources/Registrations/RegistrationResource.php` to retain reviewed status. Six focused PHP test files and one Python security-tool test file were added. No existing original migration, dependency, design/CSS or environment file changed. Inactive proposal source/tests are in the private runtime and mirrored as non-sensitive report evidence; they are not application migrations. These amendments stay within the authorized privacy/concurrency/versioning investigation scope.
