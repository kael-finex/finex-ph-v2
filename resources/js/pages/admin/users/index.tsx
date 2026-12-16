import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { DataTable, type DataTableColumn, type DataTableFilterDef, type LaravelPaginationMeta } from '@/components/ui/data-table';
import { Input } from '@/components/ui/input';
import { ViewSwitcher, type ViewType } from '@/components/view-switcher';
import { usePermissions } from '@/hooks/use-permissions';

interface UserRow {
    id: number;
    uuid: string;
    name: string;
    email: string;
    account_status: string;
    mfa_enforced: boolean;
    roles: string[];
    department: string | null;
    last_login_at: string | null;
}

const STATUS_COLUMNS = ['pending_activation', 'active', 'suspended', 'disabled'];

export default function UsersIndex({
    users,
    filters,
}: {
    users: { data: UserRow[] } & LaravelPaginationMeta;
    filters: { search: string; status: string };
}) {
    const { can } = usePermissions();
    const [search, setSearch] = useState(filters.search);
    const [view, setView] = useState<ViewType>('list');

    const handleSearch = (e: React.FormEvent) => {
        e.preventDefault();
        router.get('/admin/users', { search, status: filters.status }, { preserveState: true });
    };

    return (
        <>
            <Head title="User Management" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <form onSubmit={handleSearch} className="flex items-center gap-2">
                        <Input
                            placeholder="Search name or email..."
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            className="w-64"
                        />
                        <Button type="submit" variant="secondary">Search</Button>
                    </form>
                    <div className="flex items-center gap-2">
                        <ViewSwitcher availableViews={['list', 'kanban']} activeView={view} onChange={setView} />
                        {can('users.create') && (
                            <Button asChild>
                                <Link href="/admin/users/create">Provision User</Link>
                            </Button>
                        )}
                    </div>
                </div>

                {view === 'list' ? (
                    <DataTable
                        title="Internal Users"
                        data={users.data}
                        rowKey={(u) => u.id}
                        searchPlaceholder="Filter current page by name, email, role..."
                        searchValue={(u) => `${u.name} ${u.email} ${u.department ?? ''} ${u.roles.join(' ')} ${u.account_status}`}
                        filters={[
                            {
                                key: 'account_status',
                                label: 'Status',
                                options: STATUS_COLUMNS.map((s) => ({
                                    value: s,
                                    label: s.replace('_', ' '),
                                })),
                                match: (u, val) => u.account_status === val,
                            } satisfies DataTableFilterDef<UserRow>,
                            {
                                key: 'department',
                                label: 'Department',
                                options: Array.from(new Set(users.data.map((u) => u.department).filter(Boolean) as string[])).map((d) => ({
                                    value: d,
                                    label: d,
                                })),
                                match: (u, val) => u.department === val,
                            } satisfies DataTableFilterDef<UserRow>,
                        ]}
                        columns={[
                            {
                                key: 'name',
                                header: 'Name',
                                sortable: true,
                                sortValue: (u) => u.name,
                                render: (u) => <span className="font-medium">{u.name}</span>,
                            },
                            {
                                key: 'email',
                                header: 'Email',
                                sortable: true,
                                sortValue: (u) => u.email,
                                render: (u) => u.email,
                            },
                            {
                                key: 'department',
                                header: 'Department',
                                sortable: true,
                                sortValue: (u) => u.department ?? '',
                                render: (u) => u.department ?? '—',
                            },
                            {
                                key: 'roles',
                                header: 'Roles',
                                render: (u) => (
                                    <div className="flex flex-wrap gap-1">
                                        {u.roles.map((r) => (
                                            <Badge key={r} variant="outline">{r}</Badge>
                                        ))}
                                    </div>
                                ),
                            },
                            {
                                key: 'account_status',
                                header: 'Status',
                                sortable: true,
                                sortValue: (u) => u.account_status,
                                render: (u) => (
                                    <Badge variant={u.account_status === 'active' ? 'default' : 'destructive'}>
                                        {u.account_status}
                                    </Badge>
                                ),
                            },
                            {
                                key: 'actions',
                                header: 'Actions',
                                align: 'right',
                                render: (u) => (
                                    <Button asChild size="sm" variant="ghost">
                                        <Link href={`/admin/users/${u.id}`}>View</Link>
                                    </Button>
                                ),
                            },
                        ] satisfies DataTableColumn<UserRow>[]}
                        pagination={users}
                        printable
                    />
                ) : (
                    <div className="grid gap-4 md:grid-cols-4">
                        {STATUS_COLUMNS.map((col) => {
                            const items = users.data.filter((u) => u.account_status === col);
                            return (
                                <Card key={col} className="bg-muted/30">
                                    <CardHeader className="pb-2">
                                        <CardTitle className="flex items-center justify-between text-xs uppercase tracking-wide text-muted-foreground">
                                            <span>{col.replace('_', ' ')}</span>
                                            <Badge variant="secondary">{items.length}</Badge>
                                        </CardTitle>
                                    </CardHeader>
                                    <CardContent className="space-y-2">
                                        {items.map((u) => (
                                            <Link
                                                key={u.id}
                                                href={`/admin/users/${u.id}`}
                                                className="block rounded-md border bg-background p-3 text-sm transition hover:border-primary"
                                            >
                                                <div className="font-medium">{u.name}</div>
                                                <div className="truncate text-xs text-muted-foreground">{u.email}</div>
                                                <div className="mt-2 flex flex-wrap gap-1">
                                                    {u.department && <Badge variant="outline" className="text-[10px]">{u.department}</Badge>}
                                                </div>
                                            </Link>
                                        ))}
                                    </CardContent>
                                </Card>
                            );
                        })}
                    </div>
                )}
            </div>
        </>
    );
}
