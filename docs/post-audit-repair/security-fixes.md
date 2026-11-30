# AUD-001 — security repair

12 November 2026 · `/home/hizal/trainingWeb` · Targeted Stage 1 repair. Original audit evidence is preserved. No recovered schema migration, historical business-data repair, external customer email, live payment, provider activation or public deployment was performed.

**Status: FIXED AND VERIFIED**, including the separately approved credential rotation.

## Original defect and reproduction

`tests/browser_accessibility.py` defaulted to a real development administrator email/password when environment values were absent. The literal matched the private recovery credential. No value or hash is included here. The pre-fix scanner missed os.environ.get defaults; synthetic reproduction of that pattern failed the new scanner regression before the repair. The current scanner and credential tests pass.

Local Git has no committed HEAD, and all application source was untracked before this stage. Consequently there is no local commit history to clear or inspect for prior remote exposure. A silent exact-value scan found the literal in the original browser test, not in existing publishable reports. One inspection command emitted the credential-bearing line during this session; the credential has since been rotated and is invalid. No secret is copied into the report pack. Private historical backups remain private and contain the old state.

## Files and correction

- [browser_accessibility.py](../../tests/browser_accessibility.py): removed privileged email/password defaults. Authentication requires both explicit ADMIN_EMAIL/ADMIN_PASSWORD, or BROWSER_CREDENTIALS_FILE containing explicit roles → email/password objects. A private fixture file can also explicitly provide roles. Files must be owner-controlled regular files with no group/other permissions; symlinks are rejected. Missing role/email/password fails clearly rather than falling back to an account or silently skipping authentication.
- [audit-report-secrets](../../bin/audit-report-secrets): parses Python environment defaults, including multiline os.environ.get and os.getenv, and checks PHP env/getenv secret defaults. It prints only file/line locations. Credential defaults cannot bypass detection by adding a synthetic-marker comment. Broker/table-name settings are distinguished from secret values. Existing heuristic value patterns remain; this is not a proof that every conceivable secret format is detectable.
- [test_security_tools.py](../../tests/test_security_tools.py): nine tests for original/multiline/getenv/PHP patterns, safe non-secret names, absent credentials, required explicit email, and owner-only credential files. All pass.

The existing nine accessibility browser tests ran successfully with private staging-copy role credentials. The source file contains no current privileged password fallback.

## Approved exact account and rotation procedure

The owner explicitly approved rotation of **admin@example.test**, development database **company_training** only, using this procedure:

1. Verify the active account, existing super-administrator role and private current credential; abort on mismatch.
2. Generate a strong random replacement; use Laravel’s configured hasher; update only its password hash and clear its remember token. Invalidate only its development database sessions.
3. Atomically replace the password entry in `/home/hizal/trainingWeb/.runtime/local-admin.txt`, owner-only mode 0600. Keep the previous credential privately in the pre-change backup directory. Never expose either value in chat, commands, reports or screenshots.
4. Verify the hash privately, reject the old credential, perform a normal browser login, check existing administrator access, and log out the verification session. Verify other accounts/roles remain unchanged.
5. On failure, restore only the prior credential/hash from the private backup and report failure; no business-data restore. This rollback was not needed.

**Actual result:** new hash verified; old password rejected; four existing sessions invalidated; normal original-development browser login PASS; trainings, payments and website-settings access PASS; logout PASS. Roles and permissions unchanged; all other **15 development accounts unchanged**. Staging credentials were not rotated. No accounts were deleted or reset, and APP_KEY was not changed.

## Evidence and limits

[Credential review](evidence/credential-review.json) · [rotation checks](evidence/rotation.json) · [nine tool tests](evidence/security-after.txt) · [current scan](evidence/secret-scan.txt) · [accessibility browser suite](evidence/browser-accessibility.txt)

No further approval is needed for this completed rotation. Future rotations, account changes or historical remote-repository cleanup require their own explicit scope. Current dependency audits are clean; application security still depends on the remaining workflow and production requirements.
