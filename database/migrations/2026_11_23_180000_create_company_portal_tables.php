<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('company_coordinators')) {
            Schema::create('company_coordinators', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
                $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
                $table->string('position', 150);
                $table->string('phone', 32)->nullable();
                $table->string('role', 32)->default('primary_coordinator')->index('company_coordinators_role_idx');
                $table->string('status', 32)->default('pending_approval')->index('company_coordinators_status_idx');
                $table->boolean('is_primary')->default(false);
                $table->string('verification_method', 64)->nullable();
                $table->text('verification_notes')->nullable();
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('verified_at')->nullable();
                $table->text('rejection_reason')->nullable();
                $table->boolean('mfa_enabled')->default(false);
                $table->text('mfa_secret')->nullable();
                $table->text('mfa_recovery_codes')->nullable();
                $table->timestamp('mfa_confirmed_at')->nullable();
                $table->timestamp('last_login_at')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'user_id'], 'company_coordinators_company_user_unique');
                $table->index(['company_id', 'status'], 'company_coordinators_company_status_idx');
                $table->index(['user_id', 'status'], 'company_coordinators_user_status_idx');
            });
        }

        if (! Schema::hasTable('company_employees')) {
            Schema::create('company_employees', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
                $table->foreignId('participant_id')->constrained('participants')->restrictOnDelete();
                $table->string('employee_code', 64)->nullable();
                $table->string('department', 120)->nullable();
                $table->string('job_title', 150)->nullable();
                $table->string('work_email', 255)->nullable();
                $table->string('work_phone', 32)->nullable();
                $table->string('status', 32)->default('active')->index('company_employees_status_idx');
                $table->date('started_at')->nullable();
                $table->timestamp('ended_at')->nullable()->index('company_employees_ended_at_idx');
                $table->foreignId('removed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('removal_reason', 500)->nullable();
                $table->foreignId('restored_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('restored_at')->nullable();
                $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['company_id', 'participant_id'], 'company_employees_company_participant_unique');
                $table->index(['company_id', 'status'], 'company_employees_company_status_idx');
                $table->index(['participant_id', 'status'], 'company_employees_participant_status_idx');
            });
        }

        if (! Schema::hasTable('company_recovery_requests')) {
            Schema::create('company_recovery_requests', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
                $table->foreignId('company_coordinator_id')->nullable()->constrained('company_coordinators')->nullOnDelete();
                $table->string('submitted_identifier', 255);
                $table->string('submitted_company_name', 255);
                $table->string('requester_name', 255);
                $table->string('contact_phone', 32)->nullable();
                $table->text('reason');
                $table->string('status', 32)->default('pending')->index('company_recovery_requests_status_idx');
                $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('handled_at')->nullable();
                $table->text('staff_notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('company_recovery_requests');
        Schema::dropIfExists('company_employees');
        Schema::dropIfExists('company_coordinators');
    }
};
