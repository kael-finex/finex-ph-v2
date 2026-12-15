import { Head, Link, router, useForm } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { usePermissions } from '@/hooks/use-permissions';
import AppLayout from '@/layouts/app-layout';

export default function UserShow({
    targetUser,
    availableRoles,
}: {
    targetUser: {
        id: number;
        uuid: string;
        name: string;
        email: string;
        account_status: string;
        mfa_enforced: boolean;
        has_mfa: boolean;
        roles: string[];
        memberships: Array<{ id: number; department: string | null; position: string | null; is_primary: boolean }>;
    };
    availableRoles: string[];
}) {
    const { can } = usePermissions();
    const roleForm = useForm({ roles: targetUser.roles });

    const toggleRole = (r: string) => {
        roleForm.setData(
            'roles',
            roleForm.data.roles.includes(r)
                ? roleForm.data.roles.filter((x) => x !== r)
                : [...roleForm.data.roles, r],
        );
    };

    const saveRoles = (e: React.FormEvent) => {
        e.preventDefault();
        roleForm.put(`/admin/users/${targetUser.id}/roles`);
    };

    const setStatus = (status: string) => {
        router.patch(`/admin/users/${targetUser.id}/status`, { status });
    };

    return (
        <AppLayout breadcrumbs={[{ title: 'Users', href: '/admin/users' }, { title: targetUser.name, href: `/admin/users/${targetUser.id}` }]}>
            <Head title={`User: ${targetUser.name}`} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <div>
                            <CardTitle>{targetUser.name}</CardTitle>
                            <p className="text-sm text-muted-foreground">{targetUser.email} • {targetUser.uuid}</p>
                        </div>
                        <div className="flex items-center gap-2">
                            <Badge>{targetUser.account_status}</Badge>
                            {can('users.update') && (
                                <Button asChild size="sm" variant="outline">
                                    <Link href={`/admin/users/${targetUser.id}/edit`}>Edit</Link>
                                </Button>
                            )}
                        </div>
                    </CardHeader>
                    <CardContent className="flex flex-wrap gap-2">
                        {can('users.activate') && targetUser.account_status !== 'active' && (
                            <Button size="sm" onClick={() => setStatus('active')}>Activate</Button>
                        )}
                        {can('users.suspend') && targetUser.account_status === 'active' && (
                            <Button size="sm" variant="destructive" onClick={() => setStatus('suspended')}>Suspend</Button>
                        )}
                        {can('users.disable') && targetUser.account_status !== 'disabled' && (
                            <Button size="sm" variant="outline" onClick={() => setStatus('disabled')}>Disable</Button>
                        )}
                        {can('users.revoke-sessions') && (
                            <Button size="sm" variant="secondary" onClick={() => router.post(`/admin/users/${targetUser.id}/revoke-sessions`)}>
                                Revoke Sessions
                            </Button>
                        )}
                    </CardContent>
                </Card>

                {can('users.assign-roles') && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">Role Assignment</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={saveRoles} className="space-y-4">
                                <div className="grid grid-cols-2 gap-2 sm:grid-cols-3">
                                    {availableRoles.map((r) => (
                                        <label key={r} className="flex items-center gap-2 text-sm">
                                            <Checkbox checked={roleForm.data.roles.includes(r)} onCheckedChange={() => toggleRole(r)} />
                                            <span>{r}</span>
                                        </label>
                                    ))}
                                </div>
                                <Button type="submit" disabled={roleForm.processing}>Save Roles</Button>
                            </form>
                        </CardContent>
                    </Card>
                )}
            </div>
        </AppLayout>
    );
}
