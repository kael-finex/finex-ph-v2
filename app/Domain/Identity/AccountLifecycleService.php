<?php

namespace App\Domain\Identity;

use App\Domain\Audit\AuditLogger;
use App\Domain\Audit\SecurityEventLogger;
use App\Enums\AccountStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AccountLifecycleService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly SecurityEventLogger $securityEventLogger,
    ) {}

    /**
     * Provision a new internal user in PendingActivation state and return the plaintext single-use activation token.
     *
     * @return array{user: User, activation_token: string}
     */
    public function provisionUser(array $attributes, ?User $actor = null): array
    {
        return DB::transaction(function () use ($attributes, $actor): array {
            $plainToken = Str::random(64);

            $user = User::query()->create([
                'name' => $attributes['name'],
                'email' => strtolower($attributes['email']),
                'account_status' => AccountStatus::PendingActivation,
                'password' => Str::random(48),
                'must_change_password' => (bool) ($attributes['must_change_password'] ?? true),
                'mfa_enforced' => (bool) ($attributes['mfa_enforced'] ?? false),
                'activation_token_hash' => hash('sha256', $plainToken),
                'activation_expires_at' => now()->addHours(24),
            ]);

            $this->auditLogger->log(
                action: 'user.provisioned',
                resourceType: User::class,
                resourceId: $user->id,
                previousValues: null,
                newValues: [
                    'name' => $user->name,
                    'email' => $user->email,
                    'account_status' => $user->account_status->value,
                    'mfa_enforced' => $user->mfa_enforced,
                ],
                actor: $actor,
            );

            return [
                'user' => $user,
                'activation_token' => $plainToken,
            ];
        });
    }

    public function activateWithToken(string $plainToken, string $newPassword): User
    {
        $hash = hash('sha256', $plainToken);

        $user = User::query()
            ->where('activation_token_hash', $hash)
            ->where('account_status', AccountStatus::PendingActivation->value)
            ->where('activation_expires_at', '>', now())
            ->first();

        if (! $user) {
            throw new InvalidArgumentException('Activation token is invalid or expired.');
        }

        return DB::transaction(function () use ($user, $newPassword): User {
            $user->forceFill([
                'password' => $newPassword,
                'account_status' => AccountStatus::Active,
                'must_change_password' => false,
                'activation_token_hash' => null,
                'activation_expires_at' => null,
                'activated_at' => now(),
                'email_verified_at' => now(),
            ])->save();

            $this->auditLogger->log(
                action: 'user.activated',
                resourceType: User::class,
                resourceId: $user->id,
                previousValues: ['account_status' => AccountStatus::PendingActivation->value],
                newValues: ['account_status' => AccountStatus::Active->value],
                actor: $user,
            );

            $this->securityEventLogger->record('account.activated', 'info', $user);

            return $user;
        });
    }

    public function transitionStatus(User $user, AccountStatus $target, ?User $actor = null, string $reason = ''): User
    {
        $current = $user->account_status;
        if (! $current->canTransitionTo($target)) {
            throw new InvalidArgumentException("Invalid account transition from {$current->value} to {$target->value}.");
        }

        return DB::transaction(function () use ($user, $current, $target, $actor, $reason): User {
            $updates = ['account_status' => $target];

            if ($target === AccountStatus::Active) {
                $updates['activated_at'] = $user->activated_at ?? now();
                $updates['suspended_at'] = null;
                $updates['disabled_at'] = null;
                $updates['locked_until'] = null;
                $updates['failed_login_attempts'] = 0;
            } elseif ($target === AccountStatus::Suspended) {
                $updates['suspended_at'] = now();
            } elseif ($target === AccountStatus::Disabled) {
                $updates['disabled_at'] = now();
            }

            $user->forceFill($updates)->save();

            if (in_array($target, [AccountStatus::Suspended, AccountStatus::Disabled, AccountStatus::Locked], true)) {
                $user->revokeAllSessions();
            }

            $this->auditLogger->log(
                action: "user.status.{$target->value}",
                resourceType: User::class,
                resourceId: $user->id,
                previousValues: ['account_status' => $current->value],
                newValues: ['account_status' => $target->value, 'reason' => $reason],
                actor: $actor,
            );

            $this->securityEventLogger->record(
                eventType: "account.{$target->value}",
                severity: $target === AccountStatus::Active ? 'info' : 'warning',
                user: $user,
                metadata: ['reason' => $reason, 'actor_id' => $actor?->id],
            );

            return $user;
        });
    }
}
