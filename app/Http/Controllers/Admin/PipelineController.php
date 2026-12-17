<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Lead;
use App\Models\LoanApplication;
use App\Models\PipelineStage;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PipelineController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->hasRole('Developer'), 403);
        $stages = PipelineStage::query()->orderBy('pipeline_key')->orderBy('sort_order')->get();
        $stages->each(function (PipelineStage $stage): void {
            $stage->setAttribute('record_count', $stage->pipeline_key === 'leads_provisional'
                ? Lead::query()->where('stage', $stage->stage_key)->count()
                : LoanApplication::query()->where('opportunity_stage', $stage->stage_key)->count());
        });

        return Inertia::render('admin/crm/pipelines', [
            'stages' => $stages,
            'history' => AuditLog::query()->where('resource_type', PipelineStage::class)->latest()->limit(50)->get(['id', 'action', 'resource_id', 'actor_id', 'created_at']),
        ]);
    }
}
