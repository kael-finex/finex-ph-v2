import { Head, useForm } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { DataTable, type DataTableColumn, type DataTableFilterDef } from '@/components/ui/data-table';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { usePermissions } from '@/hooks/use-permissions';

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

    const groups = Array.from(new Set(settings.map((s) => s.group))).sort();

    const columns: DataTableColumn<typeof settings[number]>[] = [
        {
            key: 'key',
            header: 'Key',
            sortable: true,
            sortValue: (s) => s.key,
            render: (s) => <span className="font-mono text-xs">{s.key}</span>,
        },
        {
            key: 'group',
            header: 'Group',
            sortable: true,
            sortValue: (s) => s.group,
            render: (s) => <Badge variant="outline">{s.group}</Badge>,
        },
        {
            key: 'value',
            header: 'Value',
            sortable: true,
            sortValue: (s) => s.value ?? '',
            render: (s) => <span className="text-sm">{s.value ?? '—'}</span>,
        },
        {
            key: 'value_type',
            header: 'Type',
            sortable: true,
            sortValue: (s) => s.value_type,
            render: (s) => <span className="text-xs text-muted-foreground">{s.value_type}</span>,
        },
    ];

    const tableFilters: DataTableFilterDef<typeof settings[number]>[] = [
        {
            key: 'group',
            label: 'Group',
            options: groups.map((g) => ({ value: g, label: g })),
            match: (s, val) => s.group === val,
        },
    ];

    return (
        <>
            <Head title="Application Settings" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                {can('settings.manage') && (
                    <Card className="print:hidden">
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

                <DataTable
                    title="Application Settings"
                    data={settings}
                    columns={columns}
                    rowKey={(s) => s.id}
                    searchPlaceholder="Search key, group, or value..."
                    searchValue={(s) => `${s.key} ${s.group} ${s.value ?? ''} ${s.value_type}`}
                    filters={tableFilters}
                    printable
                />
            </div>
        </>
    );
}
