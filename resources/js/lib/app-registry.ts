import {
    Activity,
    BarChart3,
    Bell,
    Bookmark,
    BookOpen,
    Briefcase,
    Building2,
    Calendar,
    CheckSquare,
    Clock,
    FileCheck2,
    FileText,
    FolderOpen,
    Gavel,
    GitBranch,
    KeyRound,
    Landmark,
    LayoutGrid,
    type LucideIcon,
    MessageSquare,
    Plug,
    Scale,
    SearchCheck,
    Settings2,
    ShieldAlert,
    ShieldCheck,
    Users,
    Workflow,
} from 'lucide-react';

export const APP_ICON_MAP: Record<string, LucideIcon> = {
    Activity,
    BarChart3,
    Bell,
    Bookmark,
    BookOpen,
    Briefcase,
    Building2,
    Calendar,
    CheckSquare,
    Clock,
    FileCheck2,
    FileText,
    FolderOpen,
    Gavel,
    GitBranch,
    KeyRound,
    Landmark,
    LayoutGrid,
    MessageSquare,
    Plug,
    Scale,
    SearchCheck,
    Settings2,
    ShieldAlert,
    ShieldCheck,
    Users,
    Workflow,
};

export function resolveAppIcon(iconName: string): LucideIcon {
    return APP_ICON_MAP[iconName] ?? LayoutGrid;
}

export interface AppRegistration {
    id: string;
    name: string;
    description: string;
    icon: typeof LayoutGrid;
    category: 'Workspace' | 'Workflow' | 'Administration' | 'Roadmap';
    route: string;
    requiredPermission?: string;
    available: boolean;
    order: number;
    phaseLabel?: string;
}

export const APPLICATION_REGISTRY: AppRegistration[] = [
    { id: 'dashboard', name: 'Dashboard', description: 'Operational metrics & activity overview', icon: LayoutGrid, category: 'Workspace', route: '/dashboard', available: true, order: 1 },
    { id: 'executive', name: 'Executive Workspace', description: 'CEO & Board portfolio, governance & authority', icon: Landmark, category: 'Workspace', route: '/executive/dashboard', requiredPermission: 'executive.dashboard', available: true, order: 1.5 },
    { id: 'credit-assessment', name: 'Credit Assessment', description: 'BP-001 7-phase assessment & dashboards', icon: FileCheck2, category: 'Workflow', route: '/lending/dashboard', requiredPermission: 'dashboards.credit-assessment', available: true, order: 2 },
    { id: 'crm', name: 'CRM & Sales', description: 'Leads, prospects & client acquisition', icon: Briefcase, category: 'Workflow', route: '/crm/leads', requiredPermission: 'crm.view', available: true, order: 2.5 },
    { id: 'clients', name: 'Clients & Borrowers', description: 'Individual & corporate borrower profiles', icon: Users, category: 'Workflow', route: '/lending/clients', requiredPermission: 'clients.view', available: true, order: 3 },
    { id: 'checklists', name: 'Industry Checklists', description: '48-item E/C/V CAD requirement catalog', icon: FileCheck2, category: 'Workflow', route: '/lending/checklists', requiredPermission: 'loan-applications.view', available: true, order: 4.5 },
    { id: 'loan-applications', name: 'Loan Applications', description: 'Origination, Kanban & 34-step processing', icon: Landmark, category: 'Workflow', route: '/lending/applications', requiredPermission: 'loan-applications.view', available: true, order: 4 },
    { id: 'workflows', name: 'Workflows & Kanban', description: 'Universal workflow boards & instances', icon: Workflow, category: 'Workflow', route: '/workflows/instances', requiredPermission: 'workflow-instances.view', available: true, order: 5 },
    { id: 'my-work', name: 'My Work (Tasks)', description: 'Centralized task inbox & department board', icon: CheckSquare, category: 'Workflow', route: '/workflows/tasks', requiredPermission: 'tasks.view', available: true, order: 3 },
    { id: 'approvals', name: 'Approval Inbox', description: 'Independent & maker-checker approvals', icon: ShieldCheck, category: 'Workflow', route: '/workflows/approvals', requiredPermission: 'approvals.view', available: true, order: 4 },
    { id: 'documents', name: 'Documents', description: 'Private document workspace & reviews', icon: FileText, category: 'Workflow', route: '/workflows/documents', requiredPermission: 'documents.view', available: true, order: 5 },
    { id: 'activities', name: 'Activities & Calendar', description: 'Scheduled follow-ups & calendar', icon: Calendar, category: 'Workflow', route: '/workflows/activities', requiredPermission: 'activities.view', available: true, order: 6 },
    { id: 'workflow-designer', name: 'Workflow Designer', description: 'Versioned definitions, phases & rules', icon: GitBranch, category: 'Workflow', route: '/workflows/definitions', requiredPermission: 'workflows.view', available: true, order: 7 },
    { id: 'sla-monitor', name: 'SLA & TAT Monitor', description: 'Turnaround policies & breach tracking', icon: Clock, category: 'Workflow', route: '/workflows/sla', requiredPermission: 'sla.view', available: true, order: 8 },
    { id: 'saved-views', name: 'Saved Views', description: 'Personal filters & view preferences', icon: Bookmark, category: 'Workspace', route: '/workflows/saved-views', requiredPermission: 'saved-views.manage', available: true, order: 9 },
    { id: 'notifications', name: 'Notifications', description: 'Alerts & real-time updates', icon: Bell, category: 'Workspace', route: '/notifications', available: true, order: 10 },
    { id: 'users', name: 'Users', description: 'Internal accounts & lifecycle', icon: Users, category: 'Administration', route: '/admin/users', requiredPermission: 'users.view', available: true, order: 11 },
    { id: 'departments', name: 'Departments', description: 'Organizational units', icon: Building2, category: 'Administration', route: '/admin/departments', requiredPermission: 'departments.view', available: true, order: 12 },
    { id: 'positions', name: 'Positions', description: 'Departmental job titles', icon: Briefcase, category: 'Administration', route: '/admin/positions', requiredPermission: 'positions.view', available: true, order: 13 },
    { id: 'roles', name: 'Roles', description: 'RBAC role management', icon: ShieldCheck, category: 'Administration', route: '/admin/roles', requiredPermission: 'roles.view', available: true, order: 14 },
    { id: 'permissions', name: 'Permissions', description: 'Granular capability catalog', icon: KeyRound, category: 'Administration', route: '/admin/permissions', requiredPermission: 'permissions.view', available: true, order: 15 },
    { id: 'audit-logs', name: 'Audit Logs', description: 'Append-only audit trail', icon: Activity, category: 'Administration', route: '/admin/audit-logs', requiredPermission: 'audit-logs.view', available: true, order: 16 },
    { id: 'security-events', name: 'Security Events', description: 'Auth & anomaly monitoring', icon: ShieldAlert, category: 'Administration', route: '/admin/security-events', requiredPermission: 'security-events.view', available: true, order: 17 },
    { id: 'settings', name: 'App Settings', description: 'System configuration', icon: Settings2, category: 'Administration', route: '/admin/settings', requiredPermission: 'settings.view', available: true, order: 18 },
    { id: 'industry-requirements', name: 'Industry Requirements', description: '75 industry document templates & rules', icon: FileCheck2, category: 'Administration', route: '/settings/lending/industries', requiredPermission: 'industries.manage', available: true, order: 18.5 },
    { id: 'loan-servicing', name: 'Loan Servicing', description: 'Booking, disbursement & schedules', icon: Landmark, category: 'Workflow', route: '/lending/servicing', requiredPermission: 'servicing.view', available: true, order: 20 },
    { id: 'collections', name: 'Collections & Legal', description: 'BP-002 to BP-004 collections & PDCs', icon: Gavel, category: 'Workflow', route: '/collections', requiredPermission: 'collections.view', available: true, order: 21 },
    { id: 'accounting', name: 'Accounting & GL', description: 'Double-entry journals & COA governance', icon: BookOpen, category: 'Administration', route: '/accounting', requiredPermission: 'accounting.view', available: true, order: 22 },
    { id: 'legal', name: 'Legal & Demand', description: 'Legal endorsements, demand & holds', icon: Scale, category: 'Workflow', route: '/legal', requiredPermission: 'legal.view', available: true, order: 23 },
    { id: 'compliance-ops', name: 'Compliance & Privacy', description: 'AMLA, CIC, BIR DST & DPO requests', icon: ShieldCheck, category: 'Administration', route: '/compliance', requiredPermission: 'compliance-screenings.view', available: true, order: 24 },
    { id: 'operations', name: 'Enterprise Ops', description: 'HR, Marketing, IT & Communication logs', icon: Briefcase, category: 'Administration', route: '/operations', requiredPermission: 'hr.view', available: true, order: 25 },
    { id: 'org-chart', name: 'Organization Chart', description: 'Interactive 10-dept org chart & board', icon: Building2, category: 'Administration', route: '/organization/chart', requiredPermission: 'departments.view', available: true, order: 26 },
    { id: 'reports', name: 'Reports & Analytics', description: 'Pipeline, servicing & exportable analytics', icon: BarChart3, category: 'Administration', route: '/reports', requiredPermission: 'reports.view', available: true, order: 27 },
];
