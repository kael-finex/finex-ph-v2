import { Head, useForm } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { usePermissions } from '@/hooks/use-permissions';
import AppLayout from '@/layouts/app-layout';

export default function DepartmentsIndex({
    departments,
}: {
    departments: { data: Array<{ id: number; code: string; name: string; description: string | null; is_active: boolean; positions_count: number; memberships_count: number }> };
}) {
    const { can } = usePermissions();
    const { data, setData, post, reset, processing } = useForm({ code: '', name: '', description: '' });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/admin/departments', { onSuccess: () => reset() });
    };

    return (
        <AppLayout breadcrumbs={[{ title: 'Departments', href: '/admin/departments' }]}>
            <Head title="Departments" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                {can('departments.create') && (
                    <Card>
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
                        <table className="w-full text-left text-sm">
                            <thead><tr className="border-b text-muted-foreground"><th className="py-2">Code</th><th>Name</th><th>Positions</th><th>Members</th><th>Status</th></tr></thead>
                            <tbody>
                                {departments.data.map((d) => (
                                    <tr key={d.id} className="border-b last:border-0">
                                        <td className="py-2 font-mono text-xs">{d.code}</td>
                                        <td className="font-medium">{d.name}</td>
                                        <td>{d.positions_count}</td>
                                        <td>{d.memberships_count}</td>
                                        <td><Badge variant={d.is_active ? 'default' : 'secondary'}>{d.is_active ? 'Active' : 'Inactive'}</Badge></td>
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
