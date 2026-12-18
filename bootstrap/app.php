<?php

use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\EnsureDepartmentContext;
use App\Http\Middleware\EnsureMfaEnrolled;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeadersMiddleware;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Added by EnvKit so shared (public) URLs keep the https scheme and
        // public host. Trusts loopback only (the tunnel/Octane proxy); remove to opt out.
        $middleware->trustProxies(at: ['127.0.0.1', '::1', '::ffff:127.0.0.1']);
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);
        $middleware->trimStrings(except: ['smtp_password', 'imap_password', 'microsoft_client_secret']);

        $middleware->web(append: [
            SecurityHeadersMiddleware::class,
            EnsureActiveAccount::class,
            EnsurePasswordChanged::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'active.account' => EnsureActiveAccount::class,
            'password.changed' => EnsurePasswordChanged::class,
            'mfa.enrolled' => EnsureMfaEnrolled::class,
            'department.context' => EnsureDepartmentContext::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['smtp_password', 'imap_password', 'microsoft_client_secret']);
        // Inertia mutations must return to the current workspace with a toast,
        // rather than replacing the application shell with Laravel's full 403
        // document. The authorization decision is still enforced server-side;
        // this only changes how the denied result is presented to the user.
        $exceptions->render(function (AuthorizationException $exception, Request $request) {
            if ($request->header('X-Inertia')) {
                return back()->with('error', $exception->getMessage() ?: __('You are not authorized to perform this action.'));
            }

            return null;
        });
        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) {
            if ($exception->getStatusCode() === 403 && $request->header('X-Inertia')) {
                return back()->with('error', $exception->getMessage() ?: __('You are not authorized to perform this action.'));
            }

            return null;
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
