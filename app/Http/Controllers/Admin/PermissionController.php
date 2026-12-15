<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('permissions.view'), 403);

        $permissions = Permission::query()
            ->withCount('roles')
            ->orderBy('name')
            ->get(['id', 'name', 'guard_name', 'created_at']);

        return Inertia::render('admin/permissions/index', [
            'permissions' => $permissions,
        ]);
    }
}
