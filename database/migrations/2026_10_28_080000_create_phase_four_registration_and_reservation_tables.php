<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('contact_person')->nullable()->after('billing_email');
        });

        Schema::table('participants', function (Blueprint $table) {
            $table->string('id_number')->nullable()->after('phone');
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->string('idempotency_key', 64)->nullable()->unique()->after('reference');
            $table->text('rejection_reason')->nullable()->after('cancellation_reason');
            $table->text('admin_notes')->nullable()->after('rejection_reason');
        });

        DB::statement("ALTER TABLE registrations MODIFY status ENUM('pending', 'awaiting_payment', 'awaiting_approval', 'confirmed', 'rejected', 'cancelled', 'completed') NOT NULL DEFAULT 'pending'");

        Schema::create('seat_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained()->cascadeOnDelete();
            $table->foreignId('training_session_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('seat_count');
            $table->enum('status', ['held', 'committed', 'released', 'expired'])->default('held');
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('committed_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->text('release_reason')->nullable();
            $table->timestamps();
            $table->index(['training_session_id', 'status']);
        });

        DB::statement('ALTER TABLE seat_reservations ADD CONSTRAINT seat_reservations_positive_seats CHECK (seat_count > 0)');

        Schema::create('registration_verification_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('email')->index();
            $table->string('token', 64)->unique();
            $table->timestamp('expires_at')->index();
            $table->timestamp('used_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('registration_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->text('reason')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('notification_outbox', function (Blueprint $table) {
            $table->id();
            $table->string('recipient_email')->index();
            $table->string('notification_type', 64);
            $table->string('subject');
            $table->json('payload');
            $table->enum('status', ['pending', 'sent', 'failed'])->default('pending')->index();
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamps();
        });

        // Ensure existing registrations have a seat reservation record
        $existingRegistrations = DB::table('registrations')->get();
        foreach ($existingRegistrations as $reg) {
            DB::table('seat_reservations')->insertOrIgnore([
                'registration_id' => $reg->id,
                'training_session_id' => $reg->training_session_id,
                'seat_count' => $reg->seat_count,
                'status' => in_array($reg->status, ['confirmed', 'completed'], true) ? 'committed' : (in_array($reg->status, ['cancelled', 'rejected'], true) ? 'released' : 'held'),
                'expires_at' => $reg->reservation_expires_at,
                'committed_at' => in_array($reg->status, ['confirmed', 'completed'], true) ? $reg->created_at : null,
                'created_at' => $reg->created_at,
                'updated_at' => $reg->updated_at,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_outbox');
        Schema::dropIfExists('registration_status_histories');
        Schema::dropIfExists('registration_verification_tokens');
        Schema::dropIfExists('seat_reservations');

        DB::statement("ALTER TABLE registrations MODIFY status ENUM('pending', 'awaiting_payment', 'awaiting_approval', 'confirmed', 'cancelled', 'completed') NOT NULL DEFAULT 'pending'");

        Schema::table('registrations', function (Blueprint $table) {
            $table->dropColumn(['idempotency_key', 'rejection_reason', 'admin_notes']);
        });

        Schema::table('participants', function (Blueprint $table) {
            $table->dropColumn('id_number');
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('contact_person');
        });
    }
};
