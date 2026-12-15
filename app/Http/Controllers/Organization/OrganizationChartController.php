<?php

namespace App\Http\Controllers\Organization;

use App\Domain\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\BoardMembership;
use App\Models\Committee;
use App\Models\CommitteeMember;
use App\Models\Department;
use App\Models\ReportingRelationship;
use App\Models\TemporaryDelegation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrganizationChartController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): Response
    {
        abort_unless(
            $request->user()->can('departments.view') || $request->user()->can('executive.dashboard') || $request->user()->can('hr.view'),
            403
        );

        $departments = Department::query()
            ->where('is_active', true)
            ->with([
                'positions' => fn ($q) => $q->where('is_active', true)->orderBy('title'),
                'memberships' => fn ($q) => $q->where('is_active', true)->with(['user:id,name,email,account_status', 'position:id,title,code']),
            ])
            ->orderBy('name')
            ->get();

        $boardMembers = BoardMembership::query()
            ->where('is_active', true)
            ->with('user:id,name,email')
            ->orderBy('id')
            ->get();

        $committees = Committee::query()
            ->with(['members.user:id,name,email'])
            ->get();

        $reportingLines = ReportingRelationship::query()
            ->with(['supervisor:id,name', 'subordinate:id,name', 'department:id,name'])
            ->get();

        $delegations = TemporaryDelegation::query()
            ->with(['delegator:id,name', 'delegate:id,name'])
            ->latest()
            ->limit(25)
            ->get();

        $users = User::query()
            ->where('account_status', 'active')
            ->with('roles:id,name')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return Inertia::render('organization/chart', [
            'departments' => $departments,
            'boardMembers' => $boardMembers,
            'committees' => $committees,
            'reportingLines' => $reportingLines,
            'delegations' => $delegations,
            'users' => $users,
            'canManageOrg' => $request->user()->can('departments.manage') || $request->user()->can('hr.manage') || $request->user()->can('committees.manage'),
        ]);
    }

    public function storeReportingRelationship(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('departments.manage') || $request->user()->can('hr.manage'), 403);

        $validated = $request->validate([
            'supervisor_user_id' => ['required', 'exists:users,id', 'different:subordinate_user_id'],
            'subordinate_user_id' => ['required', 'exists:users,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'relationship_type' => ['required', 'in:direct,acting,dotted,solid_management,light_associate,dashed_support'],
        ]);

        $rel = ReportingRelationship::query()->create([
            ...$validated,
            'effective_from' => now()->toDateString(),
        ]);

        $this->auditLogger->log('organization.reporting_line.created', 'reporting_relationship', $rel->id, null, $validated, $request->user());

        return back()->with('success', 'Reporting relationship added.');
    }

    public function storeBoardMember(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('committees.manage'), 403);

        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'board_title' => ['required', 'string', 'max:120'],
        ]);

        $member = BoardMembership::query()->create([
            ...$validated,
            'effective_from' => now()->toDateString(),
            'is_active' => true,
        ]);

        $this->auditLogger->log('organization.board_member.added', 'board_membership', $member->id, null, $validated, $request->user());

        return back()->with('success', 'Board member added.');
    }

    public function storeCommitteeMember(Request $request, Committee $committee): RedirectResponse
    {
        abort_unless($request->user()->can('committees.manage'), 403);

        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'role_in_committee' => ['required', 'string', 'max:80'],
        ]);

        $member = CommitteeMember::query()->updateOrCreate(
            ['committee_id' => $committee->id, 'user_id' => $validated['user_id']],
            [
                'role_in_committee' => $validated['role_in_committee'],
                'is_active' => true,
                'effective_from' => now()->toDateString(),
            ]
        );

        $this->auditLogger->log('organization.committee_member.assigned', 'committee_member', $member->id, null, $validated, $request->user());

        return back()->with('success', "Member assigned to {$committee->name}.");
    }
}
