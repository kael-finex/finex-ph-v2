<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DepartmentContextController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'department_id' => ['required', 'integer', 'exists:departments,id'],
        ]);

        $user = $request->user();
        abort_unless($user && $user->belongsToDepartment((int) $validated['department_id']), 403);

        $request->session()->put('active_department_id', (int) $validated['department_id']);

        return back();
    }
}
