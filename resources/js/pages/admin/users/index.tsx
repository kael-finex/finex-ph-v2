import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { usePermissions } from '@/hooks/use-permissions';
import AppLayout from '@/layouts/app-layout';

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

export default function UsersIndex({
    users,
    filters,
}: {
    users: { data: UserRow[]; links: Array<{ url: string | null; label: string; active: boolean }> };
    filters: { search: string; status: string };
}) {
    const { can } = usePermissions();
    const [search, setSearch] = useState(filters.search);

    const handleSearch = (e: React.FormEvent) => {
        e.preventDefault();
        router.get('/admin/users', { search, status: filters.status }, { preserveState: true });
    };

    return (
        <AppLayout breadcrumbs={[{ title: 'Users', href: '/admin/users' }]}>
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
                    {can('users.create') && (
                        <Button asChild>
                            <Link href="/admin/users/create">Provision User</Link>
                        </Button>
                    )}
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Internal Users</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead>
                                    <tr className="border-b text-muted-foreground">
                                        <th className="py-2 pr-4">Name</th>
                                        <th className="py-2 pr-4">Email</th>
                                        <th className="py-2 pr-4">Department</th>
                                        <th className="py-2 pr-4">Roles</th>
                                        <th className="py-2 pr-4">Status</th>
                                        <th className="py-2 text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {users.data.map((u) => (
                                        <tr key={u.id} className="border-b last:border-0">
                                            <td className="py-2 pr-4 font-medium">{u.name}</td>
                                            <td className="py-2 pr-4">{u.email}</td>
                                            <td className="py-2 pr-4">{u.department ?? '—'}</td>
                                            <td className="py-2 pr-4">
                                                <div className="flex flex-wrap gap-1">
                                                    {u.roles.map((r) => (
                                                        <Badge key={r} variant="outline">{r}</Badge>
                                                    ))}
                                                </div>
                                            </td>
                                            <td className="py-2 pr-4">
                                                <Badge variant={u.account_status === 'active' ? 'default' : 'destructive'}>
                                                    {u.account_status}
                                                </Badge>
                                            </td>
                                            <td className="py-2 text-right">
                                                <Button asChild size="sm" variant="ghost">
                                                    <Link href={`/admin/users/${u.id}`}>View</Link>
                                                </Button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
