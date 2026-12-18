<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class OfficialRolesSeeder extends Seeder
{
    public const OFFICIAL_ROLES = [
        'Developer',
        'Chief Executive Officer',
        'Chief Operating Officer',
        'Sales Manager',
        'Client Relations Officer',
        'User',
        'Credit Assessment Department',
        'Credit Investigator',
        'Human Resources',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $allPermissions = [
            'admin.dashboard', 'users.view', 'users.create', 'users.update', 'users.manage',
            'users.activate', 'users.suspend', 'users.disable', 'users.assign-roles',
            'roles.view', 'roles.manage', 'permissions.view', 'permissions.manage',
            'departments.view', 'departments.manage', 'positions.view', 'positions.manage',
            'audit-logs.view', 'security-events.view', 'security-events.manage',
            'settings.view', 'settings.manage', 'industries.manage',
            'workflows.view', 'workflows.create', 'workflows.update',
            'workflow-instances.view', 'workflow-instances.transition',
            'tasks.view', 'tasks.create', 'tasks.complete',
            'activities.view', 'activities.create',
            'chatter.view', 'chatter.comment',
            'sla.view', 'sla.manage', 'saved-views.manage',
            'documents.view', 'documents.upload', 'documents.download',
            'documents.review', 'documents.reject', 'documents.version',
            'executive.dashboard', 'board.view', 'approval-authority.view', 'approval-authority.configure',
            'committees.view', 'committees.manage', 'approvals.view', 'approvals.decide',
            'credit-committee.view', 'credit-committee.decide',
            'crm.view', 'crm.create', 'crm.update', 'crm.convert',
            'clients.view', 'clients.create', 'clients.update', 'clients.review-duplicates',
            'dashboards.credit-assessment',
            'loan-applications.view', 'loan-applications.intake', 'loan-applications.return',
            'loan-applications.transition', 'loan-applications.update',
            'credit-verifications.view', 'credit-verifications.manage',
            'credit-investigations.view', 'credit-investigations.manage',
            'financial-assessments.view', 'financial-assessments.manage', 'financial-assessments.approve',
            'insurance.view', 'insurance.manage',
            'loan-documentation.view', 'loan-documentation.manage',
            'loan-computations.view', 'loan-computations.manage',
            'disbursements.view', 'disbursements.prepare', 'disbursements.approve', 'disbursements.release',
            'servicing.view', 'servicing.manage', 'collections.view', 'legal.view',
            'handoffs.view', 'handoffs.manage', 'handoffs.acknowledge',
            'hr.view', 'hr.manage', 'it.view', 'it.manage',
            'reports.view', 'reports.export',
        ];

        foreach ($allPermissions as $perm) {
            Permission::findOrCreate($perm, 'web');
        }

        $rolePermissions = [
            'Developer' => [
                'admin.dashboard', 'users.view', 'users.create', 'users.update', 'users.manage',
                'users.activate', 'users.suspend', 'users.disable', 'users.assign-roles',
                'roles.view', 'roles.manage', 'permissions.view', 'permissions.manage',
                'departments.view', 'departments.manage', 'positions.view', 'positions.manage',
                'audit-logs.view', 'security-events.view', 'security-events.manage',
                'settings.view', 'settings.manage', 'industries.manage',
                'workflows.view', 'workflows.create', 'workflows.update', 'workflow-instances.view',
                'tasks.view', 'documents.view', 'activities.view', 'sla.view', 'sla.manage',
                'saved-views.manage', 'approval-authority.view', 'committees.view',
                'it.view', 'it.manage', 'reports.view',
            ],
            'Chief Executive Officer' => [
                'executive.dashboard', 'board.view', 'approval-authority.view', 'approval-authority.configure',
                'committees.view', 'committees.manage', 'approvals.view', 'approvals.decide',
                'credit-committee.view', 'credit-committee.decide',
                'crm.view', 'clients.view', 'loan-applications.view', 'loan-applications.transition',
                'credit-verifications.view', 'credit-investigations.view', 'financial-assessments.view',
                'insurance.view', 'loan-documentation.view', 'loan-computations.view',
                'disbursements.view', 'disbursements.approve',
                'servicing.view', 'collections.view', 'legal.view',
                'accounting.view', 'accounting.reports.view',
                'reports.view', 'reports.export', 'audit-logs.view',
                'dashboards.credit-assessment', 'workflow-instances.view',
                'documents.view', 'documents.download', 'tasks.view', 'activities.view',
                'chatter.view', 'saved-views.manage',
            ],
            'Chief Operating Officer' => [
                'executive.dashboard', 'board.view', 'approval-authority.view', 'committees.view',
                'approvals.view', 'approvals.decide', 'credit-committee.view', 'credit-committee.decide',
                'crm.view', 'clients.view', 'loan-applications.view', 'loan-applications.transition',
                'credit-verifications.view', 'credit-investigations.view', 'financial-assessments.view',
                'insurance.view', 'loan-documentation.view', 'loan-computations.view',
                'disbursements.view', 'disbursements.approve', 'servicing.view', 'collections.view',
                'accounting.view', 'accounting.reports.view',
                'reports.view', 'reports.export', 'audit-logs.view',
                'dashboards.credit-assessment', 'workflow-instances.view',
                'documents.view', 'documents.download', 'tasks.view', 'activities.view',
                'chatter.view', 'saved-views.manage',
            ],
            'Sales Manager' => [
                'crm.view', 'crm.create', 'crm.update', 'crm.convert',
                'clients.view', 'clients.create', 'clients.update',
                'loan-applications.view', 'loan-computations.view',
                'documents.view', 'documents.upload', 'documents.download',
                'tasks.view', 'tasks.create', 'tasks.complete',
                'activities.view', 'activities.create', 'chatter.view', 'chatter.comment',
                'reports.view', 'saved-views.manage',
            ],
            'Client Relations Officer' => [
                'crm.view', 'crm.create', 'crm.update', 'crm.convert',
                'clients.view', 'clients.create', 'clients.update',
                'loan-applications.view', 'loan-computations.view',
                'documents.view', 'documents.upload', 'documents.download',
                'tasks.view', 'tasks.complete',
                'activities.view', 'activities.create', 'chatter.view', 'chatter.comment',
                'saved-views.manage',
            ],
            'User' => [
                'crm.view', 'crm.create', 'crm.update', 'crm.convert',
                'documents.view', 'documents.upload', 'documents.download',
                'activities.view', 'activities.create', 'tasks.view', 'saved-views.manage',
            ],
            'Credit Assessment Department' => [
                'dashboards.credit-assessment', 'clients.view', 'clients.review-duplicates',
                'loan-applications.view', 'loan-applications.intake', 'loan-applications.return',
                'loan-applications.transition', 'loan-applications.update',
                'credit-verifications.view', 'credit-verifications.manage',
                'credit-investigations.view', 'credit-investigations.manage',
                'financial-assessments.view', 'financial-assessments.manage', 'financial-assessments.approve',
                'credit-committee.view', 'insurance.view', 'insurance.manage',
                'loan-documentation.view', 'loan-documentation.manage',
                'loan-computations.view', 'loan-computations.manage',
                'disbursements.view', 'disbursements.prepare',
                'handoffs.view', 'handoffs.manage', 'handoffs.acknowledge',
                'documents.view', 'documents.upload', 'documents.download',
                'documents.review', 'documents.reject', 'documents.version',
                'tasks.view', 'tasks.create', 'tasks.complete',
                'activities.view', 'activities.create', 'chatter.view', 'chatter.comment',
                'workflow-instances.view', 'workflow-instances.transition',
                'sla.view', 'saved-views.manage', 'reports.view',
            ],
            'Credit Investigator' => [
                'dashboards.credit-assessment', 'clients.view',
                'loan-applications.view', 'loan-applications.transition', 'loan-applications.update',
                'credit-verifications.view', 'credit-verifications.manage',
                'credit-investigations.view', 'credit-investigations.manage',
                'documents.view', 'documents.upload', 'documents.download', 'documents.review',
                'tasks.view', 'tasks.complete', 'activities.view', 'activities.create',
                'chatter.view', 'chatter.comment',
                'workflow-instances.view', 'workflow-instances.transition', 'saved-views.manage',
            ],
            'Human Resources' => [
                'hr.view', 'hr.manage', 'departments.view', 'positions.view',
                'loan-applications.view', 'loan-applications.transition', 'loan-applications.update',
                'insurance.view', 'insurance.manage',
                'documents.view', 'documents.upload', 'documents.download',
                'activities.view', 'tasks.view', 'tasks.complete', 'saved-views.manage',
            ],
            'Accounting' => [
                'disbursements.view', 'disbursements.prepare', 'disbursements.release',
                'servicing.view', 'servicing.manage', 'collections.view',
                'loan-applications.view', 'clients.view',
                'documents.view', 'documents.download',
                'tasks.view', 'tasks.create', 'tasks.complete',
                'activities.view', 'activities.create',
                'chatter.view', 'chatter.comment',
                'reports.view', 'reports.export', 'saved-views.manage',
            ],
        ];

        DB::transaction(function () use ($rolePermissions): void {
            foreach ($rolePermissions as $roleName => $perms) {
                foreach ($perms as $perm) {
                    Permission::findOrCreate($perm, 'web');
                }
                $role = Role::findOrCreate($roleName, 'web');
                // Accounting is a department-compatible legacy role used by
                // the accounting extension, not one of the nine official
                // active roles defined by TARGET.docx. Keep its permissions
                // and existing assignments, but keep it out of the active
                // official role catalog.
                $role->forceFill([
                    'is_active' => $roleName !== 'Accounting',
                    'archived_at' => $roleName === 'Accounting' ? ($role->archived_at ?? now()) : null,
                ])->save();
                $role->syncPermissions($perms);
            }

            // Non-destructively archive all obsolete roles not in the official 9-role list
            Role::query()
                ->whereNotIn('name', self::OFFICIAL_ROLES)
                ->update([
                    'is_active' => false,
                    'archived_at' => now(),
                ]);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
