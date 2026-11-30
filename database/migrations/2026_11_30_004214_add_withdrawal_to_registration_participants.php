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
        Schema::table('registration_participants', function (Blueprint $table): void {
            $table->timestamp('withdrawal_requested_at')->nullable();
            $table->string('withdrawal_reason', 500)->nullable();
            $table->timestamp('withdrawal_declined_at')->nullable();
            $table->timestamp('withdrawn_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('registration_participants', function (Blueprint $table): void {
            $table->dropColumn(['withdrawal_requested_at', 'withdrawal_reason', 'withdrawal_declined_at', 'withdrawn_at']);
        });
    }
};
