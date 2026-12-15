<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('industry_checklist_templates')) {
            Schema::create('industry_checklist_templates', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('industry_id')->constrained('industries')->cascadeOnDelete();
                $table->unsignedSmallInteger('version_no')->default(1);
                $table->string('status', 40)->default('draft_internal_approval');
                $table->string('source_reference', 120)->default('FINEX_Document_Report_Only(1).docx');
                $table->string('checklist_code', 16)->nullable();
                $table->boolean('is_active')->default(true);
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();

                $table->unique(['industry_id', 'version_no'], 'industry_template_version_unique');
            });
        }

        if (! Schema::hasTable('industry_requirement_mappings')) {
            Schema::create('industry_requirement_mappings', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('industry_id')->constrained('industries')->cascadeOnDelete();
                $table->foreignId('template_id')->constrained('industry_checklist_templates')->cascadeOnDelete();
                $table->unsignedBigInteger('requirement_catalog_item_id');
                $table->foreign('requirement_catalog_item_id', 'irm_req_catalog_item_fk')
                    ->references('id')
                    ->on('requirement_catalog_items')
                    ->cascadeOnDelete();
                $table->string('pack_group', 32)->default('industry_proposed');
                $table->string('requirement_level', 32)->default('if_applicable');
                $table->string('approval_status', 32)->default('provisional_draft');
                $table->string('responsible_role', 80)->nullable();
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();

                $table->unique(['template_id', 'requirement_catalog_item_id'], 'template_req_unique');
            });
        }

        if (! Schema::hasTable('lead_checklist_items')) {
            Schema::create('lead_checklist_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
                $table->foreignId('template_id')->nullable()->constrained('industry_checklist_templates')->nullOnDelete();
                $table->unsignedBigInteger('requirement_catalog_item_id')->nullable();
                $table->foreign('requirement_catalog_item_id', 'lci_req_catalog_item_fk')
                    ->references('id')
                    ->on('requirement_catalog_items')
                    ->nullOnDelete();
                $table->string('item_code', 40);
                $table->string('title');
                $table->string('pack_group', 32);
                $table->string('requirement_level', 32)->default('required');
                $table->boolean('is_provisional')->default(false);
                $table->string('status', 32)->default('pending');
                $table->boolean('is_superseded')->default(false);
                $table->foreignId('document_id')->nullable()->constrained('documents')->nullOnDelete();
                $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('received_at')->nullable();
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('verified_at')->nullable();
                $table->text('remarks')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('leads', function (Blueprint $table): void {
            if (! Schema::hasColumn('leads', 'first_name')) {
                $table->string('first_name', 120)->nullable()->after('lead_code');
            }
            if (! Schema::hasColumn('leads', 'last_name')) {
                $table->string('last_name', 120)->nullable()->after('first_name');
            }
            if (! Schema::hasColumn('leads', 'business_entity_type')) {
                $table->string('business_entity_type', 40)->nullable()->after('industry_id');
            }
            if (! Schema::hasColumn('leads', 'checklist_template_id')) {
                $table->foreignId('checklist_template_id')->nullable()->after('business_entity_type')->constrained('industry_checklist_templates')->nullOnDelete();
            }
        });

        Schema::table('loan_applications', function (Blueprint $table): void {
            if (! Schema::hasColumn('loan_applications', 'checklist_template_id')) {
                $table->foreignId('checklist_template_id')->nullable()->after('industry_id')->constrained('industry_checklist_templates')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('loan_applications', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('checklist_template_id');
        });
        Schema::table('leads', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('checklist_template_id');
            $table->dropColumn(['first_name', 'last_name', 'business_entity_type']);
        });
        Schema::dropIfExists('lead_checklist_items');
        Schema::dropIfExists('industry_requirement_mappings');
        Schema::dropIfExists('industry_checklist_templates');
    }
};
