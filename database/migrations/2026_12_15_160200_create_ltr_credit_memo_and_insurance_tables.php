<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('large_transaction_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_application_id')->constrained('loan_applications')->cascadeOnDelete();
            $table->unsignedInteger('version_no')->default(1);
            $table->string('source_type', 30)->default('analyst'); // ai_draft | analyst
            $table->foreignId('analyst_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->json('accounts_summary')->nullable();
            $table->json('monthly_metrics')->nullable();
            $table->json('debt_estimates')->nullable();
            $table->json('debt_sustainability')->nullable(); // pending unless approved formula configured
            $table->json('issues_clarifications')->nullable();
            $table->string('status', 30)->default('draft'); // draft | reviewed | approved
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('client_credit_limits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->decimal('approved_limit', 15, 2);
            $table->decimal('existing_exposure', 15, 2)->default(0);
            $table->string('risk_tier', 40)->nullable();
            $table->string('status', 30)->default('pending'); // pending | active | suspended
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('credit_approval_memos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_application_id')->constrained('loan_applications')->cascadeOnDelete();
            $table->foreignId('client_credit_limit_id')->nullable()->constrained('client_credit_limits')->nullOnDelete();
            $table->date('memo_date')->nullable();
            $table->decimal('existing_exposure', 15, 2)->default(0);
            $table->decimal('proposed_exposure', 15, 2);
            $table->decimal('proposed_limit', 15, 2)->nullable();
            $table->decimal('headroom_after', 15, 2)->nullable();
            $table->decimal('excess_exposure', 15, 2)->default(0);
            $table->json('capacity_to_pay')->nullable();
            $table->json('key_financials')->nullable();
            $table->json('delinquency_history')->nullable();
            $table->json('due_diligence_findings')->nullable();
            $table->text('credit_recommendation')->nullable();
            $table->string('recommended_action', 60)->nullable();
            $table->decimal('recommended_amount', 15, 2)->nullable();
            $table->unsignedInteger('recommended_tenor_months')->nullable();
            $table->decimal('recommended_rate_percent', 6, 4)->nullable();
            $table->string('required_authority_tier', 80)->nullable();
            $table->string('status', 30)->default('draft'); // draft | submitted | approved | conditionally_approved | returned | rejected
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('recommended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('pioneer_insurance_declarations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('insurance_record_id')->constrained('insurance_records')->cascadeOnDelete();
            $table->foreignId('loan_application_id')->constrained('loan_applications')->cascadeOnDelete();
            $table->string('insured_person_name');
            $table->string('creditor_name')->default('Finex.Ph Lending Solutions Corp');
            $table->decimal('loan_amount', 15, 2);
            $table->unsignedInteger('loan_term_months');
            $table->string('beneficiary_name')->default('Finex.Ph Lending Solutions Corp');
            $table->json('health_responses')->nullable(); // restricted to insurance & compliance
            $table->json('pep_responses')->nullable();
            $table->date('signed_date')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pioneer_insurance_declarations');
        Schema::dropIfExists('credit_approval_memos');
        Schema::dropIfExists('client_credit_limits');
        Schema::dropIfExists('large_transaction_reports');
    }
};
