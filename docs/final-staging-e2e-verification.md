# Final staging end-to-end verification

30 November 2026, Malaysia time. The recovered staging HTTP and HTTPS endpoints responded and the database matched all 21 migrations. Verification used the staged application and the pre-existing synthetic staging cohort. Write-heavy testing used a separate MySQL 8.4.13 instance with private loopback HTTP and HTTPS.

## Evidence and limitations

Antigravity's 25 staging rehearsal records include 22 passing entries, two external Stripe blocks and one retired attendance entry. The script hard-codes previously created booking references and unconditionally logs success for some earlier booking steps. Treat those statements as historical observations. Current independent group tests check the resulting database records and error paths.

The independent audit browser verified individual passwordless sign-in, booking reference and hold, verified Company Portal access, 20 seats, 21 rejected, pre-approval invoice/Checkout restrictions, authorized approval, corporate invoice PDF and isolation. The backend audit settled fixture-gateway transactions, checked MYR and capacity, and exercised participant withdrawal, Finance-only refund approval, evaluations and certificate issuance. Both external Stripe journeys remain blocked on owner setup.

In the actual staging smoke check, the homepage and the individual, company and Filament sign-in pages returned HTTP 200 over HTTPS. The synthetic Super Administrator loaded Training Completions. The synthetic Billing Contact signed in and downloaded the existing 2,162-byte invoice as a valid PDF. The staging session cookie was Secure and HttpOnly. The isolated follow-up verified the authenticated individual receipt PDF, the public brochure, and live attendance submission through Filament with exactly one audit-history row.

The staging homepage had no horizontal overflow at 390, 768 or 1366 CSS pixels. Twelve keyboard Tab presses reached twelve visible, distinct targets. The home axe scan returned 31 passing rules and zero findings. The separate isolated run returned zero axe findings across 15 tested pages. These checks cover sampled accessibility behavior. A full accessibility assessment remains open. Technical evidence and screenshots are in the private runtime directory referenced by the [regression results](final-post-remediation-regression-results.md).

## Last-mile requirements

- Run both genuine Stripe journeys after credential provisioning and confirm signed webhook delivery.
- Include staff attendance, approved completion and authenticated receipt downloads in the formal staging walkthrough using designated training staff and test customers.
- Witness real SMTP and continuous queue and scheduler supervision separately.
- Obtain business approval and record owner decisions for the remaining UAT policy items.
