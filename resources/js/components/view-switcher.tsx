import { Calendar, Columns3, LayoutGrid, List, Table2 } from 'lucide-react';
import { Button } from '@/components/ui/button';

export type ViewType = 'list' | 'kanban' | 'form' | 'calendar' | 'activity' | 'graph' | 'pivot' | 'dashboard' | 'timeline';

const VIEW_ICONS: Record<ViewType, typeof List> = {
    list: List,
    kanban: Columns3,
    form: LayoutGrid,
    calendar: Calendar,
    activity: Calendar,
    graph: Table2,
    pivot: Table2,
    dashboard: LayoutGrid,
    timeline: Columns3,
};

export function ViewSwitcher({
    availableViews,
    activeView,
    onChange,
}: {
    availableViews: ViewType[];
    activeView: ViewType;
    onChange: (view: ViewType) => void;
}) {
    return (
        <div className="inline-flex items-center rounded-md border bg-background p-0.5" role="group" aria-label="View switcher">
            {availableViews.map((view) => {
                const Icon = VIEW_ICONS[view] ?? List;
                const isActive = activeView === view;
                return (
                    <Button
                        key={view}
                        type="button"
                        size="sm"
                        variant={isActive ? 'secondary' : 'ghost'}
                        onClick={() => onChange(view)}
                        className="h-7 gap-1.5 px-2.5 text-xs capitalize"
                        aria-pressed={isActive}
                    >
                        <Icon className="h-3.5 w-3.5" />
                        <span>{view}</span>
                    </Button>
                );
            })}
        </div>
    );
}
