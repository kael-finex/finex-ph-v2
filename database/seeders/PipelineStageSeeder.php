<?php

namespace Database\Seeders;

use App\Models\PipelineStage;
use Illuminate\Database\Seeder;

class PipelineStageSeeder extends Seeder
{
    public function run(): void
    {
        // Official 6-stage Leads pipeline (exact order) + Lost outcome
        PipelineStage::query()
            ->where('pipeline_key', 'leads_provisional')
            ->whereIn('stage_key', ['lead', 'follow_up', 'interested'])
            ->update(['is_active' => false]);

        $leadStages = [
            ['new', 'New', '#64748B', 1, ['contacted', 'qualified', 'lost'], false],
            ['contacted', 'Contact Ongoing', '#2563EB', 2, ['qualified', 'requirements_collected', 'lost'], false],
            ['qualified', 'Qualified', '#0891B2', 3, ['requirements_collected', 'contacted', 'lost'], false],
            ['requirements_collected', 'Collect Requirements', '#D97706', 4, ['complete', 'qualified', 'lost'], false],
            ['complete', 'Initial Requirements Completed', '#0D9F80', 5, ['requirements_collected', 'lost'], false],
            ['converted', 'Converted / Won', '#15803D', 6, [], false],
            ['lost', 'Lost', '#DC2626', 7, ['new', 'contacted'], true],
        ];

        foreach ($leadStages as [$key, $label, $color, $order, $transitions, $isProvisional]) {
            PipelineStage::query()->updateOrCreate(
                ['pipeline_key' => 'leads_provisional', 'stage_key' => $key],
                [
                    'label' => $label,
                    'color' => $color,
                    'sort_order' => $order,
                    'is_active' => true,
                    'is_provisional' => $isProvisional,
                    'allowed_transitions' => $transitions,
                ],
            );
        }

        // Retain legacy rows for historical/API compatibility, but never expose them as active Kanban columns.
        PipelineStage::query()
            ->where('pipeline_key', 'opportunities')
            ->whereIn('stage_key', ['new', 'scheduled', 'ongoing', 'for_approval', 'contracted', 'awaiting_insurance', 'for_disbursement', 'lost'])
            ->update(['is_active' => false]);

        // Final Opportunity workflow. The displayed column is "For Approval" (not "Approval").
        $opportunityStages = [
            ['review', 'Review', '#64748B', 1, 'Stage 1', 'Phase A — Intake', 3, 3, ['verification', 'lost'], false],
            ['verification', 'Verification', '#2563EB', 2, 'Stage 1', 'Phase B — Verification & Data Pull', 24, 48, ['for_schedule', 'lost'], false],
            ['for_schedule', 'For Schedule', '#2563EB', 3, 'Stage 1', 'Phase B — Verification & Data Pull', 24, 48, ['scheduled', 'lost'], false],
            ['scheduled', 'Scheduled', '#2563EB', 4, 'Stage 1', 'Phase B — Verification & Data Pull', 24, 48, ['analysis_compliance', 'lost'], false],
            ['analysis_compliance', 'Analysis & Compliance', '#0891B2', 5, 'Stage 2', 'Phase C — Financial Analysis & Compliance', 48, 48, ['for_approval', 'lost'], false],
            ['for_approval', 'For Approval', '#D97706', 6, 'Stage 2', 'Phase D — Decision & Insurance', 24, 24, ['final_requirements', 'analysis_compliance', 'lost'], false],
            ['final_requirements', 'Final Requirements', '#D97706', 7, 'Stage 2', 'Phase D — Decision & Insurance', 24, 24, ['processing_contract', 'lost'], false],
            ['processing_contract', 'Processing Contract', '#7C3AED', 8, 'Stage 3', 'Phase E — Documentation & Signing', 24, 48, ['processing_insurance', 'lost'], false],
            ['processing_insurance', 'Processing Insurance', '#EA580C', 9, 'Stage 3', 'Phase F — Book & Release', 24, 48, ['disbursement', 'lost'], false],
            ['disbursement', 'Disbursement', '#0D9F80', 10, 'Stage 3', 'Phase F — Book & Release', 24, 48, ['closeout', 'lost'], false],
            ['closeout', 'Closeout', '#0D9F80', 11, 'Stage 3', 'Phase G — Closeout', 48, 72, ['closed', 'lost'], false],
            ['closed', 'Closed', '#15803D', 12, 'Stage 3', 'Phase G — Closeout', 48, 72, [], true],
            ['lost', 'Lost', '#DC2626', 13, 'Stage 3', 'Terminal Outcome', null, null, [], true],
        ];

        foreach ($opportunityStages as [$key, $label, $color, $order, $flscStage, $flscPhase, $minHours, $maxHours, $transitions, $isTerminal]) {
            PipelineStage::query()->updateOrCreate(
                ['pipeline_key' => 'opportunities', 'stage_key' => $key],
                [
                    'label' => $label,
                    'color' => $color,
                    'sort_order' => $order,
                    'is_active' => true,
                    'is_provisional' => false,
                    'flsc_stage' => $flscStage,
                    'flsc_phase' => $flscPhase,
                    'turnaround_min_hours' => $minHours,
                    'turnaround_max_hours' => $maxHours,
                    'is_terminal' => $isTerminal,
                    'allowed_transitions' => $transitions,
                ],
            );
        }
    }
}
