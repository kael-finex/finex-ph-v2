import { router } from '@inertiajs/react';
import { ArrowDown, ArrowUp, ArrowUpDown, ChevronLeft, ChevronRight, Printer, Search } from 'lucide-react';
import { type ReactNode, useMemo, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDateTimeManila } from '@/lib/format';

export interface DataTableColumn<T> {
    key: string;
    header: string;
    align?: 'left' | 'right' | 'center';
    sortable?: boolean;
    sortValue?: (row: T) => string | number | null | undefined;
    render: (row: T) => ReactNode;
    className?: string;
}

export interface DataTableFilterDef<T> {
    key: string;
    label: string;
    options: Array<{ value: string; label: string }>;
    match?: (row: T, selectedValue: string) => boolean;
}

export interface LaravelPaginationMeta {
    current_page?: number;
    last_page?: number;
    total?: number;
    from?: number | null;
    to?: number | null;
    per_page?: number;
    links?: Array<{ url: string | null; label: string; active: boolean }>;
}

interface DataTableProps<T> {
    title?: string;
    data: T[];
    columns: DataTableColumn<T>[];
    rowKey: (row: T) => string | number;
    searchPlaceholder?: string;
    searchValue?: (row: T) => string;
    filters?: DataTableFilterDef<T>[];
    pagination?: LaravelPaginationMeta | null;
    defaultPageSize?: number;
    emptyMessage?: string;
    printable?: boolean;
    toolbarExtra?: ReactNode;
}

export function DataTable<T>({
    title,
    data,
    columns,
    rowKey,
    searchPlaceholder = 'Search records...',
    searchValue,
    filters = [],
    pagination = null,
    defaultPageSize = 15,
    emptyMessage = 'No matching records found.',
    printable = true,
    toolbarExtra,
}: DataTableProps<T>) {
    const [search, setSearch] = useState('');
    const [filterValues, setFilterValues] = useState<Record<string, string>>({});
    const [sortKey, setSortKey] = useState<string | null>(null);
    const [sortDir, setSortDir] = useState<'asc' | 'desc'>('asc');
    const [clientPage, setClientPage] = useState(1);
    const [pageSize, setPageSize] = useState(defaultPageSize);

    const filteredRows = useMemo(() => {
        const q = search.trim().toLowerCase();
        return data.filter((row) => {
            if (q !== '' && searchValue) {
                if (!searchValue(row).toLowerCase().includes(q)) {
                    return false;
                }
            }
            for (const f of filters) {
                const val = filterValues[f.key];
                if (val && f.match && !f.match(row, val)) {
                    return false;
                }
            }
            return true;
        });
    }, [data, search, searchValue, filters, filterValues]);

    const sortedRows = useMemo(() => {
        if (!sortKey) return filteredRows;
        const col = columns.find((c) => c.key === sortKey);
        if (!col?.sortValue) return filteredRows;
        const getter = col.sortValue;
        return [...filteredRows].sort((a, b) => {
            const va = getter(a) ?? '';
            const vb = getter(b) ?? '';
            if (typeof va === 'number' && typeof vb === 'number') {
                return sortDir === 'asc' ? va - vb : vb - va;
            }
            return sortDir === 'asc'
                ? String(va).localeCompare(String(vb))
                : String(vb).localeCompare(String(va));
        });
    }, [filteredRows, sortKey, sortDir, columns]);

    const isServerPaginated = Boolean(pagination && pagination.last_page && pagination.last_page > 1 && pagination.links);
    const totalClientPages = Math.max(1, Math.ceil(sortedRows.length / pageSize));
    const safeClientPage = Math.min(clientPage, totalClientPages);
    const visibleRows = isServerPaginated
        ? sortedRows
        : sortedRows.slice((safeClientPage - 1) * pageSize, safeClientPage * pageSize);

    const toggleSort = (key: string) => {
        if (sortKey === key) {
            setSortDir((d) => (d === 'asc' ? 'desc' : 'asc'));
        } else {
            setSortKey(key);
            setSortDir('asc');
        }
    };

    return (
        <div className="space-y-3" data-testid="finex-data-table">
            {/* Print-only Header */}
            <div className="hidden print:block print:border-b print:pb-2">
                <div className="flex items-center justify-between">
                    <div>
                        <p className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">FINEX.PH Lending Solutions Corp.</p>
                        {title && <h2 className="text-base font-bold">{title}</h2>}
                    </div>
                    <p className="text-xs text-muted-foreground">Printed: {formatDateTimeManila(new Date().toISOString())}</p>
                </div>
            </div>

            {/* Interactive Toolbar */}
            <div className="flex flex-wrap items-center justify-between gap-2 print:hidden">
                <div className="flex flex-wrap items-center gap-2">
                    {searchValue && (
                        <div className="relative w-full sm:w-72">
                            <Search className="pointer-events-none absolute top-2.5 left-2.5 h-3.5 w-3.5 text-muted-foreground" />
                            <Input
                                value={search}
                                onChange={(e) => {
                                    setSearch(e.target.value);
                                    setClientPage(1);
                                }}
                                placeholder={searchPlaceholder}
                                className="h-8 pl-8 text-xs"
                                data-testid="table-search-input"
                            />
                        </div>
                    )}
                    {filters.map((f) => (
                        <select
                            key={f.key}
                            aria-label={f.label}
                            value={filterValues[f.key] ?? ''}
                            onChange={(e) => {
                                setFilterValues((p) => ({ ...p, [f.key]: e.target.value }));
                                setClientPage(1);
                            }}
                            className="h-8 rounded-md border border-input bg-background px-2 text-xs"
                        >
                            <option value="">All {f.label}</option>
                            {f.options.map((opt) => (
                                <option key={opt.value} value={opt.value}>{opt.label}</option>
                            ))}
                        </select>
                    ))}
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    {toolbarExtra}
                    {!isServerPaginated && sortedRows.length > 10 && (
                        <select
                            aria-label="Rows per page"
                            value={pageSize}
                            onChange={(e) => {
                                setPageSize(Number(e.target.value));
                                setClientPage(1);
                            }}
                            className="h-8 rounded-md border border-input bg-background px-2 text-xs"
                        >
                            {[10, 15, 25, 50, 100].map((n) => (
                                <option key={n} value={n}>{n} / page</option>
                            ))}
                        </select>
                    )}
                    {printable && (
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            className="h-8 gap-1.5 text-xs"
                            onClick={() => window.print()}
                            data-testid="table-print-btn"
                        >
                            <Printer className="h-3.5 w-3.5" /> Print
                        </Button>
                    )}
                </div>
            </div>

            {/* Table Container */}
            <div className="overflow-x-auto rounded-lg border border-border bg-card">
                <table className="w-full text-left text-sm">
                    <thead className="border-b border-border bg-muted/40 text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                        <tr>
                            {columns.map((col) => (
                                <th
                                    key={col.key}
                                    className={`px-3.5 py-2.5 ${
                                        col.align === 'right' ? 'text-right' : col.align === 'center' ? 'text-center' : 'text-left'
                                    } ${col.className ?? ''}`}
                                >
                                    {col.sortable && col.sortValue ? (
                                        <button
                                            type="button"
                                            onClick={() => toggleSort(col.key)}
                                            className="inline-flex items-center gap-1 hover:text-foreground"
                                        >
                                            <span>{col.header}</span>
                                            {sortKey === col.key ? (
                                                sortDir === 'asc' ? <ArrowUp className="h-3 w-3" /> : <ArrowDown className="h-3 w-3" />
                                            ) : (
                                                <ArrowUpDown className="h-3 w-3 opacity-50" />
                                            )}
                                        </button>
                                    ) : (
                                        col.header
                                    )}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-border/60">
                        {visibleRows.length === 0 ? (
                            <tr>
                                <td colSpan={columns.length} className="px-4 py-8 text-center text-xs text-muted-foreground">
                                    {emptyMessage}
                                </td>
                            </tr>
                        ) : (
                            visibleRows.map((row) => (
                                <tr key={rowKey(row)} className="transition-colors hover:bg-muted/35">
                                    {columns.map((col) => (
                                        <td
                                            key={col.key}
                                            className={`px-3.5 py-2.5 ${
                                                col.align === 'right' ? 'text-right' : col.align === 'center' ? 'text-center' : 'text-left'
                                            } ${col.className ?? ''}`}
                                        >
                                            {col.render(row)}
                                        </td>
                                    ))}
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>
            </div>

            {/* Pagination Footer */}
            {isServerPaginated && pagination ? (
                <div className="flex flex-wrap items-center justify-between gap-2 text-xs text-muted-foreground print:hidden" data-testid="table-pagination">
                    <span>
                        Showing {pagination.from ?? 0}–{pagination.to ?? visibleRows.length} of {pagination.total ?? visibleRows.length} records
                    </span>
                    <div className="flex flex-wrap items-center gap-1">
                        {(pagination.links ?? []).map((link, idx) => {
                            const label = link.label.replace(/&laquo;/g, '«').replace(/&raquo;/g, '»');
                            return (
                                <Button
                                    key={idx}
                                    type="button"
                                    size="sm"
                                    variant={link.active ? 'default' : 'outline'}
                                    disabled={!link.url}
                                    className="h-7 min-w-7 px-2 text-xs"
                                    onClick={() => link.url && router.get(link.url, {}, { preserveState: true, preserveScroll: true })}
                                >
                                    {label}
                                </Button>
                            );
                        })}
                    </div>
                </div>
            ) : (
                sortedRows.length > 0 && (
                    <div className="flex flex-wrap items-center justify-between gap-2 text-xs text-muted-foreground print:hidden" data-testid="table-pagination">
                        <span>
                            Showing {(safeClientPage - 1) * pageSize + 1}–{Math.min(safeClientPage * pageSize, sortedRows.length)} of {sortedRows.length} records
                        </span>
                        {totalClientPages > 1 && (
                            <div className="flex items-center gap-1">
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    className="h-7 px-2 text-xs"
                                    disabled={safeClientPage <= 1}
                                    onClick={() => setClientPage((p) => Math.max(1, p - 1))}
                                >
                                    <ChevronLeft className="h-3.5 w-3.5" /> Prev
                                </Button>
                                <span className="px-2 font-mono">
                                    {safeClientPage} / {totalClientPages}
                                </span>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    className="h-7 px-2 text-xs"
                                    disabled={safeClientPage >= totalClientPages}
                                    onClick={() => setClientPage((p) => Math.min(totalClientPages, p + 1))}
                                >
                                    Next <ChevronRight className="h-3.5 w-3.5" />
                                </Button>
                            </div>
                        )}
                    </div>
                )
            )}
        </div>
    );
}
