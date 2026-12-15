import { Head, router, useForm } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';

export default function SavedViewsIndex({
    preferences,
    savedFilters,
}: {
    preferences: any[];
    savedFilters: any[];
}) {
    const prefForm = useForm({ module_key: 'workflows', default_view: 'kanban', group_by: 'stage' });

    return (
        <AppLayout breadcrumbs={[{ title: 'Saved Views & Preferences', href: '/workflows/saved-views' }]}>
            <Head title="Saved Views & Preferences" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Card>
                    <CardHeader><CardTitle className="text-base">Default View Preference</CardTitle></CardHeader>
                    <CardContent>
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                prefForm.post('/workflows/preferences');
                            }}
                            className="flex flex-wrap items-end gap-3"
                        >
                            <div><Label>Module</Label><Input value={prefForm.data.module_key} onChange={(e) => prefForm.setData('module_key', e.target.value)} /></div>
                            <div>
                                <Label>Default View</Label>
                                <select className="block h-9 rounded-md border bg-background px-3 text-sm" value={prefForm.data.default_view} onChange={(e) => prefForm.setData('default_view', e.target.value)}>
                                    <option value="kanban">Kanban</option>
                                    <option value="list">List</option>
                                    <option value="calendar">Calendar</option>
                                </select>
                            </div>
                            <Button type="submit" disabled={prefForm.processing}>Save Preference</Button>
                        </form>
                        <div className="mt-4 space-y-1 text-xs text-muted-foreground">
                            {preferences.map((p) => (
                                <div key={p.id}>{p.module_key}: {p.default_view} (group: {p.group_by ?? 'none'})</div>
                            ))}
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader><CardTitle className="text-base">Saved Filters ({savedFilters.length})</CardTitle></CardHeader>
                    <CardContent className="space-y-2">
                        {savedFilters.map((f) => (
                            <div key={f.id} className="flex items-center justify-between rounded border p-2 text-sm">
                                <span>{f.name} ({f.module_key})</span>
                                <Button size="sm" variant="ghost" onClick={() => router.delete(`/workflows/saved-filters/${f.id}`)}>Delete</Button>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
