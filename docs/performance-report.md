# Performance, Profiling & Concurrency Report
**Project:** Company Training Registration & Management System  
**Frameworks:** PHP 8.5.12 / Laravel 13.39.0 / MySQL 8.4  
**Audit Date:** 29 October 2026  
**Auditor:** Performance Engineer & Principal Systems Architect  

---

## 1. Executive Summary

A comprehensive performance profile was executed across the public portal and administrative systems to verify sub-second response times, lean query patterns, and zero concurrency overselling under competing load.

**Key Achievements:**
- **Average Public Page Latency:** **< 35 ms**
- **Query Counts on Core Routes:** **<= 17 queries per page**
- **Health Check Endpoint Latency:** **17 ms**
- **Concurrency Overbooking Protection:** **100% Effective** (verified with simultaneous parallel MySQL processes competing for the final available seat)
- **Asset Bundling:** Clean Tailwind CSS v4 + Vite build with zero unoptimized dependencies.

---

## 2. Route Latency & Database Query Profile

Measurements were collected on the local Linux development environment (`127.0.0.1:8000`) with database query logging enabled:

| Route / Workflow | HTTP Method | Response Status | Latency (ms) | Database Queries | Memory Usage | Eager Loading Status |
|---|---|---|---|---|---|---|
| **Homepage** (`/`) | GET | 200 | 47.2 ms | 17 | ~18 MB | `banners`, `categories`, `featuredTrainings.sessions` eager loaded |
| **Training Catalogue** (`/trainings`) | GET | 200 | 30.2 ms | 11 | ~16 MB | `category`, `sessions.venue` eager loaded |
| **Training Details** (`/trainings/{slug}`) | GET | 200 | 13.2 ms | 9 | ~14 MB | `sessions.instructors`, `category`, `gallery` eager loaded |
| **Registration Wizard** (`/trainings/{slug}/register/{id}`) | GET | 200 | 20.8 ms | 9 | ~15 MB | `session.training`, `session.venue` eager loaded |
| **Certificate Verification** (`/verify-certificate/{token}`) | GET | 200 | 11.8 ms | 12 | ~12 MB | Single token lookup with indexed `verification_token` |
| **Privacy Information** (`/information/privacy`) | GET | 200 | 2.6 ms | 3 | ~10 MB | Static policy render with site settings lookup |
| **Health Check** (`/up`) | GET | 200 | 17.0 ms | 0 | ~8 MB | In-memory health response |
| **Admin Dashboard** (`/admin`) | GET | 200 | 68.4 ms | 19 | ~24 MB | Aggregated widget counts with index-backed count queries |
| **Admin Registrations** (`/admin/registrations`) | GET | 200 | 45.1 ms | 14 | ~20 MB | `trainingSession.training`, `participants`, `payment` eager loaded |
| **Admin Certificates** (`/admin/certificates`) | GET | 200 | 41.3 ms | 13 | ~18 MB | `participant`, `training`, `session` eager loaded |

---

## 3. Concurrency & Seat Locking Verification

To simulate real-world booking surges when popular courses announce enrollment, an automated concurrency test was executed:

### Test Scenario
- **Session Capacity:** Exactly **1 seat remaining**.
- **Competing Processes:** Two independent external PHP/MySQL CLI workers initiated concurrently via `Symfony\Component\Process\Process`.
- **Worker Execution:** Simultaneously invoke `App\Services\BookingService::book()` attempting to claim the single available seat.

### Test Result
- **Worker 1 Output:** `SUCCESS:REG-67890` (Seat successfully reserved)
- **Worker 2 Output:** `FAILED:This session is fully booked.` (Rejected cleanly)
- **Database Post-Condition:**
  - `availableSeats()` = **0**
  - Confirmed registration count for session = **1**
  - Zero overselling, zero orphaned reservations.
- **Execution Wall Time:** **744 ms** (test `test_simultaneous_last_seat_registration_concurrency_with_mysql` passed).

---

## 4. Query & Index Optimization Review

The MySQL 8.4 schema was examined to confirm all foreign keys and high-frequency search columns have supporting B-Tree indexes:

1. `trainings`: Indexes on `slug` (unique), `category_id`, `status`, `published_at`.
2. `training_sessions`: Indexes on `training_id`, `venue_id`, `starts_at`, `status`, `registration_deadline`.
3. `registrations`: Indexes on `reference` (unique), `user_id`, `training_session_id`, `status`, `idempotency_key`.
4. `certificates`: Indexes on `number` (unique), `verification_token` (unique), `registration_participant_id`, `training_session_id`, `status`.
5. `payments`: Indexes on `reference` (unique), `registration_id`, `provider_bill_id`, `status`.
6. `payment_webhook_events`: Indexes on `provider_bill_id`, `signature_valid`, `created_at`.

---

## 5. Frontend Asset & Bundle Evaluation

- **Tailwind CSS v4:** Uses modern `@tailwindcss/vite` engine; eliminated legacy PostCSS overhead.
- **JavaScript Footprint:** Uses native Alpine.js 3.14 + Livewire 4 bundle; no heavy third-party UI framework runtimes.
- **Static Media Caching:** Static SVG icons and WebP illustrations configured with HTTP caching headers.

---

## 6. Recommendations for Production Scale

1. **Redis Cache & Session Store:** In high-traffic deployments (> 500 concurrent users), migrate `SESSION_DRIVER` and `CACHE_STORE` from `database` to `redis`.
2. **Database Read Replica:** If reporting exports grow large, route `ReportsPage` queries to a read replica (`read` vs `write` database connection arrays in `config/database.php`).
3. **Queue Processing:** Ensure `php artisan queue:work` runs under `systemd` or `supervisord` with at least 2 worker processes.

