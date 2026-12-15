<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chart_of_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('account_code', 32)->unique();
            $table->string('account_name');
            $table->string('account_type', 32);
            $table->foreignId('parent_id')->nullable()->constrained('chart_of_accounts')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->string('config_status', 64)->default('pending_accounting_policy');
            $table->timestamps();
        });

        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->string('entry_number', 64)->unique();
            $table->foreignId('loan_account_id')->nullable()->constrained('loan_accounts')->nullOnDelete();
            $table->foreignId('disbursement_request_id')->nullable()->constrained('disbursement_requests')->nullOnDelete();
            $table->foreignId('payment_receipt_id')->nullable()->constrained('payment_receipts')->nullOnDelete();
            $table->date('entry_date');
            $table->string('description');
            $table->string('status', 32)->default('draft');
            $table->string('config_status', 64)->default('pending_accounting_policy');
            $table->decimal('total_debit', 15, 2)->default(0);
            $table->decimal('total_credit', 15, 2)->default(0);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('posted_at')->nullable();
            $table->string('idempotency_key', 128)->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('journal_entry_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_entry_id')->constrained('journal_entries')->cascadeOnDelete();
            $table->foreignId('chart_of_account_id')->constrained('chart_of_accounts')->restrictOnDelete();
            $table->decimal('debit_amount', 15, 2)->default(0);
            $table->decimal('credit_amount', 15, 2)->default(0);
            $table->string('memo')->nullable();
            $table->timestamps();
        });

        Schema::create('legal_cases', function (Blueprint $table) {
            $table->id();
            $table->string('case_number', 64)->unique();
            $table->foreignId('collection_case_id')->nullable()->constrained('collection_cases')->nullOnDelete();
            $table->foreignId('loan_account_id')->nullable()->constrained('loan_accounts')->nullOnDelete();
            $table->foreignId('client_id')->constrained('clients')->restrictOnDelete();
            $table->string('case_type', 64);
            $table->string('status', 64)->default('endorsed');
            $table->timestamp('demand_letter_sent_at')->nullable();
            $table->date('demand_deadline_date')->nullable();
            $table->foreignId('counsel_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('endorsed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('legal_notes')->nullable();
            $table->boolean('is_legal_hold')->default(true);
            $table->timestamps();
        });

        Schema::create('regulatory_reports', function (Blueprint $table) {
            $table->id();
            $table->string('report_code', 64)->unique();
            $table->string('report_type', 64);
            $table->string('period_label', 64);
            $table->string('status', 32)->default('draft');
            $table->string('config_status', 64)->default('pending_compliance_policy');
            $table->unsignedInteger('record_count')->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->foreignId('prepared_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('privacy_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number', 64)->unique();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('request_type', 64);
            $table->string('status', 32)->default('open');
            $table->boolean('legal_hold_blocked')->default(false);
            $table->date('due_date')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('hr_employee_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('employee_code', 32)->unique();
            $table->string('employment_status', 32)->default('active');
            $table->date('hire_date')->nullable();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('position_id')->nullable()->constrained('positions')->nullOnDelete();
            $table->text('hr_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('marketing_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('campaign_code', 64)->unique();
            $table->string('name');
            $table->string('channel', 64);
            $table->string('status', 32)->default('planned');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->decimal('budget_amount', 15, 2)->default(0);
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('it_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number', 64)->unique();
            $table->string('title');
            $table->string('category', 64);
            $table->string('priority', 32)->default('normal');
            $table->string('status', 32)->default('open');
            $table->foreignId('requester_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('communication_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->foreignId('loan_application_id')->nullable()->constrained('loan_applications')->nullOnDelete();
            $table->foreignId('loan_account_id')->nullable()->constrained('loan_accounts')->nullOnDelete();
            $table->string('channel', 32);
            $table->string('direction', 16)->default('outbound');
            $table->text('summary');
            $table->foreignId('logged_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('logged_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('communication_logs');
        Schema::dropIfExists('it_tickets');
        Schema::dropIfExists('marketing_campaigns');
        Schema::dropIfExists('hr_employee_records');
        Schema::dropIfExists('privacy_requests');
        Schema::dropIfExists('regulatory_reports');
        Schema::dropIfExists('legal_cases');
        Schema::dropIfExists('journal_entry_lines');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('chart_of_accounts');
    }
};
