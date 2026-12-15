<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cheques', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_account_id')->constrained('loan_accounts')->cascadeOnDelete();
            $table->foreignId('loan_installment_id')->nullable()->constrained('loan_installments')->nullOnDelete();
            $table->string('cheque_number', 60);
            $table->string('bank_name', 120);
            $table->string('account_number_masked', 40)->nullable();
            $table->decimal('amount', 15, 2);
            $table->date('original_due_date');
            $table->date('current_deposit_date');
            $table->boolean('is_security_cheque')->default(false);
            $table->string('status', 40)->default('in_custody'); // in_custody | deposit_requested | deposited | cleared | bounced | on_hold | extended | returned_to_borrower | replaced
            $table->foreignId('physical_custody_holder_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('received_date')->nullable();
            $table->timestamps();

            $table->unique(['bank_name', 'cheque_number'], 'cheque_bank_num_unique');
        });

        Schema::create('ar_projections', function (Blueprint $table): void {
            $table->id();
            $table->string('projection_no', 40)->unique();
            $table->unsignedTinyInteger('cycle_day'); // 2, 10, 17, 25
            $table->string('cycle_month', 7); // YYYY-MM
            $table->date('projection_date');
            $table->date('deposit_date');
            $table->string('status', 30)->default('draft'); // draft | meeting_completed | deposit_requested | completed
            $table->foreignId('prepared_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('countersigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('countersigned_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ar_projection_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ar_projection_id')->constrained('ar_projections')->cascadeOnDelete();
            $table->foreignId('cheque_id')->constrained('cheques')->cascadeOnDelete();
            $table->foreignId('loan_account_id')->constrained('loan_accounts')->cascadeOnDelete();
            $table->string('cheque_status_at_meeting', 30)->default('deposit'); // deposit | on_hold | approved_extension
            $table->timestamp('reminder_d11_sent_at')->nullable();
            $table->timestamp('reminder_d9_sent_at')->nullable();
            $table->timestamp('reminder_d8_called_at')->nullable();
            $table->timestamps();
        });

        Schema::create('extension_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('request_no', 40)->unique();
            $table->foreignId('loan_account_id')->constrained('loan_accounts')->cascadeOnDelete();
            $table->foreignId('cheque_id')->constrained('cheques')->cascadeOnDelete();
            $table->timestamp('written_request_received_at');
            $table->date('original_due_date');
            $table->date('requested_new_date');
            $table->decimal('principal_at_request', 15, 2);
            $table->string('eligibility_status', 40); // eligible | ineligible_restructured | ineligible_over_5m | ineligible_late
            $table->string('decision', 30)->default('pending'); // pending | approved | declined | lapsed
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->decimal('fee_amount', 15, 2)->nullable();
            $table->string('fee_config_status', 40)->default('pending_legal_approval');
            $table->timestamp('fee_settled_at')->nullable();
            $table->foreignId('hold_confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('hold_confirmed_at')->nullable();
            $table->string('status', 30)->default('logged'); // logged | conditionally_approved | lapsed | completed | declined
            $table->timestamps();
        });

        Schema::create('collection_cases', function (Blueprint $table): void {
            $table->id();
            $table->string('case_no', 40)->unique();
            $table->foreignId('loan_account_id')->constrained('loan_accounts')->cascadeOnDelete();
            $table->foreignId('bounced_cheque_id')->nullable()->constrained('cheques')->nullOnDelete();
            $table->string('track', 20)->default('track_a'); // track_a | track_b
            $table->unsignedInteger('bounce_count')->default(1);
            $table->date('first_bounce_date');
            $table->timestamp('notice_of_dishonor_sent_at')->nullable();
            $table->timestamp('field_visit_due_at')->nullable();
            $table->timestamp('field_visit_completed_at')->nullable();
            $table->timestamp('second_bounce_legal_notified_at')->nullable();
            $table->timestamp('legal_endorsement_eligible_at')->nullable();
            $table->timestamp('endorsed_to_legal_at')->nullable();
            $table->string('status', 30)->default('open'); // open | arranged | returned_to_cycle | endorsed_to_legal | closed
            $table->foreignId('assigned_officer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_cases');
        Schema::dropIfExists('extension_requests');
        Schema::dropIfExists('ar_projection_items');
        Schema::dropIfExists('ar_projections');
        Schema::dropIfExists('cheques');
    }
};
