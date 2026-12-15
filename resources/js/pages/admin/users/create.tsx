import { Head, useForm } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';

export default function UsersCreate({
    departments,
    positions,
    roles,
}: {
    departments: Array<{ id: number; code: string; name: string }>;
    positions: Array<{ id: number; department_id: number; title: string }>;
    roles: Array<{ id: number; name: string }>;
}) {
    const { data, setData, post, processing, errors } = useForm({
        name: '',
        email: '',
        department_id: departments[0]?.id ?? 0,
        position_id: '' as string | number,
        roles: [] as string[],
        mfa_enforced: true,
    });

    const filteredPositions = positions.filter((p) => p.department_id === Number(data.department_id));

    const toggleRole = (roleName: string) => {
        setData(
            'roles',
            data.roles.includes(roleName)
                ? data.roles.filter((r) => r !== roleName)
                : [...data.roles, roleName],
        );
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/admin/users');
    };

    return (
        <AppLayout breadcrumbs={[{ title: 'Users', href: '/admin/users' }, { title: 'Provision', href: '/admin/users/create' }]}>
            <Head title="Provision User" />
            <div className="max-w-2xl p-4 md:p-6">
                <Card>
                    <CardHeader>
                        <CardTitle>Provision Internal User</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-4">
                            <div className="space-y-1">
                                <Label htmlFor="name">Name</Label>
                                <Input id="name" value={data.name} onChange={(e) => setData('name', e.target.value)} required />
                                <InputError message={errors.name} />
                            </div>

                            <div className="space-y-1">
                                <Label htmlFor="email">Email</Label>
                                <Input id="email" type="email" value={data.email} onChange={(e) => setData('email', e.target.value)} required />
                                <InputError message={errors.email} />
                            </div>

                            <div className="space-y-1">
                                <Label htmlFor="department_id">Primary Department</Label>
                                <select
                                    id="department_id"
                                    className="w-full rounded-md border bg-background px-3 py-2 text-sm"
                                    value={data.department_id}
                                    onChange={(e) => setData('department_id', Number(e.target.value))}
                                >
                                    {departments.map((d) => (
                                        <option key={d.id} value={d.id}>{d.name}</option>
                                    ))}
                                </select>
                                <InputError message={errors.department_id} />
                            </div>

                            <div className="space-y-1">
                                <Label htmlFor="position_id">Position</Label>
                                <select
                                    id="position_id"
                                    className="w-full rounded-md border bg-background px-3 py-2 text-sm"
                                    value={data.position_id}
                                    onChange={(e) => setData('position_id', e.target.value ? Number(e.target.value) : '')}
                                >
                                    <option value="">— Optional —</option>
                                    {filteredPositions.map((p) => (
                                        <option key={p.id} value={p.id}>{p.title}</option>
                                    ))}
                                </select>
                            </div>

                            <div className="space-y-2">
                                <Label>Roles</Label>
                                <div className="grid grid-cols-2 gap-2">
                                    {roles.map((r) => (
                                        <label key={r.id} className="flex items-center gap-2 text-sm">
                                            <Checkbox
                                                checked={data.roles.includes(r.name)}
                                                onCheckedChange={() => toggleRole(r.name)}
                                            />
                                            <span>{r.name}</span>
                                        </label>
                                    ))}
                                </div>
                            </div>

                            <label className="flex items-center gap-2 text-sm">
                                <Checkbox
                                    checked={data.mfa_enforced}
                                    onCheckedChange={(v) => setData('mfa_enforced', Boolean(v))}
                                />
                                <span>Enforce MFA enrollment</span>
                            </label>

                            <Button type="submit" disabled={processing}>
                                {processing ? 'Provisioning...' : 'Provision User'}
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
