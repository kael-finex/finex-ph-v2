<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('lead_code', 40)->unique();
            $table->string('company_or_name');
            $table->string('contact_person')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('lead_source', 40)->default('direct');
            $table->string('referring_agent_name')->nullable();
            $table->foreignId('industry_id')->nullable()->constrained('industries')->nullOnDelete();
            $table->decimal('estimated_amount', 15, 2)->nullable();
            $table->string('stage', 30)->default('new'); // new | contacted | qualified | interview_completed | converted | lost
            $table->foreignId('assigned_cro_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('converted_client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->text('first_call_notes')->nullable();
            $table->text('borrowing_data_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('requirement_catalog_items', function (Blueprint $table): void {
            $table->id();
            $table->string('item_code', 20)->unique(); // E01..E26, C01..C14, V01..V08
            $table->string('pack_group', 30); // endorsement | completion | cro_ci
            $table->string('title');
            $table->string('default_requirement_level', 30)->default('if_applicable'); // required | if_applicable | conditional | not_applicable
            $table->string('cad_review_status', 30)->default('pending_cad_review'); // pending_cad_review | agreed | changed | removed | added
            $table->text('cad_review_notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('application_checklist_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_application_id')->constrained('loan_applications')->cascadeOnDelete();
            $table->foreignId('requirement_catalog_item_id')->constrained('requirement_catalog_items')->cascadeOnDelete();
            $table->string('requirement_level', 30)->default('if_applicable');
            $table->string('status', 30)->default('pending'); // pending | submitted | verified | waived | missing
            $table->foreignId('document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['loan_application_id', 'requirement_catalog_item_id'], 'app_checklist_item_unique');
        });

        Schema::create('loan_application_kyc_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_application_id')->unique()->constrained('loan_applications')->cascadeOnDelete();
            $table->string('form_version', 60)->default('FLSC-FORM-1-v.12152026-DRAFT');
            $table->json('use_of_proceeds')->nullable();
            $table->json('business_profile')->nullable();
            $table->json('owners_officers')->nullable();
            $table->json('bank_accounts')->nullable();
            $table->json('existing_debts')->nullable();
            $table->json('primary_signatory')->nullable();
            $table->json('secondary_signatory')->nullable();
            $table->json('aml_background_declarations')->nullable();
            $table->json('consents')->nullable();
            $table->json('sureties')->nullable();
            $table->json('flsc_office_use')->nullable();
            $table->timestamps();
        });

        Schema::create('external_ci_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_application_id')->constrained('loan_applications')->cascadeOnDelete();
            $table->string('report_type', 40); // business_validation | residence_validation | bplo_verification | barangay_business | barangay_residence
            $table->date('visit_date')->nullable();
            $table->date('report_date')->nullable();
            $table->foreignId('investigator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('form_data')->nullable();
            $table->json('red_flags')->nullable();
            $table->text('recommendation')->nullable();
            $table->string('review_status', 30)->default('draft'); // draft | submitted | returned | approved
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('external_ci_reports');
        Schema::dropIfExists('loan_application_kyc_profiles');
        Schema::dropIfExists('application_checklist_items');
        Schema::dropIfExists('requirement_catalog_items');
        Schema::dropIfExists('leads');
    }
};
