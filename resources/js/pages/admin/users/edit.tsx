import { Head, useForm } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';

export default function UserEdit({
    targetUser,
}: {
    targetUser: { id: number; name: string; email: string; mfa_enforced: boolean };
}) {
    const { data, setData, put, processing, errors } = useForm({
        name: targetUser.name,
        email: targetUser.email,
        mfa_enforced: targetUser.mfa_enforced,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        put(`/admin/users/${targetUser.id}`);
    };

    return (
        <AppLayout breadcrumbs={[{ title: 'Users', href: '/admin/users' }, { title: 'Edit', href: `/admin/users/${targetUser.id}/edit` }]}>
            <Head title={`Edit ${targetUser.name}`} />
            <div className="max-w-xl p-4 md:p-6">
                <Card>
                    <CardHeader>
                        <CardTitle>Edit User</CardTitle>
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
                            <label className="flex items-center gap-2 text-sm">
                                <Checkbox checked={data.mfa_enforced} onCheckedChange={(v) => setData('mfa_enforced', Boolean(v))} />
                                <span>Enforce MFA</span>
                            </label>
                            <Button type="submit" disabled={processing}>Save Changes</Button>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
