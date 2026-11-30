# Institutional theme — functional regression

2 November 2026. Development/staging business workflows and records were preserved. All form submissions below used `company_training_miros_20261102_testing` with separate storage, safe mail and contained test payments.

## Automated results

| Check | Actual result |
| --- | --- |
| Verified pre-redesign PHPUnit baseline | **392 passed / 1,966 assertions** |
| Final complete PHPUnit suite | **395 passed / 1,981 assertions** |
| Final public-site targeted tests | **10 passed / 57 assertions** |
| Public page matrix | **128 passed** — 16 surfaces × 4 widths × light/dark |
| Interaction checks | **27 passed** |
| Larger text, later form steps and protected admin checks | **36 passed** |
| Native Chromium browser zoom, 200%/400% | **12 passed**, light/dark home, catalogue and registration |
| Early failed banner image | **1 passed** — local fallback rendered without JavaScript errors |
| Laravel Pint | Passed; formatting applied |
| Vite production build | Passed; local assets installed atomically |
| Publishable report/source credential scan | Passed |
| Original-data comparison | No unexpected business-record changes in development or staging |
| Original image/font assets | All **19** original files match rollback-archive hashes |

The user's older baseline of 366 tests / 1,884 assertions predates Phase 13. That phase added 26 tests / 82 assertions. This redesign adds three tests / 15 assertions, explaining the final 395 / 1,981. No existing test was removed or weakened.

The new tests exercise saved company identity/unsafe logo handling, conditional managed-carousel controls and literal MYT confirmation deadlines. A first mixed subset run encountered the existing role-seeding/order issue after unseeded RefreshDatabase cases; the focused subset and complete suite subsequently passed without changing role permissions or unrelated test expectations.

## Browser interaction evidence

Passed: keyboard dropdown activation/Escape focus return; mobile menu/Escape; previous/next/dot controls; actual optional carousel rotation; hover/focus pause; explicit Pause; reduced-motion refusal of automatic playback; System appearance and OS following; manual theme persistence; homepage search; Livewire search empty/reset/category URL state; field validation; privacy acknowledgement; individual review/submission/confirmation; two-participant company details/review/submission/confirmation; checkout initiation remaining safely within the application under missing test credentials.

The page matrix also inspects tracking, certificate portfolio/verification, feedback, privacy/terms, coming-soon, checkout/return and 404. Extra checks exercise participant/company/review steps at Extra large text and ten authenticated admin destinations in both themes. Computed workspace accent values remain the existing teal palette.

The full PHPUnit suite includes gateway/webhook signature, duplicate-event idempotency, payment state, booking-capacity concurrency, authorization, registration, attendance, certificates and reporting regressions. No payment service, webhook route, model, controller or migration was changed for this visual redesign.

## Honest limits and safe operation

A new hosted Stripe transaction was not executed. Existing Phase 13 credential containment leaves checkout unavailable; this redesign preserves that behavior. Mocked gateway tests and safe local initiation are not genuine external test-payment evidence. Live payments remain disabled and no infrastructure was purchased or deployed.

Browser tests ran in Chromium, with no physical-device, Safari/Firefox or formal human acceptance claim. Screenshots and machine results are available in `.runtime/miros-theme/`; new fictional QA submissions do not represent company activity. Development and staging retain their own database/storage isolation. Their existing services were not unnecessarily restarted; only the extra QA server is stopped after verification.
