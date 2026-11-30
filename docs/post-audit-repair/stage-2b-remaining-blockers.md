# Stage 2B Updated Remaining Blockers & Follow-up Items

This register updates [remaining-blockers.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/remaining-blockers.md) and [stage-2a-remaining-decisions.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/stage-2a-remaining-decisions.md) following completion of Stage 2B.

---

## 1. Stage 2B Issues Now Resolved

- **`AUD-008` (Completed-session attendance unlock):** **RESOLVED.** Bulk unlock is rejected on `SessionStatus::Completed`; UI removes `Unlock session` on completed sessions and exposes an audited per-row `Override` workflow (`>= 5` character reason).
- **`AUD-009` (Public website settings visibility):** **RESOLVED.** `company.registration_instructions` and `company.contact_info` render cleanly with escaping and empty-value omission across registration Step 1, confirmation, homepage `#contact`, and `/registration/status`.
- **`AUD-016` (Mobile touch targets < `44 × 44` px):** **RESOLVED.** `.appearance-trigger`, `.appearance-menu-item`, `.appearance-font-btn`, `.category-discovery a`, `.portal-carousel-dots button`, `.portal-shortcut-column > a`, and `.site-footer a` measure `>= 44 × 44` CSS px on mobile (`390×844`) through desktop (`1440×900`) with zero horizontal overflow.
- **`AUD-017` (`PRODUCT.md` outdated documentation):** **RESOLVED.** [PRODUCT.md](file:///home/hizal/trainingWeb/PRODUCT.md) now matches `DESIGN.md`, verified framework versions, capability boundaries, and regression counts.

---

## 2. Remaining Blockers Awaiting Business Decisions

| Item | Current State | Read-Only Stage 2B Observation & Blocker | Required Next Step |
| :--- | :--- | :--- | :--- |
| **AUD-005** — Assessment Management | Inactive / awaiting requirements | Stage 2A architecture documented in [stage-2a-assessment-design.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/stage-2a-assessment-design.md); not activated in application schema | Business sign-off on pass/fail rules, retake policy, and weighting |
| **AUD-007** — Certificate Versioning | Isolated prototype inactive (`11 / 11` prototype tests passing) | Prototype schema/logic preserved in `docs/post-audit-repair/evidence/stage-2a-proposals/` and `.runtime/stage-2a/`; `0` unapproved migrations applied | Management approval to promote versioning migration to staging/production |
| **AUD-010** — Historical Seat Reservation Holds | Preserved unmodified (`held_count = 9` in `company_training`) | Read-only inspection of `company_training` confirmed `9` held rows: `4` `confirmed` company registrations (IDs `2, 19, 21, 23`) with stale `expires_at`, `2` expired `awaiting_payment` self registrations (IDs `7, 16`) with `paid_payments = 0`, `2` `awaiting_approval` company registrations (IDs `4, 8`), and `1` `pending` row (ID `1`, `REG-LOCAL-FIXTURE-001`, `expires_at = null`) | Business sign-off on release/backfill rules + enabling automated expiry scheduler (`schedule:run`) before cleaning historical rows |
