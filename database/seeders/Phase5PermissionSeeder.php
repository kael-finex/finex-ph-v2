<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class Phase5PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            // Clients & Borrowers
            'clients.view',
            'clients.create',
            'clients.update',
            'clients.review-duplicates',
            'industries.manage',
            // Loan Applications & Origination
            'loan-applications.view',
            'loan-applications.create',
            'loan-applications.update',
            'loan-applications.endorse',
            'loan-applications.intake',
            'loan-applications.return',
            'loan-applications.transition',
            // Credit Verification & Investigation
            'credit-verifications.view',
            'credit-verifications.manage',
            'credit-investigations.view',
            'credit-investigations.manage',
            'credit-investigations.review',
            // Financial Assessment (restricted)
            'financial-assessments.view',
            'financial-assessments.manage',
            'financial-assessments.approve',
            // Compliance Screening (strictly restricted)
            'compliance-screenings.view',
            'compliance-screenings.manage',
            'compliance-screenings.certify',
            // Credit Committee & Decisions
            'credit-committee.view',
            'credit-committee.decide',
            // Insurance & Loan Documentation & Handoffs
            'insurance.view',
            'insurance.manage',
            'loan-documentation.view',
            'loan-documentation.manage',
            'handoffs.view',
            'handoffs.manage',
            'handoffs.acknowledge',
            // Role-based Dashboards
            'dashboards.credit-assessment',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $rolePermissions = [
            'Client Relations Officer' => [
                'clients.view', 'clients.create', 'clients.update',
                'loan-applications.view', 'loan-applications.create', 'loan-applications.update',
                'loan-applications.endorse', 'loan-applications.transition',
                'documents.view', 'documents.upload', 'documents.download',
                'tasks.view', 'tasks.complete', 'activities.view', 'activities.create',
                'chatter.view', 'chatter.comment', 'handoffs.view', 'handoffs.manage',
                'insurance.view', 'loan-documentation.view', 'dashboards.credit-assessment',
                'workflow-instances.view', 'workflow-instances.transition',
            ],
            'Internal CAD Officer' => [
                'clients.view', 'clients.review-duplicates',
                'loan-applications.view', 'loan-applications.intake', 'loan-applications.return', 'loan-applications.transition',
                'credit-verifications.view', 'credit-verifications.manage',
                'credit-investigations.view', 'credit-investigations.manage',
                'documents.view', 'documents.upload', 'documents.download', 'documents.review', 'documents.reject',
                'tasks.view', 'tasks.create', 'tasks.assign', 'tasks.complete',
                'chatter.view', 'chatter.comment', 'handoffs.view', 'handoffs.acknowledge',
                'sla.view', 'dashboards.credit-assessment',
                'workflow-instances.view', 'workflow-instances.transition',
            ],
            'External CAD Officer' => [
                'clients.view', 'loan-applications.view',
                'credit-investigations.view', 'credit-investigations.manage',
                'documents.view', 'documents.upload', 'documents.download',
                'tasks.view', 'tasks.complete', 'chatter.view', 'chatter.comment',
                'dashboards.credit-assessment', 'workflow-instances.view',
            ],
            'Credit Analyst' => [
                'clients.view', 'loan-applications.view',
                'credit-verifications.view', 'credit-investigations.view',
                'financial-assessments.view', 'financial-assessments.manage',
                'documents.view', 'documents.download', 'tasks.view', 'tasks.complete',
                'chatter.view', 'chatter.comment', 'dashboards.credit-assessment',
                'workflow-instances.view',
            ],
            'CAD Manager' => [
                'clients.view', 'clients.review-duplicates',
                'loan-applications.view', 'loan-applications.intake', 'loan-applications.return', 'loan-applications.transition',
                'credit-verifications.view', 'credit-verifications.manage',
                'credit-investigations.view', 'credit-investigations.review',
                'financial-assessments.view', 'financial-assessments.manage', 'financial-assessments.approve',
                'credit-committee.view', 'handoffs.view', 'handoffs.manage', 'handoffs.acknowledge',
                'documents.view', 'documents.download', 'documents.review', 'documents.reject',
                'tasks.view', 'tasks.create', 'tasks.assign', 'tasks.review',
                'sla.view', 'dashboards.credit-assessment',
                'workflow-instances.view', 'workflow-instances.transition',
            ],
            'Compliance Officer' => [
                'clients.view', 'loan-applications.view',
                'compliance-screenings.view', 'compliance-screenings.manage', 'compliance-screenings.certify',
                'documents.view', 'documents.download', 'tasks.view', 'tasks.complete',
                'chatter.view', 'chatter.comment', 'dashboards.credit-assessment',
                'workflow-instances.view', 'workflow-instances.transition',
            ],
            'Credit Committee Approver' => [
                'clients.view', 'loan-applications.view', 'loan-applications.transition',
                'financial-assessments.view', 'compliance-screenings.view',
                'credit-committee.view', 'credit-committee.decide',
                'approvals.view', 'approvals.decide', 'documents.view', 'documents.download',
                'chatter.view', 'chatter.comment', 'dashboards.credit-assessment',
                'workflow-instances.view', 'workflow-instances.transition',
            ],
            'Office Admin' => [
                'clients.view', 'loan-applications.view', 'loan-applications.transition',
                'insurance.view', 'insurance.manage',
                'documents.view', 'documents.upload', 'documents.download',
                'tasks.view', 'tasks.complete', 'dashboards.credit-assessment',
            ],
            'Loan Documentation Officer' => [
                'clients.view', 'loan-applications.view', 'loan-applications.transition',
                'loan-documentation.view', 'loan-documentation.manage',
                'handoffs.view', 'handoffs.manage', 'handoffs.acknowledge',
                'documents.view', 'documents.upload', 'documents.download',
                'tasks.view', 'tasks.complete', 'dashboards.credit-assessment',
                'workflow-instances.view', 'workflow-instances.transition',
            ],
            'Executive Approver' => [
                'clients.view', 'loan-applications.view',
                'financial-assessments.view', 'credit-committee.view', 'credit-committee.decide',
                'approvals.view', 'approvals.decide', 'dashboards.credit-assessment',
            ],
            // System Administrator manages configuration/clients/applications structure,
            // NEVER unrestricted compliance screenings, financial approvals, or committee decisions (SoD).
            'System Administrator' => [
                'clients.view', 'clients.create', 'clients.update', 'clients.review-duplicates',
                'industries.manage',
                'loan-applications.view', 'loan-applications.create', 'loan-applications.update',
                'loan-applications.endorse', 'loan-applications.intake', 'loan-applications.return', 'loan-applications.transition',
                'credit-verifications.view', 'credit-investigations.view',
                'insurance.view', 'insurance.manage',
                'loan-documentation.view', 'loan-documentation.manage',
                'handoffs.view', 'handoffs.manage', 'handoffs.acknowledge',
                'dashboards.credit-assessment',
            ],
        ];

        foreach ($rolePermissions as $roleName => $perms) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->givePermissionTo($perms);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
