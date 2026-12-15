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
            ['contacted', 'Contacted', '#2563EB', 2, ['qualified', 'requirements_collected', 'lost'], false],
            ['qualified', 'Qualified', '#0891B2', 3, ['requirements_collected', 'contacted', 'lost'], false],
            ['requirements_collected', 'Requirements Collected', '#D97706', 4, ['complete', 'qualified', 'lost'], false],
            ['complete', 'Complete', '#0D9F80', 5, ['requirements_collected', 'lost'], false],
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

        // Canonical company-provided Opportunities/Deals stages (exact order)
        $opportunityStages = [
            ['new', 'New', '#64748B', 1, ['scheduled', 'ongoing', 'lost']],
            ['scheduled', 'Scheduled', '#2563EB', 2, ['ongoing', 'for_approval', 'lost']],
            ['ongoing', 'Ongoing', '#0891B2', 3, ['for_approval', 'scheduled', 'lost']],
            ['for_approval', 'For approval', '#D97706', 4, ['contracted', 'ongoing', 'lost']],
            ['contracted', 'Contracted', '#7C3AED', 5, ['awaiting_insurance', 'for_disbursement', 'lost']],
            ['awaiting_insurance', 'Awaiting insurance', '#EA580C', 6, ['for_disbursement', 'contracted', 'lost']],
            ['for_disbursement', 'For disbursement', '#0D9F80', 7, ['lost']],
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
                ],
            );
        }
    }
}
