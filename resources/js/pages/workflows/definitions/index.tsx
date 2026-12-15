import { Head, Link, useForm } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { usePermissions } from '@/hooks/use-permissions';
import AppLayout from '@/layouts/app-layout';

export default function WorkflowDefinitionsIndex({
    definitions,
    departments,
}: {
    definitions: Array<{
        id: number;
        code: string;
        name: string;
        domain: string;
        status: string;
        is_template: boolean;
        owning_department?: { name: string } | null;
        versions: Array<{ id: number; version_no: number; status: string; steps_count: number }>;
    }>;
    departments: Array<{ id: number; name: string }>;
}) {
    const { can } = usePermissions();
    const { data, setData, post, reset, processing } = useForm({
        code: '',
        name: '',
        domain: 'Workflow Management',
        owning_department_id: departments[0]?.id ?? '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/workflows/definitions', { onSuccess: () => reset('code', 'name') });
    };

    return (
        <AppLayout breadcrumbs={[{ title: 'Workflow Designer', href: '/workflows/definitions' }]}>
            <Head title="Workflow Definitions" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                {can('workflows.create') && (
                    <Card>
                        <CardHeader><CardTitle className="text-base">Create Draft Workflow Definition</CardTitle></CardHeader>
                        <CardContent>
                            <form onSubmit={submit} className="grid gap-3 sm:grid-cols-4">
                                <div><Label>Code</Label><Input value={data.code} onChange={(e) => setData('code', e.target.value)} placeholder="WF-CUSTOM" required /></div>
                                <div><Label>Name</Label><Input value={data.name} onChange={(e) => setData('name', e.target.value)} required /></div>
                                <div><Label>Domain</Label><Input value={data.domain} onChange={(e) => setData('domain', e.target.value)} required /></div>
                                <div className="flex items-end"><Button type="submit" disabled={processing}>Create Draft</Button></div>
                            </form>
                        </CardContent>
                    </Card>
                )}

                <div className="grid gap-4 md:grid-cols-2">
                    {definitions.map((d) => (
                        <Card key={d.id}>
                            <CardHeader className="flex flex-row items-center justify-between pb-2">
                                <div>
                                    <span className="font-mono text-xs text-muted-foreground">{d.code}</span>
                                    <CardTitle className="text-base">{d.name}</CardTitle>
                                </div>
                                <div className="flex gap-1.5">
                                    {d.is_template && <Badge variant="outline">Template</Badge>}
                                    <Badge variant={d.status === 'published' ? 'default' : 'secondary'}>{d.status}</Badge>
                                </div>
                            </CardHeader>
                            <CardContent className="flex items-center justify-between text-sm">
                                <span className="text-muted-foreground">
                                    {d.domain} • {d.versions[0]?.steps_count ?? 0} steps (v{d.versions[0]?.version_no ?? 1})
                                </span>
                                <Button asChild size="sm" variant="outline">
                                    <Link href={`/workflows/definitions/${d.id}`}>Open Designer</Link>
                                </Button>
                            </CardContent>
                        </Card>
                    ))}
                </div>
            </div>
        </AppLayout>
    );
}
