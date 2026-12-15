<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class Phase4PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $phase4Permissions = [
            'workflows.view',
            'workflows.create',
            'workflows.update',
            'workflows.publish',
            'workflows.retire',
            'workflow-instances.view',
            'workflow-instances.create',
            'workflow-instances.transition',
            'workflow-instances.assign',
            'workflow-instances.cancel',
            'tasks.view',
            'tasks.create',
            'tasks.assign',
            'tasks.update',
            'tasks.complete',
            'tasks.review',
            'approvals.view',
            'approvals.request',
            'approvals.decide',
            'documents.view',
            'documents.upload',
            'documents.download',
            'documents.review',
            'documents.reject',
            'documents.version',
            'document-types.manage',
            'activities.view',
            'activities.create',
            'activities.assign',
            'activities.complete',
            'chatter.view',
            'chatter.comment',
            'sla.view',
            'sla.manage',
            'saved-views.manage',
        ];

        foreach ($phase4Permissions as $perm) {
            Permission::query()->firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $roleGrants = [
            'System Administrator' => [
                'workflows.view', 'workflows.create', 'workflows.update', 'workflows.publish', 'workflows.retire',
                'workflow-instances.view', 'workflow-instances.create', 'workflow-instances.transition',
                'workflow-instances.assign', 'workflow-instances.cancel',
                'tasks.view', 'tasks.create', 'tasks.assign', 'tasks.update', 'tasks.complete', 'tasks.review',
                'approvals.view', 'approvals.request',
                'documents.view', 'documents.upload', 'documents.download', 'documents.review', 'documents.reject', 'documents.version', 'document-types.manage',
                'activities.view', 'activities.create', 'activities.assign', 'activities.complete',
                'chatter.view', 'chatter.comment', 'sla.view', 'sla.manage', 'saved-views.manage',
            ],
            'Security Administrator' => [
                'workflows.view', 'workflow-instances.view', 'tasks.view', 'approvals.view',
                'documents.view', 'activities.view', 'chatter.view', 'sla.view', 'saved-views.manage',
            ],
            'CAD Manager' => [
                'workflows.view', 'workflow-instances.view', 'workflow-instances.create', 'workflow-instances.transition', 'workflow-instances.assign',
                'tasks.view', 'tasks.create', 'tasks.assign', 'tasks.update', 'tasks.complete', 'tasks.review',
                'approvals.view', 'approvals.request', 'approvals.decide',
                'documents.view', 'documents.upload', 'documents.download', 'documents.review', 'documents.reject', 'documents.version',
                'activities.view', 'activities.create', 'activities.assign', 'activities.complete',
                'chatter.view', 'chatter.comment', 'sla.view', 'saved-views.manage',
            ],
            'Compliance Officer' => [
                'workflows.view', 'workflow-instances.view', 'workflow-instances.transition',
                'tasks.view', 'tasks.complete', 'tasks.review',
                'approvals.view', 'approvals.decide',
                'documents.view', 'documents.download', 'documents.review', 'documents.reject',
                'activities.view', 'activities.create', 'activities.complete',
                'chatter.view', 'chatter.comment', 'sla.view', 'saved-views.manage',
            ],
            'Finance Approver' => [
                'workflow-instances.view', 'tasks.view', 'approvals.view', 'approvals.decide',
                'documents.view', 'documents.download', 'activities.view', 'chatter.view', 'chatter.comment', 'sla.view', 'saved-views.manage',
            ],
            'Credit Committee Approver' => [
                'workflow-instances.view', 'approvals.view', 'approvals.decide',
                'documents.view', 'documents.download', 'chatter.view', 'sla.view', 'saved-views.manage',
            ],
            'Executive Approver' => [
                'workflow-instances.view', 'approvals.view', 'approvals.decide',
                'documents.view', 'documents.download', 'chatter.view', 'sla.view', 'saved-views.manage',
            ],
            'Collection Officer' => [
                'workflow-instances.view', 'workflow-instances.transition',
                'tasks.view', 'tasks.create', 'tasks.update', 'tasks.complete',
                'documents.view', 'documents.upload', 'documents.download',
                'activities.view', 'activities.create', 'activities.complete',
                'chatter.view', 'chatter.comment', 'sla.view', 'saved-views.manage',
            ],
        ];

        foreach ($roleGrants as $roleName => $perms) {
            $role = Role::query()->where('name', $roleName)->first();
            if ($role) {
                $role->givePermissionTo($perms);
            }
        }
    }
}
