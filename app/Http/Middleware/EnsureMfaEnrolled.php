<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMfaEnrolled
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            ! app()->isLocal()
            && $user !== null
            && $user->requiresMfaEnrollment()
            && ! $user->hasEnrolledMfa()
            && ! $request->routeIs(
                'security.edit',
                'two-factor.*',
                'passkey.*',
                'password.confirm',
                'password.confirmation',
                'password.force-change',
                'password.force-change.update',
                'logout'
            )
        ) {
            return redirect()->route('security.edit')->with(
                'status',
                'Privileged accounts must enroll in Two-Factor Authentication or a Passkey before continuing.'
            );
        }

        return $next($request);
    }
}
