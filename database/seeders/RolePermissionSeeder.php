<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $phase3Permissions = [
            'users.view',
            'users.create',
            'users.update',
            'users.activate',
            'users.suspend',
            'users.disable',
            'users.reset-password',
            'users.revoke-sessions',
            'users.assign-roles',
            'departments.view',
            'departments.create',
            'departments.update',
            'departments.deactivate',
            'positions.view',
            'positions.manage',
            'roles.view',
            'roles.create',
            'roles.update',
            'roles.assign',
            'permissions.view',
            'permissions.manage',
            'audit-logs.view',
            'audit-logs.export',
            'security-events.view',
            'security-events.review',
            'settings.view',
            'settings.manage',
            'notifications.view',
        ];

        $futureBusinessPermissions = [
            'loan-applications.view',
            'loan-applications.create',
            'loan-applications.submit',
            'loan-applications.return',
            'credit-assessment.review',
            'compliance.screen',
            'credit-committee.approve',
            'disbursements.prepare',
            'disbursements.approve',
            'disbursements.release',
            'collections.assign',
            'extensions.approve',
            'documents.download',
            'reports.export',
        ];

        foreach (array_merge($phase3Permissions, $futureBusinessPermissions) as $perm) {
            Permission::query()->firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $roles = [
            'System Administrator' => [
                'users.view', 'users.create', 'users.update', 'users.activate', 'users.suspend', 'users.disable',
                'users.reset-password', 'users.revoke-sessions', 'users.assign-roles',
                'departments.view', 'departments.create', 'departments.update', 'departments.deactivate',
                'positions.view', 'positions.manage',
                'roles.view', 'roles.create', 'roles.update', 'roles.assign',
                'permissions.view', 'permissions.manage',
                'settings.view', 'settings.manage', 'notifications.view',
            ],
            'Security Administrator' => [
                'users.view', 'users.suspend', 'users.disable', 'users.revoke-sessions',
                'roles.view', 'permissions.view',
                'audit-logs.view', 'audit-logs.export',
                'security-events.view', 'security-events.review',
                'notifications.view',
            ],
            'Executive Approver' => ['notifications.view', 'audit-logs.view'],
            'Finance Approver' => ['notifications.view'],
            'Credit Committee Approver' => ['notifications.view'],
            'Compliance Officer' => ['notifications.view', 'audit-logs.view', 'security-events.view'],
            'CAD Manager' => ['notifications.view', 'departments.view', 'users.view'],
            'Collection Officer' => ['notifications.view'],
        ];

        foreach ($roles as $roleName => $perms) {
            $role = Role::query()->firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions($perms);
        }
    }
}
