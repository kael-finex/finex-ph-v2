<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Pipeline\PipelineStageAdministrationService;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PipelineStage;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PipelineController extends Controller
{
    public function index(Request $request, PipelineStageAdministrationService $stageService): Response
    {
        abort_unless($request->user()?->hasRole('Developer'), 403);
        $stages = PipelineStage::query()->orderBy('pipeline_key')->orderBy('sort_order')->get();
        $stages->each(function (PipelineStage $stage) use ($stageService): void {
            $stage->setAttribute('record_count', $stageService->recordCountForStage($stage));
        });

        return Inertia::render('admin/crm/pipelines', [
            'stages' => $stages,
            'history' => AuditLog::query()
                ->where('resource_type', PipelineStage::class)
                ->with('actor:id,name')
                ->latest()
                ->limit(50)
                ->get(['id', 'action', 'resource_id', 'actor_id', 'new_values', 'created_at']),
            'officialRoles' => [
                'Chief Executive Officer', 'Chief Operating Officer', 'Sales Manager',
                'Client Relations Officer', 'User', 'Credit Assessment Department',
                'Credit Investigator', 'Human Resources',
            ],
            'validCardFields' => PipelineStageAdministrationService::VALID_CARD_FIELDS,
            'validStageRequirements' => PipelineStageAdministrationService::VALID_STAGE_REQUIREMENTS,
        ]);
    }
}
