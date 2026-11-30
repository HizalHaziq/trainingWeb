# Database Visualization Report — Company Training Registration & Management System

**Generated:** 2026-11-16  
**Scope:** Strictly read-only schema inspection, interactive offline HTML Entity Relationship Diagram (ERD) generation, simplified conceptual architecture diagramming, and high-resolution Playwright PNG capture for the industrial training presentation (Slide 9 and technical appendix slides).

---

## 1. Actual Database and Instance Inspected

- **Database Engine:** MySQL `8.4.13`
- **Server Hostname & Port:** `hizal-9006` listening on `127.0.0.1:33060`
- **Socket:** `/home/hizal/trainingWeb/.runtime/new-computer-recovery/mysql.sock`
- **Data Directory:** `/home/hizal/trainingWeb/.runtime/new-computer-recovery/mysql-data/`
- **Primary Schema Inspected:** `company_training`
- **Protected Staging Schema Checked for Parity:** `company_training_staging`
  - **Staging Parity Result:** Exact structural parity confirmed (`46` tables in `company_training`, `46` tables in `company_training_staging`, `0` missing tables, `0` extra tables, and `58` foreign-key constraints matching in both schemas).

---

## 2. Actual Table Count

- **Verified Table Count:** **`46` base tables** (`499` columns in total across `company_training`).
- **Recovered Schema Alignment:** The inspected schema reflects the recovered production/development snapshot cleanly and does **not** contain isolated F1-UAT-only tables (`training_assessments` is absent, and `training_completion_records` contains only the recovered fields `assessment_score`, `assessment_passed`, and `clearance_type` without `assessment_status`).

### Domain Distribution of All 46 Tables

| Domain Group | Count | Tables |
| --- | ---: | --- |
| **A. Training Management** | 7 | `training_categories`, `trainings`, `training_images`, `banners`, `venues`, `instructors`, `training_sessions` |
| **B. Registration & Booking** | 7 | `companies`, `participants`, `registrations`, `registration_participants`, `registration_status_histories`, `registration_verification_tokens`, `seat_reservations` |
| **C. Attendance & Completion** | 4 | `attendance_records`, `attendance_histories`, `participant_checkin_tokens`, `training_completion_records` |
| **D. Certificates & Evaluation** | 3 | `certificates`, `certificate_sequences`, `training_evaluations` |
| **E. Payments & Billing** | 6 | `payments`, `payment_attempts`, `payment_transactions`, `payment_webhook_events`, `receipts`, `refunds` |
| **F. Users, RBAC & Governance** | 7 | `users`, `roles`, `permissions`, `role_has_permissions`, `model_has_roles`, `model_has_permissions`, `audit_logs` |
| **G. Operations & Laravel Infra** | 12 | `site_settings`, `notification_outbox`, `notifications`, `media_cleanup_candidates`, `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations` |
| **Total** | **46** | **All 46 tables verified in `information_schema.TABLES`** |

---

## 3. Foreign-Key Relationship Count

- **Database-Enforced Foreign Keys:** **`58` verified FK constraints** in `company_training` (identical `58` FKs verified in `company_training_staging`).
  - **Cardinality Breakdown (via `PRIMARY KEY` / `UNIQUE` index inspection):**
    - **`52`** one-to-many (`1:N`) foreign-key relationships.
    - **`6`** one-to-one (`1:1`) unique-constrained foreign-key relationships:
      - `attendance_records.registration_participant_id -> registration_participants.id` (`ON DELETE RESTRICT`)
      - `certificates.registration_participant_id -> registration_participants.id` (`ON DELETE RESTRICT`)
      - `participants.user_id -> users.id` (`ON DELETE SET NULL`)
      - `receipts.payment_id -> payments.id` (`ON DELETE RESTRICT`)
      - `training_completion_records.registration_participant_id -> registration_participants.id` (`ON DELETE CASCADE`)
      - `training_evaluations.registration_participant_id -> registration_participants.id` (`ON DELETE CASCADE`)
  - **Referential Action Breakdown (`ON DELETE`):**
    - **`21`** `SET NULL`
    - **`19`** `RESTRICT`
    - **`18`** `CASCADE`
- **Unconstrained `*_id` / `*_by` / `*_type` Column Candidates:** **`26` columns** detected without MySQL foreign keys (distinguished cleanly from enforced FKs in Section 9 and rendered with dashed `#FB9709` lines where they represent logical or polymorphic relationships).

---

## 4. List of Diagrams Generated

All diagrams are standalone offline HTML/CSS/SVG/JS files under `docs/presentation/database-erd/` using the requested theme palette (`#FDB61A` Gold, `#FB9709` Orange, `#111111` Black, `#1C1C1C` Charcoal, `#FFFFFF` White, `#F7F9FA` Off-White, `#E5E7EB` Borders) with zero external JS/CSS CDNs:

| HTML File | Purpose | Core Tables | Context Stubs | Verified FKs Drawn | Logical / Morph Edges Drawn |
| --- | --- | ---: | ---: | ---: | ---: |
| `docs/presentation/database-erd/database-architecture-overview.html` | Simplified Conceptual Architecture View (9 conceptual groups + 12 infra summary bar) | 9 groups (46 ref) | — | Conceptual flow | Conceptual & Morph distinguished |
| `docs/presentation/database-erd/database-erd-full.html` | Complete interactive ERD across all 7 strict domain zones (pan/zoom, search, module filter, Keys-Only toggle, Table Inspector) | 46 | 0 | 58 | 10 |
| `docs/presentation/database-erd/erd-training.html` | Module A: Training Management & Scheduling | 7 | 1 (`users`) | 8 | 0 |
| `docs/presentation/database-erd/erd-registration.html` | Module B: Registration, Participants & Seat Holds | 7 | 2 (`users`, `training_sessions`) | 12 | 1 |
| `docs/presentation/database-erd/erd-attendance.html` | Module C: Attendance, Check-In Tokens & Completion Gate | 4 | 3 (`training_sessions`, `registration_participants`, `users`) | 13 | 0 |
| `docs/presentation/database-erd/erd-certificates.html` | Module D: Certificates, Reissuance Self-FK & Evaluations | 3 | 6 (`trainings`, `training_sessions`, `participants`, `registration_participants`, `training_completion_records`, `users`) | 11 | 1 |
| `docs/presentation/database-erd/erd-payments-admin.html` | Module E: Combined Payments, Receipts, Refunds, RBAC & Governance | 13 | 1 (`registrations`) | 16 | 5 |
| `docs/presentation/database-erd/erd-payments.html` | Module E1: Focused Payments, Webhooks, Receipts & Refunds deep dive | 6 | 2 (`registrations`, `users`) | 9 | 2 |
| `docs/presentation/database-erd/erd-admin-system.html` | Module E2: Complete RBAC, Notifications, Sessions & Laravel Infrastructure | 19 | 0 | 5 | 5 |

---

## 5. Screenshot Dimensions and Paths

All PNGs were captured via local Playwright headless Chromium (`/home/hizal/.cache/ms-playwright/chromium_headless_shell-1254/chrome-headless-shell-linux64/chrome-headless-shell`) in 16:9 presentation framing with `0` console errors and `0` page errors:

| PNG Path | Dimensions | Aspect Ratio | File Size | Suitability |
| --- | --- | --- | ---: | --- |
| `docs/presentation/database-erd/screenshots/database-architecture-overview.png` | `1920 × 1080` | 16:9 | 239,905 B | **Primary Slide 9** (Canva 16:9 native Full HD) |
| `docs/presentation/database-erd/screenshots/database-erd-full.png` | `3840 × 2160` | 16:9 | 1,276,229 B | **4K Complete Schema Overview** (All 46 tables) |
| `docs/presentation/database-erd/screenshots/erd-training.png` | `1920 × 1080` | 16:9 | 278,008 B | Module A Slide / Technical Appendix |
| `docs/presentation/database-erd/screenshots/erd-registration.png` | `1920 × 1080` | 16:9 | 264,632 B | Module B Slide / Technical Appendix |
| `docs/presentation/database-erd/screenshots/erd-attendance.png` | `1920 × 1080` | 16:9 | 261,443 B | Module C Slide / Technical Appendix |
| `docs/presentation/database-erd/screenshots/erd-certificates.png` | `1920 × 1080` | 16:9 | 293,424 B | Module D Slide / Technical Appendix |
| `docs/presentation/database-erd/screenshots/erd-payments-admin.png` | `2560 × 1440` | 16:9 | 484,096 B | Module E Combined Payments & Governance |
| `docs/presentation/database-erd/screenshots/erd-payments.png` | `1920 × 1080` | 16:9 | 291,291 B | Module E1 Focused Payments Slide |
| `docs/presentation/database-erd/screenshots/erd-admin-system.png` | `2560 × 1440` | 16:9 | 388,669 B | Module E2 Complete RBAC & System Infra |

---

## 6. Which PNG Is Recommended for Slide 9

- **Recommended Primary Image for Slide 9:**
  **`docs/presentation/database-erd/screenshots/database-architecture-overview.png`** (`1920 × 1080`, 16:9)
- **Why:** Displaying all 46 tables and 499 columns on one standard presentation slide forces fine print during a live lecturer talk. `database-architecture-overview.png` cleanly communicates the complete end-to-end business architecture across all 9 conceptual domains (*Training Programmes → Sessions → Participants & Companies → Registrations → Payments → Attendance → Completions → Certificates*, anchored by *Users & Roles* and a bottom *12-table Platform Infrastructure* summary strip) with clear Gold/Orange/Black branding, explicit verified vs conceptual arrow notation, and zero clutter.
- **Recommended Supporting Evidence (Q&A / Appendix / Technical Deep-Dive Slides):**
  - Keep `database-erd-full.png` (`3840 × 2160`) or open `database-erd-full.html` offline in Chrome/Edge if asked to verify all 46 tables interactively.
  - Use `erd-training.png`, `erd-registration.png`, `erd-attendance.png`, `erd-certificates.png`, `erd-payments.png` / `erd-payments-admin.png`, and `erd-admin-system.png` for module-by-module walkthroughs.

---

## 7. Read-Only Inspection Method

1. **Account & Grant Verification:** Inspected `mysql.user` and `SHOW GRANTS` via direct PHP PDO using `/home/hizal/trainingWeb/bin/php` over the recovery MySQL socket (`127.0.0.1:33060`). Confirmed that no pre-existing dedicated read-only MySQL user existed for `company_training` (`training_app` holds `ALL PRIVILEGES` on `company_training.*` and `company_training_staging.*`). No users were created and no grants were altered.
2. **Transaction-Enforced Read-Only Inspection:** Connected inside `SET SESSION TRANSACTION READ ONLY` + `START TRANSACTION READ ONLY` and terminated with `ROLLBACK`.
3. **Pure `information_schema` Queries:** Queried exclusively `information_schema.TABLES`, `information_schema.COLUMNS`, `information_schema.STATISTICS`, `information_schema.KEY_COLUMN_USAGE`, and `information_schema.REFERENTIAL_CONSTRAINTS` into a scratch JSON snapshot (`schema_metadata.json`).
4. **Zero Sensitive Exposure & Zero Laravel Side Effects:** Omitted `TABLE_COMMENT`, `COLUMN_COMMENT`, and `COLUMN_DEFAULT`. Queried zero application data rows, zero credentials, zero PII, zero payment values, and zero certificate tokens. Never invoked `php artisan` or Laravel Boost tools.

---

## 8. Confirmation That No Original Data Was Modified

Pre- and post-task integrity checks were executed using `/home/hizal/trainingWeb/bin/php .runtime/f1-s/f1s_fingerprint.php` (pure PHP PDO read-only table checksums + SHA-256 filesystem checks):

- **Baseline Captured Before Work:** `erd-baseline.json` (`company_training_tables: 46`, `company_training_staging_tables: 46`, `historical_holds: {company_training: 9, company_training_staging: 1}`, `cache_row_count: 17`, `cache_checksum: 399073464`, `storage_private_count: 253`, `storage_public_count: 10`, `certificate_pdf_count: 245`, `laravel_log_size: 2496872`, `active_migrations_count: 14`, `tracked_tree_count: 671`).
- **Final Comparison Result:** `all_preserved: true`
  - `company_training_diff_tables`: `[]`
  - `company_training_staging_diff_tables`: `[]`
  - `cache_diffs_count`: `0`
  - `storage_private_diffs`: `0`
  - `storage_public_diffs`: `0`
  - `certificate_pdf_diffs`: `0`
  - `env_diffs`: `0`
  - `tracked_tree_diffs`: `0`
  - `laravel_log_unchanged`: `true`
  - `active_migrations_unchanged`: `true`
- **Workspace Cleanliness:** `git status --short` shows zero modified tracked files; only `docs/presentation/database-erd/` was created.
- **Note on Local Service Restart:** The host agent server restarted briefly at `07:59` MYT (`23:59` UTC), gracefully stopping background `mysqld` on the untouched datadir (`binlog.000006`); `./bin/recovery-db start` resumed the identical recovered datadir prior to final verification.

---

## 9. Missing or Ambiguous Relationships Identified

Actual MySQL metadata revealed important distinctions between enforced foreign keys and logical/polymorphic references:

1. **Polymorphic Morph Pairs (No DB Foreign Keys):**
   - `model_has_roles.(model_type, model_id)` and `model_has_permissions.(model_type, model_id)` link dynamically to `users.id` (Spatie Laravel Permission design).
   - `notifications.(notifiable_type, notifiable_id)` links dynamically to `users.id`.
   - `audit_logs.(subject_type, subject_id)` references audited domain models without DB FKs (while `audit_logs.user_id` enforces `ON DELETE SET NULL` -> `users.id`).
2. **Unconstrained Internal Links (No DB Foreign Keys):**
   - `sessions.user_id` (`bigint unsigned`, nullable) references `users.id` logically without a DB FK (standard Laravel session driver behavior).
   - `password_reset_tokens.email` -> `users.email` and `registration_verification_tokens.email` -> participant/applicant emails use email string matching without DB FKs.
   - `certificate_sequences.year` governs annual `certificates.number` allocation programmatically without a DB FK.
3. **Decoupled Payment Webhook & Gateway References (`0` DB FKs on `payment_webhook_events`):**
   - `payment_webhook_events` stores `provider`, `provider_bill_id`, `provider_event_id`, and `event_type` with a unique `[provider, provider_event_id]` guard, intentionally decoupled (no FK) from `payments` and `payment_attempts` so invalid/unmatched inbound webhooks are still persisted for auditability.
   - External gateway identifier columns (`payments.provider_payment_id`, `provider_bill_id`, `provider_transaction_id`, `checkout_session_id`, `payment_intent_id`; `payment_attempts.bill_id`, `checkout_session_id`, `payment_intent_id`; `payment_transactions.provider_event_id`; `refunds.provider_refund_id`) reference external provider state rather than local MySQL tables.
4. **Structural / Redundant Multi-Hop FKs Worth Highlighting:**
   - `certificates` enforces a `1:1` unique FK on `registration_participant_id` alongside nullable `training_completion_record_id` (`1:N` despite a `1:1` domain flow) plus direct denormalized FKs `training_session_id`, `training_id`, `participant_id` (`ON DELETE CASCADE`) and self-FK `previous_certificate_id -> certificates.id`.
   - `attendance_records` holds both `registration_participant_id` (`1:1`, `RESTRICT`) and nullable `training_session_id` (`1:N`, `CASCADE`).
   - `receipts` holds both `payment_id` (`1:1`, `RESTRICT`) and nullable `registration_id` (`1:N`, `SET NULL`).
   - Non-FK categorical/UUID columns matched by `*_id`/`*_type` naming scan (`trainings.public_id`, `trainings.delivery_type`, `training_completion_records.clearance_type`, `notification_outbox.notification_type`) are attribute metadata, not missing relationships.

---

## 10. Rendering Issues or Incomplete Diagrams

- **Incomplete Diagrams:** None. All 46 tables appear in `database-erd-full.html/.png` as well as in the module ERDs without omitted tables or columns.
- **Resolved Rendering Issues Found During Screenshot Inspection:**
  1. Initial layout clipped long MySQL `enum(...)` definitions at card right edges and overlapped edge midpoint labels inside tight vertical corridors (notably in `erd-attendance.png`, `erd-training.png`, and `erd-payments-admin.png`) as well as connector crossings behind conceptual card `#3` in `database-architecture-overview.png`.
  2. Resolved by adding compact `enum('first'… +N)` card display formatting (with full MySQL enum definitions preserved in the interactive HTML tooltip/Inspector), expanding inter-column corridors, refactoring orthogonal bus routing with card/pill collision detection, fixing domain zone boundaries across all 46 tables, and aligning `erd-payments-admin.html` subtitle FK/logical pill counters (`16 Verified FKs + 5 Polymorphic/Logical`).
  3. All 9 final PNG screenshots were re-captured after the final edits and visually inspected via direct image review; every label, card, badge, and relationship connector is clean and legible.
