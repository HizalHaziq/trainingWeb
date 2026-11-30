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
        // 1. Extend attendance_records
        Schema::table('attendance_records', function (Blueprint $table) {
            $table->foreignId('training_session_id')->nullable()->after('id')->constrained('training_sessions')->cascadeOnDelete();
            $table->string('status', 32)->default('present')->change();
            $table->string('check_in_method', 32)->default('manual')->after('status');
            $table->timestamp('checked_in_at')->nullable()->after('recorded_at');
            $table->text('notes')->nullable()->after('checked_in_at');
            $table->boolean('is_locked')->default(false)->after('notes');
            $table->text('override_reason')->nullable()->after('is_locked');
        });

        // 2. Create attendance_histories
        Schema::create('attendance_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_record_id')->constrained('attendance_records')->cascadeOnDelete();
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->text('reason')->nullable();
            $table->foreignId('changed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        // 3. Create participant_checkin_tokens
        Schema::create('participant_checkin_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_participant_id')->constrained('registration_participants')->cascadeOnDelete();
            $table->foreignId('training_session_id')->constrained('training_sessions')->cascadeOnDelete();
            $table->string('token', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->foreignId('used_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['training_session_id', 'token']);
        });

        // 4. Extend training_sessions with attendance locking metadata
        Schema::table('training_sessions', function (Blueprint $table) {
            $table->timestamp('attendance_locked_at')->nullable()->after('status_note');
            $table->foreignId('attendance_locked_by')->nullable()->after('attendance_locked_at')->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('training_sessions', function (Blueprint $table) {
            $table->dropForeign(['attendance_locked_by']);
            $table->dropColumn(['attendance_locked_at', 'attendance_locked_by']);
        });

        Schema::dropIfExists('participant_checkin_tokens');
        Schema::dropIfExists('attendance_histories');

        Schema::table('attendance_records', function (Blueprint $table) {
            $table->dropForeign(['training_session_id']);
            $table->dropColumn([
                'training_session_id',
                'check_in_method',
                'checked_in_at',
                'notes',
                'is_locked',
                'override_reason',
            ]);
            $table->enum('status', ['present', 'absent', 'partial'])->default('present')->change();
        });
    }
};
