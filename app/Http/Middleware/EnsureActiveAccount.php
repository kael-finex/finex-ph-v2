<?php

namespace App\Http\Middleware;

use App\Domain\Audit\SecurityEventLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccount
{
    public function __construct(private readonly SecurityEventLogger $securityEventLogger) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->isOperational()) {
            $this->securityEventLogger->record(
                eventType: 'auth.inactive_account_blocked',
                severity: 'warning',
                user: $user,
                metadata: ['account_status' => $user->account_status->value],
                outcome: 'blocked',
                request: $request,
            );

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Your account is not active. Please contact your system administrator.',
            ]);
        }

        return $next($request);
    }
}
