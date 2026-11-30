<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Certificate Sequences (atomic sequence generator per year)
        Schema::create('certificate_sequences', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('current_number')->default(0);
            $table->timestamps();
        });

        // 2. Training Completion Records
        Schema::create('training_completion_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_session_id')->constrained('training_sessions')->cascadeOnDelete();
            $table->foreignId('registration_participant_id')->unique()->constrained('registration_participants')->cascadeOnDelete();
            $table->string('status', 32)->default('not_started'); // not_started, in_progress, awaiting_review, completed, not_completed, failed_assessment, exempted
            $table->decimal('attendance_percentage', 5, 2)->default(0.00);
            $table->decimal('assessment_score', 5, 2)->nullable();
            $table->boolean('assessment_passed')->default(false);
            $table->boolean('financial_cleared')->default(false);
            $table->string('clearance_type', 50)->nullable(); // company_invoiced, fee_waived, hrdf_grant, manual_clearance, self_paid
            $table->boolean('is_eligible_for_certificate')->default(false);
            $table->text('eligibility_notes')->nullable();
            $table->text('exception_reason')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->boolean('is_locked')->default(false);
            $table->timestamp('locked_at')->nullable();
            $table->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reopened_at')->nullable();
            $table->foreignId('reopened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reopen_reason')->nullable();
            $table->timestamps();

            $table->index(['training_session_id', 'status']);
        });

        // 3. Extend Certificates Table
        Schema::table('certificates', function (Blueprint $table) {
            $table->foreignId('training_completion_record_id')->nullable()->constrained('training_completion_records')->nullOnDelete();
            $table->foreignId('training_session_id')->nullable()->constrained('training_sessions')->cascadeOnDelete();
            $table->foreignId('training_id')->nullable()->constrained('trainings')->cascadeOnDelete();
            $table->foreignId('participant_id')->nullable()->constrained('participants')->cascadeOnDelete();
            $table->string('status', 32)->default('valid'); // valid, revoked, expired
            $table->timestamp('expires_at')->nullable();
            $table->foreignId('previous_certificate_id')->nullable()->constrained('certificates')->nullOnDelete();
            $table->text('reissue_reason')->nullable();
            $table->foreignId('reissued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reissued_at')->nullable();
            $table->json('snapshot')->nullable();
            $table->unsignedInteger('download_count')->default(0);
            $table->timestamp('last_downloaded_at')->nullable();

            $table->index(['status', 'expires_at']);
        });

        // 4. Training Evaluations Table
        Schema::create('training_evaluations', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique();
            $table->foreignId('training_session_id')->constrained('training_sessions')->cascadeOnDelete();
            $table->foreignId('registration_participant_id')->unique()->constrained('registration_participants')->cascadeOnDelete();
            $table->unsignedTinyInteger('overall_rating')->default(5);
            $table->unsignedTinyInteger('trainer_rating')->default(5);
            $table->unsignedTinyInteger('content_rating')->default(5);
            $table->unsignedTinyInteger('materials_rating')->default(5);
            $table->unsignedTinyInteger('facilities_rating')->default(5);
            $table->unsignedTinyInteger('organization_rating')->default(5);
            $table->unsignedTinyInteger('usefulness_rating')->default(5);
            $table->text('feedback_text')->nullable();
            $table->text('suggestions_text')->nullable();
            $table->boolean('is_anonymous')->default(false);
            $table->timestamp('submitted_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();

            $table->index(['training_session_id', 'submitted_at']);
        });

        // 5. Extend Trainings Table
        Schema::table('trainings', function (Blueprint $table) {
            $table->decimal('min_attendance_percentage', 5, 2)->default(80.00);
            $table->boolean('has_assessment')->default(false);
            $table->decimal('passing_score', 5, 2)->nullable();
            $table->unsignedSmallInteger('certificate_validity_months')->nullable();
            $table->string('signatory_name')->nullable();
            $table->string('signatory_title')->nullable();
            $table->string('certificate_heading')->nullable();
        });

        // 6. Extend Training Sessions Table
        Schema::table('training_sessions', function (Blueprint $table) {
            $table->boolean('evaluation_required')->default(false);
            $table->timestamp('completion_finalized_at')->nullable();
            $table->foreignId('completion_finalized_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('training_sessions', function (Blueprint $table) {
            $table->dropForeign(['completion_finalized_by']);
            $table->dropColumn(['evaluation_required', 'completion_finalized_at', 'completion_finalized_by']);
        });

        Schema::table('trainings', function (Blueprint $table) {
            $table->dropColumn([
                'min_attendance_percentage',
                'has_assessment',
                'passing_score',
                'certificate_validity_months',
                'signatory_name',
                'signatory_title',
                'certificate_heading',
            ]);
        });

        Schema::dropIfExists('training_evaluations');

        Schema::table('certificates', function (Blueprint $table) {
            $table->dropForeign(['training_completion_record_id']);
            $table->dropForeign(['training_session_id']);
            $table->dropForeign(['training_id']);
            $table->dropForeign(['participant_id']);
            $table->dropForeign(['previous_certificate_id']);
            $table->dropForeign(['reissued_by']);
            $table->dropColumn([
                'training_completion_record_id',
                'training_session_id',
                'training_id',
                'participant_id',
                'status',
                'expires_at',
                'previous_certificate_id',
                'reissue_reason',
                'reissued_by',
                'reissued_at',
                'snapshot',
                'download_count',
                'last_downloaded_at',
            ]);
        });

        Schema::dropIfExists('training_completion_records');
        Schema::dropIfExists('certificate_sequences');
    }
};
