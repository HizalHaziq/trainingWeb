# Remaining approvals and visual-only promotion plan

## Decisions requiring organizational review

| Decision | Reason | Current preview treatment |
|---|---|---|
| MIROS public name and authorized logo | The requested name is provisional; no evidence of organizational logo authorization was supplied. | Text branding only; explicit branding approval notice. |
| Programme titles, objectives, fees, instructors, venues and dates | Synthetic fixtures are not official offerings. | Fictional data confined to preview; no accreditation claims. |
| Contact details and help ownership | Users need an accountable real training team before public operation. | Existing configured values only; no fabricated MIROS address or phone. |
| Privacy, retention, terms and cancellation wording | Live legal/operational policies must be organization-approved. | Accurate isolated-preview notices on existing privacy/terms routes. |
| Demo-record disposition | Current recovered record classifications were not queried while its server remained offline. | No deletes, relabeling, overwrites or recovered-database writes. |
| Promotion environment and timing | The user prohibited automatic merge/deployment. | Separate reviewable code package only. |

Payments, external email, persistent processing, certificate reissue, and F1 promotion are separate deferred work. Visual approval does not authorize enabling them.

## Promotion scope

The authoritative allowlist is [07-change-manifest.md](07-change-manifest.md). Review each diff against the current normal source, because the normal repository contains existing user work and an untracked application baseline. Do not infer a clean tracked branch or reset it.

Candidate visual files are CSS/theme tokens, Blade presentation components/pages/email/error templates, authorized local brand assets, and narrowly scoped Filament presentation metadata/configuration. Tests that assert product copy may accompany the reviewed presentation diff. Any PHP file containing both presentation declarations and operational actions requires line-by-line review of the exact diff; never copy the whole class merely because its navigation label changed.

No application controller, service, model, policy, enum, database migration, factory or seeder change is implicitly approved by this plan. If the final manifest includes any such file, document the exact presentation-only reason and obtain scope review rather than silently widening the promotion package. Existing identifiers, historical document contents, booking semantics, authorization, score validation, two-person approval and certificate integrity are preserved.

## Preview-only files to exclude

Never promote these categories:

- `.env*`, application keys, root/application database credentials or `preview-credentials.json`.
- New MySQL datadir, initialization SQL, test users, synthetic fixture scripts, storage, sessions, logs, cache, screenshots containing private tokens or raw test auth states.
- Bubblewrap launchers, preview server/database wrappers and preview-only entrypoint changes in `artisan`, `public/index.php`, `bootstrap/app.php`, `bootstrap/providers.php` or PHPUnit bootstrap/XML.
- `UiThemeIsolationServiceProvider`, pre-bootstrap guards and isolated runtime ports/markers.
- `.runtime/f1-uat-app`, `.runtime/f1-uat`, `.runtime/f1-s` and every F1-only business/policy/migration file.
- The old theme copy's source merely because it already has a gold appearance.

Keep the safe preview intact for review; exclusion from promotion does not mean deleting its safeguards.

## Concrete promotion sequence for later authorization

1. Finish current isolated verification and preserve final test, screenshot, build, syntax and hash evidence. Keep failures and unexecuted checks visible.
2. Generate an exact allowlisted patch against a read-only copy of the normal application. Confirm no secrets, synthetic records, database changes, deferred-feature activation or isolation entrypoints enter it. Review both the patch and changed-file manifest.
3. Obtain organizational content/branding sign-off and explicit authorization for the target staging/source promotion. No automatic merge or deployment occurs during this redesign.
4. Apply only the reviewed patch to an approved isolated staging copy. Rebuild assets with the installed locked dependencies; do not change dependencies or run package setup/migration examples.
5. Use a demonstrably separate staging database, key, storage/cache/sessions/logs and synthetic owned fixtures. Re-run the relevant public, participant and role-restricted Filament journeys, PHPUnit checks, accessibility/responsive matrix and preservation comparisons for that target.
6. Present the concrete staging result for a separate operational release decision. Appearance and passing UI checks do not establish production readiness.

## Rollback

Before a later approved promotion, retain the exact previous contents of every allowlisted source file and the previous asset build/manifest. If visual regressions occur, restore that reviewed file set or revert its dedicated change in the approved target, then rebuild the corresponding assets. No database migration or backfill is part of this UI package, so no data rollback should be needed. Do not reset user changes or restore recovered data as a visual rollback.

The isolated preview remains the review artifact. Normal application source, protected data and F1 implementation are not a deployment target for this task.
