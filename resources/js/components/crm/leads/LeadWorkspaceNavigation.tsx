import {
    ArrowRightCircle,
    Building2,
    CalendarClock,
    DollarSign,
    FolderCheck,
    History,
    LayoutGrid,
    MessageSquare,
    PhoneCall,
    User,
} from 'lucide-react';
import { Badge } from '@/components/ui/badge';

export const LEAD_NAV_GROUPS = [
    {
        label: 'Summary',
        items: [
            { id: 'Overview', label: 'Overview', icon: LayoutGrid },
            { id: 'Contact Information', label: 'Contact Info', icon: User },
            { id: 'Business Information', label: 'Business Info', icon: Building2 },
            { id: 'Borrowing Requirements', label: 'Borrowing Terms', icon: DollarSign },
        ],
    },
    {
        label: 'Lead Qualification',
        items: [
            { id: 'Qualification & Interview', label: 'Qualification', icon: PhoneCall },
            { id: 'Requirements & Documents', label: 'Documents', icon: FolderCheck },
            { id: 'Conversion Readiness', label: 'Conversion', icon: ArrowRightCircle },
        ],
    },
    {
        label: 'Sales & History',
        items: [
            { id: 'Follow-Ups', label: 'Follow-Ups', icon: CalendarClock },
            { id: 'Communications', label: 'Communications', icon: MessageSquare },
            { id: 'Activity History', label: 'Activity History', icon: History },
        ],
    },
] as const;

export function LeadWorkspaceNavigation({
    activeTab,
    onSelectTab,
    counters,
}: {
    activeTab: string;
    onSelectTab: (tab: string) => void;
    counters: Record<string, number>;
}) {
    const allItems = LEAD_NAV_GROUPS.flatMap((g) => [...g.items]);

    return (
        <>
            {/* Mobile Section Selector */}
            <div className="lg:hidden">
                <label htmlFor="lead-section-select" className="sr-only">Workspace Section</label>
                <select
                    id="lead-section-select"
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
                <nav className="space-y-4" aria-label="Lead Workspace Sections">
                    {LEAD_NAV_GROUPS.map((group) => (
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
