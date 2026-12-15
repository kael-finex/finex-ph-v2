<?php

namespace App\Console\Commands;

use App\Domain\Audit\AuditLogger;
use App\Enums\AccountStatus;
use App\Models\Department;
use App\Models\DepartmentMembership;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class ProvisionAdminCommand extends Command
{
    protected $signature = 'finex:provision-admin';

    protected $description = 'Securely provision an initial System Administrator account interactively';

    public function handle(AuditLogger $auditLogger): int
    {
        $this->info('=== Finex Initial System Administrator Provisioning ===');

        $name = (string) $this->ask('Administrator display name (e.g. System Administrator)');
        $email = strtolower((string) $this->ask('Administrator email address'));
        $password = (string) $this->secret('Enter strong password');
        $passwordConfirmation = (string) $this->secret('Confirm password');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->warn("A user with email [{$email}] already exists. No duplicate account created.");

            return self::SUCCESS;
        }

        if (! $this->confirm("Create active System Administrator [{$email}] with MFA enforcement enabled?", false)) {
            $this->info('Provisioning cancelled.');

            return self::SUCCESS;
        }

        $role = Role::query()->where('name', 'System Administrator')->first();
        if (! $role) {
            $this->error('System Administrator role not found. Run php artisan db:seed --class=RolePermissionSeeder first.');

            return self::FAILURE;
        }

        $user = DB::transaction(function () use ($name, $email, $password, $role, $auditLogger): User {
            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'account_status' => AccountStatus::Active,
                'must_change_password' => false,
                'mfa_enforced' => true,
                'activated_at' => now(),
                'email_verified_at' => now(),
            ]);

            $user->assignRole($role);

            $itDept = Department::query()->where('code', 'DEPT-IT')->first();
            if ($itDept) {
                DepartmentMembership::query()->firstOrCreate(
                    ['user_id' => $user->id, 'department_id' => $itDept->id],
                    ['is_primary' => true, 'is_active' => true, 'assigned_at' => now()]
                );
            }

            $auditLogger->log(
                action: 'admin.provisioned_cli',
                resourceType: User::class,
                resourceId: $user->id,
                previousValues: null,
                newValues: ['email' => $email, 'role' => 'System Administrator', 'mfa_enforced' => true],
                actor: $user,
            );

            return $user;
        });

        $this->info("System Administrator [{$user->email}] provisioned (UUID: {$user->uuid}).");
        $this->warn('MFA enrollment (TOTP or Passkey) will be required on first sign-in.');

        return self::SUCCESS;
    }
}
