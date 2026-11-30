<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('registration_number')->nullable()->unique();
            $table->string('billing_email')->nullable();
            $table->text('billing_address')->nullable();
            $table->string('phone', 32)->nullable();
            $table->timestamps();
        });

        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->string('full_name')->index();
            $table->string('email')->index();
            $table->string('phone', 32)->nullable();
            $table->string('job_title')->nullable();
            $table->timestamps();
        });

        Schema::create('training_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->string('icon')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('venues', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('address')->nullable();
            $table->string('city')->index();
            $table->string('state')->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('instructors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->text('biography')->nullable();
            $table->string('photo_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('trainings', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('training_category_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('short_description');
            $table->longText('description')->nullable();
            $table->text('objectives')->nullable();
            $table->text('learning_outcomes')->nullable();
            $table->text('target_participants')->nullable();
            $table->text('prerequisites')->nullable();
            $table->unsignedInteger('duration_minutes');
            $table->unsignedInteger('fee_cents');
            $table->unsignedInteger('promotional_fee_cents')->nullable();
            $table->char('currency', 3)->default('MYR');
            $table->string('thumbnail_path')->nullable();
            $table->string('cover_path')->nullable();
            $table->string('brochure_path')->nullable();
            $table->enum('delivery_type', ['physical', 'online', 'hybrid'])->default('physical');
            $table->unsignedInteger('default_capacity')->default(20);
            $table->text('registration_instructions')->nullable();
            $table->enum('status', ['draft', 'published', 'archived'])->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'published_at']);
        });

        Schema::create('training_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('alt_text')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('training_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_id')->constrained()->restrictOnDelete();
            $table->foreignId('venue_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('instructor_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('timezone')->default('Asia/Kuala_Lumpur');
            $table->dateTime('registration_deadline');
            $table->unsignedInteger('capacity');
            $table->unsignedInteger('fee_cents')->nullable();
            $table->text('online_join_details')->nullable();
            $table->enum('status', ['scheduled', 'open', 'closed', 'postponed', 'cancelled', 'completed'])->default('scheduled');
            $table->timestamps();
            $table->index(['status', 'starts_at']);
            $table->index(['training_id', 'starts_at']);
        });

        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('image_path');
            $table->string('alt_text');
            $table->string('cta_label')->nullable();
            $table->string('cta_url')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(false);
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->timestamps();
            $table->index(['is_active', 'sort_order']);
        });

        DB::statement('ALTER TABLE trainings ADD CONSTRAINT trainings_positive_capacity CHECK (default_capacity > 0), ADD CONSTRAINT trainings_positive_duration CHECK (duration_minutes > 0), ADD CONSTRAINT trainings_promotion_valid CHECK (promotional_fee_cents IS NULL OR promotional_fee_cents <= fee_cents)');
        DB::statement('ALTER TABLE training_sessions ADD CONSTRAINT sessions_positive_capacity CHECK (capacity > 0), ADD CONSTRAINT sessions_dates_valid CHECK (ends_at > starts_at), ADD CONSTRAINT sessions_deadline_valid CHECK (registration_deadline <= starts_at)');
        DB::statement('ALTER TABLE banners ADD CONSTRAINT banners_dates_valid CHECK (expires_at IS NULL OR starts_at IS NULL OR expires_at > starts_at)');
    }

    public function down(): void
    {
        foreach (['banners', 'training_sessions', 'training_images', 'trainings', 'instructors', 'venues', 'training_categories', 'participants', 'companies'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
