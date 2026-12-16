import { Head, useForm } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { DataTable, type LaravelPaginationMeta } from '@/components/ui/data-table';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { usePermissions } from '@/hooks/use-permissions';

export default function PositionsIndex({
    positions,
    departments,
}: {
    positions: { data: Array<{ id: number; code: string; title: string; is_active: boolean; department?: { name: string } }> } & LaravelPaginationMeta;
    departments: Array<{ id: number; code: string; name: string }>;
}) {
    const { can } = usePermissions();
    const { data, setData, post, reset, processing } = useForm({
        department_id: departments[0]?.id ?? 0,
        code: '',
        title: '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/admin/positions', { onSuccess: () => reset('code', 'title') });
    };

    return (
        <>
            <Head title="Positions" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                {can('positions.manage') && (
                    <Card className="print:hidden">
                        <CardHeader><CardTitle className="text-base">Add Position</CardTitle></CardHeader>
                        <CardContent>
                            <form onSubmit={submit} className="grid gap-3 sm:grid-cols-4">
                                <div>
                                    <Label>Department</Label>
                                    <select className="h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm" value={data.department_id} onChange={(e) => setData('department_id', Number(e.target.value))}>
                                        {departments.map((d) => <option key={d.id} value={d.id}>{d.name}</option>)}
                                    </select>
                                </div>
                                <div><Label>Code</Label><Input value={data.code} onChange={(e) => setData('code', e.target.value)} required /></div>
                                <div><Label>Title</Label><Input value={data.title} onChange={(e) => setData('title', e.target.value)} required /></div>
                                <div className="flex items-end"><Button type="submit" disabled={processing}>Create</Button></div>
                            </form>
                        </CardContent>
                    </Card>
                )}

                <Card>
                    <CardHeader><CardTitle>Positions</CardTitle></CardHeader>
                    <CardContent>
                        <DataTable
                            title="Positions"
                            data={positions.data}
                            rowKey={(p) => p.id}
                            pagination={positions}
                            searchPlaceholder="Search positions..."
                            searchValue={(p) => `${p.code} ${p.title} ${p.department?.name ?? ''}`}
                            columns={[
                                { key: 'code', header: 'Code', sortable: true, sortValue: (p) => p.code, render: (p) => <span className="font-mono text-xs">{p.code}</span> },
                                { key: 'title', header: 'Title', sortable: true, sortValue: (p) => p.title, render: (p) => <span className="font-medium">{p.title}</span> },
                                { key: 'department', header: 'Department', sortable: true, sortValue: (p) => p.department?.name ?? '', render: (p) => p.department?.name ?? '—' },
                                { key: 'status', header: 'Status', render: (p) => <Badge variant={p.is_active ? 'default' : 'secondary'}>{p.is_active ? 'Active' : 'Inactive'}</Badge> },
                            ]}
                        />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
