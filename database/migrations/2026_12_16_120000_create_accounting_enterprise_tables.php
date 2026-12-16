<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 96)->unique();
            $table->string('group', 48)->default('general');
            $table->text('value')->nullable();
            $table->string('value_type', 24)->default('string');
            $table->string('config_status', 64)->default('pending_accounting_policy');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('fiscal_years', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 120);
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 24)->default('open'); // open, closed, locked
            $table->boolean('is_current')->default(false);
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('accounting_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fiscal_year_id')->constrained('fiscal_years')->cascadeOnDelete();
            $table->string('code', 32)->unique();
            $table->string('name', 120);
            $table->string('period_type', 24)->default('monthly'); // monthly, quarterly
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 24)->default('open'); // open, closing, closed, locked
            $table->json('closing_checklist')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('reopened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reopened_at')->nullable();
            $table->text('reopen_reason')->nullable();
            $table->timestamps();

            $table->index(['start_date', 'end_date', 'status']);
        });

        Schema::create('cost_centers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 120);
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('chart_of_accounts', function (Blueprint $table) {
            if (! Schema::hasColumn('chart_of_accounts', 'account_classification')) {
                $table->string('account_classification', 64)->nullable()->after('account_type');
            }
            if (! Schema::hasColumn('chart_of_accounts', 'normal_balance')) {
                $table->string('normal_balance', 16)->default('debit')->after('account_classification');
            }
            if (! Schema::hasColumn('chart_of_accounts', 'is_reconcilable')) {
                $table->boolean('is_reconcilable')->default(false)->after('is_active');
            }
            if (! Schema::hasColumn('chart_of_accounts', 'is_control_account')) {
                $table->boolean('is_control_account')->default(false)->after('is_reconcilable');
            }
            if (! Schema::hasColumn('chart_of_accounts', 'allow_direct_posting')) {
                $table->boolean('allow_direct_posting')->default(true)->after('is_control_account');
            }
            if (! Schema::hasColumn('chart_of_accounts', 'department_id')) {
                $table->foreignId('department_id')->nullable()->after('allow_direct_posting')->constrained('departments')->nullOnDelete();
            }
            if (! Schema::hasColumn('chart_of_accounts', 'opening_balance')) {
                $table->decimal('opening_balance', 15, 2)->default(0)->after('department_id');
            }
            if (! Schema::hasColumn('chart_of_accounts', 'archived_at')) {
                $table->timestamp('archived_at')->nullable()->after('config_status');
            }
        });

        Schema::create('accounting_journals', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 120);
            $table->string('journal_type', 32); // general, sales, purchase, cash_receipts, cash_disbursements, bank, loan, adjustment, opening, closing
            $table->foreignId('default_account_id')->nullable()->constrained('chart_of_accounts')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('journal_entries', function (Blueprint $table) {
            if (! Schema::hasColumn('journal_entries', 'accounting_journal_id')) {
                $table->foreignId('accounting_journal_id')->nullable()->after('entry_number')->constrained('accounting_journals')->nullOnDelete();
            }
            if (! Schema::hasColumn('journal_entries', 'accounting_period_id')) {
                $table->foreignId('accounting_period_id')->nullable()->after('accounting_journal_id')->constrained('accounting_periods')->nullOnDelete();
            }
            if (! Schema::hasColumn('journal_entries', 'journal_type')) {
                $table->string('journal_type', 32)->default('general')->after('accounting_period_id');
            }
            if (! Schema::hasColumn('journal_entries', 'posting_date')) {
                $table->date('posting_date')->nullable()->after('entry_date');
            }
            if (! Schema::hasColumn('journal_entries', 'reference_number')) {
                $table->string('reference_number', 64)->nullable()->after('posting_date');
            }
            if (! Schema::hasColumn('journal_entries', 'source_module')) {
                $table->string('source_module', 64)->nullable()->after('reference_number');
            }
            if (! Schema::hasColumn('journal_entries', 'source_type')) {
                $table->string('source_type', 128)->nullable()->after('source_module');
            }
            if (! Schema::hasColumn('journal_entries', 'source_id')) {
                $table->unsignedBigInteger('source_id')->nullable()->after('source_type');
            }
            if (! Schema::hasColumn('journal_entries', 'department_id')) {
                $table->foreignId('department_id')->nullable()->after('source_id')->constrained('departments')->nullOnDelete();
            }
            if (! Schema::hasColumn('journal_entries', 'cost_center_id')) {
                $table->foreignId('cost_center_id')->nullable()->after('department_id')->constrained('cost_centers')->nullOnDelete();
            }
            if (! Schema::hasColumn('journal_entries', 'reviewed_by')) {
                $table->foreignId('reviewed_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('journal_entries', 'reviewed_at')) {
                $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
            }
            if (! Schema::hasColumn('journal_entries', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->after('reviewed_at')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('journal_entries', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('approved_by');
            }
            if (! Schema::hasColumn('journal_entries', 'reversed_entry_id')) {
                $table->foreignId('reversed_entry_id')->nullable()->after('posted_at')->constrained('journal_entries')->nullOnDelete();
            }
            if (! Schema::hasColumn('journal_entries', 'reversal_reason')) {
                $table->string('reversal_reason')->nullable()->after('reversed_entry_id');
            }
        });

        Schema::table('journal_entry_lines', function (Blueprint $table) {
            if (! Schema::hasColumn('journal_entry_lines', 'department_id')) {
                $table->foreignId('department_id')->nullable()->after('chart_of_account_id')->constrained('departments')->nullOnDelete();
            }
            if (! Schema::hasColumn('journal_entry_lines', 'cost_center_id')) {
                $table->foreignId('cost_center_id')->nullable()->after('department_id')->constrained('cost_centers')->nullOnDelete();
            }
            if (! Schema::hasColumn('journal_entry_lines', 'counterparty_type')) {
                $table->string('counterparty_type', 48)->nullable()->after('cost_center_id');
            }
            if (! Schema::hasColumn('journal_entry_lines', 'counterparty_id')) {
                $table->unsignedBigInteger('counterparty_id')->nullable()->after('counterparty_type');
            }
        });

        Schema::create('accounting_posting_rules', function (Blueprint $table) {
            $table->id();
            $table->string('event_code', 64)->unique();
            $table->string('event_name', 120);
            $table->foreignId('accounting_journal_id')->nullable()->constrained('accounting_journals')->nullOnDelete();
            $table->foreignId('debit_account_id')->nullable()->constrained('chart_of_accounts')->nullOnDelete();
            $table->foreignId('credit_account_id')->nullable()->constrained('chart_of_accounts')->nullOnDelete();
            $table->boolean('auto_post')->default(false);
            $table->boolean('is_active')->default(true);
            $table->string('config_status', 64)->default('pending_accounting_policy');
            $table->text('policy_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('accounting_event_postings', function (Blueprint $table) {
            $table->id();
            $table->string('idempotency_key', 128)->unique();
            $table->string('event_code', 64);
            $table->string('source_type', 128);
            $table->unsignedBigInteger('source_id');
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->decimal('amount', 15, 2)->default(0);
            $table->string('status', 24)->default('posted'); // posted, exception, reversed
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['source_type', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_event_postings');
        Schema::dropIfExists('accounting_posting_rules');
        Schema::dropIfExists('accounting_journals');
        Schema::dropIfExists('cost_centers');
        Schema::dropIfExists('accounting_periods');
        Schema::dropIfExists('fiscal_years');
        Schema::dropIfExists('accounting_settings');
    }
};
