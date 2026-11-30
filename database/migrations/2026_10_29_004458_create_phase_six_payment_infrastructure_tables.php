<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Extend payments table
        Schema::table('payments', function (Blueprint $table) {
            $table->string('provider_bill_id')->nullable()->after('provider_payment_id');
            $table->string('provider_transaction_id')->nullable()->after('provider_bill_id');
            $table->unsignedInteger('paid_amount_cents')->default(0)->after('amount_cents');
            $table->string('payment_method', 32)->nullable()->after('currency');
            $table->text('bill_url')->nullable()->after('payment_method');
            $table->string('environment', 32)->default('sandbox')->after('bill_url');
            $table->text('failure_reason')->nullable()->after('status');
            $table->string('reconciliation_status', 32)->default('unreconciled')->after('failure_reason');
            $table->timestamp('reconciled_at')->nullable()->after('reconciliation_status');
            $table->json('metadata')->nullable()->after('reconciled_at');

            $table->index(['provider', 'provider_bill_id']);
            $table->index(['provider_transaction_id']);
            $table->index(['environment', 'status']);
            $table->index(['reconciliation_status']);
        });

        // 2. Create payment_attempts table
        Schema::create('payment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference', 40)->unique();
            $table->string('provider', 32)->default('billplz');
            $table->string('bill_id')->nullable()->index();
            $table->text('bill_url')->nullable();
            $table->unsignedInteger('amount_cents');
            $table->char('currency', 3)->default('MYR');
            $table->string('status', 32)->default('initiated'); // initiated, pending, paid, failed, expired, cancelled
            $table->string('environment', 32)->default('sandbox');
            $table->text('error_message')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['registration_id', 'status']);
            $table->index(['provider', 'bill_id']);
            $table->index(['environment', 'status']);
        });

        // 3. Create payment_webhook_events table
        Schema::create('payment_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 32);
            $table->string('provider_bill_id')->nullable()->index();
            $table->string('event_type', 64)->default('bill.callback');
            $table->json('payload');
            $table->mediumText('raw_body')->nullable();
            $table->string('signature')->nullable();
            $table->boolean('signature_valid')->default(false);
            $table->boolean('processed')->default(false);
            $table->text('processing_error')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['provider', 'processed']);
            $table->index(['provider', 'provider_bill_id']);
        });

        // 4. Extend refunds table
        Schema::table('refunds', function (Blueprint $table) {
            $table->string('bank_code', 32)->nullable()->after('reason');
            $table->string('bank_account_number', 64)->nullable()->after('bank_code');
            $table->string('payee_name')->nullable()->after('bank_account_number');
            $table->string('provider_refund_id')->nullable()->after('payee_name');
            $table->timestamp('disbursed_at')->nullable()->after('provider_refund_id');
            $table->foreignId('disbursed_by')->nullable()->constrained('users')->nullOnDelete()->after('disbursed_at');
            $table->text('staff_notes')->nullable()->after('disbursed_by');
        });
        DB::statement("ALTER TABLE refunds MODIFY COLUMN status ENUM('pending', 'approved', 'succeeded', 'failed', 'rejected') NOT NULL DEFAULT 'pending'");

        // 5. Extend receipts table
        Schema::table('receipts', function (Blueprint $table) {
            $table->foreignId('registration_id')->nullable()->constrained()->nullOnDelete()->after('payment_id');
            $table->boolean('is_sandbox')->default(true)->after('file_path');
            $table->unsignedInteger('subtotal_cents')->default(0)->after('is_sandbox');
            $table->unsignedInteger('tax_cents')->default(0)->after('subtotal_cents');
            $table->unsignedInteger('total_cents')->default(0)->after('tax_cents');
            $table->json('metadata')->nullable()->after('total_cents');
        });

        // 6. Extend registrations table with resolution fields
        Schema::table('registrations', function (Blueprint $table) {
            $table->boolean('resolution_required')->default(false)->after('status');
            $table->string('resolution_reason')->nullable()->after('resolution_required');
            $table->text('resolution_notes')->nullable()->after('resolution_reason');
            $table->timestamp('resolved_at')->nullable()->after('resolution_notes');
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete()->after('resolved_at');

            $table->index(['resolution_required']);
        });
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropForeign(['resolved_by']);
            $table->dropIndex(['resolution_required']);
            $table->dropColumn(['resolution_required', 'resolution_reason', 'resolution_notes', 'resolved_at', 'resolved_by']);
        });

        Schema::table('receipts', function (Blueprint $table) {
            $table->dropForeign(['registration_id']);
            $table->dropColumn(['registration_id', 'is_sandbox', 'subtotal_cents', 'tax_cents', 'total_cents', 'metadata']);
        });

        Schema::table('refunds', function (Blueprint $table) {
            $table->dropForeign(['disbursed_by']);
            $table->dropColumn(['bank_code', 'bank_account_number', 'payee_name', 'provider_refund_id', 'disbursed_at', 'disbursed_by', 'staff_notes']);
        });

        Schema::dropIfExists('payment_webhook_events');
        Schema::dropIfExists('payment_attempts');

        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['provider', 'provider_bill_id']);
            $table->dropIndex(['provider_transaction_id']);
            $table->dropIndex(['environment', 'status']);
            $table->dropIndex(['reconciliation_status']);
            $table->dropColumn([
                'provider_bill_id',
                'provider_transaction_id',
                'paid_amount_cents',
                'payment_method',
                'bill_url',
                'environment',
                'failure_reason',
                'reconciliation_status',
                'reconciled_at',
                'metadata',
            ]);
        });
    }
};
