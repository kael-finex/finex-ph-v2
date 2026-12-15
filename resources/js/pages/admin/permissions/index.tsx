import { Head } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';

export default function PermissionsIndex({
    permissions,
}: {
    permissions: Array<{ id: number; name: string; guard_name: string; roles_count: number }>;
}) {
    return (
        <AppLayout breadcrumbs={[{ title: 'Permissions', href: '/admin/permissions' }]}>
            <Head title="Permissions" />
            <div className="p-4 md:p-6">
                <Card>
                    <CardHeader><CardTitle>System & Future Module Permissions</CardTitle></CardHeader>
                    <CardContent>
                        <table className="w-full text-left text-sm">
                            <thead><tr className="border-b text-muted-foreground"><th className="py-2">Permission</th><th>Guard</th><th>Assigned Roles</th></tr></thead>
                            <tbody>
                                {permissions.map((p) => (
                                    <tr key={p.id} className="border-b last:border-0">
                                        <td className="py-2 font-mono text-xs">{p.name}</td>
                                        <td><Badge variant="outline">{p.guard_name}</Badge></td>
                                        <td>{p.roles_count}</td>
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
