<?php

namespace Database\Seeders;

use App\Models\ApprovalAuthorityRule;
use App\Models\Committee;
use App\Models\Department;
use App\Models\Position;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class EnterpriseOrgAndRbacSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedOfficialOrgStructure();
        $this->seedCommitteesAndAuthorityRules();
        $this->seedEnterpriseRolesAndPermissions();
    }

    private function seedOfficialOrgStructure(): void
    {
        // Official 10 Departments & 28 Positions per REV. 2026.13 Organizational Chart
        $org = [
            'DEPT-FIN' => ['Finance', 'Finance management, disbursements, and client services', [
                ['POS-FIN-MGR', 'Finance Manager'],
                ['POS-FIN-ADM', 'Finance Admin and Client Services'],
            ]],
            'DEPT-ACC' => ['Accounting', 'Accounts payable, accounts receivable, and general accounting', [
                ['POS-ACC-AP', 'Accounts Payable'],
                ['POS-ACC-AR', 'Accounts Receivable'],
                ['POS-ACC-ASST', 'Accounting Assistant'],
                ['POS-ACC-CONS', 'Accounting Consultant'],
            ]],
            'DEPT-IT' => ['IT', 'Information technology, infrastructure, and security operations', [
                ['POS-IT-TECH', 'IT Technician'],
                ['POS-IT-MKT', 'IT and Marketing'],
            ]],
            'DEPT-MKT' => ['Marketing', 'Marketing campaigns and lead generation', [
                ['POS-MKT-ASSOC', 'Marketing Associate'],
            ]],
            'DEPT-COL' => ['Collections', 'Pre-due reminders, extension screening, and post-due collections', [
                ['POS-COL-OFF', 'Collections Officer'],
                ['POS-COL-ACC', 'Collections Accounting Officer'],
                ['POS-COL-LEG', 'Collections and Legal Support'],
            ]],
            'DEPT-CAD' => ['Credit Assessment Department', 'Credit assessment, internal/external CI, and financial analysis', [
                ['POS-CAD-MGR', 'Credit Assessment Manager'],
                ['POS-CAD-INT', 'Internal Credit Assessment Officer'],
                ['POS-CAD-EXT', 'External Credit Assessment Officer'],
            ]],
            'DEPT-LEG' => ['Legal', 'Corporate governance, formal demand review, and legal filings', [
                ['POS-LEG-GOV', 'Corporate Governance Officer'],
            ]],
            'DEPT-COMP' => ['Compliance', 'Compliance review, AML/PEP/Sanctions, and data privacy', [
                ['POS-COMP-CCO', 'Chief Compliance Officer'],
                ['POS-COMP-MGR', 'Compliance Manager'],
                ['POS-COMP-DPO', 'Data Privacy Officer'],
                ['POS-LDOC-OFF', 'Loan Documentation and Servicing Officer'],
                ['POS-OFF-ADM', 'Office Administrator'],
            ]],
            'DEPT-HR' => ['Human Resources', 'Employee lifecycle, HR operations, and onboarding', [
                ['POS-HR-MGR', 'HR Manager'],
                ['POS-HR-ASSOC', 'HR Associate'],
            ]],
            'DEPT-SALES' => ['Sales', 'Client relations, lead qualification, and loan origination', [
                ['POS-CRO', 'Client Relations Officer'],
            ]],
        ];

        $legacyOrExecutiveUnits = [
            'DEPT-EXEC' => 'executive_unit',
            'DEPT-CR' => 'legacy_unit',
            'DEPT-LDOC' => 'legacy_unit',
            'DEPT-ADM' => 'legacy_unit',
        ];
        foreach ($legacyOrExecutiveUnits as $unitCode => $unitType) {
            Department::query()->where('code', $unitCode)->update(['unit_type' => $unitType]);
        }

        foreach ($org as $code => [$name, $desc, $positions]) {
            $dept = Department::query()->updateOrCreate(
                ['code' => $code],
                ['name' => $name, 'description' => $desc, 'is_active' => true, 'unit_type' => 'official_department'],
            );

            foreach ($positions as [$posCode, $title]) {
                $existing = Position::query()
                    ->where('code', $posCode)
                    ->orWhere(fn ($q) => $q->where('department_id', $dept->id)->where('title', $title))
                    ->first();

                if ($existing) {
                    $existing->update(['department_id' => $dept->id, 'title' => $title, 'code' => $posCode, 'is_active' => true]);
                } else {
                    Position::query()->create(['department_id' => $dept->id, 'title' => $title, 'code' => $posCode, 'is_active' => true]);
                }
            }
        }
    }

    private function seedCommitteesAndAuthorityRules(): void
    {
        Committee::query()->updateOrCreate(
            ['code' => 'CRECOM'],
            [
                'name' => 'Credit Committee',
                'meeting_schedule_rule' => 'Weekly on Wednesdays (configurable for holidays)',
                'cutoff_rule' => 'Completed files ready by Tuesday cutoff',
                'is_active' => true,
            ],
        );

        // Thresholds are blank in the uploaded Credit Approval Memo; keep pending_configuration
        $rules = [
            ['AUTH-CH', 'Credit Head', 'CAD Manager', false],
            ['AUTH-CC', 'Credit Committee', 'Credit Committee Approver', true],
            ['AUTH-CEO', 'President / CEO', 'Chief Executive Officer', true],
        ];

        foreach ($rules as [$code, $tier, $roleName, $requiresCommittee]) {
            ApprovalAuthorityRule::query()->firstOrCreate(
                ['code' => $code],
                [
                    'authority_tier' => $tier,
                    'role_name' => $roleName,
                    'requires_committee' => $requiresCommittee,
                    'config_status' => 'pending_configuration',
                ],
            );
        }
    }

    private function seedEnterpriseRolesAndPermissions(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'executive.dashboard',
            'board.view',
            'approval-authority.view',
            'approval-authority.configure',
            'committees.view',
            'committees.manage',
            'crm.view', 'crm.create', 'crm.update', 'crm.convert', 'crm.delete',
            'loan-computations.view', 'loan-computations.manage',
            'disbursements.view', 'disbursements.prepare', 'disbursements.approve', 'disbursements.release',
            'servicing.view', 'servicing.manage', 'payments.record', 'payments.reverse',
            'cheques.view', 'cheques.manage', 'cheques.countersign',
            'collections.view', 'collections.manage',
            'extensions.view', 'extensions.screen', 'extensions.decide', 'extensions.confirm-fee',
            'accounting.view', 'accounting.post',
            'legal.view', 'legal.manage',
            'hr.view', 'hr.manage',
            'marketing.view', 'marketing.manage',
            'it.view', 'it.manage',
            'reports.view', 'reports.export',
            'admin.dashboard',
            'roles.view', 'roles.manage',
            'permissions.view', 'permissions.manage',
            'departments.view', 'departments.manage',
            'positions.view', 'positions.manage',
            'users.view', 'users.create', 'users.manage',
            'audit-logs.view', 'security-events.view', 'security-events.manage',
            'settings.view', 'settings.manage',
        ];

        foreach ($permissions as $perm) {
            Permission::findOrCreate($perm, 'web');
        }

        $roles = [
            'Chief Executive Officer' => [
                'executive.dashboard', 'board.view', 'approval-authority.view', 'approval-authority.configure',
                'committees.view', 'committees.manage', 'clients.view', 'loan-applications.view',
                'financial-assessments.view', 'credit-committee.view', 'credit-committee.decide',
                'approvals.view', 'approvals.decide', 'disbursements.view', 'disbursements.approve',
                'servicing.view', 'collections.view', 'legal.view', 'reports.view', 'reports.export',
                'dashboards.credit-assessment', 'workflow-instances.view',
            ],
            'Chief Operating Officer' => [
                'executive.dashboard', 'board.view', 'approval-authority.view', 'committees.view',
                'clients.view', 'loan-applications.view', 'servicing.view', 'collections.view',
                'reports.view', 'reports.export', 'dashboards.credit-assessment',
            ],
            'Finance Manager' => [
                'disbursements.view', 'disbursements.prepare', 'disbursements.approve',
                'cheques.view', 'cheques.countersign', 'extensions.view', 'extensions.decide',
                'accounting.view', 'reports.view', 'loan-computations.view', 'loan-computations.manage',
            ],
            'Collection Officer' => [
                'clients.view', 'servicing.view', 'cheques.view',
                'collections.view', 'collections.manage', 'extensions.view',
            ],
            'Collections Accounting Officer' => [
                'clients.view', 'servicing.view', 'payments.record',
                'cheques.view', 'cheques.manage', 'cheques.countersign',
                'collections.view', 'collections.manage',
                'extensions.view', 'extensions.screen', 'extensions.confirm-fee',
            ],
            'Legal Counsel' => [
                'clients.view', 'loan-applications.view', 'collections.view',
                'legal.view', 'legal.manage', 'documents.view', 'documents.download',
            ],
            'HR Manager' => ['hr.view', 'hr.manage', 'departments.view', 'positions.view'],
            'Marketing Associate' => ['crm.view', 'crm.create', 'crm.update', 'marketing.view', 'marketing.manage'],
            'IT Technician' => ['it.view', 'it.manage'],
        ];

        foreach ($roles as $roleName => $perms) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->givePermissionTo($perms);
        }

        // Also grant CRM + Computation + Servicing visibility to CRO & Admin where appropriate
        Role::findOrCreate('Client Relations Officer', 'web')->givePermissionTo([
            'crm.view', 'crm.create', 'crm.update', 'crm.convert', 'loan-computations.view',
        ]);
        Role::findOrCreate('Loan Documentation Officer', 'web')->givePermissionTo([
            'loan-computations.view', 'loan-computations.manage', 'servicing.view', 'servicing.manage', 'cheques.view', 'cheques.manage',
        ]);
        $sysAdmin = Role::findOrCreate('System Administrator', 'web');
        $sysAdmin->givePermissionTo([
            'admin.dashboard',
            'users.view', 'users.create', 'users.manage',
            'roles.view', 'roles.manage',
            'permissions.view', 'permissions.manage',
            'departments.view', 'departments.manage',
            'positions.view', 'positions.manage',
            'audit-logs.view',
            'security-events.view', 'security-events.manage',
            'settings.view', 'settings.manage',
            'workflows.view', 'workflows.create', 'workflows.update',
            'workflow-instances.view',
            'tasks.view', 'documents.view', 'activities.view',
            'sla.view', 'sla.manage', 'saved-views.manage',
            'approval-authority.view', 'committees.view',
            'it.view', 'it.manage', 'hr.view', 'marketing.view',
            'reports.view',
        ]);
        // Enforce SoD: Technical System Administrator must never be a financial or credit approver
        $sysAdmin->revokePermissionTo([
            'credit-committee.decide', 'approvals.decide', 'disbursements.approve',
            'disbursements.release', 'extensions.decide', 'accounting.post', 'approval-authority.configure',
        ]);

        // Ensure operational roles have complete workspace permissions for their dashboards
        Role::findOrCreate('CAD Manager', 'web')->givePermissionTo([
            'dashboards.credit-assessment', 'clients.view', 'loan-applications.view', 'loan-applications.intake',
            'industries.manage', 'workflow-instances.view', 'approvals.view', 'approvals.decide', 'tasks.view', 'documents.view',
        ]);
        Role::findOrCreate('Compliance Officer', 'web')->givePermissionTo([
            'compliance-screenings.view', 'compliance-screenings.manage', 'compliance-screenings.certify',
            'clients.view', 'loan-applications.view', 'documents.view', 'reports.view',
        ]);
        Role::findOrCreate('IT Technician', 'web')->givePermissionTo([
            'it.view', 'it.manage', 'departments.view', 'security-events.view',
        ]);
        Role::findOrCreate('Credit Committee Approver', 'web')->givePermissionTo([
            'dashboards.credit-assessment', 'clients.view', 'loan-applications.view',
            'credit-committee.view', 'credit-committee.decide', 'approvals.view', 'approvals.decide', 'documents.view',
        ]);
        Role::findOrCreate('Finance Approver', 'web')->givePermissionTo([
            'disbursements.view', 'disbursements.approve', 'servicing.view', 'cheques.view', 'cheques.countersign',
            'extensions.view', 'extensions.decide', 'approvals.view', 'approvals.decide',
        ]);
        Role::findOrCreate('Executive Approver', 'web')->givePermissionTo([
            'executive.dashboard', 'clients.view', 'loan-applications.view', 'approvals.view', 'approvals.decide', 'reports.view',
        ]);
        Role::findOrCreate('Security Administrator', 'web')->givePermissionTo([
            'admin.dashboard', 'users.view', 'security-events.view', 'security-events.manage', 'audit-logs.view', 'roles.view', 'permissions.view',
        ]);

        // Enforce SoD: CEO has business visibility/authority without infrastructure/RBAC admin
        $ceo = Role::findOrCreate('Chief Executive Officer', 'web');
        $ceo->revokePermissionTo([
            'users.create', 'users.manage', 'roles.manage', 'permissions.manage', 'settings.manage', 'security-events.manage',
        ]);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
