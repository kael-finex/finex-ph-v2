<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('client_code', 40)->unique();
            $table->string('client_type', 20); // individual | corporate
            $table->string('display_name');
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('status', 30)->default('active'); // active | inactive | flagged
            $table->foreignId('assigned_cro_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('duplicate_review_status', 30)->default('none');
            $table->foreignId('duplicate_of_client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['client_type', 'status']);
            $table->index('display_name');
        });

        Schema::create('individual_borrowers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->unique()->constrained('clients')->cascadeOnDelete();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->string('suffix', 20)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('nationality', 80)->nullable();
            $table->string('civil_status', 40)->nullable();
            $table->text('residential_address')->nullable();
            $table->string('employment_status', 60)->nullable();
            $table->string('employer_name')->nullable();
            $table->string('occupation')->nullable();
            $table->decimal('monthly_income', 15, 2)->nullable();
            $table->string('id_type', 60)->nullable();
            $table->string('id_number_masked', 60)->nullable();
            $table->string('id_number_hash', 64)->nullable()->index();
            $table->string('authorized_contact_name')->nullable();
            $table->string('authorized_contact_phone', 40)->nullable();
            $table->boolean('existing_lending_relationship')->default(false);
            $table->timestamps();

            $table->index(['last_name', 'first_name']);
        });

        Schema::create('corporate_clients', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->unique()->constrained('clients')->cascadeOnDelete();
            $table->string('registered_name');
            $table->string('trade_name')->nullable();
            $table->string('registration_number_masked', 60)->nullable();
            $table->string('registration_number_hash', 64)->nullable()->index();
            $table->string('business_type', 60)->nullable();
            $table->string('industry_code', 60)->nullable();
            $table->text('business_address')->nullable();
            $table->unsignedSmallInteger('years_in_operation')->nullable();
            $table->text('business_activities')->nullable();
            $table->boolean('existing_lending_relationship')->default(false);
            $table->timestamps();

            $table->index('registered_name');
        });

        Schema::create('corporate_representatives', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('corporate_client_id')->constrained('corporate_clients')->cascadeOnDelete();
            $table->string('full_name');
            $table->string('role_type', 40); // authorized_representative | director | shareholder | beneficial_owner
            $table->decimal('ownership_percent', 5, 2)->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->boolean('is_primary_contact')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('corporate_representatives');
        Schema::dropIfExists('corporate_clients');
        Schema::dropIfExists('individual_borrowers');
        Schema::dropIfExists('clients');
    }
};
