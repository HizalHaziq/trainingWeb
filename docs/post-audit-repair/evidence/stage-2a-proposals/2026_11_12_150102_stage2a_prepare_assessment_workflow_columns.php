<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Databases explicitly permitted for isolated Stage 2A migration testing.
     *
     * @var array<int, string>
     */
    private const ALLOWED_DISPOSABLE_DATABASES = [
        'company_training_stage2a_testing',
    ];

    public function up(): void
    {
        $this->assertDisposableDatabase();

        Schema::table('training_completion_records', function (Blueprint $table): void {
            if (! Schema::hasColumn('training_completion_records', 'assessment_status')) {
                $table->string('assessment_status', 32)->default('not_required')->after('assessment_passed');
            }
            if (! Schema::hasColumn('training_completion_records', 'assessment_attempt')) {
                $table->unsignedInteger('assessment_attempt')->default(0)->after('assessment_status');
            }
            if (! Schema::hasColumn('training_completion_records', 'assessment_entered_by')) {
                $table->foreignId('assessment_entered_by')->nullable()->after('assessment_attempt')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('training_completion_records', 'assessment_entered_at')) {
                $table->timestamp('assessment_entered_at')->nullable()->after('assessment_entered_by');
            }
            if (! Schema::hasColumn('training_completion_records', 'assessment_approved_by')) {
                $table->foreignId('assessment_approved_by')->nullable()->after('assessment_entered_at')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('training_completion_records', 'assessment_approved_at')) {
                $table->timestamp('assessment_approved_at')->nullable()->after('assessment_approved_by');
            }
        });
    }

    public function down(): void
    {
        $this->assertDisposableDatabase();

        $hasEnteredAssessments = DB::table('training_completion_records')
            ->where(function ($query): void {
                $query->whereNotNull('assessment_entered_at')
                    ->orWhereNotNull('assessment_approved_at')
                    ->orWhere('assessment_attempt', '>', 0);
            })
            ->count();

        if ($hasEnteredAssessments > 0) {
            throw new RuntimeException('Cannot roll back assessment workflow columns while entered assessment history exists.');
        }

        Schema::table('training_completion_records', function (Blueprint $table): void {
            foreach (['assessment_approved_by', 'assessment_entered_by'] as $fkColumn) {
                if (Schema::hasColumn('training_completion_records', $fkColumn)) {
                    $table->dropConstrainedForeignId($fkColumn);
                }
            }
            foreach (['assessment_approved_at', 'assessment_entered_at', 'assessment_attempt', 'assessment_status'] as $column) {
                if (Schema::hasColumn('training_completion_records', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }

    private function assertDisposableDatabase(): void
    {
        $database = DB::connection()->getDatabaseName();
        if (! in_array($database, self::ALLOWED_DISPOSABLE_DATABASES, true)) {
            throw new RuntimeException(
                "Assessment workflow Stage 2A migration requires business & schema approval before running outside disposable databases (active: {$database})."
            );
        }
    }
};
