<?php

use App\Services\CompanyDirectoryService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table): void {
            if (! Schema::hasColumn('companies', 'verification_status')) {
                $table->string('verification_status', 32)
                    ->default('verified')
                    ->after('registration_number')
                    ->index('companies_verification_status_idx');
            }

            if (! Schema::hasColumn('companies', 'canonical_registration_number')) {
                $table->string('canonical_registration_number', 100)
                    ->nullable()
                    ->after('verification_status')
                    ->unique('companies_canonical_reg_number_unique');
            }

            if (! Schema::hasColumn('companies', 'normalized_name')) {
                $table->string('normalized_name', 255)
                    ->nullable()
                    ->after('canonical_registration_number')
                    ->index('companies_normalized_name_idx');
            }

            if (! Schema::hasColumn('companies', 'core_normalized_name')) {
                $table->string('core_normalized_name', 255)
                    ->nullable()
                    ->after('normalized_name')
                    ->index('companies_core_normalized_name_idx');
            }

            if (! Schema::hasColumn('companies', 'submission_source')) {
                $table->string('submission_source', 32)
                    ->default('staff')
                    ->after('phone')
                    ->index('companies_submission_source_idx');
            }

            if (! Schema::hasColumn('companies', 'duplicate_of_company_id')) {
                $table->foreignId('duplicate_of_company_id')
                    ->nullable()
                    ->after('submission_source')
                    ->constrained('companies')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('companies', 'duplicate_review_flag')) {
                $table->boolean('duplicate_review_flag')
                    ->default(false)
                    ->after('duplicate_of_company_id')
                    ->index('companies_duplicate_review_flag_idx');
            }

            if (! Schema::hasColumn('companies', 'duplicate_review_notes')) {
                $table->text('duplicate_review_notes')
                    ->nullable()
                    ->after('duplicate_review_flag');
            }

            if (! Schema::hasColumn('companies', 'verified_at')) {
                $table->timestamp('verified_at')
                    ->nullable()
                    ->after('duplicate_review_notes');
            }

            if (! Schema::hasColumn('companies', 'verified_by')) {
                $table->foreignId('verified_by')
                    ->nullable()
                    ->after('verified_at')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('companies', 'rejection_reason')) {
                $table->text('rejection_reason')
                    ->nullable()
                    ->after('verified_by');
            }

            if (! Schema::hasColumn('companies', 'correction_notes')) {
                $table->text('correction_notes')
                    ->nullable()
                    ->after('rejection_reason');
            }
        });

        $usedCanonicalNumbers = [];
        $usedNormalizedNames = [];

        $companies = DB::table('companies')
            ->orderBy('id')
            ->get(['id', 'name', 'registration_number', 'created_at']);

        foreach ($companies as $row) {
            $canonical = CompanyDirectoryService::canonicalizeRegistrationNumber($row->registration_number);
            $normalizedName = CompanyDirectoryService::normalizeLegalName((string) $row->name);
            $coreName = CompanyDirectoryService::normalizeCoreName((string) $row->name);
            $duplicateOfId = null;
            $duplicateFlag = false;
            $duplicateNotes = null;

            if ($canonical !== null && isset($usedCanonicalNumbers[$canonical])) {
                $duplicateOfId = $usedCanonicalNumbers[$canonical];
                $duplicateFlag = true;
                $duplicateNotes = 'Historical canonical registration number collision detected during migration backfill.';
                $canonical = null;
            } elseif ($canonical !== null) {
                $usedCanonicalNumbers[$canonical] = (int) $row->id;
            }

            if ($normalizedName !== '' && isset($usedNormalizedNames[$normalizedName]) && $duplicateOfId === null) {
                $duplicateOfId = $usedNormalizedNames[$normalizedName];
                $duplicateFlag = true;
                $duplicateNotes = 'Historical normalized company name match detected during migration backfill.';
            } elseif ($normalizedName !== '') {
                $usedNormalizedNames[$normalizedName] = (int) $row->id;
            }

            DB::table('companies')
                ->where('id', $row->id)
                ->update([
                    'verification_status' => 'verified',
                    'canonical_registration_number' => $canonical,
                    'normalized_name' => $normalizedName !== '' ? $normalizedName : null,
                    'core_normalized_name' => $coreName !== '' ? $coreName : null,
                    'submission_source' => 'historical',
                    'duplicate_of_company_id' => $duplicateOfId,
                    'duplicate_review_flag' => $duplicateFlag,
                    'duplicate_review_notes' => $duplicateNotes,
                    'verified_at' => $row->created_at ?? now(),
                ]);
        }

        Schema::table('registrations', function (Blueprint $table): void {
            if (! Schema::hasColumn('registrations', 'company_snapshot')) {
                $table->json('company_snapshot')
                    ->nullable()
                    ->after('company_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table): void {
            if (Schema::hasColumn('registrations', 'company_snapshot')) {
                $table->dropColumn('company_snapshot');
            }
        });

        Schema::table('companies', function (Blueprint $table): void {
            if (Schema::hasColumn('companies', 'duplicate_of_company_id')) {
                $table->dropForeign(['duplicate_of_company_id']);
            }

            if (Schema::hasColumn('companies', 'verified_by')) {
                $table->dropForeign(['verified_by']);
            }

            $columnsToDrop = array_values(array_filter([
                'verification_status',
                'canonical_registration_number',
                'normalized_name',
                'core_normalized_name',
                'submission_source',
                'duplicate_of_company_id',
                'duplicate_review_flag',
                'duplicate_review_notes',
                'verified_at',
                'verified_by',
                'rejection_reason',
                'correction_notes',
            ], fn (string $column): bool => Schema::hasColumn('companies', $column)));

            if ($columnsToDrop !== []) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
