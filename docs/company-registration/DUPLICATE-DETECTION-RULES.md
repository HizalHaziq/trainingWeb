# MIROS Training Portal — Duplicate Company Detection & Normalization Rules

**Document Date:** 23 November 2026  
**Service Implementation:** `app/Services/CompanyDirectoryService.php`  
**Resolution Implementation:** `app/Services/CompanyVerificationService.php`  

---

## 1. Normalization Algorithms

### 1.1 Malaysian SSM / Registration Number Canonicalization (`canonicalizeRegistrationNumber`)
Malaysian companies commonly enter their registration number in one of three formats:
- New 12-digit SSM format: `202101012345`
- Dual SSM + legacy ROC/ROB format: `202101012345 (123456-X)`
- Legacy ROC/ROB format: `123456-X` or `123456X`

`CompanyDirectoryService::canonicalizeRegistrationNumber(?string $raw)` normalizes input as follows:
1. Trims and uppercases the input; empty strings return `null`.
2. If the string matches `^\s*(\d{12})(?:\s*\(\s*[0-9A-Z-]+\s*\))?\s*$`, extracts the 12-digit primary SSM number (`202101012345`) as `canonical_registration_number`.
3. Otherwise, strips spaces, hyphens, parentheses, dots, and slashes (`preg_replace('/[^A-Z0-9]/', '', $trimmed)`), so `123456-X` and `123456X` both canonicalize to `123456X`.
4. Additionally, `extractLegacyRegistrationToken(?string $raw)` extracts any parenthetical legacy ROC/ROB token (e.g. `123456X` from `202101012345 (123456-X)`) so cross-format queries (`123456-X` vs `202101012345 (123456-X)`) are matched automatically.

### 1.2 Normalized Legal Name (`normalizeLegalName`)
`CompanyDirectoryService::normalizeLegalName(string $name)`:
1. Trims and uppercases the string, replacing `&` with ` AND `.
2. Standardizes Malaysian and international legal entity suffixes:
   - `SENDIRIAN BERHAD`, `SDN. BHD.`, `SDN.BHD.`, `SDN BHD.` -> `SDN BHD`
   - `BERHAD`, `BHD.` -> `BHD`
   - `PERKONGSIAN LIABILITI TERHAD`, `P.L.T.`, `PLT.` -> `PLT`
   - `PRIVATE LIMITED`, `PTE. LTD.`, `PVT. LTD.` -> `PTE LTD`
   - `LIMITED`, `LTD.` -> `LTD`
   - `INCORPORATED`, `INC.` -> `INC`
   - `CORPORATION`, `CORP.` -> `CORP`
3. Replaces all non-alphanumeric punctuation with single spaces and collapses repeated spaces.

### 1.3 Core Normalized Name (`normalizeCoreName`)
`CompanyDirectoryService::normalizeCoreName(string $name)`:
1. Starts from `normalizeLegalName($name)`.
2. Strips trailing legal incorporation suffixes (`SDN BHD`, `SDN`, `BHD`, `PLT`, `PTE LTD`, `LTD`, `LLP`, `INC`, `CORP`).
3. Examples:
   - `"ABC Logistics Sdn. Bhd."` -> `normalized_name = "ABC LOGISTICS SDN BHD"`, `core_normalized_name = "ABC LOGISTICS"`
   - `"ABC LOGISTICS SDN BHD"` -> `normalized_name = "ABC LOGISTICS SDN BHD"`, `core_normalized_name = "ABC LOGISTICS"`
   - `"ABC Logistics"` -> `normalized_name = "ABC LOGISTICS"`, `core_normalized_name = "ABC LOGISTICS"`
   - `"ABC Logistics Johor Sdn. Bhd."` -> `normalized_name = "ABC LOGISTICS JOHOR SDN BHD"`, `core_normalized_name = "ABC LOGISTICS JOHOR"`

---

## 2. Duplicate Classification Matrix (`detectDuplicates`)

`CompanyDirectoryService::detectDuplicates(array $input)` classifies every new company submission into one of three tiers:

| Tier | Match Rule / Trigger | Examples | System Behavior |
|---|---|---|---|
| **1. Strong Match (`type = 'strong'`)** | **Rule 1A (`registration_number`):** Exact, canonical 12-digit SSM, or legacy parenthetical ROC token matches an existing company.<br>**Rule 1B (`normalized_name`):** Exact normalized legal name matches an existing company.<br>**Rule 1C (`core_name`):** Core normalized name matches an existing company (`"ABC Logistics"` vs `"ABC Logistics Sdn. Bhd."`) and no distinct registration number was provided. | • Existing: `Acme Engineering Sdn Bhd` (`202101012345 (123456-X)`) vs Input: `202101012345` or `123456X`<br>• Existing: `ABC Logistics Sdn. Bhd.` vs Input: `ABC LOGISTICS SDN BHD`, `abc logistics sdn. bhd.`, or `ABC Logistics` | • **Blocks duplicate row creation.**<br>• If matched company is **Verified**: displays warning banner with one-click **`Select "<Company Name>"`** button.<br>• If matched company is **Pending Verification**: prevents creating a second duplicate row and offers to link the registration to the pending review.<br>• If matched company is **Rejected / Inactive**: displays a neutral message requiring MIROS staff review. |
| **2. Possible Match (`type = 'possible'`)** | **Rule 2A (`core_name_distinct_reg`):** Core name matches an existing company, but both records have non-empty, distinct SSM numbers.<br>**Rule 2B (`similar_name_or_branch`):** Core name is a prefix/branch variation or shares the first two corporate name tokens (e.g. regional subsidiary).<br>**Rule 2C (`corporate_email_domain`):** Billing email shares a non-public corporate domain (`@abclogistics.com.my`) with an existing company.<br>**Rule 2D (`phone_number`):** Normalized digits of phone number (`0355443322`) match an existing company. | • Existing: `ABC Logistics Sdn. Bhd.` vs Input: `ABC Logistics Johor Sdn. Bhd.`<br>• Existing: `Gamuda Engineering Sdn. Bhd.` vs Input: `Gamuda Engineering Kajang Division Sdn. Bhd.` | • Displays a similar-organization warning in Step 3.<br>• If existing company is verified, user can click **`Select "<Company Name>"`** immediately.<br>• If user confirms this is a separate subsidiary/branch (**`Continue as separate organization for MIROS review`**), allows submission as `pending_verification` with `duplicate_review_flag = true`, `duplicate_of_company_id` linked, and `duplicate_review_notes` populated for MIROS staff. |
| **3. No Match (`type = 'none'`)** | None of Rules 1A–1C or 2A–2D match. | • `Prasarana Urban Transit Mobility Sdn. Bhd.` (`202301044556`) | • Creates new `Company` record with `verification_status = 'pending_verification'`, `submission_source = 'public_registration'`, and `duplicate_review_flag = false`. |

---

## 3. Concurrency & Race-Condition Protection

1. **Database Unique Constraints:**
   - `companies.registration_number` (`UNIQUE`)
   - `companies.canonical_registration_number` (`UNIQUE`)
2. **Transactional Collision Recovery (`BookingService::resolveSponsoringCompany`):**
   - If two concurrent requests submit the same new company at the exact same instant and one hits a `UniqueConstraintViolationException`, `BookingService` catches the exception, re-runs `CompanyDirectoryService::detectDuplicates()`, and cleanly links the registration to the newly created `pending_verification` record (or returns a controlled `BookingException` if already verified) instead of failing with an unhandled SQL 500 error.

---

## 4. Staff Duplicate Resolution Workflow (`CompanyVerificationService::resolveDuplicate`)

When MIROS staff determine in Filament (`/admin/companies`) that a submitted `pending_verification` (or flagged) company is a duplicate of an existing verified organization:
1. Staff invoke the **Resolve duplicate** action and select the target verified organization (pre-populated with `duplicate_of_company_id` when available).
2. Inside a database transaction with `SELECT ... FOR UPDATE` row locks on both companies and all linked registrations:
   - All `Registration` records linked to the duplicate proposal are re-associated (`company_id = $target->id`) and their `company_snapshot` is updated to the verified target company.
   - A `RegistrationStatusHistory` entry is recorded on each re-linked registration.
   - All `Participant` records linked to the duplicate proposal are re-associated (`company_id = $target->id`).
   - The duplicate company proposal is marked `verification_status = 'inactive'`, `duplicate_of_company_id = $target->id`, `duplicate_review_flag = false`, with resolution notes preserved.
   - An immutable `AuditLog` (`company.duplicate_resolved`) is written recording the source company, target company, staff actor, and counts of reassigned registrations and participants.
