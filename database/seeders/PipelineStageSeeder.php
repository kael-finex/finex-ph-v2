<?php

namespace Database\Seeders;

use App\Models\PipelineStage;
use Illuminate\Database\Seeder;

class PipelineStageSeeder extends Seeder
{
    public function run(): void
    {
        // Provisional configurable Leads stages (awaiting final stakeholder confirmation)
        $leadStages = [
            ['lead', 'Lead', '#64748B', 1, ['contacted', 'follow_up', 'interested', 'qualified', 'lost']],
            ['contacted', 'Contacted', '#2563EB', 2, ['follow_up', 'interested', 'qualified', 'lost']],
            ['follow_up', 'Follow-up', '#D97706', 3, ['contacted', 'interested', 'qualified', 'lost']],
            ['interested', 'Interested', '#0891B2', 4, ['follow_up', 'qualified', 'converted', 'lost']],
            ['qualified', 'Qualified', '#0D9F80', 5, ['converted', 'lost']],
            ['converted', 'Converted', '#15803D', 6, []],
            ['lost', 'Lost', '#DC2626', 7, ['lead', 'follow_up']],
        ];

        foreach ($leadStages as [$key, $label, $color, $order, $transitions]) {
            PipelineStage::query()->updateOrCreate(
                ['pipeline_key' => 'leads_provisional', 'stage_key' => $key],
                [
                    'label' => $label,
                    'color' => $color,
                    'sort_order' => $order,
                    'is_active' => true,
                    'is_provisional' => true,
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
