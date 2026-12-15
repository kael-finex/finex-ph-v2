<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('credit_verifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_application_id')->constrained('loan_applications')->cascadeOnDelete();
            $table->foreignId('subject_client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('provider', 60); // CRIF | CIC | NFIS | BAP | LoanDex | Bank | eKYC | Other
            $table->string('reference_no', 80)->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30)->default('pending'); // pending | in_progress | completed | flagged
            $table->text('findings')->nullable();
            $table->text('reviewer_comments')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('credit_investigations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_application_id')->constrained('loan_applications')->cascadeOnDelete();
            $table->string('investigation_type', 40); // internal | external_business | external_residence | virtual
            $table->foreignId('subject_client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->foreignId('assigned_investigator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('visit_type', 30)->default('desk'); // onsite | virtual | desk
            $table->string('location_summary')->nullable();
            $table->string('status', 30)->default('scheduled'); // scheduled | in_progress | submitted | reviewed
            $table->text('findings')->nullable();
            $table->boolean('bplo_barangay_verified')->default(false);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('financial_assessments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_application_id')->constrained('loan_applications')->cascadeOnDelete();
            $table->unsignedInteger('version_no')->default(1);
            $table->foreignId('analyst_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30)->default('draft'); // draft | submitted | returned | approved
            $table->string('currency', 3)->default('PHP');
            $table->decimal('gross_income', 15, 2)->nullable();
            $table->decimal('operating_expenses', 15, 2)->nullable();
            $table->decimal('existing_debt_service', 15, 2)->nullable();
            $table->decimal('net_cash_flow', 15, 2)->nullable();
            $table->string('calculation_config_status', 40)->default('pending_configuration');
            $table->string('calculation_formula_ref')->nullable();
            $table->text('bank_statement_summary')->nullable();
            $table->text('existing_borrowing_summary')->nullable();
            $table->text('analyst_findings')->nullable();
            $table->text('recommendation')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('compliance_screenings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_application_id')->constrained('loan_applications')->cascadeOnDelete();
            $table->foreignId('subject_client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('screening_type', 40); // kyc | aml | pep | sanctions | adverse_media | court_filing
            $table->string('status', 30)->default('pending'); // pending | clear | potential_match | escalated | certified
            $table->text('findings')->nullable();
            $table->text('escalation_notes')->nullable();
            $table->foreignId('screened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('screened_at')->nullable();
            $table->foreignId('certified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('certified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('credit_committee_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_application_id')->constrained('loan_applications')->cascadeOnDelete();
            $table->foreignId('workflow_approval_request_id')->nullable()->constrained('workflow_approval_requests')->nullOnDelete();
            $table->date('meeting_date')->nullable();
            $table->boolean('cutoff_met')->default(false);
            $table->string('readiness_status', 30)->default('pending'); // pending | ready | returned
            $table->string('decision', 40)->default('pending'); // pending | approved | conditionally_approved | returned | deferred | rejected
            $table->text('conditions')->nullable();
            $table->text('decision_notes')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('insurance_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_application_id')->constrained('loan_applications')->cascadeOnDelete();
            $table->string('provider_or_broker');
            $table->string('application_reference', 80)->nullable();
            $table->string('quotation_reference', 80)->nullable();
            $table->decimal('quotation_amount', 15, 2)->nullable();
            $table->text('coverage_details')->nullable();
            $table->string('status', 40)->default('pending_check'); // pending_check | broker_preapproved | quoted | policy_confirmed
            $table->string('policy_number', 80)->nullable();
            $table->date('expiry_date')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('loan_documentations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_application_id')->unique()->constrained('loan_applications')->cascadeOnDelete();
            $table->string('lcps_reference', 80)->nullable();
            $table->string('tila_reference', 80)->nullable();
            $table->string('noa_reference', 80)->nullable();
            $table->string('client_approval_status', 30)->default('pending'); // pending | email_sent | client_approved | declined
            $table->timestamp('client_approved_at')->nullable();
            $table->timestamp('signing_schedule_at')->nullable();
            $table->string('signing_status', 30)->default('pending'); // pending | scheduled | signed
            $table->string('pdc_collection_status', 30)->default('pending'); // pending | collected | encoded
            $table->string('notarization_status', 30)->default('pending'); // pending | notarized | uploaded
            $table->string('physical_custody_location')->nullable();
            $table->boolean('amla_cic_reported')->default(false);
            $table->boolean('dst_reported')->default(false);
            $table->boolean('phase6_handoff_ready')->default(false);
            $table->timestamps();
        });

        Schema::create('department_handoffs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_application_id')->constrained('loan_applications')->cascadeOnDelete();
            $table->foreignId('from_department_id')->constrained('departments')->restrictOnDelete();
            $table->foreignId('to_department_id')->constrained('departments')->restrictOnDelete();
            $table->foreignId('initiated_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30)->default('pending'); // pending | acknowledged | returned
            $table->text('notes')->nullable();
            $table->text('return_reason')->nullable();
            $table->timestamp('handed_off_at');
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('department_handoffs');
        Schema::dropIfExists('loan_documentations');
        Schema::dropIfExists('insurance_records');
        Schema::dropIfExists('credit_committee_reviews');
        Schema::dropIfExists('compliance_screenings');
        Schema::dropIfExists('financial_assessments');
        Schema::dropIfExists('credit_investigations');
        Schema::dropIfExists('credit_verifications');
    }
};
