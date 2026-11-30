# Remaining blockers and Stage 2 scope

12 November 2026 · `/home/hizal/trainingWeb` · Targeted Stage 1 repair. Original audit evidence is preserved. No recovered schema migration, historical business-data repair, external customer email, live payment, provider activation or public deployment was performed.

## Assigned Stage 1 status

Five findings closed with verification: **AUD-001, AUD-002, AUD-003, AUD-004, AUD-006**. **AUD-005 awaits business requirements. AUD-007 is partially fixed:** destructive reissue is blocked, but working versioned reissue needs schema/application approval. Original audit documents remain historical and were not rewritten to erase findings.

## Decisions required now

| Decision | Prepared material | What remains stopped |
|---|---|---|
| Assessment authority, scores, approval, reassessment and amendments | [Assessment specification](assessment-requirements.md) | No arbitrary grading rules, new assessor role, grade writes or grading migration. |
| Certificate version schema, coordinated runtime integration and expiry/reissue policy | [Versioning design/tests/rollback](certificate-versioning.md) | No recovered schema migration, historical certificate backfill or reissue activation. |
| Future profile reuse/merge policy, if requested | [Conservative current approach](registration-privacy.md) | No merging of same-email participants or automatic identity verification. Current privacy fix needs no new policy approval. |

**Admin credential rotation no longer awaits approval:** the owner approved the exact account/procedure and it was completed and verified. No other account rotation was authorized or performed.

## Recommended Stage 2 order

| Finding | Current state / concrete next task | Separate approval |
|---|---|---|
| AUD-005 | Agree requirements, then implement assessor entry/review/history and browser acceptance. | Company policy; schema if needed. |
| AUD-007 | Review the tested version-history proposal, integrate version-aware relationships/actions, then approved staging migration/testing. | Explicit recovered schema and deployment-to-local-environment authorization; no public deployment. |
| AUD-008 | Completed attendance Unlock still cannot override the model’s completed-session lock. Agree explicit audited reopen/override semantics. | Business finalization/correction rule before implementation. |
| AUD-009 | Two public settings still save without being rendered. Implement intended escaped destinations with focused browser checks. | Repair authorization; no redesign required. |
| AUD-010 | Historical held-state inconsistencies unchanged. Review row histories/payments and prepare a targeted reconciliation plan. | Backup plus exact original data-repair approval. Never blindly expire confirmed seats. |
| AUD-011 | Genuine Stripe-hosted TEST checkout still blocked by owner deferral and missing authenticated account/credentials. | Explicit reconnection to the intended test account. Live remains forbidden. |
| AUD-012 | Original log mail does not deliver externally. Configure approved controlled mail transport and verify links/retries. | Provider configuration and controlled recipients; no customer mail without authorization. |
| AUD-013 | Continuous scheduler/worker operation was not installed. Plan supervision, heartbeat, overlap guards and failure alerts. | Host/service setup. Queue only where actually used. |
| AUD-014 | Freshness against old disk remains unknown; no privileged volume copy/merge performed. | Private authorized copy and comparison; any merge separately approved. |
| AUD-015 | Fictional company/contact/legal/course content remains deliberately intact. Obtain verified company information and legal acceptance. | Company/legal content and eventual deployment approval. |
| AUD-016 | Compact targets below older-user 44px goal unchanged. | Limited later UI polish; current design preserved. |
| AUD-017 | PRODUCT.md context/scope drift unchanged. | Update actual scope/documentation without introducing unapproved claims/invoices/upload features. |

Same-person separate-key booking rule (INV-001) and three corporate capabilities claimed in PRODUCT.md (INV-002) remain scope questions, not automatically approved features. This stage did not add HRD Corp claims, pro-forma invoices, sponsorship uploads, navigation or homepage redesign.

## Readiness

**NOT READY for real company use.** The repaired ordinary registration/decision/completion paths are substantially safer and tested. Assessment operations, versioned reissue, other audit defects, external integrations, continuous operations, data freshness and verified launch content still prevent production acceptance. A green 435-test suite and successful local certificate journey are not production/UAT sign-off.
