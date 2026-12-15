import { Download, Printer, Search, SlidersHorizontal } from 'lucide-react';
import { useMemo, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { ViewSwitcher, type ViewType } from '@/components/view-switcher';

export interface EnterpriseColumn<T> {
    key: string;
    label: string;
    render?: (row: T) => React.ReactNode;
    exportValue?: (row: T) => string | number;
    groupable?: boolean;
    numeric?: boolean;
}

export function EnterpriseViewShell<T extends Record<string, unknown>>({
    title,
    records,
    columns,
    availableViews = ['list', 'kanban', 'calendar', 'activity', 'timeline', 'graph', 'pivot'],
    defaultView = 'list',
    statusKey = 'status',
    dateKey = 'created_at',
    searchKeys = [],
    exportFilename = 'finex-export.csv',
    onRowClick,
}: {
    title: string;
    records: T[];
    columns: EnterpriseColumn<T>[];
    availableViews?: ViewType[];
    defaultView?: ViewType;
    statusKey?: string;
    dateKey?: string;
    searchKeys?: string[];
    exportFilename?: string;
    onRowClick?: (row: T) => void;
}) {
    const [activeView, setActiveView] = useState<ViewType>(defaultView);
    const [search, setSearch] = useState('');
    const [groupBy, setGroupBy] = useState<string>(statusKey);
    const [sortKey, setSortKey] = useState<string>(columns[0]?.key ?? '');
    const [sortDir, setSortDir] = useState<'asc' | 'desc'>('asc');
    const [hiddenCols, setHiddenCols] = useState<string[]>([]);
    const [showColPicker, setShowColPicker] = useState(false);

    const filtered = useMemo(() => {
        const q = search.trim().toLowerCase();
        const base = q
            ? records.filter((r) => {
                  const keys = searchKeys.length > 0 ? searchKeys : columns.map((c) => c.key);
                  return keys.some((k) => String(r[k] ?? '').toLowerCase().includes(q));
              })
            : records;

        if (!sortKey) return base;
        return [...base].sort((a, b) => {
            const av = String(a[sortKey] ?? '');
            const bv = String(b[sortKey] ?? '');
            return sortDir === 'asc' ? av.localeCompare(bv) : bv.localeCompare(av);
        });
    }, [records, search, searchKeys, columns, sortKey, sortDir]);

    const visibleColumns = columns.filter((c) => !hiddenCols.includes(c.key));

    const grouped = useMemo(() => {
        const map = new Map<string, T[]>();
        for (const r of filtered) {
            const key = String(r[groupBy] ?? 'Unassigned');
            const list = map.get(key) ?? [];
            list.push(r);
            map.set(key, list);
        }
        return Array.from(map.entries());
    }, [filtered, groupBy]);

    const exportCsv = () => {
        const header = visibleColumns.map((c) => `"${c.label.replace(/"/g, '""')}"`).join(',');
        const lines = filtered.map((r) =>
            visibleColumns
                .map((c) => {
                    const val = c.exportValue ? c.exportValue(r) : String(r[c.key] ?? '');
                    return `"${String(val).replace(/"/g, '""')}"`;
                })
                .join(',')
        );
        const blob = new Blob([[header, ...lines].join('\n')], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = exportFilename;
        a.click();
        URL.revokeObjectURL(url);
    };

    const toggleColumn = (key: string) => {
        setHiddenCols((prev) => (prev.includes(key) ? prev.filter((k) => k !== key) : [...prev, key]));
    };

    return (
        <div className="space-y-4">
            {/* Toolbar */}
            <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border bg-card p-3">
                <div className="flex flex-wrap items-center gap-2">
                    <div className="relative w-56">
                        <Search className="absolute left-2.5 top-2.5 h-3.5 w-3.5 text-muted-foreground" />
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder={`Search ${title.toLowerCase()}...`}
                            className="h-8 pl-8 text-xs"
                        />
                    </div>
                    <select
                        aria-label="Group by"
                        value={groupBy}
                        onChange={(e) => setGroupBy(e.target.value)}
                        className="h-8 rounded-md border border-input bg-background px-2 text-xs"
                    >
                        {columns.map((c) => (
                            <option key={c.key} value={c.key}>
                                Group: {c.label}
                            </option>
                        ))}
                    </select>
                    <select
                        aria-label="Sort by"
                        value={sortKey}
                        onChange={(e) => setSortKey(e.target.value)}
                        className="h-8 rounded-md border border-input bg-background px-2 text-xs"
                    >
                        {columns.map((c) => (
                            <option key={c.key} value={c.key}>
                                Sort: {c.label}
                            </option>
                        ))}
                    </select>
                    <Button type="button" size="sm" variant="outline" className="h-8 text-xs" onClick={() => setSortDir((d) => (d === 'asc' ? 'desc' : 'asc'))}>
                        {sortDir.toUpperCase()}
                    </Button>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <Button type="button" size="sm" variant="outline" className="h-8 gap-1 text-xs" onClick={() => setShowColPicker((v) => !v)}>
                        <SlidersHorizontal className="h-3.5 w-3.5" /> Columns
                    </Button>
                    <Button type="button" size="sm" variant="outline" className="h-8 gap-1 text-xs" onClick={exportCsv}>
                        <Download className="h-3.5 w-3.5" /> Export CSV
                    </Button>
                    <Button type="button" size="sm" variant="outline" className="h-8 gap-1 text-xs print:hidden" onClick={() => window.print()}>
                        <Printer className="h-3.5 w-3.5" /> Print
                    </Button>
                    <ViewSwitcher availableViews={availableViews} activeView={activeView} onChange={setActiveView} />
                </div>
            </div>

            {showColPicker && (
                <div className="flex flex-wrap gap-2 rounded-lg border bg-muted/30 p-2.5 text-xs">
                    {columns.map((c) => {
                        const visible = !hiddenCols.includes(c.key);
                        return (
                            <Button key={c.key} type="button" size="sm" variant={visible ? 'secondary' : 'outline'} className="h-7 text-xs" onClick={() => toggleColumn(c.key)}>
                                {visible ? '✓ ' : ''}{c.label}
                            </Button>
                        );
                    })}
                </div>
            )}

            {/* List View */}
            {activeView === 'list' && (
                <Card>
                    <CardContent className="overflow-x-auto p-0">
                        <table className="w-full text-left text-sm">
                            <thead>
                                <tr className="border-b bg-muted/40 text-xs text-muted-foreground">
                                    {visibleColumns.map((c) => (
                                        <th key={c.key} className="px-3 py-2.5 font-medium">{c.label}</th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {filtered.length === 0 && (
                                    <tr>
                                        <td colSpan={visibleColumns.length} className="px-3 py-6 text-center text-xs text-muted-foreground">
                                            No matching records found.
                                        </td>
                                    </tr>
                                )}
                                {filtered.map((row, idx) => (
                                    <tr
                                        key={String(row.id ?? idx)}
                                        onClick={onRowClick ? () => onRowClick(row) : undefined}
                                        className={`border-b last:border-0 ${onRowClick ? 'cursor-pointer hover:bg-muted/30' : ''}`}
                                    >
                                        {visibleColumns.map((c) => (
                                            <td key={c.key} className={`px-3 py-2.5 ${c.numeric ? 'font-mono tabular-nums' : ''}`}>
                                                {c.render ? c.render(row) : String(row[c.key] ?? '—')}
                                            </td>
                                        ))}
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </CardContent>
                </Card>
            )}

            {/* Kanban View */}
            {activeView === 'kanban' && (
                <div className="flex gap-4 overflow-x-auto pb-2">
                    {grouped.map(([groupName, items]) => (
                        <div key={groupName} className="w-72 shrink-0 rounded-lg border bg-muted/20 p-3">
                            <div className="mb-2.5 flex items-center justify-between">
                                <span className="text-xs font-semibold uppercase tracking-wide">{groupName}</span>
                                <Badge variant="secondary">{items.length}</Badge>
                            </div>
                            <div className="space-y-2">
                                {items.map((item, idx) => (
                                    <div
                                        key={String(item.id ?? idx)}
                                        onClick={onRowClick ? () => onRowClick(item) : undefined}
                                        className="rounded-md border bg-card p-2.5 text-xs shadow-xs"
                                    >
                                        <p className="font-semibold">{String(item[visibleColumns[0]?.key ?? 'id'] ?? '')}</p>
                                        {visibleColumns.slice(1, 3).map((c) => (
                                            <p key={c.key} className="mt-1 text-muted-foreground">
                                                {c.label}: {String(item[c.key] ?? '—')}
                                            </p>
                                        ))}
                                    </div>
                                ))}
                            </div>
                        </div>
                    ))}
                </div>
            )}

            {/* Graph View */}
            {activeView === 'graph' && (
                <Card>
                    <CardHeader><CardTitle className="text-sm">Distribution by {columns.find((c) => c.key === groupBy)?.label ?? groupBy}</CardTitle></CardHeader>
                    <CardContent className="space-y-2.5">
                        {grouped.map(([groupName, items]) => {
                            const pct = filtered.length > 0 ? Math.round((items.length / filtered.length) * 100) : 0;
                            return (
                                <div key={groupName} className="space-y-1 text-xs">
                                    <div className="flex justify-between">
                                        <span className="font-medium">{groupName}</span>
                                        <span className="font-mono tabular-nums">{items.length} ({pct}%)</span>
                                    </div>
                                    <div className="h-2.5 w-full overflow-hidden rounded-full bg-muted">
                                        <div className="h-full bg-emerald-600" style={{ width: `${pct}%` }} />
                                    </div>
                                </div>
                            );
                        })}
                    </CardContent>
                </Card>
            )}

            {/* Pivot View */}
            {activeView === 'pivot' && (
                <Card>
                    <CardHeader><CardTitle className="text-sm">Pivot Summary ({filtered.length} records)</CardTitle></CardHeader>
                    <CardContent className="overflow-x-auto">
                        <table className="w-full text-left text-xs">
                            <thead><tr className="border-b text-muted-foreground"><th className="py-2">Group</th><th className="py-2 text-right">Count</th><th className="py-2 text-right">Share</th></tr></thead>
                            <tbody>
                                {grouped.map(([groupName, items]) => (
                                    <tr key={groupName} className="border-b last:border-0">
                                        <td className="py-2 font-medium">{groupName}</td>
                                        <td className="py-2 text-right font-mono tabular-nums">{items.length}</td>
                                        <td className="py-2 text-right font-mono tabular-nums">{filtered.length > 0 ? ((items.length / filtered.length) * 100).toFixed(1) : '0.0'}%</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </CardContent>
                </Card>
            )}

            {/* Calendar / Activity / Timeline Views */}
            {(activeView === 'calendar' || activeView === 'activity' || activeView === 'timeline') && (
                <Card>
                    <CardHeader><CardTitle className="text-sm capitalize">{activeView} View ({filtered.length} items)</CardTitle></CardHeader>
                    <CardContent className="space-y-2 text-xs">
                        {filtered.map((item, idx) => (
                            <div key={String(item.id ?? idx)} className="flex items-center justify-between rounded border p-2.5">
                                <div>
                                    <p className="font-semibold">{String(item[visibleColumns[0]?.key ?? 'id'] ?? '')}</p>
                                    <p className="text-muted-foreground">{String(item[statusKey] ?? '')}</p>
                                </div>
                                <Badge variant="outline" className="font-mono tabular-nums">{String(item[dateKey] ?? 'N/A').slice(0, 10)}</Badge>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            )}
        </div>
    );
}
