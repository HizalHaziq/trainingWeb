<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('training_session_id')->constrained()->restrictOnDelete();
            $table->foreignId('company_id')->nullable()->constrained()->restrictOnDelete();
            $table->enum('sponsorship', ['self', 'company'])->default('self');
            $table->enum('status', ['pending', 'awaiting_payment', 'awaiting_approval', 'confirmed', 'cancelled', 'completed'])->default('pending');
            $table->unsignedInteger('seat_count')->default(1);
            $table->unsignedInteger('total_cents');
            $table->char('currency', 3)->default('MYR');
            $table->string('terms_version');
            $table->timestamp('terms_accepted_at');
            $table->timestamp('reservation_expires_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamps();
            $table->index(['training_session_id', 'status']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('registration_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained()->restrictOnDelete();
            $table->foreignId('participant_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('fee_cents');
            $table->timestamps();
            $table->unique(['registration_id', 'participant_id']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->foreignId('registration_id')->constrained()->restrictOnDelete();
            $table->string('provider', 32)->default('simulated');
            $table->string('merchant_reference')->nullable();
            $table->string('provider_payment_id')->nullable();
            $table->uuid('idempotency_key')->unique();
            $table->unsignedInteger('amount_cents');
            $table->char('currency', 3)->default('MYR');
            $table->enum('status', ['pending', 'succeeded', 'failed', 'cancelled', 'refunded'])->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->unique(['provider', 'provider_payment_id']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->string('provider', 32);
            $table->string('provider_event_id');
            $table->string('type', 64);
            $table->unsignedInteger('amount_cents');
            $table->char('currency', 3)->default('MYR');
            $table->char('payload_hash', 64);
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->unique(['provider', 'provider_event_id']);
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->foreignId('authorized_by')->constrained('users')->restrictOnDelete();
            $table->string('reference', 40)->unique();
            $table->uuid('idempotency_key')->unique();
            $table->unsignedInteger('amount_cents');
            $table->enum('status', ['pending', 'succeeded', 'failed'])->default('pending');
            $table->text('reason');
            $table->timestamps();
        });

        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->unique()->constrained()->restrictOnDelete();
            $table->string('number', 40)->unique();
            $table->string('file_path')->nullable();
            $table->timestamp('issued_at');
            $table->timestamps();
        });

        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_participant_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->enum('status', ['present', 'absent', 'partial']);
            $table->timestamp('recorded_at');
            $table->timestamps();
        });

        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_participant_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('approved_by')->constrained('users')->restrictOnDelete();
            $table->string('number', 40)->unique();
            $table->uuid('verification_token')->unique();
            $table->string('file_path')->nullable();
            $table->timestamp('issued_at');
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('revocation_reason')->nullable();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE registrations ADD CONSTRAINT registrations_positive_seats CHECK (seat_count > 0), ADD CONSTRAINT registrations_company_sponsorship CHECK (sponsorship != \'company\' OR company_id IS NOT NULL)');
        DB::statement('ALTER TABLE refunds ADD CONSTRAINT refunds_positive_amount CHECK (amount_cents > 0)');
    }

    public function down(): void
    {
        foreach (['certificates', 'attendance_records', 'receipts', 'refunds', 'payment_transactions', 'payments', 'registration_participants', 'registrations'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
