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
        'company_training_stage1_versioning_testing',
    ];

    public function up(): void
    {
        $this->assertDisposableDatabase();

        $duplicateParticipants = DB::table('certificates')
            ->select('registration_participant_id')
            ->groupBy('registration_participant_id')
            ->havingRaw('COUNT(*) > 1')
            ->count();

        if ($duplicateParticipants > 0) {
            throw new RuntimeException('Cannot prepare certificate version history while duplicate attendee rows already exist.');
        }

        Schema::table('certificates', function (Blueprint $table): void {
            if (! Schema::hasColumn('certificates', 'version')) {
                $table->unsignedInteger('version')->default(1)->after('registration_participant_id');
            }
            if (! Schema::hasColumn('certificates', 'is_current')) {
                $table->boolean('is_current')->default(true)->after('version');
            }
            if (! Schema::hasColumn('certificates', 'reissue_request_id')) {
                $table->char('reissue_request_id', 36)->nullable()->after('reissued_at');
            }
            if (! Schema::hasColumn('certificates', 'superseded_at')) {
                $table->timestamp('superseded_at')->nullable()->after('reissue_request_id');
            }
            if (! Schema::hasColumn('certificates', 'superseded_by')) {
                $table->foreignId('superseded_by')->nullable()->after('superseded_at')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('certificates', 'superseded_by_certificate_id')) {
                $table->foreignId('superseded_by_certificate_id')->nullable()->after('superseded_by')->constrained('certificates')->nullOnDelete();
            }
        });

        if (! Schema::hasColumn('certificates', 'current_attendee_id')) {
            DB::statement(
                'ALTER TABLE certificates ADD COLUMN current_attendee_id BIGINT UNSIGNED '
                .'GENERATED ALWAYS AS (CASE WHEN is_current = 1 THEN registration_participant_id ELSE NULL END) STORED '
                .'AFTER registration_participant_id'
            );
        }

        // Create replacement indexes BEFORE dropping certificates_registration_participant_id_unique so InnoDB FKs keep a valid index.
        $this->ensureIndex('certificates', 'certificates_attendee_history_index', function (Blueprint $table): void {
            $table->index(['registration_participant_id', 'version', 'id'], 'certificates_attendee_history_index');
        });
        $this->ensureIndex('certificates', 'certificates_attendee_current_index', function (Blueprint $table): void {
            $table->index(['registration_participant_id', 'is_current', 'status'], 'certificates_attendee_current_index');
        });
        $this->ensureIndex('certificates', 'certificates_current_attendee_unique', function (Blueprint $table): void {
            $table->unique('current_attendee_id', 'certificates_current_attendee_unique');
        });
        $this->ensureIndex('certificates', 'certificates_reissue_request_id_unique', function (Blueprint $table): void {
            $table->unique('reissue_request_id', 'certificates_reissue_request_id_unique');
        });
        // Prevent branched chains (one v1 producing two v2s) at storage engine level while allowing multiple NULLs.
        $this->ensureIndex('certificates', 'certificates_previous_certificate_id_unique', function (Blueprint $table): void {
            $table->unique('previous_certificate_id', 'certificates_previous_certificate_id_unique');
        });
        $this->ensureIndex('certificates', 'certificates_superseded_by_certificate_id_unique', function (Blueprint $table): void {
            $table->unique('superseded_by_certificate_id', 'certificates_superseded_by_certificate_id_unique');
        });

        if ($this->indexExists('certificates', 'certificates_registration_participant_id_unique')) {
            Schema::table('certificates', function (Blueprint $table): void {
                $table->dropUnique('certificates_registration_participant_id_unique');
            });
        }

        // Enforce positive version numbers (note: MySQL 8.4 disallows CHECK on columns with FK referential actions).
        $this->ensureCheckConstraint('certificates', 'chk_certificates_version_positive', 'version >= 1');
    }

    public function down(): void
    {
        $this->assertDisposableDatabase();

        $multiVersionAttendees = DB::table('certificates')
            ->select('registration_participant_id')
            ->groupBy('registration_participant_id')
            ->havingRaw('COUNT(*) > 1')
            ->count();

        $linkedVersions = DB::table('certificates')
            ->where(function ($query): void {
                $query->where('version', '>', 1)
                    ->orWhereNotNull('previous_certificate_id')
                    ->orWhereNotNull('superseded_by_certificate_id');
            })
            ->count();

        if ($multiVersionAttendees > 0 || $linkedVersions > 0) {
            throw new RuntimeException('Cannot roll back certificate versioning after versioned or linked certificate history exists.');
        }

        $this->dropCheckConstraintIfExists('certificates', 'chk_certificates_version_positive');

        if (! $this->indexExists('certificates', 'certificates_registration_participant_id_unique')) {
            Schema::table('certificates', function (Blueprint $table): void {
                $table->unique('registration_participant_id', 'certificates_registration_participant_id_unique');
            });
        }

        // Drop foreign keys BEFORE dropping supporting indexes.
        Schema::table('certificates', function (Blueprint $table): void {
            if (Schema::hasColumn('certificates', 'superseded_by_certificate_id')) {
                $table->dropConstrainedForeignId('superseded_by_certificate_id');
            }
            if (Schema::hasColumn('certificates', 'superseded_by')) {
                $table->dropConstrainedForeignId('superseded_by');
            }
        });

        foreach ([
            'certificates_superseded_by_certificate_id_unique',
            'certificates_previous_certificate_id_unique',
            'certificates_reissue_request_id_unique',
            'certificates_current_attendee_unique',
            'certificates_attendee_current_index',
            'certificates_attendee_history_index',
        ] as $index) {
            if ($this->indexExists('certificates', $index)) {
                Schema::table('certificates', function (Blueprint $table) use ($index): void {
                    $table->dropIndex($index);
                });
            }
        }

        Schema::table('certificates', function (Blueprint $table): void {
            foreach (['superseded_at', 'reissue_request_id', 'current_attendee_id', 'is_current', 'version'] as $column) {
                if (Schema::hasColumn('certificates', $column)) {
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
                "Certificate versioning Stage 2A migration requires explicit approval before running outside disposable databases (active: {$database})."
            );
        }
    }

    private function indexExists(string $table, string $index): bool
    {
        return count(DB::select('SHOW INDEX FROM `'.$table.'` WHERE Key_name = ?', [$index])) > 0;
    }

    private function ensureIndex(string $table, string $index, callable $callback): void
    {
        if (! $this->indexExists($table, $index)) {
            Schema::table($table, $callback);
        }
    }

    private function ensureCheckConstraint(string $table, string $name, string $expression): void
    {
        $database = DB::connection()->getDatabaseName();
        $exists = DB::selectOne(
            'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = ?',
            [$database, $table, $name, 'CHECK']
        );

        if (! $exists) {
            DB::statement("ALTER TABLE `{$table}` ADD CONSTRAINT `{$name}` CHECK ({$expression})");
        }
    }

    private function dropCheckConstraintIfExists(string $table, string $name): void
    {
        $database = DB::connection()->getDatabaseName();
        $exists = DB::selectOne(
            'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = ?',
            [$database, $table, $name, 'CHECK']
        );

        if ($exists) {
            DB::statement("ALTER TABLE `{$table}` DROP CHECK `{$name}`");
        }
    }
};
