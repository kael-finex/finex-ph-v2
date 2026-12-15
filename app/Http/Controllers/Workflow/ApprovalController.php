<?php

namespace App\Http\Controllers\Workflow;

use App\Domain\Workflow\ApprovalService;
use App\Http\Controllers\Controller;
use App\Models\WorkflowApprovalRequest;
use App\Models\WorkflowInstance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

class ApprovalController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('approvals.view'), 403);

        $user = $request->user();
        $filter = (string) $request->string('filter', 'pending');

        $requests = WorkflowApprovalRequest::query()
            ->with(['instance:id,uuid,reference_no,title', 'requester:id,name', 'decisions.approver:id,name'])
            ->when($filter === 'pending', fn ($q) => $q->where('status', 'pending'))
            ->when($filter === 'mine', fn ($q) => $q->where('requested_by', $user->id))
            ->when(in_array($filter, ['approved', 'rejected', 'returned', 'expired'], true), fn ($q) => $q->where('status', $filter))
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('workflows/approvals/index', [
            'approvals' => $requests,
            'filter' => $filter,
        ]);
    }

    public function store(Request $request, WorkflowInstance $instance, ApprovalService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('approvals.request'), 403);

        $validated = $request->validate([
            'approval_type' => ['required', 'string', 'max:60'],
            'required_count' => ['integer', 'min:1', 'max:5'],
        ]);

        $service->requestApproval($instance, $validated, $request->user());

        return back()->with('status', 'Approval request submitted.');
    }

    public function decide(Request $request, WorkflowApprovalRequest $approval, ApprovalService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('approvals.decide'), 403);

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected,returned'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $service->decide($approval, $request->user(), $validated['decision'], $validated['reason'] ?? null);
        } catch (LogicException $e) {
            return back()->withErrors(['approval' => $e->getMessage()]);
        }

        return back()->with('status', "Approval request marked [{$validated['decision']}].");
    }
}
