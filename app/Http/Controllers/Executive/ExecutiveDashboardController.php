<?php

namespace App\Http\Controllers\Executive;

use App\Domain\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\ApprovalAuthorityRule;
use App\Models\AuditLog;
use App\Models\Cheque;
use App\Models\Client;
use App\Models\Committee;
use App\Models\ComplianceScreening;
use App\Models\Department;
use App\Models\DepartmentHandoff;
use App\Models\DisbursementRequest;
use App\Models\ExtensionRequest;
use App\Models\LegalCase;
use App\Models\LoanAccount;
use App\Models\LoanApplication;
use App\Models\LoanInstallment;
use App\Models\WorkflowApprovalRequest;
use App\Models\WorkflowSlaInstance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ExecutiveDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('executive.dashboard'), 403);

        $departmentId = $request->integer('department_id') ?: null;

        $appQuery = LoanApplication::query();
        if ($departmentId) {
            $appQuery->where('assigned_department_id', $departmentId);
        }

        $pipelineVolume = (clone $appQuery)
            ->whereNotIn('status', ['rejected', 'closed'])
            ->sum('requested_amount');

        $byPhase = (clone $appQuery)
            ->selectRaw('current_phase_code, COUNT(*) as count, COALESCE(SUM(requested_amount), 0) as amount')
            ->groupBy('current_phase_code')
            ->get()
            ->keyBy('current_phase_code');

        $departments = Department::query()
            ->where('is_active', true)
            ->withCount(['memberships' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        $slaTotal = WorkflowSlaInstance::query()->count();
        $slaBreached = WorkflowSlaInstance::query()->where('status', 'breached')->count();

        return Inertia::render('executive/dashboard', [
            'metrics' => [
                'total_clients' => Client::query()->count(),
                'active_applications' => (clone $appQuery)->whereNotIn('status', ['rejected', 'closed'])->count(),
                'pipeline_volume' => (string) $pipelineVolume,
                'pending_credit_decisions' => (clone $appQuery)->whereIn('current_phase_code', ['C', 'D'])->whereNotIn('status', ['rejected', 'closed'])->count(),
                'approved_loan_amount' => (string) LoanAccount::query()->sum('principal_amount'),
                'released_loan_amount' => (string) DisbursementRequest::query()->where('status', 'released')->sum('net_proceeds'),
                'outstanding_principal' => (string) LoanAccount::query()->where('operational_status', 'active')->sum('principal_outstanding'),
                'outstanding_receivables' => (string) LoanAccount::query()->where('operational_status', 'active')->sum('total_receivable_outstanding'),
                'upcoming_collections' => LoanInstallment::query()->where('status', 'pending')->whereBetween('due_date', [now()->toDateString(), now()->addDays(7)->toDateString()])->count(),
                'overdue_installments' => LoanInstallment::query()->where('status', 'overdue')->count(),
                'bounced_cheques' => Cheque::query()->where('status', 'bounced')->count(),
                'pending_extensions' => ExtensionRequest::query()->whereIn('status', ['pending_screening', 'screened'])->count(),
                'pending_handoffs' => DepartmentHandoff::query()->where('status', 'pending')->count(),
                'pending_approvals' => WorkflowApprovalRequest::query()->where('status', 'pending')->count(),
                'compliance_escalations' => ComplianceScreening::query()->whereIn('status', ['potential_match', 'escalated'])->count(),
                'active_legal_cases' => LegalCase::query()->where('is_legal_hold', true)->count(),
                'sla_compliance_pct' => $slaTotal > 0 ? round((($slaTotal - $slaBreached) / $slaTotal) * 100, 1) : 100.0,
            ],
            'byPhase' => $byPhase,
            'departments' => $departments,
            'committees' => Committee::query()->withCount('members')->get(),
            'authorityRules' => ApprovalAuthorityRule::query()->orderBy('id')->get(),
            'recentActivities' => AuditLog::query()->with('actor:id,name')->latest()->limit(8)->get(['id', 'action', 'resource_type', 'actor_id', 'created_at']),
            'selectedDepartmentId' => $departmentId,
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
