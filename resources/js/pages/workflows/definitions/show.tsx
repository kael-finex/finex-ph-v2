import { Head, router, useForm } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { usePermissions } from '@/hooks/use-permissions';
import AppLayout from '@/layouts/app-layout';

export default function WorkflowDefinitionShow({
    definition,
}: {
    definition: {
        id: number;
        code: string;
        name: string;
        status: string;
        versions: Array<{
            id: number;
            version_no: number;
            status: string;
            is_locked: boolean;
            steps: Array<{ id: number; step_code: string; title: string; sequence: number; is_mandatory_gate: boolean }>;
            transitions: Array<{ id: number; code: string; name: string; from_step?: { step_code: string }; to_step?: { step_code: string } }>;
        }>;
    };
}) {
    const { can } = usePermissions();
    const activeVersion = definition.versions[0];

    const stepForm = useForm({
        step_code: '',
        title: '',
        phase_name: 'Phase 1',
        stage_name: 'In Progress',
        is_mandatory_gate: false,
        requires_approval: false,
    });

    const addStep = (e: React.FormEvent) => {
        e.preventDefault();
        if (!activeVersion) return;
        stepForm.post(`/workflows/versions/${activeVersion.id}/steps`, { onSuccess: () => stepForm.reset('step_code', 'title') });
    };

    return (
        <AppLayout breadcrumbs={[{ title: 'Workflow Designer', href: '/workflows/definitions' }, { title: definition.code, href: `/workflows/definitions/${definition.id}` }]}>
            <Head title={`Designer: ${definition.code}`} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <div>
                            <CardTitle>{definition.code} — {definition.name}</CardTitle>
                            <p className="text-sm text-muted-foreground">Latest Version: v{activeVersion?.version_no} ({activeVersion?.status})</p>
                        </div>
                        <div className="flex gap-2">
                            {activeVersion && !activeVersion.is_locked && can('workflows.publish') && (
                                <Button size="sm" onClick={() => router.post(`/workflows/versions/${activeVersion.id}/publish`)}>
                                    Publish v{activeVersion.version_no}
                                </Button>
                            )}
                            {can('workflows.update') && (
                                <Button size="sm" variant="outline" onClick={() => router.post(`/workflows/definitions/${definition.id}/new-version`)}>
                                    New Draft Version
                                </Button>
                            )}
                        </div>
                    </CardHeader>
                </Card>

                {activeVersion && !activeVersion.is_locked && can('workflows.update') && (
                    <Card>
                        <CardHeader><CardTitle className="text-base">Add Step to Draft v{activeVersion.version_no}</CardTitle></CardHeader>
                        <CardContent>
                            <form onSubmit={addStep} className="grid gap-3 sm:grid-cols-4">
                                <div><Label>Step Code</Label><Input value={stepForm.data.step_code} onChange={(e) => stepForm.setData('step_code', e.target.value)} required /></div>
                                <div><Label>Title</Label><Input value={stepForm.data.title} onChange={(e) => stepForm.setData('title', e.target.value)} required /></div>
                                <div><Label>Stage Name</Label><Input value={stepForm.data.stage_name} onChange={(e) => stepForm.setData('stage_name', e.target.value)} required /></div>
                                <div className="flex items-end gap-3">
                                    <label className="flex items-center gap-1.5 text-xs">
                                        <Checkbox checked={stepForm.data.is_mandatory_gate} onCheckedChange={(v) => stepForm.setData('is_mandatory_gate', Boolean(v))} />
                                        Gate
                                    </label>
                                    <Button type="submit" disabled={stepForm.processing}>Add Step</Button>
                                </div>
                            </form>
                        </CardContent>
                    </Card>
                )}

                <Card>
                    <CardHeader><CardTitle className="text-base">Steps ({activeVersion?.steps.length ?? 0})</CardTitle></CardHeader>
                    <CardContent className="space-y-2">
                        {activeVersion?.steps.map((s) => (
                            <div key={s.id} className="flex items-center justify-between rounded border p-2.5 text-sm">
                                <div>
                                    <span className="mr-2 font-mono text-xs text-muted-foreground">{s.step_code}</span>
                                    <span className="font-medium">{s.title}</span>
                                </div>
                                {s.is_mandatory_gate && <Badge variant="destructive">Mandatory Gate</Badge>}
                            </div>
                        ))}
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
