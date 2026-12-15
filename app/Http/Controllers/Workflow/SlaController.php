<?php

namespace App\Http\Controllers\Workflow;

use App\Domain\Workflow\SlaMonitorService;
use App\Http\Controllers\Controller;
use App\Models\WorkflowSlaInstance;
use App\Models\WorkflowSlaPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SlaController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('sla.view'), 403);

        return Inertia::render('workflows/sla/index', [
            'policies' => WorkflowSlaPolicy::query()->orderBy('name')->get(),
            'slaInstances' => WorkflowSlaInstance::query()
                ->with(['instance:id,uuid,reference_no,title', 'policy:id,name,clock_basis'])
                ->latest('due_at')
                ->paginate(25),
        ]);
    }

    public function pause(Request $request, WorkflowSlaInstance $slaInstance, SlaMonitorService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('sla.manage'), 403);
        $service->pause($slaInstance, (string) $request->input('reason', 'Manual pause'));

        return back()->with('status', 'SLA clock paused.');
    }

    public function resume(Request $request, WorkflowSlaInstance $slaInstance, SlaMonitorService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('sla.manage'), 403);
        $service->resume($slaInstance);

        return back()->with('status', 'SLA clock resumed.');
    }
}
