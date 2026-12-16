import {
    Activity,
    Building2,
    Calculator,
    CheckSquare,
    Clock,
    FileCheck2,
    FileSignature,
    FileText,
    FolderCheck,
    History,
    Landmark,
    LayoutGrid,
    MessageSquare,
    SearchCheck,
    ShieldCheck,
} from 'lucide-react';
import { Badge } from '@/components/ui/badge';

export const OPPORTUNITY_NAV_GROUPS = [
    {
        label: 'Summary',
        items: [
            { id: 'Overview', label: 'Overview', icon: LayoutGrid },
            { id: 'Client & Business', label: 'Client & Business', icon: Building2 },
            { id: 'Loan Application', label: 'Loan Application', icon: FileText },
        ],
    },
    {
        label: 'Credit Assessment',
        items: [
            { id: 'Requirements & Documents', label: 'Documents', icon: FolderCheck },
            { id: 'KYC & Compliance', label: 'KYC & Compliance', icon: ShieldCheck },
            { id: 'Credit Investigation', label: 'Credit Investigation', icon: SearchCheck },
            { id: 'Financial Assessment', label: 'Financial Assessment', icon: Calculator },
            { id: 'Credit Approval', label: 'Credit Approval', icon: FileCheck2 },
        ],
    },
    {
        label: 'Loan Processing',
        items: [
            { id: 'Loan Documentation', label: 'Contract', icon: FileSignature },
            { id: 'Insurance', label: 'Insurance', icon: ShieldCheck },
            { id: 'Disbursement', label: 'Disbursement', icon: Landmark },
        ],
    },
    {
        label: 'Collaboration',
        items: [
            { id: 'Tasks', label: 'Tasks', icon: CheckSquare },
            { id: 'Activities', label: 'Activities', icon: Clock },
            { id: 'Communications', label: 'Communications', icon: MessageSquare },
            { id: 'History', label: 'History', icon: History },
        ],
    },
] as const;

export function OpportunityWorkspaceNavigation({
    activeTab,
    onSelectTab,
    counters,
}: {
    activeTab: string;
    onSelectTab: (tab: string) => void;
    counters: Record<string, number>;
}) {
    const allItems = OPPORTUNITY_NAV_GROUPS.flatMap((g) => [...g.items]);

    return (
        <>
            {/* Mobile Section Selector */}
            <div className="lg:hidden">
                <label htmlFor="opp-section-select" className="sr-only">Workspace Section</label>
                <select
                    id="opp-section-select"
                    value={activeTab}
                    onChange={(e) => onSelectTab(e.target.value)}
                    className="h-9 w-full rounded-lg border border-border bg-card px-3 text-sm font-medium"
                >
                    {allItems.map((item) => (
                        <option key={item.id} value={item.id}>
                            {item.label}{counters[item.id] ? ` (${counters[item.id]})` : ''}
                        </option>
                    ))}
                </select>
            </div>

            {/* Desktop Grouped Vertical Navigation */}
            <aside className="hidden w-56 shrink-0 rounded-xl border border-border bg-card p-3 lg:block">
                <nav className="space-y-4" aria-label="Opportunity Workspace Sections">
                    {OPPORTUNITY_NAV_GROUPS.map((group) => (
                        <div key={group.label} className="space-y-1">
                            <p className="px-2.5 text-[10px] font-semibold tracking-wider text-muted-foreground uppercase">
                                {group.label}
                            </p>
                            {group.items.map((item) => {
                                const Icon = item.icon;
                                const isActive = activeTab === item.id;
                                const count = counters[item.id] ?? 0;
                                return (
                                    <button
                                        key={item.id}
                                        type="button"
                                        onClick={() => onSelectTab(item.id)}
                                        className={`flex w-full items-center justify-between rounded-lg px-2.5 py-2 text-left text-xs font-medium transition ${
                                            isActive
                                                ? 'bg-primary-subtle text-primary'
                                                : 'text-muted-foreground hover:bg-muted hover:text-foreground'
                                        }`}
                                    >
                                        <span className="flex min-w-0 items-center gap-2">
                                            <Icon className="h-3.5 w-3.5 shrink-0" />
                                            <span className="truncate">{item.label}</span>
                                        </span>
                                        {count > 0 && (
                                            <Badge variant="outline" className="ml-1.5 h-5 px-1.5 text-[10px] tabular-nums">
                                                {count}
                                            </Badge>
                                        )}
                                    </button>
                                );
                            })}
                        </div>
                    ))}
                </nav>
            </aside>
        </>
    );
}

export { Activity };
