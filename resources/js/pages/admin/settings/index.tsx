import { Head, useForm } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { usePermissions } from '@/hooks/use-permissions';
import AppLayout from '@/layouts/app-layout';

export default function AppSettingsIndex({
    settings,
}: {
    settings: Array<{ id: number; key: string; group: string; value: string | null; value_type: string; is_sensitive: boolean }>;
}) {
    const { can } = usePermissions();
    const { data, setData, put, reset, processing } = useForm({
        key: '',
        group: 'general',
        value: '',
        value_type: 'string',
        is_sensitive: false,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        put('/admin/settings', { onSuccess: () => reset() });
    };

    return (
        <AppLayout breadcrumbs={[{ title: 'App Settings', href: '/admin/settings' }]}>
            <Head title="Application Settings" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                {can('settings.manage') && (
                    <Card>
                        <CardHeader><CardTitle className="text-base">Update Setting</CardTitle></CardHeader>
                        <CardContent>
                            <form onSubmit={submit} className="grid gap-3 sm:grid-cols-4">
                                <div><Label>Key</Label><Input value={data.key} onChange={(e) => setData('key', e.target.value)} required /></div>
                                <div><Label>Group</Label><Input value={data.group} onChange={(e) => setData('group', e.target.value)} required /></div>
                                <div><Label>Value</Label><Input value={data.value} onChange={(e) => setData('value', e.target.value)} /></div>
                                <div className="flex items-end"><Button type="submit" disabled={processing}>Save</Button></div>
                            </form>
                        </CardContent>
                    </Card>
                )}

                <Card>
                    <CardHeader><CardTitle>Application Settings</CardTitle></CardHeader>
                    <CardContent>
                        <table className="w-full text-left text-sm">
                            <thead><tr className="border-b text-muted-foreground"><th className="py-2">Key</th><th>Group</th><th>Value</th><th>Type</th></tr></thead>
                            <tbody>
                                {settings.map((s) => (
                                    <tr key={s.id} className="border-b last:border-0">
                                        <td className="py-2 font-mono text-xs">{s.key}</td>
                                        <td>{s.group}</td>
                                        <td>{s.value ?? '—'}</td>
                                        <td className="text-xs">{s.value_type}</td>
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
