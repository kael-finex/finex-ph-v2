<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DepartmentController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Department::class);

        $search = trim((string) $request->string('search'));

        $departments = Department::query()
            ->withCount(['positions', 'memberships'])
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('admin/departments/index', [
            'departments' => $departments,
            'filters' => ['search' => $search],
        ]);
    }

    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        Gate::authorize('create', Department::class);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:departments,code'],
            'name' => ['required', 'string', 'max:120', 'unique:departments,name'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $dept = Department::query()->create([...$validated, 'is_active' => true]);
        $auditLogger->log('department.created', Department::class, $dept->id, null, $validated, $request->user());

        return back()->with('status', 'Department created.');
    }

    public function update(Request $request, Department $department, AuditLogger $auditLogger): RedirectResponse
    {
        Gate::authorize('update', $department);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('departments', 'code')->ignore($department->id)],
            'name' => ['required', 'string', 'max:120', Rule::unique('departments', 'name')->ignore($department->id)],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ]);

        $prev = $department->only(['code', 'name', 'description', 'is_active']);
        $department->update($validated);
        $auditLogger->log('department.updated', Department::class, $department->id, $prev, $validated, $request->user());

        return back()->with('status', 'Department updated.');
    }
}
