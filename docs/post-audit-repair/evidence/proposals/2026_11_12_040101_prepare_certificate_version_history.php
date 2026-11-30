<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->requireDisposableProposalDatabase();
        if (DB::table('certificates')->whereColumn('id', 'previous_certificate_id')->exists()) {
            throw new LogicException('Historical certificate self-links require a separately approved investigation.');
        }
        Schema::table('certificates', function (Blueprint $table): void {
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_current')->default(true);
            $table->uuid('reissue_request_id')->nullable()->unique('certificates_reissue_request_unique');
            $table->unsignedBigInteger('current_attendee_id')->nullable()
                ->storedAs('CASE WHEN is_current = 1 THEN registration_participant_id ELSE NULL END');
            $table->index('registration_participant_id', 'certificates_attendee_history_index');
            $table->unique(['registration_participant_id', 'version'], 'certificates_attendee_version_unique');
            $table->unique('current_attendee_id', 'certificates_one_current_unique');
            $table->unique('previous_certificate_id', 'certificates_one_successor_unique');
        });
        Schema::table('certificates', function (Blueprint $table): void {
            $table->dropUnique('certificates_registration_participant_id_unique');
        });
    }

    public function down(): void
    {
        $this->requireDisposableProposalDatabase();
        if (DB::table('certificates')->select('registration_participant_id')->groupBy('registration_participant_id')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new LogicException('Rollback would lose certificate versions. Restore a verified backup or forward-fix instead.');
        }
        Schema::table('certificates', function (Blueprint $table): void {
            $table->unique('registration_participant_id', 'certificates_registration_participant_id_unique');
            $table->dropUnique('certificates_one_current_unique');
            $table->dropUnique('certificates_one_successor_unique');
            $table->dropUnique('certificates_attendee_version_unique');
            $table->dropUnique('certificates_reissue_request_unique');
            $table->dropIndex('certificates_attendee_history_index');
        });
        Schema::table('certificates', function (Blueprint $table): void {
            $table->dropColumn(['current_attendee_id', 'is_current', 'version', 'reissue_request_id']);
        });
    }

    private function requireDisposableProposalDatabase(): void
    {
        if (DB::connection()->getDatabaseName() !== 'company_training_stage1_versioning_testing') {
            throw new LogicException('Inactive proposal: only the disposable versioning database is authorized.');
        }
    }
};
