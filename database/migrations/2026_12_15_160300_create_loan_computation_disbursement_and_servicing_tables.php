<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loan_calculations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_application_id')->constrained('loan_applications')->cascadeOnDelete();
            $table->unsignedInteger('version_no')->default(1);
            $table->decimal('principal_amount', 15, 2);
            $table->decimal('monthly_interest_rate', 8, 6);
            $table->unsignedInteger('tenor_months');
            $table->string('payment_frequency', 30)->default('semi_monthly');
            $table->unsignedInteger('number_of_payments');
            $table->date('loan_date');
            $table->date('first_payment_date');
            $table->decimal('processing_fee_rate', 8, 6)->default(0.05);
            $table->decimal('insurance_dst_allowance_rate', 8, 6)->default(0.01);
            $table->decimal('dst_per_200', 8, 2)->default(1.50);
            $table->decimal('processing_fee', 15, 2);
            $table->decimal('dst_amount', 15, 2);
            $table->decimal('insurance_fee', 15, 2);
            $table->decimal('total_deductions', 15, 2);
            $table->decimal('net_proceeds', 15, 2);
            $table->decimal('total_interest', 15, 2);
            $table->decimal('total_payable', 15, 2);
            $table->decimal('regular_installment', 15, 2);
            $table->json('schedule_snapshot');
            $table->string('config_status', 40)->default('reconciliation_fixture');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('loan_accounts', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('account_no', 40)->unique();
            $table->foreignId('loan_application_id')->unique()->constrained('loan_applications')->restrictOnDelete();
            $table->foreignId('primary_client_id')->constrained('clients')->restrictOnDelete();
            $table->decimal('principal_amount', 15, 2);
            $table->decimal('total_interest', 15, 2);
            $table->decimal('total_payable', 15, 2);
            $table->decimal('principal_outstanding', 15, 2);
            $table->decimal('interest_outstanding', 15, 2);
            $table->decimal('total_receivable_outstanding', 15, 2);
            $table->decimal('monthly_interest_rate', 8, 6);
            $table->unsignedInteger('tenor_months');
            $table->string('payment_frequency', 30);
            $table->date('loan_date');
            $table->date('first_payment_date');
            $table->date('maturity_date')->nullable();
            $table->string('operational_status', 30)->default('pending_disbursement');
            $table->unsignedInteger('days_past_due')->default(0);
            $table->foreignId('booked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('booked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('loan_installments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_account_id')->constrained('loan_accounts')->cascadeOnDelete();
            $table->unsignedInteger('installment_no');
            $table->date('due_date');
            $table->decimal('principal_due', 15, 2);
            $table->decimal('interest_due', 15, 2);
            $table->decimal('total_due', 15, 2);
            $table->decimal('principal_paid', 15, 2)->default(0);
            $table->decimal('interest_paid', 15, 2)->default(0);
            $table->string('status', 30)->default('scheduled'); // scheduled | due | paid | partially_paid | overdue | extended
            $table->timestamps();

            $table->unique(['loan_account_id', 'installment_no'], 'loan_inst_unique');
        });

        Schema::create('disbursement_requests', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('request_no', 40)->unique();
            $table->foreignId('loan_application_id')->constrained('loan_applications')->restrictOnDelete();
            $table->foreignId('loan_account_id')->nullable()->constrained('loan_accounts')->nullOnDelete();
            $table->string('idempotency_key', 80)->unique();
            $table->decimal('gross_amount', 15, 2);
            $table->decimal('total_deductions', 15, 2);
            $table->decimal('net_proceeds', 15, 2);
            $table->string('status', 30)->default('pending_approval'); // pending_approval | approved | released | rejected | reversed
            $table->foreignId('prepared_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('released_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('released_at')->nullable();
            $table->string('payment_reference', 120)->nullable();
            $table->timestamps();
        });

        Schema::create('payment_receipts', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('receipt_no', 40)->unique();
            $table->foreignId('loan_account_id')->constrained('loan_accounts')->restrictOnDelete();
            $table->string('idempotency_key', 80)->unique();
            $table->date('payment_date');
            $table->decimal('amount', 15, 2);
            $table->string('payment_method', 30)->default('cheque');
            $table->string('reference_no', 120)->nullable();
            $table->string('status', 30)->default('posted'); // posted | reversed
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reversed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reversed_at')->nullable();
            $table->string('reversal_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_receipts');
        Schema::dropIfExists('disbursement_requests');
        Schema::dropIfExists('loan_installments');
        Schema::dropIfExists('loan_accounts');
        Schema::dropIfExists('loan_calculations');
    }
};
