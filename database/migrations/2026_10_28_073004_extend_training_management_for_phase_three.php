<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('venues', function (Blueprint $table): void {
            $table->string('postal_code', 20)->nullable();
            $table->enum('type', ['physical', 'online'])->default('physical');
            $table->string('contact_name')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone', 32)->nullable();
        });
        Schema::table('instructors', function (Blueprint $table): void {
            $table->string('professional_title')->nullable();
            $table->string('specialization')->nullable();
            $table->string('phone', 32)->nullable();
        });
        Schema::table('training_sessions', function (Blueprint $table): void {
            $table->text('status_note')->nullable();
        });
        DB::statement("ALTER TABLE training_sessions MODIFY status ENUM('draft','scheduled','open','closed','postponed','cancelled','completed') NOT NULL DEFAULT 'scheduled'");
        Schema::create('media_cleanup_candidates', function (Blueprint $table): void {
            $table->id();
            $table->string('disk', 16);
            $table->string('path');
            $table->unsignedInteger('attempts')->default(0);
            $table->string('last_error')->nullable();
            $table->timestamps();
            $table->unique(['disk', 'path']);
        });
    }

    public function down(): void
    {
        if (DB::table('training_sessions')->where('status', 'draft')->exists()) {
            throw new RuntimeException('Resolve draft sessions before rolling back Phase 3; rollback must not expose drafts as scheduled sessions.');
        }
        Schema::dropIfExists('media_cleanup_candidates');
        DB::statement("ALTER TABLE training_sessions MODIFY status ENUM('scheduled','open','closed','postponed','cancelled','completed') NOT NULL DEFAULT 'scheduled'");
        Schema::table('training_sessions', fn (Blueprint $table) => $table->dropColumn('status_note'));
        Schema::table('instructors', fn (Blueprint $table) => $table->dropColumn(['professional_title', 'specialization', 'phone']));
        Schema::table('venues', fn (Blueprint $table) => $table->dropColumn(['postal_code', 'type', 'contact_name', 'contact_email', 'contact_phone']));
    }
};
