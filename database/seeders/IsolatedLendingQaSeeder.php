<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Models\Department;
use App\Models\DepartmentMembership;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class IsolatedLendingQaSeeder extends Seeder
{
    /** @var array<string, string> */
    private const USERS = [
        'CEO' => 'Chief Executive Officer',
        'COO' => 'Chief Operating Officer',
        'CRO' => 'Client Relations Officer',
        'CAD' => 'Credit Assessment Department',
        'INV' => 'Credit Investigator',
        'HR' => 'Human Resources',
    ];

    public function run(): void
    {
        $password = (string) env('FINEX_QA_SEED_PASSWORD');
        $departments = Department::query()->pluck('id', 'code');
        $departmentByRole = [
            'Chief Executive Officer' => 'DEPT-EXEC',
            'Chief Operating Officer' => 'DEPT-OPS',
            'Client Relations Officer' => 'DEPT-CR',
            'Credit Assessment Department' => 'DEPT-CAD',
            'Credit Investigator' => 'DEPT-CAD',
            'Human Resources' => 'DEPT-HR',
        ];

        foreach (self::USERS as $suffix => $roleName) {
            $role = Role::query()->where('name', $roleName)->where('is_active', true)->firstOrFail();
            $email = 'qa.'.strtolower($suffix).'@finex.test';
            $user = User::query()->updateOrCreate(
                ['email' => $email],
                [
                    'name' => "QA {$suffix} (Synthetic)",
                    'password' => Hash::make($password),
                    'account_status' => AccountStatus::Active,
                    'must_change_password' => false,
                    'mfa_enforced' => false,
                    'activated_at' => now(),
                    'email_verified_at' => now(),
                ],
            );
            $user->syncRoles([$role]);
            $departmentId = $departments->get($departmentByRole[$roleName] ?? '');
            if ($departmentId) {
                DepartmentMembership::query()->updateOrCreate(
                    ['user_id' => $user->id, 'department_id' => $departmentId],
                    ['is_primary' => true, 'is_active' => true, 'assigned_at' => now()],
                );
            }
        }
    }
}
