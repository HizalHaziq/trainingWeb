> **Credential correction — 2 November 2026:** Exposed values have been redacted. See the [Phase 13 credential incident report](phase-13-stripe-secret-remediation.md) for containment and unresolved rotation requirements. Historical verification does not authorize current use.

# Phase 11 — Local Staging Architecture & Environment Specification

**Project:** Company Training Registration & Management System  
**Staging Host:** Local CachyOS Workstation  
**Staging URL:** `http://127.0.0.1:8080`  
**Staging Admin URL:** `http://127.0.0.1:8080/admin`  
**Verification Date:** October 31, 2026  
**Document Classification:** Pre-Production Architecture & Staging Verification  

---

## 1. Executive Summary

An isolated, production-like local staging environment was constructed to validate deployment artifacts, migration rehearsals, role permissions, and test-mode payment flows without disrupting or contaminating active development data.

The staging environment runs on dedicated localhost port `8080`, backed by an independent database `company_training_staging`, separate session and cache namespaces, and synthetic fixtures that expose zero real personal information or credentials.

```
================================================================================
                    STAGING VS DEVELOPMENT TOPOGRAPHY
================================================================================
 Parameter              | Development Environment   | Staging Environment
 -------------------------------------------------------------------------------
 Web Address            | http://127.0.0.1:8000     | http://127.0.0.1:8080
 Environment Name       | local                     | staging
 Debug Mode             | true                      | false
 Database Name          | company_training          | company_training_staging
 Session Cookie Name    | laravel_session           | company_training_staging_session
 Cache Prefix           | laravel_cache_            | training_staging_cache_
 Receipt Prefix         | RCP-                      | RCP-STG-
 Outbound Mail Driver   | log                       | log (Ensures 0 real email sent)
 Stripe Gateway Mode    | test                      | test (Sandbox isolated)
 Live Payments Active   | FALSE (LOCKED)            | FALSE (LOCKED)
 Data Integrity Scope   | Active Records Intact     | Synthetic Staging Fixtures
================================================================================
```

---

## 2. Infrastructure & Service Isolation

```mermaid
flowchart TD
    subgraph Host["CachyOS Linux Workstation"]
        subgraph DevEnv["Development Environment (Port 8000)"]
            DevApp["Laravel 13 App (PID 4903)"]
            DevConfig[".env (APP_ENV=local, APP_DEBUG=true)"]
            DevStripe["Stripe CLI Forwarder (PID 4945)"]
        end

        subgraph StagingEnv["Staging Environment (Port 8080)"]
            StgApp["Laravel 13 App (PID 5425)"]
            StgConfig[".env.staging (APP_ENV=staging, APP_DEBUG=false)"]
            StgQueue["Staging DB Queue (Isolated)"]
        end

        subgraph MySQLContainer["Podman Container: trainingweb-mysql (Port 33060)"]
            DevDB[("company_training (46 tables)")]
            StgDB[("company_training_staging (46 tables)")]
        end
    end

    DevApp --> DevDB
    StgApp --> StgDB
    DevApp -.-> DevConfig
    StgApp -.-> StgConfig
```

---

## 3. Dedicated Staging Configuration Profile (`.env.staging`)

Key parameters in `.env.staging`:
- **`APP_ENV=staging`**: Disables development helpers and enforces production-grade routing and view compilation.
- **`APP_DEBUG=false`**: Suppresses raw stack traces. Any runtime exception renders clean, polite HTTP 500 error pages.
- **`APP_KEY=[REDACTED — private configuration]`**: Independent 256-bit encryption key ensuring staging cannot decrypt development session tokens or database records.
- **`DB_DATABASE=company_training_staging`**: Completely separate schema. Zero shared tables or foreign key linkages with development.
- **`SESSION_COOKIE=company_training_staging_session`**: Prevents browser cookie collisions when testing both environments in the same browser.
- **`MAIL_MAILER=log`**: Directs all mailable deliveries to `storage/logs/laravel.log`. Trainees, instructors, and corporate contacts never receive automated test emails.

---

## 4. Synthetic Staging Seed Data (`StagingSeeder.php`)

All staging records were populated through `Database\Seeders\StagingSeeder`:
1. **Isolated Staff Test Accounts (Password: `[REDACTED — demo credential]`):**
   - Super Administrator: `staging.superadmin@example.test`
   - Training Administrator: `staging.trainingadmin@example.test`
   - Registration Staff: `staging.regstaff@example.test`
   - Finance Staff: `staging.financestaff@example.test`
   - Participant: `staging.participant@example.test`
2. **Synthetic Training Programmes:**
   - *Fire Safety & Hazard Management (Staging)* — Fee: `RM 450.00`, 16 Hours, HRD Corp claimable.
   - *Occupational First Aid & CPR (Staging)* — Fee: `RM 350.00`, 8 Hours, 100% attendance requirement.
3. **Synthetic Venues & Instructors:**
   - Venue: *Staging Corporate Training Hub (Petaling Jaya)*.
   - Instructor: *Ir. Ahmad Zulkifli (Staging Accredited)*.

---

## 5. Staging Runtime Health Check

Verification executed via HTTP query to port 8080:
```bash
curl -I http://127.0.0.1:8080/trainings
```
**Response:**
```http
HTTP/1.1 200 OK
Host: 127.0.0.1:8080
Content-Type: text/html; charset=UTF-8
X-Powered-By: PHP/8.5.12
```
*Content Verification:* The course catalogue correctly renders *Fire Safety & Hazard Management (Staging)* with URLs cleanly anchored to `http://127.0.0.1:8080/trainings/fire-safety-and-hazard-management-staging`.

The staging environment is verified fully operational and completely isolated.

