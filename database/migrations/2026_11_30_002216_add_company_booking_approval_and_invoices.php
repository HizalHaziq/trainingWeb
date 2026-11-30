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
        Schema::table('registrations', function (Blueprint $table): void {
            $table->boolean('company_approval_required')->default(false);
        });

        Schema::table('company_coordinators', function (Blueprint $table): void {
            $table->json('booking_permissions')->nullable();
        });

        Schema::create('company_invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('registration_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('payment_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('number', 40)->unique();
            $table->string('status', 16);
            $table->unsignedSmallInteger('quantity');
            $table->unsignedInteger('unit_cents');
            $table->unsignedInteger('total_cents');
            $table->char('currency', 3);
            $table->json('billing_snapshot');
            $table->string('training_title');
            $table->timestamp('session_starts_at');
            $table->timestamp('issued_at');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('company_invoices');
        Schema::table('company_coordinators', function (Blueprint $table): void {
            $table->dropColumn('booking_permissions');
        });
        Schema::table('registrations', function (Blueprint $table): void {
            $table->dropColumn('company_approval_required');
        });
    }
};
