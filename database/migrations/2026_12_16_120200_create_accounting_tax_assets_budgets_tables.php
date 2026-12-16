<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 120);
            $table->string('tax_type', 48); // vat, percentage_tax, ewt, compensation_wht, final_wht, cit, other
            $table->string('bir_form_code', 32)->nullable(); // 2307, 2306, 2316, 1601-C, 0619-E, 1601-EQ, 2550Q, 2551Q, 1702Q
            $table->decimal('default_rate', 6, 2)->default(0);
            $table->boolean('is_inclusive')->default(false);
            $table->boolean('is_exempt')->default(false);
            $table->foreignId('tax_account_id')->nullable()->constrained('chart_of_accounts')->nullOnDelete();
            $table->string('config_status', 64)->default('pending_compliance_policy');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('tax_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tax_code_id')->constrained('tax_codes')->cascadeOnDelete();
            $table->decimal('rate', 6, 2);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('tax_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tax_code_id')->constrained('tax_codes')->restrictOnDelete();
            $table->string('direction', 24); // output, input, withholding
            $table->string('source_type', 64)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->date('transaction_date');
            $table->decimal('base_amount', 15, 2);
            $table->decimal('tax_amount', 15, 2);
            $table->string('counterparty_name')->nullable();
            $table->string('counterparty_tin', 32)->nullable();
            $table->string('bir_form_ref', 32)->nullable();
            $table->string('status', 24)->default('recorded'); // recorded, filed, paid
            $table->timestamps();
        });

        Schema::create('tax_filing_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('bir_form_code', 32);
            $table->string('period_label', 48);
            $table->date('deadline_date');
            $table->decimal('estimated_amount', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->string('status', 24)->default('upcoming'); // upcoming, prepared, filed, paid
            $table->timestamp('filed_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('asset_categories', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 120);
            $table->unsignedSmallInteger('default_useful_life_months')->default(36);
            $table->string('depreciation_method', 32)->default('straight_line');
            $table->foreignId('asset_account_id')->nullable()->constrained('chart_of_accounts')->nullOnDelete();
            $table->foreignId('accumulated_dep_account_id')->nullable()->constrained('chart_of_accounts')->nullOnDelete();
            $table->foreignId('dep_expense_account_id')->nullable()->constrained('chart_of_accounts')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('fixed_assets', function (Blueprint $table) {
            $table->id();
            $table->string('asset_code', 32)->unique();
            $table->string('name');
            $table->foreignId('asset_category_id')->constrained('asset_categories')->restrictOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('custodian_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('location')->nullable();
            $table->date('acquisition_date');
            $table->decimal('acquisition_cost', 15, 2);
            $table->decimal('residual_value', 15, 2)->default(0);
            $table->unsignedSmallInteger('useful_life_months')->default(36);
            $table->string('depreciation_method', 32)->default('straight_line');
            $table->decimal('accumulated_depreciation', 15, 2)->default(0);
            $table->decimal('net_book_value', 15, 2);
            $table->string('status', 24)->default('active'); // active, disposed, retired, impaired
            $table->timestamps();
        });

        Schema::create('depreciation_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fixed_asset_id')->constrained('fixed_assets')->cascadeOnDelete();
            $table->foreignId('accounting_period_id')->constrained('accounting_periods')->cascadeOnDelete();
            $table->decimal('depreciation_amount', 15, 2);
            $table->decimal('accumulated_after', 15, 2);
            $table->decimal('nbv_after', 15, 2);
            $table->string('status', 24)->default('scheduled'); // scheduled, posted
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->timestamps();

            $table->unique(['fixed_asset_id', 'accounting_period_id'], 'uniq_asset_period_depreciation');
        });

        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->string('budget_code', 32)->unique();
            $table->string('name', 120);
            $table->foreignId('fiscal_year_id')->constrained('fiscal_years')->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('period_scope', 24)->default('annual'); // annual, quarterly, monthly
            $table->string('status', 24)->default('draft'); // draft, approved, active, closed
            $table->decimal('total_allocated', 15, 2)->default(0);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('budget_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_id')->constrained('budgets')->cascadeOnDelete();
            $table->foreignId('chart_of_account_id')->constrained('chart_of_accounts')->restrictOnDelete();
            $table->foreignId('accounting_period_id')->nullable()->constrained('accounting_periods')->nullOnDelete();
            $table->decimal('allocated_amount', 15, 2)->default(0);
            $table->decimal('committed_amount', 15, 2)->default(0);
            $table->decimal('actual_amount', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('financial_forecasts', function (Blueprint $table) {
            $table->id();
            $table->string('forecast_code', 32)->unique();
            $table->string('name', 120);
            $table->string('scenario', 24)->default('base'); // base, optimistic, conservative
            $table->string('horizon', 24)->default('monthly'); // monthly, quarterly
            $table->date('start_date');
            $table->date('end_date');
            $table->text('assumptions');
            $table->boolean('is_projection')->default(true);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('financial_forecast_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('financial_forecast_id')->constrained('financial_forecasts')->cascadeOnDelete();
            $table->string('period_label', 32);
            $table->decimal('expected_collections', 15, 2)->default(0);
            $table->decimal('expected_disbursements', 15, 2)->default(0);
            $table->decimal('expected_supplier_payments', 15, 2)->default(0);
            $table->decimal('expected_operating_expenses', 15, 2)->default(0);
            $table->decimal('expected_tax_payments', 15, 2)->default(0);
            $table->decimal('projected_revenue', 15, 2)->default(0);
            $table->decimal('projected_net_cash_flow', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('loan_subledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_account_id')->constrained('loan_accounts')->cascadeOnDelete();
            $table->string('event_type', 48); // disbursement, principal_repayment, interest_accrual, interest_collection, fee, penalty, provision, write_off, recovery
            $table->date('transaction_date');
            $table->decimal('principal_delta', 15, 2)->default(0);
            $table->decimal('interest_delta', 15, 2)->default(0);
            $table->decimal('fee_delta', 15, 2)->default(0);
            $table->decimal('penalty_delta', 15, 2)->default(0);
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->string('idempotency_key', 128)->unique();
            $table->timestamps();

            $table->index(['loan_account_id', 'transaction_date']);
        });

        Schema::create('accounting_reconciliation_exceptions', function (Blueprint $table) {
            $table->id();
            $table->string('exception_code', 64)->unique();
            $table->string('exception_type', 48); // unposted_loan_tx, duplicate_posting, unmatched_payment, subledger_gl_diff, missing_account_ref
            $table->string('source_type', 64)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->decimal('variance_amount', 15, 2)->default(0);
            $table->text('description');
            $table->string('status', 24)->default('open'); // open, resolved
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_reconciliation_exceptions');
        Schema::dropIfExists('loan_subledger_entries');
        Schema::dropIfExists('financial_forecast_lines');
        Schema::dropIfExists('financial_forecasts');
        Schema::dropIfExists('budget_lines');
        Schema::dropIfExists('budgets');
        Schema::dropIfExists('depreciation_schedules');
        Schema::dropIfExists('fixed_assets');
        Schema::dropIfExists('asset_categories');
        Schema::dropIfExists('tax_filing_schedules');
        Schema::dropIfExists('tax_transactions');
        Schema::dropIfExists('tax_rates');
        Schema::dropIfExists('tax_codes');
    }
};
