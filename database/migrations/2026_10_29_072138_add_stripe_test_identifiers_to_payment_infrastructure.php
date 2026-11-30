<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->string('checkout_session_id')->nullable()->unique();
            $table->string('payment_intent_id')->nullable()->unique();
            $table->timestamp('provider_created_at')->nullable();
            $table->timestamp('provider_updated_at')->nullable();
        });
        Schema::table('payment_attempts', function (Blueprint $table): void {
            $table->string('checkout_session_id')->nullable()->unique();
            $table->string('payment_intent_id')->nullable()->index();
            $table->timestamp('provider_expires_at')->nullable();
        });
        Schema::table('payment_webhook_events', function (Blueprint $table): void {
            $table->string('provider_event_id')->nullable();
            $table->unique(['provider', 'provider_event_id']);
        });
        Schema::table('refunds', function (Blueprint $table): void {
            $table->string('provider_status', 32)->nullable();
            $table->timestamp('provider_updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('refunds', fn (Blueprint $table) => $table->dropColumn(['provider_status', 'provider_updated_at']));
        Schema::table('payment_webhook_events', function (Blueprint $table): void {
            $table->dropUnique(['provider', 'provider_event_id']);
            $table->dropColumn('provider_event_id');
        });
        Schema::table('payment_attempts', function (Blueprint $table): void {
            $table->dropUnique(['checkout_session_id']);
            $table->dropIndex(['payment_intent_id']);
            $table->dropColumn(['checkout_session_id', 'payment_intent_id', 'provider_expires_at']);
        });
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropUnique(['checkout_session_id']);
            $table->dropUnique(['payment_intent_id']);
            $table->dropColumn(['checkout_session_id', 'payment_intent_id', 'provider_created_at', 'provider_updated_at']);
        });
    }
};
