<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDepartmentContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $requestedDeptId = $request->header('X-Department-Id') ?? $request->route('department')?->id;

        if ($user !== null && $requestedDeptId !== null && ! $user->belongsToDepartment((int) $requestedDeptId)) {
            abort(403, 'Unauthorized department context.');
        }

        return $next($request);
    }
}
