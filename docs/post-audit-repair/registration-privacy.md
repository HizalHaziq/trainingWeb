# AUD-002 / AUD-006 — booking profile privacy and names

12 November 2026 · `/home/hizal/trainingWeb` · Targeted Stage 1 repair. Original audit evidence is preserved. No recovered schema migration, historical business-data repair, external customer email, live payment, provider activation or public deployment was performed.

**Status: FIXED AND VERIFIED** for both findings.

## Defect, reproduction and root cause

Anonymous booking selected a Participant by email with firstOrCreate. When an email already existed, newly supplied profile fields were ignored and the old protected job title was shown in the newly authorized confirmation. The view also read name although Participant stores full_name. Pre-fix isolated Livewire confirmations contained the protected fictional department marker and omitted the submitted name; the preserved audit browser reproduction shows the same failure.

The source also assigned Participant role to an existing primary account by email. The new staff-email regression found that unwanted role mutation. New-account email ownership was being marked verified without verification. Receipt/gateway contact names preferred a stored account name over the submitted booking name, extending the privacy concern into new booking documents.

## Conservative correction and files

[BookingService](../../app/Services/BookingService.php) now creates a **new booking-specific participant row** using only the submitted fields. Its user_id is not inherited from another profile. This uses the existing schema, which already allows repeated email addresses and provides duplicate-review tooling. It does not merge, overwrite or delete older profiles, certificate identities or registration relationships. Same-key retries return the same registration without creating another participant.

Existing primary User records remain unchanged; only genuinely new accounts receive the existing Participant role, and newly created accounts are not falsely marked email-verified. The existing primary-account routing reference is retained for compatibility; it is not a login, ownership-verification result or permission to reuse a protected Participant profile. No verification email was silently sent and no new identity-verification policy was invented.

[Confirmation view](../../resources/views/public/registration-confirmation.blade.php) renders full_name with normal Blade escaping. [ReceiptService](../../app/Services/Payment/ReceiptService.php) and [PaymentService](../../app/Services/Payment/PaymentService.php) prefer the current booking’s submitted name/contact phone rather than a previous account’s private name/phone. Existing generated receipt files were not regenerated.

Historical authorized views and signed/email/session protections remain. Future deliberate participant-profile reuse or merging needs an approved identity-verification policy; this stage’s approach avoids that policy decision by isolating submissions.

## Added regressions and actual results

Six [privacy feature cases](../../tests/Feature/PostAuditRegistrationPrivacyTest.php) pass, covering:

- New email registration and correct submitted confirmation name/job.
- Existing email submitted anonymously with different name and job; old profile data absent.
- Company-sponsored group submission, correct seat count and isolated participant details.
- Protected prior participant attributes unchanged, with authorized registration-staff access still working.
- Existing staff account attributes and roles unchanged; unauthorized confirmation access still redirects.
- Idempotent retry leaves the original submission unchanged; new receipt contains the submitted name and excludes the protected account name.

The browser repeated anonymous submission at 390px and verified both submitted fields, absence of the old marker/name, and an unchanged original copied profile. [Mobile screenshot](evidence/screenshots/privacy-fixed-mobile.png). The 27 existing public interaction checks also pass, including individual and company/group submission.

[Targeted journey results](evidence/stage1-journeys.json) · [full final suite](evidence/phpunit-final.txt) · [before-fix summary](evidence/reproduction-summary.json)

## Remaining limits / approval

No identity-policy or schema approval was needed for this conservative separation, and no original participant data changed. Repeated email rows are intentional booking submissions, not automatically merged identities. Whether to prevent separate bookings for the same person/session is the unresolved policy INV-001; no new uniqueness rule was introduced. Legacy records remain as recovered; retroactive snapshots or historical corrections require separate approval.
