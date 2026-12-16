import { Head, useForm } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { usePermissions } from '@/hooks/use-permissions';

export default function RolesIndex({
    roles,
}: {
    roles: Array<{ id: number; name: string; users_count: number; permissions: string[]; is_active?: boolean; archived_at?: string | null }>;
}) {
    const { can } = usePermissions();
    const { data, setData, post, reset, processing } = useForm({ name: '' });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/admin/roles', { onSuccess: () => reset() });
    };

    return (
        <>
            <Head title="Roles" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                {can('roles.create') && (
                    <Card>
                        <CardHeader><CardTitle className="text-base">Create Role</CardTitle></CardHeader>
                        <CardContent>
                            <form onSubmit={submit} className="flex gap-2">
                                <Input placeholder="Role name" value={data.name} onChange={(e) => setData('name', e.target.value)} className="max-w-sm" required />
                                <Button type="submit" disabled={processing}>Create Role</Button>
                            </form>
                        </CardContent>
                    </Card>
                )}

                <div className="grid gap-4 md:grid-cols-2">
                    {roles.map((r) => (
                        <Card key={r.id}>
                            <CardHeader className="flex flex-row items-center justify-between pb-2">
                                <div className="flex items-center gap-2">
                                    <CardTitle className="text-base">{r.name}</CardTitle>
                                    <Badge variant={r.is_active !== false ? 'default' : 'outline'} className="text-[10px]">
                                        {r.is_active !== false ? 'Official Active' : 'Archived'}
                                    </Badge>
                                </div>
                                <Badge variant="secondary">{r.users_count} users</Badge>
                            </CardHeader>
                            <CardContent>
                                <div className="flex flex-wrap gap-1">
                                    {r.permissions.map((p) => (
                                        <Badge key={p} variant="outline" className="text-xs">{p}</Badge>
                                    ))}
                                </div>
                            </CardContent>
                        </Card>
                    ))}
                </div>
            </div>
        </>
    );
}
