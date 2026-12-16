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
        'Finance Manager' => '/dashboard',
        'Finance Approver' => '/lending/servicing',
        'Loan Documentation Officer' => '/lending/servicing',
        'Collection Officer' => '/collections',
        'Collections Accounting Officer' => '/collections',
        'Compliance Officer' => '/compliance',
        'Legal Counsel' => '/legal',
        'HR Manager' => '/operations',
        'Marketing Associate' => '/crm/leads',
        'IT Technician' => '/dashboard',
        'Office Admin' => '/dashboard',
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
        'accounting.policy.approve',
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
     * Single authoritative Simplified 9-Role Navigation Catalog.
     * Every route maps to an implemented route in routes/web.php without duplicating records.
     *
     * @return array<int, array<string, mixed>>
     */
    public function applicationCatalog(): array
    {
        return [
            // 1. Workspace
            ['id' => 'dashboard', 'name' => 'Dashboard', 'description' => 'Role-aware operational home', 'icon' => 'LayoutGrid', 'route' => '/dashboard', 'group' => 'Workspace', 'requiredPermission' => null, 'roles' => null, 'availableViews' => ['dashboard'], 'defaultView' => 'dashboard', 'available' => true, 'order' => 1],
            ['id' => 'my-work', 'name' => 'My Tasks', 'description' => 'Assigned operational tasks & checklists', 'icon' => 'CheckSquare', 'route' => '/workflows/tasks', 'group' => 'Workspace', 'requiredPermission' => 'tasks.view', 'roles' => null, 'availableViews' => ['list', 'kanban'], 'defaultView' => 'list', 'available' => true, 'order' => 2],
            ['id' => 'calendar', 'name' => 'Calendar', 'description' => 'Scheduled follow-ups & CI appointments', 'icon' => 'Calendar', 'route' => '/workflows/activities', 'group' => 'Workspace', 'requiredPermission' => 'activities.view', 'roles' => ['Developer', 'Chief Executive Officer', 'Chief Operating Officer', 'Sales Manager', 'Client Relations Officer', 'Credit Assessment Department', 'Credit Investigator'], 'availableViews' => ['calendar', 'activity'], 'defaultView' => 'calendar', 'available' => true, 'order' => 3],
            ['id' => 'file-explorer', 'name' => 'File Explorer', 'description' => 'Centralized company document drive', 'icon' => 'FolderOpen', 'route' => '/files', 'group' => 'Workspace', 'requiredPermission' => 'documents.view', 'roles' => null, 'availableViews' => ['grid', 'list'], 'defaultView' => 'grid', 'available' => true, 'order' => 4],

            // 2. CRM
            ['id' => 'crm-leads', 'name' => 'Leads', 'description' => 'Official 6-stage Leads Kanban & List', 'icon' => 'Briefcase', 'route' => '/crm/leads', 'group' => 'CRM', 'requiredPermission' => 'crm.view', 'roles' => ['Developer', 'Chief Executive Officer', 'Chief Operating Officer', 'Sales Manager', 'Client Relations Officer', 'User'], 'availableViews' => ['kanban', 'list'], 'defaultView' => 'kanban', 'available' => true, 'order' => 10],
            ['id' => 'opportunities', 'name' => 'Opportunities', 'description' => 'Canonical 8-stage Lending Deals Kanban & List', 'icon' => 'GitBranch', 'route' => '/opportunities', 'group' => 'CRM', 'requiredPermission' => 'loan-applications.view', 'roles' => ['Developer', 'Chief Executive Officer', 'Chief Operating Officer', 'Sales Manager', 'Client Relations Officer', 'Credit Assessment Department', 'Credit Investigator'], 'availableViews' => ['kanban', 'list'], 'defaultView' => 'kanban', 'available' => true, 'order' => 11],
            ['id' => 'contacts', 'name' => 'Contacts', 'description' => 'Individual & corporate borrower profiles', 'icon' => 'Users', 'route' => '/lending/clients', 'group' => 'CRM', 'requiredPermission' => 'clients.view', 'roles' => ['Developer', 'Chief Executive Officer', 'Chief Operating Officer', 'Sales Manager', 'Client Relations Officer', 'User'], 'availableViews' => ['list', 'form'], 'defaultView' => 'list', 'available' => true, 'order' => 12],
            ['id' => 'conversations', 'name' => 'Conversations', 'description' => 'Unified SMS, Email, Call Logs & Notes inbox', 'icon' => 'MessageSquare', 'route' => '/conversations', 'group' => 'CRM', 'requiredPermission' => 'crm.view', 'roles' => ['Developer', 'Chief Executive Officer', 'Chief Operating Officer', 'Sales Manager', 'Client Relations Officer', 'User'], 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 13],

            // 3. Lending
            ['id' => 'credit-assessment', 'name' => 'Credit Assessment', 'description' => 'CAD dashboard & assessment queue', 'icon' => 'Landmark', 'route' => '/lending/dashboard', 'group' => 'Lending', 'requiredPermission' => 'dashboards.credit-assessment', 'roles' => ['Developer', 'Chief Executive Officer', 'Chief Operating Officer', 'Credit Assessment Department'], 'availableViews' => ['dashboard'], 'defaultView' => 'dashboard', 'available' => true, 'order' => 20],
            ['id' => 'investigations', 'name' => 'Investigations', 'description' => 'Assigned CI scheduling & field verification', 'icon' => 'SearchCheck', 'route' => '/opportunities?stage=scheduled', 'group' => 'Lending', 'requiredPermission' => 'credit-investigations.view', 'roles' => ['Chief Executive Officer', 'Chief Operating Officer', 'Credit Investigator'], 'availableViews' => ['kanban', 'list'], 'defaultView' => 'kanban', 'available' => true, 'order' => 21],
            ['id' => 'approvals', 'name' => 'Approvals', 'description' => 'For Approval executive review queue', 'icon' => 'FileCheck2', 'route' => '/workflows/approvals', 'group' => 'Lending', 'requiredPermission' => 'approvals.view', 'roles' => ['Chief Executive Officer', 'Chief Operating Officer'], 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 22],
            ['id' => 'contracts', 'name' => 'Contracts', 'description' => 'Processing Contract stage records', 'icon' => 'FileText', 'route' => '/lending/contracts', 'group' => 'Lending', 'requiredPermission' => 'loan-documentation.view', 'roles' => ['Developer', 'Chief Executive Officer', 'Chief Operating Officer', 'Credit Assessment Department'], 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 24],
            ['id' => 'insurance', 'name' => 'Insurance', 'description' => 'Processing Insurance stage records', 'icon' => 'ShieldCheck', 'route' => '/lending/insurance', 'group' => 'Lending', 'requiredPermission' => 'insurance.view', 'roles' => ['Developer', 'Chief Executive Officer', 'Chief Operating Officer', 'Credit Assessment Department', 'Human Resources'], 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 25],
            ['id' => 'disbursement', 'name' => 'Disbursement', 'description' => 'Disbursement & Accounting handoff prep', 'icon' => 'Landmark', 'route' => '/lending/disbursement', 'group' => 'Lending', 'requiredPermission' => 'disbursements.view', 'roles' => ['Developer', 'Chief Executive Officer', 'Chief Operating Officer', 'Credit Assessment Department'], 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 26],
            ['id' => 'servicing', 'name' => 'Loan Servicing', 'description' => 'Active loan accounts & repayments', 'icon' => 'Landmark', 'route' => '/lending/servicing', 'group' => 'Lending', 'requiredPermission' => 'servicing.view', 'roles' => ['Chief Executive Officer', 'Chief Operating Officer'], 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 26.1],
            ['id' => 'collections', 'name' => 'Collections', 'description' => 'PDC register, AR projections & extensions', 'icon' => 'Activity', 'route' => '/collections', 'group' => 'Lending', 'requiredPermission' => 'collections.view', 'roles' => ['Chief Executive Officer', 'Chief Operating Officer'], 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 26.2],

            // 4. Accounting (Collapsible group for ACC, CEO, COO, Developer)
            ['id' => 'acc-dashboard', 'name' => 'Accounting Dashboard', 'description' => 'Real-time cash, AR/AP, lending revenue & KPIs', 'icon' => 'Landmark', 'route' => '/accounting/dashboard', 'group' => 'Accounting', 'requiredPermission' => 'accounting.view', 'roles' => null, 'availableViews' => ['dashboard'], 'defaultView' => 'dashboard', 'available' => true, 'order' => 27],
            ['id' => 'exec-financial', 'name' => 'Executive Intelligence', 'description' => 'Consolidated CEO/COO financial intelligence', 'icon' => 'BarChart3', 'route' => '/executive/financial-intelligence', 'group' => 'Accounting', 'requiredPermission' => 'executive.dashboard', 'roles' => ['Chief Executive Officer', 'Chief Operating Officer'], 'availableViews' => ['dashboard'], 'defaultView' => 'dashboard', 'available' => true, 'order' => 27.1],
            ['id' => 'acc-analytics', 'name' => 'Financial Analytics', 'description' => 'Ratios, aging & subledger reconciliation', 'icon' => 'BarChart3', 'route' => '/accounting/analytics', 'group' => 'Accounting', 'requiredPermission' => 'accounting.view', 'roles' => null, 'availableViews' => ['dashboard'], 'defaultView' => 'dashboard', 'available' => true, 'order' => 27.2],
            ['id' => 'acc-forecasting', 'name' => 'Financial Forecasting', 'description' => 'Scenario cash flow & revenue projections', 'icon' => 'Activity', 'route' => '/accounting/forecasting', 'group' => 'Accounting', 'requiredPermission' => 'accounting.view', 'roles' => null, 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 27.3],
            ['id' => 'acc-receivables', 'name' => 'Receivables & Invoices', 'description' => 'Customers, invoices, loan AR & aging', 'icon' => 'FileText', 'route' => '/accounting/receivables', 'group' => 'Accounting', 'requiredPermission' => 'accounting.view', 'roles' => null, 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 27.4],
            ['id' => 'acc-payables', 'name' => 'Payables & Bills', 'description' => 'Suppliers, bills, EWT & payable aging', 'icon' => 'FileText', 'route' => '/accounting/payables', 'group' => 'Accounting', 'requiredPermission' => 'accounting.view', 'roles' => null, 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 27.5],
            ['id' => 'acc-treasury', 'name' => 'Cash, Bank & Treasury', 'description' => 'Cash inflow/outflow, banks, transfers & recon', 'icon' => 'Landmark', 'route' => '/accounting/treasury', 'group' => 'Accounting', 'requiredPermission' => 'accounting.view', 'roles' => null, 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 27.6],
            ['id' => 'acc-expenses', 'name' => 'Expenses, Assets & Budgets', 'description' => 'Operating expenses, fixed assets & budgets', 'icon' => 'Briefcase', 'route' => '/accounting/expenses-assets', 'group' => 'Accounting', 'requiredPermission' => 'accounting.view', 'roles' => null, 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 27.7],
            ['id' => 'acc-gl', 'name' => 'GL & Journal Entries', 'description' => 'Chart of Accounts & double-entry journals', 'icon' => 'FileCheck2', 'route' => '/accounting', 'group' => 'Accounting', 'requiredPermission' => 'accounting.view', 'roles' => null, 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 27.8],
            ['id' => 'acc-tax', 'name' => 'Tax, Periods & Lending GL', 'description' => 'BIR tax codes, period closing & subledger', 'icon' => 'ShieldCheck', 'route' => '/accounting/tax-operations', 'group' => 'Accounting', 'requiredPermission' => 'accounting.view', 'roles' => null, 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 27.9],
            ['id' => 'acc-reports', 'name' => 'Financial Statements', 'description' => 'Balance Sheet, P&L, Cash Flow & Trial Balance', 'icon' => 'BarChart3', 'route' => '/accounting/reports', 'group' => 'Accounting', 'requiredPermission' => 'accounting.reports.view', 'roles' => null, 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 27.95],

            // 5. Management (Reports + Dev Technical Admin)
            ['id' => 'reports', 'name' => 'Reports', 'description' => 'Pipeline & operational analytics', 'icon' => 'BarChart3', 'route' => '/reports', 'group' => 'Management', 'requiredPermission' => 'reports.view', 'roles' => ['Developer', 'Chief Executive Officer', 'Chief Operating Officer', 'Sales Manager'], 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 30],
            ['id' => 'users', 'name' => 'Users & Roles', 'description' => 'Staff accounts, roles & permissions', 'icon' => 'Users', 'route' => '/admin/users', 'group' => 'Management', 'requiredPermission' => 'users.view', 'roles' => ['Developer', 'System Administrator'], 'availableViews' => ['list', 'form'], 'defaultView' => 'list', 'available' => true, 'order' => 31],
            ['id' => 'industry-rules', 'name' => 'Industry Rules', 'description' => '75 industry document templates & versions', 'icon' => 'FileCheck2', 'route' => '/settings/lending/industries', 'group' => 'Management', 'requiredPermission' => 'industries.manage', 'roles' => ['Developer', 'System Administrator'], 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 32],
            ['id' => 'audit-logs', 'name' => 'Business Audit History', 'description' => 'Immutable security & workflow audit trail', 'icon' => 'Activity', 'route' => '/admin/audit-logs', 'group' => 'Management', 'requiredPermission' => 'audit-logs.view', 'roles' => ['Developer', 'System Administrator', 'Chief Executive Officer', 'Chief Operating Officer'], 'availableViews' => ['list'], 'defaultView' => 'list', 'available' => true, 'order' => 33],
            ['id' => 'settings', 'name' => 'System Settings', 'description' => 'Application & integration settings', 'icon' => 'Settings2', 'route' => '/admin/settings', 'group' => 'Management', 'requiredPermission' => 'settings.view', 'roles' => ['Developer', 'System Administrator'], 'availableViews' => ['form'], 'defaultView' => 'form', 'available' => true, 'order' => 34],
            ['id' => 'integrations', 'name' => 'Integrations', 'description' => 'Mobile Gateway, Email, Telephony & API pairing', 'icon' => 'Plug', 'route' => '/admin/integrations', 'group' => 'Management', 'requiredPermission' => 'settings.manage', 'roles' => ['Developer'], 'availableViews' => ['form'], 'defaultView' => 'form', 'available' => true, 'order' => 35],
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
        $isDev = $user->hasRole('Developer');
        $defaultDash = $this->resolveDefaultDashboard($user);

        return collect($this->applicationCatalog())
            ->filter(function (array $app) use ($user, $isDev) {
                if (! $app['available']) {
                    return false;
                }

                // Developer retains technical inspection visibility for Dev-scoped items
                if ($isDev) {
                    $allowedRoles = $app['roles'] ?? null;

                    return ! is_array($allowedRoles) || in_array('Developer', $allowedRoles, true);
                }

                $permOk = $app['requiredPermission'] === null || $user->can($app['requiredPermission']);
                if (! $permOk) {
                    return false;
                }

                $allowedRoles = $app['roles'] ?? null;
                if (is_array($allowedRoles) && ! $user->hasAnyRole($allowedRoles)) {
                    return false;
                }

                return true;
            })
            ->map(function (array $app) use ($user) {
                if ($app['id'] === 'dashboard') {
                    if ($user->hasAnyRole(['Developer', 'System Administrator'])) {
                        $app['route'] = '/admin';
                    } elseif ($user->hasAnyRole(['Chief Executive Officer', 'Chief Operating Officer'])) {
                        $app['route'] = '/executive/dashboard';
                    } else {
                        $app['route'] = '/dashboard';
                    }
                }

                return $app;
            })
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
