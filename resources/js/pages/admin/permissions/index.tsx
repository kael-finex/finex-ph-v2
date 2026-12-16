import { Head } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { DataTable } from '@/components/ui/data-table';

export default function PermissionsIndex({
    permissions,
}: {
    permissions: Array<{ id: number; name: string; guard_name: string; roles_count: number }>;
}) {
    return (
        <>
            <Head title="Permissions" />
            <div className="p-4 md:p-6">
                <Card>
                    <CardHeader><CardTitle>System &amp; Module Permissions</CardTitle></CardHeader>
                    <CardContent>
                        <DataTable
                            title="System & Module Permissions"
                            data={permissions}
                            rowKey={(p) => p.id}
                            searchPlaceholder="Search permissions..."
                            searchValue={(p) => p.name}
                            columns={[
                                { key: 'name', header: 'Permission', sortable: true, sortValue: (p) => p.name, render: (p) => <span className="font-mono text-xs">{p.name}</span> },
                                { key: 'guard_name', header: 'Guard', render: (p) => <Badge variant="outline">{p.guard_name}</Badge> },
                                { key: 'roles_count', header: 'Assigned Roles', align: 'right', sortable: true, sortValue: (p) => p.roles_count, render: (p) => <span className="font-mono">{p.roles_count}</span> },
                            ]}
                        />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
