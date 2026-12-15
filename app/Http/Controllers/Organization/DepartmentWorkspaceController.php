<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\DepartmentHandoff;
use App\Models\LoanApplication;
use App\Models\PipelineStage;
use App\Models\WorkflowTask;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DepartmentWorkspaceController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $activeDeptId = $request->integer('department_id') ?: $request->session()->get('active_department_id');

        $membership = $user->departmentMemberships()->where('is_active', true)->where('is_primary', true)->first()
            ?? $user->departmentMemberships()->where('is_active', true)->first();

        $department = $activeDeptId
            ? Department::query()->find($activeDeptId)
            : ($membership ? Department::query()->find($membership->department_id) : null);

        $isExecutiveOrAdmin = $user->hasAnyRole(['Chief Executive Officer', 'Chief Operating Officer', 'System Administrator']);

        $opportunities = LoanApplication::query()
            ->with(['primaryClient:id,client_code,display_name', 'assignedCro:id,name', 'assignedDepartment:id,code,name'])
            ->when(! $isExecutiveOrAdmin && $department, fn ($q) => $q->where('assigned_department_id', $department->id))
            ->whereNull('disbursed_outcome')
            ->latest('id')
            ->limit(100)
            ->get();

        $tasks = WorkflowTask::query()
            ->when($department, fn ($q) => $q->where('assigned_department_id', $department->id))
            ->latest('id')
            ->limit(50)
            ->get();

        $handoffs = DepartmentHandoff::query()
            ->when($department, fn ($q) => $q->where('to_department_id', $department->id))
            ->with(['loanApplication:id,application_no', 'fromDepartment:id,name'])
            ->latest('id')
            ->limit(25)
            ->get();

        return Inertia::render('organization/workspace', [
            'department' => $department,
            'opportunities' => $opportunities,
            'stages' => PipelineStage::query()->where('pipeline_key', 'opportunities')->where('is_active', true)->orderBy('sort_order')->get(),
            'tasks' => $tasks,
            'handoffs' => $handoffs,
        ]);
    }
}
