<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Position;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PositionController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('positions.view'), 403);

        $positions = Position::query()
            ->with('department:id,code,name')
            ->orderBy('title')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('admin/positions/index', [
            'positions' => $positions,
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }

    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->can('positions.manage'), 403);

        $validated = $request->validate([
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'code' => ['required', 'string', 'max:40', 'unique:positions,code'],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $pos = Position::query()->create([...$validated, 'is_active' => true]);
        $auditLogger->log('position.created', Position::class, $pos->id, null, $validated, $request->user());

        return back()->with('status', 'Position created.');
    }

    public function update(Request $request, Position $position, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->can('positions.manage'), 403);

        $validated = $request->validate([
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'code' => ['required', 'string', 'max:40', Rule::unique('positions', 'code')->ignore($position->id)],
            'title' => ['required', 'string', 'max:120'],
            'is_active' => ['boolean'],
        ]);

        $prev = $position->only(['department_id', 'code', 'title', 'is_active']);
        $position->update($validated);
        $auditLogger->log('position.updated', Position::class, $position->id, $prev, $validated, $request->user());

        return back()->with('status', 'Position updated.');
    }
}
