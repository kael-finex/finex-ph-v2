import { Head, useForm } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { usePermissions } from '@/hooks/use-permissions';
import AppLayout from '@/layouts/app-layout';

export default function PositionsIndex({
    positions,
    departments,
}: {
    positions: { data: Array<{ id: number; code: string; title: string; is_active: boolean; department?: { name: string } }> };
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
        <AppLayout breadcrumbs={[{ title: 'Positions', href: '/admin/positions' }]}>
            <Head title="Positions" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                {can('positions.manage') && (
                    <Card>
                        <CardHeader><CardTitle className="text-base">Add Position</CardTitle></CardHeader>
                        <CardContent>
                            <form onSubmit={submit} className="grid gap-3 sm:grid-cols-4">
                                <div>
                                    <Label>Department</Label>
                                    <select className="w-full rounded-md border bg-background px-3 py-2 text-sm" value={data.department_id} onChange={(e) => setData('department_id', Number(e.target.value))}>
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
                        <table className="w-full text-left text-sm">
                            <thead><tr className="border-b text-muted-foreground"><th className="py-2">Code</th><th>Title</th><th>Department</th><th>Status</th></tr></thead>
                            <tbody>
                                {positions.data.map((p) => (
                                    <tr key={p.id} className="border-b last:border-0">
                                        <td className="py-2 font-mono text-xs">{p.code}</td>
                                        <td className="font-medium">{p.title}</td>
                                        <td>{p.department?.name ?? '—'}</td>
                                        <td><Badge variant={p.is_active ? 'default' : 'secondary'}>{p.is_active ? 'Active' : 'Inactive'}</Badge></td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
