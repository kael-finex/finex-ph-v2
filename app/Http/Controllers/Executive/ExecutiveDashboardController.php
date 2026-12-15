<?php

namespace App\Http\Controllers\Executive;

use App\Domain\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\ApprovalAuthorityRule;
use App\Models\Client;
use App\Models\Committee;
use App\Models\ComplianceScreening;
use App\Models\Department;
use App\Models\DepartmentHandoff;
use App\Models\LoanApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ExecutiveDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('executive.dashboard'), 403);

        $pipelineVolume = LoanApplication::query()
            ->whereNotIn('status', ['rejected', 'closed'])
            ->sum('requested_amount');

        $byPhase = LoanApplication::query()
            ->selectRaw('current_phase_code, COUNT(*) as count, COALESCE(SUM(requested_amount), 0) as amount')
            ->groupBy('current_phase_code')
            ->get()
            ->keyBy('current_phase_code');

        $departments = Department::query()
            ->where('is_active', true)
            ->withCount(['memberships' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        return Inertia::render('executive/dashboard', [
            'metrics' => [
                'total_clients' => Client::query()->count(),
                'active_applications' => LoanApplication::query()->whereNotIn('status', ['rejected', 'closed'])->count(),
                'pipeline_volume' => (string) $pipelineVolume,
                'pending_handoffs' => DepartmentHandoff::query()->where('status', 'pending')->count(),
                'compliance_escalations' => ComplianceScreening::query()->whereIn('status', ['potential_match', 'escalated'])->count(),
            ],
            'byPhase' => $byPhase,
            'departments' => $departments,
            'committees' => Committee::query()->withCount('members')->get(),
            'authorityRules' => ApprovalAuthorityRule::query()->orderBy('id')->get(),
            'canConfigureAuthority' => $request->user()?->can('approval-authority.configure'),
        ]);
    }

    public function updateAuthorityRule(Request $request, ApprovalAuthorityRule $rule, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->can('approval-authority.configure'), 403);

        $validated = $request->validate([
            'min_amount' => ['nullable', 'numeric', 'min:0'],
            'max_amount' => ['nullable', 'numeric', 'min:0'],
            'config_status' => ['required', 'in:pending_configuration,active,retired'],
        ]);

        $prev = [
            'min_amount' => $rule->min_amount,
            'max_amount' => $rule->max_amount,
            'config_status' => $rule->config_status,
        ];

        $rule->update([
            'min_amount' => $validated['min_amount'],
            'max_amount' => $validated['max_amount'],
            'config_status' => $validated['config_status'],
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        $auditLogger->log(
            action: 'approval_authority_rule.updated',
            resourceType: ApprovalAuthorityRule::class,
            resourceId: $rule->id,
            previousValues: $prev,
            newValues: $validated,
            actor: $request->user(),
        );

        return back()->with('status', "Approval authority rule {$rule->code} updated.");
    }
}
