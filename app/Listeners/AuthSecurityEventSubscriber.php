<?php

namespace App\Listeners;

use App\Domain\Audit\AuditLogger;
use App\Domain\Audit\SecurityEventLogger;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Events\Dispatcher;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;

class AuthSecurityEventSubscriber
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly SecurityEventLogger $securityEventLogger,
    ) {}

    public function handleLogin(Login $event): void
    {
        if ($event->user instanceof User) {
            $event->user->forceFill([
                'last_login_at' => now(),
                'failed_login_attempts' => 0,
            ])->saveQuietly();

            $this->auditLogger->log('auth.login', User::class, $event->user->id, null, null, $event->user);
            $this->securityEventLogger->record('auth.login.success', 'info', $event->user);
        }
    }

    public function handleFailed(Failed $event): void
    {
        $user = $event->user instanceof User ? $event->user : null;
        if ($user) {
            $user->increment('failed_login_attempts');
        }

        $this->securityEventLogger->record(
            eventType: 'auth.login.failed',
            severity: 'warning',
            user: $user,
            metadata: ['email' => $event->credentials['email'] ?? null],
            outcome: 'failed',
        );
    }

    public function handleLogout(Logout $event): void
    {
        if ($event->user instanceof User) {
            $this->auditLogger->log('auth.logout', User::class, $event->user->id, null, null, $event->user);
        }
    }

    public function handleLockout(Lockout $event): void
    {
        $this->securityEventLogger->record(
            eventType: 'auth.lockout',
            severity: 'high',
            user: null,
            metadata: ['email' => $event->request->input('email')],
            outcome: 'blocked',
            request: $event->request,
        );
    }

    public function handlePasswordReset(PasswordReset $event): void
    {
        if ($event->user instanceof User) {
            $this->auditLogger->log('auth.password_reset', User::class, $event->user->id, null, null, $event->user);
            $this->securityEventLogger->record('auth.password_reset', 'info', $event->user);
        }
    }

    public function handleMfaConfirmed(TwoFactorAuthenticationConfirmed $event): void
    {
        if ($event->user instanceof User) {
            $this->auditLogger->log('auth.mfa_enrolled', User::class, $event->user->id, null, null, $event->user);
            $this->securityEventLogger->record('auth.mfa.enrolled', 'info', $event->user);
        }
    }

    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'handleLogin',
            Failed::class => 'handleFailed',
            Logout::class => 'handleLogout',
            Lockout::class => 'handleLockout',
            PasswordReset::class => 'handlePasswordReset',
            TwoFactorAuthenticationConfirmed::class => 'handleMfaConfirmed',
        ];
    }
}
