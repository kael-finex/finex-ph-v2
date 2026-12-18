<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pipeline_stages', function (Blueprint $table): void {
            if (! Schema::hasColumn('pipeline_stages', 'flsc_stage')) {
                $table->string('flsc_stage', 32)->nullable()->after('sort_order');
            }
            if (! Schema::hasColumn('pipeline_stages', 'flsc_phase')) {
                $table->string('flsc_phase', 80)->nullable()->after('flsc_stage');
            }
            if (! Schema::hasColumn('pipeline_stages', 'turnaround_min_hours')) {
                $table->unsignedSmallInteger('turnaround_min_hours')->nullable()->after('flsc_phase');
            }
            if (! Schema::hasColumn('pipeline_stages', 'turnaround_max_hours')) {
                $table->unsignedSmallInteger('turnaround_max_hours')->nullable()->after('turnaround_min_hours');
            }
            if (! Schema::hasColumn('pipeline_stages', 'is_terminal')) {
                $table->boolean('is_terminal')->default(false)->after('is_provisional');
            }
        });

        Schema::table('loan_applications', function (Blueprint $table): void {
            if (! Schema::hasColumn('loan_applications', 'legacy_opportunity_stage')) {
                $table->string('legacy_opportunity_stage', 40)->nullable()->after('opportunity_stage');
            }
            if (! Schema::hasColumn('loan_applications', 'stage_entered_at')) {
                $table->timestamp('stage_entered_at')->nullable()->after('version_lock');
            }
            if (! Schema::hasColumn('loan_applications', 'phase_entered_at')) {
                $table->timestamp('phase_entered_at')->nullable()->after('stage_entered_at');
            }
            if (! Schema::hasColumn('loan_applications', 'handover_at')) {
                $table->timestamp('handover_at')->nullable()->after('phase_entered_at');
            }
            if (! Schema::hasColumn('loan_applications', 'physical_file_received_at')) {
                $table->timestamp('physical_file_received_at')->nullable()->after('handover_at');
            }
            if (! Schema::hasColumn('loan_applications', 'cram_stacked_at')) {
                $table->timestamp('cram_stacked_at')->nullable()->after('physical_file_received_at');
            }
            if (! Schema::hasColumn('loan_applications', 'ci_type')) {
                $table->string('ci_type', 20)->nullable()->after('cram_stacked_at');
            }
            if (! Schema::hasColumn('loan_applications', 'insurance_quote_confirmed_at')) {
                $table->timestamp('insurance_quote_confirmed_at')->nullable()->after('ci_type');
            }
            if (! Schema::hasColumn('loan_applications', 'approval_notification_sent_at')) {
                $table->timestamp('approval_notification_sent_at')->nullable()->after('insurance_quote_confirmed_at');
            }
            if (! Schema::hasColumn('loan_applications', 'borrower_approved_at')) {
                $table->timestamp('borrower_approved_at')->nullable()->after('approval_notification_sent_at');
            }
            if (! Schema::hasColumn('loan_applications', 'closeout_completed_at')) {
                $table->timestamp('closeout_completed_at')->nullable()->after('borrower_approved_at');
            }
        });

        Schema::table('loan_documentations', function (Blueprint $table): void {
            if (! Schema::hasColumn('loan_documentations', 'amla_reported')) {
                $table->boolean('amla_reported')->default(false)->after('amla_cic_reported');
            }
            if (! Schema::hasColumn('loan_documentations', 'cic_reported')) {
                $table->boolean('cic_reported')->default(false)->after('amla_reported');
            }
            if (! Schema::hasColumn('loan_documentations', 'physical_file_transferred_at')) {
                $table->timestamp('physical_file_transferred_at')->nullable()->after('physical_custody_location');
            }
        });

        $legacyMap = [
            'new' => 'review',
            'ongoing' => 'analysis_compliance',
            'contracted' => 'processing_contract',
            'awaiting_insurance' => 'processing_insurance',
            'for_disbursement' => 'disbursement',
        ];

        foreach ($legacyMap as $legacy => $canonical) {
            DB::table('loan_applications')
                ->where('opportunity_stage', $legacy)
                ->update([
                    'legacy_opportunity_stage' => $legacy,
                    'opportunity_stage' => $canonical,
                    'stage_entered_at' => DB::raw('COALESCE(stage_entered_at, updated_at)'),
                    'phase_entered_at' => DB::raw('COALESCE(phase_entered_at, updated_at)'),
                ]);
        }

        DB::table('loan_applications')
            ->whereNull('stage_entered_at')
            ->update(['stage_entered_at' => DB::raw('updated_at')]);

        DB::table('loan_applications')
            ->whereNull('phase_entered_at')
            ->update(['phase_entered_at' => DB::raw('stage_entered_at')]);
    }

    public function down(): void
    {
        Schema::table('loan_applications', function (Blueprint $table): void {
            foreach ([
                'legacy_opportunity_stage', 'stage_entered_at', 'phase_entered_at', 'handover_at',
                'physical_file_received_at', 'cram_stacked_at', 'ci_type', 'insurance_quote_confirmed_at',
                'approval_notification_sent_at', 'borrower_approved_at', 'closeout_completed_at',
            ] as $column) {
                if (Schema::hasColumn('loan_applications', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('pipeline_stages', function (Blueprint $table): void {
            foreach (['flsc_stage', 'flsc_phase', 'turnaround_min_hours', 'turnaround_max_hours', 'is_terminal'] as $column) {
                if (Schema::hasColumn('pipeline_stages', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('loan_documentations', function (Blueprint $table): void {
            foreach (['amla_reported', 'cic_reported', 'physical_file_transferred_at'] as $column) {
                if (Schema::hasColumn('loan_documentations', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
