<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table): void {
            if (! Schema::hasColumn('certificates', 'source_type')) {
                $table->string('source_type', 32)
                    ->default('system_generated')
                    ->after('file_path')
                    ->index('certificates_source_type_idx');
            }

            if (! Schema::hasColumn('certificates', 'uploaded_by')) {
                $table->foreignId('uploaded_by')
                    ->nullable()
                    ->after('source_type')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('certificates', 'uploaded_at')) {
                $table->timestamp('uploaded_at')
                    ->nullable()
                    ->after('uploaded_by');
            }

            if (! Schema::hasColumn('certificates', 'original_filename')) {
                $table->string('original_filename', 255)
                    ->nullable()
                    ->after('uploaded_at');
            }

            if (! Schema::hasColumn('certificates', 'file_sha256')) {
                $table->string('file_sha256', 64)
                    ->nullable()
                    ->after('original_filename');
            }

            if (! Schema::hasColumn('certificates', 'file_size_bytes')) {
                $table->unsignedBigInteger('file_size_bytes')
                    ->nullable()
                    ->after('file_sha256');
            }

            if (! Schema::hasColumn('certificates', 'malware_scan_status')) {
                $table->string('malware_scan_status', 32)
                    ->nullable()
                    ->after('file_size_bytes');
            }

            if (! Schema::hasColumn('certificates', 'manual_notes')) {
                $table->text('manual_notes')
                    ->nullable()
                    ->after('malware_scan_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table): void {
            if (Schema::hasColumn('certificates', 'uploaded_by')) {
                $table->dropForeign(['uploaded_by']);
            }

            $columnsToDrop = array_values(array_filter([
                'source_type',
                'uploaded_by',
                'uploaded_at',
                'original_filename',
                'file_sha256',
                'file_size_bytes',
                'malware_scan_status',
                'manual_notes',
            ], fn (string $column): bool => Schema::hasColumn('certificates', $column)));

            if ($columnsToDrop !== []) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
