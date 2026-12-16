import { Head, useForm } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { DataTable, type LaravelPaginationMeta } from '@/components/ui/data-table';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { usePermissions } from '@/hooks/use-permissions';

export default function DepartmentsIndex({
    departments,
}: {
    departments: { data: Array<{ id: number; code: string; name: string; description: string | null; is_active: boolean; positions_count: number; memberships_count: number }> } & LaravelPaginationMeta;
}) {
    const { can } = usePermissions();
    const { data, setData, post, reset, processing } = useForm({ code: '', name: '', description: '' });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/admin/departments', { onSuccess: () => reset() });
    };

    return (
        <>
            <Head title="Departments" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                {can('departments.create') && (
                    <Card className="print:hidden">
                        <CardHeader><CardTitle className="text-base">Add Department</CardTitle></CardHeader>
                        <CardContent>
                            <form onSubmit={submit} className="grid gap-3 sm:grid-cols-4">
                                <div><Label>Code</Label><Input value={data.code} onChange={(e) => setData('code', e.target.value)} required /></div>
                                <div><Label>Name</Label><Input value={data.name} onChange={(e) => setData('name', e.target.value)} required /></div>
                                <div><Label>Description</Label><Input value={data.description} onChange={(e) => setData('description', e.target.value)} /></div>
                                <div className="flex items-end"><Button type="submit" disabled={processing}>Create</Button></div>
                            </form>
                        </CardContent>
                    </Card>
                )}

                <Card>
                    <CardHeader><CardTitle>Departments</CardTitle></CardHeader>
                    <CardContent>
                        <DataTable
                            title="Departments"
                            data={departments.data}
                            rowKey={(d) => d.id}
                            pagination={departments}
                            searchPlaceholder="Search departments..."
                            searchValue={(d) => `${d.code} ${d.name}`}
                            columns={[
                                { key: 'code', header: 'Code', sortable: true, sortValue: (d) => d.code, render: (d) => <span className="font-mono text-xs">{d.code}</span> },
                                { key: 'name', header: 'Name', sortable: true, sortValue: (d) => d.name, render: (d) => <span className="font-medium">{d.name}</span> },
                                { key: 'positions', header: 'Positions', align: 'right', sortable: true, sortValue: (d) => d.positions_count, render: (d) => d.positions_count },
                                { key: 'members', header: 'Members', align: 'right', sortable: true, sortValue: (d) => d.memberships_count, render: (d) => d.memberships_count },
                                { key: 'status', header: 'Status', render: (d) => <Badge variant={d.is_active ? 'default' : 'secondary'}>{d.is_active ? 'Active' : 'Inactive'}</Badge> },
                            ]}
                        />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
