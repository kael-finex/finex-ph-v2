<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Auth\EnterpriseAuthorizationService;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccessDiagnosticsController extends Controller
{
    public function __invoke(Request $request, EnterpriseAuthorizationService $authService): Response
    {
        abort_unless($request->user()?->can('roles.view'), 403);

        $selectedUserId = $request->integer('user_id') ?: $request->user()->id;
        $targetUser = User::query()->find($selectedUserId) ?? $request->user();

        $activeDeptId = $request->session()->get('active_department_id');
        $activeDept = $activeDeptId ? Department::query()->find($activeDeptId) : null;

        return Inertia::render('admin/access-diagnostics', [
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'email', 'account_status']),
            'diagnostics' => $authService->diagnoseUser($targetUser, $activeDept),
        ]);
    }
}
