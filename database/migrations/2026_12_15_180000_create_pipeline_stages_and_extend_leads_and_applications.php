<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pipeline_stages', function (Blueprint $table): void {
            $table->id();
            $table->string('pipeline_key', 40);
            $table->string('stage_key', 40);
            $table->string('label', 80);
            $table->string('color', 32)->default('#0D9F80');
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_provisional')->default(false);
            $table->json('allowed_transitions')->nullable();
            $table->timestamps();

            $table->unique(['pipeline_key', 'stage_key'], 'pipeline_stage_unique');
        });

        Schema::table('leads', function (Blueprint $table): void {
            if (! Schema::hasColumn('leads', 'business_address')) {
                $table->string('business_address')->nullable()->after('industry_id');
            }
            if (! Schema::hasColumn('leads', 'loan_purpose')) {
                $table->string('loan_purpose')->nullable()->after('estimated_amount');
            }
            if (! Schema::hasColumn('leads', 'assigned_department_id')) {
                $table->foreignId('assigned_department_id')->nullable()->after('assigned_cro_id')->constrained('departments')->nullOnDelete();
            }
            if (! Schema::hasColumn('leads', 'priority')) {
                $table->string('priority', 24)->default('normal')->after('stage');
            }
            if (! Schema::hasColumn('leads', 'next_follow_up_at')) {
                $table->timestamp('next_follow_up_at')->nullable()->after('priority');
            }
            if (! Schema::hasColumn('leads', 'last_contacted_at')) {
                $table->timestamp('last_contacted_at')->nullable()->after('next_follow_up_at');
            }
            if (! Schema::hasColumn('leads', 'lost_reason')) {
                $table->text('lost_reason')->nullable()->after('borrowing_data_notes');
            }
            if (! Schema::hasColumn('leads', 'converted_opportunity_id')) {
                $table->foreignId('converted_opportunity_id')->nullable()->after('converted_client_id')->constrained('loan_applications')->nullOnDelete();
            }
            if (! Schema::hasColumn('leads', 'converted_at')) {
                $table->timestamp('converted_at')->nullable()->after('converted_opportunity_id');
            }
            if (! Schema::hasColumn('leads', 'converted_by')) {
                $table->foreignId('converted_by')->nullable()->after('converted_at')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('leads', 'version_lock')) {
                $table->unsignedInteger('version_lock')->default(1)->after('converted_by');
            }
        });

        Schema::table('loan_applications', function (Blueprint $table): void {
            if (! Schema::hasColumn('loan_applications', 'lead_id')) {
                $table->foreignId('lead_id')->nullable()->after('primary_client_id')->constrained('leads')->nullOnDelete();
            }
            if (! Schema::hasColumn('loan_applications', 'opportunity_stage')) {
                $table->string('opportunity_stage', 40)->default('new')->after('status');
            }
            if (! Schema::hasColumn('loan_applications', 'disbursed_outcome')) {
                $table->string('disbursed_outcome', 32)->nullable()->after('opportunity_stage');
            }
            if (! Schema::hasColumn('loan_applications', 'priority')) {
                $table->string('priority', 24)->default('normal')->after('disbursed_outcome');
            }
            if (! Schema::hasColumn('loan_applications', 'next_action')) {
                $table->string('next_action')->nullable()->after('priority');
            }
            if (! Schema::hasColumn('loan_applications', 'next_activity_at')) {
                $table->timestamp('next_activity_at')->nullable()->after('next_action');
            }
            if (! Schema::hasColumn('loan_applications', 'lost_reason')) {
                $table->text('lost_reason')->nullable()->after('next_activity_at');
            }
            if (! Schema::hasColumn('loan_applications', 'version_lock')) {
                $table->unsignedInteger('version_lock')->default(1)->after('lost_reason');
            }
        });
    }

    public function down(): void
    {
        Schema::table('loan_applications', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('lead_id');
            $table->dropColumn(['opportunity_stage', 'disbursed_outcome', 'priority', 'next_action', 'next_activity_at', 'lost_reason', 'version_lock']);
        });

        Schema::table('leads', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('assigned_department_id');
            $table->dropConstrainedForeignId('converted_opportunity_id');
            $table->dropConstrainedForeignId('converted_by');
            $table->dropColumn(['business_address', 'loan_purpose', 'priority', 'next_follow_up_at', 'last_contacted_at', 'lost_reason', 'converted_at', 'version_lock']);
        });

        Schema::dropIfExists('pipeline_stages');
    }
};
