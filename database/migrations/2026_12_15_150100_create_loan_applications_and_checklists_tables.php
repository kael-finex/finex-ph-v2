<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('industries', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('industry_document_requirements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('industry_id')->constrained('industries')->cascadeOnDelete();
            $table->foreignId('document_type_id')->constrained('document_types')->cascadeOnDelete();
            $table->unsignedInteger('checklist_version')->default(1);
            $table->boolean('is_mandatory')->default(false);
            $table->string('applicability_condition')->nullable();
            $table->unsignedInteger('expiry_days')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['industry_id', 'document_type_id', 'checklist_version'], 'ind_doc_req_unique');
        });

        Schema::create('loan_applications', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('application_no', 40)->unique();
            $table->foreignId('primary_client_id')->constrained('clients')->restrictOnDelete();
            $table->foreignId('corporate_client_id')->nullable()->constrained('corporate_clients')->nullOnDelete();
            $table->foreignId('industry_id')->nullable()->constrained('industries')->nullOnDelete();
            $table->string('loan_product_name', 120)->default('Business Loan');
            $table->decimal('requested_amount', 15, 2);
            $table->string('currency', 3)->default('PHP');
            $table->unsignedInteger('requested_term_months')->nullable();
            $table->text('loan_purpose');
            $table->foreignId('assigned_cro_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_cad_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('workflow_instance_id')->nullable()->constrained('workflow_instances')->nullOnDelete();
            $table->string('current_phase_code', 20)->default('PHASE-A');
            $table->string('current_step_code', 30)->default('STEP-0001');
            $table->string('status', 40)->default('draft');
            $table->string('priority', 20)->default('normal');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('endorsed_at')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->unsignedInteger('version_lock')->default(1);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'current_phase_code']);
            $table->index(['assigned_cro_id', 'assigned_cad_id']);
        });

        Schema::create('loan_application_borrowers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_application_id')->constrained('loan_applications')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->restrictOnDelete();
            $table->string('borrower_role', 30); // primary | co_borrower | guarantor | corporate
            $table->timestamps();

            $table->unique(['loan_application_id', 'client_id', 'borrower_role'], 'loan_app_borrower_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_application_borrowers');
        Schema::dropIfExists('loan_applications');
        Schema::dropIfExists('industry_document_requirements');
        Schema::dropIfExists('industries');
    }
};
