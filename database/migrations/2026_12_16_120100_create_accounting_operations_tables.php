<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_customers', function (Blueprint $table) {
            $table->id();
            $table->string('customer_code', 32)->unique();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('name');
            $table->string('tin', 32)->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 48)->nullable();
            $table->text('billing_address')->nullable();
            $table->unsignedSmallInteger('payment_terms_days')->default(30);
            $table->foreignId('receivable_account_id')->nullable()->constrained('chart_of_accounts')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('accounting_suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('supplier_code', 32)->unique();
            $table->string('name');
            $table->string('tin', 32)->nullable();
            $table->string('tax_classification', 48)->default('vat_registered');
            $table->string('email')->nullable();
            $table->string('phone', 48)->nullable();
            $table->text('address')->nullable();
            $table->unsignedSmallInteger('payment_terms_days')->default(30);
            $table->foreignId('payable_account_id')->nullable()->constrained('chart_of_accounts')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('customer_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 64)->unique();
            $table->foreignId('accounting_customer_id')->constrained('accounting_customers')->restrictOnDelete();
            $table->foreignId('loan_account_id')->nullable()->constrained('loan_accounts')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->date('invoice_date');
            $table->date('due_date');
            $table->string('status', 32)->default('draft'); // draft, for_review, approved, sent, partially_paid, paid, void
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('withholding_tax_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('balance_due', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'due_date']);
        });

        Schema::create('customer_invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_invoice_id')->constrained('customer_invoices')->cascadeOnDelete();
            $table->foreignId('chart_of_account_id')->constrained('chart_of_accounts')->restrictOnDelete();
            $table->string('description');
            $table->decimal('quantity', 12, 2)->default(1);
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('tax_rate', 6, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('line_total', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('credit_notes', function (Blueprint $table) {
            $table->id();
            $table->string('credit_note_number', 64)->unique();
            $table->foreignId('customer_invoice_id')->nullable()->constrained('customer_invoices')->nullOnDelete();
            $table->foreignId('accounting_customer_id')->constrained('accounting_customers')->restrictOnDelete();
            $table->date('note_date');
            $table->decimal('amount', 15, 2);
            $table->string('reason');
            $table->string('status', 32)->default('draft');
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('supplier_bills', function (Blueprint $table) {
            $table->id();
            $table->string('bill_number', 64)->unique();
            $table->string('supplier_invoice_no', 64)->nullable();
            $table->foreignId('accounting_supplier_id')->constrained('accounting_suppliers')->restrictOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->date('bill_date');
            $table->date('due_date');
            $table->string('status', 32)->default('draft'); // draft, for_review, approved, for_payment, partially_paid, paid, returned, rejected, disputed
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('withholding_tax_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('balance_due', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['accounting_supplier_id', 'supplier_invoice_no'], 'uniq_supplier_invoice_no');
            $table->index(['status', 'due_date']);
        });

        Schema::create('supplier_bill_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_bill_id')->constrained('supplier_bills')->cascadeOnDelete();
            $table->foreignId('chart_of_account_id')->constrained('chart_of_accounts')->restrictOnDelete();
            $table->string('description');
            $table->decimal('quantity', 12, 2)->default(1);
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('tax_rate', 6, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('ewt_rate', 6, 2)->default(0);
            $table->decimal('ewt_amount', 15, 2)->default(0);
            $table->decimal('line_total', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('debit_notes', function (Blueprint $table) {
            $table->id();
            $table->string('debit_note_number', 64)->unique();
            $table->foreignId('supplier_bill_id')->nullable()->constrained('supplier_bills')->nullOnDelete();
            $table->foreignId('accounting_supplier_id')->constrained('accounting_suppliers')->restrictOnDelete();
            $table->date('note_date');
            $table->decimal('amount', 15, 2);
            $table->string('reason');
            $table->string('status', 32)->default('draft');
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('account_code', 32)->unique();
            $table->string('bank_name', 120);
            $table->string('account_name', 120);
            $table->text('account_number_encrypted')->nullable();
            $table->string('account_number_masked', 32);
            $table->string('currency', 8)->default('PHP');
            $table->foreignId('gl_account_id')->nullable()->constrained('chart_of_accounts')->nullOnDelete();
            $table->decimal('opening_balance', 15, 2)->default(0);
            $table->decimal('book_balance', 15, 2)->default(0);
            $table->decimal('available_balance', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('cash_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 120);
            $table->foreignId('gl_account_id')->nullable()->constrained('chart_of_accounts')->nullOnDelete();
            $table->foreignId('custodian_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('opening_balance', 15, 2)->default(0);
            $table->decimal('current_balance', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('accounting_payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_number', 64)->unique();
            $table->string('direction', 16); // inflow, outflow
            $table->string('payment_category', 48); // customer_receipt, supplier_payment, loan_repayment, loan_disbursement, operating_expense, capital_contribution, borrowed_funds, refund, tax_payment, other
            $table->string('counterparty_type', 48)->nullable();
            $table->unsignedBigInteger('counterparty_id')->nullable();
            $table->string('counterparty_name')->nullable();
            $table->date('payment_date');
            $table->string('payment_method', 32); // bank_transfer, cheque, cash, online
            $table->foreignId('bank_account_id')->nullable()->constrained('bank_accounts')->nullOnDelete();
            $table->foreignId('cash_account_id')->nullable()->constrained('cash_accounts')->nullOnDelete();
            $table->decimal('amount', 15, 2);
            $table->string('reference_no', 64)->nullable();
            $table->string('status', 32)->default('draft'); // draft, verified, approved, authorized, released, posted
            $table->boolean('is_internal_transfer')->default(false);
            $table->string('idempotency_key', 128)->nullable()->unique();
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('released_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('released_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['direction', 'payment_date', 'status']);
        });

        Schema::create('payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accounting_payment_id')->constrained('accounting_payments')->cascadeOnDelete();
            $table->string('allocatable_type', 64); // customer_invoice, supplier_bill, loan_account
            $table->unsignedBigInteger('allocatable_id');
            $table->decimal('allocated_amount', 15, 2);
            $table->timestamps();

            $table->index(['allocatable_type', 'allocatable_id']);
        });

        Schema::create('internal_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('transfer_number', 64)->unique();
            $table->foreignId('from_bank_account_id')->nullable()->constrained('bank_accounts')->nullOnDelete();
            $table->foreignId('to_bank_account_id')->nullable()->constrained('bank_accounts')->nullOnDelete();
            $table->foreignId('from_cash_account_id')->nullable()->constrained('cash_accounts')->nullOnDelete();
            $table->foreignId('to_cash_account_id')->nullable()->constrained('cash_accounts')->nullOnDelete();
            $table->date('transfer_date');
            $table->decimal('amount', 15, 2);
            $table->string('status', 24)->default('posted');
            $table->string('memo')->nullable();
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('bank_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_account_id')->constrained('bank_accounts')->cascadeOnDelete();
            $table->date('transaction_date');
            $table->string('transaction_type', 24); // deposit, withdrawal, transfer_in, transfer_out, fee, interest
            $table->decimal('amount', 15, 2);
            $table->string('reference_no', 64)->nullable();
            $table->string('description');
            $table->boolean('is_reconciled')->default(false);
            $table->foreignId('accounting_payment_id')->nullable()->constrained('accounting_payments')->nullOnDelete();
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('bank_statement_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_account_id')->constrained('bank_accounts')->cascadeOnDelete();
            $table->string('filename');
            $table->string('file_hash', 64);
            $table->date('statement_from')->nullable();
            $table->date('statement_to')->nullable();
            $table->unsignedInteger('line_count')->default(0);
            $table->foreignId('imported_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['bank_account_id', 'file_hash'], 'uniq_bank_statement_hash');
        });

        Schema::create('bank_statement_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_statement_import_id')->constrained('bank_statement_imports')->cascadeOnDelete();
            $table->foreignId('bank_account_id')->constrained('bank_accounts')->cascadeOnDelete();
            $table->date('line_date');
            $table->string('description');
            $table->string('reference_no', 64)->nullable();
            $table->decimal('debit_amount', 15, 2)->default(0);
            $table->decimal('credit_amount', 15, 2)->default(0);
            $table->decimal('balance', 15, 2)->nullable();
            $table->string('match_status', 24)->default('unmatched'); // imported, unmatched, for_review, matched, reconciled
            $table->timestamps();
        });

        Schema::create('bank_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->string('reconciliation_number', 64)->unique();
            $table->foreignId('bank_account_id')->constrained('bank_accounts')->cascadeOnDelete();
            $table->date('statement_date');
            $table->decimal('statement_ending_balance', 15, 2);
            $table->decimal('book_ending_balance', 15, 2);
            $table->decimal('difference', 15, 2)->default(0);
            $table->string('status', 24)->default('draft'); // draft, for_review, reconciled
            $table->foreignId('reconciled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reconciled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bank_reconciliation_matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_reconciliation_id')->constrained('bank_reconciliations')->cascadeOnDelete();
            $table->foreignId('bank_statement_line_id')->constrained('bank_statement_lines')->cascadeOnDelete();
            $table->foreignId('bank_transaction_id')->nullable()->constrained('bank_transactions')->nullOnDelete();
            $table->decimal('matched_amount', 15, 2);
            $table->timestamps();
            $table->unique(['bank_reconciliation_id', 'bank_statement_line_id'], 'uniq_recon_statement_line');
            $table->unique(['bank_reconciliation_id', 'bank_transaction_id'], 'uniq_recon_bank_transaction');
        });

        Schema::create('petty_cash_funds', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 120);
            $table->foreignId('custodian_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('gl_account_id')->nullable()->constrained('chart_of_accounts')->nullOnDelete();
            $table->decimal('imprest_limit', 15, 2);
            $table->decimal('current_balance', 15, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('petty_cash_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('petty_cash_fund_id')->constrained('petty_cash_funds')->cascadeOnDelete();
            $table->string('voucher_number', 64)->unique();
            $table->string('transaction_type', 24); // voucher, replenishment
            $table->date('transaction_date');
            $table->decimal('amount', 15, 2);
            $table->string('description');
            $table->string('status', 24)->default('approved');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('cash_advances', function (Blueprint $table) {
            $table->id();
            $table->string('advance_number', 64)->unique();
            $table->foreignId('employee_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->date('request_date');
            $table->date('due_liquidation_date');
            $table->decimal('amount', 15, 2);
            $table->decimal('liquidated_amount', 15, 2)->default(0);
            $table->string('purpose');
            $table->string('status', 32)->default('submitted'); // submitted, approved, released, partially_liquidated, liquidated
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('cash_advance_liquidations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_advance_id')->constrained('cash_advances')->cascadeOnDelete();
            $table->date('liquidation_date');
            $table->decimal('expense_amount', 15, 2);
            $table->decimal('cash_returned', 15, 2)->default(0);
            $table->decimal('reimbursement_amount', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 120);
            $table->foreignId('expense_account_id')->nullable()->constrained('chart_of_accounts')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('accounting_expenses', function (Blueprint $table) {
            $table->id();
            $table->string('expense_number', 64)->unique();
            $table->foreignId('expense_category_id')->nullable()->constrained('expense_categories')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('cost_center_id')->nullable()->constrained('cost_centers')->nullOnDelete();
            $table->foreignId('accounting_supplier_id')->nullable()->constrained('accounting_suppliers')->nullOnDelete();
            $table->foreignId('employee_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('expense_date');
            $table->decimal('amount', 15, 2);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->string('description');
            $table->string('status', 32)->default('submitted'); // submitted, verified, approved, released, liquidated, posted
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_expenses');
        Schema::dropIfExists('expense_categories');
        Schema::dropIfExists('cash_advance_liquidations');
        Schema::dropIfExists('cash_advances');
        Schema::dropIfExists('petty_cash_transactions');
        Schema::dropIfExists('petty_cash_funds');
        Schema::dropIfExists('bank_reconciliation_matches');
        Schema::dropIfExists('bank_reconciliations');
        Schema::dropIfExists('bank_statement_lines');
        Schema::dropIfExists('bank_statement_imports');
        Schema::dropIfExists('bank_transactions');
        Schema::dropIfExists('internal_transfers');
        Schema::dropIfExists('payment_allocations');
        Schema::dropIfExists('accounting_payments');
        Schema::dropIfExists('cash_accounts');
        Schema::dropIfExists('bank_accounts');
        Schema::dropIfExists('debit_notes');
        Schema::dropIfExists('supplier_bill_lines');
        Schema::dropIfExists('supplier_bills');
        Schema::dropIfExists('credit_notes');
        Schema::dropIfExists('customer_invoice_lines');
        Schema::dropIfExists('customer_invoices');
        Schema::dropIfExists('accounting_suppliers');
        Schema::dropIfExists('accounting_customers');
    }
};
