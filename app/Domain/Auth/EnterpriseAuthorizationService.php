<?php

namespace App\Domain\Auth;

use App\Models\Department;
use App\Models\User;
use Spatie\Permission\PermissionRegistrar;

class EnterpriseAuthorizationService
{
    /**
     * Authoritative mapping of official roles (plus archived legacy fallbacks) to default dashboards.
     */
    public const ROLE_DASHBOARDS = [
        'Developer' => '/admin',
        'Chief Executive Officer' => '/executive/dashboard',
        'Chief Operating Officer' => '/executive/dashboard',
        'Sales Manager' => '/crm/leads',
        'Client Relations Officer' => '/crm/leads',
        'User' => '/crm/leads',
        'Credit Assessment Department' => '/opportunities',
        'Credit Investigator' => '/opportunities',
        'Human Resources' => '/opportunities',
        // Archived legacy role fallbacks
        'System Administrator' => '/admin',
        'Security Administrator' => '/admin/security-events',
        'Executive Approver' => '/executive/dashboard',
        'Credit Committee Approver' => '/lending/dashboard',
        'CAD Manager' => '/lending/dashboard',
        'Internal CAD Officer' => '/lending/applications',
        'External CAD Officer' => '/lending/applications',
        'Credit Analyst' => '/lending/applications',
        'Finance Manager' => '/lending/servicing',
        'Finance Approver' => '/lending/servicing',
        'Loan Documentation Officer' => '/lending/servicing',
        'Collection Officer' => '/collections',
        'Collections Accounting Officer' => '/collections',
        'Compliance Officer' => '/compliance',
        'Legal Counsel' => '/legal',
        'HR Manager' => '/operations',
        'Marketing Associate' => '/crm/leads',
        'IT Technician' => '/operations',
        'Office Admin' => '/operations',
    ];

    /**
     * Authoritative mapping of roles to their primary official department code.
     */
    public const ROLE_PRIMARY_DEPARTMENTS = [
        'Developer' => 'DEPT-IT',
        'Chief Executive Officer' => 'DEPT-EXEC',
        'Chief Operating Officer' => 'DEPT-EXEC',
        'Sales Manager' => 'DEPT-SALES',
        'Client Relations Officer' => 'DEPT-SALES',
        'User' => 'DEPT-SALES',
        'Credit Assessment Department' => 'DEPT-CAD',
        'Credit Investigator' => 'DEPT-CAD',
        'Human Resources' => 'DEPT-HR',
        // Archived legacy role fallbacks
        'System Administrator' => 'DEPT-IT',
        'Security Administrator' => 'DEPT-IT',
        'Executive Approver' => 'DEPT-EXEC',
        'Credit Committee Approver' => 'DEPT-CAD',
        'CAD Manager' => 'DEPT-CAD',
        'Internal CAD Officer' => 'DEPT-CAD',
        'External CAD Officer' => 'DEPT-CAD',
        'Credit Analyst' => 'DEPT-CAD',
        'Finance Manager' => 'DEPT-FIN',
        'Finance Approver' => 'DEPT-FIN',
        'Loan Documentation Officer' => 'DEPT-COMP',
        'Collection Officer' => 'DEPT-COL',
        'Collections Accounting Officer' => 'DEPT-COL',
        'Compliance Officer' => 'DEPT-COMP',
        'Legal Counsel' => 'DEPT-LEG',
        'HR Manager' => 'DEPT-HR',
        'Marketing Associate' => 'DEPT-MKT',
        'IT Technician' => 'DEPT-IT',
        'Office Admin' => 'DEPT-COMP',
    ];

    /**
     * Technical administration roles that must never hold financial approval powers.
     */
    public const TECHNICAL_ADMIN_ROLES = [
        'Developer',
        'System Administrator',
        'Security Administrator',
    ];

    public const RESTRICTED_FINANCIAL_APPROVAL_PERMISSIONS = [
        'credit-committee.decide',
        'approvals.decide',
        'disbursements.approve',
        'disbursements.release',
        'extensions.decide',
        'accounting.post',
        'approval-authority.configure',
    ];

    public const RESTRICTED_TECH_ADMIN_PERMISSIONS = [
        'users.create',
        'users.manage',
        'roles.manage',
        'permissions.manage',
        'settings.manage',
        'security-events.manage',
    ];

    /**
     * Single authoritative Enterprise Application Registry.
     * Every route must correspond to an implemented route in routes/web.php.
     *
     * @return array<int, array<string, mixed>>
     */
    public function applicationCatalog(): array
    {
        return [
            // Dashboard & Executive
            ['id' => 'dashboard', 'name' => 'My Workspace', 'description' => 'Role-aware operational home', 'icon' => 'LayoutGrid', 'route' => '/dashboard', 'group' => 'Dashboard', 'requiredPermission' => null, 'departmentScope' => null, 'availableViews' => ['dashboard'], 'defaultView' => 'dashboard', 'available' => true, 'order' => 1],
            ['id' => 'executive', 'name' => 'Executive Dashboard', 'description' => 'CEO portfolio, pipeline, SLA & governance', 'icon' => 'Landmark', 'route' => '/executive/dashboard', 'group' => 'Executive & Governance', 'requiredPermission' => 'executive.dashboard', 'departmentScope' => 'DEPT-EXEC', 'availableViews' => ['dashboard'], 'defaultView' => 'dashboard', 'available' => true, 'order' => 2],
            ['id' => 'org-chart', 'name' => 'Organization Chart', 'description' => '10-dept org chart, Board & CRECOM', 'icon' => 'Building2', 'route' => '/organization/chart', 'group' => 'Executive & Governance', 'requiredPermission' => 'departments.view', 'departmentScope' => null, 'availableViews' => ['dashboard', 'list'], 'defaultView' => 'dashboard', 'available' => true, 'order' => 3],
            ['id' => 'dept-workspace', 'name' => 'Department Workspace', 'description' => 'Departmental Kanban, tasks & handoffs', 'icon' => 'Briefcase', 'route' => '/departments/workspace', 'group' => 'Executive & Governance', 'requiredPermission' => null, 'departmentScope' => null, 'availableViews' => ['kanban', 'list'], 'defaultView' => 'kanban', 'available' => true, 'order' => 4],
            ['id' => 'reports', 'name' => 'Reports & Analytics', 'description' => 'Pipeline, servicing & exportable analytics', 'icon' => 'BarChart3', 'route' => '/reports', 'group' => 'Reports', 'requiredPermission' => 'reports.view', 'departmentScope' => null, 'availableViews' => ['list', 'kanban', 'graph', 'pivot', 'calendar'], 'defaultView' => 'list', 'available' => true, 'order' => 4],

            // CRM & Sales
            ['id' => 'crm-leads', 'name' => 'Leads', 'description' => 'Provisional 7-stage Leads Kanban & List', 'icon' => 'Briefcase', 'route' => '/crm/leads', 'group' => 'CRM & Sales', 'requiredPermission' => 'crm.view', 'departmentScope' => 'DEPT-SALES', 'availableViews' => ['kanban', 'list'], 'defaultView' => 'kanban', 'available' => true, 'order' => 10],
            ['id' => 'opportunities', 'name' => 'Opportunities', 'description' => 'Canonical 8-stage Lending Deals Kanban & List', 'icon' => 'GitBranch', 'route' => '/opportunities', 'group' => 'CRM & Sales', 'requiredPermission' => 'loan-applications.view', 'departmentScope' => null, 'availableViews' => ['kanban', 'list'], 'defaultView' => 'kanban', 'available' => true, 'order' => 11],
            ['id' => 'clients', 'name' => 'Clients & Borrowers', 'description' => 'Individual & corporate borrower profiles', 'icon' => 'Users', 'route' => '/lending/clients', 'group' => 'CRM & Sales', 'requiredPermission' => 'clients.view', 'departmentScope' => null, 'availableViews' => ['list', 'form'], 'defaultView' => 'list', 'available' => true, 'order' => 12],

            // Credit Assessment
            ['id' => 'credit-assessment', 'name' => 'Credit Assessment', 'description' => 'CAD dashboard & 34-step SLA overview', 'icon' => 'Landmark', 'route' => '/lending/dashboard', 'group' => 'Credit Assessment', 'requiredPermission' => 'dashboards.credit-assessment', 'departmentScope' => 'DEPT-CAD', 'availableViews' => ['dashboard'], 'defaultView' => 'dashboard', 'available' => true, 'order' => 20],
            ['id' => 'loan-applications', 'name' => 'Loan Applications', 'description' => 'BP-001 origination & Credit Kanban', 'icon' => 'FileText', 'route' => '/lending/applications', 'group' => 'Credit Assessment', 'requiredPermission' => 'loan-applications.view', 'departmentScope' => 'DEPT-CAD', 'availableViews' => ['kanban', 'list', 'form'], 'defaultView' => 'kanban', 'available' => true, 'order' => 21],
            ['id' => 'checklists', 'name' => 'Industry Checklists', 'description' => '48-item E/C/V catalog & CAD review', 'icon' => 'FileCheck2', 'route' => '/lending/checklists', 'group' => 'Credit Assessment', 'requiredPermission' => 'loan-applications.view', 'departmentScope' => 'DEPT-CAD', 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 22],

            // Loan Management & Finance
            ['id' => 'loan-servicing', 'name' => 'Loan Servicing & Disbursement', 'description' => 'LCPS computation, maker-checker release & receipts', 'icon' => 'Landmark', 'route' => '/lending/servicing', 'group' => 'Loan Management', 'requiredPermission' => 'servicing.view', 'departmentScope' => 'DEPT-FIN', 'availableViews' => ['list', 'form'], 'defaultView' => 'list', 'available' => true, 'order' => 30],

            // Collections
            ['id' => 'collections', 'name' => 'Collections & PDCs', 'description' => 'BP-002..004, AR projections & E1–E9 extensions', 'icon' => 'Gavel', 'route' => '/collections', 'group' => 'Collections', 'requiredPermission' => 'collections.view', 'departmentScope' => 'DEPT-COL', 'availableViews' => ['list', 'kanban'], 'defaultView' => 'list', 'available' => true, 'order' => 40],

            // Accounting, Legal, Compliance & Ops
            ['id' => 'accounting', 'name' => 'Accounting & GL', 'description' => 'Double-entry journals & COA governance', 'icon' => 'BookOpen', 'route' => '/accounting', 'group' => 'Accounting', 'requiredPermission' => 'accounting.view', 'departmentScope' => 'DEPT-ACC', 'availableViews' => ['list', 'form'], 'defaultView' => 'list', 'available' => true, 'order' => 50],
            ['id' => 'legal', 'name' => 'Legal & Formal Demand', 'description' => 'Legal endorsements, BP 22 & legal holds', 'icon' => 'Scale', 'route' => '/legal', 'group' => 'Legal & Compliance', 'requiredPermission' => 'legal.view', 'departmentScope' => 'DEPT-LEG', 'availableViews' => ['list', 'form'], 'defaultView' => 'list', 'available' => true, 'order' => 51],
            ['id' => 'compliance-ops', 'name' => 'Compliance & Data Privacy', 'description' => 'AMLA/CIC/DST reports & DPO requests', 'icon' => 'ShieldCheck', 'route' => '/compliance', 'group' => 'Legal & Compliance', 'requiredPermission' => 'compliance-screenings.view', 'departmentScope' => 'DEPT-COMP', 'availableViews' => ['list', 'form'], 'defaultView' => 'list', 'available' => true, 'order' => 52],
            ['id' => 'operations', 'name' => 'Enterprise Operations', 'description' => 'HR, Marketing, IT tickets & comms logs', 'icon' => 'Briefcase', 'route' => '/operations', 'group' => 'Enterprise Operations', 'requiredPermission' => 'hr.view', 'departmentScope' => null, 'availableViews' => ['list', 'form'], 'defaultView' => 'list', 'available' => true, 'order' => 55],

            // Workflow & Collaboration
            ['id' => 'workflows', 'name' => 'Workflow Instances', 'description' => 'Live workflow Kanban boards & stages', 'icon' => 'Workflow', 'route' => '/workflows/instances', 'group' => 'Workflow & Collaboration', 'requiredPermission' => 'workflow-instances.view', 'departmentScope' => null, 'availableViews' => ['kanban', 'list'], 'defaultView' => 'kanban', 'available' => true, 'order' => 60],
            ['id' => 'workflow-definitions', 'name' => 'Workflow Definitions', 'description' => 'Configure stages, steps & transition gates', 'icon' => 'GitBranch', 'route' => '/workflows/definitions', 'group' => 'Workflow & Collaboration', 'requiredPermission' => 'workflows.view', 'departmentScope' => null, 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 61],
            ['id' => 'my-work', 'name' => 'My Work & Tasks', 'description' => 'Assigned operational tasks & checklists', 'icon' => 'CheckSquare', 'route' => '/workflows/tasks', 'group' => 'Workflow & Collaboration', 'requiredPermission' => 'tasks.view', 'departmentScope' => null, 'availableViews' => ['list', 'kanban'], 'defaultView' => 'list', 'available' => true, 'order' => 62],
            ['id' => 'approvals', 'name' => 'Approval Inbox', 'description' => 'Pending governance & workflow approvals', 'icon' => 'FileCheck2', 'route' => '/workflows/approvals', 'group' => 'Workflow & Collaboration', 'requiredPermission' => 'approvals.view', 'departmentScope' => null, 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 63],
            ['id' => 'documents', 'name' => 'Document Vault', 'description' => 'Encrypted borrower & loan documents', 'icon' => 'FileText', 'route' => '/workflows/documents', 'group' => 'Workflow & Collaboration', 'requiredPermission' => 'documents.view', 'departmentScope' => null, 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 64],
            ['id' => 'activities', 'name' => 'Activity Calendar', 'description' => 'Scheduled activities & follow-ups', 'icon' => 'Calendar', 'route' => '/workflows/activities', 'group' => 'Workflow & Collaboration', 'requiredPermission' => 'activities.view', 'departmentScope' => null, 'availableViews' => ['calendar', 'activity'], 'defaultView' => 'calendar', 'available' => true, 'order' => 65],
            ['id' => 'sla', 'name' => 'SLA & TAT Monitor', 'description' => 'Breach tracking & turnaround policies', 'icon' => 'Clock', 'route' => '/workflows/sla', 'group' => 'Workflow & Collaboration', 'requiredPermission' => 'sla.view', 'departmentScope' => null, 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 66],
            ['id' => 'saved-views', 'name' => 'Saved Views', 'description' => 'Personal saved filters & view layouts', 'icon' => 'Bookmark', 'route' => '/workflows/saved-views', 'group' => 'Workflow & Collaboration', 'requiredPermission' => 'saved-views.manage', 'departmentScope' => null, 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 67],
            ['id' => 'notifications', 'name' => 'Notifications', 'description' => 'Alerts & real-time updates', 'icon' => 'Bell', 'route' => '/notifications', 'group' => 'Workflow & Collaboration', 'requiredPermission' => null, 'departmentScope' => null, 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 68],

            // System Administration
            ['id' => 'admin-dashboard', 'name' => 'Admin Dashboard', 'description' => 'System health, users, queues & security overview', 'icon' => 'ShieldCheck', 'route' => '/admin', 'group' => 'Administration', 'requiredPermission' => 'admin.dashboard', 'departmentScope' => 'DEPT-IT', 'availableViews' => ['dashboard'], 'defaultView' => 'dashboard', 'available' => true, 'order' => 70],
            ['id' => 'users', 'name' => 'User Management', 'description' => 'Staff accounts, lifecycle & activations', 'icon' => 'Users', 'route' => '/admin/users', 'group' => 'Administration', 'requiredPermission' => 'users.view', 'departmentScope' => null, 'availableViews' => ['list', 'form'], 'defaultView' => 'list', 'available' => true, 'order' => 71],
            ['id' => 'roles', 'name' => 'Roles', 'description' => 'RBAC role definitions & assignments', 'icon' => 'ShieldCheck', 'route' => '/admin/roles', 'group' => 'Administration', 'requiredPermission' => 'roles.view', 'departmentScope' => null, 'availableViews' => ['list', 'form'], 'defaultView' => 'list', 'available' => true, 'order' => 72],
            ['id' => 'permissions', 'name' => 'Permissions', 'description' => 'Granular capability catalog', 'icon' => 'KeyRound', 'route' => '/admin/permissions', 'group' => 'Administration', 'requiredPermission' => 'permissions.view', 'departmentScope' => null, 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 73],
            ['id' => 'departments', 'name' => 'Departments', 'description' => 'Official departments & org units', 'icon' => 'Building2', 'route' => '/admin/departments', 'group' => 'Administration', 'requiredPermission' => 'departments.view', 'departmentScope' => null, 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 74],
            ['id' => 'positions', 'name' => 'Positions', 'description' => 'Official job titles & roles', 'icon' => 'Briefcase', 'route' => '/admin/positions', 'group' => 'Administration', 'requiredPermission' => 'positions.view', 'departmentScope' => null, 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 75],
            ['id' => 'audit-logs', 'name' => 'Audit Logs', 'description' => 'Immutable financial & security trail', 'icon' => 'Activity', 'route' => '/admin/audit-logs', 'group' => 'Administration', 'requiredPermission' => 'audit-logs.view', 'departmentScope' => null, 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 76],
            ['id' => 'security-events', 'name' => 'Security Events', 'description' => 'Auth, MFA & anomaly monitoring', 'icon' => 'ShieldAlert', 'route' => '/admin/security-events', 'group' => 'Administration', 'requiredPermission' => 'security-events.view', 'departmentScope' => null, 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 77],
            ['id' => 'access-diagnostics', 'name' => 'Access Diagnostics', 'description' => 'Read-only effective permission inspector', 'icon' => 'SearchCheck', 'route' => '/admin/access-diagnostics', 'group' => 'Administration', 'requiredPermission' => 'roles.view', 'departmentScope' => null, 'availableViews' => ['dashboard'], 'defaultView' => 'dashboard', 'available' => true, 'order' => 78],
            ['id' => 'settings', 'name' => 'System Settings', 'description' => 'Application & integration settings', 'icon' => 'Settings2', 'route' => '/admin/settings', 'group' => 'Administration', 'requiredPermission' => 'settings.view', 'departmentScope' => null, 'availableViews' => ['form'], 'defaultView' => 'form', 'available' => true, 'order' => 79],
        ];
    }

    public function resolvePrimaryRole(User $user): ?string
    {
        return $user->getRoleNames()->first();
    }

    public function resolveDefaultDashboard(User $user): string
    {
        // Honor user's preferred default workspace if explicitly set and authorized
        if ($user->default_workspace) {
            $preferred = collect($this->applicationCatalog())->firstWhere('route', $user->default_workspace);
            if ($preferred && ($preferred['requiredPermission'] === null || $user->can($preferred['requiredPermission']))) {
                return $preferred['route'];
            }
        }

        foreach ($user->getRoleNames() as $roleName) {
            if (isset(self::ROLE_DASHBOARDS[$roleName])) {
                $target = self::ROLE_DASHBOARDS[$roleName];
                $app = collect($this->applicationCatalog())->firstWhere('route', $target);
                if (! $app || $app['requiredPermission'] === null || $user->can($app['requiredPermission'])) {
                    return $target;
                }
            }
        }

        return '/dashboard';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function resolveAvailableApplications(User $user): array
    {
        return collect($this->applicationCatalog())
            ->filter(fn (array $app) => $app['available'] && ($app['requiredPermission'] === null || $user->can($app['requiredPermission'])))
            ->sortBy('order')
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public function resolveSodRestrictions(User $user): array
    {
        $restrictions = [];

        if ($user->hasAnyRole(self::TECHNICAL_ADMIN_ROLES)) {
            $restrictions[] = 'Technical Administrator SoD: Cannot approve loans, release disbursements, decide extensions, or post GL entries.';
        }

        if ($user->hasRole('Chief Executive Officer')) {
            $restrictions[] = 'Executive SoD: Cannot directly administer RBAC roles, permissions, or system security infrastructure.';
        }

        return $restrictions;
    }

    public function diagnoseUser(User $user, ?Department $activeDept = null): array
    {
        $allApps = $this->applicationCatalog();
        $available = [];
        $hidden = [];

        foreach ($allApps as $app) {
            $perm = $app['requiredPermission'];
            if ($perm === null || $user->can($perm)) {
                $available[] = $app;
            } else {
                $hidden[] = [
                    'id' => $app['id'],
                    'name' => $app['name'],
                    'route' => $app['route'],
                    'requiredPermission' => $perm,
                    'reason' => "Missing permission [{$perm}]",
                ];
            }
        }

        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'account_status' => $user->account_status?->value ?? (string) $user->account_status,
                'has_mfa' => $user->hasEnrolledMfa(),
            ],
            'roles' => $user->getRoleNames()->values()->all(),
            'primary_role' => $this->resolvePrimaryRole($user),
            'departments' => $user->departmentMemberships()
                ->where('is_active', true)
                ->with('department:id,code,name')
                ->get()
                ->map(fn ($m) => [
                    'id' => $m->department?->id,
                    'code' => $m->department?->code,
                    'name' => $m->department?->name,
                    'is_primary' => $m->is_primary,
                ])->values()->all(),
            'active_department' => $activeDept ? [
                'id' => $activeDept->id,
                'code' => $activeDept->code,
                'name' => $activeDept->name,
            ] : null,
            'default_dashboard' => $this->resolveDefaultDashboard($user),
            'effective_permissions' => $user->getAllPermissions()->pluck('name')->sort()->values()->all(),
            'available_applications' => $available,
            'hidden_applications' => $hidden,
            'sod_restrictions' => $this->resolveSodRestrictions($user),
        ];
    }

    public function invalidatePermissionCache(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
