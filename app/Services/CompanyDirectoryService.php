<?php

namespace App\Services;

use App\Models\Company;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;

class CompanyDirectoryService
{
    private const PUBLIC_EMAIL_DOMAINS = [
        'gmail.com',
        'googlemail.com',
        'yahoo.com',
        'yahoo.com.my',
        'hotmail.com',
        'outlook.com',
        'live.com',
        'msn.com',
        'icloud.com',
        'me.com',
        'aol.com',
        'proton.me',
        'protonmail.com',
        'example.com',
        'example.org',
        'example.net',
        'example.test',
        'test.com',
        'localhost',
    ];

    /**
     * Canonicalize a Malaysian SSM or corporate registration number.
     *
     * Handles:
     * - 12-digit new SSM format: "202101012345" -> "202101012345"
     * - Dual format: "202101012345 (123456-X)" -> "202101012345"
     * - Legacy ROC/ROB format: "123456-X" or "123456X" -> "123456X"
     */
    public static function canonicalizeRegistrationNumber(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $trimmed = strtoupper(trim($raw));
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/^\s*(\d{12})(?:\s*\(\s*[0-9A-Z-]+\s*\))?\s*$/', $trimmed, $matches) === 1) {
            return $matches[1];
        }

        $alphanumeric = preg_replace('/[^A-Z0-9]/', '', $trimmed) ?? '';

        return $alphanumeric !== '' ? $alphanumeric : null;
    }

    /**
     * Extract any secondary legacy registration token from a dual-format SSM string
     * such as "202401099887 (1499887-A)" -> "1499887A".
     */
    public static function extractLegacyRegistrationToken(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $trimmed = strtoupper(trim($raw));
        if (preg_match('/\(\s*([0-9A-Z-]+)\s*\)/', $trimmed, $matches) === 1) {
            $token = preg_replace('/[^A-Z0-9]/', '', $matches[1]) ?? '';

            return $token !== '' ? $token : null;
        }

        return null;
    }

    /**
     * Normalize a company's legal name into an uppercase, punctuation-stripped canonical string
     * with standardized legal suffixes (e.g., "ABC Logistics Sdn. Bhd." -> "ABC LOGISTICS SDN BHD").
     */
    public static function normalizeLegalName(string $name): string
    {
        $upper = strtoupper(trim($name));
        if ($upper === '') {
            return '';
        }

        $upper = str_replace('&', ' AND ', $upper);

        $patterns = [
            '/\bSENDIRIAN\s+BERHAD\b/u' => ' SDN BHD ',
            '/\bSDN\.?\s*BHD\.?(?=\s|$|[^A-Z0-9])/u' => ' SDN BHD ',
            '/\bBERHAD\b/u' => ' BHD ',
            '/\bBHD\.?(?=\s|$|[^A-Z0-9])/u' => ' BHD ',
            '/\bPERKONGSIAN\s+LIABILITI\s+TERHAD\b/u' => ' PLT ',
            '/\bP\.?\s*L\.?\s*T\.?(?=\s|$|[^A-Z0-9])/u' => ' PLT ',
            '/\bPRIVATE\s+LIMITED\b/u' => ' PTE LTD ',
            '/\bPTE\.?\s*LTD\.?(?=\s|$|[^A-Z0-9])/u' => ' PTE LTD ',
            '/\bPVT\.?\s*LTD\.?(?=\s|$|[^A-Z0-9])/u' => ' PTE LTD ',
            '/\bLIMITED\b/u' => ' LTD ',
            '/\bLTD\.?(?=\s|$|[^A-Z0-9])/u' => ' LTD ',
            '/\bINCORPORATED\b/u' => ' INC ',
            '/\bINC\.?(?=\s|$|[^A-Z0-9])/u' => ' INC ',
            '/\bCORPORATION\b/u' => ' CORP ',
            '/\bCORP\.?(?=\s|$|[^A-Z0-9])/u' => ' CORP ',
        ];

        $normalized = preg_replace(array_keys($patterns), array_values($patterns), $upper) ?? $upper;
        $normalized = preg_replace('/[^A-Z0-9]+/u', ' ', $normalized) ?? $normalized;
        $normalized = trim(preg_replace('/\s+/u', ' ', $normalized) ?? $normalized);

        return $normalized;
    }

    /**
     * Normalize a company name and strip trailing legal incorporation suffixes so that
     * "ABC Logistics Sdn. Bhd.", "ABC LOGISTICS SDN BHD", and "ABC Logistics"
     * all resolve to "ABC LOGISTICS".
     */
    public static function normalizeCoreName(string $name): string
    {
        $normalized = self::normalizeLegalName($name);
        if ($normalized === '') {
            return '';
        }

        $stripped = preg_replace(
            '/\s+(?:SDN\s+BHD|SDN|BHD|PLT|PTE\s+LTD|LTD|LLP|INC|CORP)$/u',
            '',
            $normalized
        ) ?? $normalized;

        $stripped = trim($stripped);

        return $stripped !== '' ? $stripped : $normalized;
    }

    public static function normalizePhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '60') && strlen($digits) >= 10) {
            $digits = '0'.substr($digits, 2);
        }

        return strlen($digits) >= 8 ? $digits : null;
    }

    public static function extractCorporateEmailDomain(?string $email): ?string
    {
        if ($email === null || ! str_contains($email, '@')) {
            return null;
        }

        $domain = strtolower(trim((string) substr(strrchr(trim($email), '@'), 1)));
        if ($domain === '' || in_array($domain, self::PUBLIC_EMAIL_DOMAINS, true)) {
            return null;
        }

        return $domain;
    }

    /**
     * Search active, verified companies for the public registration autocomplete.
     *
     * Privacy invariant:
     * - Returns ONLY `id` and `name` for verified companies.
     * - Never exposes registration numbers, billing emails, contact names, phones, addresses,
     *   or unverified/rejected/inactive records.
     *
     * @return list<array{id: int, name: string}>
     */
    public static function searchVerifiedCompanies(string $query, ?string $rateLimitIdentifier = null, int $limit = 8): array
    {
        $cleanQuery = trim(preg_replace('/\s+/u', ' ', $query) ?? '');
        if (mb_strlen($cleanQuery) < 2) {
            return [];
        }

        if ($rateLimitIdentifier !== null && $rateLimitIdentifier !== '') {
            $key = 'company-directory-search:'.$rateLimitIdentifier;
            if (RateLimiter::tooManyAttempts($key, 45)) {
                return [];
            }
            RateLimiter::hit($key, 60);
        }

        $escapedLike = addcslashes($cleanQuery, '%_\\');
        $normalizedQuery = self::normalizeLegalName($cleanQuery);
        $coreQuery = self::normalizeCoreName($cleanQuery);
        $supportsExtended = Company::supportsExtendedVerificationSchema();

        $builder = Company::query()
            ->verified()
            ->where(function (Builder $q) use ($escapedLike, $normalizedQuery, $coreQuery, $supportsExtended): void {
                $q->where('name', 'like', '%'.$escapedLike.'%');

                if ($supportsExtended && $normalizedQuery !== '') {
                    $escapedNorm = addcslashes($normalizedQuery, '%_\\');
                    $q->orWhere('normalized_name', 'like', '%'.$escapedNorm.'%');
                }

                if ($supportsExtended && $coreQuery !== '') {
                    $escapedCore = addcslashes($coreQuery, '%_\\');
                    $q->orWhere('core_normalized_name', 'like', '%'.$escapedCore.'%');
                }
            });

        $candidates = $builder
            ->orderBy('name')
            ->limit(max($limit * 3, 20))
            ->get(['id', 'name']);

        $lowerQuery = mb_strtolower($cleanQuery);

        return $candidates
            ->sortBy(function (Company $company) use ($lowerQuery, $coreQuery): array {
                $lowerName = mb_strtolower((string) $company->name);
                $companyCore = self::normalizeCoreName((string) $company->name);

                $exactMatch = ($lowerName === $lowerQuery || ($coreQuery !== '' && $companyCore === $coreQuery)) ? 0 : 1;
                $prefixMatch = (str_starts_with($lowerName, $lowerQuery) || ($coreQuery !== '' && str_starts_with($companyCore, $coreQuery))) ? 0 : 1;

                return [$exactMatch, $prefixMatch, $lowerName];
            })
            ->take($limit)
            ->map(fn (Company $company): array => [
                'id' => (int) $company->id,
                'name' => (string) $company->name,
            ])
            ->values()
            ->all();
    }

    /**
     * Evaluate a proposed new company submission against existing company records.
     *
     * Classification:
     * - `strong`: Same canonical registration number OR exact normalized/core name match
     *   without a distinct registration number. Blocks duplicate creation.
     * - `possible`: Similar core name (e.g. branch/subsidiary variation), core name match with
     *   different registration number, or shared corporate domain / phone. Allows submission
     *   as `pending_verification` with `duplicate_review_flag = true`.
     * - `none`: No duplicate signal detected.
     *
     * @param  array{name?: string|null, registration_number?: string|null, billing_email?: string|null, phone?: string|null}  $input
     * @return array{
     *     type: 'none'|'strong'|'possible',
     *     reason_code: string|null,
     *     matched_company: Company|null,
     *     can_select_existing: bool,
     *     message: string|null,
     *     staff_notes: string|null
     * }
     */
    public static function detectDuplicates(array $input, ?int $ignoreCompanyId = null): array
    {
        $rawName = trim((string) ($input['name'] ?? ''));
        $rawReg = trim((string) ($input['registration_number'] ?? ''));
        $rawEmail = trim((string) ($input['billing_email'] ?? ''));
        $rawPhone = trim((string) ($input['phone'] ?? ''));

        $canonicalReg = self::canonicalizeRegistrationNumber($rawReg !== '' ? $rawReg : null);
        $legacyToken = self::extractLegacyRegistrationToken($rawReg !== '' ? $rawReg : null);
        $normalizedName = self::normalizeLegalName($rawName);
        $coreName = self::normalizeCoreName($rawName);
        $supportsExtended = Company::supportsExtendedVerificationSchema();

        $allCompanies = Company::query()
            ->when($ignoreCompanyId !== null, fn (Builder $q) => $q->whereKeyNot($ignoreCompanyId))
            ->orderBy('id')
            ->get();

        // 1. Strong Match: Exact or canonical registration number (SSM) match
        if ($canonicalReg !== null) {
            $regMatch = self::findRegistrationNumberMatch($allCompanies, $canonicalReg, $legacyToken, $rawReg, $supportsExtended);
            if ($regMatch !== null) {
                return self::buildStrongMatchResult(
                    $regMatch,
                    'registration_number',
                    "Registration number matches existing organization (#{$regMatch->id} {$regMatch->name})."
                );
            }
        }

        // 2. Strong Match: Normalized legal name or core name match (e.g., "ABC Logistics Sdn. Bhd." / "ABC LOGISTICS SDN BHD" / "ABC Logistics")
        if ($normalizedName !== '') {
            $exactNameMatch = $allCompanies->first(function (Company $existing) use ($normalizedName, $supportsExtended): bool {
                $existingNorm = $supportsExtended && filled($existing->normalized_name)
                    ? (string) $existing->normalized_name
                    : self::normalizeLegalName((string) $existing->name);

                return $existingNorm !== '' && $existingNorm === $normalizedName;
            });

            if ($exactNameMatch !== null) {
                return self::buildStrongMatchResult(
                    $exactNameMatch,
                    'normalized_name',
                    "Normalized legal name '{$normalizedName}' matches existing organization (#{$exactNameMatch->id} {$exactNameMatch->name})."
                );
            }
        }

        if ($coreName !== '') {
            $coreNameMatch = $allCompanies->first(function (Company $existing) use ($coreName, $supportsExtended): bool {
                $existingCore = $supportsExtended && filled($existing->core_normalized_name)
                    ? (string) $existing->core_normalized_name
                    : self::normalizeCoreName((string) $existing->name);

                return $existingCore !== '' && $existingCore === $coreName;
            });

            if ($coreNameMatch !== null) {
                $existingCanonicalReg = $supportsExtended && filled($coreNameMatch->canonical_registration_number)
                    ? (string) $coreNameMatch->canonical_registration_number
                    : self::canonicalizeRegistrationNumber($coreNameMatch->registration_number);

                $hasDistinctRegNumbers = $canonicalReg !== null
                    && $existingCanonicalReg !== null
                    && $canonicalReg !== $existingCanonicalReg;

                if (! $hasDistinctRegNumbers) {
                    return self::buildStrongMatchResult(
                        $coreNameMatch,
                        'core_name',
                        "Core organization name '{$coreName}' matches existing organization (#{$coreNameMatch->id} {$coreNameMatch->name})."
                    );
                }

                return self::buildPossibleMatchResult(
                    $coreNameMatch,
                    'core_name_distinct_reg',
                    "Core name '{$coreName}' matches #{$coreNameMatch->id} ({$coreNameMatch->name}), but a different registration number was entered."
                );
            }
        }

        // 3. Possible Match: Branch / subsidiary / similar core name variation (e.g., "ABC Logistics Johor Sdn. Bhd." vs "ABC Logistics Sdn. Bhd.")
        if ($coreName !== '') {
            $branchMatch = $allCompanies->first(function (Company $existing) use ($coreName, $supportsExtended): bool {
                $existingCore = $supportsExtended && filled($existing->core_normalized_name)
                    ? (string) $existing->core_normalized_name
                    : self::normalizeCoreName((string) $existing->name);

                if ($existingCore === '' || strlen($existingCore) < 4 || strlen($coreName) < 4) {
                    return false;
                }

                if (str_starts_with($coreName, $existingCore.' ') || str_starts_with($existingCore, $coreName.' ')) {
                    return true;
                }

                $inputTokens = explode(' ', $coreName);
                $existingTokens = explode(' ', $existingCore);

                if (count($inputTokens) >= 2 && count($existingTokens) >= 2) {
                    return $inputTokens[0] === $existingTokens[0] && $inputTokens[1] === $existingTokens[1];
                }

                return false;
            });

            if ($branchMatch !== null) {
                return self::buildPossibleMatchResult(
                    $branchMatch,
                    'similar_name_or_branch',
                    "Submitted name '{$rawName}' is a close variation or branch of existing organization #{$branchMatch->id} ({$branchMatch->name})."
                );
            }
        }

        // 4. Possible Match: Shared corporate email domain or normalized phone number with different company name
        $corporateDomain = self::extractCorporateEmailDomain($rawEmail !== '' ? $rawEmail : null);
        if ($corporateDomain !== null) {
            $domainMatch = $allCompanies->first(function (Company $existing) use ($corporateDomain): bool {
                return self::extractCorporateEmailDomain($existing->billing_email) === $corporateDomain;
            });

            if ($domainMatch !== null) {
                return self::buildPossibleMatchResult(
                    $domainMatch,
                    'corporate_email_domain',
                    "Billing email domain '@{$corporateDomain}' matches existing organization #{$domainMatch->id} ({$domainMatch->name})."
                );
            }
        }

        $normalizedPhone = self::normalizePhone($rawPhone !== '' ? $rawPhone : null);
        if ($normalizedPhone !== null) {
            $phoneMatch = $allCompanies->first(function (Company $existing) use ($normalizedPhone): bool {
                return self::normalizePhone($existing->phone) === $normalizedPhone;
            });

            if ($phoneMatch !== null) {
                return self::buildPossibleMatchResult(
                    $phoneMatch,
                    'phone_number',
                    "Submitted phone number matches existing organization #{$phoneMatch->id} ({$phoneMatch->name})."
                );
            }
        }

        return [
            'type' => 'none',
            'reason_code' => null,
            'matched_company' => null,
            'can_select_existing' => false,
            'message' => null,
            'staff_notes' => null,
        ];
    }

    /**
     * @param  Collection<int, Company>  $allCompanies
     */
    private static function findRegistrationNumberMatch(
        Collection $allCompanies,
        string $canonicalReg,
        ?string $legacyToken,
        string $rawReg,
        bool $supportsExtended
    ): ?Company {
        return $allCompanies->first(function (Company $existing) use ($canonicalReg, $legacyToken, $rawReg, $supportsExtended): bool {
            if (! filled($existing->registration_number)) {
                return false;
            }

            if (strcasecmp(trim((string) $existing->registration_number), $rawReg) === 0) {
                return true;
            }

            $existingCanonical = $supportsExtended && filled($existing->canonical_registration_number)
                ? (string) $existing->canonical_registration_number
                : self::canonicalizeRegistrationNumber($existing->registration_number);

            if ($existingCanonical !== null && $existingCanonical === $canonicalReg) {
                return true;
            }

            $existingLegacy = self::extractLegacyRegistrationToken($existing->registration_number);
            if ($existingLegacy !== null && ($existingLegacy === $canonicalReg || ($legacyToken !== null && $existingLegacy === $legacyToken))) {
                return true;
            }

            if ($legacyToken !== null && $existingCanonical !== null && $existingCanonical === $legacyToken) {
                return true;
            }

            return false;
        });
    }

    /**
     * @return array{
     *     type: 'strong',
     *     reason_code: string,
     *     matched_company: Company,
     *     can_select_existing: bool,
     *     message: string,
     *     staff_notes: string
     * }
     */
    private static function buildStrongMatchResult(Company $matched, string $reasonCode, string $staffNotes): array
    {
        if ($matched->isVerified()) {
            return [
                'type' => 'strong',
                'reason_code' => $reasonCode,
                'matched_company' => $matched,
                'can_select_existing' => true,
                'message' => "This organization is already registered in the MIROS directory as \"{$matched->name}\". Please select the existing verified organization instead of creating a duplicate entry.",
                'staff_notes' => $staffNotes,
            ];
        }

        if ($matched->isPendingVerification()) {
            return [
                'type' => 'strong',
                'reason_code' => $reasonCode,
                'matched_company' => $matched,
                'can_select_existing' => false,
                'message' => 'This organization has already been submitted and is currently pending MIROS verification. You may continue to link your registration to the pending review without creating a duplicate company record.',
                'staff_notes' => $staffNotes,
            ];
        }

        return [
            'type' => 'strong',
            'reason_code' => $reasonCode,
            'matched_company' => $matched,
            'can_select_existing' => false,
            'message' => 'An organization record matching these details requires MIROS administrator review before it can be used for online registration. Please contact the MIROS training secretariat for assistance.',
            'staff_notes' => $staffNotes,
        ];
    }

    /**
     * @return array{
     *     type: 'possible',
     *     reason_code: string,
     *     matched_company: Company,
     *     can_select_existing: bool,
     *     message: string,
     *     staff_notes: string
     * }
     */
    private static function buildPossibleMatchResult(Company $matched, string $reasonCode, string $staffNotes): array
    {
        $canSelect = $matched->isVerified();
        $message = $canSelect
            ? "A similar verified organization (\"{$matched->name}\") is already listed in the MIROS directory. If this is your organization, select it below; otherwise you may proceed and your submission will be reviewed by MIROS staff."
            : 'A similar organization record exists in our review queue. You may proceed and MIROS staff will verify your organization details.';

        return [
            'type' => 'possible',
            'reason_code' => $reasonCode,
            'matched_company' => $matched,
            'can_select_existing' => $canSelect,
            'message' => $message,
            'staff_notes' => $staffNotes,
        ];
    }
}
