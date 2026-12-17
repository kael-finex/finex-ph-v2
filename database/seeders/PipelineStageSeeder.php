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
                    'classification' => 'official',
                    'is_protected' => true,
                    'archived_at' => null,
                ],
            );
        }

        // Canonical Opportunities stages (TARGET.docx labels mapped to stable stage keys)
        $opportunityStages = [
            ['new', 'For Schedule', '#64748B', 1, ['scheduled', 'ongoing', 'lost']],
            ['scheduled', 'Scheduled', '#2563EB', 2, ['ongoing', 'for_approval', 'lost']],
            ['ongoing', 'Gather Complete Documents', '#0891B2', 3, ['for_approval', 'scheduled', 'lost']],
            ['for_approval', 'For Approval', '#D97706', 4, ['contracted', 'ongoing', 'lost']],
            ['contracted', 'Processing Contract', '#7C3AED', 5, ['awaiting_insurance', 'for_disbursement', 'lost']],
            ['awaiting_insurance', 'Processing Insurance', '#EA580C', 6, ['for_disbursement', 'contracted', 'lost']],
            ['for_disbursement', 'Disbursement', '#0D9F80', 7, ['lost']],
            ['lost', 'Lost', '#DC2626', 8, ['new', 'ongoing']],
        ];

        foreach ($opportunityStages as [$key, $label, $color, $order, $transitions]) {
            PipelineStage::query()->updateOrCreate(
                ['pipeline_key' => 'opportunities', 'stage_key' => $key],
                [
                    'label' => $label,
                    'color' => $color,
                    'sort_order' => $order,
                    'is_active' => true,
                    'is_provisional' => false,
                    'allowed_transitions' => $transitions,
                    'classification' => 'official',
                    'is_protected' => true,
                    'archived_at' => null,
                ],
            );
        }
    }
}
